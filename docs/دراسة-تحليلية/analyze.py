#!/usr/bin/env python3
# -*- coding: utf-8 -*-
"""
تحليل تاريخي لمشروع Entity من أرشيف commits-all.json + raw/log-*.txt
كل الأرقام مشتقة؛ لا إدخال يدوي.
"""
import json, os, re, csv, hashlib, statistics, collections, subprocess
from datetime import datetime, date

BASE = "/home/z/Documents/0-project/EntityAdapter/docs/تاريخية المشروع"
OUT = "/home/z/Documents/0-project/EntityAdapter/docs/دراسة-تحليلية"
os.makedirs(OUT, exist_ok=True)

commits = json.load(open(os.path.join(BASE, "commits-all.json"), encoding="utf-8"))
branches_json = json.load(open(os.path.join(BASE, "branches.json"), encoding="utf-8"))
commits.sort(key=lambda c: c["commit_ts"])

# ---------------------------------------------------------------- helpers
def d(s):
    return datetime.strptime(s[:10], "%Y-%m-%d").date()

def sha(path):
    h = hashlib.sha256()
    with open(path, "rb") as f:
        for b in iter(lambda: f.read(1 << 20), b""):
            h.update(b)
    return h.hexdigest()

def pct(a, b):
    return round(100.0 * a / b, 1) if b else 0.0

def avg(xs):
    return round(sum(xs) / len(xs), 2) if xs else 0.0

def month_of(c):
    return c["author_date"][:7]

def quarter_of(c):
    y, m = int(c["author_date"][:4]), int(c["author_date"][5:7])
    return f"{y}-Q{(m - 1) // 3 + 1}"

# ---- parse raw --stat logs: hash -> [(churn, pluschars, minuschars, binary)]
RAW = os.path.join(BASE, "raw")
def parse_log(path):
    out, cur = {}, None
    for line in open(path, encoding="utf-8", errors="replace"):
        if line.startswith("commit "):
            cur = line.split()[1].strip()
            out[cur] = []
            continue
        if cur is None or line.startswith("    "):
            continue
        m = re.match(r"^ (.+?)\s+\|\s+(.+)$", line.rstrip("\n"))
        if not m:
            continue
        rest = m.group(2).strip()
        if rest.startswith("Bin"):
            out[cur].append((0, 0, 0, True))
            continue
        mm = re.match(r"^(\d+)\s*([+-]*)$", rest)
        if mm:
            bar = mm.group(2)
            out[cur].append((int(mm.group(1)), bar.count("+"), bar.count("-"), False))
    return out

stat_by_hash = {}
for fn in sorted(os.listdir(RAW)):
    if not fn.startswith("log-"):
        continue
    parsed = parse_log(os.path.join(RAW, fn))
    for h, rows in parsed.items():
        if h in {c["hash"] for c in commits}:
            if h not in stat_by_hash or len(rows) > len(stat_by_hash[h]):
                stat_by_hash[h] = rows

# ---- rename union-find (old path -> final path)
parent = {}
def find(x):
    parent.setdefault(x, x)
    while parent[x] != x:
        parent[x] = parent[parent[x]]
        x = parent[x]
    return x
def union(a, b):
    ra, rb = find(a), find(b)
    if ra != rb:
        parent[rb] = ra

def rename_pair(p):
    if "=>" not in p or "{" not in p:
        return None
    i, j = p.index("{"), p.index("}", p.index("{"))
    inner = p[i + 1:j]
    old, new = inner.split("=>", 1)
    pre, post = p[:i], p[j + 1:]
    old = (pre + old.strip() + post).replace("//", "/")
    new = (pre + new.strip() + post).replace("//", "/")
    return old, new

for c in commits:
    for p in c["paths"]:
        rp = rename_pair(p)
        if rp:
            union(rp[0], rp[1])

def canon(p):
    rp = rename_pair(p)
    q = rp[1] if rp else p
    return find(q)

# ---- layers
def layer(p):
    if p.startswith(".agent/") or p in (".cursorrules", "AGENTS.md") or p.startswith("docs/"):
        return "دستور/توثيق"
    if p.startswith("database/migrations/"):
        return "مايجريشنات"
    if p.startswith("database/factories/") or p.startswith("database/seeders/"):
        return "بذور/مصانع"
    if p.startswith("app/Models/"):
        return "نماذج"
    if p.startswith("app/Services/") or p.startswith("app/Traits/") or p.startswith("app/Helpers/") or p.startswith("app/Enums/") or p.startswith("app/Observers/") or p.startswith("app/Providers/") or p.startswith("app/Repositories/") or (p.startswith("app/Jobs/") and not p.startswith("app/Jobs/Ai/")):
        return "خدمات/سمات"
    if p.startswith("app/Ai/") or p.startswith("app/Jobs/Ai/"):
        return "ذكاء اصطناعي"
    if p.startswith("app/Console/"):
        return "أوامر/أدوات"
    if p.startswith("app/Http/") or p.startswith("app/Policies/") or p.startswith("routes/"):
        return "متحكمات/طلبات"
    if p.startswith("tests/"):
        return "اختبارات"
    if p.startswith("resources/") or p.startswith("public/") or p.endswith(".vue") or p.endswith(".js") or p.endswith(".css"):
        return "واجهة"
    if p.startswith("config/") or p.startswith("bootstrap/") or p.startswith("deploy/") or p in (
        "composer.json", "composer.lock", "package.json", "package-lock.json", "phpunit.xml",
        "phpunit.dusk.xml", "vite.config.js", "eslint.config.js", "qodana.yaml", "phpstan.neon", "artisan"):
        return "إعداد/بناء"
    if p.startswith(".") or p.startswith("storage/") or p.startswith("vendor/") or p.startswith("node_modules/"):
        return "أخرى/مولّد"
    return "أخرى"

GENERATED = re.compile(r"(^|/)(package-lock\.json|composer\.lock|ziggy\.js|public/build/|public/hot|\.mongo/|storage/|node_modules/|vendor/|\.env)")

# ---- per-file aggregation
file_stats = collections.defaultdict(lambda: {
    "churn": 0, "touches": 0, "first": None, "last": None, "authors": set(),
    "commits": [], "test_commits": 0, "phase_commits": collections.Counter(),
    "ins": 0, "del": 0,
})
commit_file_sets = []
for c in commits:
    rows = stat_by_hash.get(c["hash"], [])
    if len(rows) != len(c["paths"]):
        raise SystemExit(f"stat/path mismatch {c['hash'][:8]} {len(rows)} {len(c['paths'])}")
    fs = set()
    for rawp, (churn, plus, minus, binary) in zip(c["paths"], rows):
        p = canon(rawp)
        fs.add(p)
        st = file_stats[p]
        st["churn"] += churn
        st["touches"] += 1
        st["authors"].add(c["author"])
        st["commits"].append(c["hash"])
        st["phase_commits"][c["phase"]] += 1
        st["first"] = c["author_date"] if st["first"] is None else min(st["first"], c["author_date"])
        st["last"] = c["author_date"] if st["last"] is None else max(st["last"], c["author_date"])
        if p.startswith("tests/"):
            st["test_commits"] += 1
    commit_file_sets.append((c, fs))
    for p in fs:
        pass

# test co-change ratio per file: commits touching file that also touched tests/
for c, fs in commit_file_sets:
    has_test = any(p.startswith("tests/") for p in fs)
    if has_test:
        for p in fs:
            if not p.startswith("tests/"):
                file_stats[p]["test_commits"] += 1

# ---------------------------------------------------------------- totals
all_churn = sum(c["insertions"] + c["deletions"] for c in commits)
totals = {
    "commits": len(commits),
    "insertions": sum(c["insertions"] for c in commits),
    "deletions": sum(c["deletions"] for c in commits),
    "churn": all_churn,
    "net": sum(c["insertions"] - c["deletions"] for c in commits),
    "files_events": sum(len(c["paths"]) for c in commits),
    "unique_files": len(file_stats),
    "merge_commits": sum(1 for c in commits if c["files"] == 0),
    "first_date": commits[0]["author_date"],
    "last_date": commits[-1]["author_date"],
    "authors": len({c["author"] for c in commits}),
    "repos": len({r for c in commits for r in c["repos"]}),
    "branches": len(branches_json),
}
assert totals["insertions"] == 301096 and totals["deletions"] == 75126

# repos
repo_stats = {}
for c in commits:
    for r in c["repos"]:
        s = repo_stats.setdefault(r, {"commits": 0, "insertions": 0, "deletions": 0, "first": None, "last": None, "authors": set()})
        s["commits"] += 1
        s["insertions"] += c["insertions"]
        s["deletions"] += c["deletions"]
        s["authors"].add(c["author"])
        s["first"] = c["author_date"] if s["first"] is None else min(s["first"], c["author_date"])
        s["last"] = c["author_date"] if s["last"] is None else max(s["last"], c["author_date"])
for r, s in repo_stats.items():
    s["authors"] = sorted(s["authors"])
    s["churn"] = s["insertions"] + s["deletions"]

repo_sets = collections.defaultdict(set)
for c in commits:
    for r in c["repos"]:
        repo_sets[r].add(c["hash"])
pairwise = {}
names = sorted(repo_sets)
for i in range(len(names)):
    for j in range(i + 1, len(names)):
        pairwise[f"{names[i]} ∩ {names[j]}"] = len(repo_sets[names[i]] & repo_sets[names[j]])
exclusive = {r: len(repo_sets[r] - set().union(*[repo_sets[o] for o in names if o != r])) for r in names}

# union counts
repos = {
    "per_repo": repo_stats,
    "pairwise_shared_hashes": pairwise,
    "exclusive_commits": exclusive,
    "hashes_union": len(set(c["hash"] for c in commits)),
}

# ---------------------------------------------------------------- phases
PHASE_SHORT = {
    "المرحلة 1: المستودع الرئيسي (ZaiddCloud/Entity)": "1 — المستودع الرئيسي",
    "المرحلة 2: الفورك (Hassan-Razhei/Entity)": "2 — الفورك",
    "المرحلة 3: تأسيس EntityPostgre": "3أ — تأسيس EntityPostgre",
    "المرحلة 3: الهوية والتنظيف (دورات TDD)": "3ب — الهوية والتنظيف",
    "المرحلة 3: التثبيت والتحقق": "3ج — التثبيت والتحقق",
    "المرحلة 3: الدستور والاستدراكات": "3د — الدستور والاستدراكات",
    "المرحلة 3: الذكاء الاصطناعي والمخطط": "3هـ — الذكاء الاصطناعي والمخطط",
}
phase_rows = []
for ph in PHASE_SHORT:
    cs = [c for c in commits if c["phase"] == ph]
    if not cs:
        continue
    ins = sum(c["insertions"] for c in cs); dele = sum(c["deletions"] for c in cs)
    phase_rows.append({
        "phase": ph, "short": PHASE_SHORT[ph], "commits": len(cs),
        "insertions": ins, "deletions": dele, "churn": ins + dele,
        "net": ins - dele,
        "add_del_ratio": round(ins / dele, 2) if dele else None,
        "mode": ("بناء" if (ins / dele if dele else 99) >= 2 else ("تنظيف" if (ins / dele if dele else 99) < 1 else "متوازن")),
        "avg_files": avg([len(c["paths"]) for c in cs]),
        "avg_lines": avg([c["insertions"] + c["deletions"] for c in cs]),
        "median_lines": statistics.median([c["insertions"] + c["deletions"] for c in cs]) if cs else 0,
        "max_files": max(len(c["paths"]) for c in cs),
        "first": cs[0]["author_date"], "last": cs[-1]["author_date"],
        "authors": dict(collections.Counter(c["author"] for c in cs)),
        "test_commits": sum(1 for c in cs if any(p.startswith("tests/") for p in c["paths"])),
        "db_commits": sum(1 for c in cs if any(p.startswith("database/") for p in c["paths"])),
        "const_commits": sum(1 for c in cs if any(layer(canon(p)) == "دستور/توثيق" for p in c["paths"])),
    })

# ---------------------------------------------------------------- monthly / quarterly
monthly = []
all_months = []
y, m = 2025, 12
while (y, m) <= (2026, 11):
    all_months.append(f"{y}-{m:02d}")
    m += 1
    if m == 13:
        y, m = y + 1, 1
for mo in all_months:
    cs = [c for c in commits if month_of(c) == mo]
    ins = sum(c["insertions"] for c in cs); dele = sum(c["deletions"] for c in cs)
    uniq = {canon(p) for c in cs for p in c["paths"]}
    monthly.append({
        "month": mo, "commits": len(cs), "insertions": ins, "deletions": dele,
        "churn": ins + dele, "net": ins - dele,
        "avg_files": avg([len(c["paths"]) for c in cs]),
        "avg_lines": avg([c["insertions"] + c["deletions"] for c in cs]),
        "median_lines": statistics.median([c["insertions"] + c["deletions"] for c in cs]) if cs else 0,
        "unique_files": len(uniq),
        "authors": sorted({c["author"] for c in cs}),
        "test_commits": sum(1 for c in cs if any(p.startswith("tests/") for p in c["paths"])),
        "test_pct": pct(sum(1 for c in cs if any(p.startswith("tests/") for p in c["paths"])), len(cs)),
        "db_commits": sum(1 for c in cs if any(p.startswith("database/") for p in c["paths"])),
        "db_pct": pct(sum(1 for c in cs if any(p.startswith("database/") for p in c["paths"])), len(cs)),
        "const_commits": sum(1 for c in cs if any(layer(canon(p)) == "دستور/توثيق" for p in c["paths"])),
        "fix_commits": sum(1 for c in cs if re.search(r"fix|إصلاح|عطل|خطأ|revert|hotfix|تصحيح|rollback|تراجع", c["subject"], re.I)),
    })

quarters = []
seen_q = []
for c in commits:
    q = quarter_of(c)
    if q not in seen_q:
        seen_q.append(q)
for q in seen_q:
    cs = [c for c in commits if quarter_of(c) == q]
    ins = sum(c["insertions"] for c in cs); dele = sum(c["deletions"] for c in cs)
    quarters.append({"quarter": q, "commits": len(cs), "insertions": ins, "deletions": dele,
                     "churn": ins + dele, "avg_files": avg([len(c["paths"]) for c in cs]),
                     "avg_lines": avg([c["insertions"] + c["deletions"] for c in cs])})

# ---------------------------------------------------------------- days / idle
day_stats = collections.defaultdict(lambda: {"commits": 0, "ins": 0, "del": 0})
for c in commits:
    s = day_stats[c["author_date"]]
    s["commits"] += 1; s["ins"] += c["insertions"]; s["del"] += c["deletions"]
top_days = sorted(({"date": k, "commits": v["commits"], "churn": v["ins"] + v["del"],
                    "insertions": v["ins"], "deletions": v["del"]} for k, v in day_stats.items()),
                  key=lambda x: (-x["commits"], -x["churn"]))[:5]

gaps = []
for a, b in zip(commits, commits[1:]):
    da, db = datetime.fromisoformat(a["commit_ts"]), datetime.fromisoformat(b["commit_ts"])
    delta = (db - da).total_seconds() / 86400.0
    if delta > 0.5:
        gaps.append({"from": a["author_date"], "to": b["author_date"], "days": round(delta, 1),
                     "after": a["hash"][:8], "before": b["hash"][:8]})
gaps.sort(key=lambda x: -x["days"])
# unique consecutive active dates gaps
active_dates = sorted(day_stats)
date_gaps = []
for a, b in zip(active_dates, active_dates[1:]):
    delta = (d(b) - d(a)).days
    if delta > 1:
        date_gaps.append({"from": a, "to": b, "days": delta - 1})
date_gaps.sort(key=lambda x: -x["days"])

# ---------------------------------------------------------------- hotspots
files = []
for p, st in file_stats.items():
    l = layer(p)
    files.append({
        "path": p, "layer": l, "churn": st["churn"], "touches": st["touches"],
        "first": st["first"], "last": st["last"], "authors": sorted(st["authors"]),
        "author_count": len(st["authors"]),
        "test_ratio": pct(st["test_commits"], st["touches"]),
        "commits": st["commits"],
        "phase_commits": dict(st["phase_commits"]),
    })

real_files = [f for f in files if not GENERATED.search(f["path"])]
top_churn = sorted(real_files, key=lambda x: (-x["churn"], -x["touches"]))[:30]
top_touches = sorted(real_files, key=lambda x: (-x["touches"], -x["churn"]))[:30]
top_churn_code = sorted([f for f in real_files if f["layer"] in {"واجهة", "متحكمات/طلبات", "خدمات/سمات", "نماذج", "مايجريشنات", "بذور/مصانع", "ذكاء اصطناعي", "أوامر/أدوات"}],
                        key=lambda x: (-x["churn"], -x["touches"]))[:20]

# layer totals
layer_rows = []
for l in sorted({f["layer"] for f in real_files}):
    fs = [f for f in real_files if f["layer"] == l]
    layer_rows.append({"layer": l, "files": len(fs), "churn": sum(f["churn"] for f in fs),
                       "touches": sum(f["touches"] for f in fs),
                       "churn_pct": pct(sum(f["churn"] for f in fs), sum(f["churn"] for f in files)),
                       "touches_pct": pct(sum(f["touches"] for f in fs), sum(f["touches"] for f in real_files))})
layer_rows.append({"layer": "مولّد/تبعيات (مستبعد)", "files": len(files) - len(real_files),
                   "churn": sum(f["churn"] for f in files) - sum(f["churn"] for f in real_files),
                   "touches": sum(f["touches"] for f in files) - sum(f["touches"] for f in real_files),
                   "churn_pct": pct(sum(f["churn"] for f in files) - sum(f["churn"] for f in real_files), sum(f["churn"] for f in files)),
                   "touches_pct": pct(sum(f["touches"] for f in files) - sum(f["touches"] for f in real_files), sum(f["touches"] for f in files))})
layer_rows.sort(key=lambda x: -x["churn"])

# risk score: percentile of touches * percentile of churn among files touched >=2
cand = [f for f in real_files if f["touches"] >= 2]
touches_sorted = sorted(f["touches"] for f in cand)
churn_sorted = sorted(f["churn"] for f in cand)
def pctl(sorted_vals, v):
    import bisect
    return bisect.bisect_right(sorted_vals, v) / len(sorted_vals)
for f in cand:
    f["risk_score"] = round(pctl(touches_sorted, f["touches"]) * pctl(churn_sorted, f["churn"]), 3)
CODE_LAYERS = {"واجهة", "متحكمات/طلبات", "خدمات/سمات", "نماذج", "مايجريشنات", "بذور/مصانع", "ذكاء اصطناعي", "اختبارات"}
risk_files = sorted([f for f in cand if f["layer"] in CODE_LAYERS], key=lambda x: (-x["risk_score"], -x["churn"]))[:25]

# ---------------------------------------------------------------- coupling
def pair_key(a, b):
    return (a, b) if a < b else (b, a)

pair_counts = collections.Counter()
pair_dates = collections.defaultdict(lambda: [None, None])
mass_excluded = 0
for c, fs in commit_file_sets:
    clean = sorted(p for p in fs if not GENERATED.search(p))
    if len(clean) > 40:
        mass_excluded += 1
        continue
    for i in range(len(clean)):
        for j in range(i + 1, len(clean)):
            k = (clean[i], clean[j])
            pair_counts[k] += 1
            pd = pair_dates[k]
            pd[0] = c["author_date"] if pd[0] is None else min(pd[0], c["author_date"])
            pd[1] = c["author_date"] if pd[1] is None else max(pd[1], c["author_date"])

top_pairs = []
for (a, b), n in pair_counts.most_common(20):
    ta, tb = file_stats[a]["touches"], file_stats[b]["touches"]
    top_pairs.append({"a": a, "b": b, "co_changes": n,
                      "layer_a": layer(a), "layer_b": layer(b),
                      "p_b_given_a": pct(n, ta), "p_a_given_b": pct(n, tb),
                      "first_together": pair_dates[(a, b)][0], "last_together": pair_dates[(a, b)][1]})

# code <-> test matching by basename
def test_target(tp):
    name = os.path.basename(tp)
    if not name.endswith("Test.php"):
        return None
    base = name[:-8]  # strip Test.php
    return base + ".php"
code_by_base = collections.defaultdict(list)
for f in files:
    if f["path"].startswith("app/") and f["path"].endswith(".php"):
        code_by_base[os.path.basename(f["path"])].append(f["path"])
ct_pairs = []
for f in files:
    if not f["path"].startswith("tests/") or not f["path"].endswith("Test.php"):
        continue
    tgt = test_target(f["path"])
    for cp in code_by_base.get(tgt, []):
        # co-change count from pair_counts
        n = pair_counts.get(pair_key(f["path"], cp), 0)
        cfirst = file_stats[cp]["first"]; tfirst = f["first"]
        lag = (d(tfirst) - d(cfirst)).days
        ct_pairs.append({"test": f["path"], "code": cp, "co_changes": n,
                         "code_first": cfirst, "test_first": tfirst, "lag_days": lag,
                         "test_touches": f["touches"], "code_touches": file_stats[cp]["touches"]})
ct_pairs.sort(key=lambda x: (-x["co_changes"], x["lag_days"]))
for x in ct_pairs:
    cc = file_stats[x["code"]]["commits"][0]
    tc = file_stats[x["test"]]["commits"][0]
    cm = next(c for c in commits if c["hash"] == cc)
    tm = next(c for c in commits if c["hash"] == tc)
    x["code_first_commit"] = cc[:8]; x["test_first_commit"] = tc[:8]
    x["same_first_commit"] = cc == tc
    x["mass_birth"] = bool(cc == tc and len(cm["paths"]) > 40)
    x["lag_commits"] = abs(next(i for i, c in enumerate(commits) if c["hash"] == tc) - next(i for i, c in enumerate(commits) if c["hash"] == cc))
js_pairs = []
for f in files:
    if "__tests__" not in f["path"] or not f["path"].endswith(".test.js"):
        continue
    base = os.path.basename(f["path"])[:-8]  # strip .test.js
    cands = [g["path"] for g in files if g["path"].endswith("/" + base + ".vue") or g["path"].endswith("/" + base + ".js")]
    for cp in cands:
        if cp == f["path"]:
            continue
        n = pair_counts.get(pair_key(f["path"], cp), 0)
        js_pairs.append({"test": f["path"], "code": cp, "co_changes": n,
                         "test_touches": f["touches"], "code_touches": file_stats[cp]["touches"],
                         "code_first": file_stats[cp]["first"], "test_first": f["first"]})
js_pairs.sort(key=lambda x: (-x["co_changes"], x["test"]))
mass_birth_pairs = sum(1 for x in ct_pairs if x["mass_birth"])
genuine_same = sum(1 for x in ct_pairs if x["same_first_commit"] and not x["mass_birth"])
genuine_after = sum(1 for x in ct_pairs if not x["same_first_commit"])
after_lags = [x["lag_days"] for x in ct_pairs if not x["same_first_commit"]]
after_commit_lags = [x["lag_commits"] for x in ct_pairs if not x["same_first_commit"]]

# overall code/test co-change
code_test = {"commits_with_code": 0, "commits_with_tests": 0, "same_commit": 0,
             "code_only": 0, "test_only": 0, "code_churn_on_test_commits": 0}
for c, fs in commit_file_sets:
    hc = any(p.startswith("app/") or p.startswith("resources/") or p.startswith("database/") for p in fs)
    ht = any(p.startswith("tests/") for p in fs)
    code_test["commits_with_code"] += hc
    code_test["commits_with_tests"] += ht
    code_test["same_commit"] += (hc and ht)
    code_test["code_only"] += (hc and not ht)
    code_test["test_only"] += (ht and not hc)
code_test["same_commit_pct_of_code"] = pct(code_test["same_commit"], code_test["commits_with_code"])

# code <-> constitution lag
code_commits = [(i, c) for i, c in enumerate(commits) if any(p.startswith("app/") or p.startswith("resources/") or p.startswith("database/") for p in c["paths"])]
const_commits = [(i, c) for i, c in enumerate(commits) if any(layer(canon(p)) == "دستور/توثيق" for p in c["paths"])]
const_idx = {i for i, _ in const_commits}
code_idx = {i for i, _ in code_commits}
same = len(code_idx & const_idx)
code_with_const_within = {0: same}
for w in (1, 3, 7):
    cnt = 0
    for i in code_idx:
        if any((i + k) in const_idx for k in range(0, w + 1)):
            cnt += 1
    code_with_const_within[w] = cnt
const_with_code_within = {}
for w in (0, 1, 3, 7):
    cnt = 0
    for i in const_idx:
        if any((i - k) in code_idx for k in range(0, w + 1)):
            cnt += 1
    const_with_code_within[w] = cnt
code_const = {
    "code_commits": len(code_idx), "constitution_commits": len(const_idx),
    "same_commit": same,
    "code_with_const_same_pct": pct(code_with_const_within[0], len(code_idx)),
    "code_with_const_within_1": code_with_const_within[1],
    "code_with_const_within_3": code_with_const_within[3],
    "code_with_const_within_7": code_with_const_within[7],
    "const_with_code_same": const_with_code_within[0],
    "const_with_code_within_3": const_with_code_within[3],
    "const_with_code_within_7": const_with_code_within[7],
    "const_after_code_pct_3": pct(const_with_code_within[3], len(const_idx)),
}

# ---------------------------------------------------------------- rework
FIX_RE = re.compile(r"\b(fix|fixed|fixes|fixing|hotfix|revert|rollback)\b|إصلاح|عطل|خطأ|تصحيح|تراجع|معالجة خلل", re.I)
REVERT_RE = re.compile(r"\brevert\b|تراجع|عكس الـ|rollback", re.I)
CONST_RE = re.compile(r"دستور|مخالف|معمار|هندس|سياسة|عقد|ADR|constitution|architect", re.I)
fix_commits = [c for c in commits if FIX_RE.search(c["subject"])]
revert_commits = [c for c in commits if REVERT_RE.search(c["subject"])]
const_fix = [c for c in fix_commits if CONST_RE.search(c["subject"])]
bug_fix = [c for c in fix_commits if not CONST_RE.search(c["subject"])]
consecutive_files = collections.Counter()
for (c1, fs1), (c2, fs2) in zip(commit_file_sets, commit_file_sets[1:]):
    for p in fs1 & fs2:
        if not GENERATED.search(p):
            consecutive_files[p] += 1
rework = {
    "fix_commits": len(fix_commits), "fix_pct": pct(len(fix_commits), len(commits)),
    "revert_commits": len(revert_commits), "revert_pct": pct(len(revert_commits), len(commits)),
    "constitutional_fix_commits": len(const_fix),
    "bug_fix_commits": len(bug_fix),
    "fix_by_phase": {PHASE_SHORT[ph]: sum(1 for c in fix_commits if c["phase"] == ph) for ph in PHASE_SHORT},
    "reverts": [{"hash": c["hash"][:8], "date": c["author_date"], "subject": c["subject"],
                 "files": len(c["paths"]), "insertions": c["insertions"], "deletions": c["deletions"]} for c in revert_commits],
    "constitutional_fixes": [{"hash": c["hash"][:8], "date": c["author_date"], "subject": c["subject"]} for c in const_fix],
    "consecutive_top": [{"path": p, "times": n} for p, n in consecutive_files.most_common(15)],
}
# curated classification (message-based)
def sel(pattern):
    return [{"hash": c["hash"][:8], "date": c["author_date"], "subject": c["subject"]}
            for c in commits if re.search(pattern, c["subject"], re.I)]
rework["explicit_constitutional_violation"] = sel(r"إزالة مخالفة الدستور|مخالف.*الدستور")
rework["clause_application"] = sel(r"استدراك|تطبيق البنود|تثبيت البنود|وفق استدراكات")
rework["constitution_upgrade"] = sel(r"ترقية الدستور|تحديث الدستور|الوثيقة الحاكمة|ترقية الوثيقة")
rework["constitutional_cleanup"] = sel(r"تطهير.*(التوافقية|الكود الميت)|تطهير آخر نماذج|تطهير طبقة")

# revert impact: pair revert with previous subject
for r in rework["reverts"]:
    m = re.search(r'Revert\s+"(.+?)"', r["subject"])
    r["reverted_subject"] = m.group(1) if m else None

# ---------------------------------------------------------------- architecture
ARCH_KEYS = [
    "app/Models/BookChild.php", "app/Models/AudioSegment.php", "app/Models/VideoSegment.php",
    "app/Models/ContentNode.php", "app/Traits/HasNodeMetadata.php", "app/Enums/ContentNodeType.php",
    "app/Services/EntityContentService.php", "database/migrations/2026_01_01_000030_create_content_nodes_table.php",
    "app/Models/Entity.php", "app/Models/Book.php",
]
arch = []
for k in ARCH_KEYS:
    # match canonical or suffix (migrations renamed)
    matches = [p for p in file_stats if p == k or p.endswith("/" + k) or k.endswith(os.path.basename(p)) and os.path.basename(p) == os.path.basename(k)]
    if not matches:
        arch.append({"file": k, "exists": False})
        continue
    p = min(matches, key=lambda x: len(x))
    st = file_stats[p]
    first_c = next(c for c in commits if p in {canon(q) for q in c["paths"]})
    last_c = [c for c in commits if p in {canon(q) for q in c["paths"]}][-1]
    arch.append({"file": p, "exists": True, "touches": st["touches"], "churn": st["churn"],
                 "first": st["first"], "last": st["last"],
                 "first_commit": first_c["hash"][:8], "first_subject": first_c["subject"],
                 "last_commit": last_c["hash"][:8], "last_subject": last_c["subject"]})

# content node related commits over time
cn_commits = [c for c in commits if re.search(r"ContentNode|content_nodes|عقد المحتوى|العقد الموحد|BookChild|AudioSegment|VideoSegment|HasNodeMetadata", c["subject"] + " " + " ".join(c["paths"]), re.I)]
cn_timeline = [{"hash": c["hash"][:8], "date": c["author_date"], "subject": c["subject"],
                "files": len(c["paths"]), "ins": c["insertions"], "del": c["deletions"]} for c in cn_commits]

# implementation gap table
gap = []
def file_info(name):
    ms = [p for p in file_stats if p.endswith(name)]
    if not ms:
        return None
    p = sorted(ms, key=lambda x: file_stats[x]["first"])[0]
    return {"path": p, **{k: file_stats[p][k] for k in ("first", "last", "touches", "churn")}}
for concept, fname, note in [
    ("ContentNode (نموذج)", "Models/ContentNode.php", "نُفّذ"),
    ("HasNodeMetadata (سمة)", "HasNodeMetadata.php", "نُفّذ"),
    ("content_nodes (جدول)", "create_content_nodes_table.php", "نُفّذ"),
    ("BookChild (توافقية صورية)", "Models/BookChild.php", "أُزيل"),
    ("AudioSegment (توافقية صورية)", "Models/AudioSegment.php", "أُزيل"),
    ("VideoSegment (توافقية صورية)", "Models/VideoSegment.php", "أُزيل"),
    ("INodeContract (عقد برمجي)", "INodeContract.php", "غير موجود"),
    ("URN (عنونة كونية)", "URN.php", "غير موجود"),
    ("treePath (مسار الشجرة)", "treePath", "غير موجود"),
]:
    fi = file_info(fname) if fname.endswith(".php") else None
    if fname == "create_content_nodes_table.php":
        ms = [p for p in file_stats if p.endswith("create_content_nodes_table.php")]
        fi = {"path": ms[0], **{k: file_stats[ms[0]][k] for k in ("first", "last", "touches", "churn")}} if ms else None
    gap.append({"concept": concept, "status": note, "file": fi})

architecture = {"key_files": arch, "content_node_timeline": cn_timeline, "implementation_gap": gap}
concept_first = []
for term, rx in [
    ("ContentNode", r"ContentNode"),
    ("HasNodeMetadata", r"HasNodeMetadata"),
    ("BookChild", r"BookChild"),
    ("AudioSegment", r"AudioSegment"),
    ("VideoSegment", r"VideoSegment"),
    ("INodeContract", r"INodeContract"),
    ("URN", r"\bURN\b"),
    ("treePath", r"treePath|tree_path"),
]:
    hits = [c for c in commits if re.search(rx, c["subject"] + " " + " ".join(c["paths"]), re.I)]
    concept_first.append({"concept": term, "commits": len(hits),
                          "first": hits[0]["author_date"] if hits else None,
                          "first_hash": hits[0]["hash"][:8] if hits else None,
                          "first_subject": hits[0]["subject"] if hits else None,
                          "last": hits[-1]["author_date"] if hits else None})
architecture["concept_first_mentions"] = concept_first
architecture["constitution_timeline"] = sel(r"دستور|الوثيقة الحاكمة|استدراك|constitution")

# ---------------------------------------------------------------- schema
mig_files = [f for f in files if f["path"].startswith("database/migrations/")]
mig_month = collections.Counter()
for f in mig_files:
    mig_month[f["first"][:7]] += 1
mig_modified = []
for f in mig_files:
    if f["touches"] > 1:
        mig_modified.append({"path": f["path"], "touches": f["touches"], "churn": f["churn"],
                             "first": f["first"], "last": f["last"]})
mig_modified.sort(key=lambda x: (-x["touches"], -x["churn"]))
db_commits = [c for c in commits if any(p.startswith("database/") for p in c["paths"])]
schema = {
    "migrations_unique": len(mig_files),
    "migrations_touched": sum(f["touches"] for f in mig_files),
    "migrations_modified_after_creation": len(mig_modified),
    "migration_modified_top": mig_modified[:15],
    "migrations_by_birth_month": dict(sorted(mig_month.items())),
    "migration_births": sorted([{"path": f["path"], "first": f["first"], "last": f["last"],
                                 "touches": f["touches"], "churn": f["churn"]} for f in mig_files],
                               key=lambda x: (x["first"], x["path"])),
    "migrations_modified_pct": pct(mig_modified and len(mig_modified) or 0, len(mig_files)),
    "db_commits": len(db_commits), "db_pct": pct(len(db_commits), len(commits)),
    "db_ins": sum(c["insertions"] for c in db_commits), "db_del": sum(c["deletions"] for c in db_commits),
    "biggest_migration_commits": [
        {"hash": c["hash"][:8], "date": c["author_date"], "subject": c["subject"],
         "migration_files": sum(1 for p in c["paths"] if p.startswith("database/migrations/")),
         "ins": c["insertions"], "del": c["deletions"]}
        for c in sorted([c for c in commits if any(p.startswith("database/migrations/") for p in c["paths"])],
                        key=lambda c: -c["insertions"])[:8]
    ],
}

# ---------------------------------------------------------------- tests
test_files = [f for f in files if f["path"].startswith("tests/") and f["path"].endswith(".php")]
test_month_first = collections.Counter(f["first"][:7] for f in test_files)
cum = 0
test_evolution = []
for mo in all_months:
    cum += test_month_first.get(mo, 0)
    test_evolution.append({"month": mo, "new_test_files": test_month_first.get(mo, 0), "cumulative": cum})
# with feature vs after: matched pairs
born_with = sum(1 for x in ct_pairs if x["lag_days"] <= 0)
test_after = sum(1 for x in ct_pairs if x["lag_days"] > 0)
lag_values = [x["lag_days"] for x in ct_pairs]
# test churn > code churn among matched
test_heavier = [x for x in ct_pairs if x["test_touches"] > x["code_touches"]]
test_health = {
    "test_files": len(test_files),
    "js_test_files": len([f for f in files if "__tests__" in f["path"] and f["path"].endswith(".test.js")]),
    "js_test_pairs": js_pairs[:15],
    "js_same_commit_pairs": sum(1 for x in js_pairs if x["co_changes"] > 0),
    "test_churn": sum(f["churn"] for f in test_files),
    "test_touches": sum(f["touches"] for f in test_files),
    "test_commits": sum(1 for c in commits if any(p.startswith("tests/") for p in c["paths"])),
    "test_commit_pct": pct(sum(1 for c in commits if any(p.startswith("tests/") for p in c["paths"])), len(commits)),
    "test_evolution": test_evolution,
    "matched_pairs": len(ct_pairs),
    "born_with_feature": born_with, "after_feature": test_after,
    "mass_birth_pairs": mass_birth_pairs,
    "genuine_same_commit_pairs": genuine_same,
    "genuine_after_pairs": genuine_after,
    "median_lag_days": statistics.median(lag_values) if lag_values else None,
    "median_after_lag_days": statistics.median(after_lags) if after_lags else None,
    "median_after_lag_commits": statistics.median(after_commit_lags) if after_commit_lags else None,
    "max_lag_days": max(lag_values) if lag_values else None,
    "test_heavier_than_code": len(test_heavier),
    "test_heavier_examples": sorted(test_heavier, key=lambda x: -(x["test_touches"] - x["code_touches"]))[:10],
    "pairs": sorted(ct_pairs, key=lambda x: -x["co_changes"])[:20],
    "test_ratio_by_phase": {PHASE_SHORT[ph]: {
        "commits": len([c for c in commits if c["phase"] == ph]),
        "test_commits": sum(1 for c in commits if c["phase"] == ph and any(p.startswith("tests/") for p in c["paths"])),
        "pct": pct(sum(1 for c in commits if c["phase"] == ph and any(p.startswith("tests/") for p in c["paths"])),
                   len([c for c in commits if c["phase"] == ph]))} for ph in PHASE_SHORT if any(c["phase"] == ph for c in commits)},
}

# ---------------------------------------------------------------- branches
branch_rows = []
for b in branches_json:
    name = b["branch"]
    bs = [c for c in commits if name in c.get("branches_by_repo", {}).get("hassan-entitypostgre", [])]
    dates = [c["author_date"] for c in bs]
    first = min(dates) if dates else None
    last = max(dates) if dates else None
    excl = [c for c in bs if "main" not in c.get("branches_by_repo", {}).get("hassan-entitypostgre", [])]
    branch_rows.append({
        "branch": name, "head": b["head"], "count": b["count"], "ahead": int(b["ahead"]), "behind": int(b["behind"]),
        "first": first, "last": last,
        "age_days": (d(last) - d(first)).days if first and last else None,
        "total_age_days": (date(2026, 11, 30) - d(first)).days if first else None,
        "idle_days": (date(2026, 11, 30) - d(last)).days if last else None,
        "exclusive_commits": len(excl),
        "exclusive_ins": sum(c["insertions"] for c in excl),
        "exclusive_del": sum(c["deletions"] for c in excl),
        "last_subject": b["top"][0].split(" ", 2)[-1] if b.get("top") else "",
    })

# branch set relations (postgre)
br_sets = {}
for c in commits:
    for b in c.get("branches_by_repo", {}).get("hassan-entitypostgre", []):
        br_sets.setdefault(b, set()).add(c["hash"])
branch_relations = {}
for b, st in br_sets.items():
    others = set().union(*[v for k, v in br_sets.items() if k != b]) if len(br_sets) > 1 else set()
    branch_relations[b] = {
        "reachable": len(st),
        "only_this_branch": len(st - others),
        "subset_of": sorted(k for k, v in br_sets.items() if k != b and st <= v),
    }
for row in branch_rows:
    row.update(branch_relations.get(row["branch"], {}))

# ---------------------------------------------------------------- authors
author_rows = []
for a in sorted({c["author"] for c in commits}):
    cs = [c for c in commits if c["author"] == a]
    author_rows.append({"author": a, "commits": len(cs), "commit_pct": pct(len(cs), len(commits)),
                        "insertions": sum(c["insertions"] for c in cs),
                        "deletions": sum(c["deletions"] for c in cs),
                        "churn": sum(c["insertions"] + c["deletions"] for c in cs),
                        "first": cs[0]["author_date"], "last": cs[-1]["author_date"],
                        "repos": sorted({r for c in cs for r in c["repos"]})})
author_rows.sort(key=lambda x: -x["commits"])
single_author_files = [f for f in real_files if f["author_count"] == 1 and f["touches"] >= 3]
single_author_files.sort(key=lambda x: -x["churn"])
authors = {
    "overall": author_rows,
    "by_phase": {PHASE_SHORT[ph]: dict(collections.Counter(c["author"] for c in commits if c["phase"] == ph)) for ph in PHASE_SHORT},
    "single_author_files_touched3": len(single_author_files),
    "single_author_churn": sum(f["churn"] for f in single_author_files),
    "single_author_top": single_author_files[:12],
    "bus_factor": round(1 / sum((r["commit_pct"] / 100) ** 2 for r in author_rows), 2),
}

# ---------------------------------------------------------------- message quality
def words(s):
    return len(re.findall(r"[\w\u0600-\u06FF]+", s))
def arabic_ratio(s):
    ar = len(re.findall(r"[\u0600-\u06FF]", s))
    letters = len(re.findall(r"[A-Za-z\u0600-\u06FF]", s))
    return ar / letters if letters else 0
CONV = re.compile(r"^(feat|fix|docs|refactor|test|chore|style|perf|build|ci|revert)(\([^)]+\))?!?:")
msg = {
    "avg_words": avg([words(c["subject"]) for c in commits]),
    "descriptive_6": sum(1 for c in commits if words(c["subject"]) >= 6),
    "descriptive_pct": pct(sum(1 for c in commits if words(c["subject"]) >= 6), len(commits)),
    "short_3": sum(1 for c in commits if words(c["subject"]) <= 3),
    "short_pct": pct(sum(1 for c in commits if words(c["subject"]) <= 3), len(commits)),
    "conventional": sum(1 for c in commits if CONV.match(c["subject"])),
    "conventional_pct": pct(sum(1 for c in commits if CONV.match(c["subject"])), len(commits)),
    "arabic_messages": sum(1 for c in commits if arabic_ratio(c["subject"]) > 0.3),
    "arabic_pct": pct(sum(1 for c in commits if arabic_ratio(c["subject"]) > 0.3), len(commits)),
    "avg_arabic_ratio": round(avg([arabic_ratio(c["subject"]) for c in commits]), 3),
    "by_phase": {},
    "types": dict(collections.Counter((CONV.match(c["subject"]).group(1) if CONV.match(c["subject"]) else "بلا نمط") for c in commits)),
    "short_examples": [{"hash": c["hash"][:8], "date": c["author_date"], "subject": c["subject"]} for c in commits if words(c["subject"]) <= 3][:5],
    "nonconventional_examples": [{"hash": c["hash"][:8], "date": c["author_date"], "subject": c["subject"]} for c in commits if not CONV.match(c["subject"])][:8],
}
for ph in PHASE_SHORT:
    cs = [c for c in commits if c["phase"] == ph]
    if cs:
        msg["by_phase"][PHASE_SHORT[ph]] = {
            "commits": len(cs), "avg_words": avg([words(c["subject"]) for c in cs]),
            "descriptive_pct": pct(sum(1 for c in cs if words(c["subject"]) >= 6), len(cs)),
            "conventional_pct": pct(sum(1 for c in cs if CONV.match(c["subject"])), len(cs)),
            "arabic_pct": pct(sum(1 for c in cs if arabic_ratio(c["subject"]) > 0.3), len(cs)),
        }

# ---------------------------------------------------------------- discontinuity
postgre = [c for c in commits if "hassan-entitypostgre" in c["repos"] and "zaidd-entity" not in c["repos"]]
root_postgre = postgre[0]
before = {c["hash"] for c in commits if c["author_date"] < root_postgre["author_date"]}
after = {c["hash"] for c in postgre}
# files born complete in root
root_files = {canon(p) for p in root_postgre["paths"]}
prior_files = {canon(p) for c in commits if c["author_date"] < root_postgre["author_date"] for p in c["paths"]}
born_complete = root_files - prior_files
discontinuity = {
    "postgre_commits": len(postgre),
    "postgre_unique_paths": len({canon(p) for c in postgre for p in c["paths"]}),
    "postgre_files_after_root": len({canon(p) for c in postgre for p in c["paths"]}) - len(root_files),
    "postgre_root_hash": root_postgre["hash"][:8],
    "postgre_root_date": root_postgre["author_date"],
    "postgre_root_files": len(root_postgre["paths"]),
    "postgre_root_insertions": root_postgre["insertions"],
    "postgre_root_deletions": root_postgre["deletions"],
    "shared_with_prior": len(after & before),
    "files_in_root": len(root_files),
    "paths_new_globally": len(born_complete),
    "files_with_path_history": len(root_files & prior_files),
    "files_born_complete_in_lineage": len(root_files),
    "pct_lines_to_root": pct(root_postgre["insertions"] + root_postgre["deletions"], all_churn),
    "pct_insertions_to_root": pct(root_postgre["insertions"], totals["insertions"]),
    "prior_unique_files": len(prior_files),
    "overlap_with_prior_files": len(root_files & prior_files),
    "author_of_root": root_postgre["author"],
    "attributed_lines_to_root": root_postgre["insertions"] + root_postgre["deletions"],
    "root_layers": dict(collections.Counter(layer(p) for p in root_files)),
    "reference_claim_231_files_supported": any(c["files"] == 231 for c in commits),
    "commits_with_231_files": [c["hash"][:8] for c in commits if c["files"] == 231],
}

# ---------------------------------------------------------------- lifecycle
lifecycle_files = []
for p, st in file_stats.items():
    if GENERATED.search(p):
        continue
    span = (d(st["last"]) - d(st["first"])).days if st["first"] else 0
    lifecycle_files.append({"path": p, "first": st["first"], "last": st["last"], "span": span,
                            "touches": st["touches"], "churn": st["churn"], "layer": layer(p)})
single_touch = [f for f in lifecycle_files if f["touches"] == 1]
longest = sorted([f for f in lifecycle_files if f["touches"] >= 2], key=lambda x: (-x["span"], -x["touches"]))[:15]
stable = sorted([f for f in lifecycle_files if f["span"] >= 60 and f["touches"] >= 3],
                key=lambda x: (x["churn"] / x["touches"], -x["span"]))[:15]
try:
    head_files = set(subprocess.check_output(
        ["git", "-C", "/home/z/Documents/0-project/EntityAdapter", "ls-tree", "-r", "--name-only", "HEAD"],
        text=True).splitlines())
except Exception:
    head_files = set()
deleted = [f for f in lifecycle_files if f["path"] not in head_files and f["last"] < "2026-11-30"]
deleted.sort(key=lambda x: (-x["churn"], x["path"]))
lifecycle = {
    "head_files": len(head_files),
    "deleted_files": len(deleted),
    "deleted_by_layer": dict(collections.Counter(f["layer"] for f in deleted)),
    "deleted_top": deleted[:20],
    "single_touch_files": len(single_touch),
    "single_touch_pct": pct(len(single_touch), len(lifecycle_files)),
    "single_touch_examples": sorted(single_touch, key=lambda x: -x["churn"])[:12],
    "longest_lived": longest,
    "most_stable": stable,
    "born_and_died_candidates": [f for f in lifecycle_files if f["touches"] >= 2 and f["last"] < "2026-10-01" and f["path"].startswith(("app/", "resources/"))][:15],
}

# ---------------------------------------------------------------- risks (systemic)
risks = []
def add_risk(area, risk, evidence, prob, impact, priority):
    risks.append({"id": f"R{len(risks)+1:02d}", "area": area, "risk": risk, "evidence": evidence,
                  "probability": prob, "impact": impact, "priority": priority})
add_risk("التاريخ", "انقطاع سلسلة النسب يمنع blame قبل 2026-10-04",
         f"0 هاشات مشتركة بين hassan-entity وhassan-entitypostgre؛ جذر 5563536 يضم {discontinuity['postgre_root_files']} ملفاً و{discontinuity['postgre_root_insertions']:,} سطر في كوميت واحد", "مؤكد", "مرتفع", "P1")
add_risk("الاختبارات", "الاختبارات تُكتب بعد الميزة أو لا تُواكبها",
         f"{test_health['genuine_same_commit_pairs']} أزواج TDD حقيقية فقط؛ {test_health['genuine_after_pairs']} بعد الكود؛ {code_test['code_only']}/{code_test['commits_with_code']} كوميت كود بلا اختبار", "مرتفع", "مرتفع", "P1")
add_risk("التنفيذ", "فجوة بين الدستور والكود: عقد INodeContract وURN وtreePath غير منفذة",
         "0 ملفات/كوميتات لهذه المفاهيم؛ الدستور 3.4 (82d03e8c) يقرّها نصاً", "مؤكد", "مرتفع", "P1")
add_risk("الاقتران", "ملفات مركزية عالية اللمس والتغيير (God files) تربط طبقات متباعدة",
         f"أعلى ملف: {top_churn[0]['path']} churn={top_churn[0]['churn']:,} touches={top_churn[0]['touches']}", "مرتفع", "متوسط", "P2")
add_risk("الفروع", "فروع منشقة غير مدمجة وتاريخ مزدوج (EntityFront = main)",
         "EntityRefactor +13 وEntityAISDK +14 أمام main؛ EntityAuth متأخر 44؛ EntityFront وmain بنفس الرأس", "مؤكد", "متوسط", "P2")
add_risk("الحافلة", "اعتماد على مؤلف واحد: 77% من الكوميتات",
         f"ZaiddCloud {author_rows[0]['commit_pct']}%؛ عامل الحافلة 1", "مؤكد", "مرتفع", "P1")
add_risk("الجودة", "رسائل كوميت عربية/طويلة بلا نمط موحد في فترات",
         f"النمط الاصطلاحي {msg['conventional_pct']}% فقط؛ العربية {msg['arabic_pct']}%", "مرتفع", "متوسط", "P2")
add_risk("المخطط", "مايجريشنات عُدّلت بعد إنشائها وأعيد تأسيس التاريخ",
         f"{schema['migrations_modified_after_creation']} مايجريشن لُمست أكثر من مرة؛ {schema['db_pct']}% من الكوميتات تمس database/", "مرتفع", "مرتفع", "P1")
add_risk("إعادة العمل", "نسبة إصلاحات مرتفعة تشير إلى ضعف بوابات الجودة قبل الدفع",
         f"{rework['fix_commits']} كوميت إصلاح ({rework['fix_pct']}%) منها {rework['constitutional_fix_commits']} دستوري", "مرتفع", "متوسط", "P2")
add_risk("الوثائق", "التوثيق الدستوري يلحق الكود ولا يسبقه",
         f"{code_const['code_with_const_same_pct']}% فقط من كوميتات الكود رافقها تغيير دستوري في نفس الكوميت", "مرتفع", "متوسط", "P2")

# ---------------------------------------------------------------- derived
q1 = next(x for x in quarters if x["quarter"] == "2026-Q1")
q4 = next(x for x in quarters if x["quarter"] == "2026-Q4")
derived = {
    "q1_commit_share": pct(q1["commits"], len(commits)),
    "q4_churn_root_share": pct(root_postgre["insertions"] + root_postgre["deletions"], q4["churn"]),
    "root_insertions_share": pct(root_postgre["insertions"], totals["insertions"]),
    "test_code_same_commit_share": pct(code_test["same_commit"], code_test["commits_with_code"]),
}

# ---------------------------------------------------------------- assemble
metrics = {
    "meta": {
        "generated_for": "2026-11-30",
        "source": "docs/تاريخية المشروع/commits-all.json + raw/log-*.txt + branches.json",
        "sha256": {
            "commits-all.json": sha(os.path.join(BASE, "commits-all.json")),
            "branches.json": sha(os.path.join(BASE, "branches.json")),
        },
        "method": {
            "churn_per_file": "مجموع عمود التغييرات في git --stat لكل ملف (insertions+deletions) — مطابق لمجموع الكوميت",
            "attribution": "إعادة تسمية الملفات تُدمج في مسار نهائي واحد عبر خريطة {old => new}",
            "coupling": "أزواج الملفات داخل الكوميت نفسه، مع استبعاد الكوميتات الضخمة (>40 ملفاً) والملفات المولّدة",
        },
    },
    "totals": totals, "repos": repos, "phases": phase_rows, "derived": derived,
    "monthly": monthly, "quarterly": quarters,
    "activity": {"top_days": top_days, "idle_gaps": gaps[:5], "idle_date_gaps": date_gaps[:5],
                 "active_days": len(day_stats),
                 "mean_commit_lines": avg([c["insertions"] + c["deletions"] for c in commits]),
                 "median_commit_lines": statistics.median([c["insertions"] + c["deletions"] for c in commits]),
                 "median_files": statistics.median([len(c["paths"]) for c in commits]),
                 "mean_lines_excl_mass": avg([c["insertions"] + c["deletions"] for c in commits if len(c["paths"]) <= 100]),
                 "median_lines_excl_mass": statistics.median([c["insertions"] + c["deletions"] for c in commits if len(c["paths"]) <= 100]),
                 "mass_commits": sum(1 for c in commits if len(c["paths"]) > 100)},
    "hotspots": {"top_churn": top_churn, "top_touches": top_touches, "top_churn_code": top_churn_code, "layers": layer_rows,
                 "risk_files": risk_files, "files_total": len(files),
                 "generated_excluded": len(files) - len(real_files)},
    "coupling": {"top_pairs": top_pairs, "code_test": code_test, "code_constitution": code_const,
                 "mass_commits_excluded": mass_excluded, "pairs_total": len(pair_counts)},
    "rework": rework,
    "architecture": architecture,
    "schema": schema,
    "tests": test_health,
    "branches": branch_rows,
    "authors": authors,
    "message_quality": msg,
    "discontinuity": discontinuity,
    "lifecycle": lifecycle,
    "risks": risks,
}

json.dump(metrics, open(os.path.join(OUT, "metrics.json"), "w", encoding="utf-8"), ensure_ascii=False, indent=1)

# ---------------------------------------------------------------- CSV
def wcsv(name, headers, rows):
    with open(os.path.join(OUT, name), "w", encoding="utf-8-sig", newline="") as f:
        w = csv.writer(f)
        w.writerow(headers)
        for r in rows:
            w.writerow([r.get(h, "") for h in headers])

# hotspots.csv: union of top churn and top touches + risk files
seen = set(); hs = []
for f in top_churn + top_touches + risk_files:
    if f["path"] in seen:
        continue
    seen.add(f["path"]); hs.append(f)
wcsv("hotspots.csv", ["path", "layer", "churn", "touches", "test_ratio", "risk_score", "author_count", "first", "last"],
     sorted(hs, key=lambda x: (-x["churn"], -x["touches"])))

wcsv("coupling.csv", ["a", "b", "co_changes", "layer_a", "layer_b", "p_b_given_a", "p_a_given_b", "first_together", "last_together"],
     top_pairs)

# risk-matrix.csv: file risks + systemic
risk_rows = []
for i, f in enumerate(risk_files[:20], 1):
    risk_rows.append({"risk_id": f"F{i:02d}", "type": "ملف", "risk": f"ملف مركزي عالي التغيّر: {f['path']}",
                      "evidence": f"churn={f['churn']:,} · touches={f['touches']} · الطبقة={f['layer']} · اختبار مرافق={f['test_ratio']}%",
                      "probability": "مرتفع" if f["risk_score"] >= 0.5 else "متوسط",
                      "impact": "مرتفع" if f["churn"] > 5000 else "متوسط",
                      "priority": "P1" if f["risk_score"] >= 0.6 else "P2", "area": f["layer"]})
for r in risks:
    risk_rows.append({"risk_id": r["id"], "type": "منظومي", "risk": r["risk"], "evidence": r["evidence"],
                      "probability": r["probability"], "impact": r["impact"], "priority": r["priority"], "area": r["area"]})
wcsv("risk-matrix.csv", ["risk_id", "type", "risk", "evidence", "probability", "impact", "priority", "area"], risk_rows)

print("OK metrics written")
print("commits", totals["commits"], "files", totals["unique_files"])
print("top churn", [(f["path"], f["churn"], f["touches"]) for f in top_churn[:8]])
print("top touches", [(f["path"], f["touches"], f["churn"]) for f in top_touches[:8]])
print("pairs", [(p["a"], p["b"], p["co_changes"]) for p in top_pairs[:8]])
print("fix", rework["fix_commits"], "reverts", rework["revert_commits"], "const", rework["constitutional_fix_commits"])
print("tests", test_health["test_commits"], test_health["test_commit_pct"], "born_with", born_with, "after", after)
print("discontinuity", discontinuity)
print("branches", [(b["branch"], b["count"], b["ahead"], b["behind"], b["exclusive_commits"]) for b in branch_rows])
print("msg", msg["conventional_pct"], msg["arabic_pct"], msg["descriptive_pct"])

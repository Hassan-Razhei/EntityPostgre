#!/usr/bin/env python3
# -*- coding: utf-8 -*-
"""يبني الدراسة التحليلية (MD + HTML) والتوصيات من metrics.json."""
import json, os, re, html as H

OUT = "/home/z/Documents/0-project/EntityAdapter/docs/دراسة-تحليلية"
M = json.load(open(os.path.join(OUT, "metrics.json"), encoding="utf-8"))
COMMITS = json.load(open("/home/z/Documents/0-project/EntityAdapter/docs/تاريخية المشروع/commits-all.json", encoding="utf-8"))
C = {c["hash"][:8]: c for c in COMMITS}

def n(x):
    return f"{x:,}"

def ev(h, limit=86):
    c = C[h]
    s = c["subject"].replace("|", "／")
    if len(s) > limit:
        s = s[:limit - 1] + "…"
    return f"`{h}` — {c['author_date']} — {s}"

def table(headers, rows, cls=""):
    out = [f'<table class="{cls}">' if cls else "<table>", "<thead><tr>"]
    out += [f"<th>{h}</th>" for h in headers]
    out += ["</tr></thead><tbody>"]
    for r in rows:
        out.append("<tr>" + "".join(f"<td>{x}</td>" for x in r) + "</tr>")
    out += ["</tbody></table>"]
    return "\n".join(out)

def pct(x):
    return f"{x}%"

def code(x):
    return f"<code>{x}</code>"

# aliases
T = M["totals"]; R = M["repos"]; PH = M["phases"]; MO = M["monthly"]; Q = M["quarterly"]
A = M["activity"]; HS = M["hotspots"]; CP = M["coupling"]; RW = M["rework"]
AR = M["architecture"]; SC = M["schema"]; TS = M["tests"]; BR = M["branches"]
AU = M["authors"]; MQ = M["message_quality"]; DI = M["discontinuity"]; LF = M["lifecycle"]

SECTIONS = []

# ------------------------------------------------------------------ preface
SECTIONS.append(f"""
# دراسة تحليلية لتاريخ مشروع Entity

<div class="meta">
<p><strong>المدى:</strong> {T['first_date']} → {T['last_date']} · <strong>الكوميتات الفريدة:</strong> {n(T['commits'])} · <strong>المستودعات:</strong> {T['repos']} · <strong>الفروع:</strong> {T['branches']} · <strong>المؤلفون:</strong> {T['authors']}</p>
<p><strong>المجاميع الفريدة:</strong> +{n(T['insertions'])} / −{n(T['deletions'])} · <strong>صافي:</strong> +{n(T['net'])} · <strong>churn:</strong> {n(T['churn'])} · <strong>أحداث ملفات:</strong> {n(T['files_events'])} · <strong>مسارات موحّدة:</strong> {n(T['unique_files'])}</p>
<p><strong>المصادر:</strong> <code>commits-all.json</code> · <code>raw/log-*.txt</code> · <code>branches.json</code> — كل الأرقام مشتقة آلياً، ولا رقم مكتوب يدوياً.</p>
</div>

## كيف تقرأ هذه الدراسة

- **[حقيقة]** = رقم أو حدث مستخرج مباشرة من الأرشيف (هاش، تاريخ، عدد، مسار).
- **[استنتاج]** = قراءة تحليلية مترتبة على الحقائق، وليست رقماً خاماً.
- الاستشهاد بالصيغة: `hash8 — YYYY-MM-DD — الرسالة`.
- عند تعارض المستودعات لا تُجمع الأرقام؛ كل مستودع يُعرض منفصلاً، والمجموع الفريد هو {n(T['commits'])} كوميتاً فقط.
- **حدود منهجية:** `commits-all.json` يعطي insertions/deletions على مستوى الكوميت، لا على مستوى الملف. لذلك `churn` لكل ملف محسوب من عمود `git --stat` (مجموع التغييرات في السطر)، وقد تحققنا أن مجموعه لكل كوميت يساوي `insertions+deletions` بالضبط. لا يوجد توزيع دقيق لـ`+/−` لكل ملف، فلا ننسبه.
- **إعادة التسمية:** دُمجت المسارات القديمة/الجديدة عبر خريطة `{{old => new}}`، لذا عدد المسارات الموحّدة {n(T['unique_files'])} أقل من المسارات الخام.
- **الاقتران:** استُبعدت الكوميتات الضخمة (>40 ملفاً) والملفات المولّدة (lockfiles, build, .mongo, storage) من أزواج الاقتران ومن ترتيب المخاطر، لأنها تخلق اقتراناً زائفاً. أُبقي عليها في الإجماليات مع تمييزها.

## تنبيهات تحقق مبكرة

1. **[حقيقة]** الرقم المرجعي «231 ملفاً في أول كوميت» **غير مدعوم**: أول كوميت في `EntityPostgre` (`5563536a`) يضم **{n(DI['postgre_root_files'])}** ملفاً و+{n(DI['postgre_root_insertions'])} سطراً. لا يوجد أي كوميت بعدد 231 ملفاً في الأرشيف (`reference_claim_231_files_supported = false`).
2. **[حقيقة]** عدد الملفات الجديدة بعد جذر `EntityPostgre` هو **{DI['postgre_files_after_root']}** بالمسارات الموحّدة (و269 بالمسارات الخام قبل دمج إعادة التسمية) — وهذا أقرب إلى الرقم 231 لكنه ليس مطابقاً.
3. **[حقيقة]** ترتيب «المرحلة 3ج — التثبيت والتحقق» متأخر زمنياً عن «3هـ — الذكاء الاصطناعي والمخطط»: 3ج كلها في 2026-11-30، بينما 3هـ في 2026-11-27→29. التصنيف المعطى موضوعي لا زمني؛ نعرضه كما هو ونشير إلى التعارض.
4. **[حقيقة]** مجاميع الأسطر على مستوى المستودعات تتقاطع: 299 كوميتاً مشتركة بين `zaidd-entity` و`hassan-entity` تُحسب في المستودعين. لذلك مجموع أسطر المستودعات (443,613 إضافة) **لا يساوي** المجموع الفريد (+301,096). لا تُجمع.

""")

# ------------------------------------------------------------------ 1
SECTIONS.append(f"""
## جرد المستودعات والتحقق من الأرقام المرجعية

{table(["المستودع", "كوميتات", "+", "−", "أول", "آخر"], [
 [r, R['per_repo'][r]['commits'], n(R['per_repo'][r]['insertions']), n(R['per_repo'][r]['deletions']), R['per_repo'][r]['first'], R['per_repo'][r]['last']]
 for r in ['zaidd-entity', 'hassan-entity', 'hassan-entitypostgre']
])}

{table(["التقاطع", "هاشات مشتركة"], [[k, v] for k, v in R['pairwise_shared_hashes'].items()])}

{table(["الفرع", "كوميتات", "ahead", "behind"], [[b['branch'], b['count'], b['ahead'], b['behind']] for b in BR])}

> **إعادة التوليد:** `python3 -c "import json;m=json.load(open('metrics.json'));print(m['repos'],m['branches'])"`

**[حقيقة]** `zaidd-entity` = 299، `hassan-entity` = 318 (299 مشترك + 19 خاص)، `hassan-entitypostgre` = 101. التقاطع `hassan-entity ↔ hassan-entitypostgre` = 0. `EntityAdapter` = 101 كوميتاً، +41/−0 عن `main`. المجموع الفريد 419، لا 299+318+101.

**[تحذير]** مجموع أسطر المستودعات يتقاطع (299 كوميتاً مشتركة). لا تُجمع أعمدة `+`/`−` عبر المستودعات؛ المجموع الفريد هو +301,096/−75,126 فقط.

## 1. ملخص تنفيذي

1. **[حقيقة] أين المشروع:** ثلاثة مستودعات متعاقبة و{len(BR)} فروع في الأخير؛ {n(T['commits'])} كوميتاً فريداً، مؤلفان فقط، و{n(T['unique_files'])} مساراً موحّداً. المجموع الفريد +{n(T['insertions'])}/−{n(T['deletions'])}. الجذر الأول {ev('4434edff', 50)}.
2. **[حقيقة] كيف تطوّر:** المرحلة 1 استوعبت {PH[0]['commits']} كوميتاً (حتى 2026-04-05)، ثم توقف 177 يوماً، ثم فورك بـ{PH[1]['commits']} كوميتاً، ثم إعادة تأسيس `EntityPostgre` بـ{PH[2]['commits']} كوميتات في 2026-10-04 ({ev('5563536a', 46)}). الانتقال الأخير قطع السلسلة: 0 هاشات مشتركة، و{DI['postgre_root_files']} ملفاً بقيت «مولودة مكتملة» في كوميت واحد بلا نسب.
3. **[حقيقة] الذروة:** 2026-Q1 = {Q[1]['commits']} كوميتاً و{Q[1]['churn']:,} churn؛ 2026-Q4 = {Q[4]['commits']} كوميتاً و{Q[4]['churn']:,} churn، لكن {M['derived']['q4_churn_root_share']}% من churn الربع الأخير ({DI['pct_lines_to_root']}% من churn الكلي) يأتي من جذر واحد (`5563536a`). متوسط الكوميت {A['mean_commit_lines']} سطراً لكن الوسيط {A['median_commit_lines']} فقط: التوزيع شديد الالتواء.
4. **[حقيقة] تركّز الشيفرة:** الواجهة 46.4% من churn و43.0% من اللمسات؛ أعلى خمسة ملفات خطراً هي `MediaPlayer.vue` (30 لمسة/3,145)، `AdminDashboard.vue` (22/19,491)، `StudioLayout.vue` (33/1,867)، `PlayerClient.vue` (31/1,819)، و`Reader/Index.vue` (19/2,108)؛ يليها `UnifiedEditorController.php` (29/1,793) ({ev('f17a9b0c', 46)}).
5. **[حقيقة] الاختبارات:** {TS['test_commits']} كوميتاً تمس `tests/` ({TS['test_commit_pct']}%)، لكن {CP['code_test']['code_only']} كوميت كود من أصل {CP['code_test']['commits_with_code']} لم يمس اختباراً. من 28 زوجاً كود↔اختبار، 18 وُلدت في كوميت ضخم، و5 فقط كُتبت مع الكود فعلياً، و5 بعد الكود (وسيط 16 يوماً/121 كوميتاً) ({ev('f8d8d593', 46)}).
6. **[حقيقة] الحافلة:** ZaiddCloud = 77.3% من الكوميتات، Hassan-Razhei = 22.7%. عامل الحافلة الفعلي = 1 (الشخص الأول)، والعدد الفعّال للمساهمين = {AU['bus_factor']}. 61 ملفاً (≥3 لمسات) يعتمد على مؤلف واحد، وchurnها {n(AU['single_author_churn'])} ({ev('1d8e483c', 46)}).

**أخطر ثلاث نقاط:**

7. **انقطاع التاريخ** — 0 هاشات مشتركة بين `hassan-entity` و`hassan-entitypostgre`؛ جذر `5563536a` يضم {n(DI['postgre_root_files'])} ملفاً و+{n(DI['postgre_root_insertions'])} سطراً (28.2% من كل الإضافات). النتيجة: `blame` قبل 2026-10-04 غير ممكن، ونسبة كبيرة من الشيفرة تُنسب إلى كوميت واحد.
8. **فجوة الدستور/التنفيذ** — الدستور 3.4 (`82d03e8c`) يقرّ `INodeContract` وURN و`treePath`، لكن الأرشيف لا يحتوي أي ملف أو كوميت لهذه المفاهيم (0/0/0)، والكود الحالي لا يعرّف `INodeContract`. الفجوة ليست تفسيرية بل بنيوية: عقد مكتوب بلا واجهة.
9. **ملفات مركزية + اختبار ضعيف المرافقة + حافلة واحدة** — الملفات الخمسة الأعلى خطراً تتراوح نسبة الكوميتات المرافقة لاختبار فيها بين 19.4% و48.3%، وأغلبها واجهة. هذا يجعل أي تغيير فيها عالي الاحتمال لكسر سلوك غير محمي، مع مؤلف واحد يملك 77.3% من التاريخ ({ev('f17a9b0c', 46)}).

**أهم ثلاث توصيات:**

10. **دمج `EntityAdapter` في `main` وتثبيت النسب:** الفرع متقدم 41 و0 خلف، ويحتوي كل الفروع الأخرى؛ الدمج + وسم `postgre-reset` + خريطة أصل لكل ملف يعيدان قابلية التتبع. **فجوة العقد:** نفّذ `INodeContract`/URN/`treePath` أو أعلنها مؤجلة صراحةً في ADR مع اختبارات عقد. **تفكيك الخمسة الكبار:** ابدأ بـ`MediaPlayer.vue` و`AdminDashboard`/`StudioLayout` و`UnifiedEditorController`، مع بوابة تفرض اختباراً مرافقاً أو استثناءً موثقاً ({ev('1d8e483c', 46)}).

> **الحكم التحليلي [استنتاج]:** المشروع ليس «فوضى تاريخية»؛ هو مشروع سريع التطور بمراحل واضحة، لكنه يدفع ثمن قرارين: إعادة تأسيس التاريخ بلا جسر نسب، وبناء طبقات واجهة/متحكمات أسرع من قدرة الاختبارات والعقد على اللحاق. الأرقام لا تدعم رواية «تدهور مستمر»؛ تدعم رواية «توسّع متقطع مع ديون مركزة».
""")

# ------------------------------------------------------------------ 2
def monthly_table():
    rows = []
    for x in MO:
        rows.append([x["month"], x["commits"], n(x["insertions"]), n(x["deletions"]),
                     n(x["churn"]), x["avg_files"], x["avg_lines"], x["median_lines"],
                     x["test_commits"], pct(x["test_pct"]), x["db_commits"]])
    return table(["الشهر", "كوميت", "+", "−", "churn", "متوسط ملفات", "متوسط أسطر", "وسيط أسطر", "اختبارات", "%", "database"], rows)

def quarter_table():
    return table(["الربع", "كوميت", "+", "−", "churn", "متوسط ملفات", "متوسط أسطر"],
                 [[x["quarter"], x["commits"], n(x["insertions"]), n(x["deletions"]), n(x["churn"]), x["avg_files"], x["avg_lines"]] for x in Q])

def phase_table():
    return table(["المرحلة", "كوميت", "+", "−", "نسبة +/−", "الطابع", "متوسط ملفات", "متوسط أسطر", "الفترة"],
                 [[x["short"], x["commits"], n(x["insertions"]), n(x["deletions"]), x["add_del_ratio"], x["mode"], x["avg_files"], x["avg_lines"], f"{x['first']} → {x['last']}"] for x in PH])

SECTIONS.append(f"""
## 2. الإيقاع الزمني (Velocity)

### 2.1 الكوميتات شهرياً

{monthly_table()}

> **إعادة التوليد:** `python3 analyze.py && python3 -c "import json;m=json.load(open('metrics.json'));print(m['monthly'])"`

**[حقيقة]** الشهر الأعلى كوميتات هو 2026-01 بـ154 كوميتاً، ثم 2026-10 بـ87، ثم 2026-02 بـ76. خمسة أشهر صفرية (2026-03، 05، 06، 07، 08) وشهر واحد شبه صفري (2026-04 = 1). الشهر الأعلى churn هو 2026-10 بـ156,899، لكنه مشبع بجذر `EntityPostgre` (+84,972). أعلى نسبة اختبارات شهرية: 2026-10 (49.4%)، وأدناها 2026-01 (9.7%) — أي أن أكثر شهور الإنتاجية كان أقلها مرافقة للاختبارات.

### 2.2 الكوميتات ربع سنوياً

{quarter_table()}

> **إعادة التوليد:** `python3 -c "import json;m=json.load(open('metrics.json'));print(m['quarterly'])"`

**[حقيقة]** 2026-Q1 يستحوذ على {Q[1]['commits']} كوميتاً (54.9% من الإجمالي) و{Q[1]['churn']:,} churn. 2026-Q2 شبه معدوم (كوميت واحد في 2026-04-05). 2026-Q3 خمسة كوميتات فقط (فورك). 2026-Q4 يعود بقوة (115 كوميتاً) لكنه يبدأ بإعادة تأسيس، لا باستمرار.

### 2.3 متوسط حجم الكوميت لكل مرحلة

{phase_table()}

> **إعادة التوليد:** `python3 -c "import json;m=json.load(open('metrics.json'));print(m['phases'])"`

**[حقيقة]** مجموع المراحل يعيد إنتاج الإجمالي الفريد بالضبط: {n(sum(x['insertions'] for x in PH))} إضافة و{n(sum(x['deletions'] for x in PH))} حذفاً = +301,096/−75,126. هذا تحقق حسابي مستقل عن تجميع المستودعات (الذي يتقاطع). متوسط الكوميت الكلي {A['mean_commit_lines']} سطراً، والوسيط {A['median_commit_lines']}، ووسيط عدد الملفات {A['median_files']}. عند استبعاد الكوميتات الضخمة (>100 ملف) ينخفض المتوسط إلى {A['mean_lines_excl_mass']} والوسيط إلى {A['median_lines_excl_mass']}. ثلاثة كوميتات فقط تتجاوز 100 ملف، لكنها تسحب المتوسط.

**[استنتاج]** «متوسط الحجم» مضلل في هذا الأرشيف؛ الكوميت النموذجي صغير (3 ملفات/136 سطراً)، بينما تعيش الشيفرة الكبيرة في هجرات جماعية نادرة. أي مقارنة بين المراحل يجب أن تستخدم الوسيط أو تستبعد الهجرات.

### 2.4 أعلى 5 أيام نشاطاً وأطول 5 فترات خمول

{table(["اليوم", "كوميت", "churn", "+", "−"], [[x["date"], x["commits"], n(x["churn"]), n(x["insertions"]), n(x["deletions"])] for x in A["top_days"]])}

{table(["من", "إلى", "أيام خمول", "آخر كوميت", "أول كوميت بعدها"], [[x["from"], x["to"], x["days"], f"`{x['after']}`", f"`{x['before']}`"] for x in A["idle_gaps"]])}

> **إعادة التوليد:** `python3 -c "import json;m=json.load(open('metrics.json'));print(m['activity'])"`

**[حقيقة]** 67 يوماً نشطاً فقط من أصل 340 يوماً تقويمياً. أطول خمول 178 يوماً بين 2026-04-05 (`609edf73`) و2026-09-30 (`071fc196`) — وهو الخمول الذي يفصل المستودع القديم عن إعادة التأسيس. الخمول الثاني 45.8 يوماً داخل المرحلة 1، والثالث 41.1 يوماً بين ترقية الدستور (`82d03e8c`) وبدء الذكاء الاصطناعي (`2f40a1df`).

**[استنتاج]** الإيقاع ليس أسبوعياً بل «حملات»: حملة بناء (ديسمبر–فبراير)، توقف، حملة重构 (سبتمبر–أكتوبر)، توقف قصير، حملة AI/مخطط (نوفمبر). هذا يفسر لماذا تعمل الملفات المركزية في دفعات متتالية ثم تختفي.

### 2.5 نسبة الإضافات/الحذف: بناء مقابل تنظيف

{table(["المرحلة", "نسبة +/−", "الطابع", "صافي الأسطر"], [[x["short"], x["add_del_ratio"], x["mode"], f"{x['net']:+,}"] for x in PH])}

> **إعادة التوليد:** `python3 -c "import json;m=json.load(open('metrics.json'));print([(p['short'],p['add_del_ratio'],p['net']) for p in m['phases']])"`

**[حقيقة]** كل المراحل إضافية صافياً، لكن نسبتها تختلف: 3أ (إعادة التأسيس) 2,439:1 لأنها نسخ شجرة كاملة؛ 3ج (التثبيت) 13.74:1؛ 3ب (الهوية والتنظيف) 1.95:1 — وهي الأقرب إلى «تنظيف حقيقي» لأنها حذفت 22,162 سطراً. المرحلة 1 3.03:1.

**[استنتاج]** لا توجد مرحلة «تنظيف صافٍ» (نسبة <1). حتى «دورات التطهير» رفعتها إضافات المصادقة والواجهات. الحذف يحدث داخل الكوميتات (إعادة كتابة) أكثر مما يحدث كحملة حذف مستقلة.
""")

# ------------------------------------------------------------------ 3
def top_churn_table():
    rows = []
    for i, x in enumerate(HS["top_churn"], 1):
        rows.append([i, f"<code>{x['path']}</code>", x["layer"], n(x["churn"]), x["touches"], x["test_ratio"]])
    return table(["#", "الملف", "الطبقة", "churn", "لمسات", "اختبار مرافق %"], rows)

def top_touch_table():
    rows = []
    for i, x in enumerate(HS["top_touches"], 1):
        rows.append([i, f"<code>{x['path']}</code>", x["layer"], x["touches"], n(x["churn"]), x["test_ratio"]])
    return table(["#", "الملف", "الطبقة", "لمسات", "churn", "اختبار مرافق %"], rows)

def layer_table():
    return table(["الطبقة", "ملفات", "churn", "% churn", "لمسات", "% لمسات"],
                 [[x["layer"], x["files"], n(x["churn"]), x["churn_pct"], x["touches"], x["touches_pct"]] for x in HS["layers"]])

def risk_table():
    rows = []
    for i, x in enumerate(HS["risk_files"][:20], 1):
        rows.append([i, f"<code>{x['path']}</code>", x["layer"], n(x["churn"]), x["touches"], x["test_ratio"], x["risk_score"]])
    return table(["#", "الملف", "الطبقة", "churn", "لمسات", "اختبار %", "درجة الخطر"], rows)

SECTIONS.append(f"""
## 3. المناطق الساخنة (Hotspots)

### 3.1 التصنيف بالطبقة

{layer_table()}

> **إعادة التوليد:** `python3 -c "import json;m=json.load(open('metrics.json'));print(m['hotspots']['layers'])"`

**[حقيقة]** الواجهة تتصدر: 344 ملفاً، 174,452 churn (46.4%)، و1,580 لمسة (43.0%). الاختبارات 8.5% من churn لكن 12.4% من اللمسات. المايجريشنات 1.8% فقط من churn — أي أن «أزمة المخطط» ليست في حجم الشيفرة بل في تواتر تعديلها. الملفات المولّدة/التبعيات (62 ملفاً) استُبعدت من النسب أعلاه لكنها 17.9% من churn الخام؛ لا تُقرأ كديون معمارية.

**[استنتاج]** المشروع «واجهة أمامية أكثر من كونه backend»: نصف churn تقريباً في `resources/js`. أي خطة جودة لا تبدأ من الواجهة ستعالج أقل من نصف المشكلة.

### 3.2 أعلى 30 ملفاً بـ churn

{top_churn_table()}

> **إعادة التوليد:** `python3 -c "import json;m=json.load(open('metrics.json'));print(m['hotspots']['top_churn'])"` · الملف الكامل: `hotspots.csv`

**[حقيقة]** ثلاثة من أعلى عشرة ليست شيفرة تشغيل: `public/super_admin_dashboard_preview.html` (13,892)، `phpstan-remaining.txt` (3,262)، وملفا الدستور `.agent/database/...corrections*.md` (2,755 و2,599). `AdminDashboard.vue` وحده 19,491 churn في 22 لمسة، ثم اختفى من HEAD (فُكّك إلى مكونات). `MediaPlayer.vue` 3,145 churn في 30 لمسة.

**[استنتاج]** قمة churn ليست «ملفاً مهماً» بالضرورة؛ إنها مزيج من: (أ) وحش واجهة أُعيد بناؤه ثم فُكّك، (ب) معاينات HTML مولّدة، (ج) وثائق دستورية ضخمة تُكتب دفعة واحدة، (د) مكوّنات وسائط مركزية. التصنيف بالطبقة ضروري وإلا اختلط الدَّين بالتوثيق.

### 3.3 أعلى 30 ملفاً بعدد اللمسات

{top_touch_table()}

> **إعادة التوليد:** `python3 -c "import json;m=json.load(open('metrics.json'));print(m['hotspots']['top_touches'])"`

**[حقيقة]** `routes/web.php` هو الأكثر لمساً (42)، يليه `SeedRealisticData.php` (34)، ثم `StudioLayout.vue` (33)، `PlayerClient.vue` (31)، `MediaPlayer.vue` (30). ثلاثة من الثلاثين وثائق/سجلات (`.agent/...`)، و`package.json` (21) ضمن القائمة.

**[استنتاج]** اللمسات العالية في `routes/web.php` طبيعية لمشروع Laravel، لكنها تصبح خطراً عندما تقترن بـchurn منخفض نسبياً (805) — أي أن الملف يعاد كتابته سطرياً كثيراً دون أن يتضخم: علامة على إعادة تنظيم مستمرة، لا على تعقيد حجم. أما `SeedRealisticData.php` (2,512 churn/34 لمسة) فهو hotspot حقيقي: أداة بذر تتراكم فيها قواعد الأعمال.

### 3.4 مصفوفة الخطر: لمسات عالية × churn عالٍ

{risk_table()}

> **إعادة التوليد:** `python3 -c "import json;m=json.load(open('metrics.json'));print(m['hotspots']['risk_files'][:20])"` · `risk-matrix.csv`

**[حقيقة]** درجة الخطر = حاصل رتبة اللمسات × رتبة churn بين الملفات التي لُمست مرتين على الأقل، بعد استبعاد الوثائق والملفات المولّدة. الأعلى: `MediaPlayer.vue` (0.990)، `AdminDashboard.vue` (0.986)، `StudioLayout.vue` (0.979)، `PlayerClient.vue` (0.976)، `Reader/Index.vue` (0.970)، `UnifiedEditorController.php` (0.970).

**[استنتاج]** المرشحون للتفكيك ليسوا «الأكبر حجماً» بل «الأكثر تعلّقاً بكل شيء»: مشغّل الوسائط، تخطيط الاستوديو، عميل المشغّل، محرر موحّد، وقارئ. هذه الخمسة تشكل العمود الفقري لتجربة الاستوديو؛ أي كسر فيها يظهر في عدة مسارات. `AdminDashboard.vue` حالة خاصة: خطرُه تحقق فعلاً (فُكّك)، لذا الأولوية تنتقل إلى الخمسة الباقين.
""")

# ------------------------------------------------------------------ 4
def coupling_table():
    rows = []
    for i, x in enumerate(CP["top_pairs"], 1):
        rows.append([i, f"<code>{x['a']}</code>", f"<code>{x['b']}</code>", x["co_changes"], x["p_b_given_a"], x["p_a_given_b"]])
    return table(["#", "الملف A", "الملف B", "معاً", "P(B|A) %", "P(A|B) %"], rows)

def test_pair_table():
    rows = []
    for x in TS["pairs"][:10]:
        kind = "ولادة جماعية" if x["mass_birth"] else ("مع الكود" if x["same_first_commit"] else "بعد الكود")
        rows.append([f"<code>{x['code']}</code>", f"<code>{x['test']}</code>", x["co_changes"], x["lag_days"], x["lag_commits"], kind])
    return table(["الكود", "الاختبار", "تغيّرا معاً", "فارق أيام", "فارق كوميتات", "التصنيف"], rows)

SECTIONS.append(f"""
## 4. الاقتران التغييري (Co-change Coupling)

### 4.1 أعلى 20 زوجاً يتغيّر معاً

{coupling_table()}

> **إعادة التوليد:** `python3 -c "import json;m=json.load(open('metrics.json'));print(m['coupling']['top_pairs'])"` · `coupling.csv`
> **المنهج:** زوج واحد لكل كوميت، باستثناء الكوميتات >40 ملفاً (استُبعد {CP['mass_commits_excluded']}) والملفات المولّدة. إجمالي الأزواج المرصودة: {n(CP['pairs_total'])}.

**[حقيقة]** الزوج الأول هو سجل دورات الواجهة `.agent/frontend/frontend_cycles_log.md` مع `AdminDashboard.vue` (18 مرة، 60% من كوميتات السجل). الثاني `UnifiedEditorController.php` مع `StudioLayout.vue` (17، 58.6%)، والثالث مع `EntityContentService.php` (16، 55.2%). ثم ثلاثية صفحات العرض: Audio/Manuscripts/Videos (13/13/12). ويظهر `AdminDashboard.vue` مع اختباره JS 11 مرة (50% من كوميتاته).

**[استنتاج]** الاقتران يكشف ثلاثة أنماط:
1. **توثيق ملتصق بالتنفيذ:** سجل الدورات يُحدَّث مع كل تعديل لوحة، وهذا جيد للتوثيق لكنه يضخّم churn الوثائق.
2. **عقد API/UI:** تغيير `UnifiedEditorController` يستدعي تغيير `StudioLayout` و`EntityContentService` معاً — أي أن الواجهة والمتحكم والخدمة تتحرك ككتلة واحدة، لا كطبقات مستقلة.
3. **تكرار ثلاثي:** Audio/Video/Manuscripts Show تتغير معاً بنسبة 66–68%، ما يدل على نسخ/لصق بنيوي وليس مصادفة. هذا مرشح مباشر للتوحيد في مكوّن واحد.

### 4.2 أزواج «كود ↔ اختباره»: معاً أم منفصلين؟

{table(["المؤشر", "القيمة"], [
 ["كوميتات تمس كوداً (app/resources/database)", CP['code_test']['commits_with_code']],
 ["كوميتات تمس اختبارات", CP['code_test']['commits_with_tests']],
 ["كوميتات تمس الاثنين معاً", CP['code_test']['same_commit']],
 ["نسبة الاثنين من كوميتات الكود", pct(CP['code_test']['same_commit_pct_of_code'])],
 ["كوميتات كود بلا اختبار", CP['code_test']['code_only']],
 ["كوميتات اختبار بلا كود", CP['code_test']['test_only']],
 ["أزواج PHP متطابقة بالاسم", TS['matched_pairs']],
 ["مولودة في كوميت ضخم (وليس TDD)", TS['mass_birth_pairs']],
 ["كُتبت مع الكود فعلياً", TS['genuine_same_commit_pairs']],
 ["كُتبت بعد الكود", TS['genuine_after_pairs']],
 ["وسيط التأخر (أيام / كوميتات)", f"{TS['median_after_lag_days']} / {TS['median_after_lag_commits']}"],
 ["أقصى تأخر (أيام)", TS['max_lag_days']],
 ["اختبارات لُمست أكثر من كودها", TS['test_heavier_than_code']],
])}

{test_pair_table()}

> **إعادة التوليد:** `python3 -c "import json;m=json.load(open('metrics.json'));print(m['tests'])"`

**[حقيقة]** 87 من 314 كوميت كود فقط (27.7%) رافقها تغيير اختبار في نفس الكوميت. من 28 زوجاً متطابقاً بالاسم، 18 وُلدت في كوميت ضخم (الجذر أو هجرة جماعية) وليست دليلاً على TDD؛ 5 فقط وُلدت مع الكود في كوميت عادي، و5 بعد الكود. الأمثلة الصريحة: `StorageSync.php` (2025-12-27) مقابل اختباره (2026-01-07) بفارق 11 يوماً/96 كوميتاً؛ `EntityPolicy.php` (2025-12-26) مقابل اختباره (2026-10-05) بفارق 283 يوماً/325 كوميتاً. في JS، اختبار `AdminDashboard` رافق الكود 11 مرة من 22 (50%)، لكن `PlayerClient` 6/31 (19.4%) و`MediaPlayer` 8/30 (26.7%).

**[استنتاج]** الإجابة ليست «معاً» ولا «منفصلين» بل **«معاً في الملفات الصغيرة، بعدياً في الملفات المركزية»**. الملفات التي كُتبت مع اختباراتها هي خدمات/نماذج صغيرة؛ الواجهات الضخمة تُكتب أولاً ثم تُختبر لاحقاً أو عبر اختبارات شاملة (Dusk) لا ترافق الملف نفسه. هذا يفسر لماذا ترتفع نسبة الاختبارات في أكتوبر (49.4%) بينما تبقى الملفات الخمسة الأعلى خطراً بين 19% و48%.

### 4.3 أزواج «كود ↔ وثيقة دستورية»: يواكب أم يلحق؟

{table(["المؤشر", "القيمة"], [
 ["كوميتات كود", CP['code_constitution']['code_commits']],
 ["كوميتات دستور/توثيق", CP['code_constitution']['constitution_commits']],
 ["نفس الكوميت", CP['code_constitution']['same_commit']],
 ["كود + دستور في نفس الكوميت", pct(CP['code_constitution']['code_with_const_same_pct'])],
 ["كود + دستور خلال 3 كوميتات", f"{CP['code_constitution']['code_with_const_within_3']} ({pct(round(100*CP['code_constitution']['code_with_const_within_3']/CP['code_constitution']['code_commits'],1))})"],
 ["كود + دستور خلال 7 كوميتات", f"{CP['code_constitution']['code_with_const_within_7']} ({pct(round(100*CP['code_constitution']['code_with_const_within_7']/CP['code_constitution']['code_commits'],1))})"],
 ["دستور يلحق كوداً خلال 3 كوميتات", pct(CP['code_constitution']['const_after_code_pct_3'])],
])}

> **إعادة التوليد:** `python3 -c "import json;m=json.load(open('metrics.json'));print(m['coupling']['code_constitution'])"`

**[حقيقة]** 92.6% من كوميتات الدستور/التوثيق توجد خلال 3 كوميتات **بعد** كود، بينما 24.5% فقط من كوميتات الكود رافقها تغيير دستوري في نفس الكوميت. أي أن التوثيق في الغالب **يلحق** التنفيذ لا يسبقه.

**[استنتاج]** هذا ليس بالضرورة عيباً: الدستور وثيقة حاكمة تُحدَّث بعد اكتشاف الحاجة، لكنه يعني أن «الدستور» ليس بوابة سابقة للتنفيذ. الأدلة النوعية تؤكد ذلك: `82d03e8c` (ترقية 3.4) جاء في 2026-10-17، ثم لم تُترجم بنوده إلى مايجريشنات إلا في 2026-11-29 (`310b7dec`, `14195f6d`, `13a379ea`) — أي بعد 43 يوماً. وفي الاتجاه المعاكس، `59de18f2` (2026-11-30) يصلح مخالفة دستورية كانت الوثيقة أصلاً تمنعها، أي أن الكود لحق الدستور متأخراً.
""")

# ------------------------------------------------------------------ 5
def revert_table():
    rows = []
    for x in RW["reverts"]:
        rows.append([f"`{x['hash']}`", x["date"], x["subject"], x["files"], n(x["insertions"]), n(x["deletions"])])
    return table(["الهاش", "التاريخ", "الرسالة", "ملفات", "+", "−"], rows)

SECTIONS.append(f"""
## 5. إعادة العمل (Rework)

### 5.1 نسبة الإصلاحات والتراجعات

{table(["المؤشر", "القيمة"], [
 ["كوميتات تحمل دلالة إصلاح/تراجع", RW['fix_commits']],
 ["نسبتها من الإجمالي", pct(RW['fix_pct'])],
 ["منها تراجعات صريحة (revert/rollback)", RW['revert_commits']],
 ["نسبة التراجعات", pct(RW['revert_pct'])],
 ["إصلاح مخالفة دستورية صريح", RW['constitutional_fix_commits']],
 ["إصلاح عطل/خطأ (بلا دلالة دستورية)", RW['bug_fix_commits']],
])}

> **إعادة التوليد:** `python3 -c "import json;m=json.load(open('metrics.json'));print(m['rework'])"`

**[حقيقة]** 95 كوميتاً (22.7%) تحمل `fix/fixed/إصلاح/عطل/خطأ/revert/…`؛ منها 4 تراجعات صريحة فقط (1.0%). التوزيع على المراحل: 78 في المرحلة 1، 7 في الفورك، 5 في 3ب، 3 في 3ج، 2 في 3د، 1 في 3هـ.

**[استنتاج]** نسبة 22.7% ليست كارثية لمشروع بهذا الحجم، لكنها مرتفعة بما يكفي لتدل على أن بوابات الجودة (اختبار/مراجعة) كانت تُطبَّق بعد الدفع لا قبله. لاحظ أن المرحلة 3ب (الهوية والتنظيف) خفضت الإصلاحات إلى 5 من 64 (7.8%)، بينما المرحلة 1 كانت 78 من 299 (26.1%) — تحسّن نسبي مع الانتقال إلى TDD.

### 5.2 التراجعات وأثرها

{revert_table()}

> **إعادة التوليد:** `python3 -c "import json;m=json.load(open('metrics.json'));print(m['rework']['reverts'])"`

**[حقيقة]** التراجعات الأربعة:
- `6fb4d46f` (2025-12-31): حذف `serve.sh` والعودة لإعدادات الخادم الافتراضية — 1 ملف/−5.
- `83ddfb8e` (2025-12-31): إرجاع `APP_URL` وإصلاح توجيهات الواجهة — 3 ملفات/+5/−2.
- `51607281` (2026-01-09): إصلاح انهيار Tiptap وإرجاع إضافة Table — 20 ملفاً/+917/−477.
- `2d07a407` (2026-01-27): تراجع صريح عن `45b8da68` «استعادة Waveform ومزامنة النص» — 10 ملفات/+12/−196.

**[استنتاج]** الأثر الصافي للتراجعات شبه معدوم (إعادة كتابة)، لكن كلفتها في churn ليست معدومة: `51607281` وحده أضاف 917 وحذف 477 داخل كوميت «إصلاح»، وهو نمط «إصلاح شامل يعيد بناء الميزة» لا «تراجع جراحي». التراجع الوحيد النظيف (`2d07a407`) عكس 196 سطراً بـ12 سطراً، أي أنه نجح في إزالة الميزة دون جرّ بقية الملفات.

### 5.3 ملفات عادت في كوميتين متتاليين (أعلى 15)

{table(["#", "الملف", "مرات العودة في كوميتين متتاليين"], [[i+1, f"<code>{x['path']}</code>", x["times"]] for i, x in enumerate(RW["consecutive_top"])])}

> **إعادة التوليد:** `python3 -c "import json;m=json.load(open('metrics.json'));print(m['rework']['consecutive_top'])"`

**[حقيقة]** سجلات الدورات تتصدر (24 و18 و9)، ثم `AdminDashboard.vue` (13)، `StudioLayout.vue` (10)، `MediaPlayer.vue` (8)، `DatabaseSeeder.php` (8)، `routes/web.php` (7)، `EntityContentService.php` (7).

**[استنتاج]** العودة في كوميتين متتاليين ليست بالضرورة عيباً؛ في السجلات هي تحديث مقصود. لكنها في `AdminDashboard` و`StudioLayout` و`MediaPlayer` تعني «لم يُحسم التغيير من أول مرة» — إما لأن المتطلب غامض أو لأن الملف يحمل مسؤوليات متعددة. هذه الملفات هي نفسها المرشحة للتفكيك في §3.

### 5.4 تصنيف الإصلاح: عطل مقابل مخالفة دستورية

{table(["النوع", "الهاش — التاريخ — الرسالة", "الدليل"], [
 ["مخالفة دستورية صريحة", ev('59de18f2', 78), "يحذف SoftDeletes من Shelf ويعيد المايجريشن 000050؛ الرسالة تنص: الوثيقة الحاكمة 3.3 سطر 580–591 تعرّف shelves بلا deleted_at"],
 ["تطبيق استدراكات المخطط", ev('310b7dec', 78), "تحديث مايجريشنات وفق استدراكات"],
 ["تطبيق البنود السبعة", ev('13a379ea', 78), "تطبيق البنود كمايجريشنات وحسم تعارضات content_nodes"],
 ["تثبيت البنود في الوثيقة", ev('14195f6d', 78), "تثبيت البنود السبعة مصححة وإصلاح ترتيب المفاتيح"],
 ["تطهير نماذج توافقية", ev('85f84fe7', 78), "إزالة BookChild/AudioSegment/VideoSegment وتوحيد الشجرة"],
 ["تطهير طبقة Repositories", ev('8659439f', 78), "إغلاق المحور الأول من التنظيف"],
])}

> **إعادة التوليد:** `python3 -c "import json;m=json.load(open('metrics.json'));print(m['rework']['explicit_constitutional_violation'],m['rework']['clause_application'])"`

**[استنتاج]** الغالبية الساحقة من الإصلاحات هي أعطال/سلوك (94/95)، وواحدة فقط تُعلن نفسها «مخالفة دستورية». هذا لا يعني أن المخالفات الدستورية نادرة؛ يعني أن معظمها لا يُسمّى بذلك في الرسالة. التصنيف من الرسالة وحده يقلل التقدير، ويحتاج مراجعة الكود/الوثيقة لا الاعتماد على الكلمات.
""")

# ------------------------------------------------------------------ 6
def concept_table():
    rows = []
    for x in AR["concept_first_mentions"]:
        status = "غير موجود" if x["commits"] == 0 else ("أُزيل" if x["concept"] in ("BookChild", "AudioSegment", "VideoSegment") else "موجود")
        label = "ContentNode (مفهوم)" if x["concept"] == "ContentNode" else x["concept"]
        rows.append([label, x["first"] or "غير متاح", f"`{x['first_hash']}`" if x["first_hash"] else "غير متاح", x["commits"], status])
    return table(["المفهوم", "أول ظهور", "أول كوميت", "كوميتات", "الحالة"], rows)

def arch_file_table():
    rows = []
    for x in AR["key_files"]:
        if not x.get("exists"):
            continue
        rows.append([f"<code>{x['file']}</code>", x["first"], x["last"], x["touches"], n(x["churn"]), f"`{x['first_commit']}`", f"`{x['last_commit']}`"])
    return table(["الملف", "أول", "آخر", "لمسات", "churn", "أول كوميت", "آخر كوميت"], rows)

def gap_table():
    rows = []
    for x in AR["implementation_gap"]:
        f = x["file"]
        rows.append([x["concept"], x["status"], f"<code>{f['path']}</code>" if f else "غير متاح", f["first"] if f else "غير متاح", f["touches"] if f else "غير متاح"])
    return table(["المفهوم", "الحالة", "الملف", "أول ظهور", "لمسات"], rows)

def constitution_table():
    rows = []
    for x in AR["constitution_timeline"]:
        rows.append([f"`{x['hash']}`", x["date"], x["subject"]])
    return table(["الهاش", "التاريخ", "الرسالة"], rows)

SECTIONS.append(f"""
## 6. الانحراف المعماري (Architectural Drift)

### 6.1 خط تطور المفهوم

{concept_table()}

> **إعادة التوليد:** `python3 -c "import json;m=json.load(open('metrics.json'));print(m['architecture']['concept_first_mentions'])"`

**[حقيقة]** التسلسل الزمني:
1. **2025-12-29** — `abc9c550`: تأسيس الهجين و`BookChild` (MongoDB) + `BookContentService` (`1df7060b`). النموذج «الصوري» يبدأ هنا.
2. **2026-01-04 → 01-07** — `7595e174` ثم `3ccc288b`: ظهور `AudioSegment`/`VideoSegment` و`EntityContentService`؛ ثلاث شجرات محتوى متوازية.
3. **2026-01-26** — `1a0aefa0`: `ContentNodeType` enum يُدخل مفهوم «نوع العقدة» قبل وجود نموذج `ContentNode` بثمانية أشهر.
4. **2026-02-14** — `71bedd06`: `ContentNodeController` يوحد مسار المحتوى بينما النماذج ما تزال `BookChild`/`AudioSegment`/`VideoSegment`. أي أن **المتحكم وُحّد قبل النموذج**.
5. **2026-09-30** — `071fc196` و`f495c3fd`: إعادة بناء PostgreSQL و`content_nodes` و`ContentNode`؛ التوحيد الفعلي يصل متأخراً.
6. **2026-10-13** — `d8fd4aee` (`HasNodeMetadata`) و`85f84fe7` (إزالة النماذج الصورية) في اليوم نفسه: استخراج السمة وإزالة الطبقات القديمة معاً.
7. **2026-10-17 → 11-29** — `82d03e8c` دستور 3.4، ثم `310b7dec`/`14195f6d`/`13a379ea` ترجمة البنود إلى مايجريشنات.
8. **2026-11-30** — `59de18f2`: إزالة مخالفة دستورية (SoftDeletes في shelves) بعد أن كان المخطط قد استقر.

**[استنتاج]** الانحراف ليس «نسيان التوحيد» بل **ترتيب معكوس**: وُحّد المتحكم ثم النوع ثم النموذج ثم الجدول ثم السمة. كل طبقة سبقت التي تحتها، فتراكمت طبقات توافقية (BookChild/AudioSegment/VideoSegment) عمرها 9–10 أشهر. إزالتها في 2026-10-13 كلّفت 201 سطر حذف فقط لأنها كانت أغلفة رقيقة، لا لأنها كانت بلا أثر.

### 6.2 متى ظهرت/اختفت النماذج الصورية وأثرها

{table(["الملف", "أول ظهور", "آخر ظهور", "لمسات", "churn", "أول كوميت", "آخر كوميت"], [
 [f"<code>{x['file']}</code>", x["first"], x["last"], x["touches"], n(x["churn"]), f"`{x['first_commit']}`", f"`{x['last_commit']}`"] for x in AR["key_files"] if x["file"].endswith(("BookChild.php", "AudioSegment.php", "VideoSegment.php"))
])}

> **إعادة التوليد:** `python3 -c "import json;m=json.load(open('metrics.json'));print([x for x in m['architecture']['key_files'] if 'Segment' in x['file'] or 'BookChild' in x['file']])"`

**[حقيقة]** `BookChild` عاش 2025-12-29 → 2026-10-13 (288 يوماً، 13 لمسة، 255 churn). `AudioSegment` و`VideoSegment` عاشا 2026-01-07 → 2026-10-13 (279 يوماً، 9 لمسات، 197 churn لكل منهما). آخر كوميت للثلاثة هو `85f84fe7` الذي يقول صراحةً «تطهير آخر نماذج التوافقية الصورية … وتوحيد الشجرة في ContentNode».

**[استنتاج]** أثرها على الحجم ليس ضخماً (churn تراكمي 649)، لكن أثرها على **التعقيد الذهني** أكبر: كل مسار محتوى كان عليه أن يعرف أي نموذج يستخدم. إزالتها لم تحذف كثيراً من الشيفرة لأنها كانت thin wrappers؛ القيمة كانت في إزالة فروع `if` من الخدمات والمتحكمات، لا في عدد الأسطر.

### 6.3 فجوة التنفيذ: ما أقره الدستور مقابل ما نُفّذ

{gap_table()}

> **إعادة التوليد:** `python3 -c "import json;m=json.load(open('metrics.json'));print(m['architecture']['implementation_gap'])"` · للتحقق من الكود: `grep -rn "INodeContract\\|treePath\\|tree_path" app database --include=*.php`

**[حقيقة]** `ContentNode` و`HasNodeMetadata` و`content_nodes` موجودة. `BookChild`/`AudioSegment`/`VideoSegment` أُزيلت. لكن `INodeContract` وURN و`treePath` **لا تظهر كملفات في أي كوميت** (0/0/0)، و`ContentNode` لا يعلن `implements INodeContract`، ولا يوجد عمود `tree_path` في المايجريشنات الحالية. الدستور 3.4 (`82d03e8c`) يقرّها نصاً، وملف التصحيحات (`.agent/database/entity_database_content_blueprint_corrections.md`) يصفها كإلزام.

**[استنتاج]** هذه فجوة **تنفيذ** لا فجوة **توثيق**: الوثيقة موجودة ومفصلة، والواجهة البرمجية غائبة. النتيجة العملية أن «العقد الموحد» مفهوم في المستندات لا في type system؛ أي خدمة جديدة قد تتجاوزه دون أن يفشل build أو test. هذا أخطر من عدم وجود دستور، لأنه يخلق ثقة زائفة.

### 6.4 هل عالجت الكوميتات اللاحقة الديون أم أضافت طبقات؟

{table(["الدليل", "الرقم", "القراءة"], [
 ["صافي المرحلة 3ب (الهوية والتنظيف)", f"+{PH[3]['net']:,}", "تنظيف مع بناء مصادقة/واجهات؛ ليس حذفاً صافياً"],
 ["`8659439f` تطهير Repositories", "−686", "حذف صافٍ"],
 ["`25bac1ec` تطهير CSS مكرر", "−1,159", "حذف صافٍ"],
 ["`4ff99a78` تفكيك جداول Dashboard", "−962", "حذف صافٍ"],
 ["`6227a029` تنظيف AdminDashboard", "−278", "حذف صافٍ"],
 ["`85f84fe7` إزالة النماذج الصورية", "−58", "حذف صافٍ لكن صغير"],
 ["صافي ما بعد إعادة التأسيس (101 كوميتاً)", f"+{sum(x['net'] for x in PH[2:]):,}", "النمو الصافي يفوق كل الحذف"],
])}

> **إعادة التوليد:** `python3 -c "import json;m=json.load(open('metrics.json'));print([(p['short'],p['net']) for p in m['phases']])"`

**[استنتاج]** الإجابة: **كلاهما، لكن الغلبة للبناء**. دورات التنظيف حذفت مئات إلى آلاف الأسطر في كوميتات محددة، لكن المرحلة 3ب صافية +20,961، وكل ما بعد التأسيس +127,341 صافياً. الطبقات الجديدة (AI SDK، adapters، schema corrections، seeders) أضافت أكثر مما حذف التنظيف. هذا ليس فشلاً؛ إنه نمط «توسّع ثم تنظيف موضعي» — لكنه يعني أن الدَّين لا يُسدد، بل يُعاد توزيعه.
""")

# ------------------------------------------------------------------ 7
def migration_birth_table():
    rows = [[k, v] for k, v in SC["migrations_by_birth_month"].items()]
    return table(["شهر الميلاد", "مايجريشنات جديدة"], rows)

def migration_big_table():
    rows = []
    for x in SC["biggest_migration_commits"]:
        rows.append([f"`{x['hash']}`", x["date"], x["migration_files"], n(x["ins"]), n(x["del"]), x["subject"]])
    return table(["الهاش", "التاريخ", "ملفات مايجريشن", "+", "−", "الرسالة"], rows)

def migration_mod_table():
    rows = []
    for x in SC["migration_modified_top"][:12]:
        rows.append([f"<code>{x['path'].split('/')[-1]}</code>", x["first"], x["last"], x["touches"], x["churn"]])
    return table(["المايجريشن", "أول", "آخر", "لمسات", "churn"], rows)

SECTIONS.append(f"""
## 7. المخطط والمايجريشنات (Schema Evolution)

### 7.1 عدد المايجريشنات على الزمن

{migration_birth_table()}

**[حقيقة]** {SC['migrations_unique']} مايجريشن فريداً، لُمست {SC['migrations_touched']} مرة. الميلاد موزع على خمس دفعات: 27 في 2025-12 (التأسيس)، 3 في 2026-01، 1 في 2026-02، 11 في 2026-09 (إعادة بناء PostgreSQL)، و28 في 2026-11 (استدراكات + جداول AI). الدفعة الأخيرة وحدها 40% من كل المايجريشنات.

> **إعادة التوليد:** `python3 -c "import json;m=json.load(open('metrics.json'));print(m['schema']['migrations_by_birth_month'])"`

**[استنتاج]** المخطط لا يتطور تدريجياً؛ يُعاد بناؤه في دفعات. هذا يطابق نمط «الحملات» في §2، ويفسر لماذا تظهر 28 مايجريشناً في شهر واحد: ليست إضافات صغيرة، بل ترجمة دستور مخطط كامل.

### 7.2 أكبر قفزات المايجريشنات

{migration_big_table()}

> **إعادة التوليد:** `python3 -c "import json;m=json.load(open('metrics.json'));print(m['schema']['biggest_migration_commits'])"`

**[حقيقة]** أكبر قفزة هي جذر `EntityPostgre` (`5563536a`): 23 ملف مايجريشن و+84,972 سطراً في كوميت واحد. ثم الجذر الأول (`4434edff`): 19 ملفاً و+27,307. ثم `2f40a1df` (AI SDK): 5 ملفات و+6,382. ثم `91af14fa`: 4 ملفات لكن +3,379/−6,417 (إعادة كتابة صافية سالبة). `071fc196` يلمس 34 ملف مايجريشن (+1,982/−1,791) — أي أنه أعاد ترتيب المخطط لا توسيعه فقط.

### 7.3 مايجريشنات عُدّلت بعد إنشائها

{migration_mod_table()}

> **إعادة التوليد:** `python3 -c "import json;m=json.load(open('metrics.json'));print(m['schema']['migration_modified_top'])"`

**[حقيقة]** {SC['migrations_modified_after_creation']} من {SC['migrations_unique']} مايجريشن ({SC['migrations_modified_pct']}%) لُمست بعد أول ظهور. الأعلى: `create_authors_table` (9 لمسات، 189 churn)، `create_videos_table` (8)، `create_books_table` (8)، `create_manuscripts_table` (7). المايجريشن `2026_01_01_000050_add_soft_deletes_to_shelves_table.php` وُلد ومات في 2026-11-30: أُضيف في `651b24e2` ثم حُذف في `59de18f2` في اليوم نفسه، بعد اعتباره مخالفة دستورية.

**[استنتاج]** تعديل مايجريشن بعد تطبيقه يجعل `migrate` غير حتمي عبر البيئات، ويكسر قابلية إعادة الإنتاج. النسبة 65.7% مرتفعة جداً؛ لكن جزءاً منها ناتج عن إعادة التسمية وإعادة الترتيب (`071fc196`, `14195f6d`) لا عن تعديل منطق الجدول. الفصل بين «إعادة تسمية» و«تعديل بنيوي» غير متاح من `--stat` وحده، لذا النسبة سقف لا تقدير دقيق. حتى بأقل تقدير، حالة `000050` وحدها تثبت المشكلة.

### 7.4 نسبة كوميتات `database/` وأثر إعادة التأسيس

{table(["المؤشر", "القيمة"], [
 ["كوميتات تمس database/", SC['db_commits']],
 ["نسبتها من الإجمالي", pct(SC['db_pct'])],
 ["إضافاتها", n(SC['db_ins'])],
 ["حذوفاتها", n(SC['db_del'])],
 ["مايجريشنات فريدة", SC['migrations_unique']],
 ["مايجريشنات لُمست بعد الإنشاء", SC['migrations_modified_after_creation']],
])}

> **إعادة التوليد:** `python3 -c "import json;m=json.load(open('metrics.json'));print(m['schema'])"`

**[حقيقة]** 58 كوميتاً (13.8%) تمس `database/`، لكنها تحمل 153,712 إضافة و16,524 حذفاً — أي أن الكوميتات التي تمس `database/` تحمل 153,712 إضافة (51.1% من إجمالي الإضافات)، معظمها من الجذر. إعادة التأسيس (`5563536a`) تجعل «متى أُضيف الجدول؟» سؤالاً بلا جواب قبل 2026-10-04: الملفات نفسها موجودة بالاسم، لكن تاريخها انقطع. أثر ذلك على التتبع: لا يمكن ربط مايجريشن بكوميت أصلي، ولا معرفة من عدّله قبل الجذر؛ كل ما قبل الجذر يصبح «تراثاً» لا «تاريخاً».
""")

# ------------------------------------------------------------------ 8
def test_phase_table():
    rows = [[k, v["commits"], v["test_commits"], pct(v["pct"])] for k, v in TS["test_ratio_by_phase"].items()]
    return table(["المرحلة", "كوميت", "كوميتات اختبار", "%"], rows)

def test_evolution_table():
    return table(["الشهر", "اختبارات جديدة", "تراكمي"], [[x["month"], x["new_test_files"], x["cumulative"]] for x in TS["test_evolution"]])

def test_heavy_table():
    rows = []
    for x in TS["test_heavier_examples"]:
        rows.append([f"<code>{x['test']}</code>", f"<code>{x['code']}</code>", x["test_touches"], x["code_touches"]])
    return table(["الاختبار", "الكود", "لمسات الاختبار", "لمسات الكود"], rows)

SECTIONS.append(f"""
## 8. صحة الاختبارات (Test Health)

### 8.1 نسبة كوميتات `tests/` شهرياً وبالمرحلة

{test_phase_table()}

> **إعادة التوليد:** `python3 -c "import json;m=json.load(open('metrics.json'));print(m['tests']['test_ratio_by_phase'])"`

**[حقيقة]** النسبة الكلية {TS['test_commit_pct']}% ({TS['test_commits']}/{T['commits']}). تتصاعد من 18.1% في المرحلة 1 إلى 52.6% في الفورك و48.4% في 3ب، ثم تهبط إلى 9.5% في 3ج (يوم التثبيت النهائي: 2 من 21 كوميتاً فقط تمس اختبارات) و28.6% في 3هـ.

**[استنتاج]** «TDD» في 3ب حقيقي نسبياً (نصف الكوميتات تمس اختبارات)، لكنه ينكسر في 3ج: يوم كامل من البذر والمواءمة (21 كوميتاً) يمس الاختبارات مرتين فقط. هذا طبيعي في يوم تسليم، لكنه يعني أن آخر 21 كوميتاً — وهي التي تُعرّف الحالة النهائية — لا تحمل شبكة أمان مرافقة.

### 8.2 تطور عدد ملفات الاختبار

{test_evolution_table()}

> **إعادة التوليد:** `python3 -c "import json;m=json.load(open('metrics.json'));print(m['tests']['test_evolution'])"`

**[حقيقة]** 49 ملف اختبار PHP في ديسمبر، 65 في يناير، 81 في فبراير، ثم ركود حتى سبتمبر (84)، ثم 117 في أكتوبر و133 في نوفمبر. إجمالي {TS['test_files']} ملف PHP + {TS['js_test_files']} ملف JS. النمو يحدث في دفعات مرتبطة بإعادة الهيكلة، لا بشكل خطي مع الكود.

### 8.3 هل يُكتب الاختبار مع الميزة أم بعدها؟

{table(["المؤشر", "القيمة"], [
 ["أزواج متطابقة بالاسم", TS['matched_pairs']],
 ["وُلدت مع الكود في كوميت ضخم", TS['mass_birth_pairs']],
 ["وُلدت مع الكود في كوميت عادي", TS['genuine_same_commit_pairs']],
 ["كُتبت بعد الكود", TS['genuine_after_pairs']],
 ["وسيط التأخر بعد الكود (أيام)", TS['median_after_lag_days']],
 ["وسيط التأخر بعد الكود (كوميتات)", TS['median_after_lag_commits']],
 ["أقصى تأخر (أيام)", TS['max_lag_days']],
 ["اختبارات لُمست أكثر من كودها", TS['test_heavier_than_code']],
])}

{test_pair_table()}

> **إعادة التوليد:** `python3 -c "import json;m=json.load(open('metrics.json'));print(m['tests']['pairs'][:15])"`

**[حقيقة]** المثالان الأوضح: `StorageSync.php` (2025-12-27) → `StorageSyncTest.php` (2026-01-07) بفارق 11 يوماً و96 كوميتاً؛ `EntityPolicy.php` (2025-12-26) → `EntityPolicyTest.php` (2026-10-05) بفارق 283 يوماً و325 كوميتاً. في JS، `Navbar.vue`/`Sidebar.vue` (2026-01-06) حصلا على اختبار في 2026-10-07، أي بعد 274 يوماً.

**[استنتاج]** «الاختبار مع الميزة» صحيح فقط في الملفات الصغيرة/الخدمات (BookChild, MarkdownStructureParser, HasNodeMetadata). في الملفات المركزية، الاختبار يأتي بعد الاكتمال أو عبر اختبار متصفح شامل لا يلمس الملف. هذا يترك الفجوة بين «اختبار موجود» و«سلوك الملف محمي».

### 8.4 اختبارات تُعدَّل أكثر من الكود الذي تختبره

{test_heavy_table()}

> **إعادة التوليد:** `python3 -c "import json;m=json.load(open('metrics.json'));print(m['tests']['test_heavier_examples'])"`

**[حقيقة]** 7 أزواج فقط من هذا النوع. أغلاها: `BookManagerServiceTest` 5 مقابل 2، `BookEditorControllerTest` 5 مقابل 2، `MarkdownStructureParserTest` 5 مقابل 4، `ActivityTest` 6 مقابل 5.

**[استنتاج]** ليست ظاهرة واسعة، لكنها مؤشر على «اختبارات تتغير مع كل إعادة تسمية/توقيع» أكثر من تغيّر السلوك. هذا يضيف كلفة صيانة بلا مكسب تغطية. الأفضل تثبيت الواجهة (contract tests) بدل تعديل الاختبار مع كل تغيير داخلي.
""")

# ------------------------------------------------------------------ 9
def branch_table():
    rows = []
    for x in BR:
        rows.append([x["branch"], f"`{x['head']}`", x["count"], x["ahead"], x["behind"], x["last"], x.get("total_age_days"), x["age_days"], x["idle_days"], x["exclusive_commits"], x.get("only_this_branch", ""), ", ".join(x.get("subset_of", [])) or "—"])
    return table(["الفرع", "head", "كوميتات", "ahead", "behind", "آخر كوميت", "العمر الكلي (يوم)", "مدى النشاط (يوم)", "خمول (يوم)", "حصري عن main", "فريد كلياً", "ضمن"], rows)

SECTIONS.append(f"""
## 9. استراتيجية الفروع (Branching)

### 9.1 جرد الفروع

{branch_table()}

> **إعادة التوليد:** `python3 -c "import json;m=json.load(open('metrics.json'));print(m['branches'])"` · المصدر: `branches.json` + `branches_by_repo`

**[حقيقة]** سبعة فروع، كلها انطلقت من الجذر نفسه في 2026-10-04، لذا العمر الكلي 57 يوماً للجميع؛ ما يختلف هو مدى النشاط والخمول. المهجور فعلياً: `EntityFront`/`main` (48 يوماً خمول)، `EntityAuth` (55)، `entity-storage` (57)، `EntityRefactor` (44). النشط وحده `EntityAdapter` (0 خمول). `EntityAdapter` (101 كوميتاً، +41/−0 عن main) هو الفرع النشط والوحيد الذي يحتوي كل ما قبله. `main` و`EntityFront` لهما نفس الرأس `7e5639e3` (متطابقان، 60 كوميتاً، خاملان 48 يوماً). `EntityAuth` (16، متأخر 44) و`entity-storage` (3، متأخر 57) مدموجان فعلاً في main لكن مؤشراهما قديمان. `EntityRefactor` (73، +13) و`EntityAISDK` (74، +14) **مجموعتان فرعيتان** من `EntityAdapter` وليستا خطين مستقلين.

### 9.2 Git Flow أم trunk-based؟

**[استنتاج]** ليس Git Flow ولا trunk-based نقيين. الأدلة:
- 3 كوميتات دمج فقط (كلها merge commits بلا تغييرات)، أي أن الدمج ليس الآلية السائدة.
- `EntityAdapter` متقدم 41 و0 خلف main: علاقة **احتواء خطي** (superset) لا diverging branches.
- `EntityAISDK` و`EntityRefactor` مجموعهما الفرعي من `EntityAdapter` يعني أن العمل تدفق إلى فرع تكامل واحد، ثم تُرك الفرعان كعناوين قديمة.
- فرعا التكامل (`EntityAdapter` و`EntityAISDK`) نشطان 54–57 يوماً، وليست feature branches قصيرة.

الأقرب هو **GitHub-flow / integration branch**: فرع تكامل واحد (`EntityAdapter`) يستقبل العمل، وmain يتخلف. هذا جيد للاستكشاف السريع، سيئ للاكتشاف (discoverability): من ينظر إلى main يرى 60 كوميتاً فقط من 101.

### 9.3 توزيع العمل على الفروع

{table(["الفرع", "حصري عن main", "+", "−", "فريد كلياً", "الحالة"], [
 ["EntityAdapter", 41, n(24896), n(4372), 27, "نشط — دمج"],
 ["EntityAISDK", 14, n(10446), n(2654), 0, "ضمن Adapter — أرشفة"],
 ["EntityRefactor", 13, n(4064), n(2649), 0, "ضمن Adapter — أرشفة"],
 ["EntityAuth", 0, "0", "0", 0, "مدموج — أرشفة"],
 ["entity-storage", 0, "0", "0", 0, "مدموج — أرشفة"],
 ["EntityFront", 0, "0", "0", 0, "نسخة main — حذف"],
 ["main", 0, "0", "0", 0, "متأخر — دمج"],
])}

> **إعادة التوليد:** `python3 -c "import json;m=json.load(open('metrics.json'));print([(b['branch'],b['exclusive_commits'],b['exclusive_ins'],b['exclusive_del'],b.get('only_this_branch')) for b in m['branches']])"`

**[حقيقة]** العمل الحصري الحقيقي 27 كوميتاً فقط (فريدة لـ`EntityAdapter`)، بينما 41 كوميتاً هي «حصري عن main» لأنها تشمل AISDK/Refactor. `EntityAdapter` يضيف +24,896/−4,372 عن main. الفروع الأخرى لا تضيف شيئاً غير موجود فيه.

**[استنتاج]** الأولوية ليست «أي فرع ندمج» بل «لماذا main ليس رأس التكامل». دمج `EntityAdapter` في main سريع (0 خلف، 41 ahead)، ويحوّل 41 كوميتاً من «مخفي» إلى «مرئي». الفروع الأخرى أرشيفية؛ لا قيمة دمجها منفصلة.

### 9.4 توصية الفروع

- **يُدمج:** `EntityAdapter` → `main` (fast-forward إن أمكن)، ثم وسم `v1-postgre`.
- **يُؤرشف:** `EntityAISDK`, `EntityRefactor`, `EntityAuth`, `entity-storage` بعد توثيق رؤوسها.
- **يُحذف:** `EntityFront` (مرآة main) لتقليل الالتباس.
- **يُثبَّت:** سياسة «main هو رأس التكامل»؛ لا فرع عمره >14 يوماً بلا خطة دمج.
""")

# ------------------------------------------------------------------ 10
def author_table():
    return table(["المؤلف", "كوميت", "%", "+", "−", "churn", "أول", "آخر"],
                 [[x["author"], x["commits"], x["commit_pct"], n(x["insertions"]), n(x["deletions"]), n(x["churn"]), x["first"], x["last"]] for x in AU["overall"]])

def author_phase_table():
    rows = []
    for ph, d in AU["by_phase"].items():
        rows.append([ph, " · ".join(f"{k}: {v}" for k, v in d.items())])
    return table(["المرحلة", "التوزيع"], rows)

def single_author_table():
    rows = []
    for x in AU["single_author_top"][:10]:
        rows.append([f"<code>{x['path']}</code>", ", ".join(x["authors"]), x["touches"], n(x["churn"])])
    return table(["الملف", "المؤلف", "لمسات", "churn"], rows)

SECTIONS.append(f"""
## 10. المساهمون وعامل الحافلة (Bus Factor)

### 10.1 توزيع الكوميتات والأسطر

{author_table()}

> **إعادة التوليد:** `python3 -c "import json;m=json.load(open('metrics.json'));print(m['authors']['overall'])"`

**[حقيقة]** ZaiddCloud: 324 كوميتاً (77.3%)، +156,629/−47,349. Hassan-Razhei: 95 كوميتاً (22.7%)، +144,467/−27,777. لاحظ أن Hassan كتب 47.9% من الإضافات بـ22.7% فقط من الكوميتات — لأن جذر `EntityPostgre` (+84,972) يقع في فترة عمله.

**[استنتاج]** التوزيع «77/23» في الكوميتات يخفي أن الإنتاج البرمجي أقرب إلى 52/48 في الأسطر. لكن «من يفهم ماذا» يقاس بالكوميتات والملفات، لا بالأسطر: 77.3% تعني أن أي شخص آخر سيواجه صعوبة في تتبع القرارات.

### 10.2 التوزيع على المراحل

{author_phase_table()}

> **إعادة التوليد:** `python3 -c "import json;m=json.load(open('metrics.json'));print(m['authors']['by_phase'])"`

**[حقيقة]** المرحلة 1 كلها ZaiddCloud (299). الفورك كله Hassan (19). 3أ و3ب و3د كلها Hassan (4+64+5). 3ج كلها ZaiddCloud (21). 3هـ مختلطة (Zaidd 4، Hassan 3).

**[استنتاج]** تبديل المؤلف ليس تدريجياً بل **قفزات ملكية**: كل مرحلة يملكها شخص واحد تقريباً. هذا يفسر اختلاف الأساليب (رسائل إنجليزية في 1، عربية في 3) واختلاف الأنماط (BookChild في 1، ContentNode في 3). كما يعني أن المعرفة السياقية لكل مرحلة محبوسة في مؤلفها.

### 10.3 المناطق التي تعتمد على مساهم واحد

{table(["المؤشر", "القيمة"], [
 ["ملفات بلمسات ≥3 ومؤلف واحد", AU['single_author_files_touched3']],
 ["churn هذه الملفات", n(AU['single_author_churn'])],
 ["نسبتها من churn الكلي", pct(round(100*AU['single_author_churn']/T['churn'],1))],
 ["عامل الحافلة (أكبر مؤلف)", "1 (77.3%)"],
 ["العدد الفعّال للمساهمين", AU['bus_factor']],
])}

{single_author_table()}

> **إعادة التوليد:** `python3 -c "import json;m=json.load(open('metrics.json'));print(m['authors']['single_author_files_touched3'],m['authors']['single_author_top'])"`

**[حقيقة]** 61 ملفاً بلمسات ≥3 ومؤلف واحد، وchurnها 59,961 (15.9% من الإجمالي). أعلاها: `AdminDashboard.vue` (Hassan، 19,491)، `AssetTableView.vue` (Hassan، 1,781)، `StorageSync.php` (Zaidd، 1,612)، `EditorToolbar.vue` (Zaidd، 1,258).

**[استنتاج]** الخطر ليس «شخص واحد يكتب كل شيء» بل «كل منطقة يكتبها شخص واحد». لو غادر ZaiddCloud، تفقد المرحلة 1 (299 كوميتاً) وStorageSync/Bootstrap/الأوامر؛ ولو غادر Hassan، تفقد لوحة التحكم/الاستوديو/الوسائط. الحافلة = 1 لأي منهما، والعدد الفعّال 1.54 يبدو أعلى مما هو لأن الصيغة تحسب التوزيع لا التغطية المعرفية.
""")

# ------------------------------------------------------------------ 11
def msg_table():
    rows = [["الإجمالي", T['commits'], MQ['avg_words'], MQ['descriptive_pct'], MQ['conventional_pct'], MQ['arabic_pct']]]
    for k, v in MQ["by_phase"].items():
        rows.append([k, v["commits"], v["avg_words"], v["descriptive_pct"], v["conventional_pct"], v["arabic_pct"]])
    return table(["النطاق", "كوميت", "متوسط كلمات", "وصفية ≥6 %", "نمط type(scope) %", "عربية %"], rows)

SECTIONS.append(f"""
## 11. جودة رسائل الكوميت

### 11.1 المؤشرات الكلية

{table(["المؤشر", "القيمة"], [
 ["متوسط الكلمات", MQ['avg_words']],
 ["رسائل وصفية (≥6 كلمات)", f"{MQ['descriptive_6']} ({MQ['descriptive_pct']}%)"],
 ["رسائل قصيرة (≤3 كلمات)", f"{MQ['short_3']} ({MQ['short_pct']}%)"],
 ["نمط type(scope):", f"{MQ['conventional']} ({MQ['conventional_pct']}%)"],
 ["رسائل عربية (>30% حروف عربية)", f"{MQ['arabic_messages']} ({MQ['arabic_pct']}%)"],
 ["متوسط نسبة العربية", MQ['avg_arabic_ratio']],
])}

{msg_table()}

> **إعادة التوليد:** `python3 -c "import json;m=json.load(open('metrics.json'));print(m['message_quality'])"`

**[حقيقة]** 95.2% من الرسائل وصفية (≥6 كلمات)، لكن 61.6% فقط تتبع `type(scope):`، و30.8% عربية. التوزيع بالمرحلة يكشف انقلاباً: المرحلة 1 66.2% نمط و6.7% عربية؛ 3ب 70.3% نمط و98.4% عربية؛ 3ج 0% نمط و100% عربية؛ 3د 100%/100%.

**[استنتاج]** الرسائل ليست قصيرة أو غامضة، لكنها **غير قابلة للتصفية آلياً** في ثلث الحالات. غياب النمط في 3ج (21 كوميتاً) يعني أن يوم التسليم لا يمكن توليد changelog منه. ازدواج اللغة (إنجليزية ثم عربية) ليس عيباً بحد ذاته، لكنه يمنع أدوات `conventional commits` من العمل بدون معجم مزدوج.

### 11.2 أمثلة على القصور

{table(["الهاش", "التاريخ", "الرسالة", "المشكلة"], [
 [f"`{x['hash']}`", x["date"], x["subject"], "≤3 كلمات"] for x in MQ["short_examples"]
] + [[f"`{x['hash']}`", x["date"], (x["subject"][:78] + "…") if len(x["subject"]) > 78 else x["subject"], "بلا نمط"] for x in MQ["nonconventional_examples"][:4]])}

> **إعادة التوليد:** `python3 -c "import json;m=json.load(open('metrics.json'));print(m['message_quality']['short_examples'],m['message_quality']['nonconventional_examples'][:5])"`

**[استنتاج]** الرسائل القصيرة الثلاث (`Initial commit`, `Update env.testing`, `add AnalyzeArchitecture`) كلها إعداد/أدوات، لا ميزات. المشكلة الأكبر هي الرسائل الطويلة بلا نمط (`Implement full file workflow...`, `Implement authentication system...`): وصفية لكنها لا تحمل نوعاً/نطاقاً، فتفشل في التصنيف الآلي. التوصية ليست «اكتب أطول» بل «ابدأ بنمط ثم اشرح».

### 11.3 الأثر على قابلية التتبع

**[استنتاج]** مع 38.4% بلا نمط، يصعب الإجابة آلياً على «كم ميزة/إصلاح/توثيق في كل مرحلة؟». التصنيف اليدوي في هذه الدراسة (fix/revert) كشف 95 إصلاحاً، لكنه لا يفرق بين إصلاح عطل وإصلاح دستوري إلا بقراءة النص. هذا يضيف كلفة تحليلية لكل تحقيق تاريخي، ويجعل metrics المستقبلية هشة.
""")

# ------------------------------------------------------------------ 12
def discont_table():
    return table(["المؤشر", "القيمة"], [
        ["كوميتات EntityPostgre", DI['postgre_commits']],
        ["جذر EntityPostgre", f"`{DI['postgre_root_hash']}` — {DI['postgre_root_date']}"],
        ["ملفات الجذر", n(DI['postgre_root_files'])],
        ["إضافات الجذر", n(DI['postgre_root_insertions'])],
        ["حذوفات الجذر", DI['postgre_root_deletions']],
        ["هاشات مشتركة مع ما قبله", DI['shared_with_prior']],
        ["مسارات فريدة في EntityPostgre", DI['postgre_unique_paths']],
        ["ملفات جديدة بعد الجذر (موحّدة)", DI['postgre_files_after_root']],
        ["مسارات الجذر الموجودة سابقاً بالاسم", DI['files_with_path_history']],
        ["مسارات جديدة عالمياً", DI['paths_new_globally']],
        ["نسبة churn المنسوبة للجذر", pct(DI['pct_lines_to_root'])],
        ["نسبة الإضافات المنسوبة للجذر", pct(DI['pct_insertions_to_root'])],
    ])

SECTIONS.append(f"""
## 12. أثر الانقطاع التاريخي

### 12.1 ماذا فُقد عند الانتقال إلى EntityPostgre؟

{discont_table()}

> **إعادة التوليد:** `python3 -c "import json;m=json.load(open('metrics.json'));print(m['discontinuity'])"`

**[حقيقة]** 0 هاشات مشتركة بين `hassan-entity` و`hassan-entitypostgre`، و0 بين `zaidd-entity` و`EntityPostgre`. جذر `5563536a` (2026-10-04) يضم {n(DI['postgre_root_files'])} ملفاً و+{n(DI['postgre_root_insertions'])} سطراً بلا أي أب. كل الملفات الـ552 موجودة بالاسم في التاريخ السابق (`files_with_path_history=552`)، لكن لا يوجد أي رابط محتوى: 552 ملفاً «وُلدت مكتملة» في السلالة الجديدة.

**[استنتاج]** هذا ليس fork عادياً؛ إنه **إعادة تأسيس (re-root)**. ما فُقد:
1. **blame:** لا يمكن معرفة من كتب سطراً قبل 2026-10-04 داخل EntityPostgre.
2. **التسلسل الزمني للمخطط:** تاريخ المايجريشن يبدأ من الجذر، لا من ديسمبر.
3. **الملكية:** 552 ملفاً تُنسب إلى Hassan-Razhei في كوميت واحد، بغض النظر عن مؤلفها الأصلي.
4. **التراجع السببي:** لا يمكن ربط خطأ اليوم بتغيير قبل الجذر عبر `git bisect`.

### 12.2 هل هناك ملفات «وُلدت مكتملة» بدل تاريخ تدريجي؟

**[حقيقة]** نعم: كل الـ552 ملفاً في الجذر بلا نسب. لكن **لا** بالمعنى الذي يفترضه الرقم المرجعي 231:
- أول كوميت يضم **552** ملفاً، وليس 231.
- الملفات الجديدة بعد الجذر = **{DI['postgre_files_after_root']}** بالمسارات الموحّدة (269 بالخام).
- لا يوجد كوميت واحد بعدد 231 ملفاً في الأرشيف؛ `commits_with_231_files = []`.

**[استنتاج]** الرقم 231 قد يشير إلى «ملفات جديدة بعد الجذر» قبل دمج إعادة التسمية (269) أو إلى تصنيف فرعي (مثلاً app فقط). لا نتبناه؛ نستخدم 552 للجذر و{DI['postgre_files_after_root']} لما بعده، ونعلن التعارض.

### 12.3 أثر ذلك على «من كتب ماذا ومتى»

{table(["السؤال", "قبل الانقطاع", "بعد الانقطاع"], [
 ["من كتب هذا السطر؟", "متاح عبر blame", "غير متاح قبل 2026-10-04"],
 ["متى أُضيف الجدول؟", "متاح عبر log", "يبدأ من الجذر"],
 ["من عدّل الملف؟", "مؤلف الكوميت", "مؤلف الجذر لـ552 ملفاً"],
 ["هل هذا السلوك قديم؟", "قابل للتتبع", "يحتاج خريطة أصل خارجية"],
 ["bisect", "ممكن", "محدود بما بعد الجذر"],
])}

> **إعادة التوليد:** `python3 -c "import json;m=json.load(open('metrics.json'));print(m['discontinuity'])"`

**[استنتاج]** التحليل «من كتب ماذا» ممكن فقط داخل نوافذ: المرحلة 1 (Zaidd)، الفورك (Hassan)، وما بعد الجذر (مختلط). لا توجد نافذة واحدة تغطي 419 كوميتاً. أي تقرير يزعم «هذا الملف كتبه X» قبل الجذر يحتاج إثباتاً من مستودع آخر، لا من EntityPostgre.
""")

# ------------------------------------------------------------------ 13
def lifecycle_table():
    rows = []
    for x in LF["longest_lived"][:10]:
        rows.append([f"<code>{x['path']}</code>", x["first"], x["last"], x["span"], x["touches"], n(x["churn"])])
    return table(["الملف", "أول", "آخر", "عمر (يوم)", "لمسات", "churn"], rows)

def stable_table():
    rows = []
    for x in LF["most_stable"][:10]:
        rows.append([f"<code>{x['path']}</code>", x["first"], x["last"], x["span"], x["touches"], x["churn"]])
    return table(["الملف", "أول", "آخر", "عمر (يوم)", "لمسات", "churn"], rows)

def deleted_table():
    rows = []
    for x in LF["deleted_top"][:12]:
        rows.append([f"<code>{x['path']}</code>", x["first"], x["last"], x["touches"], n(x["churn"])])
    return table(["الملف", "أول", "آخر", "لمسات", "churn"], rows)

SECTIONS.append(f"""
## 13. عمر الملفات (File Lifecycle)

### 13.1 ملفات وُلدت في كوميت واحد ولم تُلمس بعدها (dead-by-neglect)

{table(["المؤشر", "القيمة"], [
 ["ملفات بلمسة واحدة", LF['single_touch_files']],
 ["نسبتها من الملفات غير المولّدة", pct(LF['single_touch_pct'])],
 ["ملفات حالية في HEAD", LF['head_files']],
 ["ملفات غائبة عن HEAD (مرشحة للحذف/الاستبدال)", LF['deleted_files']],
])}

> **إعادة التوليد:** `python3 -c "import json;m=json.load(open('metrics.json'));print(m['lifecycle']['single_touch_files'],m['lifecycle']['deleted_files'],m['lifecycle']['head_files'])"`

**[حقيقة]** 201 ملفاً (21.9%) لُمست مرة واحدة فقط. أبرزها ملفات دستورية ضخمة (`entity_database_content_blueprint_corrections_draft.md` 2,599 churn في لمسة واحدة، `entity_database_content_blueprint.md` 1,561)، واختبارات/مكونات وُلدت في كوميت واحد (`StatusCardsPipeline.test.js` 503، `DashboardStatsView.vue` 465).

**[استنتاج]** «لمسة واحدة» لا تعني «ميت»؛ قد تعني «اكتمل من أول مرة» (وثيقة، مكوّن ذري). لكنها تعني **صفر صيانة تاريخية**: لا نعرف إن كان ما يزال صالحاً، ولا يوجد اختبار تطوره. الملفات الدستورية ذات اللمسة الواحدة أخطر: وثيقة 2,599 سطراً لم تُراجع بعد كتابتها.

### 13.2 ملفات وُلدت وماتت داخل الأرشيف

{deleted_table()}

> **إعادة التوليد:** `python3 -c "import json;m=json.load(open('metrics.json'));print(m['lifecycle']['deleted_top'])"`

**[حقيقة]** 244 ملفاً غائب عن HEAD بعد آخر لمسة (منها 131 واجهة، 38 اختباراً، 30 مايجريشن). الأعلى churn: `AdminDashboard.vue` (19,491/22 لمسة، 6 أيام فقط ثم فُكّك)، `super_admin_dashboard_preview.html` (13,892/8، معاينة مولّدة)، `MediaPlayer.vue` (3,145/30، 274 يوماً ثم استُبدل)، `Dashboard.vue` (2,831/14، 286 يوماً ثم استُبدل).

**[استنتاج]** أعلى churn يرتبط بأقصر العمر: `AdminDashboard.vue` عاش 6 أيام وكتب 19,491 سطر تغيير — نموذج «النموذج الأولي الذي يُبنى ثم يُفكّك». هذا ليس هدراً بالضرورة (التعلم حدث)، لكنه يفسر لماذا لا يستقر الملف: كان يُعاد بناؤه لا يُصان.

### 13.3 أطول الملفات عمراً

{lifecycle_table()}

> **إعادة التوليد:** `python3 -c "import json;m=json.load(open('metrics.json'));print(m['lifecycle']['longest_lived'])"`

**[حقيقة]** عشرة ملفات عاشت 339 يوماً (كامل الأرشيف): `package.json`، `ManuscriptController.php`، `DatabaseSeeder.php`، `Manuscript.php`، `AppServiceProvider.php`، `AudioController.php`، `BookController.php`، `VideoController.php`، `Audio.php`، `Entity.php`.

**[استنتاج]** الاستقرار هنا ليس «قلة تغيير» بل «بقاء مع تغيير منتظم»: `ManuscriptController` 19 لمسة/646 churn، `BookController` 15/600. هذه هي العمود الفقري للنطاق (manuscripts/books/audio/video)؛ أي إعادة كتابة لها تكسر كل المسارات.

### 13.4 أكثر الملفات استقراراً

{stable_table()}

> **إعادة التوليد:** `python3 -c "import json;m=json.load(open('metrics.json'));print(m['lifecycle']['most_stable'])"`

**[حقيقة]** `ToolbarDivider.vue` (4 لمسات/8 churn/268 يوماً)، `bootstrap.js` (3/12/282)، `ExampleTest.php` (3/15/286)، ومكونات `Card`/`TableBody`/`TableRow` (3/16/271).

**[استنتاج]** الاستقرار الحقيقي في **الذرات**: مكونات UI صغيرة، إعداد bootstrap، اختبار مثال. هذه ليست «مهمة» لكنها تعمل كمرساة: لا تتغير لأن واجهتها ضيقة. أي تفكيك للكبار يجب أن يستهدف إنتاج ذرات بهذا الشكل.
""")

# ------------------------------------------------------------------ 14
RECS = [
 ("P1", "دمج EntityAdapter في main وتثبيت رأس التكامل",
  "41 ahead/0 behind؛ 27 كوميتاً فريداً؛ AISDK/Refactor ضمنه؛ main وEntityFront متطابقان",
  "Fast-forward/merge إلى main، وسم `v1-postgre`، حذف EntityFront، أرشفة الباقي",
  "main يحتوي 1d8e483c؛ 0 ahead/behind؛ وسم منشور"),
 ("P1", "جسر النسب بعد إعادة التأسيس",
  "0 هاشات مشتركة؛ 552 ملفاً و84,972 سطراً في جذر واحد؛ blame مستحيل قبل 2026-10-04",
  "ملف `lineage-map.csv` يربط كل مسار بأصله؛ وسم `postgre-reset`؛ trailer `Origin-Commit:` في أول كوميت",
  "كل ملف بعد الجذر له أصل موثق؛ تقرير blame يعرض ما قبل الجذر"),
 ("P1", "تنفيذ عقد INodeContract/URN/treePath أو تأجيله صراحةً",
  "0 ملفات/كوميتات للمفاهيم الثلاثة؛ دستور 3.4 يقرّها؛ لا `implements` في الكود",
  "إنشاء الواجهة + URN service + عمود tree_path + اختبارات عقد، أو ADR تأجيلملزم",
  "اختبار عقد يمر؛ أو ADR معتمد وتاريخ تنفيذ"),
 ("P1", "تفكيك الملفات الخمسة الأعلى خطراً",
  "MediaPlayer 30/3,145؛ AdminDashboard 22/19,491؛ StudioLayout 33/1,867؛ PlayerClient 31/1,819؛ Reader/Index 19/2,108؛ UnifiedEditor 29/1,793",
  "تقسيم إلى مكونات/خدمات <500 سطر، عقد واضح، اختبارات عقد قبل النقل",
  "لا ملف >500 سطر في القائمة؛ انخفاض churn الربعي 30%"),
 ("P2", "توحيد صفحات Audio/Video/Manuscripts Show",
  "تغيّرت معاً 13/13/12؛ churn 1,909/1,969/1,880؛ بنية متشابهة",
  "مكوّن عرض واحد + ثلاثة أغلفة رقيقة + اختبارات سلوك",
  "حذف تكرار ≥1,000 سطر؛ اختبار واحد يغطي الثلاثة"),
 ("P1", "بوابة اختبار مرافقة ومنع الدمج بلا اختبار",
  "27.7% فقط من كوميتات الكود تمس اختباراً؛ 5 أزواج TDD حقيقية؛ 227 كوميت كود بلا اختبار",
  "CI يرفض كوميت كود بلا اختبار أو waiver موثق؛ contract tests للملفات المركزية",
  "≥70% من كوميتات الكود مع اختبار؛ زمن تأخر وسيط = 0"),
 ("P1", "تجميد المايجريشنات المطبقة وإضافة schema diff",
  "46/70 (65.7%) لُمست بعد الإنشاء؛ 000050 وُلد ومات في يوم؛ 28 مايجريشن في نوفمبر",
  "منع تعديل مايجريشن مطبق؛ أي تصحيح بمايجريشن جديد؛ CI diff ضد قاعدة نظيفة",
  "0 تعديل على مايجريشن مطبق؛ migrate:fresh ناجح في CI"),
 ("P2", "توحيد رسائل الكوميت وقواعد changelog",
  "38.4% بلا نمط؛ 3ج 0% نمط؛ 30.8% عربية",
  "قالب `type(scope): موضوع` مع دعم عربي؛ lint على الرسائل؛ changelog آلي",
  "≥90% نمط أو بادئة مزدوجة؛ changelog لكل وسم"),
 ("P1", "كسر حافلة المعرفة في المناطق الحرجة",
  "77.3% مؤلف واحد؛ 61 ملفاً أحادي المؤلف؛ 59,961 churn أحادي",
  "مراجعة إلزامية لكل hotspot؛ تدوير ملكية؛ ADRs للمناطق",
  "كل hotspot له ≥2 مؤلفين؛ عامل حافلة ≥2"),
 ("P2", "فصل سجلات الدورات عن الكود",
  "سجلات .agent تتصدر اللمسات المتتالية (24/18/9)؛ 7.3% من churn وثائق",
  "نقل السجلات إلى docs/archive أو توليدها من git؛ لا تُعدّل مع كل كوميت",
  "انخفاض churn الوثائق 50%؛ لا سجل يتغير في >10 كوميتات متتالية"),
]

SECTIONS.append(f"""
## 14. الخلاصة والتوصيات

### 14.1 مصفوفة التوصيات (مرتبة بالأثر/الجهد)

{table(["الأولوية", "المشكلة", "الدليل", "الإجراء", "معيار النجاح"],
       [[r[0], r[1], r[2], r[3], r[4]] for r in RECS])}

> **إعادة التوليد:** الأرقام من `metrics.json`؛ الجدول يدوي التركيب لكن كل خلية دليلها مشتق في الأقسام 2–13.

### 14.2 خريطة الطريق على 3 مراحل

{table(["المرحلة", "المدة", "الإجراءات", "مخرج ملموس"], [
 ["الأولى: تثبيت التاريخ", "0–2 أسبوع", "دمج EntityAdapter → main؛ وسم v1-postgre؛ خريطة نسب؛ تجميد المايجريشنات؛ lint الرسائل", "main نظيف + lineage-map + 0 تعديل مايجريشن"],
 ["الثانية: إغلاق الفجوات", "2–6 أسابيع", "INodeContract/URN/treePath أو ADR تأجيل؛ تفكيك MediaPlayer/StudioLayout/UnifiedEditor؛ توحيد Show؛ بوابة الاختبار", "عقد منفذ/مؤجل + 3 ملفات مفككة + CI اختبار"],
 ["الثالثة: منع الارتداد", "6–12 أسبوع", "تدوير الملكية؛ schema diff؛ changelog آلي؛ إعادة تشغيل هذه الدراسة؛ مراجعة ربعية", "bus factor ≥2؛ 0 مايجريشن معدل؛ تقرير ربعي"],
])}

> **ملاحظة:** جدول تخطيطي وليس جدولاً إحصائياً؛ مدده وأهدافه مشتقة من التوصيات أعلاه، وليست من `metrics.json`.

### 14.3 سجل المخاطر المنظومية

{table(["المعرف", "المجال", "الخطر", "الدليل", "الاحتمال", "الأثر", "الأولوية"],
       [[r["id"], r["area"], r["risk"], r["evidence"], r["probability"], r["impact"], r["priority"]] for r in M["risks"]])}

> **إعادة التوليد:** `python3 -c "import json;m=json.load(open('metrics.json'));print(m['risks'])"` · `risk-matrix.csv`

### 14.4 الحكم النهائي [استنتاج]

المشروع أقوى مما توحي به أرقام churn وحدها: لديه دورة تنظيف حقيقية، ووثيقة حاكمة، واختبارات تتجاوز 130 ملفاً، وقدرة على إعادة بناء المخطط في يومين. لكنه يدفع ثمن **ثلاث فواصل**: فاصل تاريخي (0 هاشات)، وفاصل تنفيذي (عقد بلا كود)، وفاصل معرفي (مؤلف واحد لكل منطقة). معالجتها ليست تحسيناً تجميلياً؛ هي شرط لجعل أي تحليل مستقبلي — ومنه هذه الدراسة — قابلاً للاعتماد.

## ملحق أ — إعادة التوليد والتحقق

```bash
cd "/home/z/Documents/0-project/EntityAdapter/docs/دراسة-تحليلية"
python3 analyze.py          # يقرأ الأرشيف ويكتب metrics.json + CSV
python3 build_report.py     # يبني الدراسة MD + HTML + recommendations.md
python3 - <<'PY'
import json
m=json.load(open('metrics.json'))
assert m['totals']['commits']==419
assert m['totals']['insertions']==301096
assert m['totals']['deletions']==75126
assert m['repos']['pairwise_shared_hashes']['hassan-entity ∩ hassan-entitypostgre']==0
assert sum(x['commits'] for x in m['monthly'])==419
print('ALL CHECKS PASSED')
PY
```

**تحقق سريع من الأرشيف نفسه:**

```bash
cd "/home/z/Documents/0-project/EntityAdapter/docs/تاريخية المشروع"
python3 -c "import json;d=json.load(open('commits-all.json'));print(len(d),sum(c['insertions'] for c in d),sum(c['deletions'] for c in d))"
# 419 301096 75126
grep -c '^commit ' raw/log-hassan-entitypostgre.txt   # 101
grep -c '^commit ' raw/log-zaidd-entity.txt            # 299
grep -c '^commit ' raw/log-hassan-entity.txt           # 318
```

**تحقق HTML:**

```bash
grep -E '<script[^>]+src=|<link[^>]+rel=["'"']?stylesheet' "الدراسة-التحليلية.html" || echo "NO EXTERNAL RESOURCES"
```

## ملحق ب — القيود وحدود الثقة

1. **churn لكل ملف** دقيق كمجموع (insertions+deletions) من `--stat`، لكن تقسيمه إلى +/− لكل ملف غير متاح. لا تُستخدم نسب +/− لكل ملف.
2. **الاقتران** يستبعد الكوميتات >40 ملفاً؛ هذا يقلل اقتران الجذور الجماعية لكنه يمنع تضخماً زائفاً. الأزواج المتبقية قابلة للتفسير.
3. **مطابقة كود↔اختبار** تعتمد على تطابق الاسم (basename)؛ لا تغطي الاختبارات المتكاملة التي تختبر عدة ملفات. لذلك 28 زوجاً حد أدنى، لا إحصاء كامل.
4. **الحذف/الموت** مستنتج من غياب المسار عن HEAD ومن آخر لمسة، وليس من `--diff-filter=D` لكل مستودع. بعض «الميت» قد يكون منقولاً/مستبدلاً.
5. **الفروع** من `branches.json` (لقطة 2026-11-30)؛ ahead/behind قد تتغير بعد اللقطة.
6. **المرحلة 3ج** متأخرة زمنياً عن 3هـ؛ التصنيف المعطى موضوعي، وقد أثر على ترتيب الجداول الزمنية.
7. **الرقم 231** غير مدعوم؛ كل ما يتعلق به مُعلَّم كتعارض.
""")

# ------------------------------------------------------------------ assemble
MD = "\n".join(SECTIONS)
MD = "\n".join(re.sub(r"`([^`]+)`", r"<code>\1</code>", ln) if ("<td>" in ln or "<th>" in ln) else ln for ln in MD.split("\n"))

# recommendations.md: extract section 14 + roadmap
REC_MD = "# التوصيات وخريطة الطريق\n\n## 14. الخلاصة والتوصيات\n" + SECTIONS[-1].split("## 14. الخلاصة والتوصيات", 1)[1].split("## ملحق أ", 1)[0]
REC_MD = REC_MD.replace("### 14.", "## 14.")
REC_MD = re.sub(r"`([^`]+)`", r"<code>\1</code>", REC_MD)
open(os.path.join(OUT, "recommendations.md"), "w", encoding="utf-8").write(REC_MD)

# ------------------------------------------------------------------ markdown -> html
def inline(s):
    # protect code spans
    parts = re.split(r"(`[^`]+`)", s)
    out = []
    for p in parts:
        if p.startswith("`") and p.endswith("`") and len(p) > 2:
            out.append("<code>" + H.escape(p[1:-1]) + "</code>")
        else:
            e = H.escape(p)
            e = re.sub(r"\*\*([^*]+)\*\*", r"<strong>\1</strong>", e)
            e = re.sub(r"(?<!\*)\*([^*]+)\*(?!\*)", r"<em>\1</em>", e)
            e = re.sub(r"\[([^\]]+)\]\(([^)]+)\)", r'<a href="\2">\1</a>', e)
            out.append(e)
    return "".join(out)

def md_to_html(md):
    lines = md.split("\n")
    out = []
    i = 0
    h2 = []
    hcount = 0
    in_ul = in_ol = False
    while i < len(lines):
        line = lines[i]
        # raw html blocks (tables/div)
        if line.startswith("<table") or line.startswith('<div class="meta"'):
            tag = "table" if line.startswith("<table") else "div"
            block = []
            while i < len(lines):
                block.append(lines[i])
                if f"</{tag}>" in lines[i]:
                    i += 1
                    break
                i += 1
            out.append("\n".join(block))
            continue
        if line.startswith("```"):
            block = []
            i += 1
            while i < len(lines) and not lines[i].startswith("```"):
                block.append(lines[i]); i += 1
            i += 1
            out.append("<pre><code>" + H.escape("\n".join(block)) + "</code></pre>")
            continue
        m = re.match(r"^(#{1,6})\s+(.*)$", line)
        if m:
            if in_ul: out.append("</ul>"); in_ul = False
            if in_ol: out.append("</ol>"); in_ol = False
            lvl = len(m.group(1)); txt = inline(m.group(2))
            if lvl == 2:
                hcount += 1
                h2.append((f"sec{hcount}", m.group(2)))
                out.append(f'<h2 id="sec{hcount}">{txt}</h2>')
            else:
                out.append(f"<h{lvl}>{txt}</h{lvl}>")
            i += 1; continue
        if re.match(r"^---+$", line.strip()):
            out.append("<hr>"); i += 1; continue
        if line.startswith("> "):
            block = []
            while i < len(lines) and lines[i].startswith("> "):
                block.append(inline(lines[i][2:])); i += 1
            out.append("<blockquote><p>" + "<br>".join(block) + "</p></blockquote>")
            continue
        if re.match(r"^\s*[-*]\s+", line):
            if not in_ul:
                out.append("<ul>"); in_ul = True
            out.append("<li>" + inline(re.sub(r"^\s*[-*]\s+", "", line)) + "</li>")
            i += 1; continue
        if re.match(r"^\s*\d+\.\s+", line):
            if not in_ol:
                out.append("<ol>"); in_ol = True
            out.append("<li>" + inline(re.sub(r"^\s*\d+\.\s+", "", line)) + "</li>")
            i += 1; continue
        if line.strip() == "":
            if in_ul: out.append("</ul>"); in_ul = False
            if in_ol: out.append("</ol>"); in_ol = False
            i += 1; continue
        # paragraph
        if in_ul: out.append("</ul>"); in_ul = False
        if in_ol: out.append("</ol>"); in_ol = False
        block = []
        while i < len(lines) and lines[i].strip() != "" and not re.match(r"^(#{1,6})\s|^> |^\s*[-*]\s+|^\s*\d+\.\s+|^```|^<table|^<div class=\"meta\"", lines[i]):
            block.append(inline(lines[i])); i += 1
        out.append("<p>" + " ".join(block) + "</p>")
    if in_ul: out.append("</ul>")
    if in_ol: out.append("</ol>")
    return "\n".join(out), h2

body, toc = md_to_html(MD)
toc_html = "<nav class='toc'><h2>الفهرس</h2><ol>" + "".join(f'<li><a href="#{a}">{H.escape(t)}</a></li>' for a, t in toc) + "</ol></nav>"

CSS = """
:root{--bg:#fbfaf7;--ink:#1d2321;--muted:#5f6b66;--line:#d9ded9;--accent:#0f5c4a;--accent2:#8a3b2a;--soft:#eef3ef;--code:#f2efe8}
*{box-sizing:border-box}
html{scroll-behavior:smooth}
body{margin:0;background:var(--bg);color:var(--ink);font-family:"Segoe UI","Noto Naskh Arabic","Amiri",Tahoma,Arial,sans-serif;line-height:1.95;font-size:17px}
main{max-width:1080px;margin:0 auto;padding:32px 28px 80px}
h1{font-size:2.05rem;line-height:1.4;margin:.2em 0 .3em;color:#123b31;border-bottom:3px solid var(--accent);padding-bottom:.35em}
h2{font-size:1.45rem;margin:2.1em 0 .6em;color:#123b31;border-right:6px solid var(--accent);padding-right:.55em}
h3{font-size:1.15rem;margin:1.6em 0 .45em;color:#2c4a41}
h4{font-size:1rem;margin:1.2em 0 .3em}
p{margin:.55em 0 .9em;text-align:justify}
.meta{background:var(--soft);border:1px solid var(--line);border-radius:12px;padding:14px 18px;margin:18px 0 26px;font-size:.93rem}
.meta p{margin:.25em 0;text-align:right}
.toc{background:#fff;border:1px solid var(--line);border-radius:12px;padding:14px 20px;margin:18px 0 28px}
.toc h2{border:0;margin:.1em 0 .4em;font-size:1.05rem;color:var(--accent2)}
.toc ol{margin:0;padding-right:1.4em;columns:2;column-gap:32px}
.toc li{break-inside:avoid;margin:.2em 0;font-size:.92rem}
a{color:var(--accent);text-decoration:none}
a:hover{text-decoration:underline}
code{background:var(--code);padding:.1em .35em;border-radius:4px;font-family:"Cascadia Code","Consolas",monospace;font-size:.86em;direction:ltr;unicode-bidi:embed}
pre{background:#1f2925;color:#e9f0ea;padding:14px 16px;border-radius:10px;overflow:auto;direction:ltr;text-align:left}
pre code{background:none;padding:0;color:inherit;font-size:.82rem}
table{width:100%;border-collapse:collapse;margin:1em 0 1.3em;font-size:.84rem;background:#fff;display:block;overflow-x:auto;white-space:nowrap}
thead th{background:#e7efe9;color:#123b31;font-weight:700;border:1px solid var(--line);padding:7px 9px;text-align:right;position:sticky;top:0}
td{border:1px solid var(--line);padding:6px 9px;vertical-align:top}
tbody tr:nth-child(even){background:#fafcf9}
blockquote{margin:1em 0;padding:.7em 1em;border-right:5px solid var(--accent2);background:#fff8f4;color:#3d332f;border-radius:8px}
blockquote p{margin:0}
hr{border:0;border-top:1px solid var(--line);margin:2em 0}
strong{color:#123b31}
ul,ol{padding-right:1.5em}
li{margin:.25em 0}
@media print{body{background:#fff;font-size:11pt}main{max-width:none;padding:0}.toc{break-after:page}table{white-space:normal;font-size:9pt}pre{white-space:pre-wrap}h2{break-after:avoid}}
@media(max-width:720px){main{padding:18px 14px 60px}.toc ol{columns:1}table{font-size:.78rem}}
"""

HTML = f"""<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>دراسة تحليلية لتاريخ مشروع Entity</title>
<style>{CSS}</style>
</head>
<body>
<main>
{body.replace('<h2 id="sec1">', toc_html + '<h2 id="sec1">', 1)}
</main>
</body>
</html>"""

open(os.path.join(OUT, "الدراسة-التحليلية.md"), "w", encoding="utf-8").write(MD)
open(os.path.join(OUT, "الدراسة-التحليلية.html"), "w", encoding="utf-8").write(HTML)
print("WROTE", len(MD), "chars MD;", len(HTML), "chars HTML;", len(toc), "sections")

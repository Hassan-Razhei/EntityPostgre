# تاريخية المشروع — فهرس الملفات

أرشيف تاريخي شامل لمشروع Entity عبر ثلاثة مستودعات متعاقبة وكل فروع المستودع الأخير.

| الملف | الوصف |
|---|---|
| `تاريخية-شاملة.md` | التقرير الكامل الموحّد |
| `تاريخية-شاملة.html` | نفس التقرير بصيغة مستقلة RTL بلا موارد خارجية |
| `commits-all.json` | كل كوميت فريد: hash, author_date, commit_date, commit_ts, author, email, subject, repos, branches, **branches_by_repo**, files, insertions, deletions, paths, phase |
| `commits-all.csv` | نفس الجدول (UTF-8 BOM) |
| `branches.md` / `branches.json` | جرد فروع EntityPostgre مع ahead/behind وأبرز كوميتات كل فرع |
| `النسب.md` | سلسلة المستودعات ونقاط الانقطاع المثبتة من git |
| `raw/graph-<repo>.txt` · `raw/log-<repo>.txt` · `raw/refs-<repo>.txt` | مخرجات git الخام |

## المصادر
1. `https://github.com/ZaiddCloud/Entity`
2. `https://github.com/Hassan-Razhei/Entity`
3. `https://github.com/Hassan-Razhei/EntityPostgre` (+ كل فروعه، ومنها `EntityAdapter`)

## إعادة التوليد
```bash
mkdir -p /tmp/opencode/history && cd /tmp/opencode/history
git clone --bare https://github.com/ZaiddCloud/Entity.git zaidd-entity.git
git clone --bare https://github.com/Hassan-Razhei/Entity.git hassan-entity.git
git clone --bare https://github.com/Hassan-Razhei/EntityPostgre.git hassan-entitypostgre.git
python3 /tmp/opencode/gen_multirepo.py
```

## قواعد
- العمل قراءة فقط على المستودعات المصدر.
- منع التكرار بالهاش إلزامي؛ احتواء الفروع محسوب بـ`git rev-list` لكل فرع.
- تنسيق التاريخ `YYYY-MM-DD`، والترتيب بـ`commit_ts`.

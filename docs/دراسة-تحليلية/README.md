# دراسة تحليلية لتاريخ مشروع Entity — فهرس المخرجات

هذا المجلد نتاج تحليل آلي لأرشيف `docs/تاريخية المشروع/` (419 كوميتاً فريداً، 3 مستودعات، 7 فروع). لم يُعدَّل الأرشيف ولا الكود ولا git.

## الملفات

| الملف | المحتوى | الحجم |
|---|---|---|
| `الدراسة-التحليلية.md` | الدراسة كاملة: 14 محوراً + ملحقا التوليد والقيود | 130 KB |
| `الدراسة-التحليلية.html` | نفس الدراسة، RTL مستقل، بلا موارد خارجية | 145 KB |
| `metrics.json` | كل الأرقام المحسوبة: شهري/ربعي/مراحل/hotspots/coupling/rework/… | 271 KB |
| `hotspots.csv` | اتحاد أعلى churn وأعلى لمسات وأعلى خطر: churn · touches · الطبقة · نسبة الاختبار | 5.2 KB |
| `coupling.csv` | أعلى 20 زوج اقتران مع عدد التغيير المشترك | 3.2 KB |
| `risk-matrix.csv` | 20 خطر ملف + 10 مخاطر منظومية: الخطر · الدليل · الاحتمال · الأثر · الأولوية | 7.0 KB |
| `recommendations.md` | التوصيات وخريطة الطريق وحدها | 9.9 KB |
| `analyze.py` | محلّل الأرشيف: يكتب `metrics.json` وCSV | — |
| `build_report.py` | يبني MD + HTML + recommendations من `metrics.json` | — |

## الأرقام المرجعية (متحقَّق منها)

| المؤشر | القيمة |
|---|---|
| الكوميتات الفريدة | 419 |
| المستودعات | 3 |
| الفروع | 7 |
| `zaidd-entity` | 299 |
| `hassan-entity` | 318 (299 مشترك + 19 خاص) |
| `hassan-entitypostgre` | 101 |
| تقاطع `hassan-entity ↔ hassan-entitypostgre` | 0 |
| `EntityAdapter` | 101 (‏+41/−0 عن `main`) |
| الإضافات/الحذف الكلي | +301,096 / −75,126 |
| churn الكلي | 376,222 |
| المسارات الموحّدة | 981 |

## إعادة التوليد

```bash
cd "/home/z/Documents/0-project/EntityAdapter/docs/دراسة-تحليلية"
python3 analyze.py
python3 build_report.py
```

`analyze.py` يقرأ من:

- `../تاريخية المشروع/commits-all.json`
- `../تاريخية المشروع/raw/log-*.txt`
- `../تاريخية المشروع/branches.json`

إذا نُقل الأرشيف، عدّل ثابت `BASE` في `analyze.py`.

## التحقق

```bash
python3 - <<'PY'
import json
m=json.load(open('metrics.json'))
assert m['totals']['commits']==419
assert m['totals']['insertions']==301096
assert m['totals']['deletions']==75126
assert sum(x['commits'] for x in m['monthly'])==419
assert m['repos']['pairwise_shared_hashes']['hassan-entity ∩ hassan-entitypostgre']==0
print('OK')
PY

grep -E '<script[^>]+src=|<link[^>]+rel=["'"']?stylesheet|@import' *.html || echo "NO EXTERNAL RESOURCES"
```

## المنهج باختصار

- **churn لكل ملف** = مجموع عمود `git --stat` (insertions+deletions) لكل ملف؛ تحققنا أن مجموعه لكل كوميت يساوي `insertions+deletions` بالضبط. توزيع `+/−` لكل ملف غير متاح.
- **إعادة التسمية** دُمجت عبر `{old => new}`، لذا 981 مساراً موحّداً بدل 1173 خاماً.
- **الاقتران** يستبعد الكوميتات >40 ملفاً والملفات المولّدة (lockfiles/build/.mongo) لمنع الاقتران الزائف.
- **المرحلة 3ج** متأخرة زمنياً عن 3هـ؛ التصنيف المعطى موضوعي لا زمني.
- **الرقم 231** غير مدعوم: أول كوميت في EntityPostgre يضم 552 ملفاً، والملفات الجديدة بعده 230 (269 بالمسارات الخام). لا يوجد كوميت بـ231 ملفاً.

## بصمات المصادر

```
commits-all.json  08599f37b30d93a7c7d715947b58367603664ec10918a9fe9e8f35fb74894512
branches.json     6c282e4153097609fd2bf463f586128d78ab8ab0467145c1d59e3f74e1d8e969
```

## قاعدة القراءة

- **[حقيقة]** رقم/حدث مباشر من الأرشيف.
- **[استنتاج]** قراءة تحليلية.
- لا تُجمع أسطر المستودعات (299 كوميتاً مشتركة تُحسب مرتين)؛ المجموع الفريد فقط هو 301,096/75,126.

# تاريخية الملفات الثلاثة

حزمة تاريخية مبنية من سجل المحادثة فقط، لتتبع:

- `entity_database_content_blueprint.md`
- `entity_database_content_blueprint_corrections.md`
- `entity_database_content_blueprint_corrections_draft.md`

## المحتويات

| الملف | الوصف |
|---|---|
| `00-الملخص-التنفيذي.md` / `.html` | خلاصة المحطات وبداية التعارض. |
| `01-الجدول-الزمني-الكامل.md` / `.html` | كل الأحداث (507). |
| `02-سجل-النسخ-والتغييرات.md` / `.html` | كل `VIEW_FILE` و`CODE_ACTION`. |
| `03-فروق-المحتوى.md` / `.html` | الفروق المحفوظة والمحسوبة. |
| `04-بداية-التعارض.md` / `.html` | تحليل طبقات دخول التعارض. |
| `05-خريطة-الملفات-الثلاثة.md` / `.html` | الأدوار والعلاقات. |
| `data/events.json` / `.jsonl` / `.csv` | الأحداث كاملة. |
| `data/versions.json` / `.csv` | كل اللقطات. |
| `data/diffs.json` / `.csv` | كل الفروق. |
| `data/conflict_onset.json` | علامات التعارض. |
| `history.sqlite` | قاعدة استعلام + FTS. |
| `snapshots/` | لقطات النصوص من `VIEW_FILE`. |
| `diffs/` | ملفات `.diff` الكاملة. |
| `manifest.json` / `checksums.sha256` | بيانات الحزمة والبصمات. |
| `verification.md` | تقرير التحقق. |

## القيود

- المصدر هو JSONL فقط؛ لم تُقرأ الملفات الحالية.
- بعض عروض `VIEW_FILE` جزئية؛ وهي موسومة بذلك، ولا تُستخدم لحساب فرق كامل.
- أرقام الأسطر/البايت في جدول النسخ مأخوذة من عارض الملفات؛ قد تنقص اللقطة سطراً أو سطرين نهائيين فارغين.
- النسخة الكاملة من `corrections.md` قبل الدمج محفوظة (95 سطراً).
- النسخة الكاملة 1,561 سطراً من الدستور لم تظهر في لقطة واحدة؛ استُبدل بـ`CONSTITUTION.md` عبر `cp`.
- المسودة الكاملة (2,599 سطراً) لم تظهر في لقطة واحدة؛ التفاصيل في الفروق واللقطات.
- «بداية التعارض» تحليل فوق السجل، وليست سجلاً مستقلاً.

## الاستعلام

```bash
sqlite3 history.sqlite "SELECT step, created_at, type, summary FROM events WHERE markers LIKE '%INodeContract%' ORDER BY step;"
sqlite3 history.sqlite "SELECT step, added, removed, path FROM diffs WHERE file='draft' ORDER BY step;"
```

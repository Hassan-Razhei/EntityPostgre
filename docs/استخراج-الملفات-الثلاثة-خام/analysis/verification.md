# تقرير التحقق من الحزمة الخام

> **تاريخ التحقق:** 2026-12-02
> **المصدر:** `/home/z/Desktop/conversation_d1565ff2-8dd6-4a82-a311-711ae8298c45_full.jsonl`
> **الحزمة:** `docs/استخراج-الملفات-الثلاثة-خام/`

## 1. بصمة المصدر

| البند | القيمة |
|---|---|
| حجم السجل الأصلي | 10,565,640 بايت |
| SHA-256 للسجل الأصلي | `1600cba9a86ab076101a66db801b5445a02ffb997773bb7978e2668006a31ed2` |
| نسخة `source/conversation_full.jsonl` | مطابقة بايتاً ببايت |
| SHA-256 للنسخة | `1600cba9a86ab076101a66db801b5445a02ffb997773bb7978e2668006a31ed2` |

## 2. إحصاءات السجلات

| البند | القيمة |
|---|---:|
| إجمالي سجلات السجل | 3,521 |
| `step_index` الفريد | 3,521 |
| تكرارات `step_index` | 0 |
| السجلات ذات الصلة | 843 |
| السجلات ذات الصلة الفريدة | 843 |
| المدى الزمني | 2026-10-13T19:19:16Z → 2026-12-01T18:49:19Z |
| مجموع أحرف `content` ذات الصلة | 3,088,669 |

**توزيع المصادر:** `MODEL`: 613 · `USER_EXPLICIT`: 219 · `SYSTEM`: 11

**توزيع الأنواع:** `VIEW_FILE`: 292 · `USER_INPUT`: 219 · `PLANNER_RESPONSE`: 130 · `CODE_ACTION`: 89 · `RUN_COMMAND`: 58 · `GREP_SEARCH`: 21 · `GENERIC`: 20 · `CHECKPOINT`: 11 · `LIST_DIRECTORY`: 3

## 3. اختبارات التطابق

| الصيغة/الملف | العدد | الاختبار | النتيجة |
|---|---:|---|---|
| `exports/relevant.jsonl` | 843 | كل سطر مطابق حرفياً للسطر الأصلي بعد الفلترة | ✅ |
| `exports/relevant.json` | 843 | الكائنات مطابقة لكائنات JSONL | ✅ |
| `exports/relevant.csv` | 843 | عمود `raw_line` مطابق لأسطر JSONL | ✅ |
| `exports/relevant.sqlite` | 843 | عمود `raw_line` مطابق لأسطر JSONL | ✅ |
| `exports/relevant.sqlite` (FTS5) | 843 | فهرس البحث النصي مكتمل | ✅ |
| `exports/relevant.md` | 843 | لكل سجل عنوان `## step`، والسطر الخام موجود حرفياً | ✅ |
| `exports/relevant.html` | 843 | 843 بطاقة، وكل `raw_line` مطابق بعد فك ترميز HTML | ✅ |
| `exports/relevant.txt` | 843 | لكل سجل `step_index:`، والسطر الخام موجود حرفياً | ✅ |
| `exports/index.csv` | 843 | `step_index` مطابق لترتيب السجلات | ✅ |
| `analysis/timeline.md` | 843 | نقطة لكل سجل | ✅ |
| `source/conversation_full.jsonl` | 3,521 | مطابق للسجل الأصلي | ✅ |
| `source/entity_database_content_blueprint.md` | — | مطابق للملف الحالي | ✅ |
| `source/entity_database_content_blueprint_corrections_draft.md` | — | مطابق للملف الحالي | ✅ |
| `source/entity_database_content_blueprint_corrections.md` | — | مطابق للملف الحالي | ✅ |

## 4. اختبار HTML في المتصفح

| الاختبار | النتيجة |
|---|---|
| فتح `exports/relevant.html` | 843 بطاقة ظاهرة |
| البحث عن `INodeContract` | عرض 14 من 843 |
| مسح البحث | عاد العرض إلى 843 من 843 |
| أخطاء JavaScript في console | لا توجد |

## 5. التحقق من البصمات

من داخل مجلد الحزمة:

```bash
cd "docs/استخراج-الملفات-الثلاثة-خام"
sha256sum -c checksums.sha256
```

**النتيجة:** 16 ملفاً، كلها `OK`.

## 6. ملاحظات

1. `source/conversation_full.jsonl` يحوي **كل** سجلات المحادثة (3,521)، وليس السجلات ذات الصلة فقط.
2. التصديرات متعددة الصيغ في `exports/` تحوي **843** سجلاً ذا صلة، بعد إزالة التكرار (لا يوجد تكرار أصلاً).
3. كل الحقول الأصلية محفوظة في `raw_line`، بما فيها `exit_code` وأي حقول إضافية. الأعمدة المفككة في CSV/SQLite هي الحقول الرئيسية فقط.
4. `analysis/h4-verdict.md` **ليس من السجل المرفق**؛ هو حكم جلسة H4 التي جرت في المحادثة الحالية، وأُدرج للسياق.
5. `checksums.sha256` لا يشمل نفسه ولا `manifest.json` ولا `README.md`؛ يشمل كل ملفات البيانات والتحليل.

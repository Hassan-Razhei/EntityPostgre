# التصدير الخام للملفات الثلاثة

> **المصدر:** `/home/z/Desktop/conversation_d1565ff2-8dd6-4a82-a311-711ae8298c45_full.jsonl`
> **تاريخ التصدير:** 2026-12-02
> **السجلات الكلية:** 3521
> **السجلات ذات الصلة:** 843
> **المدى الزمني:** 2026-10-13T19:19:16Z → 2026-12-01T18:49:19Z
> **الترميز:** UTF-8
> **النسخة التفاعلية:** [exports/relevant.html](exports/relevant.html)

## البنية

```
استخراج-الملفات-الثلاثة-خام/
├── source/
│   ├── conversation_full.jsonl          # نسخة حرفية كاملة من السجل الأصلي
│   ├── entity_database_content_blueprint.md
│   ├── entity_database_content_blueprint_corrections_draft.md
│   └── entity_database_content_blueprint_corrections.md
├── exports/
│   ├── relevant.jsonl                   # السجلات ذات الصلة، كل سطر كما ورد حرفياً
│   ├── relevant.json                    # نفس السجلات، JSON منسق
│   ├── relevant.md                      # كل سجل: البيت الخام + content + thinking + tool_calls
│   ├── relevant.html                    # تصفح تفاعلي: بحث وتصفية وطي/توسيع
│   ├── relevant.csv                     # كل الحقول النصية في جدول CSV
│   ├── relevant.txt                     # تفريغ نصي خام
│   ├── relevant.sqlite                  # قاعدة بيانات للاستعلام + FTS5
│   └── index.csv                        # فهرس مختصر
├── analysis/
│   ├── timeline.md                      # خط زمني مختصر
│   ├── h4-verdict.md                    # حكم H4 (من الجلسة الحالية، خارج السجل)
│   ├── queries.sql                      # أمثلة استعلامات SQLite
│   └── verification.md                  # تقرير التحقق من التطابق والبصمات
├── manifest.json
├── checksums.sha256
└── README.md
```

## الصيغ

| الصيغة | الملف | الاستخدام |
|---|---|---|
| JSONL | `exports/relevant.jsonl` | الحفاظ الحرفي على كل سطر من السجل |
| JSON | `exports/relevant.json` | قراءة برمجية منسقة |
| Markdown | `exports/relevant.md` | مراجعة بشرية لكل الحقول |
| HTML | `exports/relevant.html` | تصفح تفاعلي مع بحث وتصفية وطي/توسيع |
| CSV | `exports/relevant.csv` | جداول/Excel |
| TXT | `exports/relevant.txt` | أرشيف نصي بسيط |
| SQLite | `exports/relevant.sqlite` | استعلام وبحث FTS |

## الحقول

| الحقل | الوصف |
|---|---|
| `step_index` | المعرّف الرقمي للسجل في السجل الأصلي |
| `created_at` | وقت الإنشاء |
| `source` | مصدر السجل (`USER_EXPLICIT` / `MODEL` / `SYSTEM`) |
| `type` | نوع السجل (`USER_INPUT` / `PLANNER_RESPONSE` / `CODE_ACTION` / `VIEW_FILE` / ...) |
| `status` | حالة السجل |
| `content` | النص الرئيسي |
| `thinking` | نص التفكير إن وجد |
| `tool_calls` | نداءات الأدوات إن وجدت |
| `exit_code` | رمز خروج الأوامر إن وجد |
| `raw_line` | السطر الأصلي الكامل من JSONL، ويحوي كل الحقول بلا استثناء |

## التحقق

من داخل مجلد الحزمة:

```bash
sha256sum -c checksums.sha256
```

النتيجة المتوقعة: كل الملفات `OK`. تقرير التحقق التفصيلي في `analysis/verification.md`.

## الفلترة

تم تضمين كل سجل يحتوي أحد الملفات الثلاثة، أو `CONSTITUTION.md`/`rules.md`/`SESSION_HANDOVER_EntityAdapter.md`، أو أحد المصطلحات:
`INodeContract` · `UnifiedNodeContract` · `العقد البرمجي الموحد` · `ADR-015` · `ADR-016` · `matn_nodes` · `quran_ayahs` · `two-tier` · `الطبقتين المعرفية` · `canonical_urn` · `NodeContentPayload`.

## ملاحظات

- `source/conversation_full.jsonl` هو النسخة الكاملة الحرفية من السجل المرفق (3,521 سجلاً).
- التصديرات في `exports/` تحوي السجلات ذات الصلة فقط (843 سجلاً)، وكل سطر في `relevant.jsonl` هو نفس السطر الأصلي.
- `exports/relevant.json` و`.md` و`.csv` و`.sqlite` إعادة تنسيق للسجلات نفسها، وليست نصوصاً جديدة.
- `exports/relevant.md` يعرض `raw_line` ثم `content` ثم `thinking` و`tool_calls` إن وجدت.
- `exports/relevant.html` ملف مستقل بلا أي اعتماد خارجي؛ يعمل مباشرة من القرص، ويحتوي بحثاً وتصفية بالمصدر والنوع.
- `raw_line` في CSV وSQLite وHTML يحفظ كل الحقول الأصلية، بما فيها `exit_code` وأي حقول إضافية.
- `analysis/h4-verdict.md` **ليس من السجل المرفق**؛ هو حكم جلسة H4 التي جرت في المحادثة الحالية، وأُضيف للسياق.
- `checksums.sha256` يمكن التحقق منه من داخل المجلد بـ`sha256sum -c checksums.sha256`.

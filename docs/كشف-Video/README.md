# كشف `Video` — دليل المجلد

يوثّق هذا المجلد **نموذج `Video` فقط** تاريخياً، ثم يستخرج نسخة مثالية من `app/Models/Video.php` بوصفها اتحاد ما يعلنه `Video` نفسه، مع استبعاد الموروث وحقول `ContentNode` وتراث `VideoSegment`.

## موقع Video

`Video` **تابع نهائي** (`audio_id`) لا يملك أبناءً، لكنه يجمع:
- التبعية على `Audio` (`videos.audio_id`).
- نموذجاً ابناً منقرضاً (`VideoSegment`).

## المصادر

| المستودع | المراجع | بلا `Video.php` |
|---|---|---|
| `ZaiddCloud/Entity` | 13 | 0 |
| `Hassan-Razhei/Entity` | 14 | 0 |
| `Hassan-Razhei/EntityPostgre` | 7 | 0 |
| **الإجمالي** | **34** | **0** |

**10 blobs فريدة** لـ`Video.php`. المصادر من `/home/z/Documents/0-project/.git-refs/entity` بلا شبكة.

## المخرجات

`الكشف-الشامل.md` (11 قسماً) · `Video-المثالي.php` · `تركيب-مثالي.md` · `members-matrix.csv` · `completeness.json` · `استبعادات.md` · `legacy-VideoSegment.md` · `versions.json` · `evolution.csv` · `relations.csv` · `consumers.csv` · `schema.md` · `data.md` · `tests.csv` · `ui.md` · `inherited.md` · `refs.md` · `النسخ/` (10 ملفات).

## البوابات

G1 المراجع · G2 10 blobs · G3 العلاقات + `audio_id` · G4 المستهلكون · G5 لا كشف شقيق/أب · G6 `VideoSegment` · G7 المصفوفة · G8 الملف المثالي + 11 فحصاً · G9 نظافة المصادر.

## النتيجة النهائية

| البند | القيمة |
|---|---|
| النسخ | 10 blobs عبر 34 مرجعاً |
| أقدم/أحدث | `fecf461e` 2025-12-26 / `7061f47c` 2026-11-30 |
| الجدول | `videos` في 10/10 |
| `videos.audio_id` | `nullable` + `nullOnDelete`؛ أُضيف 2026-11-29 |
| `Video::audio()` / `Audio::videos()` | **غير موجودتين** (0/10 و0/11) |
| `VideoSegment` | 2026-01-07 → 2026-10-13؛ لا جدول SQL؛ البديل `ContentNode` |
| الأساس | `7061f47c` — `raw=16`، `weighted=31` |
| `Video-المثالي.php` | 46 سطراً، `sha256 22db11be…` |
| المضاف | **0** |
| المستبعد | **6** (duration، versions، authors، children، HybridRelations، سطر docblock) |
| الفحوص | `php -l` + 10/11 دلالية؛ فحص المرساة `audio()` غير قابل للتحقق |

## قاعدة الحسم

**الدستور ← مخطط `videos` ← التكرار ← الأحدث.** المستبعد يُوثَّق في `استبعادات.md`.

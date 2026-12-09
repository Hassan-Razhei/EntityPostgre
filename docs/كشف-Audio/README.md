# كشف `Audio` — دليل المجلد

يوثّق هذا المجلد **نموذج `Audio` فقط** تاريخياً عبر ثلاثة مستودعات وكل مراجعها، ثم يستخرج نسخة مثالية من `app/Models/Audio.php` بوصفها اتحاد ما يعلنه `Audio` نفسه، مع استبعاد الموروث وحقول `ContentNode` وتراث `AudioSegment`.

## فرق جوهري

`Audio` **جذر ووالد في آنٍ واحد**:
- يرث `Entity`.
- يملك أبناءً محتملين عبر `Video.audio_id`.
- له نموذج ابن منقرض: `AudioSegment`.

لذلك يوثّق الكشف إلزاماً: `Audio::videos()`، `Video::audio()`، حالة `audio_id` والحذف، ومصير `AudioSegment`.

## المصادر

| المستودع | المراجع | بلا `Audio.php` |
|---|---|---|
| `ZaiddCloud/Entity` | 13 | 0 |
| `Hassan-Razhei/Entity` | 14 | 0 |
| `Hassan-Razhei/EntityPostgre` | 7 | 0 |
| **الإجمالي** | **34** | **0** |

**11 blob فريدة** لـ`Audio.php`. المصادر من `/home/z/Documents/0-project/.git-refs/entity` بلا شبكة.

## المخرجات

`الكشف-الشامل.md` (11 قسماً) · `Audio-المثالي.php` · `تركيب-مثالي.md` · `members-matrix.csv` · `completeness.json` · `استبعادات.md` · `legacy-AudioSegment.md` · `versions.json` · `evolution.csv` · `relations.csv` · `consumers.csv` · `schema.md` · `data.md` · `tests.csv` · `ui.md` · `inherited.md` · `refs.md` · `النسخ/` (11 ملفاً).

## البوابات

| البوابة | الشرط |
|---|---|
| G1 | كل مرجع مفحوص |
| G2 | عدد النسخ = 11 blob |
| G3 | كل علاقة + `Video.audio_id` + الحذف |
| G4 | كل مستهلك بنوع استهلاك |
| G5 | لا كشف مستقل لنموذج شقيق/تابع |
| G6 | مصير `AudioSegment` موثّق |
| G7 | مصفوفة الأعضاء كاملة |
| G8 | `Audio-المثالي.php`: `php -l` + 11 فحصاً + كل عضو له مصدر |
| G9 | لا تعديل على المستودعات |

## النتيجة النهائية

| البند | القيمة |
|---|---|
| النسخ | 11 blob عبر 34 مرجعاً |
| أقدم/أحدث | `aaec6e9b` 2025-12-26 / `ee61bd97` 2026-11-30 |
| الجدول | `audios` في 11/11 |
| `Video.audio_id` | `nullable` + `nullOnDelete`؛ أُضيف 2026-11-29 |
| `Audio::videos()` / `Video::audio()` | **غير موجودتين** (0/11) |
| `AudioSegment` | 2026-01-07 → 2026-10-13؛ لا جدول SQL؛ البديل `ContentNode` |
| الأساس | `ee61bd97` — `raw=20`، `weighted=39` |
| `Audio-المثالي.php` | 81 سطراً، `sha256 74165207…` |
| المضاف | **0** |
| المستبعد | **10** (7 أعضاء + تكراران + سطر docblock) |
| الفحوص | `php -l` + 11/11 دلالية |

## قاعدة الحسم

**الدستور ← مخطط `audios` ← التكرار ← الأحدث.** المستبعد يُوثَّق في `استبعادات.md`.

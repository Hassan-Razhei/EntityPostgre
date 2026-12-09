# بطاقة الصنف — `Audio` (9 أقسام)

> **الدور:** أصل جذري وأب لـ`Video`. **الأساس:** `ee61bd97` — 11/11 نسخة — `Audio-المثالي.php` 81 سطراً — `sha256 741652077b28…`.
> **الملف الكامل:** `per-model/A/disclosure.md` · **الكشف المصدر:** `docs/كشف-Audio/الكشف-الشامل.md`.

## 1. الهوية
`class Audio extends Entity` (`app/Models/Audio.php:25`). 11 blob فريدة؛ الجدول `audios` بـ**49 عموداً**. الابن `Video` عبر `videos.audio_id` (`000023:65`).

## 2. المخطط والعقد
- `$table = 'audios'` (`:27`).
- `$fillable` = 17 مدخلاً / 15 مفتاحاً فريداً (`:28-45`)، منها مفتاحان بلا عمود: `duration` (accessor إلى `duration_ms`) و`file_size` (العمود `file_size_bytes`).
- `$casts/$hidden/$appends`: غائبة في 11/11.
- `book_id` عمود موجود، بلا علاقة وبلا مستهلك.

## 3. الوراثة والسمات
- يرث `Entity` كاملاً؛ **لا سمات محلية** (آخر trait حُذف في `843e11b`).
- لا تظليل لسمات الأب (`$fillable` محلي لكنه ليس سمة).
- `videos()` **غائبة** في 0/11.

## 4. العلاقات
| العلاقة | الحالة | الدليل |
|---|---|---|
| `nodes()` / `children()` | موروثة | `Entity.php:74-85` |
| `authors/versions/categories/tags/series/collections` | موروثة | `Entity.php:31` |
| `videos()` | **غائبة** رغم `videos.audio_id` | `Audio.php` (لا دالة) |
| `Video::audio()` | **غائبة** | `Video.php` (لا دالة) |
| `book()` / `series()` / `language()` | **غائبة** رغم الأعمدة | `relations.csv` |

## 5. الملكية السطحية
- أعضاء محلية: `get/setDurationAttribute`, `getDurationInMinutesAttribute`, `getDurationFormattedAttribute`, `getBitrateFormattedAttribute`, `getSampleRateFormattedAttribute` (`Audio.php:58-95`).
- `duration` مفتاح افتراضي؛ `duration_ms` هو العمود.
- `transcription_status` في `audios` و`content_nodes` بقاموسين — لا توحيد.

## 6. المستهلكون
49 ملف اختبار يذكر `Audio`/`audios`/morph؛ مشغّل الوسائط/`studio`؛ 0 مستهلك لـ`videos.audio_id`/`Audio::videos()`؛ 8 ملفات Dusk تستدعي `AudioSegment` المحذوف.

## 7. النسخة المثالية
`Audio-المثالي.php`: **20/20 صالح**، **0 مضاف**، **10 مستبعدات**، 81 سطراً، `php -l` ناجح.

## 8. الفجوات
1. `Audio::videos()` و`Video::audio()` غائبتان؛ `audio_id` بلا علاقة.
2. `duration` و`file_size` مفتاحان وهميان في `$fillable`.
3. `AudioSegment` نموذج منقرض ما زال في 8 اختبارات Dusk.
4. لا اختبار لتقاطع `transcription_status` بين `audios` و`content_nodes`.
5. `book_id`/`series_id`/`language_id` أعمدة بلا مستهلك.

## 9. الأدلة
`Audio.php:25,27,28-45,58-95` · `000023:65` · `docs/كشف-Audio/schema.md §1` · `inheritance.csv` (58 صفاً) · `family-matrix.csv` (56 صفاً).

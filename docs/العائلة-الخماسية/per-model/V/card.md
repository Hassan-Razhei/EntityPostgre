# بطاقة الصنف — `Video` (9 أقسام)

> **الدور:** أصل تابع لـ`Audio` (رغم غياب العلاقة). **الأساس:** `7061f47c` — 10/10 نسخة — `Video-المثالي.php` 46 سطراً — `sha256 22db11be9610…`.
> **الملف الكامل:** `per-model/V/disclosure.md` · **الكشف المصدر:** `docs/كشف-Video/الكشف-الشامل.md`.

## 1. الهوية
`class Video extends Entity` (`app/Models/Video.php:18`). 10 blobs فريدة؛ الجدول `videos` بـ**57 عموداً** (شاملاً `id`).

## 2. المخطط والعقد
- `$table = 'videos'` (`:20`).
- `$fillable` = 14 مدخلاً / 13 مفتاحاً فريداً (`:24-39`)، منها `duration` بلا عمود.
- `$casts/$hidden/$appends`: غائبة في 10/10.
- `audio_id`: عمود `NULL` + `nullOnDelete` (`000023:65`)، **ليس في `$fillable`**.
- `thumbnail_path`: عمود موجود، خارج `$fillable`.

## 3. الوراثة والسمات
- يرث `Entity` كاملاً؛ **لا سمات محلية** (حُذف `HybridRelations` في `18a964ad`).
- لا تظليل لسمات الأب.
- `audio()` و`children()` **غائبتان** في 10/10 (الأخيرة تُورَّث من `Entity`).

## 4. العلاقات
| العلاقة | الحالة | الدليل |
|---|---|---|
| `nodes()` / `children()` | موروثة | `Entity.php:74-85` |
| `authors/versions/categories/tags/series/collections` | موروثة | `Entity.php:31` |
| `audio()` | **غائبة** رغم `audio_id` | `Video.php` (لا دالة) |
| `Audio::videos()` | **غائبة** | `Audio.php` (لا دالة) |
| `book()` | **غائبة** رغم `book_id` | `relations.csv` |

## 5. الملكية السطحية
- عضو محلي واحد: `get/setDurationAttribute` (`Video.php:41-51`).
- `duration` مفتاح افتراضي إلى `duration_ms`.
- `transcription_status` مشترك مع `content_nodes` بقاموسين.
- `book_id` و`audio_id` أعمدة أبوة بلا علاقات.

## 6. المستهلكون
اختبارات المشغّل/`studio` والوسائط؛ 0 مستهلك لـ`audio_id`/`Video::audio()`/`Audio::videos()`؛ اختبار Dusk واحد يستدعي `VideoSegment` المحذوف.

## 7. النسخة المثالية
`Video-المثالي.php`: **16/16 صالح**، **0 مضاف**، **6 مستبعدات**، 46 سطراً، `php -l` ناجح.

## 8. الفجوات
1. `Video::audio()` و`Audio::videos()` غائبتان؛ `audio_id` عمود يتيم.
2. `duration` مفتاح وهمي؛ `thumbnail_path` خارج `$fillable`.
3. `VideoSegment` منقرض ما زال في Dusk.
4. لا اختبار لـ`audio_id`/الحذف/TV.
5. `book_id` مضاعف مع `audio_id` → `Video` له أبوان (DAG).

## 9. الأدلة
`Video.php:18,20,24-39,41-51` · `000023:65-66` · `docs/كشف-Video/schema.md §2,§8` · `inheritance.csv` (54 صفاً) · `family-matrix.csv` (56 صفاً).

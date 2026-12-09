# تقرير الوكيل V3 — مخطط `videos` وبياناتها

## 0. النطاق والمنهج
قُرئت 34 مرجعاً في المستودعات الثلاثة (`zaidd`, `hassan`, `postgre`) عبر `git ls-tree/grep/show/diff/log` على bare repos (بلا checkout)، ثمّ طوبق الناتج على شجرة العمل `/home/z/Documents/0-project/EntityAdapter` (HEAD `1d8e483`) وعلى قاعدة `entity_adapter` الحيّة (`information_schema`, `pg_constraint`, `pg_indexes`). لم يُعدَّل أي ملف خارج مخرجات V3.

## 1. الإجابات المطلوبة

### عدد أعمدة `videos`
**57 عموداً** شاملاً المفتاح الأساسي `id` (أي **56 عموداً غير المفتاح**) في الحالة النهائية، مقابل 8 عند الإنشاء (2025-12-26) و14 قبل إعادة الكتابة (2026-10-13).
الدليل: `database/migrations/2026_01_01_000023_create_videos_table.php:18-82` = 57 سطر عمود؛ `information_schema.columns where table_name='videos'` = 57 صفاً؛ blob الملف `5dfa12c5` = `postgre@EntityAdapter` = HEAD.

### حالة `audio_id` والحذف
`uuid` **nullable**، بلا default ولا unique، FK إلى `audios(id)` بـ**`nullOnDelete()` = ON DELETE SET NULL**، مع فهرس `idx_videos_audio_status (audio_id, status)`، وأول ظهور في `310b7de` (2026-11-29) فقط.
الدليل: `create_videos_table.php:65` (`$table->foreignUuid('audio_id')->nullable()->constrained('audios')->nullOnDelete()`), `:87`؛ `pg_constraint` → `videos_audio_id_foreign ... ON DELETE SET NULL`؛ `git grep audio_id -- database/migrations` على المراجع الثلاثة لا يعطي إلا `postgre@EntityAdapter`.
الأثر: حذف Audio صلباً → يبقى Video ويُصفَّر `audio_id`؛ حذفاً ناعماً (Audio يستعمل SoftDeletes) → لا أثر للـFK إطلاقاً. لا `Video::audio()` ولا `Audio::videos()` في الكود، والبيانات 0/100 → العمود معطّل تشغيلياً.

### مصير `video_segments`
**مجموعة MongoDB، وليست جدول SQL.** أُنشئت في `3ccc288` (2026-01-07) عبر `database/migrations/2026_01_07_000000_migrate_to_separated_collections.php` نقلًا من `EntityContent` حيث `entity_type='video'`، بحقول `video_id,slug,type,title,order,content_blocks,metadata,last_updated,start_time,end_time` (docblock `VideoSegment.php:9-18`) وفهرس `video_hierarchy (video_id,order)` (`MongoIndexSeeder.php:33`).
في حقبة postgre انحلّت إلى `content_nodes` (`VideoSegment extends ContentNode` يضبط `entity_type='video'`, `git show 85f84fe^:app/Models/VideoSegment.php:8-22`)، ثم **حُذف الصنف** في `85f84fe` (2026-10-13). لا يوجد جدول `video_segments` في SQL (استعلام `information_schema` = 0)، والمجموعة لا تُسقطها أي migration إلا `down()` (`:108`). البقايا: `MongoIndexSeeder` غير مسجّل، و`tests/Browser/Studio/StudioContentProcessTest.php:138` ينادي صنفاً محذوفاً.

### أين `duration`/`thumbnail`/`segments`/`transcription_status`؟
| الحقل | الموضع |
|---|---|
| `duration` | عمود قديم `integer` ثوانٍ حُذف في 310b7de؛ اليوم **accessor** على `videos.duration_ms` (`Video.php:42-50`) |
| `duration_ms` | `videos:39` |
| `thumbnail` | `videos.thumbnail_path` (`:56`) — لا عمود باسم `thumbnail` |
| `segments_count` | `videos:59` (و`audios:57`) — **لا** في `content_nodes` |
| `transcription_status` | `videos:60` بقيد 4 قيم؛ و`content_nodes:57` بقيد 5 قيم مختلفة → عمودان مستقلان |
| `start_seconds`/`end_seconds` | **غير موجودين** في أي مخطط SQL؛ `content_nodes` يستعمل `start_ms/end_ms` (`:43-44`)، و`VideoSegment` القديم `start_time/end_time` |

### `canonical_urn` / `path` / أعمدة الوسائط
- `canonical_urn`: في `videos` (`:20`) و`content_nodes` (`:27`) كعمودين مستقلين.
- `path`: في `content_nodes` فقط (LTREE على pgsql، `:32,77`)؛ غير موجود في `videos`.
- الوسائط داخل `videos` نفسها: `file_path,cover_path,thumbnail_path,stream_url,file_size_bytes,file_checksum` (`:49-61`). لا `disk`/`mime`، ولا جدول media مستقل.

## 2. أهم 5 تغييرات
1. **2025-12-26 `4434edf`** — الإنشاء الأول: 8 أعمدة (`id,title,slug,duration,format,timestamps,deleted_at`).
2. **2025-12-26..2026-01-13** — تراكم بطيء: `description/cover_path/file_path` (`d311744`)، `serial_number` بـSQL خام MySQL (`2e61c7e`)، `code` (`4ff4f85`) → 13 عموداً.
3. **2026-10-04 `5563536`** — ترحيل postgre نظيف: `serial_number` داخل Blueprint (بلا `AFTER id`) → 13.
4. **2026-10-13 `91af14f`** — `status` enum 6 قيم + فهرس → 14.
5. **2026-11-29 `310b7de`** — إعادة كتابة كاملة: −`duration`، +44 عموداً، 6 FKs (كلها SET NULL)، قيدا CHECK، GIN على `metadata`، وأول ظهور لـ`audio_id` و`thumbnail_path` و`segments_count` → **57**. (خسارة جانبية: فهرس `code` وفهرس `status` المفرد).

## 3. التقاطع مع `$fillable` (14)
13 مفتاحاً لها أعمدة؛ **`duration` وحده بلا عمود** ويعمل عبر accessor. وبالمقابل 44 عموداً غير قابل للكتابة الجماعية (أهمها `audio_id`, `segments_count`, `transcription_status`, `thumbnail_path`, `metadata`).
المصنع يضبط 23 حقلاً (7 داخل fillable و16 خارجه)، بلا `audio_id` وبلا أي `VideoSegment`؛ والباذر `VideoSeeder` = `factory()->count(100)` فقط. البيانات: 100 صف، 0 بـ`audio_id`، 100 بـ`metadata='[]'` (المصنع يكتب مصفوفة بينما افتراضي العمود كائن `{}`).

## 4. المخرجات
- `/home/z/Documents/0-project/EntityAdapter/docs/كشف-Video/schema.md`
- `/home/z/Documents/0-project/EntityAdapter/docs/كشف-Video/data.md`
- `/home/z/Documents/0-project/EntityAdapter/docs/كشف-Video/agents/V3/report.md`

## 5. الأدلة المختصرة
1. `database/migrations/2026_01_01_000023_create_videos_table.php:18-103` (57 عموداً + 7 فهارس + 2 CHECK + 6 FKs).
2. `information_schema.columns`/`pg_constraint`/`pg_indexes` على `entity_adapter` (57 صفاً؛ `videos_audio_id_foreign ON DELETE SET NULL`؛ لا `video_segments`).
3. `postgre.git`: `310b7de` blob `5dfa12c5` (`git hash-object` للملف العامل مطابق)، `git diff 8ea08c8..1c21c1f` = `+status` فقط، `git show 85f84fe --stat` = حذف `VideoSegment.php`.
4. `zaidd.git`/`hassan.git`: blobs `7b301bbe/e67267e3/72f7b624/1df416b7` للحالات 1–4؛ `3ccc288` أول `VideoSegment`؛ `migrate_to_separated_collections.php:76-95,108`.
5. `app/Models/Video.php:22-50`، `database/factories/VideoFactory.php:16-62`، `database/seeders/VideoSeeder.php:17`، `database/seeders/DatabaseSeeder.php:57`.
6. `tests/Feature/Factories/FactorySmokeTest.php:95-97` (duration→duration_ms)، `tests/Unit/Observers/EntityLifecycleObserverTest.php:126-135` (slug)، `tests/Browser/Studio/StudioContentProcessTest.php:138` (VideoSegment ميت).

## 6. حدود
لم يُحلَّل `Book`/`Manuscript`/`Audio`/`ContentNode`/`VideoSegment` ككشوف مستقلة؛ ذُكرت أعمدتها/جداولها فقط كقرينة. لم يُعدَّل أي ملف خارج المسارات الثلاثة أعلاه.

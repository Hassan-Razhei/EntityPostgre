# مخطط `videos` — كشف الوكيل V3

النطاق: مخطط جدول/مجموعة `videos` تاريخياً (المستودعات الثلاثة) + مشروع العمل، مع ملف `audio_id`، ومصير `video_segments`، وموضع حقول المحتوى. لا تحليل لنماذج `Book`/`Manuscript`/`Audio`/`ContentNode`/`VideoSegment` ككشوف.

**المراجع:** `zaidd`, `hassan`, `postgre` من `/home/z/Documents/0-project/.git-refs/entity/` (قراءة فقط) + شجرة العمل `/home/z/Documents/0-project/EntityAdapter` (HEAD `1d8e483`, 2026-11-30).
**قاعدة الحسم:** الملف الجاري `database/migrations/2026_01_01_000023_create_videos_table.php` (blob `5dfa12c`) مطابق لـ `postgre@EntityAdapter` وHEAD، ومُتحقَّق منه على قاعدة `entity_adapter` الحيّة عبر `information_schema` و`pg_constraint` و`pg_indexes`.

---

## 0. الخلاصة التنفيذية

| السؤال | الجواب | الدليل |
|---|---|---|
| عدد أعمدة `videos` النهائي | **57** | القسم 2 + استعلام `information_schema` |
| `audio_id` | `uuid` **nullable**، FK → `audios(id)` **ON DELETE SET NULL**، أول ظهور في `310b7de` (2026-11-29) | `create_videos_table.php:65,87` |
| أثر حذف Audio على Video | لا يُحذف الـVideo؛ يُصفَّر `audio_id`؛ والحذف الناعم لا يمسّه أصلاً | `pg_constraint` + `Audio` SoftDeletes |
| `video_segments` | **مجموعة MongoDB** لا جدول SQL؛ أُدخلت في `3ccc288` (2026-01-07) وحُلّت إلى صفوف `content_nodes` (entity_type=`video`) ثم حُذف الصنف في `85f84fe` (2026-10-13) | القسم 5 |
| `duration` | انتقل من `videos.duration` (ثوانٍ) إلى `videos.duration_ms` في `310b7de`؛ `duration` اليوم **accessor** لا عمود | `Video.php:42-50` |
| `thumbnail` | `videos.thumbnail_path` (لا `thumbnail`) | `create_videos_table.php:56` |
| `segments_count` | `videos.segments_count` (لا في `content_nodes`) | `create_videos_table.php:59` |
| `transcription_status` | موجود في `videos` **و** `content_nodes` بعمودين مستقلين وبقيدين مختلفين | القسم 6 |
| `canonical_urn` | في `videos` **و** `content_nodes` (عمودان مستقلان) | `:20` و`content_nodes:27` |
| `path` | في `content_nodes` فقط (LTREE) — **ليس** في `videos` | `content_nodes:32,77` |
| أعمدة الوسائط | داخل `videos` نفسها؛ لا يوجد جدول `media` ولا `disk`/`mime` | القسم 8 |

---

## 1. الخط الزمني: 7 حالات للمخطط (لا migrations إضافية)

لا يوجد أي migration لاحق يعدّل `videos` بـ`ALTER`/`Schema::table`؛ كل تطور المخطط جرى **بإعادة كتابة ملف الإنشاء نفسه** (destructive-by-design). المصدر: بحث `database/migrations` في المستودعات الثلاثة لا يعطي إلا ملف إنشاء واحد لكل عائلة + `migrate_to_separated_collections` (Mongo فقط).

| # | الحقبة | commit | تاريخ | blob | الأعمدة | التغيير |
|---|---|---|---|---|---|---|
| 1 | zaidd | `4434edf` | 2025-12-26 | `7b301bbe` | 8 | الإنشاء الأول: `id,title,slug,duration,format,created_at,updated_at,deleted_at` |
| 2 | zaidd | `d311744` | 2025-12-26 | `e67267e3` | 11 | +`description`,`cover_path`,`file_path` |
| 3 | zaidd | `2e61c7e` | 2025-12-28 | `72f7b624` | 12 | +`serial_number` بـ`DB::statement ... AFTER id` (MySQL) |
| 4 | zaidd | `4ff4f85` | 2026-01-13 | `1df416b7` | 13 | +`code` (nullable + index) |
| 5 | postgre | `5563536` | 2026-10-04 | `8ea08c81` | 13 | ترحيل نظيف: `serial_number` داخل Blueprint، بلا `AFTER id` |
| 6 | postgre | `91af14f` | 2026-10-13 | `1c21c1fb` | 14 | +`status` (enum 6 قيم + index) |
| 7 | postgre | `310b7de` | 2026-11-29 | `5dfa12c5` | **57** | إعادة كتابة كاملة: −`duration`، +44 عموداً، FKs، قيود، فهارس، `audio_id` |
| — | العمل | `1d8e483` | 2026-11-30 | `5dfa12c5` | 57 | مطابق للحالة 7 |

### الأدلة
1. `git log --all -- database/migrations/*video*` في `zaidd.git` يعطي أربعة commits فقط: `4434edf`,`d311744`,`2e61c7e`,`4ff4f85`؛ وفي `postgre.git` ثلاثة: `5563536`,`91af14f`,`310b7de`.
2. `git diff 8ea08c8 1c21c1f` = سطر واحد فقط (`+ status`). `git diff 1c21c1f 5dfa12c` = 95 إضافة/13 حذفاً في الملف نفسه.
3. `git hash-object database/migrations/2026_01_01_000023_create_videos_table.php` = `5dfa12c519bb5526d5b32970469c8f0345fb56e7` = blob الحالة 7 (مطابقة الشجرة العاملة للمرجع).
4. توزيع الـblobs على المراجع (zaidd/hassan): `1df416b` في `master,BookContents,BookEditor,IndexedDB,Reader,TechEnhance,technologies`؛ `72f7b62` في `editor` و`tags/Basics`؛ `e67267e` في `tags/v1.0.0..v1.0.3`؛ `8ea08c8` في `hassan@EntityPostgre` و`postgre@EntityAuth,entity-storage`؛ `1c21c1f` في `postgre@EntityFront,EntityAISDK,EntityRefactor,main`.

> ملاحظة تاريخية: الحالة 3 استعملت `DB::statement('ALTER TABLE videos ADD serial_number ... AFTER id')` (`zaidd@2e61c7e:…:29`) وهي صيغة MySQL/MariaDB ولا تعمل على PostgreSQL؛ أُلغيت في الحالة 5 لمصلحة `$table->bigInteger('serial_number')->autoIncrement()->unique()`.

---

## 2. الجدول النهائي: 57 عموداً

`database/migrations/2026_01_01_000023_create_videos_table.php` + تأكيد حيّ من `information_schema.columns where table_name='videos'`.

العمود "أول ظهور" يعني أول حالة مخطط (من القسم 1) احتوت الاسم.

| # | العمود | النوع (PG) | NULL | DEFAULT | قيد/فهرس | أول ظهور |
|---|---|---|---|---|---|---|
| 1 | `id` | `uuid` | NO | — | PK | 1 |
| 2 | `serial_number` | `bigint` | NO | `nextval('videos_serial_number_seq')` | UNIQUE | 3 |
| 3 | `canonical_urn` | `varchar(255)` | YES | — | UNIQUE + index | 7 |
| 4 | `title` | `varchar(500)` | NO | — | — | 1 (بلا حد 500 حتى 6) |
| 5 | `subtitle` | `varchar(500)` | YES | — | — | 7 |
| 6 | `slug` | `varchar(255)` | NO | — | UNIQUE | 1 |
| 7 | `code` | `varchar(50)` | YES | — | **بلا فهرس** (فُقد في 7) | 4 |
| 8 | `status` | `varchar(30)` | NO | `'draft'` | CHECK `chk_videos_status` | 6 (enum) → 7 (varchar) |
| 9 | `content_type` | `varchar(50)` | NO | `'lecture'` | ضمن `idx_videos_content_status` | 7 |
| 10 | `speaker` | `varchar(255)` | YES | — | — | 7 |
| 11 | `series_id` | `uuid` | YES | — | FK → `series(id)` SET NULL | 7 |
| 12 | `season_number` | `integer` | YES | — | ضمن `idx_videos_series_season_ep` | 7 |
| 13 | `episode_number` | `integer` | YES | — | ضمن نفس الفهرس | 7 |
| 14 | `event_name` | `varchar(255)` | YES | — | — | 7 |
| 15 | `recording_date` | `date` | YES | — | — | 7 |
| 16 | `recording_hijri_year` | `integer` | YES | — | ضمن `idx_videos_year_status` | 7 |
| 17 | `recording_location` | `varchar(255)` | YES | — | — | 7 |
| 18 | `recording_city` | `varchar(100)` | YES | — | — | 7 |
| 19 | `recording_country` | `varchar(100)` | YES | — | — | 7 |
| 20 | `duration_ms` | `bigint` | NO | `0` | — | 7 |
| 21 | `resolution` | `varchar(20)` | YES | — | — | 7 |
| 22 | `width_pixels` | `integer` | YES | — | — | 7 |
| 23 | `height_pixels` | `integer` | YES | — | — | 7 |
| 24 | `frame_rate` | `numeric(5,2)` | YES | — | — | 7 |
| 25 | `format` | `varchar(20)` | NO | `'mp4'` | — | 1 |
| 26 | `video_codec` | `varchar(50)` | YES | — | — | 7 |
| 27 | `audio_codec` | `varchar(50)` | YES | — | — | 7 |
| 28 | `bitrate` | `integer` | YES | — | — | 7 |
| 29 | `file_size_bytes` | `bigint` | NO | `0` | — | 7 |
| 30 | `file_checksum` | `char(64)` | YES | — | — | 7 |
| 31 | `stream_url` | `varchar(1000)` | YES | — | — | 7 |
| 32 | `external_id` | `varchar(255)` | YES | — | index `idx_videos_external_id` | 7 |
| 33 | `file_path` | `varchar(1000)` | YES | — | — | 2 |
| 34 | `cover_path` | `varchar(1000)` | YES | — | — | 2 |
| 35 | `thumbnail_path` | `varchar(1000)` | YES | — | — | 7 |
| 36 | `scenes_count` | `integer` | NO | `0` | — | 7 |
| 37 | `slides_count` | `integer` | NO | `0` | — | 7 |
| 38 | `segments_count` | `integer` | NO | `0` | — | 7 |
| 39 | `transcription_status` | `varchar(30)` | NO | `'not_started'` | CHECK `chk_videos_transcription` | 7 |
| 40 | `transcriber_id` | `uuid` | YES | — | FK → `users(id)` SET NULL | 7 |
| 41 | `transcription_completed_at` | `timestamptz` | YES | — | — | 7 |
| 42 | `audio_id` | `uuid` | YES | — | FK → `audios(id)` SET NULL + `idx_videos_audio_status` | 7 |
| 43 | `book_id` | `uuid` | YES | — | FK → `books(id)` SET NULL + `idx_videos_book_status` | 7 |
| 44 | `language_id` | `uuid` | YES | — | FK → `languages(id)` SET NULL | 7 |
| 45 | `abstract` | `text` | YES | — | — | 7 |
| 46 | `description` | `text` | YES | — | — | 2 (`longText`) |
| 47 | `metadata` | `jsonb` | NO | `'{}'::jsonb` | GIN `idx_videos_metadata_gin` | 7 |
| 48 | `license_type` | `varchar(50)` | NO | `'public_domain'` | — | 7 |
| 49 | `copyright_status` | `varchar(50)` | NO | `'unknown'` | — | 7 |
| 50 | `created_by` | `uuid` | YES | — | FK → `users(id)` SET NULL | 7 |
| 51 | `is_featured` | `boolean` | NO | `false` | — | 7 |
| 52 | `views_count` | `integer` | NO | `0` | — | 7 |
| 53 | `plays_count` | `integer` | NO | `0` | — | 7 |
| 54 | `downloads_count` | `integer` | NO | `0` | — | 7 |
| 55 | `created_at` | `timestamptz` | NO | `CURRENT_TIMESTAMP` | — | 1 |
| 56 | `updated_at` | `timestamptz` | NO | `CURRENT_TIMESTAMP` | — | 1 |
| 57 | `deleted_at` | `timestamptz` | YES | — | SoftDeletes | 1 |

**ما حُذف:** `duration` (كان `integer default 0` بالثواني، من الحالة 1 إلى 6) حُذف في الحالة 7 واستُبدل بـ`duration_ms` (`git show 310b7de -- …/create_videos_table.php`).
**ما أُعيد تسميته صراحةً:** لا يوجد `renameColumn` في أي commit؛ التغيير إعادة كتابة إنشاء.

### الأدلة
1. `create_videos_table.php:14-92` يعلن الأعمدة المتسلسلة كما في الجدول.
2. استعلام `information_schema.columns` الحيّ يعيد 57 صفاً بالنفس (تم تصنيفها سابقاً).
3. الحالات 1–6 موثّقة بـblobs: `git show 4434edf:…` (8 أعمدة)، `git show e67267e3` (11)، `git show 72f7b624` (12)، `git show 1df416b7` (13 مع `code`)، `git show 8ea08c81` (13 بلا `status`)، `git show 1c21c1fb` (14).
4. `git show 310b7de --stat` = `95 insertions(+), 13 deletions(-)` في ملف الإنشاء، بلا أي migration إضافي (`ls database/migrations | wc -l` = 48، منها ملف واحد لـ`videos`).

---

## 3. القيود والفهارس (حالة `pg_constraint`/`pg_indexes` الحيّة)

### المفاتيح الأجنبية (6، كلها `ON DELETE SET NULL`)

| القيد | العمود | الهدف | السلوك |
|---|---|---|---|
| `videos_series_id_foreign` | `series_id` | `series(id)` | SET NULL |
| `videos_transcriber_id_foreign` | `transcriber_id` | `users(id)` | SET NULL |
| `videos_audio_id_foreign` | `audio_id` | `audios(id)` | SET NULL |
| `videos_book_id_foreign` | `book_id` | `books(id)` | SET NULL |
| `videos_language_id_foreign` | `language_id` | `languages(id)` | SET NULL |
| `videos_created_by_foreign` | `created_by` | `users(id)` | SET NULL |

المصدر: `create_videos_table.php:30,61,65,66,67,75`. لا `cascadeOnDelete` ولا `restrict` في الجدول كله.

### الفهارس

| الاسم | الأعمدة | النوع |
|---|---|---|
| `videos_pkey` | `id` | UNIQUE btree |
| `videos_serial_number_unique` | `serial_number` | UNIQUE btree |
| `videos_canonical_urn_unique` | `canonical_urn` | UNIQUE btree |
| `videos_slug_unique` | `slug` | UNIQUE btree |
| `idx_videos_series_season_ep` | `series_id, season_number, episode_number` | btree |
| `idx_videos_content_status` | `content_type, status` | btree |
| `idx_videos_audio_status` | `audio_id, status` | btree |
| `idx_videos_book_status` | `book_id, status` | btree |
| `idx_videos_year_status` | `recording_hijri_year, status` | btree |
| `idx_videos_external_id` | `external_id` | btree |
| `idx_videos_canonical_urn` | `canonical_urn` | btree (**زائد** مع UNIQUE) |
| `idx_videos_metadata_gin` | `metadata` | GIN |

### قيود CHECK (pgsql فقط)

| القيد | التعريف |
|---|---|
| `chk_videos_status` | `status IN ('draft','transcribed','verified','revised','curriculum','published')` |
| `chk_videos_transcription` | `transcription_status IN ('not_started','in_progress','reviewed','final')` |

### الأدلة
1. `create_videos_table.php:85-91` (الفهارس) و`:94-103` (كتلة `pgsql` للقيود وGIN).
2. `pg_constraint` الحيّ يعيد 4 قيود UNIQUE/PK + 6 FKs + قيدي CHECK حرفياً كما بالجدول.
3. `pg_indexes` الحيّ يعيد 12 فهرساً؛ **لا يوجد فهرس على `code`** ولا فهرس مفرد على `status` رغم أنهما كانا موجودين قبل `310b7de` (`8ea08c81:14-15` فيه `code()->index()` و`slug()->unique()->index()`، و`1c21c1fb:16` فيه `status()->index()`).
4. `idx_videos_metadata_gin` لا يُنشأ إلا على pgsql (`:94`)، و`jsonb` نفسه غير محمول على MySQL — المشروع الآن PG-حصري (`DB_CONNECTION=pgsql` في `.env:29`).

---

## 4. `audio_id` — الملف الكامل

| البند | القيمة | الدليل |
|---|---|---|
| النوع | `uuid` | `create_videos_table.php:65` |
| Nullable | **نعم** (`->nullable()`) | نفس السطر |
| Default | لا | `information_schema` (column_default = NULL) |
| Unique | لا | `pg_indexes` |
| FK | `audios(id)` | `->constrained('audios')` |
| سلوك الحذف | **`nullOnDelete()` = ON DELETE SET NULL** | `pg_constraint` |
| أول ظهور | الحالة 7 فقط (`310b7de`, 2026-11-29, blob `5dfa12c5`) | `git log`/`git grep` |
| قبل ذلك | **لا وجود** لـ`audio_id` في `videos` في أي من الحالات 1–6 ولا في `zaidd`/`hassan`/`postgre` قبل هذا الـcommit | `git grep audio_id -- database/migrations` على 34 مرجعاً: لا نتيجة إلا `postgre@EntityAdapter` |
| فهرس مرافق | `idx_videos_audio_status (audio_id, status)` | `:87` |

### أثر حذف Audio على Video
1. **حذف صلب** (`forceDelete`) لصف `audios`: PostgreSQL ينفّذ `ON DELETE SET NULL` → يبقى صف `videos` كاملاً، ويصبح `audio_id = NULL`. لا cascade، لا restrict.
2. **حذف ناعم** (`$audio->delete()`): `audios` يستعمل `SoftDeletes` (`create_audios_table.php:74`)، فالـFK لا يُثار إطلاقاً ويبقى `audio_id` مشيراً إلى صف منطقياً محذوف.
3. **مستوى Eloquent:** لا يوجد `Video::audio()` ولا `Audio::videos()` في الكود الحالي (`grep -n "function videos" app/Models/Audio.php` بلا نتيجة؛ `app/Models/Video.php` بلا `audio`). إذن لا cascade/observer على مستوى النموذج؛ الأثر محصور بقاعدة البيانات.
4. **البيانات الحيّة:** `videos` = 100 صف، منها **0** بـ`audio_id` غير NULL؛ أي أن العمود غير مستخدم عملياً والعلاقة معطّلة فعلياً.
5. **العكس:** `audios` لا يحتوي `video_id` (`Schema::hasColumn('audios','video_id')` = no)، فالعلاقة أحادية الاتجاه (Audio واحد ← عدة Videos) وبدون `hasMany` مقابل.

> شذوذ جانبي (خارج ملكية V3 لكنه يخص تدقيق `audio_id`): `app/Models/ContentNode.php:66` يعلن `audio_id` داخل `$fillable`، لكن `content_nodes` **لا عمود** بهذا الاسم (`Schema::hasColumn('content_nodes','audio_id')` = no؛ migration `:22-73` بلا العمود). أي كتابة `audio_id` على ContentNode تُهمَل صامتة.

---

## 5. `video_segments` — المصير الكامل

### أ. الحقبة الأولى (zaidd/hassan): مجموعة MongoDB

|البند|القيمة|الدليل|
|---|---|---|
|النوع|**MongoDB collection**، ليست جدول SQL|`zaidd@master:app/Models/VideoSegment.php:24-25` (`$connection='mongodb'; $collection='video_segments'`)|
|أول ظهور|commit `3ccc288` (2026-01-07)|`git log --all -- app/Models/VideoSegment.php`|
|من يُنشئها|`database/migrations/2026_01_07_000000_migrate_to_separated_collections.php` (ليست migration SQL؛ تنقل من `EntityContent`)|`:76-95` `migrateVideos()`|
|المصدر|صفوف `EntityContent` حيث `entity_type='video'`|`:78`|
|أعمدة/حقول المستند|`video_id, slug, type, title, order, content_blocks, metadata, last_updated, start_time, end_time`|`:81-92` (الكتابة) + docblock `VideoSegment.php:9-18`|
|فهرس|`video_hierarchy` على `(video_id, order)`|`MongoIndexSeeder.php:33-36`|
|الحجم التاريخي المعلن|~30k مستند|`docs/changes_checklist.md:393`|
|الإسقاط|لا migration SQL تُسقطها. `down()` فقط تنفّذ `dropCollection('video_segments')`|`migrate_to_separated_collections.php:108`|
|وجودها في المراجع|لا في `tags/Basics` ولا `v1.0.x` (refs.json: `VideoSegment=null`)؛ تظهر من `editor`/`BookContents` فصاعداً|`refs.json:130,143`|

### ب. الحقبة الثانية (postgre): انحلال إلى ContentNode ثم حذف

1. في `5563536` (2026-10-04) بقيت مجموعة Mongo كما هي (الترحيل نسخة).
2. في `85f84fe^` (أي قبل 2026-10-13) صار `VideoSegment` مجرد **مهايئ رقيق** يرث `ContentNode` ويضبط `entity_type='video'` و`type='segment'`، ويحوّل `video_id` إلى `entity_id`:
   ```
   class VideoSegment extends ContentNode { ... setVideoIdAttribute → attributes['entity_id']=value; attributes['entity_type']='video' }
   ```
   الدليل: `git show 85f84fe^:app/Models/VideoSegment.php:1-38`.
3. في `85f84fe` (2026-10-13) **حُذف الصنف** (`app/Models/VideoSegment.php | 39 ---------` ضمن `--stat`) مع `AudioSegment` و`BookChild`، وتوحّدت الشجرة في `ContentNode`.
4. لا يوجد جدول `video_segments` في SQL: `select ... where table_name='video_segments'` = 0، و`... like '%segment%'` = 0. و`content_nodes` الحالي يحوي 0 صف بـ`entity_type='video'`.

### ج. الأثر الباقي (ديون تقنية)
- `database/seeders/MongoIndexSeeder.php:33` ما زال ينشئ فهرس `video_segments`، لكنه **غير مسجّل** في `DatabaseSeeder` (لا `call`)، وامتداد `mongodb` غير محمّل (`php -m | grep mongo` فارغ؛ `new MongoDB\Driver\Manager` يفشل).
- `tests/Browser/Studio/StudioContentProcessTest.php:138` ما زال ينادي `\App\Models\VideoSegment::create(...)` والصنف غير موجود → اختبار Dusk ميت.
- `database/seeders/SeedRealisticData.php:64,138-149` يستبدل «مقاطع الفيديو» بكتابة `$video->nodes()->create([... 'type'=>'scene', 'start_time'=>0, 'end_time'=>300 ...])` أي صفوف `content_nodes` — الحل الفعلي المعتمد.

### الأدلة (≥3)
1. `zaidd@master:app/Models/VideoSegment.php:5,24-25` = `MongoDB\Laravel\Eloquent\Model` + `$collection='video_segments'`.
2. `migrate_to_separated_collections.php:76-95,108` (إنشاء/إسقاط المجموعة) و`MongoIndexSeeder.php:33`.
3. `postgre@85f84fe^:app/Models/VideoSegment.php:8` (`extends ContentNode`) مقابل `git show 85f84fe --stat` (حذف الملف).
4. قاعدة SQL الحيّة: لا جدول `video_segments`، ولا أي جدول باسم فيه `segment`.

---

## 6. حقول المحتوى: أين تعيش فعلاً؟

| الحقل | `videos` | `content_nodes` | حكم |
|---|---|---|---|
| `duration` | **لا عمود** اليوم؛ كان `integer` ثوانٍ حتى الحالة 6، وحُذف في 7. يعمل كـaccessor/setter على `duration_ms` (`Video.php:42-50`) | لا | يخص Video → `videos.duration_ms` |
| `duration_ms` | `bigint NOT NULL DEFAULT 0` (`:39`) | لا | `videos` |
| `transcription_status` | `varchar(30) DEFAULT 'not_started'` + CHECK 4 قيم (`:60,97`) | `varchar(30) DEFAULT 'draft'` + CHECK 5 قيم مختلفة (`content_nodes:57,92`) | **عمودان مستقلان**؛ عمود Video هو `videos.transcription_status` |
| `segments_count` | `integer NOT NULL DEFAULT 0` (`:59`) | لا | `videos` (وكذلك `audios.segments_count:57`) |
| `thumbnail` | `thumbnail_path varchar(1000)` (`:56`) — لا عمود باسم `thumbnail` | لا (لا `thumbnail` ولا `thumbnail_path`) | `videos` |
| `start_seconds` | **غير موجود** | **غير موجود** (`start_ms`/`end_ms` بدلاً منه، `:43-44`) | لا وجود لأي منهما في SQL |
| `end_seconds` | **غير موجود** | **غير موجود** | لا وجود |
| امتداد الزمن التاريخي | — | `start_ms`,`end_ms bigint` (`content_nodes:43-44`) + CHECK ترتيب (`:88`) | عقد ContentNode |
| تراث المقاطع | — | — | `VideoSegment` (Mongo) كان يستعمل `start_time`/`end_time` (float) لا `start_seconds`/`end_seconds` |

### الأدلة
1. `grep -rn "start_seconds\|end_seconds" database/migrations app/Models` = لا نتيجة.
2. `create_videos_table.php:39,56,59,60` تثبت ملكية `duration_ms/thumbnail_path/segments_count/transcription_status` لجدول `videos`.
3. `create_content_nodes_table.php:43-44,57,88,92` تثبت أن `content_nodes` يملك `start_ms/end_ms` ونسخته الخاصة من `transcription_status` بقيم مختلفة.
4. `Video.php:42-50` يثبت أن `duration` واجهة توافقية لا عمود؛ و`Schema::hasColumn('videos','duration')` = **no**.

---

## 7. `canonical_urn` و`path`

| العمود | `videos` | `content_nodes` | ملاحظة |
|---|---|---|---|
| `canonical_urn` | `varchar(255) NULL UNIQUE` + فهرس (`:20,91`) | `varchar(255) NULL UNIQUE` + فهرس (`content_nodes:27,71`) | عمودان مستقلان بنفس الاسم — لا اشتقاق بينهما |
| `path` | **غير موجود** | `text NULL` على غير PG، و`LTREE` على PG (`content_nodes:31-33,77`) + GIST (`:93`) | `path` هرمي للعقد فقط |

### الأدلة
1. `create_videos_table.php` بلا أي `path` (`grep -n "path"` يعطي `file_path/cover_path/thumbnail_path` فقط).
2. `information_schema.columns` لـ`videos` بلا `path`.
3. `content_nodes` migration يعرّف الاثنين صراحةً، و`canonical_urn` فيه مكرّر عن videos بلا مفتاح ربط.
4. `zaidd` لم يعرف `canonical_urn` في `videos` إطلاقاً (الحالات 1–4)؛ أُدخل في 7.

---

## 8. أعمدة الوسائط: داخل `videos` لا في جدول منفصل

| العمود | موجود؟ | الموضع |
|---|---|---|
| `file_path` | نعم `varchar(1000)` | `videos:54` |
| `cover_path` | نعم `varchar(1000)` | `videos:55` |
| `thumbnail_path` | نعم `varchar(1000)` | `videos:56` |
| `stream_url` | نعم `varchar(1000)` | `videos:52` |
| `file_size_bytes` | نعم `bigint DEFAULT 0` | `videos:50` |
| `file_checksum` | نعم `char(64)` | `videos:51` |
| `disk` | **لا** في أي migration | — |
| `mime` / `mime_type` | **لا** في أي migration | — |

لا يوجد جدول وسائط مستقل: قائمة `Schema::create` في `database/migrations` لا تحوي `media`/`files`/`attachments`؛ والبحث عن `Schema::create` + `file_path` يعطي فقط `books,manuscripts,audios,videos,versions`.

### الأدلة
1. `create_videos_table.php:49-61` (قسم «الملفات»).
2. `grep -rn "disk\|mime" database/migrations/*video*` = لا نتيجة.
3. استعلام جداول `public` الحيّ لا يعطي جدول وسائط؛ `app/Models` لا يحوي `Media` (فقط `MediaManagerService`/`MediaStreamController` وهما يقرآن `videos.file_path` مباشرة).

---

## 9. الجداول الوسيطة (كيف يرتبط `videos` بالتصنيفات)

لا يوجد جدول `videoables` ولا FK من أي pivot إلى `videos`. الجسور الأربعة تستعمل **مفتاحاً بوليمورفياً نصياً** `entity_type='video'` + `entity_id` (uuid بلا FK):

| الجدول | العمودان | FK على الطرف الآخر فقط | صفوف video الحيّة |
|---|---|---|---|
| `taggables` | `entity_type,entity_id` | `tag_id` → tags CASCADE | 52 |
| `categorizables` | `entity_type,entity_id` | `category_id` → categories CASCADE | 42 |
| `collectables` | `entity_type,entity_id,order_column` | `collection_id` → collections CASCADE | 10 |
| `seriables` | `entity_type,entity_id,position` | `series_id` → series CASCADE | 6 |

التعريفات: `create_categorizables_table.php:19-20`، `create_taggables_table.php:19-20`، `create_collectables_table.php:19-21`، `create_seriables_table.php:19-21`.
هذا النمط موروث من zaidd (`2025_12_22_221006_create_tags_table.php:27-44`: `nullableUuidMorphs('entity')` + unique `tag_id,entity_id,entity_type`) — أي أن الربط لم يكن يوماً FK حقيقياً.

> تعارض تصميمي: `videos.series_id` (FK حقيقي، `:30`) **يزدواج** مع `seriables` (6 صفوف video)؛ لا قيد يمنع اختلافهما.

### الأدلة
1. `information_schema` عبر استعلام `group by entity_type` يعيد `video=52/42/10/6` كما بالجدول.
2. `pg_constraint` على `videos` لا يحوي أي FK واردة من هذه الجداول (لا شيء يشير إلى `videos.id` غير FKs الخارجة).
3. `EntityRelationsSeeder.php:46` يقيّد الربط بـ`Video::class => 30` كحد أقصى لكل نوع.

---

## 10. الفجوات والتعارضات (ملخصة)

| # | الفجوة | الأثر |
|---|---|---|
| G1 | لا يوجد migration `ALTER` تاريخياً؛ تعديل الإنشاء مباشرة | أي قاعدة قائمة لا تتحدث بـ`migrate`؛ تحتاج rebuild |
| G2 | `duration` باقٍ في `$fillable` بلا عمود | يعمل فقط عبر accessor؛ أي `SELECT duration` يفشل |
| G3 | `audio_id` بلا علاقة Eloquent وبلا بيانات (0/100) | عمود ميت تشغيلياً رغم وجود FK |
| G4 | `video_segments` بقايا (Seeder غير مسجّل + اختبار Dusk ينادي صنفاً محذوفاً) | فشل عند تشغيلهما |
| G5 | `transcription_status` بقيم متعارضة بين `videos` و`content_nodes` | نقل صف من عقد إلى Video يخالف CHECK |
| G6 | فهرس `code` و`status` فُقدا في `310b7de` | استعلامات التجميع/الفلترة بلا فهرس |
| G7 | `idx_videos_canonical_urn` مكرّر فوق UNIQUE | فهرس زائد |
| G8 | قيود CHECK تُنشأ على pgsql فقط | مخطط غير متماثل عبر المشغلات |
| G9 | `metadata` افتراضه `{}` لكن المصنع يكتب `[]` | 100/100 صف بقيمة `[]` بدل كائن |

---

## 11. فهرس الأدلة (مسارات للمراجعة)

**حالي (شجرة العمل):**
- `database/migrations/2026_01_01_000023_create_videos_table.php` (كامل)
- `database/migrations/2026_01_01_000022_create_audios_table.php:14-103`
- `database/migrations/2026_01_01_000030_create_content_nodes_table.php:22-102`
- `database/migrations/2026_01_01_000028..000031` (الجسور)
- `app/Models/Video.php:18-51`, `app/Models/ContentNode.php:66`, `app/Models/Audio.php` (بلا `videos()`)
- `config/database.php:116-129` (mongodb), `.env:29`

**تاريخي (bare repos، blob/commit):**
- `zaidd.git`: `4434edf:7b301bbe`, `e67267e3`, `72f7b624`, `4ff4f85:1df416b7`, `3ccc288`, `2026_01_07_000000_migrate_to_separated_collections.php`
- `hassan.git`: نفس blobs + `EntityPostgre:8ea08c81`
- `postgre.git`: `5563536:8ea08c81`, `91af14f:1c21c1fb`, `310b7de:5dfa12c5`, `85f84fe` (حذف VideoSegment)

**حيّ (قاعدة `entity_adapter`):** `information_schema.columns`, `pg_constraint`, `pg_indexes` — استعلاماتها مذكورة في متن الأقسام.

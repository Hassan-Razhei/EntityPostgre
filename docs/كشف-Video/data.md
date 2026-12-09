# بيانات `Video` — المصنع والباذر — V3

النطاق: `VideoFactory`, `VideoSeeder`, أي seeder/command يخص Video، وعلاقتها بأعمدة `videos`. لا تحليل لنماذج شقيقة.

---

## 1. `VideoFactory` (الحالي)

الملف: `database/factories/VideoFactory.php` (blob `f8cd4d7d` = `postgre@EntityAdapter`، أُدخل في `651b24e` 2026-11-30).

- `protected $model = Video::class;` (`:14`)
- الحقول المضبوطة (23): `title, code, status, content_type, speaker, season_number, episode_number, recording_date, duration_ms, resolution, width_pixels, height_pixels, frame_rate, format, video_codec, audio_codec, bitrate, file_size_bytes, transcription_status, scenes_count, segments_count, metadata, is_featured` (`:21-45`).
- لا يضبط: `audio_id`، `canonical_urn`، `slug` (يُولَّد في `Entity::booted()` — `app/Models/Entity.php:44-59`)، `serial_number` (sequence)، `file_path`، `thumbnail_path`، `stream_url`.
- `metadata => json_encode([])` أي `"[]"` (`:43`) بينما افتراضي العمود `'{}'::jsonb` (`000023:72`) → 100/100 صف بقيمة `[]`.
- `duration_ms` مشتق من `$durationMs = numberBetween(60_000, 7_200_000)` (`:19,30`) و`file_size_bytes = $durationMs * 500` (`:39`).

### States (2)
| State | الأثر | السطر |
|---|---|---|
| `published()` | `status='published'` | `:49-52` |
| `transcribed()` | `status='transcribed'`, `transcription_status='final'`, `transcription_completed_at=now()` | `:54-62` |

### لا يضبط `audio_id` ولا `VideoSegment` إطلاقاً
`grep -n "audio\|VideoSegment" database/factories/VideoFactory.php` = لا نتيجة. لا علاقة `audio()` في النموذج (`app/Models/Video.php` بلا `audio`).

---

## 2. `VideoSeeder`

الملف: `database/seeders/VideoSeeder.php` (blob `884bd961`).
- `Video::factory()->count(100)->create();` (`:17`) — لا حقول إضافية ولا states.
- مسجّل في `DatabaseSeeder.php:57` ضمن `$this->call([...])`.
- النتيجة الحيّة: `videos` = **100** صف، كلها `status='draft'`, `transcription_status='not_started'`, `segments_count=0`, `scenes_count=0`, `slides_count=0`, `audio_id IS NULL`, `file_path IS NULL`, `thumbnail_path IS NULL`, `stream_url IS NULL`, `canonical_urn IS NULL`, `metadata='[]'`.

---

## 3. باذرات أخرى تمسّ `videos`

| الملف | ما يفعله | السطور |
|---|---|---|
| `database/seeders/EntityRelationsSeeder.php` | يربط حتى 30 `Video` بالوسوم/التصنيفات/المجموعات/السلاسل عبر `entity_type='video'` | `:41-46,57-79` |
| `database/seeders/SeedRealisticData.php` | ينشئ `Video::create(['title','slug','type'=>'video','file_path'=>'video/sample.mp4'])` ثم «مقاطع» عبر `$video->nodes()->create(['type'=>'scene','start_time'=>0,'end_time'=>300])` | `:57-64,138-149` |
| `app/Console/Commands/SeedRealisticData.php` (`project:seed-realistic`) | يوزّع `status` على 6 قيم للفيديو و`code` بصيغة `VIDEO_GROUP_n` و`duration_ms` | `:403-418,428-433,461-463` |
| `database/seeders/MongoIndexSeeder.php` | ينشئ فهرس `video_segments` في Mongo — **غير مسجّل** في `DatabaseSeeder` | `:33-36` |

الملاحظة الجوهرية: `SeedRealisticData` (seeder + command) **لا يكتب** في `video_segments`؛ مقاطع الفيديو أصبحت صفوف `content_nodes` بـ`entity_type='video'` و`start_ms/end_ms` (النموذج `video->nodes()` موروث من `Entity`). أي أن المسار الحالي للمقاطع هو `content_nodes` لا الجدول/المجموعة القديمة.

---

## 4. البيانات الحيّة (قاعدة `entity_adapter`)

| القياس | القيمة |
|---|---|
| صفوف `videos` | 100 |
| `audio_id` غير NULL | **0** |
| `duration_ms > 0` | 100 |
| `metadata = '[]'` | 100 |
| صفوف `content_nodes` بـ`entity_type='video'` | 0 (الباذر الواقعي لم يُشغَّل؛ الشجرة فارغة) |
| `taggables/categorizables/collectables/seriables` بـ`video` | 52 / 42 / 10 / 6 |
| `versions` بـ`versionable_type='video'` | 0 |

المصدر: استعلامات `DB::table(...)` مباشرة على `pgsql` (سجل التنفيذ في تقرير V3).

---

## 5. التقاطع: `$fillable` (14) ↔ الأعمدة (57) ↔ المصنع ↔ الاختبارات

`app/Models/Video.php:22-37` = 14 مفتاحاً.

| # | مفتاح `$fillable` | عمود في `videos`؟ | المصنع | الاختبارات |
|---|---|---|---|---|
| 1 | `title` | نعم (4) | نعم | `EntityLifecycleObserverTest:63`, `FactoryGenerationTest:18` |
| 2 | `code` | نعم (7) | نعم | غير مباشر |
| 3 | `slug` | نعم (6) | لا (auto) | `EntityLifecycleObserverTest:72,135` |
| 4 | `status` | نعم (8) | نعم | `ContentStatusIntegrationTest:233` (جدول) |
| 5 | `duration_ms` | نعم (20) | نعم | `FactorySmokeTest:97` |
| 6 | **`duration`** | **لا عمود** — accessor/setter إلى `duration_ms` | لا | `FactorySmokeTest:95-96`, `CoreEntitiesCRUDTest:579` |
| 7 | `format` | نعم (25) | نعم | `FactoryGenerationTest:19` |
| 8 | `video_codec` | نعم (26) | نعم | — |
| 9 | `audio_codec` | نعم (27) | نعم | — |
| 10 | `description` | نعم (46) | لا | — |
| 11 | `cover_path` | نعم (34) | لا | — |
| 12 | `file_path` | نعم (33) | لا | — |
| 13 | `created_at` | نعم (55) | لا (auto) | — |
| 14 | `updated_at` | نعم (56) | لا (auto) | — |

**النتيجة:** 13 مفتاحاً لها أعمدة، ومفتاح واحد بلا عمود هو **`duration`** (`Schema::hasColumn('videos','duration')` = no؛ `create_videos_table.php` لا يعرّفه؛ `Video.php:42-50` يترجمه إلى `duration_ms`). وهو مفتاح «قانوني» فقط لأن setter مخصّص يعترضه قبل الكتابة.

**العكس:** 44 عموداً لا يظهر في `$fillable`، أهمها: `id, serial_number, canonical_urn, subtitle, content_type, speaker, series_id, season_number, episode_number, event_name, recording_*, resolution, width_pixels, height_pixels, frame_rate, bitrate, file_size_bytes, file_checksum, stream_url, external_id, thumbnail_path, scenes_count, slides_count, segments_count, transcription_status, transcriber_id, transcription_completed_at, audio_id, book_id, language_id, abstract, metadata, license_type, copyright_status, created_by, is_featured, views_count, plays_count, downloads_count, deleted_at`. أي أن المصنع يكتب 16 عموداً خارج `$fillable` عبر `factory()->create()` (المصنع يتجاوز fillable)، بينما `Video::create([...])` في الاختبارات لا يستطيع كتابتها.

**تأثير عملي:** `tests/Unit/Observers/EntityLifecycleObserverTest.php:126` ينشئ فيديوهين بنفس العنوان للتحقق من تفرّد الـslug — لا علاقة بـ`code`. و`audio_id` غير قابل للكتابة الجماعية أصلاً (لا في fillable ولا في المصنع).

---

## 6. الفجوات

| # | الفجوة | الدليل |
|---|---|---|
| D1 | `duration` في fillable بلا عمود | القسم 5 |
| D2 | المصنع يكتب `metadata` كمصفوفة `[]` بدل كائن `{}` | `VideoFactory.php:43` + 100/100 صف |
| D3 | `audio_id` غير مضبوط في المصنع ولا الباذر ولا الاختبارات، و0/100 صف | `grep audio database/factories` لا نتيجة |
| D4 | `MongoIndexSeeder` غير مسجّل ويستهدف Mongo غير المحمّل | `DatabaseSeeder.php` بلا ذكره |
| D5 | الباذر الواقعي لا يُنشئ مقاطع `content_nodes` للفيديو (0 صف) | القسم 4 |
| D6 | لا seeder يملأ أعمدة الوسائط (`file_path/thumbnail_path/stream_url`) → 0/100 | القسم 2 |

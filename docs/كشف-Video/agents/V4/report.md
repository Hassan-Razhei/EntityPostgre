# تقرير V4 — علاقات `Video` و`Audio` كطرف

**النطاق:** كل علاقة يعلنها أو يرثها `Video`، مع `Audio` كأب/طرف إلزامي. لم يُحلَّل `Book`/`Manuscript`/`Audio`/`ContentNode`/`VideoSegment` ككشف مستقل؛ قُرئت منها تعريفات الأطراف فقط.

**المصادر:** `zaidd.git` (13 مرجعاً) + `hassan.git` (14) + `postgre.git` (7) = **34 مرجعاً**، وكل تاريخها (`git log --all`) لا رؤوس المراجع فقط. أُحصيت **10 نسخ متميزة** من `app/Models/Video.php` و**11** من `app/Models/Audio.php` عبر التاريخ الكامل.

**المخرجات:** `docs/كشف-Video/relations.csv` (18 صفاً) + هذا التقرير. لم يُعدَّل أي ملف آخر.

---

## 0. النتيجة السريعة

| السؤال | النتيجة |
|---|---|
| `Video::audio()` | **غير موجودة إطلاقاً** — 0 من 10 نسخ، و0 إشارة في 34 مرجعاً |
| `Audio::videos()` | **غير موجودة إطلاقاً** — 0 من 11 نسخة، و0 إشارة في 34 مرجعاً |
| `videos.audio_id` | عمود `uuid` **nullable**، `FK → audios.id`، **nullOnDelete**؛ ليس في `$fillable`، ولا يكتبه factory/controller/request |
| `nodes()` / `children()` | موروثتان من `Entity`؛ لكن `children()` كانت **محلية `hasMany(VideoSegment)`** بين 2026-01-12 و2026-09-30 |
| `versions()` | محلية `morphMany` 28 دقيقة ثم **موروثة morphMany** من التريت؛ لم تكن `hasMany` قط |
| `authors()` | محلية `morphToMany` 28 دقيقة ثم **موروثة morphToMany** عبر `authorables` |
| `segments()` | **لم تُعلن في Video قط**؛ `VideoSegment` كان يُقرأ عبر `children()` فقط |
| العلاقات المعلنة محلياً في تاريخ Video | **3 فقط:** `versions`, `authors`, `children` |

**العدد في `relations.csv`:** 18 صفاً = 13 علاقة مطلوبة بالاسم + 5 علاقات موروثة إضافية من التريت (`activities`, `comments`, `notes`, `deletions`, `contents`).

من أصل 13 المطلوبة: **9 علاقات قائمة** (`nodes`, `children`, `versions`, `authors`, `bookers`, `categories`, `tags`, `series`, `collections`)، و**4 غير معلنة** (`audio`, `language`, `publisher`, `segments`) — الأولى والثانية عمودا FK فقط، والثالثة مسار غير مباشر عبر `versions`، والرابعة تراث `VideoSegment`.

---

## 1. المنهج والأدلة

1. `refs.json` يثبت أن كل مرجع فُحص بـ`git cat-file -e <commit>:app/Models/Video.php`، وأن `VideoSegment` غائب عن 6 مراجع لاحقة (`/tmp/opencode/video-scope/refs.md`).
2. استُخرجت كل نسخ `Video.php`/`Audio.php` من `git log --all` ثم `rev-parse <commit>:<path>`؛ فظهرت نسخ وسيطة لا تصل إليها رؤوس المراجع (مثل `c5f6cfc5` و`3324a9d1`).
3. البحث عن `Video::audio` و`Audio::videos` و`->audio()` و`->videos()` عبر كل مرجع بـ`git grep` أعاد **صفراً** في المستودعات الثلاثة.
4. تحقق بصمة العمل: `app/Models/Video.php` = `7061f47c` (postgre `651b24e2`, 2026-11-30)، و`app/Models/Audio.php` = `ee61bd97`، و`app/Traits/HasPolymorphicRelations.php` = `8621b566`، و`app/Models/Entity.php` = `0ad16f62`، و`create_videos_table.php` = `5dfa12c5` (postgre `310b7de`, 2026-11-29).

---

## 2. العلاقات المعلنة محلياً في `Video` (3 فقط)

### 2.1 `versions()` — محلية ثم موروثة

- **الإعلان المحلي الوحيد:** `blob c5f6cfc5:24-27` (commit `33a791e9`، 2025-12-28 19:50:36): `morphMany(Version::class, 'versionable')`.
- **الانتقال إلى التريت:** `blob 604f067e:28-31` (commit `4b9a8873`، 2025-12-28 20:18:46) — أي عاشت محلياً **28 دقيقة فقط**.
- **الحالي:** `app/Traits/HasPolymorphicRelations.php:27-30` (`morphMany`)، والجدول `versions(versionable_type, versionable_id)` في `database/migrations/2026_01_01_000024_create_versions_table.php:20-21`.
- **ليست `hasMany`:** لا يوجد أي `hasMany` باسم `versions` في أي نسخة من `Video.php` أو التريت.
- **ملاحظة تمييز:** اختبار `EntityVersioningTest.php:72-79` يسمّى `test_video_versioning` لكنه يجمّع الأشقاء بـ`code` وليس بعلاقة `versions()`؛ فلا يجوز الاستدلال به على العلاقة.

### 2.2 `authors()` — محلية ثم موروثة

- **الإعلان المحلي الوحيد:** `blob c5f6cfc5:32-35` (2025-12-28 19:50:36): `morphToMany(Author::class, 'authorable')`.
- **الانتقال:** `blob 604f067e:36-39` (2025-12-28 20:18:46).
- **الحالي:** `app/Traits/HasPolymorphicRelations.php:35-38`؛ الجدول `authorables(authorable_type, authorable_id, author_id)` في `2026_01_01_000013_create_authorables_table.php:18-28`.
- **الطرف المقابل (تعريف فقط):** `app/Models/Author.php:119-121` — `morphedByMany(Video::class, 'authorable')`.

### 2.3 `children()` — محلية `hasMany(VideoSegment)` ثم alias موروث

- **أول ظهور:** `blob 3324a9d1:27-30` (commit `c6202754`، 2026-01-12 01:13:53): `hasMany(VideoSegment::class, 'video_id', 'id')`.
- **النسخة المستقرة:** `blob d51763d8:40-43` (commit `4ff4f851`، 2026-01-13 18:01:42)، باقية في 14 طرف مرجعي (zaidd/hassan حتى 2026-04-05).
- **الإزالة من Video:** `blob 18a964ad` (hassan `ddf00112`، 2026-09-30 01:33:02) لم يعد يحتوي `children()`؛ وفي اللحظة نفسها أضيف `Entity::nodes()` و`Entity::children()` (`blob 1f191704:61-72`).
- **الحالي:** `app/Models/Entity.php:82-85` — `children()` تعيد `$this->nodes()`، و`Video.php` لا يعرّفها. لذا تغيّر معناها من «مقاطع Mongo» إلى «عقد ContentNode».

---

## 3. العلاقات الموروثة

### 3.1 من `Entity` (جدول `content_nodes`)

| العلاقة | النوع | المفتاح/morph | الدليل الحالي | أول ظهور |
|---|---|---|---|---|
| `nodes()` | `morphMany(ContentNode)` | `content_nodes.entity_type/entity_id` + `order` | `app/Models/Entity.php:74-77` | 2026-09-30، `blob 1f191704:61-64` |
| `children()` | alias إلى `nodes()` | نفسه | `app/Models/Entity.php:82-85` | 2026-09-30، `blob 1f191704:69-72` |
| `contents()` | alias إلى `nodes()` من التريت | نفسه | `app/Traits/HasPolymorphicRelations.php:255-258` | 2026-02-07، `blob 60b9e2e4:292-295` |

- `Entity` يستخدم التريت منذ أول commit: `blob 597eb299:16` (`use HasFactory, SoftDeletes, HasPolymorphicRelations, ...`).
- حذف `Entity` يمرّ عبر `nodes()` فقط: `app/Models/Entity.php:60-68`؛ لا يمسّ `videos`.
- استهلاك فعلي لـ`Video::nodes()`: `tests/Feature/Studio/ComprehensiveStudioSaveAndReloadTest.php:83,252,261,449`.

### 3.2 من `HasPolymorphicRelations`

| العلاقة | النوع | الجدول/morph | الدليل الحالي | أول ظهور في تاريخ Video |
|---|---|---|---|---|
| `tags()` | `morphToMany(Tag, 'entity', 'taggables')` | `taggables.entity_type/entity_id` | `HasPolymorphicRelations.php:74-82` | 2025-12-26 (التريت الأولي `b00ddf26:68-71`) |
| `categories()` | `morphToMany(Category, 'entity', 'categorizables')` | `categorizables.entity_type/entity_id` | `:84-92` | 2025-12-26 (`b00ddf26:78-81`) |
| `collections()` | `morphToMany(Collection, 'entity', 'collectables')` | `collectables.entity_type/entity_id` | `:94-98` | 2025-12-26 (`b00ddf26:88-91`) |
| `series()` | `morphToMany(Series, 'entity', 'seriables')` | `seriables.entity_type/entity_id` | `:100-104` | 2025-12-26 (`b00ddf26:94-97`) |
| `bookers()` | `morphToMany(Booker, 'bookable')` | `bookables.bookable_type/bookable_id` | `:43-46` | 2025-12-28 20:18 (`604f067e:44-47`) |
| `activities()` | `morphMany(Activity, 'entity')` | `activities.entity_type/entity_id` | `:51-54` | 2025-12-26 (`b00ddf26:25-28`) |
| `comments()` | `morphMany(Comment, 'entity')` | `comments.entity_type/entity_id` | `:56-59` | 2025-12-26 (`b00ddf26:30-33`) |
| `notes()` | `morphMany(Note, 'entity')` | `notes.entity_type/entity_id` | `:61-64` | 2025-12-26 (`b00ddf26:45-48`) |
| `deletions()` | `morphMany(Deletion, 'entity')` | `deletions.entity_type/entity_id` | `:66-69` | 2025-12-26 (`b00ddf26:50-53`) |

- أدلة الجداول: `2026_01_01_000029_create_taggables_table.php:18-27`، `000028_create_categorizables_table.php:18-27`، `000030_create_collectables_table.php:18-28`، `000031_create_seriables_table.php:18-25`، `000014_create_bookables_table.php:18-29`.
- أدلة الاستهلاك: `tests/Unit/Models/TagTest.php:59`، `tests/Unit/Models/CategoryTest.php:156`، `tests/Unit/Traits/CompletePolymorphicSystemTest.php:127,143`، `tests/Feature/ContentNodes/PolymorphicRelationsIntegrationTest.php:37-43`.
- **لا توجد علاقة `publisher()` ولا `language()` ولا `audio()` في التريت.** المسار الوحيد للناشر/اللغة هو `versions.publisher_id` / `versions.language_id`.

---

## 4. الغائبات والمزالق

### 4.1 `audio` — عمود بلا علاقة

- `database/migrations/2026_01_01_000023_create_videos_table.php:65`:
  `foreignUuid('audio_id')->nullable()->constrained('audios')->nullOnDelete()`.
- فهرس مركّب: السطر `:87` (`idx_videos_audio_status`).
- **ليس في `$fillable`:** `app/Models/Video.php:22-37` لا يضم `audio_id`.
- **لا يكتبه Factory:** `database/factories/VideoFactory.php:21-45` لا يضمه.
- **لا يكتبه Controller/Request:** `VideoController.php:25` علاقاته `tags, categories, authors, versions.publisher, comments.user`؛ ولا `audio` في `StoreVideoRequest.php:12-28` / `UpdateVideoRequest.php`.
- **أول ظهور للعمود: 2026-11-29 فقط** (`blob 5dfa12c5:65`)؛ غائب من أول مخطط PostgreSQL `8ea08c81` (2026-09-30) ومن `1c21c1fb` (2026-10-13).
- **تحذير:** `ContentNode` يضم `'audio_id'` في `$fillable` (`app/Models/ContentNode.php:66`) لكنه **ليس عموداً**؛ هو accessor/setter يحوّل إلى `entity_type='audio'` و`entity_id` (`ContentNode.php:147-156`). اختبارات Studio التي تكتب `audio_id` تكتبه على `ContentNode` لا على `videos` (`StudioContentProcessTest.php:103`، `BookChildTest.php:189`).

### 4.2 `language` — عمود بلا علاقة

- `videos.language_id` أُضيف 2026-11-29: `blob 5dfa12c5:67`، `nullable`/`nullOnDelete`.
- لا `language()` في `Video.php` ولا في التريت.
- الطرف المقابل يصل إلى الفيديو عبر `versions`: `app/Models/Language.php:77-86` (`hasManyThrough` مع `versionable_type='video'`).

### 4.3 `publisher` — لا عمود ولا علاقة مباشرة

- لا `publisher_id` في جدول `videos` (المخطط كله: `create_videos_table.php:25-104`).
- الناشر يُخزَّن في `versions.publisher_id` (`2026_01_01_000024_create_versions_table.php:27`)، ويُقرأ عبر `versions.publisher` (`VideoController.php:25`)، ويُكتب في `MediaManagerService::prepareVersionData()` (`MediaManagerService.php:133`).
- الطرف المقابل: `app/Models/Publisher.php:65-74` (`hasManyThrough` عبر `versions` مع `versionable_type='video'`).

### 4.4 `segments` / `VideoSegment` — تراث لا علاقة

- **`Video::segments()` لم تُعلن قط.** كل ما وُجد هو `children()`.
- `VideoSegment` أول ظهور 2026-01-07 (`blob 90b2b8b8`)، وكان `MongoDB\Model` بعلاقة `video()` `belongsTo` (`blob 460f420e:31-34`).
- بعد التحول إلى PostgreSQL صار `VideoSegment extends ContentNode` ويعيد `video()` كـ`belongsTo(Video::class, 'entity_id')` (`blob f71a8efe:8,35-38`)، مع `entity_type='video'` (`f71a8efe:17-18`).
- **حُذف الملف** في postgre `85f84fe` (2026-10-13 22:11:58، `app/Models/VideoSegment.php | 39 ---`). لا وجود له في `app/Models` الحالي.
- **مرجع معلّق:** `tests/Browser/Studio/StudioContentProcessTest.php:138` ما زال ينادي `\App\Models\VideoSegment::create(...)` بعد حذف الصنف. (الـseeder انتقل إلى `$video->nodes()->create(...)`: `SeedRealisticData.php:138-149`).
- **العلاقة المنقرضة:** `VideoSegment::video()` (`f71a8efe:35-38`) و`ContentNode::video()` (`ContentNode.php:126-129`) هما الطرفان الباقيان؛ `Video` لا يملك عكساً لهما.

### 4.5 `series_id` / `book_id` — أعمدة يتيمة إضافية

- `videos.series_id` و`videos.book_id` و`videos.language_id` و`videos.audio_id` أُضيفت **كلها في commit واحد** (postgre `310b7de`، 2026-11-29) في `blob 5dfa12c5:30,65-67`.
- لا `belongsTo` لأي منها في `Video`؛ `series()` القائمة هي `morphToMany` عبر `seriables` وليست `belongsTo(series_id)` — ازدواج رابط.
- `book_id` خارج نطاق V4 (لا تحليل لـ`Book`)، لكنه عمود بلا علاقة أيضاً.

---

## 5. الأجوبة الإلزامية

### 1) هل توجد `Video::audio()` في أي نسخة؟

**لا. صفر من 10 نسخ متميزة، وصفر إشارة في 34 مرجعاً.**

- `git grep -E "Video::audio|->audio\(\)"` على كل المراجع = 0.
- النسخ العشر كلها لا تضم أي `function audio`: `fecf461e`, `433a234e`, `c5f6cfc5`, `997815ad`, `3324a9d1`, `c6979e83`, `d51763d8`, `18a964ad`, `2e96f0e2`, `7061f47c`.
- الحالي: `app/Models/Video.php:18-51` لا يضم أي علاقة أصلاً.

### 2) هل توجد `Audio::videos()` في أي نسخة من Audio؟

**لا. صفر من 11 نسخة متميزة، وصفر إشارة في 34 مرجعاً.**

- النسخ الإحدى عشرة: `aaec6e9b`, `37a458ba`, `fef5df78`, `812d047e`, `1c554d21`, `8cd5e0a5`, `237a7355`, `7507d923`, `843e11bc`, `5d0538a9`, `ee61bd97`.
- العلاقات الوحيدة في تاريخ Audio: `children()` (`hasMany(AudioSegment, 'audio_id')`) و`segments()` كـalias مؤقت (2026-02-07 → 2026-02-09).
- `segments()` وُلد في `blob 7507d923:88-96` ثم أُزيل في `a70f1bf3` (2026-02-09) بعنوان «remove redundant segments alias».
- الحالي: `app/Models/Audio.php:25-97` لا يضم أي علاقة، ولا `videos`.

### 3) حالة `audio_id` من المخطط؛ هل هو fillable؟ هل يكتبه factory/controller؟

- **المخطط:** `nullable`، `foreignUuid`، `FK → audios.id`، `nullOnDelete` (`create_videos_table.php:65`)، مفهرس مع `status` (`:87`).
- **أول ظهور:** 2026-11-29 (`blob 5dfa12c5`)، وليس في المخطط الأول `8ea08c81` (2026-09-30) ولا `1c21c1fb` (2026-10-13).
- **fillable:** لا (`Video.php:22-37`).
- **Factory:** لا (`VideoFactory.php:21-45`).
- **Controller/Request:** لا (`VideoController.php:25`، `StoreVideoRequest.php:12-28`، `UpdateVideoRequest.php:12-28`).
- **الاستخدام الوحيد لـ`audio_id`:** على `ContentNode` كـaccessor وهمي (`ContentNode.php:66,147-156`)؛ الاختبارات تكتبه هناك (`StudioContentProcessTest.php:103`، `BookChildTest.php:189`).
- **الخلاصة:** عمود أُضيف للمخطط متأخراً وبقي بلا علاقة وبلا كتابة من نموذج `Video`.

### 4) عند حذف Audio، ماذا يحدث لـVideo؟

- **DB (حذف صلب):** `ON DELETE SET NULL` — يُصفَّر `videos.audio_id`، لا cascade ولا restrict (`create_videos_table.php:65`).
- **حذف Eloquent العادي (soft):** `Audio extends Entity` و`Entity` يستخدم `SoftDeletes` (`Entity.php:31`؛ `Audio.php:25`). لذلك `$audio->delete()` يضع `deleted_at` فقط، و**لا يمسّ `videos.audio_id`**؛ يبقى يشير إلى صف Audio محذوف ناعماً.
- **لا cascade تطبيقي:** حدث `deleting` في `Entity.php:60-68` يحذف `nodes()` فقط، لا `videos`.
- **الاختبارات:** لا يوجد اختبار واحد يفحص أثر حذف Audio على Video. الاختبارات القائمة تحذف Audio وتتحقق من `audios` فقط: `tests/Feature/Entities/Media/MediaControllersTest.php:64-71`، `tests/Feature/Entities/Common/CoreEntitiesCRUDTest.php:205-207`. ولا يوجد `forceDelete` لـAudio في الاختبارات.
- **النتيجة:** لا cascade، ولا restrict، ولا اختبار. السلوك الفعلي = «لا شيء» في الحذف الناعم، و`SET NULL` في الحذف الصلب.

### 5) `versions`: موروثة morphMany أم محلية hasMany؟

- **موروثة `morphMany`** من التريت: `HasPolymorphicRelations.php:27-30`.
- محلياً كانت `morphMany` أيضاً، لا `hasMany`: `blob c5f6cfc5:24-27`.
- الجدول: `versions(versionable_type, versionable_id)` (`create_versions_table.php:20-21`), و`Version::versionable()` هو `morphTo` (`Version.php:106-109`).
- الكتابة الفعلية: `MediaManagerService.php:130-131` تستخدم `versionable_type = $entity->getMorphClass()` أي `video`.

### 6) `authors`: morphToMany عبر `authorables`؟ متى؟

- **نعم، `morphToMany(Author::class, 'authorable')`** عبر جدول `authorables` (`authorable_type/authorable_id/author_id`).
- محلياً في Video: `blob c5f6cfc5:32-35` (2025-12-28 19:50:36).
- موروثة من التريت منذ `blob 604f067e:36-39` (2025-12-28 20:18:46).
- الجدول: `2026_01_01_000013_create_authorables_table.php:18-28`؛ الطرف المقابل `Author.php:119-121`.
- ليست `hasMany` ولا `belongsToMany` عادية؛ هي `morphToMany` بمفتاح morph `authorable`.

### 7) `series` / `collections`: مباشرة أم عبر Audio؟

- **كلتاهما مباشرة من Video، ولا شيء عبر Audio.**
- `series()`: `morphToMany(Series, 'entity', 'seriables')` موروثة (`HasPolymorphicRelations.php:100-104`) + جدول `seriables` (`000031:18-25`).
- `collections()`: `morphToMany(Collection, 'entity', 'collectables')` موروثة (`:94-98`) + `collectables` (`000030:18-28`).
- إضافة متأخرة: `videos.series_id` عمود `nullOnDelete` منذ 2026-11-29 (`blob 5dfa12c5:30`) **بلا `belongsTo`** — ازدواج مع `seriables`.
- لا يوجد `collection_id` في `videos`.
- أدلة استهلاك: `CompletePolymorphicSystemTest.php:127` (collections) و`:143` (series).

### 8) `segments` / `VideoSegment`: هل توجد علاقة في Video؟ كانت؟ ما علاقتها بالنموذج المنقرض؟

- **لا توجد `Video::segments()` في أي نسخة.** البحث في 10 نسخ = 0.
- التي وُجدت هي `Video::children()` `hasMany(VideoSegment, 'video_id', 'id')` من 2026-01-12 (`blob 3324a9d1:27-30`) إلى 2026-09-30 (`blob 18a964ad` بلا children).
- `VideoSegment` نفسه: أول ظهور 2026-01-07 (`blob 90b2b8b8`)، آخر ظهور 2026-10-04 (`blob f71a8efe`, `extends ContentNode`)، ثم حُذف في postgre `85f84fe` (2026-10-13).
- العلاقة الباقية هي عكسية فقط: `VideoSegment::video()` / `ContentNode::video()` `belongsTo(Video, 'entity_id')` (`f71a8efe:35-38`، `ContentNode.php:126-129`).
- **تراث خطر:** اختبار `StudioContentProcessTest.php:138` ما زال يستدعي الصنف المحذوف.

### 9) الاسم `video` في morphMap و`*_type`؛ CHECK constraints

- `morphMap`: `'video' => Video::class` في `app/Providers/AppServiceProvider.php:168`، ومنذ أول commit: `blob 4434edf (AppServiceProvider):62`.
- قيم `*_type` الفعلية: `versionable_type`, `authorable_type`, `bookable_type`, `entity_type` (في taggables/categorizables/collectables/seriables/content_nodes) — كلها تقبل السلسلة `'video'`.
- **CHECKs التي تذكر `video`:**
  - `versions`: `chk_versions_type CHECK (versionable_type IN ('book','manuscript','audio','video'))` — `create_versions_table.php:58`.
  - `content_nodes`: `chk_entity_type CHECK (entity_type IN ('book','manuscript','audio','video'))` — `create_content_nodes_table.php:89`.
  - `knowledge_links`: `source_type`/`target_type` تضم `'video'` — `create_knowledge_links_table.php:52-53`.
- **لا CHECK على:** `authorables.authorable_type`, `bookables.bookable_type`, `taggables.entity_type`, `categorizables.entity_type`, `collectables.entity_type`, `seriables.entity_type` (لا قيود في مايجريشناتها).
- تطبيع القيمة: `ContentNode::setEntityTypeAttribute()` يحوّل `Video::class` إلى alias `'video'` (`ContentNode.php:83-88`).

### 10) `nodes()` / `children()`: موروثة أم محلية؟

- **حالياً موروثتان** من `Entity`: `nodes()` = `morphMany(ContentNode, 'entity')->orderBy('order')` (`Entity.php:74-77`)، و`children()` = `return $this->nodes()` (`Entity.php:82-85`).
- **تاريخياً:** `Entity` لم يحصل على `nodes/children` إلا في 2026-09-30 (`blob 1f191704:61-72`). قبل ذلك كان `children()` في Video محلية `hasMany(VideoSegment)` (2026-01-12 → 2026-09-30).
- إذن: `nodes` **موروثة دائماً** (لم تُعلن في Video قط)، و`children` **محلية ثم موروثة**، ومعناها تغيّر من VideoSegment إلى ContentNode.
- أدلة: `Entity.php:74-85`؛ `blob 1f191704:61-72`؛ `blob 3324a9d1:27-30`؛ `blob d51763d8:40-43`؛ `app/Models/Video.php` (خالٍ منهما).

---

## 6. الخط الزمني المختصر

| التاريخ | الحدث | الدليل |
|---|---|---|
| 2025-12-26 18:01 | أول `Video extends Entity`، يرث التريت (tags/categories/collections/series/activities/comments/notes/deletions) | `blob fecf461e:5`، `blob b00ddf26:25-97` |
| 2025-12-28 19:50 | `versions()` و`authors()` محليتان في Video (وأيضاً Audio) | `blob c5f6cfc5:24-35`، `blob fef5df78:27-38` |
| 2025-12-28 20:18 | نقلهما إلى التريت + إضافة `bookers()` | `blob 604f067e:28-47` |
| 2026-01-12 01:13 | `Video::children()` = `hasMany(VideoSegment)` | `blob 3324a9d1:27-30` |
| 2026-02-07 | إضافة `contents()` للتريت | `blob 60b9e2e4:292-295` |
| 2026-09-30 01:33 | `Entity::nodes()/children()`، وحذف `children()` المحلية من Video | `blob 1f191704:61-72`، `blob 18a964ad` |
| 2026-10-13 22:11 | حذف `VideoSegment` نهائياً | postgre `85f84fe` |
| 2026-11-29 | إضافة `series_id/book_id/language_id/audio_id` إلى `videos` بلا علاقات | `blob 5dfa12c5:30,65-67` |
| 2026-11-30 | الحالة الحالية: `Video` بلا علاقات محلية | `app/Models/Video.php:18-51` |

---

## 7. الفجوات والتحذيرات

1. **`audio_id` عمود يتيم:** أُضيف 2026-11-29، nullable/nullOnDelete، لكنه ليس في `fillable` ولا في Factory/Controller/Request. لا يمكن الوصول إليه عبر علاقة.
2. **`series_id`/`language_id`/`book_id` أعمدة يتيمة كذلك:** أُضيفت في commit واحد مع `audio_id` وبلا `belongsTo`.
3. **`Audio::videos()` غائبة:** لا عكس للعلاقة، ولا حتى عكس `audio_id`.
4. **حذف Audio لا يمسّ Video في الحذف الناعم:** بسبب `SoftDeletes`؛ والـFK يعمل فقط في الحذف الصلب. لا اختبار يغطي ذلك.
5. **`children()` غيّرت معناها:** من `hasMany(VideoSegment)` إلى alias لـ`nodes()`؛ أي كود قديم يتوقع VideoSegment سيتعامل مع ContentNode.
6. **`VideoSegment` محذوف والاختبار ما زال يشير إليه:** `StudioContentProcessTest.php:138`؛ الـseeder انتقل إلى `nodes()`.
7. **`publisher`/`language` ليسا علاقتين على Video:** المسار الوحيد `versions.*`؛ لا يجوز إضافتهما إلى `Video` في النموذج المثالي بوصفهما علاقتين مباشرتين.
8. **ازدواج `series`:** `morphToMany` عبر `seriables` + `videos.series_id` بلا `belongsTo` — مصدرا حقيقة محتملان.

---

## 8. الملفات

- `docs/كشف-Video/relations.csv` — 18 صفاً، أعمدة: `relation, declared_in, counterpart, type, pivot_or_fk, morph_name, first_seen, current_status, inherited_from, evidence`.
- `docs/كشف-Video/agents/V4/report.md` — هذا التقرير.

**لم يُعدَّل أي ملف آخر، ولم يُكتب داخل أي مستودع مرجعي.**

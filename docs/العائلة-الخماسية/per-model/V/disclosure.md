# الكشف الشامل لنموذج `Video`

> **الموضوع:** `app/Models/Video.php` فقط، عبر المستودعات الثلاثة وكل مراجعها.
>
> **ملحق ارتباط فقط:** `Entity` وسماته، `Audio` من جهة `audio_id`/`videos()`، `VideoSegment` تاريخياً، المستهلكون، جدول `videos`، المصنع/الباذر، الاختبارات، الواجهة، و`ContentNode` بمقدار ملكية حقول المحتوى.
>
> **مستبعد:** تحليل `Book`/`Manuscript`/`Audio`/`ContentNode` ككشوف مستقلة.

---

## 1. الهوية التاريخية

| البند | القيمة | الدليل |
|---|---|---|
| المسار | `app/Models/Video.php` | ثابت في 34 مرجعاً |
| الصنف | `class Video extends Entity` | **10/10** نسخة |
| النطاق | `App\Models` | 10/10 |
| أول ظهور | **2025-12-26 18:01:47 +0300** | `4434edf` — «Initial commit» |
| آخر ظهور | **2026-11-30 00:28:39 +0300** | `651b24e` — «مواءمة المصانع والنماذج…» |
| مدى التاريخ | 339 يوماً | أول/آخر commit |
| النسخ الفريدة | **10 blob** | `rev-list --all --objects` + عزل blobs |
| المراجع | **34** | zaidd 13، hassan 14، postgre 7 |
| مراجع بلا الملف | **0** | `git cat-file -e <ref>:app/Models/Video.php` |
| إعادة تسمية/حذف | **لا يوجد** | `git log --all --follow --diff-filter=AR` |
| الجدول | **`videos`** في 10/10 | `$table = 'videos'` |
| `audio_id` في النموذج | **غير موجود 0/10** | العمود في المخطط فقط |
| `Video::audio()` | **غير موجودة 0/10** | `grep "function audio"` = 0 |
| `Audio::videos()` | **غير موجودة** | A4 |
| `VideoSegment` | ظهر 2026-01-07 واختفى 2026-10-13 | A6 |

### توزيع المراجع

| المستودع | الفروع | الوسوم | الإجمالي | بلا الملف |
|---|---|---|---|---|
| `ZaiddCloud/Entity` | 8 | 5 | 13 | 0 |
| `Hassan-Razhei/Entity` | 9 | 5 | 14 | 0 |
| `Hassan-Razhei/EntityPostgre` | 7 | 0 | 7 | 0 |
| **الإجمالي** | **24** | **10** | **34** | **0** |

### البُعدان الخاصان بـVideo

1. **التبعية على `Audio`:** `videos.audio_id` عمود `nullable` + `nullOnDelete` (سيُثبته V3)، لكن **`Video` لا يعلن `audio()`، و`Audio` لا يعلن `videos()`**. العلاقة غائبة في الاتجاهين.
2. **التراث `VideoSegment`:** وُجد 2026-01-07 → 2026-10-13، ثم حُذف واستُبدل بـ`ContentNode`. أي عضو منه **لا يُدمج** في `Video`.

---

## 2. جدول النسخ

| # | blob | التاريخ | LOC | bytes | fillable | traits | العلاقات | التغيير |
|---|---|---|---:|---:|---:|---|---|---|
| 1 | `fecf461e931f` | 2025-12-26 | 13 | 212 | 5 | — | — | إنشاء |
| 2 | `433a234e5c2d` | 2025-12-26 | 14 | 262 | 6 | — | — | +`file_path`/`cover_path` |
| 3 | `c5f6cfc5a26c` | 2025-12-28 | 36 | 688 | 6 | — | `versions`, `authors` | morph relations |
| 4 | `997815ada152` | 2025-12-28 | 22 | 312 | 6 | — | — | حذف العلاقات إلى التريت |
| 5 | `3324a9d1b0c0` | 2026-01-12 | 31 | 578 | 6 | `HybridRelations` | `children` | VideoSegment/MongoDB |
| 6 | `c6979e83b19c` | 2026-01-12 | 43 | 943 | 6 | `HybridRelations` | `children` | توسيع |
| 7 | `d51763d8792e` | 2026-01-13 | 44 | 959 | 7 | `HybridRelations` | `children` | +`code` |
| 8 | `18a964ad7585` | 2026-09-30 | 35 | 693 | 7 | — | — | حذف Hybrid/children |
| 9 | `2e96f0e27510` | 2026-10-13 | 36 | 711 | 8 | — | — | +`status` |
| 10 | `7061f47ca38c` | 2026-11-30 | 51 | 1187 | 14 | — | — | +`duration_ms`/accessors |

> 7 نسخ تملك رأس ref حالياً؛ 3 تاريخية. التفاصيل في `versions.json` و`evolution.csv`.

---

## 3. العقد الحالي (`7061f47`)

### الرأس والخصائص

| العضو | القيمة | مصدره |
|---|---|---|
| `class` | `Video extends Entity` | 10/10 |
| traits محلية | **لا يوجد** | 10/10 (HybridRelations حُذف في `18a964ad`) |
| `$table` | `'videos'` | 10/10 |
| `$fillable` | **14 مدخلاً / 13 مفتاحاً فريداً** | `7061f47:24-39` |
| `$casts`/`$hidden`/`$appends` | **غير موجودة** | 10/10 |
| docblock | 6 `@property` + 2 `@property-read` | `7061f47:7-18` |
| `audio_id` | **ليس في `$fillable`** | 10/10 |
| `audio()` | **غير موجودة** | 10/10 |
| `children()` | **غير موجودة** | 10/10 |

### `$fillable` الحالي

`title`, `code`, `slug`, `status`, `duration_ms`, `duration`, `format`, `video_codec`, `audio_codec`, `description`, `cover_path`, `file_path`, `created_at`, `updated_at`.

| المفتاح | عمود في `videos`؟ | ملاحظة |
|---|---|---|
| `duration` | **لا** | accessor/mutator إلى `duration_ms` |
| الباقي | نعم | `duration_ms`, `video_codec`, `audio_codec`… |
| `audio_id` | عمود موجود | **لكنه ليس في `$fillable` ولا له علاقة** |
| `thumbnail_path` | عمود موجود | **ليس في `$fillable`** |

### الأعضاء المعلنة

| العضو | النوع | السلوك | مصدره |
|---|---|---|---|
| `getDurationAttribute` / `setDurationAttribute` | accessor/mutator | `duration` (ثوان) ⇄ `duration_ms` | `7061f47:41-51` |

### الموروث من `Entity` (لا يُنسخ)

`HasFactory`, `SoftDeletes`, `HasUuids`, `HasCommonScopes`, `HasPolymorphicRelations`، `booted/saving/deleting`، `nodes()/children()`، `getRouteKeyName`، `$appends` والأكسسات، ودوال الكاش. التفصيل في `inherited.md`.

---

## 4. المخطط — `videos`

### الحجم والحالة

| البند | القيمة | الدليل |
|---|---|---|
| أعمدة `videos` النهائية | **57** (شاملاً `id`) | `schema.md §2` |
| `audio_id` | `uuid` **nullable**، FK → `audios(id)`، **`ON DELETE SET NULL`** | `000023:65` |
| أول ظهور `audio_id` | **`310b7de` — 2026-11-29** | `schema.md §4` |
| بيانات `audio_id` | **0/100** صف غير NULL | `schema.md §4` |
| حذف Audio صلب | يبقى Video ويُصفَّر `audio_id` | `SET NULL` |
| حذف Audio ناعم | لا يمس `audio_id` (SoftDeletes) | `schema.md §4` |
| `video_segments` | **MongoDB collection** لا جدول SQL | `schema.md §5` |
| `video_segments` أول/آخر | 2026-01-07 → 2026-10-13 (حذف الصنف) | `schema.md §5` |
| `duration` | **لا عمود**؛ `duration_ms` في `videos` | `schema.md §6` |
| `thumbnail_path` | في `videos` | `000023:56` |
| `segments_count`/`transcription_status` | في `videos` | `000023:59-60` |
| `start_seconds`/`end_seconds` | **غير موجودين**؛ `content_nodes.start_ms/end_ms` | `schema.md §6` |
| `canonical_urn` | في `videos` و`content_nodes` | `schema.md §7` |
| `path` | في `content_nodes` فقط | `schema.md §7` |
| أعمدة الوسائط | داخل `videos` (`file_path`, `cover_path`, `thumbnail_path`, `stream_url`, `file_size_bytes`) | `schema.md §8` |
| `disk`/`mime`/جدول media | **غير موجودة** | `schema.md §8` |
| مفاتيح fillable بلا عمود | **1**: `duration` | `data.md §3` |

### أثر حذف Audio على Video

| السيناريو | الأثر | الدليل |
|---|---|---|
| حذف ناعم | لا أثر؛ `audio_id` يبقى | SoftDeletes |
| حذف قسري | `SET NULL`، والفيديو يبقى | `nullOnDelete` |
| Cascade | غير موجود | — |
| Restrict | غير موجود | — |
| اختبار | **لا يوجد** | V6 |

### `VideoSegment`

- لم يكن جدول SQL قط؛ collection MongoDB `video_segments` (`3ccc288` 2026-01-07).
- ثم `VideoSegment extends ContentNode` (adapter) في `f495c3f` 2026-09-30.
- ثم حُذف الصنف في `85f84fe` 2026-10-13.
- البديل الفعلي `ContentNode` (`entity_type='video'`), وليس `content_chunks`.
- أثر باقٍ: `MongoIndexSeeder` + Dusk test.

### أعمدة مهمة خارج `$fillable`

`thumbnail_path`, `audio_id`, `book_id`, `series_id`, `language_id`, `stream_url`, `file_size_bytes`, `segments_count`, `transcription_status`, `subtitle`, `season_number`, `episode_number`, `resolution`, `bitrate`, `file_checksum`, `metadata`, `views_count`, `plays_count`, `downloads_count`, `created_by`, `is_featured`… (16 حقل مصنع + غيره).

---

## 5. العلاقات + الأب `Audio`

**18 صفاً** في `relations.csv`:

| العلاقة | النوع | الحالة | الدليل |
|---|---|---|---|
| `audio` | FK عمود فقط | `videos.audio_id` nullable `nullOnDelete`؛ **لا `Video::audio()`** | `relations.csv:2` |
| `videos` (في Audio) | **غائبة** | `Audio` لا يعلنها | V4 |
| `nodes` | `morphMany` | موروثة من `Entity` | `Entity.php:74-77` |
| `children` | `hasMany` تاريخي ثم alias | كانت `VideoSegment`، ثم `Entity::children()` | `relations.csv:4` |
| `versions` | `morphMany` | موروثة من التريت | `relations.csv:5` |
| `authors` | `morphToMany` عبر `authorables` | موروثة | `relations.csv:6` |
| `bookers` | `morphToMany` | موروثة | `relations.csv:7` |
| `categories`/`tags` | `morphToMany` | موروثة | `relations.csv:8-9` |
| `series` | `morphToMany` + عمود `videos.series_id` | موروثة؛ العمود يتيم | `relations.csv:10` |
| `collections` | `morphToMany` | موروثة | `relations.csv:11` |
| `language` | عمود FK فقط | `videos.language_id`؛ لا `language()` | `relations.csv:12` |
| `publisher` | غير مباشرة | عبر `versions.publisher_id` | `relations.csv:13` |
| `segments` | **غير معلنة** | `VideoSegment` حُذف | `relations.csv:14` |
| `activities`/`comments`/`notes`/`deletions` | `morphMany` | موروثة | `relations.csv:15-18` |
| `contents` | alias لـ`nodes()` | موروثة | `relations.csv:19` |

### الخلاصة

- **`Video::audio()` غير موجودة 0/10**، و**`Audio::videos()` غير موجودة**.
- `videos.audio_id` عمود `nullable` + `nullOnDelete`، غير موجود في `Video::$fillable` ولا يكتبه factory/controller.
- `Video → Audio` و`Audio → Video` كلاهما غير قابل للتنقل عبر Eloquent؛ التبعية على مستوى المخطط فقط.
- `series` الموروثة عبر pivot لا تستخدم `videos.series_id`؛ `language_id` بلا `language()`؛ `book_id` بلا `book()`.
- `children()` التاريخية كانت إلى `VideoSegment`؛ لا تُعاد.

---

## 6. المستهلكون

**90 صفاً** في `consumers.csv` عبر **46 ملفاً**:

| النوع | العدد |
|---|---:|
| controller | 46 |
| command | 14 |
| service | 13 |
| ai-tool | 5 |
| route | 5 |
| provider | 4 |
| observer | 2 |
| ai-adapter | 1 |

### أبرز المستهلكين

| المستهلك | الاستهلاك | العملية | الدليل |
|---|---|---|---|
| `VideoController` (web) | قراءة/كتابة/تفويض | CRUD عبر `MediaManagerService` | V5 |
| `Api\VideoController` | قراءة/كتابة | CRUD API | V5 |
| `MediaManagerService` | كتابة/تخزين | إنشاء/تحديث + نسخة + ملفات | V5 |
| `EntityManagerService` | كتابة | CRUD API + morph | `EntityManagerService` |
| `MediaStreamController@streamVideo` | بث | `stream.video` | V5 |
| `AiAccessService` | تفويض/قراءة | `whereHasMorph(Video)` | V5 |
| `DashboardStatsService` | إحصاء | عدّ/حالات | V5 |
| 4 مراقبون عامون | تفويض | Lifecycle/Audit/Cache/Content | V5 |

### المسارات

- **14 مساراً صريحاً**: 8 `videos.*` + 5 `api.videos.*` + `stream.video`.
- **7 مسارات ديناميكية** تقبل `{type}=video` (studio/reader/dev.player/nodes).
- **لا مسار لـ`audio_id`/`videos()`** ولا ربط/فك ربط بصوت.

### morphMap

`'video' => Video::class` في `AppServiceProvider.php:168`، ومقيّد في `versionable_type`/`entity_type`/`knowledge_links`.

### ما لم يوجد

- **0 مستهلك لـ`audio_id`/`Video::audio()`/`Audio::videos()`**.
- **0 مستهلك لـ`book_id`/`series_id`/`language_id`** في Video.
- `thumbnail_path` و`stream_url` بلا كود.
- **روابط إدارية مكسورة**: `/videos/{slug}/player` و`/videos/{id}/restore` و`/videos/{id}/edit` (المفتاح slug لا id).
- `VideoSegment`: كود ميت في Dusk/Seeder فقط (V6).

---

## 7. الاختبارات

**39 صفاً** في `tests.csv`:

| النوع | العدد |
|---|---:|
| Feature | 24 |
| Unit | 11 |
| Browser/Dusk | 3 |
| Unit (PHPUnit #[Test]) | 1 |

### التغطية

- CRUD: `VideoControllerTest`/`VideoTest`.
- الوسائط/البث: اختبارات المشغل/الـstudio.
- العلاقات العامة: مؤلفون/تصنيفات/وسوم/نسخ.
- AI: وصول/فهرسة.

### الفجوات

1. **0 اختبار لـ`videos.audio_id`/`Video::audio()`/`Audio::videos()`/حذف Audio→Video.**
2. **اختبار Dusk واحد يستدعي `VideoSegment`** المحذوف.
3. **لا اختبار لـ`duration`** بعد استبعاده من fillable ولا لـ`thumbnail_path`.
4. **لا اختبار لتقاطع `transcription_status`** بين `videos` و`content_nodes`.
5. **لا اختبار للبث** من حيث صلاحية `stream_url`/`file_path`.

---

## 8. الواجهة

**4 صفحات Inertia** تحت `resources/js/Pages/Videos/**`:

| الصفحة | route | الحقول/الوظيفة | ملاحظة |
|---|---|---|---|
| `Index.vue` | `videos.index` | جدول: title/code/duration/format/status/cover | فلترة category/tag |
| `Create.vue` | `videos.create/store` | title/code/duration/description/cover/file + مؤلفون/ناشر | duration حقل افتراضي |
| `Edit.vue` | `videos.edit/update` | نفس Create + قيم من `versions[0]` | — |
| `Show.vue` | `videos.show` | بيانات/مؤلفون/نسخ/مشغل/روابط reader/dev.player/studio | — |

### الفجوات

1. **لا `audio_id` ولا ربط بصوت** في أي صفحة.
2. **`duration` يُرسل كمفتاح افتراضي**؛ بعد استبعاده من `$fillable` في المثالي، التعبئة الجماعية تفقده.
3. **لا صفحة لإدارة `VideoSegment`** أو مقاطع الفيديو.
4. **`thumbnail_path`/`stream_url`** غير مستخدمين في الواجهة.
5. **فلترة category/tag** تعتمد على علاقات عامة؛ لا عمود `series_id`.

---

## 9. تراث `VideoSegment`

| البند | القيمة | الدليل |
|---|---|---|
| وُجد صنف؟ | **نعم** `app/Models/VideoSegment.php` | `3ccc288` — 2026-01-07 |
| أول ظهور | MongoDB Model، collection `video_segments` | blob `7331f0c8` |
| تحوّل | `VideoSegment extends ContentNode` (adapter) | `f495c3f` — 2026-09-30 |
| آخر ظهور/حذف | **حُذف** | `85f84fe` — 2026-10-13 22:11 |
| جدول SQL `video_segments` | **لم يوجد قط**؛ collection MongoDB فقط | V3/V6 |
| البديل | **`ContentNode`** (`entity_type='video'`, `type='segment'`) | V6 |
| `content_chunks` | **ليس بديلاً**؛ فهرس RAG | V6 |
| كود ميت | `MongoIndexSeeder` + `StudioContentProcessTest` | V6 |

**القاعدة:** أي عضو من `VideoSegment` (`video_id`, `start_time`, `end_time`, `content_blocks`, `segments`) **لا يُدمج** في `Video`.

---

## 10. النسخة المثالية

### الأساس والاكتمال

| البند | القيمة |
|---|---|
| الأساس | `7061f47ca38c5a3a5a3cc05dbbcd3003c3baf312` (`V10`، postgre، 2026-11-30) |
| `completeness_raw` | **16** (13 مفتاح مخطط + 2 دالة + 1 docblock) |
| `completeness_weighted` | **31** (13×2 + 2×2 + 1) |
| التالي | V09 = 21؛ لا تعادل |
| المضاف | **0** |

### المكوّنات

| المكوّن | العدد |
|---|---:|
| مفاتيح `$fillable` الصالحة (كلها أعمدة) | **13** |
| الدوال (accessor/mutator) | **2** |
| docblock | 1 |
| علاقات محلية | **0** |

### المستبعدات (6)

| العضو | السبب |
|---|---|
| `duration` | لا عمود؛ المكافئ `duration_ms` (mutator فقط) |
| `versions()` | انتقلت إلى `HasPolymorphicRelations` |
| `authors()` | انتقلت إلى `HasPolymorphicRelations` |
| `children()` | كانت إلى `VideoSegment` المنقرض |
| `HybridRelations` | سمة MongoDB مرتبطة بـVideoSegment |
| `@property int $duration` | توثيق خاصية وهمية |

### قرارات التركيب

| القرار | الحكم | السبب |
|---|---|---|
| `duration` | **مستبعد** | قاعدة 3: لا عمود. يبقى get/setDurationAttribute؛ أثر فقدان التعبئة الجماعية موثّق. |
| `audio_id`/`audio()` | **لم يُضفا** | `audio_id` ليس في `$fillable` في أي نسخة، و`audio()` غير موجودة 0/10. |
| `Audio::videos()` | **لم تُضف** | غير موجودة؛ العلاقة العكسية تُوثَّق ولا تُنسخ. |
| `children`/`segments` | **لم تُضفا** | `VideoSegment` منقرض؛ قاعدة 6. |
| `versions`/`authors` | **لم تُضفا** | موروثة من التريت. |
| `HybridRelations` | **مستبعدة** | MongoDB/VideoSegment. |

### الملف والتحقق

- `Video-المثالي.php`: **46 سطراً**، sha256 `22db11be961030f7a518de1a79219ff05e00396c6780c82d5e0cee3331c3b8af`.
- `php -l`: ناجح.
- الفحوص الأحد عشر: 10 ناجحة، وفحص «المرساة» (`audio()`/`audio_id`) **غير قابل للتحقق كعلاقة عاملة**؛ لأن `audio()` غير موجودة و`audio_id` عمود فقط. لم يُخترع.
- كل عضو في الملف له صف مصدر في `تركيب-مثالي.md`؛ الاستبعادات في `استبعادات.md` (6 صفوف).

### الموروث — لا يُنسخ

`HasFactory`, `SoftDeletes`, `HasUuids`, `HasCommonScopes`, `HasPolymorphicRelations`، `booted/saving/deleting`، `nodes()/children()`، `getRouteKeyName`، `$appends` والأكسسات، ودوال الكاش.

---

## 11. الفجوات والأدلة

### الفجوات

1. **`audio_id` عمود يتيم:** لا `Video::audio()` (0/10) ولا `Audio::videos()`؛ 0/100 صف غير NULL؛ لا يكتبه factory/controller/request.
2. **الحذف:** حذف Audio الناعم لا يمس `audio_id`؛ `forceDelete` يجعله `NULL` ويبقي الفيديو. لا cascade/restrict، ولا اختبار.
3. **`VideoSegment` منقرض:** 2026-01-07 → 2026-10-13؛ لا جدول SQL؛ collection MongoDB ثم ContentNode. بقي كود ميت: `MongoIndexSeeder` + Dusk test.
4. **`duration` بلا عمود:** استُبعد من المثالي؛ يبقى mutator، لكن `MediaManagerService` يمرّره فيُفقد جماعياً وتبقى `duration_ms=0`.
5. **`audio_id`/`thumbnail_path`** عمودان حقيقيان لكنهما ليسا في `$fillable`؛ 16 حقل مصنع خارج fillable.
6. **`book_id`/`series_id`/`language_id`** أعمدة بلا علاقات/مستهلكين؛ `series` الموروثة عبر pivot لا تستخدم `series_id`.
7. **`transcription_status` مزدوج** بين `videos` و`content_nodes` بقيم مختلفة.
8. **البث:** `stream_url` بلا مستهلك؛ `MediaStreamController@streamVideo` يقرأ من `storage/app/public` بينما الرفع إلى قرص `media` → 404 محتمل.
9. **روابط إدارية مكسورة:** `/videos/{slug}/player`، `/videos/{id}/restore`، `/videos/{id}/edit` (المفتاح slug).
10. **الواجهة:** 4 صفحات، لا `audio_id`/ربط صوت، و`duration` يُرسل لكنه يُفقد بعد استبعاده.
11. **الاختبارات:** 0 لـ`audio_id`/حذف Audio→Video/`video()`؛ 1 Dusk يستدعي `VideoSegment` المحذوف.
12. **morph مزدوج:** `EntityManagerService` يكتب FQCN `App\Models\Video`، والمراقبون/MediaManager يكتبون alias `video`.
13. **`@property int $duration`** وهمي في 4 نسخ؛ أُزيل من docblock في المثالي.
14. **`audio_id` أُضيف 2026-11-29 فقط** على `EntityAdapter`، وليس في `main`/الجيل القديم.
15. **`video_segments` collection** بلا نموذج/هجرة؛ `MongoIndexSeeder` ما زال ينشئ فهرسه.

### الأدلة

- **G1:** `refs.md` — 34 مرجعاً، كلها `نعم`.
- **G2:** `versions.json` — 10 blobs، sha256/bytes/LOC/first_seen.
- **G3:** `relations.csv` — 18 صفاً، مع `audio_id` وغياب `audio()`/`videos()`.
- **G4:** `consumers.csv` — 90 صفاً بنوع استهلاك.
- **G5:** لم يُنتج كشف مستقل لـ`Book`/`Manuscript`/`Audio`/`ContentNode`/`VideoSegment`.
- **G6:** `legacy-VideoSegment.md` — أول/آخر ظهور، لا SQL، البديل ContentNode، الكود الميت.
- **G7:** `members-matrix.csv` — 22 صفاً، كلها بحالة.
- **G8:** `Video-المثالي.php` + `php -l` + 10/11 فحصاً + 16 عضواً مسنداً؛ فحص المرساة موثّق كغير قابل للتحقق.
- **G9:** لا تعديل على أي مستودع مصدر.

### ما لم يُفهم

- هل `audio_id` بداية علاقة لم تكتمل، أم عمود لحفظ مرجع بلا استخدام.
- هل استبعاد `duration` من `$fillable` مقبول مع بقاء `MediaManagerService` على `duration`.
- هل `video_segments` collection تحتوي بيانات فعلية في بيئات قديمة.
- هل `segments_count` يُحدَّث فعلاً أم بقي صفراً.
- هل `transcription_status` مرجعها `videos` أم `content_nodes`.
- هل `VideoSegment` في `postgre/main` القديم ما زال مستخدماً في بيئة ما.

# تقرير V5 — مستهلكو `Video` (المتحكمات/الخدمات/البوابات/المراقبون/الأوامر/AI/المسارات/الوسائط)

**النطاق:** `app/Http/Controllers/**`, `app/Services/**`, `app/Policies/**`, `app/Providers/**`, `app/Observers/**`, `app/Console/**`, `app/Ai/**`, `routes/**` عند HEAD `1d8e483c772abe9762e934b19bcba6f491ce1625` (2026-11-30).
**المخرجات:** `docs/كشف-Video/consumers.csv` (90 صفاً) + هذا التقرير. لم يُعدَّل أي ملف آخر.
**القاعدة:** كل ادعاء حالـي بـ`path:line`. «غير موجود» = نتيجة بحث مُثبتة أدناه.

---

## 0. النتيجة السريعة

| السؤال | النتيجة |
|---|---|
| عدد ملفات المستهلكين | **46** (90 صفاً في CSV) |
| مسارات صريحة لـ`video` | **14** = 8 `videos.*` + 5 `api.videos.*` + 1 `stream.video` |
| `Video::audio()` / `Audio::videos()` / `videos.audio_id` | **0 مستهلك** في النطاق (3 عمليات بحث منفصلة = 0) |
| `book_id` / `series_id` / `language_id` على Video | **0 مستهلك** في النطاق |
| `stream_url` / `thumbnail_path` | **0 مستهلك** في النطاق (عمودان في المخطط فقط) |
| morphMap `video` | مُسجَّل عالمياً `AppServiceProvider.php:168`، وDB يقيّده في `versionable_type`/`entity_type`/`knowledge_links.*_type` |
| `VideoSegment` | **0 إشارة** في النطاق؛ الصنف غير موجود في `app/Models` أصلاً |

---

## 1. المنهج والأدلة

1. `grep -rnE "Video|videos|'video'"` على الأقسام الثمانية أنتج **140 سطراً** في **46 ملفاً** (لقطة: `/tmp/opencode/video-scope/v5_grep.txt`).
2. بحث تكميلي عن `EntityType::VIDEO` (لأن `VIDEO` بحروف كبيرة لا يطابق `Video`) أضاف 3 مواضع: `UnifiedEditorController.php:84,238`، `ContentNodeController.php:44`.
3. `php artisan route:list` استُخدم لتصحيح عدد/أسماء المسارات وربطها بالـactions (وليس الاعتماد على قراءة `routes/*` فقط).
4. «أول ظهور» حُسِب بـ`git log --reverse -S<symbol> -- <file>`؛ الأساس `5563536@2026-10-04` (الاستيراد الأول `entity-postgres`)، والاستثناءات مؤرخة في CSV.
5. كل الاستشهادات الحالية أدناه من HEAD نفسه؛ لا اعتماد على `refs.json` التاريخي في هذا التقرير.

---

## 2. `audio_id` / `Video::audio()` / `Audio::videos()` — إلزامي

**النتيجة: لا يوجد أي مستهلك.**

| الفحص | الأمر | الناتج |
|---|---|---|
| `audio_id` داخل الأقسام الثمانية | `grep -rn "audio_id" app/Http app/Services app/Policies app/Providers app/Observers app/Console app/Ai routes` | **0** |
| `Video::audio` أو `->audio()` أو `Audio::videos` أو `->videos()` | `grep -rnE "Video::audio\|->audio\(\)\|Audio::videos\|->videos\(\)" <same>` | **0** |
| `videos.audio_id` في الكود | `grep -rn "videos.audio_id" app routes` | **0** |

**الأدلة الداعمة (لأن الأصل في المخطط لا في المستهلك):**
- العمود موجود: `database/migrations/2026_01_01_000023_create_videos_table.php:65` (`foreignUuid('audio_id')->nullable()->constrained('audios')->nullOnDelete()`)، وفهرس `:87`.
- `Video::$fillable` لا يضمه: `app/Models/Video.php:22-37`.
- `Video` لا يعلن `audio()` (كل الملف 51 سطراً: `app/Models/Video.php:1-51`)، و`Audio` لا يعلن `videos()` (`app/Models/Audio.php:1-...`؛ البحث أعلاه = 0).
- الاستخدام الوحيد لاسم `audio_id` في `app/` هو `ContentNode` كـaccessor وهمي: `app/Models/ContentNode.php:66,147-156` — وليس على جدول `videos`.

**الحكم:** `audio_id` **عمود يتيم** من منظور الكود التشغيلي: لا يكتبه Request ولا Controller ولا Service، ولا يُقرأ عبر علاقة. (التفصيل المخططي عند V3/V4.)

---

## 3. `book_id` / `series_id` / `language_id` على Video — إلزامي

**النتيجة: 0 مستهلك في النطاق.**

- بحث `grep -rnE "book_id|series_id|language_id" app/Http app/Services app/Policies app/Providers app/Observers app/Console app/Ai routes` أعاد **سطراً واحداً فقط**، وهو ليس عن Video: `app/Http/Controllers/SeriesController.php:49` (`'series_id' => $series->id` في رد attachEntity).
- الأعمدة الثلاثة موجودة في المخطط فقط: `create_videos_table.php:30` (`series_id`)، `:66` (`book_id`)، `:67` (`language_id`).
- لا واحدة منها في `Video::$fillable` (`app/Models/Video.php:22-37`).
- لا `belongsTo` لها في `Video`؛ `series()` الموروثة من `HasPolymorphicRelations` هي `morphToMany` عبر `seriables` وليست `videos.series_id` (`app/Traits/HasPolymorphicRelations.php:100-104`).

**ملاحظة تعارض:** `Video` يحصل على `series` بوليمورفياً (pivot `seriables`) بينما يوجد عمود `videos.series_id` غير مستخدم؛ مساران للفكرة نفسها، النشط هو الـpivot فقط (يُستهلك في `SeriesController.php:22` و`Api/SeriesController.php:18,47`). التفصيل العلائقي عند V4.

---

## 4. منطق الوسائط/البث/الصورة المصغرة/الطوابع الزمنية

### 4.1 البث (Streaming)
- `routes/web.php:61-69` يعرّف `stream.video` → `MediaStreamController@streamVideo`، **بلا أي middleware** (route:list يؤكد `['web']` فقط) → بث عام.
- `app/Http/Controllers/MediaStreamController.php:13-16` يبث من `storage_path('app/public/'.$path)` مع fallback بادئة `videos/` ونوع `video/mp4`، ويكتشف MIME فعلياً (`:46-50`).
- `:56-91` يطبّق `Range` (RFC 7233) ويرد `206` + `Content-Range` + `Accept-Ranges` + `Cache-Control` سنة كاملة.
- **فجوة مؤكدة:** الرفع يتم إلى قرص `media` بجذر `storage/app/public/media` (`EntityController.php:634-637` + `config/filesystems.php:50-57`)، بينما البث يقرأ من `storage/app/public/` مباشرة → ملف مرفوع كـ`videos/x.mp4` يوجد فعلياً في `storage/app/public/media/videos/x.mp4` ولن يجده البث. مساران مختلفان لنفس الملف.
- `stream_url` (عمود مخطط `:52`) لا يقرأه أي كود في النطاق (بحث = 0).
- البوابة `stream_media` معرّفة في `AppServiceProvider.php:97` لكن **لا تُستخدم** في أي `Gate::authorize`/middleware (بحث `stream_media` = تعريف واحد فقط).

### 4.2 الوسائط (رفع/مدد/إصدارات)
- `VideoController.php:29` يرفع `file` إلى `videos` و`cover` إلى `covers` على قرص `media`.
- `MediaManagerService.php:120-122` يحوّل `duration` (ثوانٍ) إلى `duration_ms` لأن `EntityType::VIDEO` يدعم المدة (`app/Enums/EntityType.php:40-43`)، ويُنفَّذ التحويل عبر mutator `Video.php:47-50`.
- `MediaManagerService.php:127-140` ينشئ/يحدّث `Version` بـ`versionable_type = $entity->getMorphClass()` أي `'video'`، و`format` افتراضي `mp4`.
- `EntityContentService.php:221-243` يضيف `duration` و`versions` إلى `resource_data` لأي `Audio|Video` (للأستوديو/القارئ).

### 4.3 الصورة المصغرة
- العمود موجود: `create_videos_table.php:56` (`thumbnail_path`).
- **لا مستهلك:** `grep -rnE "stream_url|thumbnail" app/Http app/Services app/Policies app/Providers app/Observers app/Console app/Ai routes` = **0**. كذلك `thumbnail_path` ليس في `$fillable` (`Video.php:22-37`). الصورة المصغرة غير مدعومة تشغيلياً؛ المعروض هو `cover_path` فقط (`Entity.php:105-119`).

### 4.4 الطوابع الزمنية
- تُخزَّن في `content_nodes.metadata` (`start_time`/`end_time`) لا في `videos`: `EntityContentService.php:84-90`.
- الترتيب الزمني للمرئي: `EntityContentService.php:157-161,269-273` و`UnifiedEditorController.php:84,238-240` عبر `(metadata->>'start_time')::float NULLS LAST`.
- إدارة المقاطع: `Api/SegmentController.php:46-75` (إدراج + إزاحة `order`)، `:118-149` (إعادة ترتيب عند تغيير البدء).
- تحقق المدة: `ContentNodeController.php:44-53` يرفض `time > duration` للفيديو/الصوت.
- استيراد التفريغ: `ImportTranscripts.php:308-334` (فحص تكرار على `start_time` + `end_time` من المقطع التالي)، ونوع العقدة `SCENE` للفيديو (`:286` + `ContentNodeType.php:109`).

---

## 5. `VideoSegment` — إشارة فقط (التفصيل V6)

- الصنف **غير موجود** في `app/Models` (قائمة النماذج لا تضم `VideoSegment`؛ `app/Models/` = 32 ملفاً).
- `grep -rn "VideoSegment" app/Http app/Services app/Policies app/Providers app/Observers app/Console app/Ai routes` = **0**.
- الاستخدام الوحيد في المستودع: `database/seeders/SeedRealisticData.php:64,138` (`createVideoSegments`) وهو **Seeder لا Command**، ويُنشئ `ContentNode` نوع `scene` لا `VideoSegment` (`:138-149`).
- إذن لا كود ميت اسمه `VideoSegment` داخل نطاق V5؛ «التراث» انتقل إلى `ContentNode` عبر `nodes()`/`children()`.

---

## 6. المسارات `videos.*` وربطها بالمتحكمات

| # | Method | URI | Name | Action | Middleware |
|---|---|---|---|---|---|
|1|GET\|HEAD|`videos`|`videos.index`|`VideoController@index`|web, auth, active|
|2|POST|`videos`|`videos.store`|`VideoController@store`|web, auth, active|
|3|GET\|HEAD|`videos/create`|`videos.create`|`VideoController@create`|web, auth, active|
|4|GET\|HEAD|`videos/{video}`|`videos.show`|`VideoController@show`|web, auth, active|
|5|PUT\|PATCH|`videos/{video}`|`videos.update`|`VideoController@update`|web, auth, active|
|6|DELETE|`videos/{video}`|`videos.destroy`|`VideoController@destroy`|web, auth, active|
|7|GET\|HEAD|`videos/{video}/edit`|`videos.edit`|`VideoController@edit`|web, auth, active|
|8|GET\|HEAD|`videos/{video}/editor/{child}`|`videos.editor`|`VideoController@editor` (من `HasEditor`)|web, auth, active|
|9|GET\|HEAD|`api/videos`|`api.videos.index`|`Api\VideoController@index`|api, auth:sanctum|
|10|POST|`api/videos`|`api.videos.store`|`Api\VideoController@store`|api, auth:sanctum|
|11|GET\|HEAD|`api/videos/{video}`|`api.videos.show`|`Api\VideoController@show`|api, auth:sanctum|
|12|PUT\|PATCH|`api/videos/{video}`|`api.videos.update`|`Api\VideoController@update`|api, auth:sanctum|
|13|DELETE|`api/videos/{video}`|`api.videos.destroy`|`Api\VideoController@destroy`|api, auth:sanctum|
|14|GET\|HEAD|`stream/videos/{path}`|`stream.video`|`MediaStreamController@streamVideo`|**web فقط**|

**الأدلة:** `routes/web.php:158-159` (1-8)، `routes/api.php:26` (9-13)، `routes/web.php:61-69` (14)، ومخرجات `php artisan route:list`.

**مسارات ديناميكية تقبل `video` كقيمة `{type}` (ليست `videos.*`):**
`studio.show`/`studio.save`/`studio.restore` (`routes/web.php:89-92`)، `reader.show`/`reader.search` (`:214-215,225`)، `dev.player` (`:232-245`)، `studio.nodes.store` (`:93`). كلها تحل الصنف عبر `EntityType::modelClass()` (`ReaderController.php:222-228`).

**روابط مكسورة (مهم):**
- `AdminDashboardController.php:269` يبني `/videos/{slug}/player` — لا يوجد مسار بهذا الـURI (route:list)؛ أقرب بديل هو `dev.player` العام.
- `AdminDashboardController.php:271` يبني `/videos/{id}/edit` بينما `getRouteKeyName()='slug'` (`Entity.php:88-91`) و`EntityController::resolveModel` يبحث بالـslug (`:310-323`) → UUID لن يُحل، والرابط الصحيح بالـslug.
- `DashboardStatsService.php:167` يبني `/videos/{id}/restore` — **لا مسار restore للفيديو** أصلاً (route:list: لا `videos.restore`)؛ و`VideoController` لا يعرّف `restore` (يرثه من `EntityController:530` لكنه غير مربوط بمسار).

---

## 7. morphMap والاسم `video` في `*_type`

- **التسجيل:** `AppServiceProvider.php:164-191`، السطر `168`: `'video' => Video::class` داخل `Relation::morphMap([...])` — عالمي لكل العلاقات.
- **الكتابة الصحيحة بالـalias:**
  - `MediaManagerService.php:131` (`versionable_type => $entity->getMorphClass()` = `video`).
  - `EntityAuditObserver.php:74` (`entity_type => $entity->getMorphClass()`) مع تعليق صريح «يستعمل الـ morph map alias».
  - `SeedRealisticData.php:662` (`versionable_type => $type` حيث `$type='video'`).
- **قيود DB:** `versions.chk_versions_type` يشمل `'video'` (`create_versions_table.php:58`)، `content_nodes.chk_entity_type` (`create_content_nodes_table.php:89`)، و`knowledge_links` source/target (`create_knowledge_links_table.php:52-53`).
- **تناقض مؤكد:** `EntityManagerService.php:64,93` يكتب `entity_type => get_class($entity)` أي `App\Models\Video` (FQCN) في `activities`/`deletions`، بينما المراقب يكتب `video`. فتظهر قيمتان لنفس النوع في `*_type` حسب المسار (Web delete عبر `EntityManagerService` مقابل أي حدث Eloquent يمر بالمراقب).
- **الاسم البوليمورفي في الواجهات/الطلبات:** `'video'` يُستخدم كقيمة `in:` صريحة في `Api/AiChatController.php:39,97,148`، وكرقم في `EditorTestController.php:50`، وكـ`data` في `Api/SegmentController.php:29,90,168`، وكـkey في `SeriesController.php:39`/`CollectionController.php:39`.

---

## 8. أهم 5 اكتشافات (مع أدلة)

1. **`audio_id` عمود يتيم بلا أي مستهلك** — 0 في 8 أقسام، ليس في `fillable`، ولا علاقة `Video::audio()`/`Audio::videos()`. المخطط: `create_videos_table.php:65,87`؛ النموذج: `Video.php:22-37`.
2. **البث لا يجد الملفات المرفوعة** — الرفع على `media` (`EntityController.php:634-648` + `filesystems.php:52`) والبث من `storage/app/public` (`MediaStreamController.php:35-40`)؛ وبوابة `stream_media` غير مستخدمة (`AppServiceProvider.php:97` وحده).
3. **ثلاثة روابط إدارية مكسورة للفيديو** — `/videos/{slug}/player` و`/videos/{id}/edit` (binding بالslug) و`/videos/{id}/restore` (مسار غير موجود): `AdminDashboardController.php:269-271`، `DashboardStatsService.php:167`.
4. **`thumbnail_path` و`stream_url` عمودان بلا كود** — 0 مستهلك، وليسا في `fillable`؛ المخطط `create_videos_table.php:52,56`.
5. **تناقض `*_type` (alias مقابل FQCN)** — `EntityManagerService.php:64,93` يكتب `App\Models\Video`، بينما `EntityAuditObserver.php:74` و`MediaManagerService.php:131` يكتبان `video`.
6. **API الفيديو يتجاوز السياسة** — `Api/VideoController.php:27-29` يقرأ كل الصفوف بلا `Gate::authorize`/scope، بينما Web يمرّ على `EntityPolicy` عبر `AppServiceProvider.php:59` و`EntityController.php:214,256,269`.
7. **`AdminDashboardController.php:271` + `Entity.php:88-91`** — ربط `videos.{video}` بالـslug يجعل تمرير UUID (id) في `edit_url` و`restore_url` ينتج 404.
8. **`MediaManagerService` يفرض `title` في التحديث** — `:145-147` (`required`) بينما `UpdateVideoRequest` يجعله `sometimes` (`:16`)، فأي تحديث جزئي عبر `persistModel` يفشل بـ422.
9. **مدّة الفيديو لا تتحدث في مسار update** — `updateMedia` يمرر `$entity->type` = `'Video'` (class_basename) إلى `EntityType::tryFrom` فيفشل المطابقة، فلا يُضاف `duration` (`MediaManagerService.php:58,106,120`؛ `Entity.php:95-98`).
10. **`SyncStorage` يكتب حقولاً غير قابلة للتعبئة** — `bitrate`/`author_id`/`type` ليست في `Video::$fillable`، فتُهمَل بصمت ويبقى شرط `!$media->bitrate` صحيحاً دائماً (`SyncStorage.php:132-142,210-222`؛ `Video.php:22-37`).

---

## 9. كود ميت/غير موصول (إشارة)

- `app/Http/Controllers/Api/AiChatController.php` كامل: لا مسار يشير إليه؛ `routes/web.php:111-116` يستخدم `EntityAi\Http\Controllers\AiChatController`. فكل معالجة `'video'` فيه (`:39,97,148,215,236`) غير قابلة للتنفيذ.
- `use App\Models\Video` بلا استخدام في: `UnifiedEditorController.php:9`، `ReaderController.php:8`، `EntityAuditObserver.php:7`.
- `EntityController.php:187` (`['books','videos']`) تعليق توثيقي فقط.
- `EditorTestController.php:50` بيانات وهمية فقط (مقارنة نصية، لا يلمس الصنف).

---

## 10. الفجوات

1. لا اختبار يغطي `videos.*` أو `stream.video` (اختبارات الواجهة عند V6؛ لم يُفحص `tests/` هنا).
2. لا مستهلك لـ`audio_id`/`book_id`/`series_id`/`language_id`/`thumbnail_path`/`stream_url` → 6 أعمدة/علاقات معلنة في المخطط بلا كود.
3. مساران لوسائط الفيديو (`media` disk مقابل `storage/app/public` في البث) يحتاجان حسم موحّد.
4. سياسة واحدة `EntityPolicy` للجميع؛ لا منطق خاص بالفيديو (لا `transcription_status`، لا `is_featured`، لا حالة نشر خاصة). التفاصيل في `app/Policies/EntityPolicy.php:16-60` (لا ذكر لـVideo).

# V6 — الاختبارات والواجهة وتراث `VideoSegment`

**النطاق:** `tests/**` (بما فيها Dusk)، `resources/js/Pages/Videos/**` والمكوّنات المشتركة ذات الصلة، وتراث `VideoSegment`.
**لم يُعدَّل أي ملف مصدر أو مستودع.** كل التعديلات محصورة في `docs/كشف-Video/**`.
**قاعدة الدستور:** أي عضو من `VideoSegment` لا يُدمج في `Video`.

---

## 1. الأرقام النهائية

| المقياس | القيمة | طريقة الحساب |
|---|---|---|
| ملفات اختبار تطابق `video` (بأي شكل) | **39** | `grep -rl -i "video" tests/ --include=*.php` |
| منها في مجموعات PHPUnit (Unit + Feature) | **36** | 12 Unit + 24 Feature |
| منها Dusk (`phpunit.dusk.xml`) | **3** | `tests/Browser/Studio/*` |
| صفحات `Pages/Videos` | **4** | `find resources/js/Pages/Videos -type f` |
| اختبارات `videos.audio_id` | **0** | `grep -rn "audio_id" tests/` → كل النتائج `content_nodes` أو `audio`، لا `videos` |
| اختبارات `Video::audio()` | **0** | العلاقة غير موجودة أصلاً (`grep "function audio" app/Models/Video.php` = 0) |
| اختبارات `Audio::videos()` | **0** | `grep -n "videos" app/Models/Audio.php` = 0 |
| اختبارات حذف Audio → أثر على Video | **0** | `$audio->delete()` موجود في `EntityLifecycleObserverTest:368` و`ActivityTest:131` بلا أي Video مرتبط |
| اختبارات `VideoSegment` (الصنف) | **1** | `StudioContentProcessTest.php:138` — **كود ميت** |
| اختبارات المقاطع عبر `ContentNode`/`nodes()` | **2 ملف** | `ComprehensiveStudioSaveAndReloadTest` + `BookChildTest` |

---

## 2. توزيع الاختبارات

### 2.1 Unit — 12 ملفاً

| الملف | ما يغطيه فعلياً من Video | فجوة |
|---|---|---|
| `Factories/FactoryGenerationTest.php:14-19` | factory + id/title/format | لا audio_id/duration_ms |
| `Services/EntityManagerServiceTest.php:51-65` | create type=video + duration | لا audio_id |
| `Services/EntityQueryServiceTest.php:27-52` | بحث/تصفية عبر Video | لا audio_id |
| `Enums/ContentStatusIntegrationTest.php:165-413` | حالات video + مطابقة القاعدة | يعتمد بيانات القاعدة |
| `Observers/EntityAuditObserverTest.php:51-146` | Activity created/deleted | لا audio_id |
| `Observers/EntityLifecycleObserverTest.php:61-296` | slug/softdelete/restore | لا audio_id ولا حذف Audio |
| `Traits/CompletePolymorphicSystemTest.php:52-288` | morph interactions + morphMap | لا nodes/segments |
| `Models/ActivityTest.php:63-223` | Activity/Note polymorphic | لا audio_id |
| `Models/CategoryTest.php:152-160` | Category↔Video | لا audio_id |
| `Models/TagTest.php:55-76` | Tag↔Video | لا audio_id |
| `Services/DashboardStatsServiceTest.php:35-97` | إحصاءات + trashed | لا props UI |
| `Traits/HasNodeMetadataTest.php:16-35` | **ContentNode فقط** رغم اسم الاختبار | **صفر تغطية Video** |

### 2.2 Feature — 24 ملفاً

مصنّفة حسب ما تلمسه من `Video`:

| الفئة | الملفات |
|---|---|
| CRUD/واجهة | `CoreEntitiesCRUDTest.php` (videos CRUD كامل)، `InertiaResponseTest`، `PageAccessibilityTest`، `EntitySlugRoutingTest`، `EntityVersioningTest`، `EntityWorkflowTest`، `MediaControllersTest`، `ManuscriptCreationIntegrationTest`، `SecurityValidationTest`، `ControllerAccessTest` |
| API | `CoreApiEndpointsTest.php:63-76` (POST فقط) |
| تخزين/بث | `MediaStorageAndUploadTest:174-199`، `MediaStreamTest:51-128` (ملفات لا نموذج)، `ConsoleCommandsTest` |
| أستوديو/عقد | `ComprehensiveStudioSaveAndReloadTest:79-115,248-290` (عبر `nodes()`) |
| ContentNode | `BookChildTest:172-212` (محوّل video_id)، `PolymorphicRelationsIntegrationTest` |
| لوحة تحكم | `DashboardTruthTest`، `ServerSidePaginationTest`، `SuperAdminDashboardTest` |
| مصنع | `FactorySmokeTest:89-97,168-182` |
| **استيراد بلا استخدام** | `StorageSyncTest.php:10`، `ContentNodeArchitectureTest.php:9`، `UnifiedContentTest.php:9` |

### 2.3 Dusk — 3 ملفات

| الملف | التغطية | الحالة |
|---|---|---|
| `StudioContentProcessTest.php:132-160` | إضافة scene لفيديو | **مكسور**: `\App\Models\VideoSegment::create(...)` والصنف محذوف ⇒ Class not found |
| `StudioConstitutionalStandardTest.php:39-132` | معايير العلامات لكل نوع بما فيها video | يعتمد بيانات/محددات |
| `StudioContentStructureTest.php:58-68,140-151` | أنواع `scene/shot/segment` وvisual map | لا يستخدم نموذج Video |

---

## 3. الحكم على `audio_id` / العلاقة مع `Audio` (إلزامي)

| السؤال | الجواب | الدليل |
|---|---|---|
| اختبار لعمود `videos.audio_id`؟ | **لا يوجد** | `grep -rn "audio_id" tests/` → 21 نتيجة، كلها `$node->audio_id` (ContentNode) أو `'audio_id'=>` في `BookChildTest:189` و`StudioContentProcessTest:103` |
| اختبار `Video::audio()`؟ | **لا يوجد** | الدالة غير موجودة: `grep -n "function audio" app/Models/Video.php` = 0 |
| اختبار `Audio::videos()`؟ | **لا يوجد** | `grep -n "videos" app/Models/Audio.php` = 0 |
| اختبار حذف Audio → Video؟ | **لا يوجد** | `$audio->delete()` في `EntityLifecycleObserverTest:368` و`ActivityTest:131` بلا أي Video؛ وسلوك المخطط `SET NULL` (`2026_01_01_000023:65`) بلا اختبار |
| اختبار أن `audio_id` غير قابل للكتابة/التعبئة؟ | **لا يوجد** | لا إشارة إلى `videos` + `audio` معاً في أي اختبار |

**الخلاصة:** التبعية `videos.audio_id` **صفر تغطية**، وهي عمود `nullable` + `nullOnDelete` فقط بلا علاقة Eloquent في أي اتجاه.

---

## 4. الواجهة — ملخص

**الصفحات:** `Index.vue` (239)، `Create.vue` (346)، `Edit.vue` (376)، `Show.vue` (581).

| الصفحة | props | حقول/استدعاءات | audio_id |
|---|---|---|---|
| `Index` | `videos`, `filters`, `categories`*, `tags`* | `router.get(videos.index)` بـ`search/category/tag`؛ `video.tags/authors/versions[0].publisher/formatted_serial_number` | **لا** |
| `Create` | `authors`, `publishers`, `categories`* | `form.post(videos.store)` بحقول `title,code,duration,author_ids,publisher_id,published_year,description,cover,file` | **لا** |
| `Edit` | `video`, +نفسها | `form.post(videos.update, slug)` مع `_method:PUT`؛ يعرض `file_path` الحالي | **لا** |
| `Show` | `video`, `first_content_slug`, `siblings` | تبويبات overview/content/details؛ روابط `reader.show`, `dev.player`, `studio.show`, `videos.edit` | **لا** |

`*` = prop معلن لكن **لا يمرّره المتحكم** (`EntityController.php:241-246`)، و`getFilterableRelations()` غير معرّفة في `VideoController` ⇒ فلاتر `category/tag` تُتجاهل صامتة.

**دليل غياب `audio_id`:** `grep -Rni "audio" resources/js/Pages/Videos/` = **0**.

---

## 5. تراث `VideoSegment` — الخلاصة

| البند | النتيجة |
|---|---|
| وُجد؟ | نعم، `app/Models/VideoSegment.php` في المستودعات الثلاثة (21 مرجعاً من 34؛ غائب عن 5 وسوم). |
| أول ظهور | **`3ccc288` — 2026-01-07 19:03:23** (MongoDB Model، 29 سطراً). |
| مرحلة المهايئ | **`f495c3f` — 2026-09-30 02:28:11** (`extends ContentNode`، blob `f71a8efe`). |
| آخر وجود | **`fbe81866` — 2026-10-13 21:45:17** (`85f84fe^`). |
| الحذف | **`85f84fe` — 2026-10-13 22:11:15** (`39 ---`). |
| جدول SQL؟ | **لا**. كانت **collection MongoDB** `video_segments`، ثم صفوف `content_nodes`. |
| بقايا بلا نموذج/بيانات؟ | لا جدول SQL؛ collection Mongo غير قابلة للتحقق (امتداد غير محمّل)؛ `content_nodes` فيها **0** صف `video`؛ `videos` = 100 صف، `audio_id` = 0. |
| البديل | **`ContentNode`** (`entity_type='video'`, `type='scene'/'segment'/'shot'`, `start_ms/end_ms`) — وليس `content_chunks` ولا `videos.start_seconds`. |
| كود ميت | `tests/Browser/Studio/StudioContentProcessTest.php:138` (ينادي الصنف المحذوف) + `database/seeders/MongoIndexSeeder.php:33` (seeder غير مسجّل) + اسم `SeedRealisticData::createVideoSegments()` (تعمل عبر `nodes()`). |

التفاصيل والأدلة الكاملة: `docs/كشف-Video/legacy-VideoSegment.md`.

---

## 6. أهم 5 فجوات (مرتبة بالأثر)

1. **صفر تغطية لـ`audio_id` والعلاقة مع `Audio`** — لا اختبار للعمود، ولا لـ`Video::audio()`/`Audio::videos()` (كلاهما غير موجود)، ولا لحذف Audio وتأثيره (`SET NULL`). أي تغيير في `set null`/`fillable` يمرّ بلا كشف. الأدلة: `grep audio_id tests/` = نتائج ContentNode فقط؛ `Video.php:22-37`؛ `2026_01_01_000023:65`.
2. **اختبار Dusk ميت يمنع أي تحقق واجهي لمقاطع الفيديو** — `StudioContentProcessTest.php:138` ينادي `App\Models\VideoSegment` المحذوف ⇒ فشل `Class not found` قبل التفاعل. البديل الحقيقي `nodes()` مختبَر في Feature فقط (`ComprehensiveStudioSaveAndReloadTest:83`).
3. **وحدة الزمن معروضة خطأً في `Show.vue`** — `video.duration` ثوانٍ (accessor `duration_ms/1000`) لكن الواجهة تكتب «دقيقة» (`Show.vue:90` و`:337-340`) ⇒ رقم مضلل بمعامل 60.
4. **فلاتر `Index.vue` وهمية وprops ناقصة** — الصفحة ترسل `category`/`tag` وتتوقع `categories`/`tags`، والمتحكم لا يمرّرها ولا يفلتر بها (`EntityController.php:88-91,241-246`) ⇒ لا اختبار يكتشف ذلك.
5. **لا اختبار يثبّت عقد props/الحقول للصفحات** — الاختبارات تتحقق من اسم المكوّن أو الحالة 200 فقط (`InertiaResponseTest:47`، `PageAccessibilityTest:37-55`)، ولا شيء عن `duration`, `status`, `format`, `audio_id`, ولا عن نص «MongoDB» القديم (`Show.vue:509`).

**فجوات ثانوية:** لا اختبار لـ`videos.show` مع `siblings` غير فارغ عبر الواجهة؛ API مختبَر في `store` فقط بلا `show/update/destroy`؛ `StorageSyncTest` يستورد `Video` ولا يستخدمه.

---

## 7. الملفات المسلَّمة

| الملف | المحتوى |
|---|---|
| `docs/كشف-Video/tests.csv` | 39 صفاً: file, class, type, covers, video_symbols, routes, assertions, gaps, evidence |
| `docs/كشف-Video/ui.md` | الصفحات الأربع، الـprops، المسارات، الحقول، الفجوات U1–U8، وحكم `audio_id` |
| `docs/كشف-Video/legacy-VideoSegment.md` | العمر الكامل، التخزين، البقايا، البديل، الكود الميت، ما لا يُدمج |
| `docs/كشف-Video/agents/V6/report.md` | هذا التقرير |

---

## 8. أدلة المنهج

1. **الاختبارات:** `grep -rl -i "video" tests/ --include=*.php` ثم قراءة كل ملف وتحديد الدوال/الأسطر؛ العدّ النهائي 39 (12 Unit + 24 Feature + 3 Dusk).
2. **`audio_id`:** `grep -rn "audio_id" tests/`؛ `grep -n "function audio" app/Models/Video.php`؛ `grep -n "videos" app/Models/Audio.php`؛ `grep -rn "Audio::factory.*delete\|audio->delete" tests/`.
3. **الواجهة:** `find resources/js/Pages/Videos -type f` + قراءة الملفات الأربعة كاملة + `grep -Rni "audio" resources/js/Pages/Videos/` = 0 + مراجعة `VideoController`/`EntityController`/`StoreVideoRequest`/`MediaManagerService` لتحديد الـprops الفعلية.
4. **`VideoSegment`:** `git --git-dir={zaidd,hassan,postgre}.git log --all --name-status -- app/Models/VideoSegment.php`؛ `cat-file -p` للـblobs (`36ff9a73`, `460f420e`, `f71a8efe`)؛ `git show 3ccc288` و`85f84fe`؛ `information_schema` على `entity_adapter`؛ `grep -rn "VideoSegment\|video_segments"` في الشجرة.
5. **لم يُعدَّل** أي ملف خارج `docs/كشف-Video/`، ولا أي مستودع bare.

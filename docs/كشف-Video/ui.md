# واجهة `Video` — `resources/js/Pages/Videos/**`

> **النطاق:** الصفحات الأربع في `resources/js/Pages/Videos/`، وعقد الـprops الذي يغذّيها من `VideoController`/`EntityController`، واستدعاءات الـAPI/المسارات، ووجود `audio_id`.
> **قاعدة الدليل:** كل ادعاء `path:line`. «غير موجود» بدليل بحث.
> **ملاحظة:** `audio_id` **غير موجود في أي ملف من الأربعة** — دليل: `grep -Rni "audio" resources/js/Pages/Videos/` = **0 نتيجة** (شُغِّل في جذر المستودع).

---

## 1. جرد الصفحات

| # | الملف | المكوّن (Inertia) | الغرض | الحجم |
|---|---|---|---|---|
| 1 | `resources/js/Pages/Videos/Index.vue` | `Videos/Index` | جدول المكتبة المرئية + بحث/تصفية + روابط | 239 سطراً |
| 2 | `resources/js/Pages/Videos/Create.vue` | `Videos/Create` | نموذج إضافة مرئية | 346 سطراً |
| 3 | `resources/js/Pages/Videos/Edit.vue` | `Videos/Edit` | نموذج تعديل مرئية | 376 سطراً |
| 4 | `resources/js/Pages/Videos/Show.vue` | `Videos/Show` | صفحة تفاصيل بثلاث تبويبات | 581 سطراً |

**الأدلة:**
1. `find resources/js/Pages/Videos -type f` = أربعة ملفات فقط، لا مجلد فرعي ولا مكوّن محلي.
2. `EntityController::index/create/edit/show` تختار القالب بـ`getViewPath()` = `'Videos'` (`app/Http/Controllers/VideoController.php:19`)، أي `Videos/{Index,Create,Edit,Show}` (`app/Http/Controllers/EntityController.php:244,260,389,435`).
3. اختباران يثبتان الاسمين: `tests/Feature/System/InertiaResponseTest.php:47` (`component('Videos/Index')`) و`tests/Feature/Entities/Common/CoreEntitiesCRUDTest.php:235-239` (`Videos/Index`, `Videos/Show`).

---

## 2. المسارات (routes) التي تفتح الصفحات

| المسار | الطريقة | المتحكم | المكوّن | الدليل |
|---|---|---|---|---|
| `videos.index` | GET | `EntityController@index` | `Videos/Index` | `routes/web.php:158`؛ `app/Http/Controllers/VideoController.php:20` |
| `videos.create` | GET | `EntityController@create` | `Videos/Create` | `routes/web.php:158` (resource) |
| `videos.store` | POST | `EntityController@store` → `persistModel` | — | `app/Http/Controllers/VideoController.php:50-64` |
| `videos.show` | GET | `EntityController@show` | `Videos/Show` | `routes/web.php:158` |
| `videos.edit` | GET | `EntityController@edit` | `Videos/Edit` | `routes/web.php:158` |
| `videos.update` | PUT/PATCH | `EntityController@update` | — | `routes/web.php:158` |
| `videos.destroy` | DELETE | `EntityController@destroy` | — | `routes/web.php:158` |
| `videos.editor` | GET | `HasEditor@editor` | `Technologies/Studio/StudioLayout` (لا صفحة في `Videos/`) | `routes/web.php:159`؛ `app/Http/Controllers/Traits/HasEditor.php:27-29` |
| `stream.video` | GET | `MediaStreamController@streamVideo` | — | `routes/web.php:62-64` |
| `reader.show` | GET | `ReaderController@show` | `Reader/*` | `routes/web.php:230` |
| `dev.player` | GET | Closure | `Technologies/Player` | `routes/web.php:236-240` |
| `studio.show` | GET | `UnifiedEditorController` | `Technologies/Studio/StudioLayout` | تُستدعى من `Show.vue:197` |
| `api.videos.*` | GET/POST/PUT/DELETE | `Api\VideoController` | JSON | `routes/api.php:26` |

**الأدلة:** (1) `routes/web.php:158-159` يحوي `Route::resource('videos', ...)` + `videos.editor`. (2) `routes/api.php:26` يحوي `apiResource('videos', VideoController::class)`. (3) `VideoController` يعرّف `getRouteName()`=`'videos'` (`:20`).

---

## 3. `Videos/Index.vue`

### 3.1 الـprops المتوقعة

| Prop | النوع | المصدر النظري | حالة التغذية الفعلية |
|---|---|---|---|
| `videos` | Object (paginator) | `EntityController@index` | ✅ يُمرَّر باسم `$resourceName` = `videos` |
| `filters` | Object | نفس الموضع | ✅ `request->only(['search'])` |
| `categories` | Array | — | ❌ **لا يُمرَّر إطلاقاً** |
| `tags` | Array | — | ❌ **لا يُمرَّر إطلاقاً** |

**الأدلة:**
1. التعريف: `resources/js/Pages/Videos/Index.vue:212-217`.
2. الإرسال: `app/Http/Controllers/EntityController.php:241-246` يرسل `[ $resourceName => $items, 'filters' => ... ]` فقط.
3. `VideoController` لا يعرّف `getFilterableRelations()` (الموروث يعيد `[]`، `EntityController.php:88-91`)، لذا `filters` = `['search' => ...]` فقط.
4. النتيجة: `SelectInput :options="categories"` (`:55-60`) يستقبل `undefined`، و`video.tags`/`video.authors` (`:113`,`:123`) تأتي من eager loading وليس من props مستقلة.

### 3.2 الحقول المعروضة

| الحقل | السطر | المصدر |
|---|---|---|
| `video.formatted_serial_number` | `:105` | accessor من `Entity` |
| `video.title` | `:109` | عمود `videos.title` |
| `video.tags[].name` | `:113-119` | علاقة `tags` |
| `video.authors[].name` | `:123` | علاقة `authors` |
| `video.versions[0].publisher.name` | `:127-131` | `versions.publisher` |
| `video.slug` (لروابط) | `:140,149,169` | عمود `videos.slug` |

### 3.3 استدعاءات API/التنقل

- `route('videos.index')` مع `search/category/tag` عبر `router.get` (`:229-238`).
- `route('videos.create')` (`:9`)، `route('videos.show', slug)` (`:149`)، `route('videos.edit', slug)` (`:169`).
- `route('reader.show', {type:'video', slug})` (`:140`).

### 3.4 الفجوات

1. **فلاتر لا تعمل:** الصفحة ترسل `category` و`tag` (`:230-234`) والمتحكم يتجاهلهما (لا `getFilterableRelations`)، فيُعاد كل شيء صامتاً.
2. **`categories`/`tags` بلا بيانات:** `EntityController@index` لا يمرّرهما ولا `getFormData()` يُستدعى في `index` (`:241-246`).
3. **لا `audio_id`:** العمود غير معروض ولا مطلوب.
4. **لا حالة/مدة/صيغة:** الجدول لا يعرض `status`, `duration`, `format` رغم وجودها في المخطط والـfactory.

---

## 4. `Videos/Create.vue`

### 4.1 الـprops

| Prop | المصدر | الدليل |
|---|---|---|
| `authors` | `getFormData()['authors']` = `Author::orderBy('full_name')->get(['id','full_name'])` | `VideoController.php:39`؛ `Create.vue:10-14` |
| `publishers` | `Publisher::orderBy('name')->get(['id','name'])` | `VideoController.php:40` |
| `categories` | `Category::orderBy('name')->get(['id','name'])` | `VideoController.php:41` (يُمرَّر لكن **لا يُستخدم في القالب**) |

`EntityController@create` يمرّر `getFormData()` فقط (`EntityController.php:260`).

### 4.2 حقول النموذج (`useForm`)

| المفتاح | النوع | السطر | يُرسَل؟ | عمود/مسار |
|---|---|---|---|---|
| `title` | string | `:17` | ✅ | `videos.title` |
| `code` | string | `:18` | ✅ | `videos.code` |
| `duration` | number | `:19` | ✅ | `videos.duration_ms` عبر mutator |
| `author_ids` | array | `:20` | ✅ | `authorables` عبر `authors()->sync` |
| `publisher_id` | string | `:21` | ✅ | `versions.publisher_id` |
| `published_year` | number | `:22` | ✅ | `versions.published_year` |
| `description` | text | `:23` | ✅ | `videos.description` |
| `cover` | File | `:24` | ✅ | `videos.cover_path` |
| `file` | File | `:25` | ✅ | `videos.file_path` |

**غير موجود في النموذج:** `status`, `format`, `video_codec`, `audio_codec`, `thumbnail_path`, `categories`, `tags`, `audio_id`, `series_id`, `season_number`, `episode_number`, `is_featured`.

**الأدلة:** (1) `Create.vue:16-26` هو كامل `useForm`. (2) `StoreVideoRequest::rules()` (`app/Http/Requests/StoreVideoRequest.php:12-30`) يقبل `categories`/`tags` لكن النموذج لا يرسلهما. (3) `MediaManagerService::prepareEntityData` يقرأ `code/duration/cover_path/file_path/description` فقط (`app/Services/MediaManagerService.php:79-122`).

### 4.3 استدعاء الإرسال

`form.post(route('videos.store'))` (`:29`) — بلا `_method`، أي `POST /videos`.

---

## 5. `Videos/Edit.vue`

### 5.1 الـprops

`video` (Object) + `authors` + `publishers` + `categories` (`:10-15`). المصدر: `EntityController@edit` يدمج `[$resourceName => $model]` مع `getFormData()` (`EntityController.php:435-438`).

### 5.2 التهيئة من `video`

| المفتاح | التعبير | السطر |
|---|---|---|
| `title` | `props.video.title` | `:18` |
| `code` | `props.video.code \|\| ''` | `:19` |
| `duration` | `props.video.duration \|\| ''` | `:20` |
| `author_ids` | `props.video.authors?.map(a=>a.id) \|\| []` | `:21` |
| `publisher_id` | `props.video.versions?.[0]?.publisher_id \|\| ''` | `:22` |
| `published_year` | `props.video.versions?.[0]?.published_year \|\| ''` | `:23` |
| `description` | `props.video.description \|\| ''` | `:24` |
| `_method` | `'PUT'` | `:27` |

### 5.3 استدعاء الإرسال والملف الحالي

- `form.post(route('videos.update', props.video.slug))` (`:31`) مع `_method: 'PUT'`.
- عرض الملف الحالي: `video.file_path || video.versions?.[0]?.file_path` (`:323,341,346`).

### 5.4 الفجوات

1. **`duration` قد تُعاد كتابتها بلا داعٍ:** `props.video.duration` = ثوانٍ (accessor)، ويُرسَل كـ`duration` فيُضاعف التحويل، لكن القيمة الأصلية هي نفسها ⇒ لا تشويه رقمي، غير أن `duration_ms` غير القابل للقسمة على 1000 يُقرَّب.
2. **لا `status`/`format`/`audio_codec`:** لا يمكن تعديلها من الواجهة.
3. **لا إدارة مقاطع/مشاهد:** لا حقل `segments` ولا رابط `videos.editor` من صفحة التعديل (رابط الأستوديو في `Show.vue` فقط).
4. **لا `audio_id`:** لا اختيار للمسار الصوتي.

---

## 6. `Videos/Show.vue`

### 6.1 الـprops

| Prop | النوع | المصدر | الدليل |
|---|---|---|---|
| `video` | Object | `EntityController@show` مع `getRelations()` = `['tags','categories','authors','versions.publisher','comments.user']` | `VideoController.php:25`؛ `EntityController.php:355-389` |
| `first_content_slug` | String | `getFirstChildSlug($model)` (لأن `shouldLoadFirstChild()` = true) | `VideoController.php:30`؛ `EntityController.php:369-371` |
| `siblings` | Array | `Video::where('code',...)->get(['id','title','slug','code'])->with('versions.publisher')` | `EntityController.php:373-386` |

### 6.2 التبويبات والحقول

| التبويب | الحقول | الأسطر |
|---|---|---|
| `overview` | `cover_path`, `title`, `formatted_serial_number`, `versions[0].publisher.name`, `authors[].name`, `description`, `comments[].user/content/created_at`, `duration`, `versions[0].published_year`, `categories[].name`, `tags[].name`, `created_at`, `updated_at` | `:62-423` |
| `content` | `versions[0].file_path \|\| file_path` في `<video><source>`؛ `first_content_slug` لرابط المحرر | `:454-523` |
| `details` | `formatted_serial_number`, `id`, `slug`, `created_at`, `updated_at` | `:531-576` |

### 6.3 الروابط

- `videos.index` (`:40`)، `videos.edit` مشروطة بـ`can('curate_metadata')` (`:176-177`).
- `reader.show` (`:155`)، `dev.player` (`:165`)، `studio.show` (`:197`) — كلها بـ`type: 'video'`.
- `videos.show` لكل sibling (`:143`).

### 6.4 الفجوات

1. **وحدة المدة خاطئة:** يعرض `{{ video.duration }} + ' دقيقة'` (`:90`) و«المدة (د)» (`:337-340`)، بينما accessor يعيد **ثواني** (`app/Models/Video.php:42-45`). فيديو 3600 ثانية يظهر «3600 دقيقة».
2. **نص MongoDB قديم:** عنوان «المحتوى النصي (MongoDB)» (`:509`) بينما المحتوى الآن `content_nodes` في PostgreSQL؛ كما أن التبويب لا يعرض أي عقد فعلي، فقط رابط.
3. **`first_content_slug` غالباً `null`:** `getFirstChildSlug` تشترط `method_exists($model,'children')`؛ `Video` لا يعلنها لكنها موروثة من `Entity` (`Entity.php:82-85`)، ومع ذلك لا صفوف `content_nodes` نوع `video` في القاعدة الحالية (استعلام `group by entity_type` = `book:51` فقط) ⇒ الزر مخفي.
4. **لا `audio_id`:** لو كان الفيديو مرتبطاً بصوت لا يظهر الرابط ولا يُدار.
5. **`siblings` تعتمد `code` فارغاً:** أول 40% فقط من المصنع يولّد `code` (`database/factories/VideoFactory.php:23`)، فلا تظهر «إنتاج آخر».

---

## 7. `audio_id` في الواجهة — الحكم

| السؤال | الجواب | الدليل |
|---|---|---|
| هل يظهر `audio_id` في أي صفحة؟ | **لا** | `grep -Rni "audio" resources/js/Pages/Videos/` = 0 |
| هل يُرسَل `audio_id` في أي نموذج؟ | **لا** | `Create.vue:16-26`، `Edit.vue:17-28` |
| هل تعرض `Show.vue` المسار الصوتي؟ | **لا** | `Show.vue:1-581` بلا `audio` |
| هل يقبله `StoreVideoRequest`؟ | **لا** | `StoreVideoRequest.php:12-30` |
| هل يقبله `Video::$fillable`؟ | **لا** | `app/Models/Video.php:22-37` |
| هل يوجد عمود في القاعدة؟ | نعم، `nullable` + `nullOnDelete` | `database/migrations/2026_01_01_000023_create_videos_table.php:65` |

**الخلاصة:** الواجهة لا تعرف `audio_id` إطلاقاً؛ العلاقة غير قابلة للإنشاء أو العرض من الويب.

---

## 8. المكوّنات المشتركة ذات الصلة (خارج `Pages/Videos`)

| المكوّن/الملف | الصلة | الدليل |
|---|---|---|
| `Components/Table/AssetTableView.vue` | يستخدم `videosColumns` ويعرض صفوف `videos` في اللوحة؛ يبني `studio_url` لنوع `video` | `:616,881-896` |
| `Config/assetTableConfigs.js` | أعمدة جدول الفيديو: `serial,title,code,slug,duration,format,file_size,description,files,created_at,actions` | `:61-73` |
| `Pages/AdminDashboard/Views/*` | عدّادات/جداول `videos` | `tests/Feature/Dashboard/SuperAdminDashboardTest.php:195-197` |
| `Pages/Search/Index.vue`, `Collections/Show.vue`, `Series/Show.vue`, `Shelves/Show.vue` | روابط/عرض نوع `video` | `grep -l "Video" resources/js/Pages/` |

**لم يُعثر على:** صفحة `Videos/Player.vue` أو `Videos/Studio.vue` أو مكوّن خاص بالفيديو داخل المجلد — البث والمحرر يعيشان في `Technologies/Player` و`Technologies/Studio`.

**الأدلة:** (1) `find resources/js/Pages/Videos -type f` = 4. (2) `grep -rn "Pages/Videos\|Videos/Index\|Videos/Create\|Videos/Edit\|Videos/Show" app/ resources/js/ tests/` يعيد فقط المراجع الأربعة + اختبارات. (3) `resources/js/Technologies/Player` و`Technologies/Studio` موجودان كتقنيات مستقلة.

---

## 9. ملخص الفجوات الواجهية

| # | الفجوة | الأثر | الدليل |
|---|---|---|---|
| U1 | `duration` يُعرض كدقائق وهو ثوانٍ | رقم مضلل في Show | `Show.vue:90,337-340` مقابل `Video.php:42-45` |
| U2 | فلاتر `category`/`tag` لا تُطبَّق | بحث مضلل في Index | `Index.vue:229-238` مقابل `EntityController.php:88-91,241-246` |
| U3 | `categories`/`tags` props غير مغذّاة | قائمة تصنيفات فارغة | `Index.vue:212-217` مقابل `EntityController.php:241-246` |
| U4 | لا `audio_id` في أي صفحة | تعذر ربط الفيديو بالصوت | `grep audio` = 0 |
| U5 | نص «MongoDB» قديم في Show | ادعاء معماري خاطئ للمستخدم | `Show.vue:509` |
| U6 | لا تحرير `status/format/codec` | حقول مخطط غير قابلة للإدارة | `Create.vue:16-26`، `Edit.vue:17-28` |
| U7 | لا إدارة مقاطع من صفحات الفيديو | المقاطع تُدار فقط في Studio | لا `segments` في الصفحات الأربع |
| U8 | `videos.editor` route بلا صفحة/رابط في `Pages/Videos` | مسار يتيم من منظور الواجهة | `routes/web.php:159` |

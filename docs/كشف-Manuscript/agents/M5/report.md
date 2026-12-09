# M5 — مستهلكو `Manuscript`

> الوكيل: **M5** — النطاق: `app/Http/Controllers/**`, `app/Services/**`, `app/Policies/**`, `app/Providers/**`, `app/Observers/**`, `app/Console/**`, `app/Ai/**`, `routes/**`.
> المصدر: `/home/z/Documents/0-project/EntityAdapter` عند `HEAD = 1d8e483c772abe9762e934b19bcba6f491ce1625` (2026-11-30).
> التاريخ المرجعي: `postgre.git` — أول التزام فيه هو `5563536` (2026-10-04، «نسخة عند آخر تعديل في entity-postgres ك أساس جديد»). لذلك «أول ظهور» هنا = أول ظهور داخل تاريخ `postgre.git`، وليس بالضرورة أول ظهور في المشروع الأم.
> لم يُعدَّل أي ملف من ملفات المشروع أو المستودعات. المخرجات: هذا التقرير + `docs/كشف-Manuscript/consumers.csv`.

---

## 0. الحصيلة الرقمية

| المقياس | القيمة |
|---|---|
| صفوف `consumers.csv` | **69** |
| ملفات مختلفة | **48** |
| متحكمات | 38 صفاً (23 ملف متحكم) |
| خدمات | 8 صفوف (6 خدمات) |
| أوامر Artisan | 5 |
| أدوات/محوّلات AI | 7 |
| Observers | 4 |
| Providers | 3 |
| مسارات `manuscripts.*` | **9 web + 7 API = 16 تعريفاً** (14 منها لها دالة فعلية) |
| مستهلكون فعليون لـ`book_id` | **0 قراءة / 0 فلترة / 0 تحميل مسبق** (كتابة ضمنية واحدة عبر API) |
| `Book::manuscripts()` | **غير موجودة** |
| `Manuscript::book()` | **غير موجودة** |

---

## 1. المنهج وأدلة البحث

1. `grep -rniE "manuscript" app/Http/Controllers app/Services app/Policies app/Providers app/Observers app/Console app/Ai routes --include='*.php'` → **251 سطراً في 48 ملفاً**.
2. `grep -rniE "book_id" app/Http/Controllers app/Services app/Policies app/Providers app/Observers app/Console app/Ai routes --include='*.php'` → **0 نتيجة**.
3. `grep -rnE "\$book->manuscripts\(|Book::manuscripts\(|book->manuscripts\b" app routes tests resources database --include='*.php'` → **0 نتيجة**.
4. `grep -rn "manuscript->book\|->book()" app routes tests resources --include='*.php'` → **0 نتيجة**.
5. `git -C /tmp/opencode/manuscript-scope/postgre.git log --all -S "book_id" -- app/Http app/Services app/Console app/Ai app/Observers routes` → **0 التزام**.
6. `git -C … log --all -S "function manuscripts" -- app/Models/Book.php` → **0 التزام**؛ و`-S "function book()" -- app/Models/Manuscript.php` → **0 التزام**.
7. `git -C … log --all -S "book->manuscripts"` → **0 التزام**.

**ملاحظة منهجية:** وجود `manuscripts()` في `Author`/`Publisher`/`Booker`/`Language` و`TaxonomyRelationships` (Tag/Category/Collection/Series) **ليس** `Book::manuscripts()`. `Book` لا يستخدم `TaxonomyRelationships` ولا يعرّف أي `manuscripts()`:

- `app/Models/Book.php:20-52` — الدوال الوحيدة: `getDisplayNameAttribute()` و`topics()`.
- `app/Traits/TaxonomyRelationships.php:33-36` — `manuscripts()` للتصنيفات فقط.
- `app/Models/Author.php:135-138`، `app/Models/Booker.php:38-41`، `app/Models/Publisher.php:80-90`، `app/Models/Language.php:89-99` — علاقات على نماذج أخرى.

---

## 2. المستهلكون حسب الطبقة

### 2.1 المتحكمات (23 ملفاً)

| الملف | الاستهلاك | العملية | المسار |
|---|---|---|---|
| `ManuscriptController.php` | `Manuscript::class` + `MediaManagerService` + `children`/`code`/`siblings` | CRUD + عرض + sandbox | `manuscripts.*`, `dev.manuscripter` |
| `Api/ManuscriptController.php` | `Manuscript::query/paginate` + `EntityManagerService` | CRUD JSON | `api.manuscripts.*` |
| `EntityController.php:378,485` | تفريع `instanceof Manuscript`؛ حذف عبر المدير | عرض/حذف | `manuscripts.show/destroy` |
| `AdminDashboardController.php:135,428` | `Manuscript::query()` + `withCount(['…','manuscripts'])` | عرض/إحصاء | `superadmin.dashboard` |
| `UnifiedEditorController.php:65,91` | `EntityType::MANUSCRIPT` + siblings بالـ`code` | عرض/حفظ محتوى | `studio.show/save` |
| `ReaderController.php:91,126` | تفريع MANUSCRIPT + morph lookup | عرض/حفظ موضع | `reader.show`, `reader.save-position` |
| `GlobalSearchController.php:30` | `Manuscript::where('title','like')` | بحث | `search` |
| `SystemController.php:29-30` | السماح بـ`manuscript:sync` و`manuscriptsData:sync` | تشغيل أوامر | `system.commands` |
| `SeriesController.php:22,36` | علاقة `manuscripts` + `entity_type=manuscript` | قراءة/ربط | `series.*` |
| `CollectionController.php:28,31,69` | علاقة/عدّ/ربط | قراءة/كتابة | `collections.*` |
| `CategoryController.php:21-22` | علاقة/عدّ | قراءة | `categories.*` |
| `TagController.php:20` | علاقة | قراءة | `tags.*` |
| `AuthorController.php:21-22` | علاقة/عدّ | قراءة | `authors.*` |
| `PublisherController.php:20-21` | علاقة/عدّ | قراءة | `publishers.*` |
| `BookerController.php:23-24` | علاقة/عدّ | قراءة | `bookers.*` |
| `LanguageController.php:22` | عدّ | قراءة | `languages.*` |
| `TopicController.php:21` | علاقة `manuscripts` على Topic | قراءة **معطوبة** | `topics.*` |
| `Api/SeriesController.php:18,47` | `withCount/load manuscripts` | قراءة | `api.series.*` |
| `Api/CollectionController.php:18,54` | `withCount/load manuscripts` | قراءة | `api.collections.*` |
| `Api/CategoryController.php:19` | `withCount manuscripts` | قراءة | `api.categories.index` |
| `Api/TagController.php:19` | `withCount manuscripts` | قراءة | `api.tags.index` |
| `EditorTestController.php:42` | بيانات وهمية `mode=manuscript` | عرض فقط | `editor.test` |
| `Api/AiChatController.php:213,234` | خرائط `'manuscript' => Manuscript::class` | **كود غير موصول بمسار** | — |

**الأدلة:**
- `app/Http/Controllers/ManuscriptController.php:18-30,50-64,68-84`.
- `app/Http/Controllers/EntityController.php:378-386,485-497`.
- `app/Http/Controllers/TopicController.php:21` مقابل `app/Models/Topic.php:50-53`.

### 2.2 الخدمات (6)

| الخدمة | ماذا تستهلك | العملية |
|---|---|---|
| `MediaManagerService` | حقول المخطوطة + `versionable_type` عبر `getMorphClass()` | كتابة |
| `EntityManagerService` | `resolveEntityClass('manuscript')` + create/update/delete + Activity/Deletion | كتابة/حذف |
| `EntityContentService` | `allowedTypes['manuscript']` + `nodes()` + versions | قراءة/كتابة |
| `DashboardStatsService` | عدّ/حالات/محذوفات + `restore_url` | قراءة |
| `AiAccessService` | `whereHasMorph([... Manuscript::class ...])` | قراءة/تفويض |
| `EntityQueryService` | إدراج Manuscript في البحث العام | **بلا مستدعٍ** |

**الأدلة:**
- `app/Services/MediaManagerService.php:108-120,131,155-162`.
- `app/Services/EntityManagerService.php:19-71,93,151`.
- `app/Services/EntityContentService.php:20,225-251,291`.
- `app/Services/DashboardStatsService.php:45,53,71,77,135-143`.
- `app/Services/AiAccessService.php:133-141`.
- `app/Services/EntityQueryService.php:143,156` + `grep "EntityQueryService" app routes` = 0 مستدعٍ.

### 2.3 Providers / Observers

| الملف | الاستهلاك | العملية |
|---|---|---|
| `AppServiceProvider.php:61` | `Gate::policy(Manuscript::class, EntityPolicy::class)` | تفويض |
| `AppServiceProvider.php:166-174` | `morphMap['manuscript']` | تسجيل morph |
| `AppServiceProvider.php:78,203-218` | `flushEventListeners` + تسجيل 4 observers | تسجيل |
| `EntityLifecycleObserver.php:20-23` | توليد `code` | كتابة |
| `EntityAuditObserver.php:60-86` | `Activity.entity_type = getMorphClass()` | كتابة |
| `EntityCacheObserver.php:64-74,269` | إبطال كاش `Manuscript` | كتابة cache |
| `EntityContentObserver.php:12-20` | حذف `nodes()` عند حذف المخطوطة | حذف |

**الأدلة:** الملفات أعلاه بالأسطر المذكورة؛ و`app/Policies/EntityPolicy.php:17-85` لا يحتوي أي تفريع خاص بـ`Manuscript` (سياسة عامة واحدة).

### 2.4 الأوامر (5)

| الأمر | الاستهلاك | العملية |
|---|---|---|
| `manuscriptsData:sync` | `Manuscript::updateOrCreate` + categories/authors + pages + Activity | كتابة |
| `manuscript:sync` | `Manuscript::where(title/slug/original_title LIKE)` + إنشاء nodes | قراءة/كتابة |
| `storage:sync` | اكتشاف `manuscripts/` وإنشاء `Manuscript` + nodes | كتابة |
| `project:seed-realistic` | `Manuscript::query()->truncate()` + بذر كامل + soft-deleted | حذف/كتابة |
| `ai:index-archive manuscript` | فهرسة دلالية عبر `getMorphClass()` | قراءة/morph |

**الأدلة:**
- `app/Console/Commands/SyncManuscriptsData.php:97,208-246,371-401`.
- `app/Console/Commands/SyncManuscriptPages.php:143-149,227-265`.
- `app/Console/Commands/SyncStorage.php:176-186,226-245`.
- `app/Console/Commands/SeedRealisticData.php:101,424-493,565-578,655-680,790-803`.
- `app/Console/Commands/AiIndexArchiveCommand.php:32-45,60`.

### 2.5 أدوات AI (7)

`GetEntityDetailsTool` (قراءة + `manuscript_meta`)، `SearchArchiveEntitiesTool` (بحث `catalog_number`/`code`)، `SearchArchiveTaxonomyTool` (`$author->manuscripts()`)، `ReadContentNodeTool` (morph `entity_type='manuscript'`)، `SemanticArchiveSearchTool` (تقييد RAG)، `UpdateEntityStatusTool` (كتابة `status`)، `EntityResolver` (alias → نموذج).

**الأدلة:** `app/Ai/Tools/GetEntityDetailsTool.php:38,123-135`؛ `SearchArchiveEntitiesTool.php:40-45,64-66`؛ `SearchArchiveTaxonomyTool.php:57-59`؛ `ReadContentNodeTool.php:49,67`؛ `SemanticArchiveSearchTool.php:42,55-62`؛ `UpdateEntityStatusTool.php:57,86-90`؛ `app/Ai/Adapters/EntityResolver.php:21,33-52`.

---

## 3. المسارات الفعلية `manuscripts.*`

### 3.1 Web — `routes/web.php`

| # | الطريقة | URI | الاسم | الدالة | الوسيط |
|---|---|---|---|---|---|
| 1 | GET | `/manuscripts` | `manuscripts.index` | `EntityController@index` | auth+active |
| 2 | GET | `/manuscripts/create` | `manuscripts.create` | `EntityController@create` | auth+active |
| 3 | POST | `/manuscripts` | `manuscripts.store` | `ManuscriptController@store` (موروث) | auth+active |
| 4 | GET | `/manuscripts/{manuscript}` | `manuscripts.show` | `EntityController@show` | auth+active |
| 5 | GET | `/manuscripts/{manuscript}/edit` | `manuscripts.edit` | `EntityController@edit` | auth+active |
| 6 | PUT/PATCH | `/manuscripts/{manuscript}` | `manuscripts.update` | `ManuscriptController@update` | auth+active |
| 7 | DELETE | `/manuscripts/{manuscript}` | `manuscripts.destroy` | `EntityController@destroy` | auth+active |
| 8 | GET | `/manuscripts/{manuscript}/editor/{child}` | `manuscripts.editor` | `HasEditor::editor` | auth+active |
| 9 | GET | `/dev/manuscripter/{manuscript:slug}` | `dev.manuscripter` | `ManuscriptController@sandbox` | **عام (بلا auth)** |

**الأدلة:** `routes/web.php:75` (مجموعة auth+active)، `:150-151`، `:247`؛ `app/Http/Controllers/Traits/HasEditor.php:15-19`؛ `app/Http/Controllers/ManuscriptController.php:13` (يرث `EntityController` + `HasEditor`).

> **ملاحظة:** `Route::resource` تُسجّل 7 مسارات، لكن لا توجد مسارات `manuscripts.restore` أو `manuscripts.force-delete` أو `manuscripts.bulk-destroy` رغم وجود دوالها في `EntityController` (`:505,530,548`).

### 3.2 API — `routes/api.php`

| # | الطريقة | URI | الاسم | الحالة |
|---|---|---|---|---|
| 10 | GET | `/api/manuscripts` | `api.manuscripts.index` | منفّذ |
| 11 | GET | `/api/manuscripts/create` | `api.manuscripts.create` | **الدالة غير موجودة** |
| 12 | POST | `/api/manuscripts` | `api.manuscripts.store` | منفّذ |
| 13 | GET | `/api/manuscripts/{manuscript}` | `api.manuscripts.show` | منفّذ |
| 14 | GET | `/api/manuscripts/{manuscript}/edit` | `api.manuscripts.edit` | **الدالة غير موجودة** |
| 15 | PUT/PATCH | `/api/manuscripts/{manuscript}` | `api.manuscripts.update` | منفّذ |
| 16 | DELETE | `/api/manuscripts/{manuscript}` | `api.manuscripts.destroy` | منفّذ |

**الأدلة:** `routes/api.php:22` (auth:sanctum)، `:27`؛ `app/Http/Controllers/Api/ManuscriptController.php:24-78` — لا `create()` ولا `edit()`.

### 3.3 مسارات عامة تستقبل `type=manuscript` (ليست `manuscripts.*`)

| المسار | المتحكم | الاستهلاك |
|---|---|---|
| `GET /studio/{type}/{slug}/{childId?}` — `studio.show` | `UnifiedEditorController@show` | فرع `MANUSCRIPT` + siblings (`:65,91-105`) |
| `POST /studio/{type}/{slug}/…/save` — `studio.save` | `UnifiedEditorController@save` | كتابة محتوى (`:144-223`) |
| `GET /reader/{type}/{slug}/{childId?}` — `reader.show` | `ReaderController@show` | عام، بلا Gate (`:225`) |
| `GET/POST /reader/...` + `/api/reader/position` | `ReaderController@search/savePosition` | بحث/موضع |

**الأدلة:** `routes/web.php:87-89,214-217,225`؛ `app/Http/Controllers/UnifiedEditorController.php:33-105`؛ `app/Http/Controllers/ReaderController.php:35,122,144`.

---

## 4. `morphMap` والاسم `manuscript` في `*_type`

### 4.1 التسجيل

```php
// app/Providers/AppServiceProvider.php:166-174
Relation::morphMap([
    'book' => Book::class, 'video' => Video::class, 'audio' => Audio::class,
    'manuscript' => Manuscript::class, // ← السطر 170
    …
]);
```

### 4.2 أين يُكتب الاسم فعلاً

| الموضع | القيمة المكتوبة | الدليل |
|---|---|---|
| `ContentNode` عبر `$entity->nodes()->create()` | `entity_type` = `getMorphClass()` = `manuscript` | `app/Models/Entity.php:74-77`؛ `app/Services/EntityContentService.php:120` |
| `versions.versionable_type` | `manuscript` | `app/Services/MediaManagerService.php:131` |
| `activities.entity_type` (AuditObserver) | `manuscript` | `app/Observers/EntityAuditObserver.php:85` |
| `activities.entity_type` (EntityManagerService) | **`App\Models\Manuscript` (FQCN)** | `app/Services/EntityManagerService.php:93` |
| `activities.entity_type` (SyncManuscriptsData) | **`App\Models\Manuscript` (FQCN)** | `app/Console/Commands/SyncManuscriptsData.php:97` |
| `versions.versionable_type` (Seeder) | `manuscript` | `app/Console/Commands/SeedRealisticData.php:666` |
| `activities.entity_type` (Seeder) | `manuscript` | `app/Console/Commands/SeedRealisticData.php:801` |
| `entity_type` في طلبات AI | `manuscript` (تحقق `in:`) | `app/Http/Controllers/Api/AiChatController.php:39,97,148` |
| `ContentNode.manuscript_id` accessor/mutator | `manuscript` | `app/Models/ContentNode.php:171-177` |

### 4.3 قيود قاعدة البيانات التي تفرض الاسم

- `content_nodes`: `CHECK (entity_type IN ('book','manuscript','audio','video'))` — `database/migrations/2026_01_01_000030_create_content_nodes_table.php:89`.
- `versions`: `CHECK (versionable_type IN ('book','manuscript','audio','video'))` — `database/migrations/2026_01_01_000024_create_versions_table.php:58`.
- `knowledge_links`: `source_type/target_type IN (…,'manuscript',…)` — `database/migrations/2026_01_01_000046_create_knowledge_links_table.php:52-53`.

### 4.4 مستهلكو `knowledge_links`

**غير موجود** أي مستهلك في النطاق:

- `grep -rn "knowledge_links\|KnowledgeLink" app routes --include='*.php'` → لا نتيجة في `app/Http|Services|Console|Ai|Observers|Providers|routes`؛ الموجود فقط `app/Models/KnowledgeLink.php:30-34` و`AppServiceProvider.php:188` (تعليق يخص morphMap).

### 4.5 الحكم

الاسم `manuscript` **مستخدم فعلاً** في `content_nodes` و`versions`، ومطلوب بـCHECK. لكن `activities` تُكتب أحياناً FQCN عبر `EntityManagerService`/`SyncManuscriptsData`، وهو **تعارض اصطلاحي** (لا يفشل لأنه لا يوجد CHECK على `activities.entity_type`: `database/migrations/2026_01_01_000036_create_activities_table.php:20`، و`morphTo` يقبل FQCN).

---

## 5. الطرف الآخر: `book_id` و`Book::manuscripts()` و`Manuscript::book()` والحذف

### 5.1 `book_id` — التعريف

| البند | القيمة | الدليل |
|---|---|---|
| العمود | `foreignUuid('book_id')->nullable()` | `database/migrations/2026_01_01_000021_create_manuscripts_table.php:28` |
| القيد | `constrained('books')->nullOnDelete()` | السطر نفسه |
| الفهرس | `index(['book_id','status'], 'idx_manuscripts_book_status')` | السطر `:93` |
| `fillable` | موجود | `app/Models/Manuscript.php:35` |
| أول ظهور للعمود | `310b7de` (2026-11-29) | `git log --all -S "book_id" -- 'database/migrations/*manuscripts*'` |
| أول ظهور في `fillable` | `651b24e` (2026-11-30) | `git log --all -S "'book_id'" -- app/Models/Manuscript.php` |

### 5.2 هل يوجد مستهلك لـ`book_id`؟ — **لا**

| نوع الاستهلاك | النتيجة | الدليل |
|---|---|---|
| قراءة صريحة | **0** | `grep -rn "book_id" app/Http app/Services app/Policies app/Providers app/Observers app/Console app/Ai routes` = 0 |
| فلترة | **0** | لا `where('book_id')` ولا `whereBookId` |
| تحميل مسبق (`with`) | **0** | لا `with('book')` ولا `load('book')` |
| كتابة صريحة | **0** | لا سطر يضبط `book_id` في المتحكمات/الخدمات/الأوامر |
| كتابة ضمنية | **1 مسار** | `Api\ManuscriptController::store/update` يمرران `$request->all()` إلى `EntityManagerService` ثم `create()/update()`، و`book_id` في `fillable` ⇒ يمكن لأي عميل API ضبط/تغيير `book_id` بلا تحقق `exists:books,id`. الأدلة: `app/Http/Controllers/Api/ManuscriptController.php:37-40,61`؛ `app/Services/EntityManagerService.php:28,45`؛ `app/Models/Manuscript.php:35` |
| فلترة كامنة | **1** | `EntityQueryService::filter()` يفلتر أي مفتاح داخل `getFillable()`، فيشمل `book_id` نظرياً — لكن الخدمة **بلا مستدعٍ** (`app/Services/EntityQueryService.php:43-49,143`؛ grep = 0) |
| المسار الويب | **لا** | `StoreManuscriptRequest`/`UpdateManuscriptRequest` لا يذكران `book_id` (`app/Http/Requests/StoreManuscriptRequest.php:16-50`) |

> **الخلاصة:** `book_id` «عمود شبح» — موجود في المخطط و`fillable` فقط. لا قراءة ولا عرض ولا فلترة ولا علاقة. الكتابة الوحيدة ضمنية عبر API منذ `651b24e`، وبدون تحقق من وجود الكتاب.

### 5.3 `Book::manuscripts()` — **غير موجودة** (بدليل)

1. `app/Models/Book.php:20-52` — لا توجد أي دالة `manuscripts()`؛ الدوال: `getDisplayNameAttribute()` و`topics()`.
2. `grep -rnE "\$book->manuscripts\(|Book::manuscripts\(" app routes tests resources database` → **0**.
3. `git -C postgre.git log --all -S "function manuscripts" -- app/Models/Book.php` → **0 التزام** في كل المراجع.
4. `git -C postgre.git log --all -S "book->manuscripts"` → **0 التزام**.
5. العلاقة الوحيدة بالاسم `manuscripts()` هي `TaxonomyRelationships.php:33-36` (Tag/Category/Collection/Series)، و`Author.php:135`، `Booker.php:38`، `Publisher.php:80`، `Language.php:89` — **لا Book**.
6. أقرب مستهلك يشبه `$book->manuscripts()` هو `$author->manuscripts()` في `app/Ai/Tools/SearchArchiveTaxonomyTool.php:57` — وهو `Author` لا `Book`.

### 5.4 `Manuscript::book()` — **غير موجودة** (بدليل)

1. `app/Models/Manuscript.php` — الدوال المعرّفة: mutators/accessors فقط + `versions()` (`:231`). لا `book()`.
2. `grep -rn "manuscript->book\|->book()" app routes tests resources --include='*.php'` → **0**.
3. `git -C postgre.git log --all -S "function book()" -- app/Models/Manuscript.php` → **0 التزام**.
4. `relations.csv` (M4) يؤكد: «book: لا يوجد (0/15 نسخة)… عمود فقط؛ لا علاقة ولا مستهلك».
5. `book_id` مذكور في `Manuscript.php:35` فقط (fillable)، ولا `belongsTo`.

### 5.5 حذف `Book` — ماذا يحدث للمخطوطات؟

| السيناريو | السلوك | الدليل |
|---|---|---|
| `$book->delete()` (SoftDeletes) | **لا شيء** لـ`manuscripts`؛ `book_id` يبقى مشيراً إلى كتاب محذوف ناعماً | `app/Models/Entity.php:31` (SoftDeletes)؛ `app/Models/Entity.php:62-68` (deleting يعالج `nodes()` فقط) |
| `$book->forceDelete()` | FK `nullOnDelete` ⇒ `book_id = NULL` (SET NULL) | `...000021...:28`؛ لا `cascadeOnDelete` ولا `restrictOnDelete` |
| Observers على Book | تسجيل `EntityContentObserver` يحذف **عقد Book نفسها** فقط | `app/Providers/AppServiceProvider.php:203-218`؛ `app/Observers/EntityContentObserver.php:12-20` |
| Service/Command | لا يوجد أي كود ي iterates على manuscripts عند حذف Book | `grep -rn "manuscript" app/Services app/Observers` → لا ذكر لـ Book+manuscripts معاً |
| اختبار يغطي الحالة | **غير موجود** | `grep -rniE "manuscript" tests | grep -iE "book_id|delete.*book|book.*delete|cascade|orphan"` = 0 |
| اختبار حذف Book الموجود | يخص `content_nodes` فقط | `tests/Feature/Entities/Books/BookChildTest.php:155-171` |

**الحكم:** الحذف الناعم يترك **مرجعاً معلّقاً (dangling `book_id`)**، والحذف القسري يعتمد على FK فقط (`SET NULL`). لا cascade ولا orphan-handling على مستوى التطبيق، ولا اختبار.

---

## 6. أهم الاكتشافات (مرتبة بالأثر)

### 6.1 مسارات الاستعادة المولّدة غير موجودة → 404
`DashboardStatsService` و`AdminDashboardController` يبنيان `restore_url = "/manuscripts/{id}/restore"`، لكن `routes/web.php` لا تعرّف `manuscripts.restore` إطلاقاً (ولا force-delete/bulk-destroy):
- `app/Services/DashboardStatsService.php:143`
- `app/Http/Controllers/AdminDashboardController.php:183` (edit_url)
- `app/Http/Controllers/EntityController.php:530` (restore غير موصول)
- `grep -n "restore" routes/web.php` → لا سطر `manuscripts`.

### 6.2 `edit_url` يستخدم `id` بينما مفتاح التوجيه `slug`
`Entity::getRouteKeyName()` يعيد `slug` (`app/Models/Entity.php:90-93`)، و`EntityController::resolveModel` يبحث بـ`getRouteKeyName` (`:310-322`). لكن الرابط المولّد `/manuscripts/{$m->id}/edit` (`AdminDashboardController.php:183`) يمرّر UUID ⇒ لن يُطابق. (اختبارات المتصفح تستخدم slug صراحة: `tests/Browser/ManuscriptInspectionTest.php`).

### 6.3 كشف عام لمخطوطات غير منشورة
- `sandbox` عامة بلا `auth` (`routes/web.php:247`) وبلا `Gate::authorize` (`ManuscriptController.php:68-84`)، وتُحمّل `children` كاملة.
- `reader.show` عامة (`routes/web.php:225`) وتُحلّ المخطوطة بالـ slug بلا فحص `status`/`is_restricted` (`ReaderController.php:35,222-229`)، مع أن `AiAccessService` يفرض هذا الفحص على مسارات AI فقط (`AiAccessService.php:96-126`).

### 6.4 `TopicController` يحمّل علاقات غير موجودة
`TopicController::getRelations()` يضم `videos`, `audios`, `manuscripts` (`:21`)، لكن `Topic` يعرّف `books()` فقط (`app/Models/Topic.php:50-53`) ⇒ `topics.show` سيرمي `RelationNotFoundException`. هذا مستهلك `manuscripts` معطوب.

### 6.5 تعارض FQCN/alias في `activities`
`EntityManagerService` و`SyncManuscriptsData` يكتبان `entity_type = App\Models\Manuscript` (`:93` و`:97`)، بينما `EntityAuditObserver` يكتب `manuscript` (`:85`). النتيجة سجلات نشاط بنوعين مختلفين لنفس الكيان، وتصنيف الواجهة يعتمد `class_basename` (`AdminDashboardController.php:65`) فيُظهر `manuscript` في الحالتين لكن الاستعلامات المبنية على alias تفشل في التقاط FQCN.

### 6.6 كود ميت/غير موصول
- `App\Http\Controllers\Api\AiChatController` — لا مسار يشير إليه؛ المسارات تستخدم `EntityAi\Http\Controllers\AiChatController` (`routes/web.php:111-116`).
- `EntityQueryService` — صفر مستدعين (`grep` = 0).
- `EntityController::bulkDestroy/restore/forceDelete` — دوال بلا مسارات `manuscripts.*`.
- `EditorTestController` — بيانات وهمية فقط (`:42-48`).

### 6.7 حذف مزدوج للعقد
`Entity::booted()` يسجّل `deleting` يحذف `nodes()` (`app/Models/Entity.php:62-68`)، و`EntityContentObserver::deleted` يفعل الشيء نفسه (`:12-20`)، والاثنان مسجّلان لـ`Manuscript` (`AppServiceProvider.php:203-218`). النتيجة استدعاء حذف العقد مرتين (ناعم ثم على المحذوفة). لا يمس `book_id`.

### 6.8 `book_id` قابل للكتابة ضمنياً عبر API
`Api\ManuscriptController::store/update` يستخدم `$request->all()`، و`EntityManagerService::create/update` يمرّره إلى `create()/update()` حيث `book_id` في `fillable`. لا تحقق `exists:books,id`، ولا أي قراءة لاحقة. هذا يعني أن الحقل «موجود للكتابة» لكنه «غير مقروء» — أخطر من كونه ميتاً بالكامل.

---

## 7. أسئلة الدستور المتعلقة بـM5 — إجابات قاطعة

| السؤال | الجواب | الدليل |
|---|---|---|
| هل يوجد `$book->manuscripts()` / `Book::manuscripts()`؟ | **لا** | `Book.php:20-52`؛ grep = 0؛ git log = 0 |
| هل يوجد `$manuscript->book()`؟ | **لا** | `Manuscript.php` بلا `book()`؛ grep = 0؛ git log = 0 |
| هل `book_id` مقروء/مفلتر/محمّل؟ | **لا** | grep في كل النطاق = 0؛ `with('book')` = 0 |
| هل `book_id` يُكتب؟ | **ضمنياً عبر API فقط** | `Api/ManuscriptController.php:37,61` + `fillable:35` |
| حذف Book ناعم | يترك `book_id` معلّقاً | `Entity.php:31,62-68` |
| حذف Book قسري | `SET NULL` | migration `:28` |
| cascade/orphan في التطبيق؟ | **غير موجود** | لا observer/service ي iterates manuscripts |
| اختبار يغطي الحالة؟ | **غير موجود** | grep tests = 0؛ الاختبار الموجود يخص `content_nodes` |
| هل `manuscript` مستخدم في `content_nodes`؟ | **نعم** | `Entity::nodes()` + CHECK `:89` |
| هل `manuscript` مستخدم في `versions`؟ | **نعم** | `MediaManagerService.php:131` + CHECK `:58` |
| هل `manuscript` مستخدم في `activities`؟ | **نعم لكن متعارض** | alias في Observer، FQCN في Manager/Sync |
| هل `manuscript` مستخدم في `knowledge_links`؟ | **لا مستهلك** | grep = 0؛ القيد موجود `:52-53` |

---

## 8. الملفات

- `docs/كشف-Manuscript/consumers.csv` — 69 صفاً × 10 أعمدة.
- `docs/كشف-Manuscript/agents/M5/report.md` — هذا التقرير.

## 9. حدود العمل

- لم أُحلّل `Book`/`Audio`/`Video`/`ContentNode` ككشوف مستقلة؛ ذُكرت كأطراف/جداول فقط.
- لم أُعدّل أي ملف في المشروع أو المستودعات.
- «أول ظهور» محدود بتاريخ `postgre.git` الذي يبدأ عند `5563536` (2026-10-04)؛ ما قبل ذلك خارج هذا المستودع.
- لم أشغّل التطبيق أو الاختبارات؛ كل الأحكام من الكود والـ migrations وتاريخ Git.

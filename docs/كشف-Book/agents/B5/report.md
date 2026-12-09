# تقرير الوكيل B5 — مستهلكو `Book`

> النطاق: كل ما يعتمد على `App\Models\Book` في المتحكمات، الخدمات، السياسات/البوابات، المراقبين، الأوامر، أدوات AI، المسارات، والمستهلكين الآخرين.
> المصدر: `/home/z/Documents/0-project/EntityAdapter` — فرع `EntityAdapter`، HEAD `1d8e483` (مطابق لـ `postgre` / `refs/heads/EntityAdapter` في `refs.json`).
> التسليم: `docs/كشف-Book/consumers.csv` + هذا التقرير. **لم يُعدَّل أي ملف كود.**

---

## 0. المنهج والأدلة

أوامر البحث المستخدمة (كلها للقراءة فقط):

```bash
git grep -n "Book" -- app/Http/Controllers app/Services app/Policies app/Providers \
  app/Observers app/Console app/Ai routes
git grep -in "book" -- app/Policies app/Gates app/Observers app/Providers routes \
  app/Services/EntityContentService.php app/Services/EntityQueryService.php
git grep -n "getMorphedModel\|morphMap\|getMorphClass\|modelClass()" -- app routes
ls app/Gates app/Observers app/Policies
php artisan route:list --json   # ثم تصفية book/books
git -C /tmp/opencode/book-scope/postgre.git log -S '<symbol>' --all \
  --format='%h|%ad|%s' --date=short --reverse
```

ملاحظة تاريخية: تاريخ `postgre` يبدأ بـ commit تأسيسي واحد `5563536` (2026-10-04) يحمل معظم الشيفرة دفعة واحدة؛ لذلك «أول ظهور» للمعظم = هذا الـcommit، وليس أول ظهور مطلقاً. للتحقق من أسبقية أقدم راجع `zaidd` (مثال: `Route::resource('books'` و`'book' => Book::class` موجودان منذ `4434edf` بتاريخ 2025-12-26).

### جدول الملخص

| البند | العدد |
|---|---|
| صفوف `consumers.csv` | **120** |
| مستهلكون غير مسارات (ملفات/رموز) | **46** |
| أسطر مسارات HTTP | **20** |
| ملفات متأثرة (بلا تكرار) | **47** (45 كود + `routes/web.php` + `routes/api.php`) |
| مسارات `Book` الفعلية | **20** |
| قراءة | 46 |
| كتابة | 37 |
| تفويض (سياسة/مراقب/تحقق/تحويل نوع) | 12 |
| عرض (Inertia/JSON props) | 2 |
| تسجيل morph | 2 |
| توجيه HTTP | 20 |
| ذكر بلا استهلاك فعلي | 1 (`AssetPagination.php:26` تعليق) |

توزيع `first_seen`:

| الـcommit | التاريخ | عدد الصفوف |
|---|---|---|
| `5563536` | 2026-10-04 | 88 |
| `545327f` | 2026-10-13 | 6 |
| `91af14f` | 2026-10-13 | 1 |
| `2f40a1d` | 2026-11-27 | 23 |
| `e63b72d` | 2026-11-28 | 2 |

### أهم 5 اكتشافات

1. **كل كتابة CRUD على جدول `books` تمر عبر خدمتين مركزيتين**: `MediaManagerService` (web) و`EntityManagerService` (API) — لا `$book->save()` في أي متحكم، و`BookController::persistModel` يثبّت `type='book'` قبل التفويض.
2. **20 مساراً فعلياً فقط**: دوال `restore`/`forceDelete`/`bulkDestroy`/`toggle` موجودة في `EntityController` لكن بلا مسارات لـ`books`، و`DashboardStatsService.php:131` يبني رابط استعادة `/books/{id}/restore` غير موجود.
3. **ازدواج morph**: 5 مواضع تكتب alias عبر `getMorphClass()`، و`EntityManagerService.php:64,93` يكتب FQCN عبر `get_class()` في نفس الأعمدة البوليمورفية.
4. **7 خرائط type→class متوازية**: `morphMap` + `EntityType::modelClass()` + `EntityResolver::ALIASES` + `match` في كل أداة AI + `AiChatController` + `RunEntityCatalogingJob` — خطر انحراف عند أي إضافة.
5. **لا يوجد مستهلك بنيوي خاص بـ`Book`**: لا Observer ولا Policy ولا `app/Gates` مخصّصة؛ كلها عامة، و`Book::flushEventListeners()` يُنفَّذ قبل تسجيل 4 مراقبين عامين.

---

## 1. أين يُكتب `Book` (37 صفاً)

مبدأ عام مؤكَّد بالكود: **لا يوجد `$book->save()` مباشر في أي متحكم**. كل كتابة HTTP تُفوَّض إلى `MediaManagerService` أو `EntityManagerService`.

| المسار/الطبقة | العملية | الدليل |
|---|---|---|
| `BookController` (web) | `store`/`update`: يثبّت `type='book'` ثم `createMedia`/`updateMedia` | `app/Http/Controllers/BookController.php:57-70` |
| `MediaManagerService` | `createMedia`: `EntityManagerService::create` + `authors()->sync` + `versions()->create` | `app/Services/MediaManagerService.php:29-50` |
| `MediaManagerService` | `updateMedia`: `update` + `authors()->sync` + تحديث/إنشاء النسخة | `app/Services/MediaManagerService.php:52-80` |
| `MediaManagerService` | كتابة `versions.versionable_type` عبر `getMorphClass()` = `book` | `app/Services/MediaManagerService.php:127-141` |
| `Api\BookController` | `store`/`update`/`destroy` عبر `EntityManagerService` | `app/Http/Controllers/Api/BookController.php:35-79` |
| `EntityController::destroy` | `EntityManagerService::delete` (soft delete + سجل `Deletion`) | `app/Http/Controllers/EntityController.php:485-500` → `EntityManagerService.php:60-71` |
| `EntityManagerService` | يختار `Book::class` من `'book'`، ويكتب `Deletion`/`Activity` بـ`get_class()` | `app/Services/EntityManagerService.php:60-98,145-154` |
| `BookContentService` | `addChild` ينشئ `ContentNode`؛ `updateOrder` يعدّل `order/parent_id` | `app/Services/BookContentService.php:13-30,76-86` |
| `Api\BookContentOrderController` | `reorder` → `updateOrder($book, items)` | `app/Http/Controllers/Api/BookContentOrderController.php:24-35` |
| `UpdateEntityStatusTool` (AI) | تغيير `status` بعد موافقة بشرية + `AiAuditService` | `app/Ai/Tools/UpdateEntityStatusTool.php:55-95` |
| `CollectionController` / `SeriesController` | `attachEntity` يقبل `entity_type=book` ويحوّله إلى `Book::class` | `app/Http/Controllers/CollectionController.php:73-77`؛ `SeriesController.php:41-45` |
| `SeedRealisticData` | `truncate` ثم `create` ثم بذر `ContentNode` ثم كتاب محذوف | `app/Console/Commands/SeedRealisticData.php:98,344,503,773` |
| `SyncStorage` | `Book::create` من md/pdf ثم تحويل Markdown إلى nodes | `app/Console/Commands/SyncStorage.php:147-171,256-289` |
| `ReadingPositionService` / `AiConversationService` | كتابة `entity_type='book'` في جداول polymorphic | `app/Services/ReadingPositionService.php:31-35`؛ `AiConversationService.php:33-40` |

### أدلة إضافية (≥3)
1. `git grep -n -- "->save()" -- app/Http/Controllers` لا يُظهر أي حفظ على متغيّر `$book`؛ الحفظ الفعلي داخل الخدمات (`MediaManagerService.php:37,59`). الاستثناء الوحيد المحتمل هو `EntityController::persistModel` العام (`EntityController.php:301-305`) وهو **مُتجاوَز** في `BookController::persistModel` (`BookController.php:57`).
2. `BookController.php:60` هو الموضع الوحيد في متحكم web الذي يكتب `type='book'` يدوياً.
3. `Api/BookController.php:38` يكرر نفس التثبيت في مسار API.
4. `EntityController.php:519` (`bulkDestroy`) يكتب حذفاً جماعياً لكن **لا مسار** يوصله لـ`books` (انظر §4).

---

## 2. أين يُقرأ `Book` (46 صفاً)

| المستهلك | العملية | الدليل |
|---|---|---|
| `BookController` (web) | `index/show/edit` + علاقات `tags,categories,authors,versions.publisher,comments.user` | `BookController.php:21,28,33` |
| `EntityController` | `index/show/edit/update` عبر `resolveModel` | `EntityController.php:211-248,310-390,422-469` |
| `Api\BookController` | `index` (paginate) و`show` (load tags/categories/comments) | `Api/BookController.php:24-30,51-54` |
| `BookContentController` | reader: `nodes()->where(id)` + `getHierarchy` + عرض `id,title,slug,author` | `BookContentController.php:25-53` |
| `Api\BookExportController` | `exportBook`: `nodes()->orderBy('order')` ثم md/pdf/docx | `Api/BookExportController.php:19-23` |
| `GlobalSearchController` | بحث بالعنوان (5 نتائج) | `GlobalSearchController.php:29` |
| `AdminDashboardController` | جدول الكتب (فلترة title/author/isbn) + `studioBooks` | `AdminDashboardController.php:90-108,408-420,500` |
| `DashboardStatsService` | إجماليات، حالات، قمع النشر، سلة المحذوفات | `DashboardStatsService.php:44-83,123-135` |
| `UnifiedEditorController` | `resume` fallback: `Book::first()` + resolve عبر `EntityType` | `UnifiedEditorController.php:356-360,416,425` |
| `ReaderController` | type=`book` → `Book` عبر `EntityType::modelClass()` و`getMorphedModel` | `ReaderController.php:133,208,227` |
| `EntityQueryService` | تجميع نتائج كل الكيانات + `resolveEntityClass('book')` | `EntityQueryService.php:138-158` |
| `AiAccessService` | `scopeVisibleNodes` via `whereHasMorph(Book)` + فلاتر `status/is_restricted` | `AiAccessService.php:105-145` |
| أدوات AI (5 قراءة + أداة كتابة) | قراءة تفاصيل/بحث/عقد/دلالي/تصنيفات + تغيير حالة | `GetEntityDetailsTool.php:36-58`؛ `SearchArchiveEntitiesTool.php:38-65`؛ `ReadContentNodeTool.php:47-69`؛ `SemanticArchiveSearchTool.php:40-56`؛ `SearchArchiveTaxonomyTool.php:54-134`؛ `UpdateEntityStatusTool.php:55-95` |
| `AiIndexArchiveCommand` | فهرسة الكتب دلالياً | `AiIndexArchiveCommand.php:30-65` |
| `RunEntityCatalogingJob` | resolve الكيان قبل الفهرسة | `Jobs/Ai/RunEntityCatalogingJob.php:70-78` |

### أدلة إضافية (≥3)
1. `BookController.php:28` يقرأ 5 علاقات ثقيلة في كل `index/show` — أي استعلام واحد لكل كتاب.
2. `EntityController.php:374-387` يقرأ «siblings» بنفس `code` ويحمّل `versions.publisher` لأي كيان غير `Manuscript`، ومنها `Book`.
3. `DashboardStatsService.php:70` يستدعي `statusCounts(Book::class,'books')` الذي يفحص وجود عمود `status` قبل التجميع.
4. `EntityContentService.php:291` يقرأ `class_basename($entity)==='Book'` لتقرير دعم التسلسل الهرمي.

---

## 3. morphMap والاسم البوليمورفي `book`

### التسجيل
- التسجيل الوحيد الرسمي: `Relation::morphMap(['book' => Book::class, ...])` في `app/Providers/AppServiceProvider.php:164-191` (السطر 167).
- إضافة نموذجية: `ContentNode` يطبّع `entity_type` عكسياً من `morphMap` (`app/Models/ContentNode.php:80-88`) ويكتب `entity_type='book'` في `setBookIdAttribute` (`ContentNode.php:144`).

### كتّاب الـalias `book` في أعمدة `*_type`

| العمود | الكاتب | الدليل |
|---|---|---|
| `versions.versionable_type` | `$entity->getMorphClass()` | `MediaManagerService.php:131` |
| `activities.entity_type` | `$entity->getMorphClass()` | `EntityAuditObserver.php:74,86` |
| `content_nodes.entity_type` | `morphMany` + mutator التطبيع | `Entity.php:74-76`؛ `ContentNode.php:80-88,144` |
| `reading_positions.entity_type` | `getMorphClass()` | `ReadingPositionService.php:18,31` |
| `conversations.entity_type` | `getMorphClass()` | `AiConversationService.php:37` |
| `deletions.entity_type` | **`get_class()` = FQCN** (ليس alias) | `EntityManagerService.php:64` |
| `activities.entity_type` (مسار الخدمة) | **`get_class()` = FQCN** | `EntityManagerService.php:93` |
| بذور/اختبارات | نص `'book'` مباشرة | `SeedRealisticData.php:785`؛ `database/factories/*Factory.php` (B3) |

### قارئو الـalias `book`

| القارئ | العملية | الدليل |
|---|---|---|
| `ReaderController::savePosition` | `Relation::getMorphedModel('book') → Book` | `ReaderController.php:133` |
| `CollectionController::attachEntity` | تحقق `in:book,...` ثم `getMorphedModel` | `CollectionController.php:69-74` |
| `SeriesController::attachEntity` | نفس النمط | `SeriesController.php:37-42` |
| `EntityResolver` (AI) | `ALIASES['book']` + `Relation::getMorphedModel` | `Ai/Adapters/EntityResolver.php:19-25,83` |
| `ReadContentNodeTool` | `where entity_type = getMorphClass()` | `ReadContentNodeTool.php:67` |
| `AiChatController` | يقبل `'book'` أو `Book::class` | `Api/AiChatController.php:212,233` |
| `RunEntityCatalogingJob` | يقبل الاثنين | `Jobs/Ai/RunEntityCatalogingJob.php:72` |

### ملاحظة اتساق (مهمة)
يوجد **مساران متوازيان** للاسم: `getMorphClass()` (alias) في سبعة كتّاب (`MediaManagerService`, `EntityAuditObserver`, `ReadingPositionService`, `AiConversationService`, `AiAuditService`, `ActivityAuditRecorder`, `AiIndexArchiveCommand`)، و`get_class()` (FQCN) في `EntityManagerService.php:64,93`. قيود المخطط في `content_nodes`/`versions` تفرض alias فقط (`database/migrations/2026_01_01_000030_create_content_nodes_table.php:89`؛ `..._000024_create_versions_table.php:58`)، لكن `activities`/`deletions` قد تقبل الاثنين. يلزم تأكيد B3 قبل اعتبار ذلك خللاً.

---

## 4. المسارات الفعلية `books.*` (20 مساراً)

مستخرجة من `php artisan route:list --json` ومطابَقة مع `routes/*.php`.

### web (`routes/web.php`, داخل `auth`+`active`)

| Method | URI | Name | Action | المصدر |
|---|---|---|---|---|
| GET/HEAD | `/books` | `books.index` | `BookController@index` | `web.php:144` |
| GET/HEAD | `/books/create` | `books.create` | `BookController@create` | `web.php:144` |
| POST | `/books` | `books.store` | `BookController@store` | `web.php:144` |
| GET/HEAD | `/books/{book}` | `books.show` | `BookController@show` | `web.php:144` |
| GET/HEAD | `/books/{book}/edit` | `books.edit` | `BookController@edit` | `web.php:144` |
| PUT/PATCH | `/books/{book}` | `books.update` | `BookController@update` | `web.php:144` |
| DELETE | `/books/{book}` | `books.destroy` | `BookController@destroy` | `web.php:144` |
| GET/HEAD | `/books/{book}/editor/{child}` | `books.editor` | `BookController@editor` (عبر `HasEditor`) | `web.php:145` |
| GET/HEAD | `/books/{book}/reader/{child?}` | `books.reader` | `BookContentController@show` | `web.php:146` |
| GET/HEAD | `/book-contents/{child}` | `book-contents.show` | `BookContentController@getChildContent` | `web.php:147` |
| POST | `/api/book-children/{id}/save` | `api.book-children.save` | `BookContentController@updateValidation` | `web.php:98` |
| POST | `/api/book-children/{id}/restore/{version?}` | `api.book-children.restore` | `BookContentController@restoreVersion` | `web.php:99` |

### API (`routes/api.php`, داخل `auth:sanctum`, prefix `api.`)

| Method | URI | Name | Action | المصدر |
|---|---|---|---|---|
| GET/HEAD | `/api/books` | `api.books.index` | `Api\BookController@index` | `api.php:24` |
| POST | `/api/books` | `api.books.store` | `Api\BookController@store` | `api.php:24` |
| GET/HEAD | `/api/books/{book}` | `api.books.show` | `Api\BookController@show` | `api.php:24` |
| PUT/PATCH | `/api/books/{book}` | `api.books.update` | `Api\BookController@update` | `api.php:24` |
| DELETE | `/api/books/{book}` | `api.books.destroy` | `Api\BookController@destroy` | `api.php:24` |
| POST | `/api/books/{book}/contents/reorder` | `api.books.contents.reorder` | `Api\BookContentOrderController@update` | `api.php:41` |
| GET/HEAD | `/api/books/{book}/export/{format}` | `api.books.export` | `Api\BookExportController@exportBook` | `api.php:44` |
| GET/HEAD | `/api/book-children/{child}/export/{format}` | `api.book-children.export` | `Api\BookExportController@exportChild` | `api.php:45` |

### مسارات عامة تستقبل `type=book` (ليست `books.*` لكنها تصل إلى `Book`)

| Method | URI | المتحكم/المعالج | الدليل |
|---|---|---|---|
| GET | `/studio/{type}/{slug}/{childId?}` | `UnifiedEditorController@show` | `web.php:90` |
| POST | `/studio/{type}/{slug}/{childId?}/save` | `UnifiedEditorController@save` | `web.php:91` |
| POST | `/studio/{type}/{slug}/nodes` | `ContentNodeController@store` | `web.php:93` |
| GET | `/studio/resume` | `UnifiedEditorController@resume` (`Book::first`) | `web.php:89` |
| GET | `/reader/{type}/{slug}/{childId?}` | `ReaderController@show` | `web.php:225` |
| GET | `/reader/{type}/{slug}/search` | `ReaderController@search` | `web.php:214` |
| POST | `/api/reader/position` | `ReaderController@savePosition` | `web.php:216` |
| POST | `/collections/{collection}/entities` | `CollectionController@attachEntity` | `web.php:196` |
| POST | `/series/{series}/entities` | `SeriesController@attachEntity` | `web.php:193` |

### ملاحظات على المسارات
1. `Route::resource('books')` لا يولّد `restore`/`forceDelete`/`bulkDestroy`/`toggle`، مع أن الدوال موجودة في `EntityController.php:505-581`. لا مسار لها في `routes/*` (تحقق: `git grep -n "books/bulk-destroy\|books/{book}/restore\|books.*toggle" -- routes` = فارغ).
2. `DashboardStatsService.php:131` يبني `restore_url = "/books/{$item->id}/restore"` — **رابط ميت** (لا مسار مطابق).
3. تصفية `route:list` بكلمة `book` تُرجع 28 صفاً؛ منها 8 لـ`Booker` (نموذج مختلف)، فتبقى **20** لـ`Book`.
4. مسار `books.editor` يشير إلى `BookController@editor` وهي غير معرّفة في الصنف صراحةً بل في `Traits\HasEditor` (`app/Http/Controllers/Traits/HasEditor.php:15`).
5. طبقات الحماية: مسارات `books.*` داخل `auth`+`active` فقط (`web.php:76,144-147`)؛ مسارات `api.book-children.*` داخل `role:transcriber,editor,chief_editor,super_admin` مع `prefix('api')` (`web.php:87,97-99`)؛ مسارات `api.books.*` داخل `auth:sanctum` (`api.php:22`).

---

## 5. التفويض والمراقبون (ما وُجد وما لم يوجد)

### وُجد
| العنصر | التفصيل | الدليل |
|---|---|---|
| ربط السياسة | `Gate::policy(Book::class, EntityPolicy::class)` | `AppServiceProvider.php:58` |
| سياسة عامة | `EntityPolicy`: `viewAny/view/create/update/delete/restore/forceDelete/publish` | `app/Policies/EntityPolicy.php:15-70` |
| بوابة المدير العام | `Gate::before` يمنح super admin كل شيء عدا سجلات التدقيق | `AppServiceProvider.php:49-55` |
| بوابات RBAC عامة | `browse_catalog`, `stream_media`, `publish_entity`, … (14 بوابة) — غير خاصة بـBook | `AppServiceProvider.php:91-158` |
| مراقبون مسجّلون على `Book` | Lifecycle + Audit + Cache + Content (4 عامة) | `AppServiceProvider.php:206-219` |
| فحص صلاحيات AI | `Gate::allows('view'/'update'/'publish', $entity)` | `AiAccessService.php:42,80,89` |
| تصفير المستمعين | `Book::flushEventListeners()` قبل إعادة التسجيل | `AppServiceProvider.php:75` |

### غير موجود (بدليل)
| النوع | النتيجة | الدليل |
|---|---|---|
| `Observer` خاص بـ`Book` | **غير موجود** | `ls app/Observers` = 5 ملفات عامة (`ContentNodeObserver`, `EntityAuditObserver`, `EntityCacheObserver`, `EntityContentObserver`, `EntityLifecycleObserver`)؛ `git grep -n "class Book.*Observer" -- app` = فارغ |
| `Policy` خاصة بـ`Book` | **غير موجود** | `ls app/Policies` = `EntityPolicy.php` فقط |
| مجلد `app/Gates` | **غير موجود** | `ls app/Gates` → `No such file or directory` |
| `Event`/`Listener` خاص بـ`Book` | **غير موجود** | `git grep -n -i "book" -- app/Listeners` = فارغ |
| استهلاك فعلي في `AssetPagination` | **غير موجود** (تعليق فقط) | `app/Services/AssetPagination.php:26` |

### ملاحظات
- `EntityAuditObserver.php:6` يستورد `Book` لكنه لا يستخدمه؛ الكود يعمل عبر `getMorphClass()` (`:86`).
- `ReaderController.php:6` يستورد `Book` بلا استخدام؛ الاعتماد الفعلي عبر `EntityType::modelClass()`.
- `Book::flushEventListeners()` يُنفَّذ قبل `registerObservers()`؛ أي مستمع مسجّل من حزمة/مزوّد آخر على `Book` سيُزال. يحتاج تأكيد النية من B1/B2.

---

## 6. أدوات AI والأوامر

| الأداة/الأمر | الاستهلاك | الدليل |
|---|---|---|
| `GetEntityDetailsTool` | قراءة تفاصيل + TOC + `topics` + `isbn` | `app/Ai/Tools/GetEntityDetailsTool.php:36-58,70-74,134-135` |
| `SearchArchiveEntitiesTool` | بحث title/description/isbn | `SearchArchiveEntitiesTool.php:38-65` |
| `ReadContentNodeTool` | قراءة عقدة عبر `entity_type='book'` | `ReadContentNodeTool.php:47-69` |
| `SemanticArchiveSearchTool` | تقييد البحث بكيان book | `SemanticArchiveSearchTool.php:40-56` |
| `SearchArchiveTaxonomyTool` | `author->books()` و`item->books()` | `SearchArchiveTaxonomyTool.php:61-134` |
| `UpdateEntityStatusTool` | كتابة `status` بموافقة بشرية | `UpdateEntityStatusTool.php:55-95` |
| `EntityResolver` | alias `book` → `Book` | `Ai/Adapters/EntityResolver.php:19-25,83` |
| `RunEntityCatalogingJob` | resolve قبل الفهرسة | `Jobs/Ai/RunEntityCatalogingJob.php:70-78` |
| `ai:index-archive` | فهرسة دلالية | `AiIndexArchiveCommand.php:30-65` |
| `storage:sync` | إنشاء كتب من الملفات + Markdown→nodes | `SyncStorage.php:145-171,256-289` |
| `db:seed-realistic` | بذر/تصفير كتب وعقد | `SeedRealisticData.php:98,344,503,773,785` |

> **ممر غير مباشر:** `SystemController` يسمح بتشغيل `storage:sync` و`project:seed-realistic` عبر `POST /api/system/run-command` (`app/Http/Controllers/SystemController.php:31-32,79`؛ `web.php:129`)، أي أن super_admin يستطيع تحفيز كتابة `Book` عبر HTTP دون أن يذكر `Book` في المتحكم.

---

## 7. ما لم يُفهم / فجوات مفتوحة

1. **سبب `Book::flushEventListeners()`** قبل تسجيل المراقبين (`AppServiceProvider.php:75`) غير موثّق؛ قد يكون لتفادي تكرار من `boot` سابق أو لحزمة خارجية. لم أجد تعليقاً يفسّره.
2. **ازدواجية كتابة النوع**: `getMorphClass()` مقابل `get_class()` في `EntityManagerService.php:64,93`. هل `activities.entity_type`/`deletions.entity_type` يخزنان `book` أم `App\Models\Book`؟ يحدده B3 من المخطط والبيانات.
3. **رابط الاستعادة الميت**: `DashboardStatsService.php:131` يبني `/books/{id}/restore` بلا مسار. هل الواجهة تستخدمه فعلاً (B6)؟
4. **`bulkDestroy/restore/forceDelete/toggle`** موجودة في `EntityController` لكن بلا مسارات لـ`books`؛ هل تُستخدم عبر `SystemController` أو مباشرة؟ لم أجد مستدعياً.
5. **خرائط النوع المتعددة**: `morphMap` + `EntityType::modelClass()` + `EntityResolver::ALIASES` + `match` داخل كل أداة AI + `AiChatController` + `RunEntityCatalogingJob`. أي إضافة نوع جديد تتطلب تعديل 6+ مواضع؛ خطر انحراف مؤكد.
6. **`EntityAuditObserver`/`ReaderController`**: استيراد `Book` غير مستخدم — هل كان هناك كود محذوف يعتمد عليه؟
7. **مفتاح ربط المسار `{book}`**: هل هو `id` أم `slug`؟ يحدده `Book::getRouteKeyName()` (نموذج — B1/B4). أثّر على `EntityController::resolveModel` لكن لم أحلله.
8. **`EntityContentService`**: يشتق النوع بـ`strtolower(class_basename($entity))` لا بـ`getMorphClass()` (`:66`)؛ يتطابق حالياً مع alias لكنه هشّ لو تغيّر الاسم.
9. **`EditorTestController`**: يستخدم `mode='book'` مع كائن وهمي `(object)` وليس `Book` — استُثني من العدّ.
10. **علاقات `books()`**: `TaxonomyRelationships.php:18-20` يعرّف `morphedByMany(Book::class,'entity',...)` ويستهلكه `SearchArchiveTaxonomyTool`؛ التفصيل العلائقي ملك B4.

---

## 8. حدود مع الوكلاء الآخرين

| الموضوع | الوكيل المالك | ما فعلته هنا |
|---|---|---|
| تاريخ `Book.php` والـblobs | B1 | اقتصرت على `first_seen` للمستهلكين |
| `Entity.php` والسمات | B2 | ذكرت فقط `Entity::nodes()` كمصدر `morphMany` |
| المخطط/الأعمدة/القيود | B3 | أشرت إلى الأعمدة `*_type` والقيود كأدلة، بلا تحليل مخطط |
| العلاقات | B4 | أشرت إلى `books()`/`nodes()` كأطراف، بلا جدول علاقات |
| الواجهة والاختبارات | B6 | لم أفتح `resources/js` ولا `tests` |

# واجهة `Book` — كشف `resources/js/Pages/Books/**`

> الوكيل **B6**. المصدر: مساحة العمل `/home/z/Documents/0-project/EntityAdapter`. كل ادعاء مرفق بـ`path:line`. لم يُعدَّل أي ملف برمجي.
> نطاق هذا الملف: صفحات `Books` ومكوّناتها التابعة، مع ذكر الأسطح المحيطة التي تعرض `Book` بمقدار الارتباط فقط.

---

## 1. جدول الصفحات والمكوّنات

| # | الملف | مكوّن Inertia | route/URL | props الواردة | يعرض | يرسل | الدليل |
|---|---|---|---|---|---|---|---|
| 1 | `resources/js/Pages/Books/Index.vue` | `Books/Index` | `books.index` → `GET /books` | `books` (paginator)، `filters`، `categories`، `tags` | جدول كتب: `formatted_serial_number`، `title`، `slug`، `authors[].name`، `isbn`، `description`، `tags[].name`، `created_at` | لا يرسل نموذجاً؛ يرسل طلب تصفية عبر `router.get(route('books.index'), {search, category, tag})` | `Index.vue:349-354`، `Index.vue:166`، `Index.vue:356-366`، `Index.vue:390-399` |
| 2 | `resources/js/Pages/Books/Create.vue` | `Books/Create` | `books.create` → `GET /books/create`؛ الإرسال `books.store` → `POST /books` | `authors`، `publishers`، `categories` (الأخير غير مستخدم) | عنوان، مؤلفون، ناشر، ISBN، صفحات، سنة نشر، طبعة، وصف، غلاف، ملف PDF | `title, author_ids[], publisher_id, isbn, pages, published_year, edition_number, description, cover, file` | `Create.vue:9-30`، `Create.vue:71-116`، `Create.vue:140-195`، `Create.vue:218-269` |
| 3 | `resources/js/Pages/Books/Edit.vue` | `Books/Edit` | `books.edit` → `GET /books/{book}/edit`؛ الإرسال `books.update` → `POST /books/{book}` مع `_method=PUT` | `book`، `authors`، `publishers`، `categories` (الأخير غير مستخدم) | نفس حقول Create، والقيم الأولية تُقرأ من `book.versions[0]` للحقول الطباعية | نفس حقول Create + `_method: 'PUT'` | `Edit.vue:9-35`، `Edit.vue:17-31`، `Edit.vue:122-199` |
| 4 | `resources/js/Pages/Books/Show.vue` | `Books/Show` | `books.show` → `GET /books/{book}` | `book`، `first_content_slug` | غلاف، `title`، `authors`، سنة/صفحات من `versions[0]`، `description`، `categories`، `tags`، ملف PDF، ISBN/ناشر/تواريخ، `comments` | لا يرسل؛ روابط إلى reader/studio/edit | `Show.vue:11-14`، `Show.vue:104`، `Show.vue:122-139`، `Show.vue:248-278`، `Show.vue:350-358` |
| 5 | `resources/js/Pages/Books/Reader/Index.vue` | `Books/Reader/Index` | `books.reader` → `GET /books/{book}/reader/{child?}` | `book`، `initialHierarchy`، `initialContent`، `childId` | شريط فهرس هرمي، محتوى الفصل عبر `content_blocks`، prev/next، بحث في الفهرس | لا يرسل نموذجاً؛ يستدعي API جلب الفصل | `Reader/Index.vue:345-350`، `Reader/Index.vue:216-220`، `Reader/Index.vue:388-403` |
| 6 | `resources/js/Pages/Books/Reader/TreeItem.vue` | — (تابع) | `books.reader` | `item`، `allItems`، `selectedId`، `level` | عنصر شجرة + أطفال متداخلون، سحب وإفلات | `POST api.books.contents.reorder` بعد الإفلات | `Reader/TreeItem.vue:54-67`، `TreeItem.vue:117-125`، `TreeItem.vue:198-215` |
| 7 | `resources/js/Pages/Books/Editor/EditorContainer.vue` | — (غير مستخدم) | — | `title`، `type`، `initialContent` | Placeholder نصي فقط | `close` فقط | `Editor/EditorContainer.vue:1-25` |
| 8 | `resources/js/Pages/Books/Editor/Extensions/ScholarlyFootnote.js` | — (غير مستخدم) | — | — | تعريف TipTap فارغ بلا سلوك | — | `Editor/Extensions/ScholarlyFootnote.js:1-5` |

**ملاحظة:** لا توجد صفحة `Books/Editor` فعلية. المحرر المستخدم من `Show.vue` و`Reader/Index.vue` هو `Technologies/Studio/StudioLayout` أو `Technologies/Editor/Core/TiptapEditor.vue`، لا `Books/Editor/EditorContainer.vue`. الدليل: `Show.vue:164` (studio.show)، `Reader/Index.vue:42` (studio.show)، `Reader/Index.vue:343` (TiptapEditor)، و`EditorContainer.vue:5-14` يعلن نفسه Placeholder.

---

## 2. الحقول المعروضة والمُرسلة

### 2.1 حقول `Book` المباشرة

| الحقل | Index | Create | Edit | Show | Reader | الدليل |
|---|---|---|---|---|---|---|
| `title` | نعم | نعم | نعم | نعم | نعم | `Index.vue:182`، `Create.vue:56`، `Edit.vue:20`، `Show.vue:85`، `Reader/Index.vue:30` |
| `slug` | نعم (عمود) | لا | يُستخدم في route | يُستخدم في route | يُستخدم في route | `Index.vue:193`، `Edit.vue:34`، `Show.vue:145` |
| `author` | لا (تعرض `authors[]`) | لا (`author_ids[]`) | لا (`author_ids[]`) | لا (تعرض `authors[]`) | يُمرَّر في props فقط | `Index.vue:201-210`، `Show.vue:104`، `BookContentController.php:42` |
| `isbn` | نعم `book.isbn` | نعم | نعم | نعم لكن من `versions[0].isbn` | لا | `Index.vue:222`، `Create.vue:148`، `Show.vue:350` |
| `description` | نعم (عمود مخفي افتراضياً) | نعم | نعم | نعم | لا | `Index.vue:233/362`، `Create.vue:205`، `Show.vue:236` |
| `cover_path` | لا | يُرسل `cover` | يُرسل `cover` | نعم مع fallback `versions[0]` | لا | `Show.vue:37-38`، `Create.vue:230`، `Edit.vue:234` |
| `file_path` | لا | يُرسل `file` | يُرسل `file` | نعم مع fallback `versions[0]` | لا | `Show.vue:289-290`، `Create.vue:252`، `Edit.vue:255` |
| `formatted_serial_number` | نعم | — | — | نعم | — | `Index.vue:174`، `Show.vue:81` |
| `categories[]` | لا | لا (prop غير مستخدم) | لا (prop غير مستخدم) | نعم | لا | `Show.vue:248-253`، `Create.vue:12` |
| `tags[]` | نعم | لا | لا | نعم | لا | `Index.vue:242`، `Show.vue:268` |
| `comments[]` | لا | — | — | نعم (تبويب المناقشات) | لا | `Show.vue:395-416` |
| `versions[]` | لا | — | تُقرأ `versions[0]` | تُقرأ `versions[0]` بكثافة | لا | `Edit.vue:17`، `Show.vue:37/122/350` |

### 2.2 حقول `Version` التي تعرضها واجهة الكتاب

`publisher`، `isbn`، `pages`، `published_year`، `cover_path`، `file_path`. الدليل: `Show.vue:350` (isbn)، `Show.vue:358` (publisher)، `Show.vue:122` (published_year)، `Show.vue:139` (pages)، `Show.vue:37/289` (cover/file)، و`Edit.vue:22-26`.

### 2.3 حقول المحتوى (`ContentNode`) في القارئ

`id`، `title`، `type`، `content_blocks`، `metadata`، `parent_id`، `order`. الدليل: `BookContentController.php:31-37` و`BookContentController.php:43-49`، ثم `Reader/Index.vue:207` (title)، `:217` (content_blocks)، `:360` (metadata)، `TreeItem.vue:170` (parent_id)، `:172` (order).

---

## 3. المسارات وprops وربط الخلفية

| route (Ziggy) | URI | Controller/ Method | المكوّن | props المُرسلة فعلاً | الدليل |
|---|---|---|---|---|---|
| `books.index` | `GET /books` | `BookController@index` (عبر `EntityController`) | `Books/Index` | `books` (paginator)، `filters` فقط | `routes/web.php:144`، `EntityController.php:244-247` |
| `books.create` | `GET /books/create` | `BookController@create` | `Books/Create` | `authors`، `publishers`، `categories` | `EntityController.php:253-261`، `BookController.php:39-46` |
| `books.store` | `POST /books` | `BookController@store` → `persistModel` → `MediaManagerService::createMedia` | — | — | `BookController.php:57-71`، `MediaManagerService.php:29-47` |
| `books.show` | `GET /books/{book}` | `BookController@show` | `Books/Show` | `book` (مع `tags,categories,authors,versions.publisher,comments.user`)، `first_content_slug`، `siblings` | `BookController.php:28/33`، `EntityController.php:348-389` |
| `books.edit` | `GET /books/{book}/edit` | `BookController@edit` | `Books/Edit` | `book` + `authors,publishers,categories` | `EntityController.php:422-439` |
| `books.update` | `PUT/PATCH /books/{book}` | `BookController@update` → `MediaManagerService::updateMedia` | — | — | `BookController.php:57-71`، `routes/web.php:144` |
| `books.destroy` | `DELETE /books/{book}` | `EntityController@destroy` | — | — | `EntityController.php:485-500` |
| `books.reader` | `GET /books/{book}/reader/{child?}` | `BookContentController@show` | `Books/Reader/Index` | `book` (`id,title,slug,author`)، `initialHierarchy`، `initialContent`، `childId` | `routes/web.php:146`، `BookContentController.php:41-52` |
| `book-contents.show` | `GET /book-contents/{child}` | `BookContentController@getChildContent` | JSON | `content_blocks,title,type,metadata` | `routes/web.php:147`، `BookContentController.php:58-66` |
| `books.editor` | `GET /books/{book}/editor/{child}` | `BookController@editor` (trait `HasEditor`) | `Technologies/Studio/StudioLayout` | `type=book` | `routes/web.php:145`، `tests/Feature/Editor/EditorRoutingTest.php:23-30` |
| `reader.show` | `GET /reader/{type}/{slug}/{childId?}` | `ReaderController@show` | `Technologies/Reader/ReaderClient` | `type`، `entity`، `content`، `html_content`، `hierarchy`، … | `routes/web.php:224-226`، `ReaderController.php:108-121` |
| `studio.show` | `GET /studio/{type}/{slug}/{childId?}` | `UnifiedEditorController@show` | `Technologies/Studio/StudioLayout` | حسب المتحكم | `routes/web.php:89`، `Reader/Index.vue:42`، `Show.vue:164` |
| `api.book-children.save` | `POST /api/book-children/{id}/save` | `BookContentController@updateValidation` | JSON | — | `routes/web.php:98`، `BookContentController.php:68-87` |
| `api.book-children.restore` | `POST /api/book-children/{id}/restore/{version?}` | `BookContentController@restoreVersion` | JSON | — | `routes/web.php:99`، `BookContentController.php:89-106` |
| `api.books.contents.reorder` | `POST /api/books/{book}/contents/reorder` | `Api\BookContentOrderController@update` | JSON | — | `routes/api.php:41`، `TreeItem.vue:207` |
| `api.books.export` | `GET /api/books/{book}/export/{format}` | `Api\BookExportController@exportBook` | ملف | — | `routes/api.php:44` |
| `api.book-children.export` | `GET /api/book-children/{child}/export/{format}` | `Api\BookExportController@exportChild` | ملف | — | `routes/api.php:45` |

### 3.1 عدم تطابق props بين الخلفية والواجهة

- `Books/Index` يعلن `categories` و`tags` كـprops، لكن `BookController@index` لا يمررهما (`EntityController.php:244-247`)، فتبقى قوائم الفلترة فارغة.
- `Books/Index` يقرأ `filters.search/category/tag` (`Index.vue:386-388`)، لكن الخلفية ترسل `filters` بمفتاح `search` فقط لأن `getFilterableRelations()` غير معرّفة في `BookController` (`BookController.php:28-31`، `EntityController.php:246`).
- `Books/Show` يستقبل `siblings` من `EntityController` (`EntityController.php:374-387`) لكنه لا يستخدمه في القالب.
- `Books/Show` يستقبل `first_content_slug` ويستخدمه للتحقق فقط (`Show.vue:163`)، ولا يبنيه في رابط `studio.show` (الرابط يستخدم `type`+`slug` بلا `childId`، `Show.vue:164`).
- `Books/Reader/Index` يستقبل `book` بحقول `id,title,slug,author` فقط (`BookContentController.php:42`)، لكن `TreeItem.vue:55` يقرأ `page.props.book.slug` — متوفر، بينما `Reader/Index.vue` لا يعرض المؤلف أصلاً.

---

## 4. استدعاءات API والمكوّنات التابعة

### 4.1 استدعاءات HTTP من الواجهة

| الاستدعاء | الملف/السطر | الطريقة | الغرض |
|---|---|---|---|
| `route('books.index')` مع `search/category/tag` | `Index.vue:391-399` | GET/PATCH Inertia | تصفية القائمة |
| `route('reader.show', {type:'book', slug})` | `Index.vue:265`، `Show.vue:145` | Link | فتح القارئ الموحّد `Technologies/Reader/ReaderClient` |
| `route('books.show', book.slug)` | `Index.vue:275` | Link | صفحة التفاصيل |
| `route('books.edit', book.slug)` | `Index.vue:297`، `Show.vue:172` | Link | التعديل |
| `route('studio.show', {type:'book', slug})` | `Show.vue:164`، `Reader/Index.vue:42` | Link | محرر المحتوى |
| `route('books.reader', [book.slug, item.id])` | `Reader/Index.vue:402`، `TreeItem.vue:55/187` | Inertia visit/Link | التنقل بين الفصول |
| `axios.get(route('book-contents.show', id))` | `Reader/Index.vue:392` | GET JSON | جلب محتوى فصل |
| `axios.post(route('api.books.contents.reorder', slug), {items})` | `TreeItem.vue:207` | POST JSON | حفظ ترتيب الشجرة بعد السحب |
| `router.get(route('books.index'), …, {preserveState, replace})` | `Index.vue:391` | Inertia | مزامنة الفلاتر |

### 4.2 المكوّنات التابعة

| المكوّن | يُستخدم في | الدليل |
|---|---|---|
| `AuthenticatedLayout` | Index/Create/Edit/Show | `Index.vue:327`، `Create.vue:2`، `Edit.vue:2`، `Show.vue:2` |
| `Table` + `TableHead/Body/Row/HeaderCell/Cell` | Index | `Index.vue:106-165`، `Index.vue:337-342` |
| `ColumnsDropdown` | Index | `Index.vue:96-100`، `Index.vue:343` |
| `Pagination` | Index (`books.links`) | `Index.vue:318-320` |
| `TextInput/SelectInput/PrimaryButton/Card/Badge/IconButton` | Index/Create/Edit/Show | `Index.vue:329-343`، `Create.vue:4-7`، `Edit.vue:4-7`، `Show.vue:4-5` |
| `TreeItem` (recursive) | Reader/Index | `Reader/Index.vue:147-152`، `TreeItem.vue:97` |
| `vuedraggable` | Reader/TreeItem | `TreeItem.vue:89-105`، `TreeItem.vue:114` |
| `TiptapEditor` | Reader/Index (read-only) | `Reader/Index.vue:216-220`، `Reader/Index.vue:343` |
| `useAuth` (`can('access_studio')`, `can('curate_metadata')`) | Show | `Show.vue:7-9`، `Show.vue:163/171` |

### 4.3 أسطح محيطة تعرض `Book` (خارج `Pages/Books`)

| الملف | الاستخدام | الدليل |
|---|---|---|
| `Resources/js/Layouts/Partials/Sidebar.vue` | رابط `books.index` | `Sidebar.vue:24` |
| `Pages/Search/Index.vue` | `results.books` ورابط `books.show` باستخدام `item.id` | `Search/Index.vue:51-58` |
| `Pages/Categories/Show.vue` | عدّاد `category.books.length` ورابط `books.show` | `Categories/Show.vue:207-213` |
| `Pages/Series/Show.vue` | عدّاد `series.books.length` ورابط `books.show` | `Series/Show.vue:161-171` |
| `Pages/Collections/Show.vue` | عدّاد `collection.books.length` ورابط `books.show` | `Collections/Show.vue:161-171` |
| `Pages/AdminDashboard/Views/DashboardStatsView.vue` | رابط `/books/create` | `DashboardStatsView.vue:105` |
| `Pages/AdminDashboard/Views/DashboardLibraryView.vue` | `createUrl` افتراضي `/books/create` | `DashboardLibraryView.vue:84` |
| `Components/Table/AssetTableView.vue` | `reader_url` افتراضي `/books/{slug}/reader` | `AssetTableView.vue:889` |
| `Components/Table/DenseDataTable.vue` | `reader_url` / `edit_url` افتراضيان | `DenseDataTable.vue:168/525/535` |
| `Technologies/Reader/ReaderClient.vue` | تعليق "Standard Content (Books/Manuscripts)" | `ReaderClient.vue:245` |

---

## 5. الفجوات

| # | الفجوة | الأثر | الدليل |
|---|---|---|---|
| 1 | فلترة التصنيف/الوسم في `Books/Index` غير مدعومة من الخلفية: الواجهة ترسل `category/tag`، و`BookController` لا يعرّف `getFilterableRelations` ولا يمرّر `categories/tags`. | اختيار التصنيف أو الوسم لا يغيّر النتائج. | `Index.vue:62-74`، `Index.vue:390-399`، `BookController.php:28-31`، `EntityController.php:244-247` |
| 2 | `Books/Index` يعرض `book.isbn` مباشرة، بينما `MediaManagerService` يخزّن `isbn/pages/published_year/edition_number/publisher_id` في `Version` لا في `books`. | عمود ISBN في الفهرس يظهر فارغاً للكتب المنشأة من الواجهة. | `Index.vue:222`، `MediaManagerService.php:132-137`، `Book.php:25-36` |
| 3 | لا يمكن إسناد `categories` أو `tags` من Create/Edit رغم أن الـprops تُمرَّر و`StoreBookRequest` يقبل `categories/tags` و`BookController` يزامنهما. | إنشاء/تعديل كتاب بلا تصنيف أو وسوم من الواجهة. | `Create.vue:12`، `Edit.vue:13`، `StoreBookRequest.php:28-30`، `BookController.php:48`، `EntityController.php:657-667` |
| 4 | قارئان مختلفان: `Index/Show` يفتحان `reader.show` → `Technologies/Reader/ReaderClient`، بينما `books.reader` → `Books/Reader/Index` هو ما يختبره Dusk فقط. | سلوكان بصريان/وظيفيان مختلفان لنفس الكتاب. | `Index.vue:265`، `Show.vue:145`، `routes/web.php:146`، `routes/web.php:226`، `ReaderController.php:108` |
| 5 | `Reader/TreeItem.vue` يبني رابط الفصل بـ`item.id` بينما اختبار Dusk يتوقع `$chapter->_id`، و`BookContentController` يعيد `id` نصياً. | مسار الفصل قد لا يطابق توقّع الاختبار/بيانات Mongo. | `TreeItem.vue:55`، `TreeItem.vue:187`، `BookContentController.php:44`، `tests/Browser/ReaderNavigationTest.php:61` |
| 6 | `Search/Index.vue` يستخدم `route('books.show', item.id)` بينما مفتاح route للكتاب هو `slug`. | رابط نتيجة البحث قد ينتج 404. | `Search/Index.vue:58`، `Entity.php:90-93`، `Ziggy` (`books.show` بلا bindings) |
| 7 | `EditorContainer.vue` و`ScholarlyFootnote.js` غير مستخدمين، والأول Placeholder صريح. | لا محرر كتب داخل `Pages/Books`؛ الاعتماد على Studio/Tiptap. | `EditorContainer.vue:5-14`، `ScholarlyFootnote.js:1-5`، عدم وجود أي import لهما (بحث `grep -rn "EditorContainer\\|ScholarlyFootnote" resources/js` بلا نتائج خارج المجلد) |
| 8 | لا اختبار واجهة (Feature/Vitest) لـCreate/Edit/Show؛ الاختبارات تهتم بـIndex والـCRUD عبر HTTP. | حقول النموذج وربطها غير محمية باختبارات. | `resources/js/__tests__/BooksIndex.test.js:7-131` (Index فقط)، `tests/Feature/Entities/Books/BookControllerTest.php:28-117` (HTTP فقط) |
| 9 | `Index.vue` يعلن `Head` دون استخدامه، وCreate/Edit/Show كذلك. | تنظيف غير مؤثر، لكنه يشير إلى عدم اكتمال ربط العناوين. | `Index.vue:345`، `Create.vue:3`، `Edit.vue:3`، `Show.vue:3` |
| 10 | `Show.vue` لا يستخدم `siblings` ولا `first_content_slug` في بناء رابط المحرر. | بيانات تُحمَّل بلا فائدة، ورابط المحرر لا يفتح الفصل الأول تلقائياً. | `Show.vue:13/163-164`، `EntityController.php:369-387` |

---

## 6. أدلة إضافية (اختبارات الواجهة)

- `resources/js/__tests__/BooksIndex.test.js` يغطي `Books/Index` فقط: وجود `ColumnsDropdown`، إخفاء/إظهار عمود `isbn`، واستعادة الأعمدة. الدليل: `BooksIndex.test.js:83-130`.
- لا يوجد ملف Vitest لـ`Create.vue` أو`Edit.vue` أو`Show.vue` أو`Reader/Index.vue`. الدليل: `find resources/js/__tests__ -type f` يعيد `BooksIndex.test.js` فقط كاختبار يخص Books.
- اختبار Dusk `BooksPageTest` يغطي Index/البحث/الترقيم/التفاصيل، و`ReaderNavigationTest` يغطي `Books/Reader/Index`. الدليل: `tests/Browser/BooksPageTest.php:19-98`، `tests/Browser/ReaderNavigationTest.php:18-63`.

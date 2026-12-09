# تقرير الوكيل B6 — اختبارات `Book` وواجهة `resources/js/Pages/Books/**`

> النطاق: `tests/**` + `resources/js/Pages/Books/**`. لم يُعدَّل أي ملف برمجي. التسليم: `docs/كشف-Book/tests.csv` و`docs/كشف-Book/ui.md`.

---

## 1. المنهج والأدلة

- بحث الاختبارات: `grep -rn "Book\|books\|book_topic" tests/ --include="*.php"` → **712 سطراً** في **73 ملف اختبار** من أصل 123 ملف PHP تحت `tests/`.
- تصنيف الأنواع من رؤوس الملفات: `Feature` 46، `Unit` 19، `Browser/Dusk` 8.
- قراءة كاملة لملفات `Book` المباشرة: `tests/Feature/Entities/Books/*.php` (5 ملفات)، `tests/Unit/Models/BookTest.php`، `tests/Unit/Models/BookRelationsTest.php`، `tests/Browser/BooksPageTest.php`، `tests/Browser/ReaderNavigationTest.php`.
- قراءة الواجهة: 8 ملفات تحت `resources/js/Pages/Books/` (2,249 سطراً): `Index.vue`، `Create.vue`، `Edit.vue`، `Show.vue`، `Reader/Index.vue`، `Reader/TreeItem.vue`، `Editor/EditorContainer.vue`، `Editor/Extensions/ScholarlyFootnote.js`.
- ربط الخلفية: `app/Http/Controllers/BookController.php`، `app/Http/Controllers/BookContentController.php`، `app/Http/Controllers/EntityController.php`، `routes/web.php`، `routes/api.php`، `app/Services/MediaManagerService.php`.
- كل صف في `tests.csv` يحمل `evidence` بنمط `path:line`.

---

## 2. الأرقام

| المقياس | العدد | الدليل |
|---|---|---|
| ملفات اختبار تذكر `Book`/`books`/`book_topic` | **73** | مخرجات `grep -rl` |
| منها `Feature` | 46 | عمود `type` في `tests.csv` |
| منها `Unit` | 19 | نفسه |
| منها `Browser/Dusk` | 8 | نفسه |
| ملفات اختبار تخص `Book` مباشرة | 12 | 5 في `Entities/Books` + 2 Unit Models + 2 Browser + 2 Editor + 1 Common |
| صفحات Inertia تحت `Pages/Books` | **5** | Index/Create/Edit/Show/Reader |
| مكوّنات مساعدة تحت `Pages/Books` | 3 | TreeItem، EditorContainer (Placeholder)، ScholarlyFootnote (فارغ) |
| صفحات/مكوّنات Books فعلية (غير Placeholder) | 6 | 5 صفحات + TreeItem |
| ذكر لـ`book_topic` في الاختبارات | **0** | `grep -rn "book_topic" tests/` بلا نتائج؛ الجدول مذكور في `BookRelationsTest.php:45-50` عبر `topics()` فقط |

---

## 3. أهم خمسة اكتشافات/فجوات

### 3.1 فلترة التصنيف/الوسم في `Books/Index` معطّلة من الخلفية
الواجهة ترسل `category` و`tag` (`Index.vue:62-74`، `Index.vue:390-399`)، لكن `BookController` لا يعرّف `getFilterableRelations()` (`BookController.php:28-31`)، و`EntityController@index` يمرّر `filters` من `search` فقط (`EntityController.php:244-247`). النتيجة: اختيار تصنيف أو وسم لا يغيّر النتائج، وقيم الفلاتر لا تعود للواجهة.

### 3.2 تعارض مصدر `isbn` بين الفهرس والنموذج
`Books/Index` يعرض `book.isbn` (`Index.vue:222`)، لكن مسار الإنشاء/التحديث يخزّن `isbn` و`pages` و`published_year` و`edition_number` و`publisher_id` في `Version` لا في `books` (`MediaManagerService.php:132-137`). `books.isbn` موجود في `fillable` (`Book.php:25-36`) لكنه لا يُكتب من الواجهة. النتيجة: عمود ISBN في الفهرس فارغ للكتب المُنشأة من UI، بينما `Show.vue` يقرأ `versions[0].isbn` (`Show.vue:350`).

### 3.3 قارئان مختلفان لنفس الكتاب
روابط `Books/Index` و`Books/Show` تفتح `reader.show` → `Technologies/Reader/ReaderClient` (`Index.vue:265`، `Show.vue:145`، `routes/web.php:224-226`). بينما `books.reader` → `Books/Reader/Index` (`routes/web.php:146`، `BookContentController.php:41`) هو القارئ الذي يختبره Dusk فقط (`ReaderNavigationTest.php:48`). لا يوجد توحيد بين المسارين، وسلوك القارئين مختلف.

### 3.4 لا إسناد للتصنيفات/الوسوم من Create/Edit
`Create.vue` و`Edit.vue` يستقبلان prop `categories` لكن لا يستخدمانه (`Create.vue:12`، `Edit.vue:13`)، ولا يوجد حقل `tags`. مع أن `StoreBookRequest` يقبل `categories/tags` (`StoreBookRequest.php:28-30`) و`BookController` يزامنهما (`BookController.php:48`، `EntityController.php:657-667`). النتيجة: الكتاب يُنشأ بلا تصنيف/وسوم من الواجهة، رغم أن الفهرس والـShow يعرضانهما.

### 3.5 تغطية الواجهة اختبارياً ضعيفة ومحدودة بـIndex
اختبار Vitest الوحيد الخاص بـBooks هو `resources/js/__tests__/BooksIndex.test.js` ويغطي `ColumnsDropdown` وإظهار/إخفاء الأعمدة فقط (`BooksIndex.test.js:83-130`). لا اختبارات لـCreate/Edit/Show/Reader. على مستوى Dusk: `BooksPageTest` يغطي Index/البحث/الترقيم/التفاصيل (`BooksPageTest.php:19-98`)، و`ReaderNavigationTest` يغطي قارئاً واحداً (`ReaderNavigationTest.php:18-63`). كما أن `EditorContainer.vue` Placeholder صريح (`EditorContainer.vue:5-14`) و`ScholarlyFootnote.js` تعريف فارغ (`ScholarlyFootnote.js:1-5`) ولا يُستوردان في أي مكان.

---

## 4. ملاحظات إضافية موثقة

| # | الملاحظة | الدليل |
|---|---|---|
| 1 | `Search/Index.vue` يبني `books.show` بـ`item.id` بينما مفتاح route هو `slug`. | `Search/Index.vue:58`، `Entity.php:90-93` |
| 2 | اختبار Dusk للقارئ يتوقع `_id` بينما المتحكم يعيد `id`. | `ReaderNavigationTest.php:61`، `BookContentController.php:44` |
| 3 | `BookEditorControllerTest` يهيّئ `content_json` لكنه يؤكد `content_blocks`. | `BookEditorControllerTest.php:25-28`، `:45` |
| 4 | `BookWorkflowTest` يحتوي تعليقات صريحة عن عدم حسم مكان `cover_path`. | `BookWorkflowTest.php:52-61` |
| 5 | خمسة ملفات تذكر `Book` بلا تغطية فعلية: `BulkDeletionTest` (Booker)، `EntityWorkflowTest` (import فقط)، `RouteCheckTest` (import فقط)، `ManuscriptTest` (عنوان 'Old Book')، `MarkdownStructureParserTest` (namespace خدمة). | `tests.csv` الصفوف المقابلة |
| 6 | `Books/Index` يعلن `Head` دون استخدام. | `Index.vue:345` |

---

## 5. خرائط التسليم

- `docs/كشف-Book/tests.csv` — 73 صفاً × 9 أعمدة: `file,class,type,covers,book_symbols,routes,assertions,gaps,evidence`.
- `docs/كشف-Book/ui.md` — جدول الصفحات، الحقول، المسارات/props، استدعاءات API، المكوّنات، الأسطح المحيطة، 10 فجوات بأدلة.
- هذا التقرير: `docs/كشف-Book/agents/B6/report.md`.

**الحدود:** لم أُجرِ الاختبارات نفسها؛ الاستنتاجات من قراءة الكود والاختبارات. أي حكم على «سلوك» مأخوذ من `assertions` الفعلية أو من كود الواجهة/المتحكم، لا من الاسم فقط.

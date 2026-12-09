# الكشف الشامل لنموذج `Book`

> **الموضوع:** `app/Models/Book.php` فقط، عبر `ZaiddCloud/Entity` و`Hassan-Razhei/Entity` و`Hassan-Razhei/EntityPostgre` وكل مراجعها.
>
> **الملحق:** `Entity.php` وسماته، العلاقات وأطرافها، المستهلكون، جدول `books`، المصنع والباذر، الاختبارات، الواجهة — بمقدار الارتباط فقط.
>
> **مستبعد:** تحليل `Manuscript` / `Audio` / `Video` / `ContentNode` ككشوف مستقلة.

---

## 1. الهوية التاريخية

| البند | القيمة | الدليل |
|---|---|---|
| المسار | `app/Models/Book.php` | ثابت في 36 مرجعاً |
| الصنف | `class Book extends Entity` | 9/9 نسخ |
| النطاق | `App\Models` | 9/9 |
| أول ظهور | **2025-12-26 18:01:47 +0300** | commit `4434edff` — «Initial commit» — ZaiddCloud |
| آخر ظهور | **2026-10-13 01:42:40 +0300** | commit `91af14f` — «إضافة حالات دورة الحياة وترقيم الخادم وتحديث البذور» — Hassan-Razhei |
| مدى التاريخ | 291 يوماً | أول/آخر commit |
| النسخ الفريدة | **9 blobs** | `rev-list --all --objects` + عزل blobs |
| المراجع | **36** | zaidd 14، hassan 14، postgre 8 |
| مراجع بلا الملف | **0** | `git cat-file -e <ref>:app/Models/Book.php` |
| إعادة تسمية/حذف | **لا يوجد** | `git log --all --follow --diff-filter=AR` |
| مسارات بديلة | **لا يوجد** | `git ls-tree -r --name-only` |

### توزيع المراجع

| المستودع | الفروع | الوسوم | PR | الإجمالي | بلا الملف |
|---|---|---|---|---|---|
| `ZaiddCloud/Entity` | 8 | 5 | 1 | 14 | 0 |
| `Hassan-Razhei/Entity` | 9 | 5 | 0 | 14 | 0 |
| `Hassan-Razhei/EntityPostgre` | 7 | 0 | 1 | 8 | 0 |
| **الإجمالي** | **24** | **10** | **2** | **36** | **0** |

> `Book` يرث `Entity` في كل النسخ، ولم يتغيّر ذلك. `slug` لا يُولَّد داخل `Book` في أي نسخة؛ يأتي من `Entity::booted()`.

---

## 2. جدول النسخ

| # | blob | التاريخ | LOC | bytes | المراجع عند الرأس | التغيير | الملخص |
|---|---|---|---:|---:|---:|---|---|
| 1 | `ddbae16e4c27` | 2025-12-26 18:01 | 24 | 466 | 0 | إنشاء | `class Book extends Entity`، `use HasFactory`، `$table='books'`، fillable أساسي، `getDisplayNameAttribute` |
| 2 | `b71d9a3e94dc` | 2025-12-26 21:03 | 25 | 516 | 8 | fillable | إضافة `description`، `cover_path`، `file_path` |
| 3 | `76d3f7eb71c9` | 2025-12-28 18:45 | 63 | 1267 | 0 | علاقات | `versions` hasMany، `authors` belongsToMany عبر `author_book`، `bookers` morphToMany، `topics` |
| 4 | `dc590a8b84c7` | 2025-12-28 19:50 | 63 | 1309 | 0 | علاقات | `versions` → morphMany، `authors` → morphToMany عبر `authorable` |
| 5 | `8c2643c200cc` | 2025-12-28 20:18 | 41 | 742 | 2 | علاقات | حذف `versions`/`authors`/`bookers` ونقلها إلى `HasPolymorphicRelations` |
| 6 | `4bd3fb2256b0` | 2025-12-29 23:02 | 50 | 1019 | 2 | use + علاقات | إضافة `HybridRelations` (MongoDB) و`children()` hasMany(BookChild) |
| 7 | `e2b43a6b2b90` | 2026-01-12 17:02 | 63 | 1427 | 14 | docblock | إضافة docblock كامل (10 `@property` + `@property-read`) |
| 8 | `854a3109d3f8` | 2026-09-30 01:33 | 52 | 1148 | 5 | use + علاقات | حذف `HybridRelations` و`children()`؛ بقيت `topics` |
| 9 | `00f386cdbd6f` | 2026-10-13 01:42 | 53 | 1166 | 5 | fillable | إضافة `status` إلى `$fillable` في postgre |

> الأرقام الكاملة (sha256، المراجع التاريخية، الفروق) في `versions.json` و`evolution.csv`. النسخ الحرفية في `النسخ/<blob>.php`.

---

## 3. العقد الحالي (00f38)

### الرأس والخصائص

| العضو | القيمة | مصدره |
|---|---|---|
| `class` | `Book extends Entity` | كل النسخ |
| `use` | `HasFactory` | كل النسخ؛ **مكرر مع `Entity`** |
| `$table` | `'books'` | كل النسخ |
| `$fillable` | `title`, `slug`, `author`, `isbn`, `status`, `description`, `cover_path`, `file_path`, `created_at`, `updated_at` | 00f38 |
| `$casts` / `$hidden` / `$appends` | **غير موجودة** | كل النسخ |
| docblock | 10 `@property` + `@property-read display_name` | e2b43+ |
| `booted` | **غير معرّف في Book**؛ موروث من `Entity` | Entity V03+ |

### الأعضاء المعلنة في Book

| العضو | النوع | السلوك | مصدره |
|---|---|---|---|
| `getDisplayNameAttribute(): string` | accessor | `"{$this->title} - {$this->author}"` | ddbae+ |
| `topics()` | `belongsToMany` | `Topic::class` عبر `book_topic` | 76d3+ |

### الموروث من `Entity` (لا يُنسخ)

- السمات: `HasFactory`, `SoftDeletes`, `HasUuids`, `HasPolymorphicRelations`, `HasCommonScopes`.
- `booted`/`saving` (توليد slug، UUID fallback، تفرّد) و`deleting` (حذف nodes).
- `nodes()` و`children()`.
- `getRouteKeyName()='slug'`.
- `$appends` و`getTypeAttribute`، `getFormattedSerialNumberAttribute`، `getCoverUrlAttribute`، `getFileUrlAttribute`.
- `getCached`، `getCachedWithRelations`، `getCachedStats`.

### العلاقات الموروثة

`authors`، `bookers`، `versions`، `categories`، `tags`، `series`، `collections` من `HasPolymorphicRelations`؛ `nodes`/`children` من `Entity`.

`language` و`publisher` **غير معلنتين** في `Book` في أي نسخة (انظر `relations.csv`).

---

## 4. المخطط — `books`

### الحجم والتطور

| البند | القيمة | الدليل |
|---|---|---|
| أعمدة `books` النهائية | **33** | `database/migrations/2026_01_01_000020_create_books_table.php:18-58` |
| نسخ مخطط `books` التاريخية | **7 blobs** | `schema.md §2` |
| الجداول الوسيطة النهائية | **3**: `authorables`، `bookables`، `book_topic` | `000013`، `000014`، `000032` |
| `versionables` | **غير موجود**؛ `versions` بوليمورفي `versionable_type/versionable_id` | `000024:20-21` |
| مفاتيح `$fillable` بلا عمود | **0** | `schema.md §6.2` |
| أعمدة مهمة خارج `$fillable` | **20** | `schema.md §6.2` |

### المحطات

| المحطة | التاريخ | التغيير |
|---|---|---|
| `4434edf` | 2025-12-26 | إنشاء `books` بـ8 أعمدة: `id`, `title`, `slug`, `author`, `isbn`, timestamps, `deleted_at` |
| `d311744` | 2025-12-26 | +`description` (longText)، `cover_path`، `file_path` → 11 عموداً |
| `3f5feb2` | 2025-12-27 | `author` يصبح nullable |
| `2e61c7e` | 2025-12-28 | +`serial_number` (SQL خام، ثم Blueprint في `071fc19`) |
| `91af14f` | 2026-10-13 | +`status` enum(7) + فهرس؛ وأُضيف إلى `$fillable` |
| `310b7de` | 2026-11-29 | إعادة كتابة 13 → **33** عموداً؛ `status` → `string(30)` + `CHECK`؛ +4 FKs، +3 فهارس مركّبة، +GIN على `metadata` |

### القيود والفهارس الحالية

- **PK:** `id` (uuid).
- **UNIQUE:** `serial_number`، `canonical_urn`، `slug`، `isbn`.
- **CHECK:** `chk_books_status` (pgsql فقط).
- **FK:** `original_language_id` / `translation_language_id` → `languages` (`nullOnDelete`)؛ `created_by` / `reviewed_by` → `users` (`nullOnDelete`).
- **فهارس:** `idx_books_status_featured`، `idx_books_language_status`، `idx_books_author_death_year`، `idx_books_canonical_urn`، `idx_books_created_at`، `idx_books_metadata_gin` (GIN).
- **أُسقط:** فهرس `author` المنفرد، فهرس `slug` الصريح (بقي UNIQUE)، فهرس `status` المنفرد (استُبدل بمركّب).

### الجداول الوسيطة

| الجدول | الأعمدة الرئيسية | العلاقة |
|---|---|---|
| `book_topic` | `book_id`, `topic_id` | `Book::topics()` belongsToMany |
| `authorables` | `author_id`, `authorable_type`, `authorable_id` | `authors()` morphToMany عبر `authorable` |
| `bookables` | `booker_id`, `bookable_type`, `bookable_id`, `role` | `bookers()` morphToMany عبر `bookable` |

> `author_book` جدول تاريخي (2025-12-28) حُذف واستُبدل بـ`authorables`؛ `versions` ليست جدولاً وسيطاً بل جدول كيان يحمل `versionable_*`.

### البيانات

| العنصر | العدد/السلوك | الدليل |
|---|---|---|
| `BookFactory::definition()` | 15 حقلاً + 3 حالات (`published`, `verified`, `featured`) | `database/factories/BookFactory.php:17-52` |
| `BookSeeder` | 100 كتاب بحالة `draft` | `database/seeders/BookSeeder.php:17` |
| `BookEcosystemSeeder` | 20 كتاباً + مؤلفون/مواضيع/مساهمون/طبعات | `BookEcosystemSeeder.php:19-65` |
| `BookContentSeeder` | 5 كتب محددة + شجرة محتوى | `BookContentSeeder.php:99-383` |
| حقول مصنع خارج `$fillable` | 9 حقول تُملأ عبر unguarded | `data.md §6.1` |

> 20 عموداً مهماً (مثل `canonical_urn`, `subtitle`, `volumes_count`, `metadata`, `created_by`) خارج `$fillable`؛ لا تُضاف إلى النموذج لأنها لم تظهر في أي `fillable` تاريخي.

---

## 5. العلاقات

**20 اسم علاقة** في 23 صفاً (بسبب نسختَي `children` + صفّي «غير موجود»):

| الفئة | العدد | الأسماء |
|---|---:|---|
| معلنة صراحةً في `Book` الآن | **1** | `topics` |
| موروثة نشطة | **14** | `authors`, `bookers`, `versions`, `nodes`, `children`(alias), `tags`, `categories`, `collections`, `series`, `activities`, `comments`, `notes`, `deletions`, `contents` |
| موروثة معطّلة/محذوفة | **4** | `reviews`, `favourites`, `searchTerms`, `views` |
| تاريخية | **2** | `children`(BookChild), `assignments` |
| غير موجودة | **2** | `language`, `publisher` |

### العلاقة الوحيدة المعلنة

| العلاقة | النوع | الطرف | الجدول | الدليل |
|---|---|---|---|---|
| `topics()` | `belongsToMany` | `Topic` | `book_topic` | `Book.php:49-52` · `relations.csv:2` · `000032:14-21` |

### التحولات الحرجة

| العلاقة | المسار | الحسم |
|---|---|---|
| `authors` | `belongsToMany(Author,'author_book')` في `76d3f7` (18:45) → `morphToMany(Author,'authorable')` في `dc590a` (19:50) → نُقلت إلى `HasPolymorphicRelations` في `8c2643` (20:18) | لا تُعاد في Book؛ النهائي `authorables` |
| `versions` | `hasMany(Version)` → `morphMany(Version,'versionable')` في نفس اليوم → التريت | لا تُعاد؛ النهائي `versionable_*` |
| `children` | `hasMany(BookChild,'book_id')` من `4bd3fb` إلى `854a31`؛ ثم أُزيلت وأُضيف `Entity::children()` alias لـ`nodes()` في نفس commit `ddf0011` | لا تُعاد؛ `BookChild` غير موجود |
| `nodes` | **لم تُعلن في Book قط (0/9)**؛ وُلدت في `Entity` في `ddf001` | موروثة |
| `language` / `publisher` | **غير موجودتين** كعلاقتين في Book (0/9)؛ `publisher` في `Version` فقط | خارج النطاق |

### morphMap

`Relation::morphMap(['book' => Book::class, ...])` في `AppServiceProvider.php:167`. البادئات `entity`/`authorable`/`bookable`/`versionable`، والمخزَّن `book`. `content_nodes.entity_type` و`versions.versionable_type` يفرضان alias عبر CHECK. **تناقض:** `EntityManagerService.php:64,93` يكتب FQCN عبر `get_class()` بدل `getMorphClass()`.

---

## 6. المستهلكون

**120 صفاً** في `consumers.csv`، **47 ملفاً** (45 كود + راوتان)، **20 مساراً فعلياً**.

| نوع الاستهلاك | العدد |
|---|---:|
| قراءة | 46 |
| كتابة | 37 |
| توجيه HTTP | 20 |
| تفويض | 12 |
| عرض | 2 |
| تسجيل morph | 2 |
| ذكر بلا استهلاك | 1 |

### أبرز المستهلكين

| المستهلك | النوع | ما يفعله | الدليل |
|---|---|---|---|
| `BookController` (web) | تفويض/كتابة | CRUD عبر `EntityController`؛ يثبّت `type='book'` ويفوّض إلى `MediaManagerService` | `BookController.php:28` |
| `Api\BookController` | قراءة/كتابة | CRUD API عبر `EntityManagerService` | `api.php:24` |
| `BookContentController` | قراءة/كتابة | reader، child content، save/restore | `web.php:146-147,98-99` |
| `Api\BookContentOrderController` | كتابة | إعادة ترتيب العقد | `api.php:41` |
| `Api\BookExportController` | قراءة | تصدير الكتاب/الطفل | `api.php:44-45` |
| `MediaManagerService` | كتابة | إنشاء/تحديث + نسخة + مؤلفون + وسائط | `B5 §1` |
| `EntityManagerService` | كتابة | CRUD API؛ يكتب FQCN في morph | `EntityManagerService.php:64,93` |
| `EntityPolicy` | تفويض | `Gate::policy(Book::class, EntityPolicy::class)` | `AppServiceProvider.php:58` |
| 4 مراقبون عامون | تفويض | Lifecycle/Audit/Cache/Content | `AppServiceProvider.php:206-219` |
| أدوات AI (6) | قراءة/كتابة | تفاصيل/بحث/عقد/تصنيفات/تغيير حالة | `B5 §6` |
| `GlobalSearchController` / `AdminDashboardController` | قراءة | بحث/جداول إحصاء | `B5 §2` |

### المسارات

**20 مساراً** فعلياً: 12 web (منها `books.index/create/store/show/edit/update/destroy/editor/reader`) + 8 API (`api.books.index/store/show/update/destroy`، `contents.reorder`، `export`). **لا مسارات** لـ`restore`/`forceDelete`/`bulkDestroy`/`toggle` رغم وجود دوالها في `EntityController`؛ ورابط `/books/{id}/restore` في `DashboardStatsService.php:131` **ميت**.

### ما لم يوجد

- **لا Observer خاص بـ`Book`** (5 مراقبين عامين فقط).
- **لا Policy خاصة بـ`Book`** (`EntityPolicy` فقط).
- **لا مجلد `app/Gates`** ولا Listener خاص.
- **لا استهلاك فعلي** في `AssetPagination.php:26` (تعليق فقط).

---

## 7. الاختبارات

**73 ملف اختبار** يذكر `Book`/`books`/`book_topic`، منها **12 ملفاً مباشراً**:

| النوع | العدد |
|---|---:|
| Feature | 46 |
| Unit | 19 |
| Browser/Dusk | 8 |
| **الإجمالي** | **73** |

### التغطية

- **CRUD:** `BookControllerTest`، `BookWorkflowTest`، `BookChildTest`، `BookEditorControllerTest`.
- **العلاقات:** `BookRelationsTest` (topics عبر `book_topic`).
- **التصدير:** `BookExportTest`.
- **الواجهة/المتصفح:** `BooksPageTest`، `ReaderNavigationTest`، اختبارات Studio.
- **AI:** `AiAccessControlTest`، `AiApprovalTest`، `AiQueueJobsTest`، `AiStreamingTest`.

### الفجوات

1. **`book_topic` لا يُختبر مباشرة**؛ فقط عبر `topics()` في `BookRelationsTest`.
2. **واجهة Vue:** اختبار Vitest واحد (`BooksIndex.test.js`) يغطي الأعمدة فقط؛ لا اختبارات لـCreate/Edit/Show/Reader.
3. **لا اختبار لمسار `books.editor`** أو `BookContentOrderController`.
4. **الاختبارات لا تكشف تعارض مصدر ISBN** بين `books` و`Version`.

---

## 8. الواجهة

**5 صفحات Inertia** + 3 مكوّنات تحت `resources/js/Pages/Books/**`:

| الصفحة | route | الحقول/الوظيفة | ملاحظة |
|---|---|---|---|
| `Index.vue` | `books.index` | جدول: `formatted_serial_number`, `title`, `slug`, `authors[].name`, `isbn`, `description`, `tags`, `created_at` | يفلتر بـ`category`/`tag` لكن الخلفية لا تدعمهما |
| `Create.vue` | `books.create/store` | `title`, `author_ids[]`, `publisher_id`, `isbn`, `pages`, `published_year`, `edition_number`, `description`, `cover`, `file` | يحوّل بعض الحقول إلى `Version` |
| `Edit.vue` | `books.edit/update` | نفس Create + قيم من `book.versions[0]` | — |
| `Show.vue` | `books.show` | غلاف، عنوان، مؤلفون، `versions[0]`، وصف، تصنيفات، وسوم، PDF، تعليقات | يعرض `book.isbn` |
| `Reader/Index.vue` | `books.reader` | شجرة فهرس + محتوى + prev/next + بحث | قارئ مختلف عن `Technologies/Reader/ReaderClient` |

### الفجوات

1. **تعارض مصدر ISBN:** `Index.vue` يقرأ `book.isbn`، بينما `MediaManagerService` يخزّن `isbn/pages/published_year/edition_number/publisher_id` في `Version` لا في `books`.
2. **فلترة التصنيف/الوسم معطّلة:** الواجهة ترسل `category`/`tag`، لكن `BookController` لا يعرّف `getFilterableRelations()`، و`EntityController@index` يمرّر `search` فقط.
3. **قارئان مختلفان:** Index/Show يفتحان `reader.show` → `Technologies/Reader/ReaderClient`، بينما `books.reader` → `Books/Reader/Index`.
4. **لا إسناد للتصنيفات/الوسوم** من Create/Edit رغم تمرير `categories` وقبول `StoreBookRequest` لـ`categories/tags`.
5. **`Books/Editor/EditorContainer.vue` Placeholder غير مستخدم**، و`ScholarlyFootnote.js` تعريف فارغ.

---

## 9. النسخة المثالية

### الأساس

| البند | القيمة |
|---|---|
| الأساس | `00f386cdbd6fca9f47e2e2326d411854073c7f22` (`00f386`، postgre، 2026-10-13) |
| `weighted_valid` | **29/29 = 1.0000** |
| `raw_valid` | **16/16 = 1.0000** |
| `raw_all` للمقارنة | 17/22 = 0.7727 |
| `weighted_all` للمقارنة | 30/43 = 0.6977 |

لم يُختر `e2b43a` (0.9310 صالح) لأن ميزته الخامّة هي `HybridRelations` + `children()` (BookChild) المستبعدان؛ ولم يُختر `76d3f7`/`dc590a` (0.8372 كلي) لأن علاقاتهما المحلية عاشت أقل من ساعتين ثم انتقلت إلى التريت.

### الاتحاد

**0 مضاف.** الأساس `00f386` يحتوي كل الأعضاء الصالحة الستة عشر، بما فيها `status` الذي لا يوجد في أي نسخة أخرى. لو كان الأساس `854a31` لكان `status` هو الإضافة الوحيدة.

### المستبعدات (6)

| العضو | السبب |
|---|---|
| `use HasFactory` + استيرادها | موروث من `Entity`؛ تكراره يحجب تخصيص الأب |
| `use HybridRelations` + استيرادها | MongoDB قديم، حُذف في `ddf0011` |
| `versions()` | انتقلت إلى `HasPolymorphicRelations` |
| `authors()` | انتقلت إلى `HasPolymorphicRelations` |
| `bookers()` | انتقلت إلى `HasPolymorphicRelations` |
| `children()` (BookChild) | تاريخية/MongoDB؛ `BookChild` غير موجود، والبديل `Entity::children()` |

### المكوّنات

| المكوّن | العدد | المصدر |
|---|---:|---|
| `namespace` + `class Book extends Entity` | 2 هيكلي | كل النسخ (غير محسوبَين في الـ16) |
| `$table='books'` | 1 | كل النسخ |
| مفاتيح `$fillable` | 10 | `00f386:30` لـ`status`، والباقي من `ddbae1`/`b71d9a` |
| `getDisplayNameAttribute()` | 1 | كل النسخ |
| `topics()` | 1 | `76d3f7`+ |
| docblock (صنف + accessor + topics) | 3 كتل | `e2b43a`+ |
| **الإجمالي الصالح** | **16** | — |

### الملف والتحقق

- `Book-المثالي.php`: **50 سطراً**، 1090 بايت، sha256 `c5cf5bd6f8495f81dae0d2810590597fad1549110073093dd2f06e4dc6980c33`.
- مطابق لـ`00f386` بعد حذف استيراد `HasFactory` و`use HasFactory;` وسطر فارغ.
- `php -l`: ناجح.
- الفحوص السبعة: **7/7** (النحو؛ 10/10 مفاتيح لها أعمدة؛ لا عضو موروث معاد تعريفه؛ لا trait/import؛ `topics` له صف؛ لا شقيق؛ كل صف في المصفوفة له حالة).
- جدول المصادر الكامل في `تركيب-مثالي.md §4`؛ المستبعدات في `استبعادات.md`.
- ملاحظة: `title`/`slug` في `$fillable` **ليستا تكراراً موروثاً**؛ `$fillable` في الابن تجاوز كامل لا دمج، وحذفهما يعطّل التعبئة الجماعية (B2 §5).

### الموروث — لا يُنسخ

`HasFactory`, `SoftDeletes`, `HasUuids`, `HasCommonScopes`, `HasPolymorphicRelations`، `booted`/`saving`/`deleting`، `nodes()`/`children()`، `getRouteKeyName`، `$appends` والأكسسات الأربعة، ودوال الكاش الثلاث. التفصيل في `inherited.md`.

---

## 10. الفجوات والأدلة

### الفجوات

1. **`reviews()` غير معرّفة** في `Entity`/`HasPolymorphicRelations`، لكن `Entity` يناديها؛ `reviews/favourites/searchTerms/views` موروثة معطّلة.
2. **`children()` غيّرت دلالتها** من `hasMany(BookChild)` إلى alias لـ`nodes()`؛ `BookChild` غير موجود.
3. **`use HasFactory` مكرر** في `Book` 9/9 ويحجب تخصيص الأب مستقبلاً؛ أُزيل في المثالي.
4. **تعارض ISBN:** الواجهة تقرأ `book.isbn`، والخدمة تخزّنه في `Version`.
5. **فلترة `category`/`tag`** في الواجهة بلا دعم خلفي.
6. **مسارا قراءة** (`reader.show` و`books.reader`) بقارئين مختلفين.
7. **`$fillable` يغطي 10 من 33 عموداً**؛ 20 عموداً خارج التعبئة الجماعية.
8. **المصنع يملأ 9 حقول خارج `$fillable`** عبر unguarded.
9. **`status` غير موثّق** في docblock، و`author` موثّق `string` غير nullable رغم أنه nullable.
10. **`created_at`/`updated_at` في `$fillable`** — سلوك تاريخي غير معتاد.
11. **`serial_number`** غير قابل للتعبئة/الcast؛ مصدره خارج النموذج.
12. **`language`/`publisher`** غير موجودتين كعلاقتين في `Book`.
13. **مورف مزدوج:** 7 كتّاب بـ`getMorphClass()` و`EntityManagerService` بـ`get_class()`.
14. **لا Observer/Policy/Gates خاصة بـ`Book`**؛ كلها عامة.
15. **مسارات `restore`/`forceDelete`/`bulkDestroy`/`toggle` غير موجودة** رغم وجود دوالها، ورابط استعادة ميت.
16. **`book_topic` بلا اختبار مباشر**، وواجهة Vue شبه غير مغطاة.

### الأدلة

- **G1:** `refs.md` — 36 مرجعاً، كلها `نعم`؛ 0 بلا الملف.
- **G2:** `versions.json` — 9 blobs، كلها hash/bytes/LOC/first_seen.
- **G3:** `relations.csv` — 23 صفاً، كل علاقة بطرف/نوع/جدول/دليل.
- **G4:** `consumers.csv` — 120 صفاً بنوع استهلاك.
- **G5:** لم يُحلَّل `Manuscript`/`Audio`/`Video`/`ContentNode` ككشف؛ أُذكروا كأطراف فقط.
- **G6:** `members-matrix.csv` — 32 صفاً، كل صف له `classification` و`in_ideal`.
- **G7:** `Book-المثالي.php` + `php -l` + الفحوص السبعة + `تركيب-مثالي.md` (16 عضو صالح، 0 مضاف، 6 مستبعد).
- **G8:** لا تعديل على أي مستودع مصدر.

### ما لم يُفهم

- هل إزالة `children()` من `Book` كانت قراراً معمارياً أم نتيجة إزالة MongoDB.
- هل تعارض ISBN بين `books` و`Version` مقصود (نسخة مادية) أم ازدواج.
- هل `category`/`tag` في واجهة Books ميزة ناقصة أم بقايا واجهة أقدم.
- هل `EntityManagerService` يكتب FQCN عمداً أم خطأ اتساق.
- هل `status` يجب أن يُضاف إلى docblock (لم يُضف احتراماً لقاعدة لا تحسينات).
- هل `BookChild` موجود في قاعدة بيانات قديمة ويحتاج ترحيلاً.

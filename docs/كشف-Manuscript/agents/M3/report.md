# تقرير M3 — مخطط `manuscripts` والبيانات

## 0. الملخص التنفيذي

| السؤال | الجواب |
|---|---|
| عدد أعمدة `manuscripts` النهائي | **60 عموداً** |
| `book_id` | `uuid` **nullable**، FK → `books.id`، **`nullOnDelete`**، ظهر فقط في `310b7de` |
| أثر حذف Book | حذف ناعم = لا أثر؛ حذف قسري = `SET NULL`؛ لا cascade/restrict |
| `Manuscript::book()` / `Book::manuscripts()` | **غير موجودتين** |
| عدد الجداول الوسيطة الفعلية للمخطوط | **6** morph pivots (لا `manuscriptable` ولا `manuscript_topic`) |
| `folio_number` / `page_number` / `transcription_status` | **ليست في `manuscripts`**؛ في `content_nodes` (ومنها ما يُكتب فعلياً في `metadata`) |
| `canonical_urn` | على `manuscripts` و`content_nodes` و`versions` |
| `path` | على `content_nodes` فقط (LTREE في pgsql) |
| المصنع | 33 مفتاحاً + 3 حالات، لا `slug` (يُولّد في Entity) ولا `book_id` |
| الباذر | 100 مخطوط + ربط 30 منها بالتصنيفات/الوسوم/المجموعات/السلاسل |

**الأدلة:** `schema.md §2` (60 عموداً)؛ `database/migrations/2026_01_01_000021_create_manuscripts_table.php:28` (`book_id`)؛ `schema.md §5` (6 pivots)؛ `data.md §1` (33 مفتاحاً).

## 1. الحكم على `book_id` — إلزامي بحسب الدستور §1/§7

| البند | الحكم | الدليل |
|---|---|---|
| العمود | `foreignUuid('book_id')->nullable()` | `database/migrations/2026_01_01_000021_create_manuscripts_table.php:28` |
| Nullable | نعم | `->nullable()` في السطر نفسه |
| القيد | `constrained('books')->nullOnDelete()` | السطر نفسه |
| أول ظهور | `310b7de` (2026-11-29) | `git log --all -S'book_id' -- 'database/migrations/*create_manuscripts*'` في postgre = 310b7de وحده |
| قبل ذلك | لا وجود له في `91af14f` ولا في 2025 | `git show 91af14f:...000021... \| grep book_id` = فارغ |
| العلاقة | `Manuscript::book()` غائبة | `grep -n "function book" app/Models/Manuscript.php` = فارغ |
| العكسية | `Book::manuscripts()` غائبة | `grep -n "manuscripts" app/Models/Book.php` = فارغ |
| حذف Book ناعم | لا يفرّغ `book_id` | `Book extends Entity` + `SoftDeletes` (`app/Models/Entity.php:31`) |
| حذف Book قسري | `SET NULL` | `nullOnDelete` + عدم وجود cascade/restrict |
| اختبار يغطي الحالة | **لا يوجد** | `grep -rn "book_id" tests` لا يطابق اختبار مخطوطات/حذف |

**الخلاصة:** `book_id` هو العمود الوحيد الذي يربط المخطوطة بالمصنف، لكنه **يتيم على مستوى ORM** (لا علاقة ولا عكسية)، و**غير مستخدم في البيانات** (المصنع/الباذر/الأمر لا يضبطونه).

## 2. الجداول الوسيطة

6 جداول فعلية يمكن أن تحمل `manuscript`:

1. `authorables` — `authorable_type/id` + `author_id` + `is_primary` (`database/migrations/2026_01_01_000013_create_authorables_table.php:18-28`).
2. `bookables` — `bookable_type/id` + `booker_id` + `role` + `order_index` (`...000014...:18-33`).
3. `taggables` — `entity_type/id` + `tag_id` (`...000029...:18-27`).
4. `categorizables` — `entity_type/id` + `category_id` (`...000028...:18-27`).
5. `collectables` — `entity_type/id` + `collection_id` + `order_column` (`...000030...:18-28`).
6. `seriables` — `entity_type/id` + `series_id` + `position` (`...000031...:18-25`).

- **لا يوجد** `manuscriptable` ولا `manuscript_topic` (بحث كامل = فارغ).
- `book_topic` ليس وسيطاً للمخطوط: FK إلى `books` فقط (`...000032...:18-22`).
- الـalias المستخدم هو `manuscript` (`app/Providers/AppServiceProvider.php:170`)، ويقبله `chk_entity_type` (`...000030...:89`).

**الأدلة:** `schema.md §5`؛ الملفات الستة أعلاه؛ `app/Traits/HasPolymorphicRelations.php:35-46` و`app/Traits/TaxonomyRelationships.php:33-36`.

## 3. أين تعيش حقول المحتوى؟

| الحقل | `manuscripts` | `content_nodes` | أين تُكتب فعلياً |
|---|---|---|---|
| `folio_number` | **لا** | نعم، `integer nullable` (`...000030...:40`) | `metadata['folio_number']` عبر `EntityContentService` (`:92-95`) |
| `page_number` | **لا** | نعم، `integer nullable` (`:42`) | `metadata['page_number']` (`EntityContentService:100-104`) |
| `transcription_status` | **لا** | نعم، `string(30) default draft` (`:57`) | العمود + accessor metadata (`HasNodeMetadata:170-175`) |

- لم تكن يوماً أعمدة في `manuscripts`: `git log --all -S'folio_number' -- 'database/migrations/*manuscripts*'` = لا نتائج في المستودعات الثلاثة.
- قبل `content_nodes` كانت في MongoDB: `ManuscriptPage` عند `3ccc288` (`2026_01_07_000000_migrate_to_separated_collections.php`).
- أول `content_nodes` (`071fc19`) خزّنها في `metadata` فقط، ثم رقّاها `310b7de` إلى أعمدة.
- النتيجة: **ازدواج** بين العمود و`metadata` في مسار الكتابة الحالي.

**الأدلة:** `schema.md §6`؛ `database/migrations/2026_01_01_000030_create_content_nodes_table.php:40-42,57`؛ `app/Services/EntityContentService.php:92-104`؛ `app/Traits/HasNodeMetadata.php:103-108,131-136,170-175`.

## 4. أهم 5 تغييرات تاريخية

| # | التغيير | commit | الأثر |
|---:|---|---|---|
| 1 | إعادة كتابة كاملة: 60 عموداً، `book_id`، `canonical_urn`، مراجع ذاتية، كوديكولوجيا | `310b7de` (2026-11-29) | المخطط الحالي؛ حذف 12 عموداً وإعادة تسمية 6 |
| 2 | إثراء الميتاداتا الوصفية (14 عموداً) | `4ff4f85` (2026-01-13) | `catalog_number`, `scribe`, `copy_date`, `parts`, `script_type`, `dimensions`, `lines_per_page`, `inscriptions`, `notes`, `original_title`, `code` |
| 3 | حذف الحقول العامة وإضافة حقول النسخة | `aa40d1b` (2026-02-17) | حذف `author/language/publisher/madhab/century`؛ إضافة `is_autograph/manuscript_start/manuscript_end/manuscript_century*` |
| 4 | إضافة دورة حياة `status` | `91af14f` (2026-10-13) | enum من 5 حالات، صار لاحقاً `string(30)` + CHECK |
| 5 | تثبيت `serial_number` أصلياً وإعادة بناء الجدول | `2e61c7e` (2025-12-28) ثم `071fc19` (2026-09-30) | إزالة `ALTER TABLE` الخام؛ حذف ملف 2025 وإنشاء 2026 |

**الأدلة:** `git diff 310b7de^ 310b7de`؛ `git diff 4ff4f85^ 4ff4f85`؛ `git diff aa40d1b^ aa40d1b`؛ `git diff 91af14f^ 91af14f`؛ `git diff 2e61c7e^ 2e61c7e` و`git show --stat 071fc19`.

## 5. المصنع والباذر — الحكم

| البند | الحكم |
|---|---|
| المصنع | 33 حقلاً افتراضياً + `composite/fragment/verified`، لا `slug` ولا `book_id`، ولا `base_manuscript_id` |
| الباذر | `ManuscriptSeeder` = 100؛ `EntityRelationsSeeder` = 30 مخطوطاً (وسوم/تصنيفات/مجموعات/سلاسل) |
| الأمر الغني | `SeedRealisticData --count=10` يضيف 5 عقود `page` + 4 `versions` + مؤلفين/مساهمين لكل مخطوط |
| باذر ميت | `database/seeders/SeedRealisticData.php` غير موصول، ويمرّر `type` غير الموجود |
| التغطية | 26 عموداً لا يضبطها المصنع؛ 7 مفاتيح توافقية بلا أعمدة |

**الأدلة:** `data.md §1-§8`؛ `database/factories/ManuscriptFactory.php:17-73`؛ `database/seeders/ManuscriptSeeder.php:17`؛ `database/seeders/EntityRelationsSeeder.php:42-79`.

## 6. إجابات أسئلة الدستور الخاصة بـM3

| # | السؤال | الجواب | الدليل |
|---:|---|---|---|
| 2 | `book_id` nullable/onDelete/متى؟ | nullable، `SET NULL`، منذ `310b7de` | `...000021...:28` |
| 4 | حذف Book: cascade/null/restrict؟ | null (قسري فقط)، لا cascade/restrict | `nullOnDelete`؛ `app/Models/Entity.php:31` |
| 5 | أين `folio/page/transcription`؟ | `content_nodes` (و`metadata` عملياً)، ليس `manuscripts` | `...000030...:40-42,57`; `EntityContentService:92-104` |
| 8 | `authors` بوليمورفي عبر `authorables`؟ | نعم | `...000013...`; `app/Traits/HasPolymorphicRelations.php:35-38` |
| 9 | `series`/`collections` مباشرة أم عبر Book؟ | مباشرة عبر `seriables`/`collectables` | `...000031...`, `...000030...` |
| 10 | `canonical_urn`/`path`؟ | `canonical_urn` على الجداول الثلاثة؛ `path` على `content_nodes` فقط | `...000021...:20`; `...000030...:27,31-33`; `...000024...:19` |
| 11 | أين `slug`؟ | عمود `manuscripts`، يُولّد في `Entity::booted()` | `...000021...:23`; `Entity.php:41-60` |
| 12 | هل `manuscript` مستخدم في `content_nodes`/`versions`/`knowledge_links`؟ | `content_nodes.entity_type` نعم بقيد؛ `versions.versionable_type` نعم بقيد؛ `knowledge_links` بـURN لا morph | `...000030...:89`; `...000024...:58`; `...000046...` |

## 7. الملفات المنتجة

| المسار | المحتوى |
|---|---|
| `docs/كشف-Manuscript/schema.md` | 60 عموداً + التاريخ + `book_id` + الجداول الوسيطة + حقول المحتوى + الفجوات |
| `docs/كشف-Manuscript/data.md` | المصنع والحالات والباذر والأمر وتغطية الحقول وفجوات البيانات |
| `docs/كشف-Manuscript/agents/M3/report.md` | هذا التقرير |

## 8. الفجوات الحرجة (ملخص)

1. `book_id` بلا `book()`/`manuscripts()` = رابط بيانات بلا رابط ORM.
2. حذف Book الناعم يترك مخطوطات تشير إلى كتاب محذوف.
3. حقول المحتوى مزدوجة بين أعمدة `content_nodes` و`metadata`.
4. `versions` غير مرئية من `Manuscript::versions()` بسبب `self::class` مقابل `'manuscript'`.
5. `base_manuscript_id` غير قابل للتعبئة وبلا علاقة، فلا يمكن بناء «النسخة الأصل» عبر Mass assignment.
6. لا migrations تراكمية: أي ترقية مخطط تتطلب إعادة إنشاء الجدول.

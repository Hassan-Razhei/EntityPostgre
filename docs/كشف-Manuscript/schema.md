# مخطط جدول `manuscripts` — كشف M3

> المصادر: المستودعات الثلاثة (bare) في `/tmp/opencode/manuscript-scope/`، ومشروع العمل `/home/z/Documents/0-project/EntityAdapter` (HEAD = `1d8e483` = `postgre/EntityAdapter`).
> النطاق: جدول `manuscripts` وتوابعه فقط. لا كشف مستقل لأي نموذج شقيق؛ تُذكر `books`/`content_nodes` كأطراف أو كجداول حاملة لحقول المحتوى.

## 0. المنهج والأدلة العامة

- كل تعديلات مخطط `manuscripts` تمّت **بتحرير ملف الـcreate نفسه**، لا بإضافة migration جديد. دليل: `git log --all --name-status -- database/migrations/2026_01_01_000021_create_manuscripts_table.php` يُظهر `A` عند `5563536` ثم ثلاثة `M` فقط (`91af14f`, `310b7de`, `14195f6`)، وملف 2025 لا يُظهر أي `ALTER TABLE manuscripts` عدا `serial_number`.
- لا يوجد في مشروع العمل أي migration يمسّ `manuscripts` غير ملف الإنشاء: `grep -rn "manuscripts" database/migrations` يطبع فقط `database/migrations/2026_01_01_000021_create_manuscripts_table.php`.
- المرجع النهائي هو blob `21a55ed9ef22854d0a0b7c527d69e45f0ea46b5b` عند `14195f6`، وهو مطابق حرفياً لملف المشروع.

## 1. سلسلة المخطط التاريخية

| # | commit | التاريخ | المستودع/المرجع | blob | المسار | الأثر |
|---|---|---|---|---|---|---|
| V0 | `4434edf` | 2025-12-26 | zaidd/master | `1751e444a940` | `2025_12_22_232104_create_manuscripts_table.php` | 12 عموداً أولياً |
| V1 | `d311744` | 2025-12-26 | zaidd/master | `fd11678c111e` | نفسه | `+description, cover_path, file_path` |
| V2 | `3f5feb2` | 2025-12-27 | zaidd/master | `762c908bbe24` | نفسه | `century` يصبح nullable |
| V3 | `2e61c7e` | 2025-12-28 | zaidd/master | `4c9be14202c3` | نفسه | `century` نص؛ `+serial_number` بـSQL خام |
| V4 | `4ff4f85` | 2026-01-13 | zaidd/master | `5dcd2884d8fb` | نفسه | 13 عموداً وصفياً جديداً |
| V5 | `aa40d1b` | 2026-02-17 | zaidd/master | `5528da55851d` | نفسه | حذف `author/language/publisher/madhab/century/century_label`؛ إضافة `is_autograph/manuscript_*` |
| V6 | `071fc19` | 2026-09-30 | zaidd/pull/1/head | `f89208a1f267` | `2026_01_01_000021_...` | إعادة بناء؛ حذف الملف القديم |
| V7 | `0506ca5` | 2026-10-02 | zaidd/pull/1/head | `f89208a1f267` | نفسه | مطابق V6 |
| P0 | `5563536` | 2026-10-04 | postgre/EntityAdapter | `f89208a1f267` | نفسه | نسخة الأساس |
| P1 | `91af14f` | 2026-10-13 | postgre/EntityAdapter | `2f93e6582f70` | نفسه | `+status` enum |
| P2 | `310b7de` | 2026-11-29 | postgre/EntityAdapter | `f0f67a9af412` | نفسه | إعادة كتابة كاملة: 60 عموداً و`book_id` |
| P3 | `14195f6` | 2026-11-29 | postgre/EntityAdapter | `21a55ed9ef22` | نفسه | تثبيت FKs الذاتية في `Schema::table` |

**الأدلة:**
1. جدول الـblobs أعلاه مأخوذ من `git rev-parse <commit>:<path>` في المستودعات الثلاثة.
2. `git log --all --format='%h %ad %s' --date=short -- database/migrations/2026_01_01_000021_create_manuscripts_table.php` في `postgre` يعطي الأربعة `5563536, 91af14f, 310b7de, 14195f6`.
3. `git diff 310b7de^ 310b7de -- .../000021...` يُظهر الحذف والإضافة الكاملين، و`git diff 14195f6^ 14195f6` يُظهر نقل الـFKs الذاتية فقط.
4. `git rev-parse 14195f6:...` = `21a55ed9...` وهو نفس محتوى `database/migrations/2026_01_01_000021_create_manuscripts_table.php` في المشروع (123 سطراً).

> ملاحظة بنيوية: لأن التعديل «in-place»، فإن المخطط التاريخي **لا يملك migrations تراكمية**؛ أي قاعدة أُنشئت قبل `310b7de` لا تصل إليها هذه النسخة تلقائياً.

## 2. المخطط النهائي — 60 عموداً

المرجع: `database/migrations/2026_01_01_000021_create_manuscripts_table.php:18-85`.

| # | العمود | النوع | Nullable | Default | Unique/فهرس | التعليق |
|---:|---|---|---|---|---|---|
| 1 | `id` | `uuid` | لا (PK) | — | PK | المعرّف |
| 2 | `serial_number` | `bigInteger` autoIncrement | لا | تسلسلي | unique | الرقم التسلسلي |
| 3 | `canonical_urn` | `string(255)` | نعم | — | unique + فهرس | المعرف الكوني |
| 4 | `title` | `string(500)` | لا | — | — | العنوان |
| 5 | `original_title` | `string(500)` | نعم | — | — | العنوان الأصلي |
| 6 | `slug` | `string(255)` | لا | — | unique | المعرف النصي |
| 7 | `status` | `string(30)` | لا | `draft` | CHECK | حالة النسخة |
| 8 | `code` | `string(50)` | نعم | — | — | الرمز التحقيقي |
| 9 | `catalog_number` | `string(100)` | نعم | — | فهرس | رقم الفهرس |
| 10 | `parts` | `string(255)` | نعم | — | — | أجزاء النسخة |
| 11 | `book_id` | `uuid` (FK) | نعم | — | فهرس مركّب | المصنف الأصل |
| 12 | `base_manuscript_id` | `uuid` (FK) | نعم | — | — | النسخة الأصل |
| 13 | `is_composite` | `boolean` | لا | `false` | — | جزء المجموع |
| 14 | `composite_order` | `integer` | نعم | — | فهرس مركّب | ترتيب الرسالة |
| 15 | `composite_parent_id` | `uuid` (FK) | نعم | — | فهرس مركّب | المخطوط الأم |
| 16 | `is_autograph` | `boolean` | لا | `false` | — | نسخة المؤلف |
| 17 | `completeness_status` | `string(50)` | لا | `complete` | CHECK | حالة اكتمال |
| 18 | `scribe` | `string(255)` | نعم | — | — | كاش نصي |
| 19 | `copy_date` | `string(255)` | نعم | — | — | تاريخ النسخ |
| 20 | `copy_hijri_year` | `integer` | نعم | — | فهرس مركّب | سنة النسخ |
| 21 | `copy_gregorian_year` | `integer` | نعم | — | — | سنة النسخ |
| 22 | `century` | `integer` | نعم | — | فهرس مركّب | القرن |
| 23 | `script_type` | `string(100)` | نعم | — | فهرس مركّب | نوع الخط |
| 24 | `material_type` | `string(100)` | نعم | — | — | مادة الورق |
| 25 | `folios_count` | `integer` | نعم | — | — | عدد الأوراق |
| 26 | `pages_count` | `integer` | لا | `0` | — | عدد الصفحات |
| 27 | `quires_count` | `integer` | نعم | — | — | عدد الكراريس |
| 28 | `lines_per_page` | `integer` | نعم | — | — | عدد الأسطر |
| 29 | `width_cm` | `decimal(5,2)` | نعم | — | — | العرض |
| 30 | `height_cm` | `decimal(5,2)` | نعم | — | — | الارتفاع |
| 31 | `binding_type` | `string(100)` | نعم | — | — | نوع التجليد |
| 32 | `physical_condition` | `string(255)` | نعم | — | — | الحالة الفيزيائية |
| 33 | `has_tashkeel` | `boolean` | لا | `false` | — | النسخة مشكّلة |
| 34 | `has_gold_illumination` | `boolean` | لا | `false` | — | النسخة مذهّبة |
| 35 | `has_marginalia` | `boolean` | لا | `false` | — | حواشي النسخة |
| 36 | `incipit` | `text` | نعم | — | — | البداية |
| 37 | `explicit` | `text` | نعم | — | — | النهاية |
| 38 | `colophon` | `text` | نعم | — | — | خاتمة النساخ |
| 39 | `inscriptions` | `text` | نعم | — | — | القيود |
| 40 | `repository` | `string(255)` | نعم | — | فهرس مركّب | الخزانة |
| 41 | `shelf_mark` | `string(100)` | نعم | — | فهرس مركّب | علامة الرف |
| 42 | `collection_name` | `string(255)` | نعم | — | — | اسم المجموعة |
| 43 | `country` | `string(100)` | نعم | — | — | الدولة |
| 44 | `city` | `string(100)` | نعم | — | — | المدينة |
| 45 | `iiif_manifest_url` | `string(1000)` | نعم | — | — | رابط البيان |
| 46 | `cover_path` | `string(1000)` | نعم | — | — | مسار الغلاف |
| 47 | `file_path` | `string(1000)` | نعم | — | — | مسار الملف |
| 48 | `images_count` | `integer` | لا | `0` | — | عدد الصور |
| 49 | `codicological_records` | `jsonb` | لا | `{}` | GIN | السجلات الكوديكولوجية |
| 50 | `metadata` | `jsonb` | لا | `{}` | GIN | البيانات الوصفية |
| 51 | `language_id` | `uuid` (FK) | نعم | — | — | اللغة |
| 52 | `description` | `text` | نعم | — | — | الوصف |
| 53 | `notes` | `text` | نعم | — | — | الملاحظات |
| 54 | `created_by` | `uuid` (FK) | نعم | — | — | المنشئ |
| 55 | `collated_by` | `uuid` (FK) | نعم | — | — | المقابل |
| 56 | `is_verified` | `boolean` | لا | `false` | — | النسخة معتمدة |
| 57 | `views_count` | `integer` | لا | `0` | — | عدد المشاهدات |
| 58 | `created_at` | `timestampTz(6)` | لا | `CURRENT_TIMESTAMP` | — | تاريخ الإنشاء |
| 59 | `updated_at` | `timestampTz(6)` | لا | `CURRENT_TIMESTAMP` | — | تاريخ التحديث |
| 60 | `deleted_at` | `timestampTz(6)` | نعم | — | — | ختم الحذف |

**الأدلة:**
1. الأعمدة 1–57 في `...000021...:18-80`، والتواريخ 58–60 في `:83-85`.
2. تعليق الجدول `النسخ الخطية` في `...000021...:15`.
3. الافتراضيات `draft/complete/false/0/{}` مأخوذة حرفياً من السطور `24, 34, 30, 33-35, 43, 48-50, 56-57, 70, 73`.

## 3. القيود والفهارس والمفاتيح

### 3.1 المفاتيح الأجنبية (6)

| المفتاح | العمود | الجدول الهدف | onDelete | الدليل |
|---|---|---|---|---|
| `manuscripts_book_id_foreign` | `book_id` | `books.id` | `SET NULL` (`nullOnDelete`) | `...000021...:28` |
| ذاتي | `base_manuscript_id` | `manuscripts.id` | `SET NULL` | `...000021...:97-100` |
| ذاتي | `composite_parent_id` | `manuscripts.id` | `SET NULL` | `...000021...:97-100` |
| `manuscripts_language_id_foreign` | `language_id` | `languages.id` | `SET NULL` | `...000021...:74` |
| `manuscripts_created_by_foreign` | `created_by` | `users.id` | `SET NULL` | `...000021...:77` |
| `manuscripts_collated_by_foreign` | `collated_by` | `users.id` | `SET NULL` | `...000021...:78` |

### 3.2 الفهارس

| الفهرس | الأعمدة | النوع | الدليل |
|---|---|---|---|
| `idx_manuscripts_repo_shelf` | `repository, shelf_mark` | btree | `:88` |
| `idx_manuscripts_catalog` | `catalog_number` | btree | `:89` |
| `idx_manuscripts_composite` | `composite_parent_id, composite_order` | btree | `:90` |
| `idx_manuscripts_century_script` | `century, script_type` | btree | `:91` |
| `idx_manuscripts_year_status` | `copy_hijri_year, status` | btree | `:92` |
| `idx_manuscripts_book_status` | `book_id, status` | btree | `:93` |
| `idx_manuscripts_canonical_urn` | `canonical_urn` | btree | `:94` |
| `idx_manuscripts_codicological_gin` | `codicological_records` | GIN (pgsql) | `:107` |
| `idx_manuscripts_metadata_gin` | `metadata` | GIN (pgsql) | `:108` |

- قيود CHECK: `chk_manuscripts_status` للقيم `draft/typeset/collated/edited/published` (`:105`)، و`chk_manuscripts_completeness` للقيم `complete/fragment/incomplete_beginning/incomplete_end/mutilated` (`:106`).
- Unique: `serial_number` (`:19`)، `canonical_urn` (`:20`)، `slug` (`:23`)، وPK `id` (`:18`).

**ملاحظة تكرار:** `canonical_urn` يحصل على unique index من `->unique()` **و**فهرس صريح `idx_manuscripts_canonical_urn` (`:20` و`:94`) — فهرسان لنفس العمود.

**الأدلة:**
1. سطور الـFKs الثلاثة الأولى في `...000021...:28, 74, 77-78, 97-100`.
2. جدول الفهارس مطابق للسطور `88-94` و`107-108`.
3. قيود CHECK في `:105-106` داخل فرع `pgsql` (`:103`).

## 4. حالة `book_id` بالدليل

| السؤال | الجواب | الدليل |
|---|---|---|
| موجود؟ | نعم، عمود `uuid` | `...000021...:28` |
| nullable؟ | **نعم** (`->nullable()`) | `...000021...:28` |
| NOT NULL؟ | لا | نفسه |
| FK؟ | نعم → `books.id` | `->constrained('books')` |
| onDelete؟ | **`SET NULL`** (`nullOnDelete`) | `->nullOnDelete()` |
| متى ظهر؟ | **`310b7de` (2026-11-29)** فقط | `git log --all -S'book_id' -- 'database/migrations/*create_manuscripts*'` في postgre يعطي 310b7de وحده؛ لا نتائج في zaidd/hassan |
| هل وُجد قبله؟ | لا. آخر نسخة قبله `91af14f` بلا `book_id` | `git show 91af14f:...000021... \| grep book_id` = فارغ |
| علاقة `Manuscript::book()`؟ | **غير موجودة** | `grep -n "function book" app/Models/Manuscript.php` = فارغ |
| عكس `Book::manuscripts()`؟ | **غير موجودة** | `grep -n "manuscripts" app/Models/Book.php` = فارغ |
| هل يضبطه المصنع/الباذر؟ | لا | `database/factories/ManuscriptFactory.php` و`database/seeders/*.php` بلا `book_id` (بحث كامل) |
| هل يغطيه اختبار حذف؟ | لا | `grep -rn "book_id" tests` لا يطابق أي اختبار Manuscript/حذف |

### أثر حذف `Book`

1. **حذف ناعم عادي** (`$book->delete()`): `Book extends Entity` و`Entity` يستخدم `SoftDeletes` (`app/Models/Entity.php:31`)، فلا يُحذف صف `books` ولا يعمل FK؛ يبقى `manuscripts.book_id` مشيراً إلى كتاب محذوف ناعماً. دليل إضافي: `books.deleted_at` موجود (`database/migrations/2026_01_01_000020_create_books_table.php:58`).
2. **حذف قسري** (`forceDelete`): يُنفَّذ `ON DELETE SET NULL` على مستوى PostgreSQL فيصبح `book_id = NULL`، لا تُحذف المخطوطة.
3. **لا cascade ولا restrict** في أي نسخة تاريخية: `grep -n "book_id" ...000021...` يعطي `nullOnDelete` فقط، ولا يوجد `cascadeOnDelete`/`restrictOnDelete` على `book_id`.
4. **لا منطق Eloquent/observer** يعالج أثر حذف Book: لا `book()` في `Manuscript`، ولا ذكر لـ`Manuscript` في `app/Observers/*` بخصوص حذف Book (بحث `grep -rn -i "manuscript" app/Observers` يعطي فقط توليد `code` في `EntityLifecycleObserver` والتدقيق في `EntityAuditObserver`).

**الخلاصة:** `book_id` عمود يتيم على مستوى ORM: DB يضمن SET NULL عند الحذف القسري فقط، والعلاقة النموذجية والعكسية غائبتان، والبيانات المزروعة كلها `NULL`.

## 5. الجداول الوسيطة التي تخص `Manuscript`

لا يوجد جدول باسم `manuscriptable` ولا `manuscript_topic` (بحث `grep -rn "manuscriptable\|manuscript_topic"` في المشروع = فارغ). الربط البوليمورفي الفعلي يتم عبر **6 جداول وسيطة** بمفتاح `string(50)` يحمل alias `manuscript` من `morphMap` (`app/Providers/AppServiceProvider.php:170`):

| # | الجدول | عمود النوع | أعمدة إضافية | PK | FK حذف | الدليل |
|---:|---|---|---|---|---|---|
| 1 | `authorables` | `authorable_type` + `authorable_id` | `author_id`, `is_primary` | مركّب | `author_id → authors` cascade | `...000013...:18-28` + `...000018...:60-62` |
| 2 | `bookables` | `bookable_type` + `bookable_id` | `booker_id`, `role`, `order_index` | مركّب (يشمل role) | `booker_id → bookers` cascade | `...000014...:18-29` + `...000019...:43-45` |
| 3 | `taggables` | `entity_type` + `entity_id` | `tag_id` | مركّب | `tag_id → tags` cascade | `...000029...:18-27` |
| 4 | `categorizables` | `entity_type` + `entity_id` | `category_id` | مركّب | `category_id → categories` cascade | `...000028...:18-27` |
| 5 | `collectables` | `entity_type` + `entity_id` | `collection_id`, `order_column`, `added_at` | مركّب | `collection_id → collections` cascade | `...000030...:18-28` |
| 6 | `seriables` | `entity_type` + `entity_id` | `series_id`, `position` | مركّب | `series_id → series` cascade | `...000031...:18-25` |

- `book_topic` **ليس** وسيطاً للمخطوط: أعمدته `book_id` و`topic_id` فقط مع FK إلى `books` (`database/migrations/2026_01_01_000032_create_book_topic_table.php:18-22`).
- `versions` و`content_nodes` جدولان بوليمورفيان وليسا pivots: `versions` يحمل `versionable_type` (`...000024...:20`) و`content_nodes` يحمل `entity_type` مع CHECK يقبل `manuscript` (`...000030...:28, 89`).

**الأدلة:**
1. جداول الـ6 وسائط مطابقة للملفات `000013/000014/000028/000029/000030/000031` بسطورها المذكورة.
2. `HasPolymorphicRelations::authors()` يستخدم `authorable` و`bookers()` يستخدم `bookable` (`app/Traits/HasPolymorphicRelations.php:35-46`)، و`TaxonomyRelationships::manuscripts()` يستخدم `entity` (`app/Traits/TaxonomyRelationships.php:33-36`).
3. alias `manuscript` مسجّل في `morphMap` (`app/Providers/AppServiceProvider.php:170`)، وقيد `chk_entity_type` يسمح به (`...000030...:89`).
4. تاريخياً: كانت الجداول الستة كلها في ملف واحد `2026_01_01_000040_create_taxonomies_and_authors_pivots_table.php` عند `5563536`، ثم فُصلت في `310b7de` إلى `000013/000014/000028-000032` مع إضافة `is_primary`, `order_index`, `role` check.

## 6. حقول المحتوى: `folio_number` / `page_number` / `transcription_status`

**الخلاصة: الثلاثة ليست أعمدة في `manuscripts` في أي نسخة تاريخية. مكانها النهائي `content_nodes`، مع ازدواج تطبيقي داخل `metadata`.**

| الحقل | في `manuscripts`؟ | في `content_nodes`؟ | Accessor/مسار التطبيق | أول ظهور في `content_nodes` | الدليل |
|---|---|---|---|---|---|
| `folio_number` | **لا** (بحث في ملف 000021 = فارغ) | نعم، `integer nullable` | `HasNodeMetadata::getFolioNumberAttribute` يقرأ `metadata['folio_number']` | 310b7de كعمود؛ قبله metadata فقط | `...000030...:40, 85, 95`; `app/Traits/HasNodeMetadata.php:103-108` |
| `page_number` | **لا** | نعم، `integer nullable` | `HasNodeMetadata::getPageNumberAttribute` من metadata، و`EntityContentService` ينقله إلى metadata ويزيله من الحقول | 310b7de كعمود؛ قبله metadata فقط | `...000030...:42, 86`; `app/Traits/HasNodeMetadata.php:131-136`; `app/Services/EntityContentService.php:100-104` |
| `transcription_status` | **لا** | نعم، `string(30) default draft` + CHECK | لا accessor في Manuscript؛ `HasNodeMetadata` يقرأ metadata | 310b7de كعمود؛ قبله metadata فقط | `...000030...:57, 92`; `app/Traits/HasNodeMetadata.php:170-175` |

### أين كانت قبل `content_nodes`؟

- في `3ccc288` (2026-01-07) كان المحتوى منفصلاً في MongoDB: `migrateManuscripts()` ينقل `folio_number` و`transcription_status` من `EntityContent` إلى `ManuscriptPage` (`database/migrations/2026_01_07_000000_migrate_to_separated_collections.php` عند `3ccc288`).
- أول `content_nodes` عند `071fc19` (2026-09-30) لم يحمل إلا `metadata` مع تعليق صريح: `start_time, end_time, folio_number, image_url...` (`git show 071fc19:...000030...`).
- `310b7de` (2026-11-29) رقّى هذه القيم من metadata إلى أعمدة صريحة في `content_nodes` (السطور 40-42 و57) — **وليس في `manuscripts`**.

### ازدواج التخزين

- العمود موجود في `content_nodes`، لكن مسار الكتابة `EntityContentService::createNode()` يزيل `folio_number`/`page_number` من `$data` ويضعها في `$metadata` (`app/Services/EntityContentService.php:92-104`).
- لذلك تعتمد الاختبارات أحياناً على metadata لا العمود: `tests/Feature/Entities/Manuscripts/ManuscriptContentNodeTest.php:37,48` تنشئ `metadata => ['folio_number' => '1أ']` وتتوقع `$retrievedPage->folio_number`.
- `SyncManuscriptPages` يصرّح: «page_number مخزّنة في metadata JSONB (PostgreSQL) وليس عمود مباشر» (`app/Console/Commands/SyncManuscriptPages.php:237-239`)، رغم وجود عمود `page_number` في المخطط.

**الأدلة (≥3):**
1. `grep -n "folio_number\|page_number\|transcription_status" database/migrations/2026_01_01_000021_create_manuscripts_table.php` = لا نتائج.
2. `...000030...:40-42,57` تعرّف الأعمدة الثلاثة في `content_nodes`.
3. `git log --all -S'folio_number' -- 'database/migrations/*manuscripts*'` = لا نتائج في المستودعات الثلاثة.
4. `EntityContentService:92-104` و`SyncManuscriptPages:237-239` يثبتان مسار metadata.

## 7. `canonical_urn` و`path`

| الحقل | `manuscripts` | `content_nodes` | `versions` | الدليل |
|---|---|---|---|---|
| `canonical_urn` | نعم، `string(255) nullable unique` منذ `310b7de` | نعم، `string(255) nullable unique` | نعم، `string(255) nullable unique` | `...000021...:20`; `...000030...:27`; `...000024...:19` |
| `path` | **لا يوجد إطلاقاً** | نعم، `text` لغير pgsql و`LTREE` لـpgsql | لا | `...000030...:31-33,77-78`; بحث `-S"string('path'"` في ملفات manuscripts = فارغ |

- `canonical_urn` ليس حصراً على `manuscripts`؛ هو موجود على ثلاثة مستويات (الكيان، العقدة، الطبعة). لا يوجد قيد-cross-table يربطها.
- `path` هرميّ للعقد فقط، وليس للمخطوطة ككيان.

**الأدلة:**
1. `database/migrations/2026_01_01_000021_create_manuscripts_table.php:20` (عمود) و`:94` (فهرس).
2. `database/migrations/2026_01_01_000030_create_content_nodes_table.php:27` (canonical) و`:31-33` + `:77-78` (path/LTREE).
3. `git show 310b7de -- .../000021...` يُظهر إضافة `canonical_urn` لأول مرة؛ و`git show 310b7de -- .../000030...` يُظهر إضافة `path` لأول مرة.
4. `git log --all -S"string('path'" -- 'database/migrations/*manuscripts*'` في المستودعات الثلاثة = فارغ.

## 8. تطور الأعمدة: أول ظهور / تغيير / حذف

### 8.1 أول ظهور لكل عمود نهائي

| أول ظهور | الأعمدة |
|---|---|
| `4434edf` (2025-12-26) | `id`, `title`, `slug`, `century` (integer), `created_at`, `updated_at`, `deleted_at` |
| `d311744` (2025-12-26) | `description`, `cover_path`, `file_path` |
| `2e61c7e` (2025-12-28) | `serial_number` (بـSQL خام) |
| `4ff4f85` (2026-01-13) | `original_title`, `code`, `catalog_number`, `parts`, `scribe`, `copy_date`, `script_type`, `lines_per_page`, `inscriptions`, `notes` |
| `aa40d1b` (2026-02-17) | `is_autograph` |
| `91af14f` (2026-10-13) | `status` (enum) |
| `310b7de` (2026-11-29) | الباقي (37 عموداً): `canonical_urn`, `book_id`, `base_manuscript_id`, `is_composite`, `composite_order`, `composite_parent_id`, `completeness_status`, `copy_hijri_year`, `copy_gregorian_year`, `material_type`, `folios_count`, `pages_count`, `quires_count`, `width_cm`, `height_cm`, `binding_type`, `physical_condition`, `has_tashkeel`, `has_gold_illumination`, `has_marginalia`, `incipit`, `explicit`, `colophon`, `repository`, `shelf_mark`, `collection_name`, `country`, `city`, `iiif_manifest_url`, `images_count`, `codicological_records`, `metadata`, `language_id`, `created_by`, `collated_by`, `is_verified`, `views_count` |

### 8.2 تغييرات النوع/القيود

| العمود | التغيير | commit |
|---|---|---|
| `century` | `integer NOT NULL` → `integer nullable` | `3f5feb2` |
| `century` | `integer` → `string` | `2e61c7e` |
| `century` | `string` → `integer nullable` | `310b7de` |
| `status` | enum → `string(30)` + CHECK | `310b7de` |
| `serial_number` | `ALTER TABLE ... AUTO_INCREMENT` خام → `bigInteger()->autoIncrement()` أصلي | `071fc19` |
| `slug` | `unique()` + `index()` مكرر → `unique()` فقط | `310b7de` |
| `base_manuscript_id`, `composite_parent_id` | `foreignUuid()->constrained()` داخل create → `uuid` ثم FK في `Schema::table` | `14195f6` |
| `timestamps` | `timestamps()` → `timestampTz(6)->useCurrent()` | `310b7de` |
| النصوص | أطوال ضمنية → `string(500/255/100/50/1000)` و`text` | `310b7de` |

### 8.3 أعمدة حُذفت أو أُعيد تسميتها (إعادة كتابة `310b7de`)

| العمود القديم | أول ظهور | آخر ظهور | البديل النهائي |
|---|---|---|---|
| `author` | `4434edf` | `91af14f` | حُذف (الربط عبر `authorables`) |
| `language` | `4434edf` | `91af14f` | `language_id` FK |
| `publisher` | `4434edf` | `91af14f` | حُذف |
| `madhab` | `4ff4f85` | `aa40d1b` | حُذف |
| `century_label` | `4ff4f85` | `4ff4f85` | أُعيدت تسميته `manuscript_century_label` في `aa40d1b` ثم حُذف |
| `manuscript_century` | `aa40d1b` | `91af14f` | `century` |
| `manuscript_century_label` | `aa40d1b` | `91af14f` | حُذف |
| `manuscript_start` | `aa40d1b` | `91af14f` | `incipit` |
| `manuscript_end` | `aa40d1b` | `91af14f` | `explicit` |
| `dimensions` | `4ff4f85` | `91af14f` | `width_cm` + `height_cm` |
| `pages` | `4434edf` | `91af14f` | `pages_count` |
| `location` | `4434edf` | `91af14f` | `repository` |

**الأدلة:**
1. `git diff 4434edf^ 4434edf` (الإنشاء)، و`git diff d311744^ d311744`، و`git diff 3f5feb2^ 3f5feb2`، و`git diff 2e61c7e^ 2e61c7e`.
2. `git diff 4ff4f85^ 4ff4f85` و`git diff aa40d1b^ aa40d1b` يُظهران الإضافات والحذف الصريح (`-author`, `-madhab`, `-century`, `-language`, `-publisher`).
3. `git diff 310b7de^ 310b7de` يُظهر الحذف الكامل وإعادة التسمية الدلالية (`pages`→`pages_count`, `location`→`repository`, `dimensions`→`width_cm/height_cm`, `manuscript_start/end`→`incipit/explicit`).
4. `git diff 14195f6^ 14195f6` يُظهر نقل الـFKs الذاتية فقط دون تغيير الأعمدة.

## 9. مقارنة مخطط EntityAdapter الحالي بالتاريخ

| المعيار | التاريخ (آخر نسخة قبل 310b7de = `91af14f`) | الحالي (`EntityAdapter` / `14195f6`) |
|---|---|---|
| عدد الأعمدة | 29 | **60** |
| `book_id` | غير موجود | موجود، nullable، FK `SET NULL` |
| `canonical_urn` | غير موجود | موجود unique |
| مراجع ذاتية | لا | `base_manuscript_id`, `composite_parent_id` بـFK `SET NULL` |
| حقول المحتوى (`folio/page/transcription`) | لا؛ كانت في `content_nodes.metadata` | لا؛ مكانها `content_nodes` (عمود + metadata) |
| `status` | enum 5 قيم | `string(30)` + CHECK |
| `serial_number` | `bigInteger autoIncrement` | نفسه |
| `pages`/`location`/`dimensions` | أعمدة مباشرة | استُبدلت بـ`pages_count`/`repository`/`width_cm,height_cm` |
| `author`/`language`/`publisher` | أعمدة نصية | محذوفة؛ `language_id` FK؛ المؤلفون عبر `authorables` |
| أنواع PostgreSQL | `jsonb` غير مستخدم في الجدول | `jsonb` + `timestampTz` + LTREE للعقد |

- الملف الحالي مطابق تماماً لـ`14195f6` (blob `21a55ed9...`)، أي أن `EntityAdapter` لم يُدخل أي تعديل إضافي على `manuscripts` بعد تثبيت المخطط.
- لا توجد أي migration لاحقة `ALTER TABLE manuscripts` في المشروع: `grep -rn "manuscripts" database/migrations` يطبع ملف الإنشاء فقط.

**الأدلة:**
1. `git show 91af14f:database/migrations/2026_01_01_000021_create_manuscripts_table.php` = 29 عموداً، بلا `book_id/canonical_urn`.
2. `git show 14195f6:...` = 60 عموداً.
3. `git rev-parse 14195f6:...` = `21a55ed9ef22854d0a0b7c527d69e45f0ea46b5b` = blob ملف المشروع.
4. `grep -rn "manuscripts" database/migrations` في المشروع = ملف واحد.

## 10. الفجوات

1. **`book_id` بلا علاقة:** العمود قابل للتعبئة (`app/Models/Manuscript.php:35`) لكن `Manuscript::book()` و`Book::manuscripts()` غير موجودتين، فلا يمكن الوصول للكتاب من المخطوطة عبر Eloquent. (المصدر: بحث الدالتين = فارغ).
2. **`base_manuscript_id` غير قابل للتعبئة وبلا علاقة:** ليس في `$fillable` (السطور 28-81) ولا توجد دالة `baseManuscript()`.
3. **`composite_parent_id` قابل للتعبئة بلا علاقة:** السطر 65 فقط، ولا دالة علاقة.
4. **حذف Book الناعم لا يفرّغ `book_id`:** `nullOnDelete` لا يعمل إلا مع الحذف القسري؛ لا اختبار يغطي الحالة.
5. **تكرار فهرس `canonical_urn`:** unique + فهرس صريح (`:20` و`:94`).
6. **ازدواج حقول المحتوى:** أعمدة `folio_number/page_number/transcription_status` في `content_nodes` + نفس القيم في `metadata` عبر `EntityContentService` (`:92-104`).
7. **ازدواج دلالة الحالة:** `manuscripts.status` (دورة حياة النسخة) و`content_nodes.transcription_status` (دورة التفريغ) يتشاركان `draft/published` بلا قيد يربطهما.
8. **`versions.versionable_type` غير متسق مع العلاقة:** الباذر يكتب `'manuscript'` (`app/Console/Commands/SeedRealisticData.php:664-666`)، بينما `Manuscript::versions()` يفلتر `self::class` (`app/Models/Manuscript.php:231-235`)، وقيد `chk_versions_type` يسمح بـ`'manuscript'` فقط (`database/migrations/2026_01_01_000024_create_versions_table.php:58`). النتيجة: `$manuscript->versions` لا يرى الصفوف المزروعة.
9. **لا `manuscript_topic`:** الموضوعات تربط المخطوطات فقط عبر `taggables/categorizables` العامة، و`book_topic` خاص بالكتب.
10. **التعديلات in-place:** لا يمكن ترقية قاعدة قائمة من V5 إلى V6/V7 دون إعادة إنشاء الجدول؛ لا migrations تراكمية.

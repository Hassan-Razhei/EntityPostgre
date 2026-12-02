# مخطط جدول `books` وتطوّره — الوكيل B3

> **النطاق:** جدول `books`، الجداول الوسيطة التي تخصّ `Book`، ومقارنة نسخة مشروع العمل الحالية بالتاريخ.
> **المصادر:** المستودعات الثلاثة `zaidd` و`hassan` و`postgre` (كل المراجع)، ومشروع العمل `/home/z/Documents/0-project/EntityAdapter` عند `HEAD = 1d8e483` (2026-11-30).
> **حدود:** لا تحليل لـ`Manuscript`/`Audio`/`Video`/`ContentNode` ككشوف مستقلة؛ تُذكر أسماؤها فقط عند الاقتضاء.
> **قاعدة الدليل:** كل ادعاء حالي بـ`path:line`، وكل ادعاء تاريخي بـ`commit` أو `blob`. أوامر التحقق في القسم 7.

---

## 0. ملخص تنفيذي

| البند | النتيجة | الدليل |
|---|---|---|
| عدد أعمدة `books` النهائية | **33 عموداً** | `database/migrations/2026_01_01_000020_create_books_table.php:18-58` |
| عدد نسخ مخطط `books` المستقلة تاريخياً | **7 نسخ** (blobs) | القسم 2 |
| الجداول الوسيطة النهائية | **3**: `authorables`، `bookables`، `book_topic` | `000013:14`، `000014:14`، `000032:14` |
| `versionables` | **غير موجود** | بحث جميع المراجع + المشروع (القسم 5.7) |
| `versions` | علاقة بوليمورفية `versionable_type/versionable_id`، وليست جدولاً وسيطاً | `000024:20-21` |
| مفتاح في `$fillable` بلا عمود | **لا يوجد**؛ كل المفاتيح العشرة لها أعمدة | `app/Models/Book.php:25-36` مقابل `000020:18-58` |
| أعمدة مهمة خارج `$fillable` | 20 عموداً (القسم 6.2) | `000020:20-55` |

---

## 1. الأعمدة النهائية لجدول `books` (33)

الملف الحالي: `database/migrations/2026_01_01_000020_create_books_table.php`، والـblob المطابق في المستودع `fa8bf884f19cc150fde2954a06f833f6aba3f01a` (commit `310b7de`، و`HEAD`).

| # | العمود | النوع (Laravel/PostgreSQL) | Null | Default | قيد/فهرس | التعليق | أول ظهور | السطر الحالي |
|---:|---|---|---|---|---|---|---|---|
| 1 | `id` | `uuid` | لا | — | **PK** | المعرّف | `4434edf` (blob `12fc807`) | `:18` |
| 2 | `serial_number` | `bigInteger` + `autoIncrement` | لا | تسلسلي | **UNIQUE** | الرقم التسلسلي | `2e61c7e` (blob `898fac9`) | `:19` |
| 3 | `canonical_urn` | `string(255)` | نعم | — | **UNIQUE** | المعرف الكوني | `310b7de` (blob `fa8bf88`) | `:20` |
| 4 | `title` | `string(500)` | لا | — | — | العنوان | `4434edf` | `:21` |
| 5 | `subtitle` | `string(500)` | نعم | — | — | العنوان الفرعي | `310b7de` | `:22` |
| 6 | `original_title` | `string(500)` | نعم | — | — | العنوان الأصلي | `310b7de` | `:23` |
| 7 | `slug` | `string(255)` | لا | — | **UNIQUE** | المعرف النصي | `4434edf` | `:24` |
| 8 | `isbn` | `string(20)` | نعم | — | **UNIQUE** | الرقم الدولي | `4434edf` | `:25` |
| 9 | `author` | `string(255)` | نعم | — | — | كاش نصي | `4434edf` (أصبح nullable في `3f5feb2`) | `:26` |
| 10 | `author_death_hijri_year` | `integer` | نعم | — | فهرس `idx_books_author_death_year` | سنة الوفاة | `310b7de` | `:27` |
| 11 | `volumes_count` | `integer` | لا | `1` | — | عدد المجلدات | `310b7de` | `:28` |
| 12 | `pages_count` | `integer` | لا | `0` | — | عدد الصفحات | `310b7de` | `:29` |
| 13 | `status` | `string(30)` | لا | `'draft'` | **CHECK** `chk_books_status` + فهرس مركّب | حالة المصنف | `91af14f` (enum) ثم `string` في `310b7de` | `:30` |
| 14 | `original_language_id` | `uuid` | نعم | — | **FK** → `languages` (`nullOnDelete`) | اللغة الأصلية | `310b7de` | `:31` |
| 15 | `translation_language_id` | `uuid` | نعم | — | **FK** → `languages` (`nullOnDelete`) | لغة الترجمة | `310b7de` | `:32` |
| 16 | `ddc_number` | `string(50)` | نعم | — | — | رقم تصنيف | `310b7de` | `:33` |
| 17 | `lc_classification` | `string(50)` | نعم | — | — | تصنيف مكتبة | `310b7de` | `:34` |
| 18 | `abstract` | `text` | نعم | — | — | المستخلص العلمي | `310b7de` | `:37` |
| 19 | `description` | `text` | نعم | — | — | الوصف | `d311744` (كان `longText`) | `:38` |
| 20 | `cover_path` | `string(1000)` | نعم | — | — | مسار الغلاف | `d311744` | `:41` |
| 21 | `file_path` | `string(1000)` | نعم | — | — | مسار الملف | `d311744` | `:42` |
| 22 | `license_type` | `string(50)` | لا | `'public_domain'` | — | نوع الترخيص | `310b7de` | `:43` |
| 23 | `copyright_status` | `string(50)` | لا | `'unknown'` | — | حالة حقوق | `310b7de` | `:44` |
| 24 | `metadata` | `jsonb` | لا | `'{}'` | **GIN** `idx_books_metadata_gin` (pgsql) | البيانات الوصفية | `310b7de` | `:47` |
| 25 | `created_by` | `uuid` | نعم | — | **FK** → `users` (`nullOnDelete`) | المنشئ | `310b7de` | `:48` |
| 26 | `reviewed_by` | `uuid` | نعم | — | **FK** → `users` (`nullOnDelete`) | المراجع المعتمد | `310b7de` | `:49` |
| 27 | `reviewed_at` | `timestampTz(6)` | نعم | — | — | تاريخ المراجعة | `310b7de` | `:52` |
| 28 | `is_featured` | `boolean` | لا | `false` | ضمن `idx_books_status_featured` | المصنف مميز | `310b7de` | `:53` |
| 29 | `views_count` | `integer` | لا | `0` | — | عدد المشاهدات | `310b7de` | `:54` |
| 30 | `citations_count` | `integer` | لا | `0` | — | عدد الاستشهادات | `310b7de` | `:55` |
| 31 | `created_at` | `timestampTz(6)` | لا | `CURRENT_TIMESTAMP` | فهرس `idx_books_created_at` | تاريخ الإنشاء | `4434edf` (كان `timestamps()` nullable) | `:56` |
| 32 | `updated_at` | `timestampTz(6)` | لا | `CURRENT_TIMESTAMP` | — | تاريخ التحديث | `4434edf` | `:57` |
| 33 | `deleted_at` | `timestampTz(6)` | نعم | — | Soft Deletes | ختم الحذف | `4434edf` | `:58` |

> **ملاحظة على `status`:** القيمة النصية المسموحة يحكمها `CHECK` فقط عندما يكون الاتصال `pgsql` (`000020:68-76`)؛ العمود نفسه `string(30)` وليس `enum` في النسخة الحالية.

> **`database/schema/`:** غير موجود في مشروع العمل (`ls database/schema` → `No such file or directory`)، فلا يوجد ملف schema dump بديل يُقارن به؛ الاعتماد على ملفات المهاجرات وحدها.

---

## 2. تطوّر المخطط عبر الزمن (7 blobs)

### 2.1 جدول المراحل

| # | المرحلة | الـcommit | التاريخ | الملف/الـblob | الأعمدة | التغيير |
|---:|---|---|---|---|---:|---|
| 1 | التأسيس | `4434edf` | 2025-12-26 | `2025_12_22_222951_create_books_table.php` / `12fc807` | 8 | `id`, `title`, `slug`, `author`, `isbn`, `timestamps`, `softDeletes` |
| 2 | ملفات الأصل | `d311744` | 2025-12-26 | `1e7cd11` | 11 | +`description` (`longText`), `cover_path`, `file_path` |
| 3 | `author` اختياري | `3f5feb2` | 2025-12-27 | `bb5acb0` | 11 | `author` من NOT NULL إلى nullable |
| 4 | الرقم التسلسلي | `2e61c7e` | 2025-12-28 | `898fac9` | 12 | +`serial_number` عبر `DB::statement` بعد `id` |
| 5 | إعادة بناء PostgreSQL | `071fc19` | 2026-09-30 | `2026_01_01_000020` / `2e406dc` | 12 | إعادة ترقيم الملف ونقل `serial_number` إلى Blueprint؛ لا تغيير دلالي |
| 6 | حالة دورة الحياة | `91af14f` | 2026-10-13 | `6de80b2` | 13 | +`status` كـ`enum` بقيم سبع + فهرس |
| 7 | المخطط الوصفي الكامل | `310b7de` | 2026-11-29 | `fa8bf88` | **33** | +20 عموداً، تحويل `status` إلى `string(30)` + CHECK، فهارس/FKs/GIN |

**أدلة:**
- `git -C zaidd.git show d311744 -- database/migrations/2025_12_22_222951_create_books_table.php` يظهر إضافة `description`/`cover_path`/`file_path` (blob `12fc807` → `1e7cd11`).
- `git -C zaidd.git show 3f5feb2 -- ...` يظهر `- $table->string('author');` و`+ $table->string('author')->nullable();` (blob `1e7cd11` → `bb5acb0`).
- `git -C zaidd.git show 2e61c7e -- ...` يضيف `DB::statement('ALTER TABLE books ADD serial_number BIGINT UNSIGNED NOT NULL AUTO_INCREMENT UNIQUE AFTER id')` (blob `bb5acb0` → `898fac9`:32).
- `git -C zaidd.git show 071fc19 -- database/migrations/2026_01_01_000020_create_books_table.php` ملف جديد blob `2e406dc`.
- `git -C postgre.git show 91af14f -- database/migrations/2026_01_01_000020_create_books_table.php` يضيف سطر `enum('status', [...])` (blob `2e406dc` → `6de80b2`:17).
- `git -C postgre.git show 310b7de -- database/migrations/2026_01_01_000020_create_books_table.php` يعيد كتابة الجدول من 13 إلى 33 عموداً (blob `6de80b2` → `fa8bf88`).

### 2.2 تغييرات النوع/الاسم/الحذف

| العمود | من | إلى | المرحلة | الدليل |
|---|---|---|---|---|
| `author` | `string` NOT NULL | `string` NULL | `3f5feb2` | diff أعلاه |
| `serial_number` | SQL خام `BIGINT UNSIGNED ... AUTO_INCREMENT UNIQUE` | `bigInteger()->autoIncrement()->unique()` | `071fc19` | `2e406dc:12` مقابل `898fac9:32` |
| `status` | `enum` بسبع قيم | `string(30)` + CHECK | `310b7de` | `6de80b2:17` مقابل `fa8bf88:30,70` |
| `title` | `string` (255) | `string(500)` | `310b7de` | `fa8bf88:21` |
| `description` | `longText` | `text` | `310b7de` | `fa8bf88:38` |
| `cover_path` / `file_path` | `string` (255) | `string(1000)` | `310b7de` | `fa8bf88:41-42` |
| `created_at` / `updated_at` | `timestamps()` nullable | `timestampTz(6)` + `useCurrent()` | `310b7de` | `fa8bf88:56-57` |
| أي عمود محذوف من `books` | — | **لا يوجد** | — | مقارنة blobs `12fc807`→`fa8bf88` |
| أي عمود أُعيدت تسميته | — | **لا يوجد** | — | مقارنة blobs نفسها |

**الأعمدة العشرون المضافة دفعة واحدة في `310b7de`:** `canonical_urn`, `subtitle`, `original_title`, `author_death_hijri_year`, `volumes_count`, `pages_count`, `original_language_id`, `translation_language_id`, `ddc_number`, `lc_classification`, `abstract`, `license_type`, `copyright_status`, `metadata`, `created_by`, `reviewed_by`, `reviewed_at`, `is_featured`, `views_count`, `citations_count` (`fa8bf88:20-55`).

---

## 3. القيود (Constraints)

### 3.1 النسخة الحالية

| النوع | الاسم/الأعمدة | السلوك | الدليل |
|---|---|---|---|
| PK | `books.id` | مفتاح أساسي UUID | `000020:18` |
| UNIQUE | `books.serial_number` | تفرّد الرقم التسلسلي | `:19` |
| UNIQUE | `books.canonical_urn` | تفرّد المعرف الكوني | `:20` |
| UNIQUE | `books.slug` | تفرّد المعرف النصي | `:24` |
| UNIQUE | `books.isbn` | تفرّد ISBN | `:25` |
| CHECK | `chk_books_status` | `status IN ('draft','transcribed','verified','revised','curriculum','scholarly','published')` | `:70` (pgsql فقط) |
| FK | `books.original_language_id` → `languages.id` | `nullOnDelete` | `:31` |
| FK | `books.translation_language_id` → `languages.id` | `nullOnDelete` | `:32` |
| FK | `books.created_by` → `users.id` | `nullOnDelete` | `:48` |
| FK | `books.reviewed_by` → `users.id` | `nullOnDelete` | `:49` |

**تاريخياً:** في المراحل 1–6 كانت القيود: PK على `id`، وUNIQUE على `slug` و`isbn` (منذ `4434edf`)، وUNIQUE على `serial_number` (منذ `2e61c7e`). لا CHECK ولا FK على `books` قبل `310b7de`.
- الدليل: `12fc807:15-19` (PK + unique slug/isbn)، `898fac9:32` (unique serial)، `6de80b2:11-24` (لا CHECK/FK).

### 3.2 قيود الجداول الوسيطة

| الجدول | PK | CHECK | FK | الدليل |
|---|---|---|---|---|
| `authorables` | `(author_id, authorable_type, authorable_id)` | — | `author_id` → `authors.id` `cascadeOnDelete` | `000013:27`، `000018:60-62` |
| `bookables` | `(booker_id, bookable_type, bookable_id, role)` | `role IN (contributor, investigator, scribe, translator, reviser, reader, commentator, preface_writer)` | `booker_id` → `bookers.id` `cascadeOnDelete` | `000014:28,33`، `000019:43-45` |
| `book_topic` | `(book_id, topic_id)` | — | `book_id` → `books.id`، `topic_id` → `topics.id`، كلاهما `cascadeOnDelete` | `000032:18-23` |

**ملاحظة ترتيب:** `authorables` يُنشأ في `000013` قبل `authors` (`000018`)، و`bookables` في `000014` قبل `bookers` (`000019`)؛ لذلك أُضيفت مفاتيحهما الأجنبية لاحقاً في مهاجرتي `authors`/`bookers` (`000018:59-62`، `000019:42-45`).

---

## 4. الفهارس

### 4.1 النسخة الحالية

| الفهرس | الأعمدة | النوع | الدليل |
|---|---|---|---|
| `books_pkey` (ضمني) | `id` | PK | `000020:18` |
| `books_serial_number_unique` (ضمني) | `serial_number` | UNIQUE btree | `:19` |
| `books_canonical_urn_unique` (ضمني) | `canonical_urn` | UNIQUE btree | `:20` |
| `books_slug_unique` (ضمني) | `slug` | UNIQUE btree | `:24` |
| `books_isbn_unique` (ضمني) | `isbn` | UNIQUE btree | `:25` |
| `idx_books_status_featured` | `(status, is_featured)` | btree مركّب | `:61` |
| `idx_books_language_status` | `(original_language_id, status)` | btree مركّب | `:62` |
| `idx_books_author_death_year` | `author_death_hijri_year` | btree | `:63` |
| `idx_books_canonical_urn` | `canonical_urn` | btree (زائد عن UNIQUE) | `:64` |
| `idx_books_created_at` | `created_at` | btree | `:65` |
| `idx_books_metadata_gin` | `metadata` | GIN (pgsql) | `:71` |

### 4.2 تطور الفهارس

| المرحلة | الفهارس | الدليل |
|---|---|---|
| `4434edf` | UNIQUE `slug`, UNIQUE `isbn`, فهرس `slug`, فهرس `author`, فهرس `created_at` | `12fc807:17-19,24-26` |
| `1e7cd11` / `bb5acb0` | نفسها | `1e7cd11:17-19,27-29`، `bb5acb0:18-19,27-29` |
| `898fac9` / `2e406dc` | + UNIQUE `serial_number`؛ إبقاء فهرس `slug` و`author` و`created_at` | `898fac9:32`، `2e406dc:12-23` |
| `6de80b2` | + فهرس منفرد على `status` | `6de80b2:17` |
| `fa8bf88` | UNIQUE الأربعة + 5 فهارس btree + GIN؛ **أُسقط** فهرس `author` المنفرد، وفهرس `slug` الصريح (بقي UNIQUE)، وفهرس `status` المنفرد (استُبدل بمركّب يبدأ بـ`status`) | `fa8bf88:60-65,71` |

**دليل الإسقاط:** الفهرس `author` موجود في `6de80b2:15` (`->index()`) ولا يقابله أي فهرس على `author` في `fa8bf88:60-65`. وفهرس `status` المنفرد في `6de80b2:17` لا يقابله فهرس منفرد في `fa8bf88`.

---

## 5. الجداول الوسيطة والجداول المرتبطة

### 5.1 `authorables` (النهائي)

| العمود | النوع | Null | Default | ملاحظة | الدليل |
|---|---|---|---|---|---|
| `author_id` | `uuid` | لا | — | FK → `authors.id` cascade | `000013:18`، `000018:61` |
| `authorable_type` | `string(50)` | لا | — | نوع الأصل (يشمل `book`) | `000013:19` |
| `authorable_id` | `uuid` | لا | — | معرف الأصل | `000013:20` |
| `is_primary` | `boolean` | لا | `true` | المؤلف الرئيسي | `000013:21` |
| `created_at` | `timestampTz(6)` | لا | `CURRENT_TIMESTAMP` | — | `000013:24` |

- PK: `(author_id, authorable_type, authorable_id)` (`000013:27`).
- فهرس: `idx_authorables_entity (authorable_type, authorable_id)` (`000013:28`).
- **التاريخ:** لم يكن موجوداً قبل `071fc19`؛ ظهر أولاً داخل `2026_01_01_000040_create_taxonomies_and_authors_pivots_table.php:11-15` بـ`uuidMorphs('authorable')` + `foreignUuid('author_id')` + PK، ثم فُصل إلى `000013` في `310b7de`، وأُزيلت FK المباشرة منه في `14195f6` وأُعيدت في مهاجرة `authors` (`000018:59-62`).
- **السابق المستبدل:** `author_book` في `1aa7fa5:2025_12_28_152000_create_authors_table.php:21-25` (أعمدة `book_id`/`author_id` + PK)، حُذف في `071fc19`.

**أدلة:**
- `git -C zaidd.git show 1aa7fa5:database/migrations/2025_12_28_152000_create_authors_table.php | nl -ba` → `author_book` في 21-25.
- `git -C zaidd.git show 071fc19:database/migrations/2026_01_01_000040_create_taxonomies_and_authors_pivots_table.php | nl -ba` → `authorables` في 11-15.
- `git -C postgre.git show 310b7de --stat` → حذف `000040` وإضافة `000013_create_authorables_table.php`.

### 5.2 `bookables` (النهائي)

| العمود | النوع | Null | Default | ملاحظة | الدليل |
|---|---|---|---|---|---|
| `booker_id` | `uuid` | لا | — | FK → `bookers.id` cascade | `000014:18`، `000019:44` |
| `bookable_type` | `string(50)` | لا | — | نوع الأصل (يشمل `book`) | `000014:19` |
| `bookable_id` | `uuid` | لا | — | معرف الأصل | `000014:20` |
| `role` | `string(50)` | لا | **بلا default** | دور المساهم | `000014:21` |
| `order_index` | `integer` | لا | `0` | ترتيب المساهم | `000014:22` |
| `created_at` | `timestampTz(6)` | لا | `CURRENT_TIMESTAMP` | — | `000014:25` |

- PK: `(booker_id, bookable_type, bookable_id, role)` (`000014:28`).
- فهرس: `idx_bookables_entity (bookable_type, bookable_id, role)` (`000014:29`).
- CHECK: `chk_bookables_role` بثماني قيم (`000014:33`، pgsql فقط).

**التاريخ:**
- `1aa7fa5:2025_12_28_152000_create_bookers_table.php:22-28`: `booker_id` FK + `uuidMorphs('bookable')` + `role` default `'contributor'` + فهرس `(booker_id, bookable_type)`.
- `071fc19:000040:18-23`: الشكل نفسه تقريباً.
- `310b7de`: الشكل النهائي أعلاه؛ أُضيف `order_index` و`created_at` وPK رباعي وCHECK، وأُزيل default `'contributor'`.

**أدلة:** الأوامر أعلاه + `git -C zaidd.git show 1aa7fa5:...bookers... | nl -ba`.

### 5.3 `book_topic` (النهائي)

| العمود | النوع | Null | ملاحظة | الدليل |
|---|---|---|---|---|
| `book_id` | `uuid` | لا | FK → `books.id` cascade | `000032:18` |
| `topic_id` | `uuid` | لا | FK → `topics.id` cascade | `000032:19` |

- PK: `(book_id, topic_id)` (`000032:22`).
- فهرس إضافي: `idx_book_topic_topic (topic_id)` (`000032:23`).
- لا timestamps ولا CHECK.

**التاريخ:**
- `1aa7fa5:2025_12_28_152001_create_topics_table.php:21-25`: أول ظهور، بنفس العمودين وPK وFK، بلا فهرس `topic_id` إضافي.
- `071fc19:000040:69-73`: أُعيد إنشاؤه بنفس الشكل بعد إعادة البناء.
- `310b7de:000032`: أُفرد في ملف مستقل وأُضيف `idx_book_topic_topic`.

**أدلة:** `git show 1aa7fa5:...topics...`، `git show 071fc19:...000040...`، و`git show 310b7de:database/migrations/2026_01_01_000032_create_book_topic_table.php`.

### 5.4 `versions` (ليست وسيطة، لكنها تحمل `book` بوليمورفياً)

| المرحلة | العمود الرابط | الدليل |
|---|---|---|
| `1aa7fa5` (2025-12-28) | `book_id` → `books.id` `cascadeOnDelete` + فهرس `book_id` | `1aa7fa5:2025_12_28_152001_create_versions_table.php:14,35` |
| `071fc19` (2026-09-30) | `uuidMorphs('versionable')` → `versionable_type` + `versionable_id` | `071fc19:2026_01_01_000024_create_versions_table.php:12` |
| `310b7de` (النهائي) | `versionable_type string(50)` + `versionable_id uuid` + فهرس `idx_versions_entity` + CHECK `versionable_type IN ('book','manuscript','audio','video')` | `000024:20-21,52,58` |

- **لا يوجد جدول `versionables`**؛ العلاقة `morphMany` مباشرة عبر العمودين (`app/Traits/HasPolymorphicRelations.php:27-30`).
- المقارنة تُظهر تحولاً واضحاً من `book_id` إلى بوليمورفي، وليس جدولاً وسيطاً.

### 5.5 `bookers` (جدول كيان داعم وليس وسيطاً)

- الحالي: 14 عموداً: `id`, `serial_number`, `canonical_urn`, `name`, `full_name`, `slug`, `type`, `death_hijri_year`, `country`, `bio`, `metadata`, `created_at`, `updated_at`, `deleted_at` (`000019:18-35`)؛ CHECK على `type` (`:48`)؛ GIN على `metadata` (`:49`).
- التاريخي: `id`, `serial_number`, `name`, `slug`, timestamps, `deleted_at` فقط (`1aa7fa5:...bookers...:11-20`)، ثم توسّع في `310b7de`.

### 5.6 `author_book` (وسيط تاريخي مُستبدل)

| العمود | النوع | القيد | الدليل |
|---|---|---|---|
| `book_id` | `foreignUuid` | FK → `books.id` cascade | `1aa7fa5:...authors...:22` |
| `author_id` | `foreignUuid` | FK → `authors.id` cascade | `:23` |
| PK | `(book_id, author_id)` | — | `:24` |

- حُذف في `071fc19` واستُبدل بـ`authorables` البوليمورفي (`071fc19:000040:11-15`).

### 5.7 `versionables`: غير موجود

**دليل البحث:**
```bash
for r in zaidd hassan postgre; do
  for ref in $(git -C /tmp/opencode/book-scope/$r.git for-each-ref --format='%(refname)' refs/heads refs/tags refs/pull); do
    git -C /tmp/opencode/book-scope/$r.git grep -n "versionables" "$ref" -- database app
  done
done
# النتيجة: لا مخرجات
grep -rn "versionables" /home/z/Documents/0-project/EntityAdapter/database /home/z/Documents/0-project/EntityAdapter/app
# النتيجة: NOT FOUND
```
- البديل الفعلي هو `versions.versionable_type/versionable_id` (`000024:20-21`).

---

## 6. مقارنة مخطط EntityAdapter الحالي بالتاريخ

### 6.1 ما تغيّر في `310b7de` تحديداً

| البند | قبل (`6de80b2`) | بعد (`fa8bf88`) |
|---|---|---|
| عدد الأعمدة | 13 | 33 |
| `status` | `enum` بسبع قيم + فهرس | `string(30)` + CHECK + فهرس مركّب |
| `title` | `string` 255 | `string(500)` |
| `description` | `longText` | `text` |
| `cover_path`/`file_path` | 255 | 1000 |
| الطوابع الزمنية | `timestamps()` nullable | `timestampTz(6)` + `CURRENT_TIMESTAMP` |
| البيانات الوصفية | لا شيء | `metadata jsonb` + GIN |
| المفاتيح الأجنبية | لا شيء | 4 FKs (`languages`×2، `users`×2) |
| التصنيف/اللغة/العدّادات | لا شيء | 20 عموداً |
| فهارس قديمة | `author`, `status`, `created_at` | أُسقط `author` و`status` المنفردان، وأُضيفت فهارس مركّبة/GIN |

### 6.2 فحص تقاطع `$fillable`

**`$fillable` الحالي (10 مفاتيح)** — `app/Models/Book.php:25-36`:
`title`, `slug`, `author`, `isbn`, `status`, `description`, `cover_path`, `file_path`, `created_at`, `updated_at`.

| مفتاح fillable | العمود موجود؟ | الدليل |
|---|---|---|
| `title` | نعم | `000020:21` |
| `slug` | نعم | `000020:24` |
| `author` | نعم | `000020:26` |
| `isbn` | نعم | `000020:25` |
| `status` | نعم | `000020:30` |
| `description` | نعم | `000020:38` |
| `cover_path` | نعم | `000020:41` |
| `file_path` | نعم | `000020:42` |
| `created_at` | نعم | `000020:56` |
| `updated_at` | نعم | `000020:57` |

**النتيجة: لا يوجد أي مفتاح fillable بلا عمود.**

**تاريخ `$fillable`:** أقدم نسخة `ddbae16` (commit `4434edf`) فيها **6 مفاتيح**: `title`, `slug`, `author`, `isbn`, `created_at`, `updated_at`. ثم صارت **9 مفاتيح** في `b71d9a3` (commit `d311744`) بإضافة `description`, `cover_path`, `file_path`، وبقيت كذلك في `76d3f7`, `dc590a`, `8c2643c`, `4bd3fb2`, `e2b43a6`, `854a310`. ثم صارت **10 مفاتيح** في `00f386c` (commit `91af14f`) بإضافة `status`. كل مفتاح تاريخي كانت له عمود في مرحلته: `description`/`cover_path`/`file_path` أُضيفت أعمدةها في `d311744` (`1e7cd11:20-22`) قبل/مع إضافتها إلى fillable، و`status` أُضيف عموده في `91af14f` (`6de80b2:17`).

**أعمدة مهمة خارج `$fillable` (20):**
`canonical_urn`, `subtitle`, `original_title`, `author_death_hijri_year`, `volumes_count`, `pages_count`, `original_language_id`, `translation_language_id`, `ddc_number`, `lc_classification`, `abstract`, `license_type`, `copyright_status`, `metadata`, `created_by`, `reviewed_by`, `reviewed_at`, `is_featured`, `views_count`, `citations_count`.
- الدليل: `000020:20-55` مقابل `app/Models/Book.php:25-36`.
- **أثر عملي:** `Book::create([...])` أو `fill()` لا يقبل هذه المفاتيح (لا يوجد `unguard`/`shouldBeStrict` في `app/`)، بينما المصنع يملؤها لأن Laravel ينفّذ المصانع داخل `Model::unguarded` (`vendor/laravel/framework/src/Illuminate/Database/Eloquent/Factories/Factory.php:514-523`). التفصيل في `data.md`.

### 6.3 ملاحظات مقارنة إضافية

- `serial_number` ليس في `$fillable` لكنه يُولَّد تلقائياً بقيد `autoIncrement` (`000020:19`).
- `id` ليس في `$fillable` ويُولَّد بـ`HasUuids` الموروث من `Entity` (`app/Models/Entity.php:31`).
- `created_at` و`updated_at` في `$fillable` تاريخياً، رغم كونهما طوابع آلية؛ هذا سلوك مقصود في النموذج وليس عموداً ناقصاً.
- `status` هو المفتاح الوحيد الذي أُضيف إلى `$fillable` بعد التأسيس، وذلك بعد إضافة عموده في `91af14f`.

---

## 7. أوامر التحقق (قابلة لإعادة التشغيل)

```bash
# 1) كل ملفات books/bookers عبر كل المراجع
for r in zaidd hassan postgre; do
  for ref in $(git -C /tmp/opencode/book-scope/$r.git for-each-ref \
      --format='%(refname)' refs/heads refs/tags refs/pull); do
    git -C /tmp/opencode/book-scope/$r.git ls-tree -r --name-only "$ref" \
      | grep -iE 'migrations/.*(books|bookers|bookable|authorable|book_topic|version)'
  done
done | sort -u

# 2) بصمات نسخ books/bookers
for r in zaidd hassan postgre; do
  for ref in $(git -C /tmp/opencode/book-scope/$r.git for-each-ref \
      --format='%(refname)' refs/heads refs/tags refs/pull); do
    git -C /tmp/opencode/book-scope/$r.git ls-tree -r "$ref" \
      | grep -E 'migrations/.*(books|bookers)'
  done
done

# 3) عرض أي blob تاريخي
git -C /tmp/opencode/book-scope/zaidd.git cat-file -p 898fac974e070f20c5de5e9e48d4bf64ecf10067 | nl -ba

# 4) تاريخ الملف مع الأسماء القديمة
git -C /tmp/opencode/book-scope/zaidd.git log --all --follow --date=short \
  --format='%h %ad %s' -- 'database/migrations/*create_books_table.php'
git -C /tmp/opencode/book-scope/postgre.git log --all --date=short \
  --format='%h %ad %s' -- 'database/migrations/2026_01_01_000020_create_books_table.php'

# 5) التأكد من غياب versionables
grep -rn "versionables" database app || echo "NOT FOUND"

# 6) المخطط الحالي
nl -ba database/migrations/2026_01_01_000020_create_books_table.php
```

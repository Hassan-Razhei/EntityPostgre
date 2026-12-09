# بيانات `Book`: المصنع والباذر — الوكيل B3

> **النطاق:** `database/factories/BookFactory.php`، `database/seeders/BookSeeder.php`، `BookContentSeeder.php`، `BookEcosystemSeeder.php`، وما يتصل بها من مصانع مساندة.
> **المصدر الحالي:** مشروع العمل عند `HEAD = 1d8e483` (2026-11-30).
> **التاريخ:** `zaidd`/`hassan` (سلسلة مشتركة) و`postgre`، بالأوامر الموثّقة في نهاية الملف.
> **حدود:** لا تحليل لـ`Manuscript`/`Audio`/`Video`/`ContentNode` كنماذج مستقلة؛ تُذكر فقط كاعتمادات بذر.

---

## 0. ملخص تنفيذي

| البند | النتيجة | الدليل |
|---|---|---|
| مصنع `Book` | 15 حقلاً في `definition()` + 3 حالات | `database/factories/BookFactory.php:17-52` |
| باذر `BookSeeder` | 100 كتاب بحالة المصنع الافتراضية | `database/seeders/BookSeeder.php:17` |
| باذر `BookEcosystemSeeder` | 20 كتاباً + مؤلفون/مواضيع/مساهمون/طبعات | `database/seeders/BookEcosystemSeeder.php:19-65` |
| باذر `BookContentSeeder` | 5 كتب محددة + شجرة محتوى | `database/seeders/BookContentSeeder.php:99-383` |
| الحالات المستخدمة فعلاً في البذر | `status='draft'` فقط (الافتراضي)؛ حالات المصنع الثلاث **غير مستخدمة** | بحث `->published()/->verified()/->featured()` بلا نتائج |
| حقول المصنع خارج `$fillable` | 10 حقول تُملأ رغم أنها ليست fillable، لأن المصانع تعمل unguarded | `BookFactory.php:19-32` مقابل `app/Models/Book.php:25-36` |

---

## 1. `BookFactory`

**الملف:** `database/factories/BookFactory.php` — النموذج: `Book::class` (`:9-11`).

### 1.1 الحقول التي تُملأ في `definition()`

| الحقل | القيمة/الاحتمال | الدليل |
|---|---|---|
| `title` | `faker->unique()->realText(24)` | `:15,18` |
| `subtitle` | `optional(0.4)->realText(30)` | `:19` |
| `original_title` | `optional(0.3)->realText(24)` | `:20` |
| `isbn` | `optional(0.6)->isbn13()` | `:21` |
| `author` | `optional(0.8)->name()` | `:22` |
| `author_death_hijri_year` | `optional(0.5)->numberBetween(100, 1450)` | `:23` |
| `volumes_count` | `numberBetween(1, 12)` | `:24` |
| `pages_count` | `numberBetween(20, 2000)` | `:25` |
| `status` | `'draft'` ثابت | `:26` |
| `ddc_number` | `optional(0.3)->numerify('###.##')` | `:27` |
| `lc_classification` | `optional(0.3)->bothify('??####')` | `:28` |
| `abstract` | `optional(0.5)->realText(150)` | `:29` |
| `description` | `optional(0.6)->realText(250)` | `:30` |
| `metadata` | `json_encode([])` | `:31` |
| `is_featured` | `false` ثابت | `:32` |

**حقول لا يملؤها المصنع صراحةً:**
`id` (يُولَّد بـ`HasUuids`)، `serial_number` (autoIncrement)، `canonical_urn`، `slug` (يُولَّد في `Entity::booted` عند `saving`)، `original_language_id`، `translation_language_id`، `cover_path`، `file_path`، `license_type` (default `public_domain`)، `copyright_status` (default `unknown`)، `created_by`، `reviewed_by`، `reviewed_at`، `views_count` (default 0)، `citations_count` (default 0)، `deleted_at`.
- الأدلة: `app/Models/Entity.php:41-60` (توليد slug)، `000020:19,31-32,41-44,48-52,54-58` (الأعمدة والافتراضيات).

### 1.2 الحالات (States)

| الحالة | التغييرات | الدليل |
|---|---|---|
| `published()` | `status => 'published'` | `BookFactory.php:36-40` |
| `verified()` | `status => 'verified'` و`reviewed_at => now()` | `:42-46` |
| `featured()` | `is_featured => true` | `:48-52` |

- **لا يوجد أي استخدام لهذه الحالات** في `database/` أو `app/` أو `tests/`:
  ```bash
  grep -rn -e "->published()" -e "->verified()" -e "->featured()" tests app database
  # لا مخرجات
  ```
- الحالة `verified()` تضع `reviewed_at` لكنها **لا تضع `reviewed_by`** (`:45`)، وهو عمود موجود (`000020:49`).

### 1.3 تطوّر المصنع تاريخياً

| المرحلة | الحقول | الدليل |
|---|---|---|
| `4434edf` (2025-12-26) | `title`, `slug` (عبر `Str::slug`), `author`, `isbn`, `created_at`, `updated_at` | `git show 4434edf:database/factories/BookFactory.php` |
| `fa2dd04` (2025-12-27) | أُزيل `slug` من المصنع (توليد تلقائي)، `realText(20)` | `git show fa2dd04:database/factories/BookFactory.php` |
| `5563536` (2026-10-04) | `title`, `author`, `isbn`, `created_at`, `updated_at` (5 حقول) | `git show 5563536:database/factories/BookFactory.php` |
| `651b24e` (2026-11-30) | الشكل الحالي 15 حقلاً + الحالات الثلاث | `git show 651b24e:database/factories/BookFactory.php` |

**ملاحظة:** `metadata` يكتب `json_encode([])` أي `[]` (مصفوفة JSON)، بينما افتراضي العمود `'{}'` (`BookFactory.php:31` مقابل `000020:47`).

---

## 2. `BookSeeder`

**الملف:** `database/seeders/BookSeeder.php`

| البند | القيمة | الدليل |
|---|---|---|
| العدد | 100 | `:17` |
| المصنع | `Book::factory()` | `:17` |
| الحقول | كل حقول `definition()` الافتراضية | `BookFactory.php:17-33` |
| الحالة | `draft` (من المصنع) | `BookFactory.php:26` |
| اعتمادات | `App\Models\Book` فقط | `:8` |

- الباذر لا يضبط علاقات ولا حالات ولا حقولاً إضافية؛ مجرد `count(100)->create()` (`:17`).
- العدد 100 ثابت تاريخياً منذ `5563536` على الأقل:
  `git show 5563536:database/seeders/BookSeeder.php` → السطر 17.
- يُستدعى في `DatabaseSeeder` بعد `AudioSeeder` وقبل `BookEcosystemSeeder` (`database/seeders/DatabaseSeeder.php:49,58`).

---

## 3. `BookEcosystemSeeder`

**الملف:** `database/seeders/BookEcosystemSeeder.php`

### 3.1 البيانات المساندة

| الكيان | العدد | المصنع | الدليل |
|---|---:|---|---|
| `Publisher` | 5 | `PublisherFactory` | `:19` |
| `Author` | 10 | `AuthorFactory` | `:20` |
| `Booker` | 5 | `BookerFactory` | `:21` |
| `Topic` | 8 | `TopicFactory` | `:22` |
| `Shelf` | 3 | `ShelfFactory` | `:23` |

### 3.2 الكتب والعلاقات

| الخطوة | السلوك | الدليل |
|---|---|---|
| إنشاء الكتب | `Book::factory()->count(20)->create()` | `:26` |
| المؤلفون | إرفاق 1–2 مؤلف عشوائي عبر `$book->authors()->attach(...)` | `:28-31` |
| المواضيع | إرفاق 1–3 موضوع عبر `$book->topics()->attach(...)` | `:33-36` |
| المساهمون | إذا كان `rand(0, 1)` صحيحاً، إرفاق مساهم واحد بدور `translator` عبر `$book->bookers()->attach($id, ['role' => 'translator', 'bookable_type' => 'book'])` | `:38-44` |

**الجداول الوسيطة المستخدمة ضمنياً:**
- `authors()` → `morphToMany(Author::class, 'authorable')` → جدول `authorables` (`app/Traits/HasPolymorphicRelations.php:35-38`).
- `bookers()` → `morphToMany(Booker::class, 'bookable')` → جدول `bookables` (`:43-46`).
- `topics()` → `belongsToMany(Topic::class, 'book_topic')` (`app/Models/Book.php:49-52`).

> تمرير `bookable_type => 'book'` داخل مصفوفة الـpivot مكتوب حرفياً في الباذر (`:42`)؛ الجدول يعرّف العمود ضمن PK (`000014:19,28`).

### 3.3 الطبعات (`versions`)

| الخطوة | السلوك | الدليل |
|---|---|---|
| طبعة أولى لكل كتاب | `Version::factory()->create(['versionable_type' => 'book', 'versionable_id' => $book->id, 'publisher_id' => ..., 'shelf_id' => ...])` | `:48-54` |
| طبعة ثانية احتمالية | إذا كان `rand(0, 1)` صحيحاً، `edition_number => 2` | `:56-63` |

- الاعتماد على `VersionFactory` يضيف `file_path`, `format`, `file_size_bytes`, `isbn`, `pages_count`, `edition_gregorian_year`, `ocr_status`, `metadata` (`database/factories/VersionFactory.php:19-34`).
- **تاريخياً:** كان الباذر يكتب `book_id` مباشرة في `1aa7fa5` (`BookEcosystemSeeder.php:50,58`)، وحُوّل إلى `versionable_type/id` في `abfac2f` بعد إزالة العمود `book_id` من `versions`.

### 3.4 الاعتمادات والترتيب

- يعتمد على `PublisherFactory`, `AuthorFactory`, `BookerFactory`, `TopicFactory`, `ShelfFactory`, `VersionFactory` (جميعها موجودة في `database/factories/`).
- يُستدعى في `DatabaseSeeder` بعد `BookSeeder` مباشرةً (`DatabaseSeeder.php:58-59`)، وبعد `LanguageSeeder` (`:45`).

---

## 4. `BookContentSeeder`

**الملف:** `database/seeders/BookContentSeeder.php` (455 سطراً).

### 4.1 الكتب الخمسة

| # | `slug` | `title` | `author` | الدليل |
|---:|---|---|---|---|
| 1 | `fath-al-bari` | فتح الباري شرح صحيح البخاري | ابن حجر العسقلاني | `:101-104` |
| 2 | `al-mustasfa` | المستصفى من علم الأصول | أبو حامد الغزالي | `:176-179` |
| 3 | `majmu-al-fatawa` | مجموع الفتاوى | ابن تيمية | `:227-230` |
| 4 | `siyar-alam-al-nubala` | سير أعلام النبلاء | الذهبي | `:283-286` |
| 5 | `sharh-al-arbain` | شرح الأربعين النووية | يحيى بن شرف النووي | `:339-342` |

### 4.2 حقول الكتاب التي يملؤها

```php
Book::firstOrCreate(
    ['slug' => $definition['slug']],
    [
        'title'       => $definition['title'],
        'description' => $definition['description'],
        'author'      => $definition['author'],
    ]
);
```
- الدليل: `:21-28`.
- **لا يضبط** `status`، `subtitle`، `original_title`، `isbn`، `volumes_count`، `pages_count`، `metadata`، `is_featured`، ولا أي علاقة.
- `status` يبقى على افتراضي القاعدة `draft` (`000020:30`).
- عند وجود الكتاب سابقاً بنفس `slug`، لا يُحدَّث العنوان/الوصف/المؤلف (سلوك `firstOrCreate`).

### 4.3 المحتوى الذي يُبذر

| العنصر | السلوك | الدليل |
|---|---|---|
| حذف المحتوى السابق | `$book->nodes()->forceDelete()` في كل تشغيل | `:30-31` |
| المستوى الأول | `sub-book` لكل كتاب | `:33-38` |
| المستوى الثاني | `part` تحت `sub-book` | `:45-51` |
| المستوى الثالث | `chapter` تحت `part` | `:58-64` |
| الكتل | `$service->addBlock(...)` بنوع `paragraph` أو `verse` | `:66-68`، `:114-142` |
| فقرات تحليلية | 3 فقرات لكل فصل عبر `analyticalParagraphs()` | `:70-80`، `:391-416` |
| عُقد خاصة | في أول فصل فقط: `ayah_quote`, `hadith_quote`, `quote`, `page_break_anchor` | `:82-85`، `:422-454` |
| الحواشي | `annotations` بنوع `footnote`/`comment` على بعض الكتل | `:118-141` |

- تعتمد على `BookContentService` (`:7,18`) و`ContentNode` (`:6`)، وعلى علاقة `nodes()` الموروثة من `Entity` (`app/Models/Entity.php:74`).
- تُطبع رسالة `Seeded studio content for: {title}` عبر `$this->command?->info(...)` (`:90`).

### 4.4 اعتمادات وترتيب

- يُستدعى بعد `BookEcosystemSeeder` في `DatabaseSeeder` (`DatabaseSeeder.php:58-59`).
- `firstOrCreate` يبحث بـ`slug`؛ إن وُجد صفّ بنفس الـslug فلا يُحدَّث. لا يوجد باذر آخر في `database/seeders` يستخدم هذه الـslugs الخمسة (بحث `grep` عن الـslugs خارج `BookContentSeeder` لم يجد سوى إشارة اختبار في `tests/Feature/Dashboard/SuperAdminDashboardTest.php:222`).

---

## 5. مصفوفة تغطية الأعمدة (33 عموداً)

| العمود | المصنع | BookSeeder | BookEcosystem | BookContent | الافتراضي/المصدر |
|---|---|---|---|---|---|
| `id` | — | — | — | — | `HasUuids` (`Entity.php:31`) |
| `serial_number` | — | — | — | — | autoIncrement (`000020:19`) |
| `canonical_urn` | — | — | — | — | NULL |
| `title` | ✔ | ✔ | ✔ | ✔ | — |
| `subtitle` | ✔ 40% | ✔ | ✔ | — | NULL |
| `original_title` | ✔ 30% | ✔ | ✔ | — | NULL |
| `slug` | — | — | — | مفتاح `firstOrCreate` | توليد آلي (`Entity.php:41-60`) |
| `isbn` | ✔ 60% | ✔ | ✔ | — | NULL |
| `author` | ✔ 80% | ✔ | ✔ | ✔ | NULL |
| `author_death_hijri_year` | ✔ 50% | ✔ | ✔ | — | NULL |
| `volumes_count` | ✔ | ✔ | ✔ | — | 1 |
| `pages_count` | ✔ | ✔ | ✔ | — | 0 |
| `status` | ✔ `draft` | ✔ | ✔ | — | `draft` |
| `original_language_id` | — | — | — | — | NULL |
| `translation_language_id` | — | — | — | — | NULL |
| `ddc_number` | ✔ 30% | ✔ | ✔ | — | NULL |
| `lc_classification` | ✔ 30% | ✔ | ✔ | — | NULL |
| `abstract` | ✔ 50% | ✔ | ✔ | — | NULL |
| `description` | ✔ 60% | ✔ | ✔ | ✔ | NULL |
| `cover_path` | — | — | — | — | NULL |
| `file_path` | — | — | — | — | NULL |
| `license_type` | — | — | — | — | `public_domain` |
| `copyright_status` | — | — | — | — | `unknown` |
| `metadata` | ✔ `[]` | ✔ | ✔ | — | `{}` |
| `created_by` | — | — | — | — | NULL |
| `reviewed_by` | — | — | — | — | NULL |
| `reviewed_at` | — | — | — | — | NULL |
| `is_featured` | ✔ `false` | ✔ | ✔ | — | `false` |
| `views_count` | — | — | — | — | 0 |
| `citations_count` | — | — | — | — | 0 |
| `created_at` | — | — | — | — | Eloquent/`CURRENT_TIMESTAMP` |
| `updated_at` | — | — | — | — | Eloquent/`CURRENT_TIMESTAMP` |
| `deleted_at` | — | — | — | — | NULL |

**الخلاصة:** البيانات المولّدة تغطي الحقول الوصفية الأساسية (`title`, `subtitle`, `original_title`, `author`, `author_death_hijri_year`, `volumes_count`, `pages_count`, `ddc_number`, `lc_classification`, `abstract`, `description`, `metadata`, `is_featured`) لكنها **لا تغطي** الحوكمة (`canonical_urn`, `created_by`, `reviewed_by`, `reviewed_at`)، ولا اللغات، ولا مسارات الملفات، ولا العدّادات.

---

## 6. تقاطع المصنع/الباذر مع `$fillable`

### 6.1 الحقول التي يملؤها المصنع وهي خارج `$fillable`

`subtitle`, `original_title`, `author_death_hijri_year`, `volumes_count`, `pages_count`, `ddc_number`, `lc_classification`, `abstract`, `metadata`, `is_featured` (10 حقول).
- الأدلة: `BookFactory.php:19-32` مقابل `app/Models/Book.php:25-36`.
- **لماذا تعمل؟** Laravel ينفّذ `makeInstance()` داخل `Model::unguarded(...)`:
  `vendor/laravel/framework/src/Illuminate/Database/Eloquent/Factories/Factory.php:514-523`.
- **الأثر:** `Book::create([...])` أو `$book->fill([...])` خارج المصنع لا يقبل هذه الحقول؛ لا يوجد `unguarded` ولا `preventSilentlyDiscardingAttributes` في `app/` (بحث بلا نتائج).

### 6.2 الحقول القابلة للتعبئة والعشرة كلها لها أعمدة

`title`, `slug`, `author`, `isbn`, `status`, `description`, `cover_path`, `file_path`, `created_at`, `updated_at` — كلها موجودة في `000020:21,24,26,25,30,38,41,42,56,57`.
- **لا يوجد مفتاح fillable بلا عمود.**

### 6.3 حقول الباذر التي تمرّ عبر `firstOrCreate`

`BookContentSeeder` يمرّر `title`, `description`, `author`, وكلها داخل `$fillable` (`Book.php:25-36`)، و`slug` مفتاح بحث وهو أيضاً fillable. لذلك لا يفقد أي حقل هناك.
- الدليل: `BookContentSeeder.php:21-28`.

---

## 7. أدلة وأوامر التحقق

```bash
# المصنع الحالي
nl -ba database/factories/BookFactory.php
git log --oneline -- database/factories/BookFactory.php

# البواذر
nl -ba database/seeders/BookSeeder.php
nl -ba database/seeders/BookEcosystemSeeder.php
nl -ba database/seeders/BookContentSeeder.php
nl -ba database/seeders/DatabaseSeeder.php | sed -n '40,70p'

# تاريخ المصنع
git -C /tmp/opencode/book-scope/zaidd.git show 4434edf:database/factories/BookFactory.php
git -C /tmp/opencode/book-scope/zaidd.git show fa2dd04:database/factories/BookFactory.php
git -C /tmp/opencode/book-scope/postgre.git show 5563536:database/factories/BookFactory.php
git -C /tmp/opencode/book-scope/postgre.git show 651b24e:database/factories/BookFactory.php

# تاريخ باذر المنظومة وتحويل book_id → versionable
git -C /tmp/opencode/book-scope/zaidd.git show 1aa7fa5:database/seeders/BookEcosystemSeeder.php
git -C /tmp/opencode/book-scope/postgre.git show abfac2f -- database/seeders/BookEcosystemSeeder.php

# التأكد من عدم استخدام الحالات
grep -rn -e "->published()" -e "->verified()" -e "->featured()" tests app database

# سلوك المصانع unguarded
sed -n '514,523p' vendor/laravel/framework/src/Illuminate/Database/Eloquent/Factories/Factory.php
```

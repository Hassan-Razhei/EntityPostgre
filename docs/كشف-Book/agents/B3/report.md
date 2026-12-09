# تقرير الوكيل B3 — مخطط `books` والبيانات

**التاريخ:** 2026-11-30
**المشروع:** `/home/z/Documents/0-project/EntityAdapter` (`HEAD = 1d8e483`)
**المستودعات المقروءة:** `/tmp/opencode/book-scope/{zaidd,hassan,postgre}.git` (كل المراجع: 14 + 14 + 8)
**التسليم:** `docs/كشف-Book/schema.md`، `docs/كشف-Book/data.md`، هذا التقرير.
**لم يُعدَّل أي ملف في المستودعات الثلاثة ولا في كود المشروع.**

---

## 1. الإجابات المباشرة

| السؤال | الجواب | الدليل |
|---|---|---|
| عدد أعمدة `books` النهائية | **33** | `database/migrations/2026_01_01_000020_create_books_table.php:18-58` |
| عدد الجداول الوسيطة النهائية | **3**: `authorables`, `bookables`, `book_topic` | `000013:14`، `000014:14`، `000032:14` |
| هل يوجد `versionables`؟ | **لا** | بحث جميع المراجع + المشروع بلا نتائج |
| أي مفتاح `$fillable` بلا عمود؟ | **لا يوجد**؛ العشرة كلها لها أعمدة | `app/Models/Book.php:25-36` |
| أهم فجوة بيانات | 20 عموداً مهماً خارج `$fillable`، والمصنع يملأ 10 منها فقط عبر unguarded | `000020:20-55`، `BookFactory.php:19-32` |
| عدد نسخ مخطط `books` | **7 blobs** مستقلة | القسم 2 في `schema.md` |

---

## 2. أهم 5 تغييرات في المخطط

1. **التأسيس ثم ملفات الأصل (2025-12-26):**
   `4434edf` أنشأ 8 أعمدة (`id`, `title`, `slug`, `author`, `isbn`, timestamps, softDeletes)، ثم `d311744` أضاف `description` (`longText`)، `cover_path`، `file_path` — أي 11 عموداً.
   - الأدلة: blob `12fc807:15-26`؛ blob `1e7cd11:15-24`؛ `git show d311744 -- ...create_books_table.php`.

2. **`author` اختياري ثم `serial_number` (2025-12-27 → 2025-12-28):**
   `3f5feb2` جعل `author` nullable (blob `bb5acb0:18`)، ثم `2e61c7e` أضاف `serial_number` عبر SQL خام بعد `id` (blob `898fac9:32`).
   - في `071fc19` (2026-09-30) نُقل إلى Blueprint `bigInteger()->autoIncrement()->unique()` (blob `2e406dc:12`) مع إعادة ترقيم الملف إلى `2026_01_01_000020`.

3. **حالة دورة الحياة (2026-10-13):**
   `91af14f` أضاف `status` كـ`enum` بسبع قيم مع فهرس (blob `6de80b2:17`)، وأُضيف `status` إلى `$fillable` في `app/Models/Book.php` (`00f386c:30`).

4. **إعادة الكتابة الشاملة 13 → 33 عموداً (2026-11-29):**
   `310b7de` (blob `fa8bf88`) أضاف 20 عموداً وصفياً/حوكمياً، وحوّل `status` إلى `string(30)` مع `CHECK chk_books_status`، وأضاف 4 مفاتيح أجنبية، وفهرسين مركّبين وثلاثة فهارس مفردة وفهرس GIN على `metadata`، وأسقط فهرسي `author`/`status` المنفردين.

5. **إعادة هيكلة الجسور (2025-12-28 → 2026-11-29):**
   `author_book` (المرتبط بـ`book_id`) حُذف واستُبدل بـ`authorables` بوليمورفي (`071fc19:000040:11-15`)؛ و`bookables`/`book_topic` حُذفا في إعادة البناء ثم أُعيدا في `310b7de`؛ وتحوّلت `versions` من `book_id` (`1aa7fa5:...versions...:14`) إلى `versionable_type/id` (`000024:20-21`).
   - **لا يوجد جدول `versionables`**؛ العلاقة `morphMany` مباشرة.

---

## 3. المخطط: أبرز النتائج

### 3.1 الأعمدة
- 33 عموداً: 8 أساسية، 3 ملفات، 1 تسلسلي، 1 حالة، 20 وصفية/حوكمية.
- لا يوجد عمود محذوف من `books` ولا عمود أُعيدت تسميته عبر التاريخ.
- تغييرات نوع مؤكدة: `title` 255→500، `description` `longText`→`text`، `cover_path`/`file_path` 255→1000، `status` `enum`→`string(30)`+CHECK، timestamps → `timestampTz(6)` + `useCurrent()`.

### 3.2 القيود والفهارس الحالية
- PK: `id`.
- UNIQUE: `serial_number`, `canonical_urn`, `slug`, `isbn`.
- CHECK: `chk_books_status` (pgsql فقط).
- FKs: `original_language_id`/`translation_language_id` → `languages` (`nullOnDelete`)، `created_by`/`reviewed_by` → `users` (`nullOnDelete`).
- فهارس: `idx_books_status_featured`, `idx_books_language_status`, `idx_books_author_death_year`, `idx_books_canonical_urn`, `idx_books_created_at`, `idx_books_metadata_gin` (GIN).
- **أُسقط تاريخياً:** فهرس `author` المنفرد، وفهرس `slug` الصريح (بقي UNIQUE)، وفهرس `status` المنفرد (استُبدل بمركّب يبدأ بـ`status`).

### 3.3 الجداول الوسيطة
| الجدول | PK | أهم الأعمدة | CHECK/FK |
|---|---|---|---|
| `authorables` | `(author_id, authorable_type, authorable_id)` | `is_primary`, `created_at` | FK `author_id` → `authors` cascade |
| `bookables` | `(booker_id, bookable_type, bookable_id, role)` | `role` (بلا default)، `order_index`, `created_at` | FK `booker_id` → `bookers` cascade؛ CHECK بثماني أدوار |
| `book_topic` | `(book_id, topic_id)` | لا timestamps | FK `book_id` → `books`، `topic_id` → `topics` cascade |

**تغيّر مهم:** `bookables.role` كان له default `'contributor'` تاريخياً (`1aa7fa5:...bookers...:25`)، وفي النسخة الحالية صار **بلا default** (`000014:21`).

### 3.4 `versions`
- ليست وسيطة، لكنها تحمل `book` بوليمورفياً.
- `1aa7fa5`: `book_id` FK + فهرس.
- `071fc19`: `uuidMorphs('versionable')`.
- `310b7de`: `versionable_type string(50)` + `versionable_id uuid` + `idx_versions_entity` + CHECK `IN ('book','manuscript','audio','video')`.

---

## 4. البيانات

### 4.1 المصنع
- 15 حقلاً في `definition()` (`BookFactory.php:17-33`).
- 3 حالات: `published()`, `verified()`, `featured()` (`:36-52`).
- **الحالات الثلاث غير مستخدمة** في `database/`, `app/`, `tests/` (بحث بلا نتائج).
- `metadata` يكتب `[]` بينما افتراضي العمود `{}`.

### 4.2 البواذر
| الباذر | الإنتاج | الاعتمادات |
|---|---|---|
| `BookSeeder` | 100 كتاب بحالة `draft` | `BookFactory` |
| `BookEcosystemSeeder` | 5 publishers، 10 authors، 5 bookers، 8 topics، 3 shelves، 20 كتاباً، إرفاق مؤلفين/مواضيع/مساهمين، طبعة لكل كتاب وثانية احتمالية | `PublisherFactory`, `AuthorFactory`, `BookerFactory`, `TopicFactory`, `ShelfFactory`, `VersionFactory` |
| `BookContentSeeder` | 5 كتب محددة + شجرة `sub-book → part → chapter → blocks` + عُقد خاصة | `BookContentService`, `ContentNode` |

- ترتيب `DatabaseSeeder`: `BookSeeder` (سطر 49) ← `BookEcosystemSeeder` (58) ← `BookContentSeeder` (59).
- `BookContentSeeder` يضبط فقط `title`, `description`, `author` عبر `firstOrCreate(['slug' => ...])` (`:21-28`)، ويترك `status` على `draft`.
- `BookEcosystemSeeder` يكتب `versionable_type='book'` و`versionable_id` (بعد `abfac2f`)، وكان يكتب `book_id` قبل ذلك.

---

## 5. فحص تقاطع `$fillable` (10 مفاتيح)

**المفاتيح:** `title`, `slug`, `author`, `isbn`, `status`, `description`, `cover_path`, `file_path`, `created_at`, `updated_at`.

| النتيجة | التفصيل |
|---|---|
| مفاتيح بلا أعمدة | **لا شيء** |
| مفاتيح تاريخية | أقدم نسخة `ddbae16` (4434edf): 6 مفاتيح (بلا `description`/`cover_path`/`file_path`)؛ ثم 9 مفاتيح في `b71d9a3` (d311744) حتى `854a310`؛ ثم 10 في `00f386c` (91af14f) بإضافة `status` |
| أعمدة مهمة خارج fillable | 20: `canonical_urn`, `subtitle`, `original_title`, `author_death_hijri_year`, `volumes_count`, `pages_count`, `original_language_id`, `translation_language_id`, `ddc_number`, `lc_classification`, `abstract`, `license_type`, `copyright_status`, `metadata`, `created_by`, `reviewed_by`, `reviewed_at`, `is_featured`, `views_count`, `citations_count` |

**أثر عملي:** `Book::create([...])` أو `fill()` لا يقبل هذه العشرين؛ المصنع يملأ عشرة منها لأن Laravel ينفّذ المصانع داخل `Model::unguarded` (`vendor/.../Factories/Factory.php:514-523`). لا يوجد `unguarded` ولا `preventSilentlyDiscardingAttributes` في `app/`.

---

## 6. الفجوات والملاحظات

1. **`reviewed_by` لا يُملأ أبداً** حتى في حالة `verified()` التي تضع `reviewed_at` فقط (`BookFactory.php:45`)، مع أن العمود موجود (`000020:49`).
2. **`metadata` غير متسق:** المصنع `[]`، افتراضي القاعدة `{}` (`BookFactory.php:31` مقابل `000020:47`).
3. **`bookables.role` بلا default** بعد `310b7de`، بينما التاريخي كان `contributor`؛ أي إدخال بلا دور سيفشل.
4. **`book_topic` بلا timestamps** ولا CHECK؛ لا أثر لتاريخ الإرفاق.
5. **`authorables`/`bookables` لا يحملان FK إلى `books`** لأن الرابط بوليمورفي (`authorable_id`/`bookable_id`)؛ سلامة المرجعية غير مضمونة على مستوى القاعدة.
6. **`status` CHECK غير مطبّق على غير pgsql** (`000020:68`)، رغم أن العمود `string(30)`.
7. **فهرس `canonical_urn` مزدوج:** UNIQUE + فهرس btree صريح (`000020:20,64`) — تكرار فهرسي.
8. **`BookFactory` والحقول خارج fillable:** أي انتقال إلى `Book::create($factory->raw())` سيفقد 10 حقول بصمت.
9. **`database/schema/` غير موجود:** لا يوجد schema dump مستقل للمقارنة (`ls database/schema` → `No such file or directory`).

---

## 7. الأدلة (أوامر رئيسية)

```bash
# كل نسخ books عبر المراجع
for r in zaidd hassan postgre; do
  for ref in $(git -C /tmp/opencode/book-scope/$r.git for-each-ref \
      --format='%(refname)' refs/heads refs/tags refs/pull); do
    git -C /tmp/opencode/book-scope/$r.git ls-tree -r "$ref" \
      | grep -E 'migrations/.*(books|bookers)'
  done
done

# المراحل السبع
git -C /tmp/opencode/book-scope/zaidd.git show d311744 -- database/migrations/2025_12_22_222951_create_books_table.php
git -C /tmp/opencode/book-scope/zaidd.git show 3f5feb2 -- database/migrations/2025_12_22_222951_create_books_table.php
git -C /tmp/opencode/book-scope/zaidd.git show 2e61c7e -- database/migrations/2025_12_22_222951_create_books_table.php
git -C /tmp/opencode/book-scope/zaidd.git show 071fc19 -- database/migrations/2026_01_01_000020_create_books_table.php
git -C /tmp/opencode/book-scope/postgre.git show 91af14f -- database/migrations/2026_01_01_000020_create_books_table.php
git -C /tmp/opencode/book-scope/postgre.git show 310b7de -- database/migrations/2026_01_01_000020_create_books_table.php

# الجسور
git -C /tmp/opencode/book-scope/zaidd.git show 1aa7fa5:database/migrations/2025_12_28_152000_create_authors_table.php
git -C /tmp/opencode/book-scope/zaidd.git show 1aa7fa5:database/migrations/2025_12_28_152001_create_topics_table.php
git -C /tmp/opencode/book-scope/zaidd.git show 071fc19:database/migrations/2026_01_01_000040_create_taxonomies_and_authors_pivots_table.php
git -C /tmp/opencode/book-scope/postgre.git show 310b7de --stat | grep -E 'book|author|topic|version'

# غياب versionables
for r in zaidd hassan postgre; do
  for ref in $(git -C /tmp/opencode/book-scope/$r.git for-each-ref \
      --format='%(refname)' refs/heads refs/tags refs/pull); do
    git -C /tmp/opencode/book-scope/$r.git grep -n "versionables" "$ref" -- database app
  done
done
# لا مخرجات
```

---

## 8. الملفات المسلّمة

| الملف | المحتوى |
|---|---|
| `docs/كشف-Book/schema.md` | 33 عموداً + 7 مراحل + القيود + الفهارس + 3 وسطاء + مقارنة fillable |
| `docs/كشف-Book/data.md` | المصنع + البواذر + مصفوفة تغطية 33 عموداً + تقاطع fillable |
| `docs/كشف-Book/agents/B3/report.md` | هذا التقرير |

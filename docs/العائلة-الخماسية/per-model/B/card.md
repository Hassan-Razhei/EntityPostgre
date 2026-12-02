# بطاقة الصنف — `Book` (9 أقسام)

> **الدور:** أصل جذري (root asset). **الأساس:** `00f386cd` — 9/9 نسخ — `Book-المثالي.php` 50 سطراً — `sha256 c5cf5bd6f849…`.
> **الملف الكامل:** `per-model/B/disclosure.md` · **الكشف المصدر:** `docs/كشف-Book/الكشف-الشامل.md`.

## 1. الهوية
`class Book extends Entity` (`app/Models/Book.php:20`). 9 blobs فريدة؛ المخطط 7 نسخ تاريخية. الجدول `books`، 33 عموداً نهائياً (`000020:18-58`).

## 2. المخطط والعقد
- `$table = 'books'` (`Book.php:23`).
- `$fillable` = 10 مفاتيح: `title, slug, author, isbn, status, description, cover_path, file_path, created_at, updated_at` (`:25-36`).
- `$casts` / `$hidden` / `$appends`: **غائبة** في 9/9.
- قيود: UNIQUE `serial_number`, `canonical_urn`, `slug`, `isbn`؛ CHECK `chk_books_status`؛ 4 FKs إلى `languages`/`users`.
- 3 جداول وسيطة: `authorables`, `bookables`, `book_topic` (`000013`, `000014`, `000032`).

## 3. الوراثة والسمات
- يرث `Entity` بالكامل: السمات الخمس، الخطافات، `nodes()`, `children()`, `$appends`, الكاش.
- يعلن محلياً `HasFactory` (`Book.php:22`) → **تظليل** لسمة الأب (سلوكياً بلا أثر اليوم).
- لا `$casts` محلية؛ لا سمات إضافية.

## 4. العلاقات
| العلاقة | الحالة | الدليل |
|---|---|---|
| `topics()` | معلنة `belongsToMany` عبر `book_topic` | `Book.php:38-41` |
| `authors/bookers/versions/categories/tags/series/collections` | موروثة من التريت | `Entity.php:31` |
| `nodes()` / `children()` | موروثة | `Entity.php:74-85` |
| `manuscripts()` | **غائبة** — لا دالة في 9/9 | `relations.csv:3` |
| `language()` / `publisher()` | **غائبة** رغم وجود FK | `relations.csv` |

## 5. الملكية السطحية
- يملك محلياً: `getDisplayNameAttribute()`, `topics()`, `$table`, `$fillable`, `HasFactory`.
- 20 عموداً مهماً خارج `$fillable` (منها `serial_number`, `canonical_urn`, `metadata`, `created_by`).
- `status` أُضيف إلى `$fillable` في `91af14fa` (2026-10-13).

## 6. المستهلكون
73 ملف اختبار يذكر `Book`/`books` (12 مباشراً)؛ واجهات `Books` (8 ملفات)؛ `BookContentService`/`BookContentOrderController`؛ `BookFactory` أُعيدت مواءمتها في `651b24e2`.

## 7. النسخة المثالية
`Book-المثالي.php`: **16/16 صالح**، **0 مضاف**، **6 مستبعد**، 50 سطراً، `php -l` ناجح. العقد = `$table`, `$fillable`, `$table` + `getDisplayNameAttribute` + `topics`.

## 8. الفجوات
1. `Book::manuscripts()` و`Manuscript::book()` غائبتان، و`manuscripts.book_id` عمود يتيم (`000021:28`).
2. `$casts` غائبة → لا تحويل لـ`metadata`/`published_at`.
3. تعارض مصدر ISBN بين `books` و`Version` بلا اختبار.
4. `status` بقاموس 7 قيم لا يطابق `Manuscript` (5) ولا `Audio/Video` (6).
5. لا اختبارات Create/Edit/Show للواجهة.

## 9. الأدلة
`Book.php:20,22,23,25-36,38-41` · `000020:18-58` · `000021:28` · `docs/كشف-Book/schema.md §6.2` · `inheritance.csv` (54 صفاً) · `family-matrix.csv` (56 صفاً).

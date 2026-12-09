# بطاقة الصنف — `Manuscript` (9 أقسام)

> **الدور:** أصل تابع لـ`Book` (رغم غياب العلاقة). **الأساس:** `a60246e7` — 15/15 نسخة — `Manuscript-المثالي.php` 223 سطراً — `sha256 b1bd6ae5d674…`.
> **الملف الكامل:** `per-model/M/disclosure.md` · **الكشف المصدر:** `docs/كشف-Manuscript/الكشف-الشامل.md`.

## 1. الهوية
`class Manuscript extends Entity` (`app/Models/Manuscript.php:24`). 15 blob فريدة؛ الجدول `manuscripts` بـ**60 عموداً** (`000021` + `310b7de`).

## 2. المخطط والعقد
- `$table = 'manuscripts'` (`:26`).
- `$fillable` = **51 مفتاحاً**: 44 عموداً حقيقياً + 7 مفاتيح افتراضية (`:28-80`).
- المفاتيح الافتراضية: `manuscript_century`, `manuscript_century_label`, `manuscript_start`, `manuscript_end`, `pages`, `dimensions`, `location` — عبر accessors/mutators فقط.
- `$casts/$hidden/$appends`: غائبة في 15/15.
- `book_id`: `uuid NULL`، FK → `books.id`، `nullOnDelete` (`000021:28`؛ أُضيف في `310b7de` 2026-11-29).

## 3. الوراثة والسمات
- يرث `Entity` كاملاً؛ **لا سمات محلية** في 15/15.
- **لا تظليل** لسمات الأب؛ التظليل الوحيد في العائلة من `Book` (`HasFactory`).
- `versions()` محلية (`:231-235`) تتجاوز علاقة التريت — انحراف موثّق.

## 4. العلاقات
| العلاقة | الحالة | الدليل |
|---|---|---|
| `nodes()` / `children()` | موروثة | `Entity.php:74-85` |
| `authors/bookers/versions/categories/tags/series/collections` | موروثة | `Entity.php:31` |
| `versions()` | **محلية** `hasMany` + `where(versionable_type, self::class)` | `Manuscript.php:231-235` |
| `book()` | **غائبة** | `relations.csv:2` |
| `Book::manuscripts()` | **غائبة** | `relations.csv:3` |

> 23 صفاً في `relations.csv`: 14 حالية (1 محلية + 13 موروثة)، 4 مطلوبة غائبة، 4 تاريخية أُزيلت.

## 5. الملكية السطحية
- 13 عضواً محلياً: 12 accessor/mutator + `versions()`.
- 4 حقول محتوى (`folio_number`, `page_number`, `transcription_status`, `path`) **ليست في `manuscripts`**؛ ملكها `content_nodes`.
- `canonical_urn` مزدوج بين `manuscripts` و`content_nodes`.
- `book_id` في `$fillable` لكن لا علاقة ولا تحقق `exists`.

## 6. المستهلكون
45 ملف اختبار يذكر `Manuscript` (0 يغطي `book_id`)؛ 100 مخطوط مزروع، 30 مرتبطة بتصنيفات؛ واجهات `Manuscripts` (4 ملفات). لا مستهلك لـ`book_id`.

## 7. النسخة المثالية
`Manuscript-المثالي.php`: **16/16 صالح**، **0 مضاف**، **15 استبعاداً محلياً + 49 موروثاً**، 223 سطراً، `php -l` ناجح.

## 8. الفجوات
1. `book_id` عمود يتيم: لا `book()` ولا `Book::manuscripts()`، وكل البيانات `NULL`.
2. 7 مفاتيح `$fillable` بلا أعمدة تعمل عبر mutators.
3. `versions()` محلية بـFQCN تخالف `morphMap` alias؛ لا اختبار.
4. حذف `Book` الناعم يترك `book_id` مشيراً لصف محذوف؛ القسري يصفّره.
5. لا اختبار لربط/فك/حذف `book_id`.

## 9. الأدلة
`Manuscript.php:24,26,28-80,86-235` · `000021:28` · `docs/كشف-Manuscript/schema.md §2,§6` · `inheritance.csv` (70 صفاً) · `family-matrix.csv` (56 صفاً).

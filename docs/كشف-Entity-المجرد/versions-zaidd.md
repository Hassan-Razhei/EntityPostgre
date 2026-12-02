# تطور `app/Models/Entity.php` — مستودع ZaiddCloud/Entity

- **المصدر:** `/home/z/Documents/0-project/.git-refs/entity/zaidd.git` (نسخة bare محلية، بلا شبكة)
- **الملف:** `app/Models/Entity.php` — `abstract class Entity extends Model`
- **عدد المراجع:** 13 (8 فروع + 5 وسوم)
- **عدد الـ blobs الفريدة:** 8 (يظهر في كل المراجع الـ 13)

> منهجية: `git for-each-ref` لكل المراجع، ثم `git rev-parse <ref>^{commit}:app/Models/Entity.php`، ثم `git rev-list --all --objects` لعزل الـ blobs. القياسات من `git cat-file -s/bloB` و`sha256sum`. LOC = عدد أسطر newline.

## 1. المراجع وحالة الملف

| المرجع | النوع | tip commit | التاريخ | blob |
|---|---|---|---|---|
| `refs/heads/BookContents` | فرع | `5693b5ca2f79` | 2026-01-24 | `730ca9bf2688` |
| `refs/heads/BookEditor` | فرع | `5693b5ca2f79` | 2026-01-24 | `730ca9bf2688` |
| `refs/heads/IndexedDB` | فرع | `2a497df1e200` | 2026-02-11 | `f39cd9d9d042` |
| `refs/heads/Reader` | فرع | `4ef1968d0814` | 2026-02-02 | `f39cd9d9d042` |
| `refs/heads/TechEnhance` | فرع | `609edf73ce5e` | 2026-04-05 | `f39cd9d9d042` |
| `refs/heads/editor` | فرع | `d5429c4a501b` | 2026-01-08 | `e45a828b145b` |
| `refs/heads/master` | فرع | `609edf73ce5e` | 2026-04-05 | `f39cd9d9d042` |
| `refs/heads/technologies` | فرع | `13317d67612b` | 2026-01-25 | `730ca9bf2688` |
| `refs/tags/Basics` | وسم | `686e7cae1cd9` | 2025-12-29 | `e45a828b145b` |
| `refs/tags/v1.0.0` | وسم موقّع (annotated) | `99296e9aee74` | 2025-12-26 | `597eb2993a31` |
| `refs/tags/v1.0.1` | وسم | `73fd6461daa0` | 2025-12-26 | `597eb2993a31` |
| `refs/tags/v1.0.2` | وسم | `99f74244e73a` | 2025-12-27 | `597eb2993a31` |
| `refs/tags/v1.0.3` | وسم | `fa85dec71301` | 2025-12-27 | `597eb2993a31` |

الملف موجود في **13/13** مرجعاً. لا يوجد مرجع واحد يخلو منه.

- `v1.0.0` annotated: كائن الوسم `9c8e02ce3a1b` → commit `99296e9aee74`.
- الفروع `BookContents` و`BookEditor` تشترك في نفس الـ tip، وكذلك `TechEnhance` و`master`.

## 2. جدول الإصدارات (Blobs) مرتّباً زمنياً

| # | blob | commit | التاريخ | LOC | bytes | sha256 (مختصر) | refs الحاوية |
|---|---|---|---|---|---|---|---|
| 1 | `597eb2993a31` | `4434edff5abd` | 2025-12-26 | 92 | 2796 | `525c663cc444` | 13 |
| 2 | `a5678fe0ab91` | `fa2dd04db503` | 2025-12-27 | 94 | 2765 | `b67ff2aee28e` | 9 |
| 3 | `a669731ce7f8` | `3f5feb2b63c1` | 2025-12-27 | 92 | 2740 | `8f311c2d9b30` | 9 |
| 4 | `e45a828b145b` | `912a69283f9d` | 2025-12-28 | 99 | 2954 | `573e16cede1e` | 9 |
| 5 | `622f0d369324` | `6d387f5d61c3` | 2026-01-12 | 110 | 3332 | `1c8595bc14ce` | 7 |
| 6 | `475ee36438ea` | `c2ed907a6e95` | 2026-01-12 | 112 | 3425 | `516abed14ef2` | 7 |
| 7 | `730ca9bf2688` | `1603267be857` | 2026-01-12 | 114 | 3493 | `05bd838da821` | 7 |
| 8 | `f39cd9d9d042` | `1a0aefa0b8d1` | 2026-01-26 | 114 | 3517 | `fb63d5641a23` | 4 |

- **أقدم إصدار:** `597eb2993a31` — commit `4434edff5abd` (Initial commit) — 2025-12-26.
- **أحدث إصدار:** `f39cd9d9d042` — commit `1a0aefa0b8d1` — 2026-01-26.
- أحدث تغيير فعلي للمحتوى 2026-01-26، رغم أن tip الفرعين `TechEnhance`/`master` بتاريخ 2026-04-05 (لم يمسّا الملف بعد ذلك).
- LOC المدى: 92 → 114.

### أول ظهور وrefs الحاوية لكل blob

1. `597eb299` — أول ظهور `4434edf`؛ في كل المراجع الـ 13 (الفروع الثمانية + `Basics` + `v1.0.0`–`v1.0.3`).
2. `a5678fe0` — أول ظهور `fa2dd04`؛ الفروع الثمانية + `Basics` (9).
3. `a669731c` — أول ظهور `3f5feb2`؛ الفروع الثمانية + `Basics` (9).
4. `e45a828b` — أول ظهور `912a692`؛ الفروع الثمانية + `Basics` (9).
5. `622f0d36` — أول ظهور `6d387f5`؛ 7 فروع (بدون `editor`).
6. `475ee364` — أول ظهور `c2ed907`؛ 7 فروع (بدون `editor`).
7. `730ca9bf` — أول ظهور `1603267`؛ 7 فروع (بدون `editor`).
8. `f39cd9d9` — أول ظهور `1a0aefa`؛ 4 فروع فقط: `IndexedDB`, `Reader`, `TechEnhance`, `master`.

> الفروع الثمانية = BookContents, BookEditor, IndexedDB, Reader, TechEnhance, editor, master, technologies.

## 3. الفروق عن الإصدار السابق

| الانتقال | الإحصاء | التغيّر الدلالي |
|---|---|---|
| 1 → 2 | +9 / −7 | تفعيل توليد `slug` في `static::saving` (عند فراغه أو تغيّر `title`)، وإضافة `getRouteKeyName() => 'slug'`. (كانت الخطافات معلّقة في الإصدار 1) |
| 2 → 3 | +3 / −5 | تحويل `boot()` إلى `booted()`، وتوليد `slug` فقط عند فراغه مع fallback إلى `Str::uuid()`، وحذف `getRouteKeyName`. |
| 3 → 4 | +7 / −0 | إضافة `$appends = ['type','formatted_serial_number']` و`getFormattedSerialNumberAttribute()` بصيغة `#00001`. |
| 4 → 5 | +14 / −3 | إضافة بلوك PHPDoc للخصائص، وتعطيل (تعليق) `views_count` و`favourites_count` و`average_rating` داخل `getCachedStats()`. |
| 5 → 6 | +2 / −0 | إضافة `@mixin Builder` (Eloquent + Query) في PHPDoc. |
| 6 → 7 | +2 / −0 | إضافة `@property string|null $file_path` و`@property int|null $duration` في PHPDoc فقط. |
| 7 → 8 | +1 / −1 | استبدال `Str::slug($title)` بـ `\App\Helpers\SlugHelper::generate($title)` مع نفس fallback (`?: Str::uuid()`). |

## 4. ملاحظات

- لا تغيير في توقيع الصنف المجرد ولا في الـ traits عبر الإصدارات: `HasFactory, SoftDeletes, HasPolymorphicRelations, HasCommonScopes, HasUuids`.
- لا يوجد أي إصدار يُسقط `abstract`.
- الفرق بين 2 و3 هو التراجع الجزئي عن سلوك إعادة توليد الـ slug عند تعديل العنوان.
- الإصداران 7 و8 متطابقان في LOC (114 سطراً)، والفرق الوحيد سطر توليد الـ slug (`Str::slug` → `\App\Helpers\SlugHelper::generate`)، بفارق حجم 24 bytes (3493 → 3517).
- لم يُفتح أي وارث (Book/Manuscript/Audio/Video)؛ كل المحتوى أعلاه مقروء من `Entity.php` فقط.

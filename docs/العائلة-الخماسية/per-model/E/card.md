# بطاقة الصنف — `Entity` (9 أقسام)

> **الدور:** الأب المجرّد الوحيد في العائلة. **الأساس:** V11 `0ad16f6200d89b4ccbc8568e76e48fc9e90103de` — 179 سطراً — `sha256 450f0960f55f82513e6c2c07caa034e9179987e26e549e8ff80dc3cb128a9d77`.
> **الملف الكامل:** `per-model/E/disclosure.md` · **الكشف المصدر:** `docs/كشف-Entity-المجرد/الكشف-الشامل.md`.

## 1. الهوية
`abstract class Entity extends Model` (`app/Models/Entity.php:29`). 11 نسخة تاريخية (V01–V11)، أعلى مرشّح V11 بوزن 88/88 = 100%. لا جدول `entities`؛ الكيان **مجرد** ويخدم 4 أبناء فقط.

## 2. المخطط والعقد
- لا `$table`؛ الجدول يأتي من الابن.
- `$fillable = ['title','slug']` (`Entity.php:37`).
- `$dates = ['deleted_at']` (`:39`)، `$appends` = `type`, `formatted_serial_number`, `cover_url`, `file_url` (`:98`).
- السمات الخمس: `HasFactory`, `SoftDeletes`, `HasPolymorphicRelations`, `HasCommonScopes`, `HasUuids` (`:31`).
- خطافات: `booted()` (`:41`)، `saving` (slug/UUID/تفرّد) (`:43-60`)، `deleting` → حذف العقد (`:62-68`).

## 3. الوراثة والسمات
- **الأبناء الفعليون 4:** `Book` (`Book.php:20`)، `Manuscript` (`:24`)، `Audio` (`:25`)، `Video` (`:18`).
- **`ContentNode` ليس ابناً:** `extends Model` (`ContentNode.php:32`) → **0/51 عضو موروث**.
- `Entity` نفسه لا يرث أي صنف تطبيقي؛ `extends Model` فقط.
- السطح البرمجي: **51 عضواً إعلانياً**؛ سطح المثالي: **55 عضواً** (يشمل الاستيرادات والتوثيق والسلوكيات).

## 4. العلاقات
| العلاقة | النوع | الهدف | الدليل |
|---|---|---|---|
| `nodes()` | `morphMany` | `ContentNode` عبر `entity` | `Entity.php:74-77` |
| `children()` | `hasMany` | self عبر `parent_id` | `Entity.php:82-85` |
| `versions()`, `authors()`, `bookers()`, `categories()`, `tags()`, `series()`, `collections()` | morph | من `HasPolymorphicRelations` | `Entity.php:31` |

## 5. الملكية السطحية
- يملك: `$fillable`, `$dates`, `$appends`, `getRouteKeyName`, `getTypeAttribute`, `getFormattedSerialNumberAttribute`, `getCoverUrlAttribute`, `getFileUrlAttribute`, `getCached*`, `nodes`, `children`, `booted`, `saving`, `deleting`.
- لا يملك: `$table` (يُعلَن في كل ابن)، `status`، `description`، `file_path`، `cover_path` (مظلَّلة/محلية في الأبناء).
- مرشحو الانتقال من الأبناء إلى `Entity`: **0** آمن (`الحد-الفاصل.md §3`).

## 6. المستهلكون
كل الأبناء الأربعة + `EntityPolicy` + `EntityCacheObserver` + خدمات المحتوى (`EntityContentService`, `BookContentService`) + كاش `getCached*`. لا مستهلك مباشر لـ`ContentNode` عبر `Entity`.

## 7. النسخة المثالية
`Entity-المثالي.php`: **55/55 صالح**، **0 مضاف**، **6 مستبعد**، مطابق بايتاً لـV11، `php -l` ناجح.

## 8. الفجوات
1. `ContentNode` خارج الشجرة → لا عقد موحّد يمر عبر `Entity`.
2. عدّادات `views_count`/`favourites_count`/`average_rating` معطّلة (`Entity.php:168-172`).
3. `$fillable` لا يحوي إلا `title/slug`، وكل الأبناء يظلّلونه.
4. `deleting` يحذف العقد ناعماً/صلباً حسب حالة الكيان (`:62-68`) بلا مسار موحّد مع FK.

## 9. الأدلة
`Entity.php:29,31,37,39,41-68,74-88,98,100-178` · `docs/كشف-Entity-المجرد/تركيب-مثالي.md:1-60` · `inheritance.csv` (51 صفاً) · `family-matrix.csv` (56 صفاً).

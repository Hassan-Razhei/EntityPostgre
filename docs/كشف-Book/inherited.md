# الموروث من `Entity` — ما **لا يُنسخ** إلى `Book`

> **النطاق:** `app/Models/Book.php` و`app/Models/Entity.php` + السمات التي يستخدمها `Entity` فعلياً (`HasPolymorphicRelations`، `HasCommonScopes`) والإطارية (`HasFactory`، `SoftDeletes`، `HasUuids`)، **بمقدار أثرها على `Book` فقط**. لم يُحلَّل `Manuscript`/`Audio`/`Video`/`ContentNode`، ولم يُعدَّل أي ملف.
>
> **المرجع الزمني:** `Book` في 9 blobs (36 مرجعاً)، و`Entity` في 11 blob (34 مرجعاً). التواريخ كلها author date.
>
> **القاعدة الحاكمة:** كل عضو يعلنه `Entity` أو سمة يستخدمها **لا يُنسخ** إلى `Book`. الاستثناء الوحيد الموثّق هو `$fillable` (تجاوز لا دمج) و`$table` (ليس في `Entity` أصلاً).

---

## 0. المنهج وقابلية إعادة التحقق

| # | الغرض | الأمر | النتيجة |
|---|---|---|---|
| 1 | إثبات الأبوة في كل نسخة | `git -C <repo>.git cat-file -p <book-blob> \| nl -ba \| grep 'class Book'` | 9/9 = `class Book extends Entity` |
| 2 | ربط كل `Book` بنسخة `Entity` المعاصرة | `git ls-tree <commit> app/Models/Entity.php` | الجدول في §1 |
| 3 | أعضاء `Entity` الحالية | `nl -ba app/Models/Entity.php` | 179 سطراً، sha256 = `450f0960…` (= V11) |
| 4 | محتوى السمة تاريخياً | `git cat-file -p 604f067e…` / `b00ddf26…` | §3 |
| 5 | سلوك Eloquent | `vendor/laravel/framework/.../GuardsAttributes.php`, `Model.php` | §4، §5 |
| 6 | دلالة PHP للسمات | `php -r` (صنفان + سمة مشتركة) | §4 |

**دليل التحقق أن `Entity` الحالي = V11:** `sha256sum app/Models/Entity.php` = `450f0960f55f82513e6c2c07caa034e9179987e26e549e8ff80dc3cb128a9d77`، وهو نفسه المسجّل في `docs/كشف-Entity-المجرد/versions.json:654`.

---

## 1. إثبات `Book extends Entity` في 9/9

| # | `Book` blob | أول ظهور | `Entity` المعاصر | سطر `extends Entity` | سطر `use HasFactory` |
|---|---|---|---|---|---|
| 1 | `ddbae16e4c27` | 2025-12-26 · `4434edf` | `597eb2993a31` (V01) | 7 | 9 |
| 2 | `b71d9a3e94dc` | 2025-12-26 · `d311744` | `597eb2993a31` (V01) | 7 | 9 |
| 3 | `76d3f7eb71c9` | 2025-12-28 · `1aa7fa5` | `a669731ce7f8` (V03) | 7 | 9 |
| 4 | `dc590a8b84c7` | 2025-12-28 · `33a791e` | `a669731ce7f8` (V03) | 7 | 9 |
| 5 | `8c2643c200cc` | 2025-12-28 · `4b9a887` | `a669731ce7f8` (V03) | 7 | 9 |
| 6 | `4bd3fb2256b0` | 2025-12-29 · `1df7060` | `e45a828b145b` (V04) | 8 | 10 |
| 7 | `e2b43a6b2b90` | 2026-01-12 · `6d387f5` | `622f0d369324` (V05) | 21 | 23 |
| 8 | `854a3109d3f8` | 2026-09-30 · `ddf0011` | `1f191704e335` (V09) | 20 | 22 |
| 9 | `00f386cdbd6f` | 2026-10-13 · `91af14f` | `4c1d893d4911` (V10) | 20 | 22 |

> `00f386` هو أيضاً النسخة المقترنة بـV11 (`0ad16f62`) عند رأس `postgre:EntityAdapter` (`docs/كشف-Book/versions.json:731-737`).

**الأدلة:**
1. كل صف في الجدول مأخوذ من `git cat-file -p <blob>`؛ سطر الصنف حرفياً `class Book extends Entity` (مثال: `النسخ/ddbae16e….php:7` و`النسخ/00f386cd….php:20`).
2. لا نسخة واحدة تستخدم `extends Model` أو أباً آخر: `versions.json` يسجّل `facts.extends = "Entity"` في الصفوف 92، 184، 263، 346، 432، 514، 607، 687، 757.
3. `git log --all -p -- app/Models/Book.php` لا يحوي أي diff على سطر الصنف؛ كل الفروق في `$fillable`/العلاقات/الـtraits/docblock (سردها في `agents/B1/report.md:113-123`).
4. الأبوة لا تتغيّر عبر الوسوم: `Basics` يشير إلى `8c2643` (`refs/tags/Basics`)، و`v1.0.0–v1.0.3` إلى `b71d9a`، وكلها `extends Entity`.

**نتيجة:** `Book` **لا يملك** أي سلوك أساسي بنفسه؛ كل ما لم يعلنه صراحةً يأتي من `Entity` أو من سمة عليها. لذلك أي «نسخة مثالية» لـ`Book` لا يجوز أن تعيد تعريف الموروث.

---

## 2. جدول «الموروث — لا يُنسخ» (21 عضواً)

الأدلة الحالية كلها في `app/Models/Entity.php` (V11). عمود «أول ظهور» يثبت أن العضو ليس طارئاً على `Book` الحالي.

| # | العضو | نوعه | التعريف الحالي (دليل) | أول ظهور (دليل) | الأثر على `Book` |
|---|---|---|---|---|---|
| 1 | `HasFactory` | سمة إطار | `Entity.php:31` | `Entity 597eb299:16` (2025-12-26) | يمنح `Book::factory()` → `BookFactory`؛ **مكرَّرة في `Book.php:22`** (§4) |
| 2 | `SoftDeletes` | سمة إطار | `Entity.php:31` | `597eb299:16` | `deleted_at` + global scope + `restore/forceDelete/trashed` على `Book` دون تعريف محلي |
| 3 | `HasUuids` | سمة إطار | `Entity.php:31` | `597eb299:16` | مفتاح `id` نصّي UUIDv7؛ `getKeyType()='string'` و`getIncrementing()=false` (§2.1) |
| 4 | `HasCommonScopes` | سمة محلية | `Entity.php:31`؛ `HasCommonScopes.php:7,12,17` | `597eb299:16` | `Book::active()/recent()/popular()` جاهزة؛ `popular` بلا أثر (`HasCommonScopes.php:19-20`) |
| 5 | `HasPolymorphicRelations` | سمة محلية | `Entity.php:31`؛ `HasPolymorphicRelations.php:22` | `597eb299:16` | يوفّر لـ`Book` 12 علاقة، منها `versions/authors/bookers` المنتقلة (§3) و`tags/categories/activities/comments` |
| 6 | `booted()` + `saving` (توليد `slug`) | hook | `Entity.php:41-60` (الشرط 45، المولّد 46، حلقة التفرّد 50-56) | `a669731c:26-32` (2025-12-27) | `Book` بلا أي كود slug؛ عند الإنشاء/تغيّر `title` يُولَّد/يُعاد توليد `slug` تلقائياً |
| 7 | `deleting` (حذف العقد) | hook | `Entity.php:62-68` | `1f191704:49-56` (2026-09-30) | حذف `Book` (ناعم أو نهائي) يحذف `nodes()` تباعاً — سلوك لم يعلنه `Book` |
| 8 | `nodes()` | علاقة | `Entity.php:74-77` | `1f191704:61-64` (2026-09-30) | `morphMany(ContentNode,'entity')` — تعمل على `Book` رغم غياب `book_id` |
| 9 | `children()` | علاقة alias | `Entity.php:82-85` | `1f191704:69-72` (2026-09-30) | تُعيد `nodes()`؛ **بديل دلالي** لـ`Book::children()` القديمة (§3.2) |
| 10 | `getRouteKeyName()` | دالة | `Entity.php:90-93` | `a669731c:38-41` (2025-12-27) | التوجيه بـ`slug` لا بـ`id`؛ `books/{book}` يحلّ بالـslug |
| 11 | `$appends` | خاصية | `Entity.php:98` | `e45a828b:46` (2025-12-28، عضوان) → `4c1d893d:85` (4 أعضاء) | كل تمثيل JSON لـ`Book` يحمل `type`, `formatted_serial_number`, `cover_url`, `file_url` |
| 12 | `getTypeAttribute()` | accessor | `Entity.php:100-103` | `597eb299:46-49` | `class_basename($this)` = `"Book"` في JSON — **ليس** morph map |
| 13 | `getFormattedSerialNumberAttribute()` | accessor | `Entity.php:105-108` | `e45a828b:53-56` (2025-12-28) | `'#'.str_pad(serial_number,5,'0')`؛ يعتمد على عمود لم يُعلنه `Book` |
| 14 | `getCoverUrlAttribute()` | accessor | `Entity.php:110-122` | `4c1d893d:97-110` (2026-10-04) | يقرأ `cover_path` (من `Book::$fillable`) ويولّد رابط قرص `media` |
| 15 | `getFileUrlAttribute()` | accessor | `Entity.php:124-136` | `4c1d893d:111-124` (2026-10-04) | يقرأ `file_path` بالمنطق نفسه |
| 16 | `getCached($id)` | دالة ساكنة | `Entity.php:138-145` | `597eb299:51-61` | مفتاح `entity.{class}.{id}`، ساعة؛ يستخدم `static::find` فيعيد `Book` |
| 17 | `getCachedWithRelations()` | دالة | `Entity.php:150-157` | `597eb299:63-73` | يحمّل `tags,categories,activities,comments,reviews` — `reviews` **غير معرّفة** (§7-ر4) |
| 18 | `getCachedStats()` | دالة | `Entity.php:162-178` | `597eb299:75-91` | ينادي `reviews()` (`Entity.php:171`) وهي غير معرّفة في المشروع (§7-ر4) |
| 19 | `$fillable = ['title','slug']` | خاصية | `Entity.php:37` | `597eb299:22` | **يُتجاوَز** في `Book` (§5)، لكنه يبقى مرجع بقية الوارثين |
| 20 | `$dates = ['deleted_at']` | خاصية | `Entity.php:39` | `597eb299:24` | **عديمة الأثر** في Laravel 12: `HasAttributes::getDates()` (`:1643-1649`) لا يقرأ `$dates`؛ `SoftDeletes` يضبط الـcast |
| 21 | المفتاح: `id` UUID + `serial_number` | عقد | `Entity.php:15` (`@property string $id`)، `HasUuids.php:16-19`، `HasUniqueStringIds.php:39-42,72-93` | `597eb299:16` (UUID) / `e45a828b:46,53` (الرقم) | `Book` لا يعلن `$primaryKey`/`$keyType`/`$incrementing`؛ فيرث `id` نصّياً. `serial_number` غير قابل للتعبئة (`Entity.php:37`) وبلا cast — مصدره خارج النموذج |

### 2.1 لماذا لا يورث `Book` مفتاحاً رقمياً؟

| الادعاء | الدليل |
|---|---|
| `Model` الافتراضي مفتاح `id` صحيح متزايد | `Model.php:73` (`$primaryKey='id'`)، `Model.php:80` (`$keyType='int'`) |
| `HasUuids` يغيّر النوع إلى string | `HasUniqueStringIds.php:72-79` |
| `HasUuids` يلغي التزايد | `HasUniqueStringIds.php:86-93` |
| `HasUuids` يولّد UUIDv7 | `HasUuids.php:16-19` |
| `Book` لا يعارض أياً من ذلك | `grep -n 'primaryKey\|keyType\|incrementing' app/Models/Book.php` → لا نتائج |

**الأدلة الإضافية للجدول:**
1. العمود «أول ظهور» لكل صف مأخوذ من blob محدد في `docs/كشف-Entity-المجرد/versions.json` (V01 `597eb299`، V03 `a669731c`، V04 `e45a828b`، V09 `1f191704`، V10 `4c1d893d`).
2. `Book` لا يعلن أي عضو من هذه القائمة: فحص `grep -nE 'public function|protected \$|use Has'` على الـ9 blobs يعطي فقط `use HasFactory`, `$table`, `$fillable`, `getDisplayNameAttribute`, و(تاريخياً) `versions/authors/bookers/children/topics`.
3. `Book` لا يحوي `$casts` ولا `$hidden` ولا `$appends` في أي نسخة (الفحص نفسه + `agents/B1/report.md:166`).

---

## 3. الأعضاء التي **انتقلت** من `Book` إلى `Entity`/`HasPolymorphicRelations` (4)

| # | العضو | في `Book` قبل النقل | الصيغة | commit/تاريخ النقل | بعد النقل | الدليل |
|---|---|---|---|---|---|---|
| 1 | `versions` | `76d3f7eb:35-38` (hasMany) → `dc590a8b:35-38` (morphMany) | `morphMany(Version,'versionable')` | `4b9a8873` · 2025-12-28 20:18 | `HasPolymorphicRelations.php:27-30` (blob `604f067e:28-31`) | diff `4b9a8873^..4b9a8873 -- app/Models/Book.php` يحذف الكتلة (0/−22) |
| 2 | `authors` | `76d3f7eb:43-46` (belongsToMany `author_book`) → `dc590a8b:43-46` (morphToMany) | `morphToMany(Author,'authorable')` | `4b9a8873` · 2025-12-28 20:18 | `HasPolymorphicRelations.php:35-38` (blob `604f067e:36-39`) | الـdiff نفسه + `git cat-file -p b00ddf26` لا يحوي `function authors` |
| 3 | `bookers` | `76d3f7eb:51-54` | `morphToMany(Booker,'bookable')` | `4b9a8873` · 2025-12-28 20:18 | `HasPolymorphicRelations.php:43-46` (blob `604f067e:44-47`) | رسالة الـcommit: «Move common polymorphic relations (authors, versions, bookers) to HasPolymorphicRelations trait» |
| 4 | `children` | `4bd3fb22:38-41` (hasMany `BookChild,'book_id','id'`) | `hasMany` على MongoDB | `ddf00112` · 2026-09-30 01:33 | `Entity.php:82-85` — alias لـ`nodes()` (blob `1f191704:69-72`) | الـcommit نفسه يحتوي: `Book` → `854a3109` (حذف children) و`Entity` → `1f191704` (إضافة nodes/children) |

**3.1 لماذا يُعدّ `children` «انتقالاً» وليس حذفاً؟**
`git diff ddf00112^ ddf00112 -- app/Models/Book.php` يحذف 10 أسطر `children()` نهائياً، وفي الـcommit نفسه `git diff ddf00112^ ddf00112 -- app/Models/Entity.php` يضيف `nodes()` و`children()` (alias) وتعليقه: «الاسم المستعار للعلاقة لضمان التوافق الكامل مع الكود السابق». أي أن **الاسم بقي متاحاً عبر الأب، لكن الدلالة تغيّرت**: من `books.book_id` في MongoDB إلى `content_nodes.entity_type='Book'`.

**3.2 محذوف لم يُنتقل (1):** `HybridRelations` (`MongoDB\Laravel\Eloquent\HybridRelations`) كان في `Book.php:10,23` (blob `4bd3fb` و`e2b43a`) وحُذف في `854a3109` مع `children()`؛ لم يُضف إلى `Entity` ولا إلى أي سمة. الدليل: `git diff ddf00112^ ddf00112 -- app/Models/Book.php` (سطر `-use MongoDB\...`)، و`grep -rn HybridRelations app/Models/Entity.php app/Traits` → لا نتائج.

**3.3 ما لم ينتقل ويبقى محلياً:** `topics()` (`Book.php:49-52`، منذ `76d3f7eb:59-62`).

**الأدلة الإضافية:**
1. السمة كانت **موجودة ومستخدمة** قبل النقل: `Entity a669731c:16` = `use HasFactory, SoftDeletes, HasPolymorphicRelations, HasCommonScopes, HasUuids;` — لذلك حذف العلاقات من `Book` لم يكن قطعاً بل تفويضاً للأب.
2. السمة قبل النقل (`b00ddf26`) لا تحوي `versions/authors/bookers` (فحص `grep 'function '` يعطي `activities, comments, reviews, favourites, notes, deletions, searchTerms, views, tags, categories, collections, series` فقط)، وبعده (`604f067e`) تحويها في الأسطر 28، 36، 44.
3. `HasPolymorphicRelations.php:7` تستورد `App\Models\Book` وتستخدمه في `getSupportedEntityTypes()` (`:114`) — أي أن السمة تعرف `Book` كطرف، وهو اتجاه اعتماد معاكس يستحق الملاحظة.
4. `contents()` في السمة (`:255-258`) تنادي `$this->nodes()` المعرّفة في `Entity` — اعتماد عكسي داخل السمة، يعمل لـ`Book` فقط حيث `Entity` يوفّر `nodes()`.

---

## 4. تعارض `use HasFactory` المكرر

**الواقع:** `Entity.php:31` يستخدم `HasFactory`، و`Book.php:22` يستخدمها مرة أخرى، مع استيراد مستقل في `Book.php:5`. التكرار موجود في **9/9** نسخ `Book` (من `ddbae16e:9` إلى `00f386:22`) رغم أن `Entity` استخدمها منذ أول نسخة (`597eb299:16`).

### 4.1 هل هو خطأ قاتل؟
**لا.** السمة تُستخدم في صنفين مختلفين (أب وابن)، وهذا مسموح في PHP؛ لا يقع «تعارض سمات» لأن التعارض يحدث داخل الصنف الواحد فقط. ولا يوجد `initializeHasFactory` في السمة (`grep` على `HasFactory.php` → لا نتائج)، فلا تُهيَّأ مرتين.

### 4.2 هل يغيّر السلوك؟
**لا اليوم.** لأن `factory()` تعتمد `static::newFactory()` (`HasFactory.php:21`)، و`static::class` يساوي `App\Models\Book` سواء وُجدت السمة في `Book` أو ورثها من `Entity`. أُثبت عملياً:

```
php -r 'trait T { public static function f(){ return static::class; } }
        class A { use T; } class B extends A { use T; }
        echo B::f();'   →   B
```

### 4.3 الأثر الحقيقي: **حجب (shadowing) لأي تخصيص مستقبلي في `Entity`**
دالة تُدرجها سمة في الصنف الابن **تحجب** الدالة الموروثة من الأب حتى لو كان الأب قد عرّفها بنفسه. أُثبت عملياً:

```
trait T { public static function h(){ return "trait"; } }
class A { use T; public static function h(){ return "parent-override"; } }
class B extends A { use T; }
echo B::h();   →   trait      // لا parent-override
```

بالقياس على `Book`: لو أضاف `Entity` لاحقاً `newFactory()` أو `factory()` أو `getUseFactoryAttribute()` مخصّصة (مثلاً لتثبيت مصنع مشترك أو قراءة `#[UseFactory]` بطريقة مختلفة)، فإن `use HasFactory` في `Book` سيعيد إدراج نسخة السمة ويحجب تخصيص الأب **لـ`Book` وحده** دون بقية الوارثين. هذا أخطر من كونه «سطراً زائداً»: يخلق تباعداً صامتاً بين `Book` وإخوته.

### 4.4 الأثر الثانوي
- ضجيج في التحليل الساكن وفي قراءة العقد: يبدو كأن `Book` يحتاج `HasFactory` بينما هو موروث.
- `Book` يستورد `Illuminate\...\HasFactory` (`Book.php:5`) بلا حاجة حقيقية.
- ليس سبباً لأي خطأ حالي: `BookFactory` يُحلّ عبر `Factory::factoryForModel(static::class)` (`HasFactory.php:21`).

**القرار:** **لا يُنسخ** `HasFactory` إلى العقد المحلي لـ`Book`؛ يُحذف من `Book` (توصية لـB7) ويبقى في `Entity` وحده. لا أثر سلوكي متوقع بعد الحذف، لأن الوراثة توفّر `factory()` نفسها.

**الأدلة:** `Entity.php:31` · `Book.php:22` · `HasFactory.php:19-40` · نتيجة `php -r` أعلاه · وجود التكرار في 9/9 blobs.

---

## 5. `$fillable` في `Book`: **تجاوز كامل، لا دمج**

| السؤال | الجواب | الدليل |
|---|---|---|
| هل تدمج Eloquent `$fillable` الأب مع الابن؟ | **لا.** إعادة إعلان الخاصية في الابن تلغي قيمة الأب بالكامل | خاصية PHP عادية؛ `GuardsAttributes.php:42` (`getFillable` تُعيد الخاصية كما هي)؛ لا استدعاء تلقائي لـ`mergeFillable()` (`:68`) |
| ما شكل `Book` الحالي؟ | 10 حقول: `title, slug, author, isbn, status, description, cover_path, file_path, created_at, updated_at` | `Book.php:25-36` |
| ما شكل `Entity`؟ | حقلان فقط: `title, slug` | `Entity.php:37` |
| أُثبت عدم الدمج عملياً | `class B extends A { protected $fillable=['author']; }` → `["author"]` وليس `["title","slug","author"]` | مخرَج `php -r` في §0-6 |

### 5.1 ماذا لو حُذفت `title`/`slug` من `$fillable` في `Book`؟ (تحليل فقط، بلا تعديل)

1. **لن يعوّضهما `$fillable` الأب**، لأن خاصية `Book` تحجب خاصية `Entity`؛ `getFillable()` على نسخة `Book` ستُعيد القائمة المحلية فقط (`GuardsAttributes.php:42`).
2. `isFillable('title')` → `false` (`GuardsAttributes.php:180`)، ثم `isGuarded('title')` → `true` لأن `$guarded` الافتراضي `['*']` (`GuardsAttributes.php:21,208-209`). فتصبح `title`/`slug` **غير قابلتين للتعبئة الجماعية في `Book` وحده**، بينما تبقى قابلة في بقية الوارثين.
3. في Laravel 12 الافتراضي (بلا `Model::preventSilentlyDiscardingAttributes()`، ولم أجد استدعاءً له في `app/Providers` أو `config`): `fill()` يمرّر فقط المفاتيح القابلة للتعبئة (`Model.php:608-630`، `GuardsAttributes.php:272-279`) و**يتجاهل** الباقي بصمت؛ ولا يُرمى `MassAssignmentException` إلا إذا كان النموذج `totallyGuarded` (`GuardsAttributes.php:261-264`) وهو ليس كذلك لأن `$fillable` غير فارغة.
4. الأثر المتسلسل: `Book::create(['title' => '…', 'slug' => '…'])` لا يضبط الحقلين → يصل `saving` في `Entity.php:43-60` و`$entity->title` فارغ، فيُولَّد `slug` من نص فارغ؛ `SlugHelper::generate(?string)` يقبل `null` ويحوّله إلى `''` (`app/Helpers/SlugHelper.php:21-24`)، ثم يقع fallback إلى `Str::uuid()` (`Entity.php:46`). أي أن الكتاب يُحفظ بـ`slug` عشوائي و`title` فارغ — عطل صامت لا خطأ صريح.
5. إن كان هناك `Book::create()` يمرّر `status` أو `isbn` فقط دون `title`، فلن يتغيّر شيء لأنها باقية في القائمة.

**خلاصة:** `title`/`slug` في `$fillable` الخاص بـ`Book` **ليست تكراراً زائداً**، بل **شرط بقاء التعبئة الجماعية**. حذفهما «لأنهما موروثتان» خطأ شائع ومكلف. نفس المنطق ينطبق على بقية الحقول المحلية (`author`, `isbn`, `status`, `cover_path`, `file_path`).

### 5.2 ملاحظتان على القائمة الحالية
- `created_at` و`updated_at` **مدرجتان في `$fillable`** (`Book.php:34-35`) ولا مثيل لهما في `Entity.php:37`. هذا يسمح بتعيين الطوابع الزمنية جماعياً. Eloquent لا يطمس القيمة المعيّنة: `updateTimestamps()` يضبط `updated_at` فقط إن لم تكن «متسخة» (`HasTimestamps.php:67-81`). أي أن قيمة المستخدم تبقى. هذه فجوة عقدية (قرار B3/B7) وليست موروثة.
- `cover_path` و`file_path` مدرجتان، وهما بالضبط مدخلا `getCoverUrlAttribute()`/`getFileUrlAttribute()` الموروثتين (`Entity.php:110-136`) — ترابط مباشر بين `$fillable` المحلي و`$appends` الموروث.

**الأدلة:** `Book.php:25-36` · `Entity.php:37` · `GuardsAttributes.php:21,42,68,171-194,261-279` · `Model.php:608-630` · `HasTimestamps.php:67-81` · نتيجة `php -r` (§0-6).

---

## 6. ما **يبقى** في `Book` (ولا يُستخرج إلى الأب)

| العضو | الدليل الحالي | لماذا يبقى |
|---|---|---|
| `$table = 'books'` | `Book.php:23` | `Entity` لا يعلن `$table` إطلاقاً (`grep -n table app/Models/Entity.php` → لا نتائج)؛ فبدونه يُشتق `entities` |
| `use HasFactory` | `Book.php:22` | **يُحذف** لأنه موروث (§4) — وليس من «ما يبقى» |
| `$fillable` المحلي | `Book.php:25-36` | تجاوز لا دمج، ويحمل حقول `Book` الخاصة + `title/slug` (§5) |
| `getDisplayNameAttribute()` | `Book.php:41-44` | عضو خاص بـ`Book` في 9/9 نسخ؛ صيغته ثابتة `"{$this->title} - {$this->author}"` |
| `topics()` | `Book.php:49-52` | لم يُنقل إلى أي سمة؛ `belongsToMany(Topic,'book_topic')` |
| docblock الصنف | `Book.php:7-19` | توثيق فقط؛ لا يذكر `status` ولا الأعضاء الموروثة (`id`/`slug`/`serial_number`/`type`) |

**ما لا يبقى:** كل ما في §2. وأي إعادة تعريف له في `Book` = تكرار أو حجب.

**الأدلة:** `Book.php:23,25-36,41-44,49-52` · غياب `$table` من `Entity.php` · `git diff 854a31 00f386` يضيف `status` فقط · `agents/B1/report.md:144` (topics لم يُحذف بعد `76d3f7`).

---

## 7. المخاطر (مرتبة)

| # | الخطر | الميكانيزم | الدليل | الأثر |
|---|---|---|---|---|
| ر1 | **تكرار `HasFactory` يحجب تخصيص الأب** | دالة السمة في الابن تسبق الموروثة من الأب | `Book.php:22` · `Entity.php:31` · `HasFactory.php:33-40` · تجربة `php -r` (§4.3) | تباعد صامت بين `Book` وبقية الوارثين عند أي تغيير مستقبلي في `Entity` |
| ر2 | **`children()` غيّرت دلالتها بلا تغيير اسمها** | alias جديد إلى `nodes()` بدل `hasMany(BookChild)` | `4bd3fb22:38-41` (القديم) · `Entity.php:82-85` (الجديد) · `ddf00112` (نفس الـcommit) · `app/Models/BookChild.php` **غير موجود** (`ls` → No such file) | أي كود ينادي `$book->children()` يتوقع عقد MongoDB فيجد `ContentNode`؛ وبيانات `BookChild` القديمة بلا مسار قراءة |
| ر3 | **`$fillable` يتجاوز ولا يدمج** | إعادة إعلان الخاصية تُلغي قائمة الأب | §5 · `GuardsAttributes.php:42` · نتيجة `php -r` | حذف `title/slug` «لأنهما موروثتان» يعطّل التعبئة الجماعية صامتاً؛ وإضافة `created_at/updated_at` تسمح بتعيين الطوابع |
| ر4 | **كاش الإحصاءات ينادي علاقة غير موجودة** | `getCachedStats()`/`getCachedWithRelations()` تنادي `reviews()` | `Entity.php:155,171` · `grep -rn 'function reviews' app --include=*.php` → لا نتائج · `app/Models/Review.php` غير موجود | `Book::getCachedStats()` و`getCachedWithRelations()` عرضة لـ`BadMethodCallException` عند أول استدعاء |
| ر5 | **`slug` يُعاد توليده فوق قيمة صريحة** | الشرط `empty($slug) \|\| isDirty('title')` | `Entity.php:45-58` · `Book.php:27` (slug قابل للتعبئة) | تحديث عنوان كتاب يغيّر `slug` وروابطه القائمة، حتى لو مرّر المستخدم slug يدوياً |
| ر6 | **`$appends` يفرض قراءة قرص عند كل تمثيل** | `cover_url`/`file_url` مضافتان دائماً | `Entity.php:98,110-136` · قرص `media` في `config/filesystems.php:50-56` · `Book` يملك `cover_path/file_path` (`Book.php:31-32`) | تكلفة توليد رابط لكل `Book` في JSON، وسلوك مختلف بين بيئات حسب `MEDIA_URL` |
| ر7 | **`$dates` عديمة الأثر** | Laravel 12 لا يقرأ `$dates` | `Entity.php:39` · `HasAttributes.php:1643-1649` | لا خطر وظيفي (SoftDeletes يضبط الـcast)، لكنها إرث مضلّل يجب ألا يُنسخ كأنه فعّال |

---

## 8. الفجوات وحدود التحليل

1. **`BookChild`**: النموذج غير موجود في الشجرة الحالية (`ls app/Models/BookChild.php` → لا يوجد)، لكن لم أتحقق من تاريخ حذفه (خارج نطاق B2). المؤكد: `Book` اعتمد عليه بين 2025-12-29 و2026-09-30 (`4bd3fb:40`).
2. **`serial_number`**: لا كود في `Entity` يعيّنه؛ لا `$fillable` ولا cast. مصدره (trigger/observer/DB) خارج نطاق B2 → B3/B5.
3. **`reviews()`**: غير معرّفة في `app/` كله وقت الكتابة، لكن قد تُعرّف عبر macro ديناميكي لم أبحث عنه. لم أختبر الاستدعاء فعلياً (لا تشغيل للتطبيق).
4. **`entity_type` في `content_nodes`**: لم أفحص المخطط؛ فقط علاقة `morphMany(ContentNode,'entity')` كما هي في `Entity.php:76`.
5. **أثر `HasFactory` على `BookFactory`**: لم أفتح المصنع (نطاق B3)؛ الاستنتاج مقصور على آلية `HasFactory`.
6. **`getMorphClass`**: لم أتحقق هل يوجد `Relation::morphMap` يغيّر اسم `Book` البوليمورفي (نطاق B1/B5).

---

## 9. خلاصة القرار

- **يُورَّث ولا يُنسخ:** 21 عضواً (5 سمات، 2 hooks، 2 علاقات، 6 توجيه/تمثيل، 3 كاش، خاصيتان، عقد المفتاح).
- **نُقل تاريخياً:** 4 أعضاء (`versions`, `authors`, `bookers` → `HasPolymorphicRelations` في 2025-12-28؛ `children` → `Entity` في 2026-09-30). و`HybridRelations` حُذف ولم يُنقل.
- **يبقى محلياً:** `$table`, `$fillable` (تجاوزاً), `getDisplayNameAttribute`, `topics`, docblock.
- **يُحذف من `Book`:** `use HasFactory` (تكرار يحجب الأب) — توصية لـB7، بلا تعديل نُفّذ هنا.

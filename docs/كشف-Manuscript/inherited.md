# الموروث في `Manuscript` — ما لا يُنسخ

> **النطاق:** `app/Models/Entity.php` وسماته، **بمقدار أثرها على `Manuscript` فقط**. لا إعادة كشف لـ`Entity`، ولا تحليل لـ`Book`/`Audio`/`Video`/`ContentNode`، ولا تعديل لأي ملف.
>
> **النسخة المرجعية الحالية:**
> - `app/Models/Manuscript.php` = blob `a60246e7fe0a2a4e36e9376738ca311642e19cec` (236 سطراً) — رأس `postgre/EntityAdapter` عند `1d8e483c772abe9762e934b19bcba6f491ce1625`.
> - `app/Models/Entity.php` = blob `0ad16f6200d89b4ccbc8568e76e48fc9e90103de` (V11، 179 سطراً).
> - `app/Traits/HasPolymorphicRelations.php` = blob `8621b566f3001ff575f4e5fc9e2e84c1d9a999cf`.
> - `app/Traits/HasCommonScopes.php` = blob `0e28b1d962bc6e9f8e1fbb85432a8e2ccc6fd17e`.
>
> **تحقق التطابق:** `git hash-object` على ملفات العمل يعيد نفس الـblobs أعلاه. كل استنتاجات PHP أدناه مُتحقَّق منها بـ`php artisan tinker` على نفس الشجرة (الناتج مذكور حرفياً).
>
> **تاريخ التوليد:** 2026-11-30.

---

## 0. الخلاصة التنفيذية

| البند | القيمة | الدليل |
|---|---|---|
| `Manuscript extends Entity` | **15/15** | كل ملفات `النسخ/`؛ `versions.json` → `"extends":"Entity"` |
| سمات معلنة داخل `Manuscript` | **0 في 15/15** | `grep '^    use '` = 0؛ `versions.json` → `"traits":[]` |
| أعضاء تطبيقية موروثة (لا تُنسخ) | **49** = 16 عضواً في `Entity` + 5 سمات + 25 من `HasPolymorphicRelations` + 3 scopes | §2 |
| دوال إطارية موروثة (لو عُدّت) | **29** إضافية → الإجمالي **78** | §2.3 |
| `$fillable` المحلي | **51 مفتاحاً** = 44 عموداً + 7 مفاتيح توافق بلا أعمدة | §5 |
| `versions()` الفعّالة | **المحلية `hasMany`** (تتجاوز الموروثة `morphMany`) | §3 |
| `children()` المحلية | اختفت في 2026-09-30؛ الموروثة `Entity::children()` تغطي الاسم لا البيانات | §4 |
| `book_id` | محلي في `a60246e7` فقط؛ **ليس موروثاً** | §6 |
| `book()` | **غير موجودة** في 15/15 ولا في `Entity` ولا في السمة | §6 |

---

## 1. إثبات `Manuscript extends Entity` في 15/15

| # | blob | السطر | `extends` | `$table` |
|---|---|---|---|---|
| 1 | `43f8a2109d14` | 5 | `Entity` | `manuscripts` (7) |
| 2 | `41f87d3e59d6` | 5 | `Entity` | `manuscripts` (7) |
| 3 | `e47938a3b369` | 5 | `Entity` | `manuscripts` (7) |
| 4 | `7b549ef5e813` | 5 | `Entity` | `manuscripts` (7) |
| 5 | `a8be4fd9cd8d` | 5 | `Entity` | `manuscripts` (7) |
| 6 | `34bd12ff8d02` | 5 | `Entity` | `manuscripts` (7) |
| 7 | `fef44339d5e6` | 24 | `Entity` | `manuscripts` (26) |
| 8 | `638e80973b7f` | 24 | `Entity` | `manuscripts` (26) |
| 9 | `adf451886e34` | 24 | `Entity` | `manuscripts` (26) |
| 10 | `c8122542af4d` | 24 | `Entity` | `manuscripts` (26) |
| 11 | `f2cb5baa4cb6` | 24 | `Entity` | `manuscripts` (26) |
| 12 | `42e03ae95a9f` | 24 | `Entity` | `manuscripts` (26) |
| 13 | `55d5692190f7` | 24 | `Entity` | `manuscripts` (26) |
| 14 | `eb9af4f14a9a` | 24 | `Entity` | `manuscripts` (26) |
| 15 | `a60246e7fe0a` | 24 | `Entity` | `manuscripts` (26) |

**الأدلة (≥3):**
1. `docs/كشف-Manuscript/versions.json` → `meta.blobs_total = 15`، وكل كائن نسخة يحمل `"class_declaration": "class Manuscript extends Entity"` و`"extends": "Entity"`.
2. الملفات الحرفية: `docs/كشف-Manuscript/النسخ/43f8a2109d14b259696b006adc5cc1cccac2da7d.php:5` و`docs/كشف-Manuscript/النسخ/a60246e7fe0a2a4e36e9376738ca311642e19cec.php:24` — السطر نفسه في 15 ملفاً.
3. `tests/Unit/Models/ManuscriptTest.php:17-18`: `new Manuscript([...])` ثم `assertInstanceOf(\App\Models\Entity::class, $manuscript)`.
4. التحقق الوقت التشغيلي: `(new ReflectionMethod(App\Models\Manuscript::class,'booted'))->getDeclaringClass()->getName()` = `App\Models\Entity`؛ أي أن الوراثة فعّالة لا لفظية.
5. `Entity` نفسه يحمل السمات الخمس منذ V01: `docs/كشف-Entity-المجرد/النسخ/597eb2993a31cb02c2634ae731a11576d81b3fc6.php:16` — لذا كل وارث في 15/15 يرثها.

---

## 2. جدول «الموروث — لا يُنسخ»

### 2.1 أعضاء `Entity` الذاتية والسمات

| العضو/المجموعة | المصدر | الدليل | الأثر على `Manuscript` | يُنسخ إلى M7؟ |
|---|---|---|---|---|
| `use HasFactory, SoftDeletes, HasPolymorphicRelations, HasCommonScopes, HasUuids` | `Entity` | `app/Models/Entity.php:31` | كل السلوك أدناه فعّال بلا سطر محلي | **لا** |
| `$fillable = ['title','slug']` | `Entity` | `Entity.php:37` | **مُغطّى تماماً** بإعادة تعريف Manuscript لـ51 مفتاحاً؛ لا دمج | **لا** (لكن `title/slug` يبقيان محلياً — §5.2) |
| `$dates = ['deleted_at']` | `Entity` | `Entity.php:39` | موروث فعلياً؛ بلا أثر في Laravel 12 (`getDates()` يعيد الطوابع فقط) | **لا** |
| `$appends = ['type','formatted_serial_number','cover_url','file_url']` | `Entity` | `Entity.php:98` | تظهر في JSON لكل مخطوطة؛ لا `$appends` محلي | **لا** |
| `booted()` | `Entity` | `Entity.php:41` | يسجّل `saving` و`deleting` لكل مخطوطة | **لا** |
| `saving` | `Entity` | `Entity.php:43-60` | يولّد/يحدّث `slug` عند الفراغ أو تغيّر `title`، مع تفرّد `-2/-3` | **لا** |
| `deleting` | `Entity` | `Entity.php:62-68` | يحذف `nodes()` ناعماً، أو `forceDelete` عند الحذف النهائي | **لا** |
| `nodes()` | `Entity` | `Entity.php:74-77` | `morphMany(ContentNode,'entity')->orderBy('order')` | **لا** |
| `children()` | `Entity` | `Entity.php:82-85` | alias يعيد `$this->nodes()` — انظر §4 | **لا** |
| `getRouteKeyName()` | `Entity` | `Entity.php:90-93` | التوجيه بـ`slug`؛ لا override محلي | **لا** |
| `getTypeAttribute()` | `Entity` | `Entity.php:100-103` | `class_basename($this)` = **`Manuscript`** (PascalCase) | **لا** |
| `getFormattedSerialNumberAttribute()` | `Entity` | `Entity.php:105-108` | `'#' . str_pad($serial_number,5,'0',STR_PAD_LEFT)` | **لا** |
| `getCoverUrlAttribute()` | `Entity` | `Entity.php:110-122` | يقرأ `cover_path` الموروث/المحلي ويحوّله لرابط `media` | **لا** |
| `getFileUrlAttribute()` | `Entity` | `Entity.php:124-136` | يقرأ `file_path` بالمنطق نفسه | **لا** |
| `getCached($id)` | `Entity` | `Entity.php:138-145` | مفتاح `entity.{FQCN}.{id}` — لا مستهلكين حاليون | **لا** |
| `getCachedWithRelations()` | `Entity` | `Entity.php:150-157` | مفتاح `entity.{morphClass}.{key}.with_relations`؛ ينادي `reviews()` غير الموجودة | **لا** |
| `getCachedStats()` | `Entity` | `Entity.php:162-178` | مفتاح `entity.{morphClass}.{key}.stats`؛ ينادي `reviews()` غير الموجودة | **لا** |

> **حساب العدّ:** صف `use` أعلاه يمثل **5 أعضاء** (5 سمات). مجموع الصفوف 17، وبفكّ صف السمات = **16 عضواً + 5 سمات = 21**. ومعه 25 من `HasPolymorphicRelations` + 3 scopes = **49**.

### 2.2 علاقات `HasPolymorphicRelations` (25 عضواً)

| العلاقة/الدالة | الدليل | الحالة في `Manuscript` |
|---|---|---|
| `versions()` | `app/Traits/HasPolymorphicRelations.php:27-30` | **مُغطّاة محلياً** بـ`hasMany` — §3 |
| `authors()` | `Trait:35-38` | موروثة وفعّالة (`morphToMany(Author,'authorable')`) |
| `bookers()` | `Trait:43-46` | موروثة (`morphToMany(Booker,'bookable')`) |
| `activities()` | `Trait:51-54` | موروثة |
| `comments()` | `Trait:56-59` | موروثة |
| `notes()` | `Trait:61-64` | موروثة |
| `deletions()` | `Trait:66-69` | موروثة |
| `tags()` | `Trait:74-82` | موروثة (`taggables`, `withPivot('created_at')`) |
| `categories()` | `Trait:84-92` | موروثة (`categorizables`) |
| `collections()` | `Trait:94-98` | موروثة (`collectables`) |
| `series()` | `Trait:100-104` | موروثة (`seriables`) |
| `contents()` | `Trait:255-258` | موروثة؛ تعيد `$this->nodes()` (اعتماد عكسي على `Entity`) |
| 13 دالة مساعدة | `Trait:111-328` | موروثة: `getSupportedEntityTypes`, `getPolymorphicEntities`, `getEntitiesFromTags/Collections/Series`, `attach/detachToEntity`, `isAttachedTo`, `getPivotDataForEntity`, `attachTagsByName/CategoriesByName`, `copyTagsFrom`, `getCommonTagsWith` |
| `scopeActive/recent/popular` | `app/Traits/HasCommonScopes.php:7-21` | موروثة؛ `popular` بلا سلوك |

**الأدلة (≥3):**
1. `php artisan tinker`: `class_uses_recursive(new Manuscript)` يضم `HasFactory` و`SoftDeletes` و`HasPolymorphicRelations` و`HasCommonScopes` و`HasUuids`.
2. `get_class((new Manuscript)->children())` = `Illuminate\Database\Eloquent\Relations\MorphMany`؛ و`getRouteKeyName()` = `slug`؛ و`getDeletedAtColumn()` = `deleted_at`.
3. `getAppends()` = `type,formatted_serial_number,cover_url,file_url`؛ و`getKeyType()` = `string` و`getIncrementing()` = `false`.
4. `Manuscript::factory()` يعمل لأن `HasFactory` موروثة و`Database\Factories\ManuscriptFactory:11` يربط `$model = Manuscript::class`؛ مستخدمة في `tests/Unit/Factories/FactoryGenerationTest.php:26`.

### 2.3 عقد UUID و`serial_number`

| البند | الدليل | النتيجة على `Manuscript` |
|---|---|---|
| `HasUuids` → `Str::uuid7()` | `vendor/laravel/framework/src/Illuminate/Database/Eloquent/Concerns/HasUuids.php:16-19` | `id` يُولَّد UUIDv7 عند الإنشاء |
| `uniqueIds()` = `[id]` | `vendor/laravel/framework/src/Illuminate/Database/Eloquent/Concerns/HasUniqueStringIds.php:39-42` | لا مفاتيح فريدة أخرى |
| `keyType='string'`, `incrementing=false` | `vendor/laravel/framework/src/Illuminate/Database/Eloquent/Concerns/HasUniqueStringIds.php:72-93` | مُتحقَّق بـtinker |
| `serial_number` عمود مستقل | `database/migrations/2026_01_01_000021_create_manuscripts_table.php:19` | `bigInteger()->autoIncrement()->unique()` |
| `serial_number` غير قابل للتعبئة | `Entity.php:37`؛ و`Manuscript.php:28-81` | غائب عن `$fillable` في 15/15 (فحص آلي) |
| عرضه `#00000` | `Entity.php:105-108` + `$appends` | يظهر في JSON؛ على نموذج غير محفوظ يعطي `#00000` مع deprecation (tinker) |

> **حدود:** هل يملأ PostgreSQL هذا العمود فعلاً عبر `autoIncrement()` على غير الـPK؟ هذه مسألة مخطط/مايجريشن تخص **M3**، ولا تُحسم هنا. الثابت أن `Manuscript` لا يولّده في PHP.

### 2.4 كاش موروث: ثلاث مساحات مفاتيح غير متوافقة

| الدالة | المفتاح | مقارنة بمُبطِل/مدفّئ `EntityCacheObserver` |
|---|---|---|
| `getCached` | `entity.App\Models\Manuscript.{id}` (`Entity.php:140`) | المراقب يكتب/يحذف `entity.Manuscript.{id}` (`app/Observers/EntityCacheObserver.php:144,202`) |
| `getCachedWithRelations` | `entity.manuscript.{id}.with_relations` (`Entity.php:152`) | المراقب يستخدم `entity.Manuscript.{id}.with_relations` (`:145,209`) |
| `getCachedStats` | `entity.manuscript.{id}.stats` (`Entity.php:164`) | المراقب يستخدم `entity.Manuscript.{id}.stats` (`:146,232`) |

**الأثر:** المفاتيح لا تتطابق، لكن **لا مستهلك حالي** لأي من الدوال الثلاث (`grep` على `app/` = 0 خارج التعريف). الخطر كامن لا نشط. كذلك `getCachedWithRelations`/`getCachedStats` تناديان `reviews()` وهي **غير معرّفة** في `Entity` ولا في السمة ولا في `Manuscript` (grep = 0)، فاستدعاؤهما يفشل. **لا تُنسخ هذه الدوال إلى M7.**

---

## 3. `versions()`: المحلية تتجاوز الموروثة — والتعارض حقيقي

### 3.1 التعريفان

```php
// app/Models/Manuscript.php:231-235  (محلي، في 8 blobs)

public function versions()
{
    return $this->hasMany(Version::class, 'versionable_id', 'id')
        ->where('versionable_type', self::class);
}
```

```php
// app/Traits/HasPolymorphicRelations.php:27-30  (موروث عبر Entity)

public function versions()
{
    return $this->morphMany(Version::class, 'versionable');
}
```

### 3.2 أيّهما يُعتمد فعلياً؟

**المحلية.** لأن سمة `HasPolymorphicRelations` تُدمج في `Entity`، ثم `Manuscript` يعرّف `versions()` فيتجاوز الموروث (PHP method overriding). التحقق:

```
ms_versions_decl = App\Models\Manuscript
inherited_impl   = Illuminate\Database\Eloquent\Relations\MorphMany   // استدعاء ReflectionMethod(Entity::versions) على نموذج Manuscript
(new Manuscript)->versions() = Illuminate\Database\Eloquent\Relations\HasMany
```

إذن:
- `$manuscript->versions` و`$manuscript->versions()` → **`hasMany` المحلية**.
- `$manuscript->versions()->toSql()` → `select * from "versions" where "versionable_id" is null and "versionable_id" is not null and "versionable_type" = ? ...`
- `getBindings()` → `["App\\Models\\Manuscript"]`.

### 3.3 أثر `self::class` مقابل morphMap alias

| الحقيقة | الدليل |
|---|---|
| `self::class` في `Manuscript` = **FQCN** `App\Models\Manuscript`، لا يتأثر بـmorphMap | `Manuscript.php:234` + bindings أعلاه |
| morphMap يسجّل `manuscript => Manuscript::class` | `app/Providers/AppServiceProvider.php:166-191`، السطر 170 |
| `getMorphClass()` يعيد alias `manuscript` لأن الصنف داخل الخريطة | `vendor/laravel/framework/src/Illuminate/Database/Eloquent/Concerns/HasRelationships.php:1006-1023` + tinker: `morph=manuscript` |
| الكاتب الفعلي للنسخ يستخدم alias | `app/Services/MediaManagerService.php:131` → `'versionable_type' => $entity->getMorphClass()` |
| قيد PostgreSQL يسمح بالـaliases فقط | `database/migrations/2026_01_01_000024_create_versions_table.php:58` → `CHECK (versionable_type IN ('book','manuscript','audio','video'))` |

**النتيجة العملية:** أي صف تكتبه `MediaManagerService` يحمل `'manuscript'`، بينما استعلام `Manuscript::versions()` يطلب `'App\Models\Manuscript'` → **صفر نتائج دائماً**. والـFQCN نفسه **مستحيل التخزين** تحت قيد `chk_versions_type`.

### 3.4 أثر الكتابة عبر العلاقة المحلية

- `hasMany::save()` يضبط المفتاح الأجنبي فقط: `vendor/laravel/framework/src/Illuminate/Database/Eloquent/Relations/HasOneOrMany.php:332-337,494-497`.
- لا يضبط `versionable_type`؛ بينما `morphMany::save/create` يضبطه من `morphClass`: `vendor/laravel/framework/src/Illuminate/Database/Eloquent/Relations/MorphOneOrMany.php:92-97`.
- `versionable_type` **NOT NULL** بلا default: `..._create_versions_table.php:20`.
- لذلك `$manuscript->versions()->create([...])` أو `->save(new Version)` يفشل بـNOT NULL، وإن مُرِّر النوع يدوياً كـ`'manuscript'` فلن تراه العلاقة، وإن مُرِّر كـFQCN خالف قيد CHECK.

### 3.5 الانتشار والمخاطر

| الموضع | الأثر |
|---|---|
| `app/Http/Controllers/ManuscriptController.php:25` | eager load `versions.publisher` → تُحمَّل فارغة دائماً |
| `app/Services/MediaManagerService.php:127-140` | يكتب `'manuscript'` (الصحيح) لكن لا يستخدم العلاقة المحلية |
| `Entity.php:150-157` | `getCachedWithRelations` لا يحمّل `versions` أصلاً |
| `Entity.php:62-68` | حذف المخطوطة لا يمس `versions` (لا cascade على `versionable`) |

**الحكم:** العلاقة **المعتمدة وقت التشغيل هي المحلية**، لكن **العقد الصحيح هو الموروثة `morphMany`**. المحلية معطوبة بنيوياً، وليست مجرد ازدواج. لا تُنسخ المحلية إلى M7؛ إما تُحذف وتُعتمد الموروثة، أو يُستبدل شرطها بـ`$this->getMorphClass()` (قرار M7).

### 3.6 التاريخ المختصر (داخل ملف Manuscript فقط)

| المرحلة | blob | الصيغة | الدليل |
|---|---|---|---|
| ظهور | `e47938a3` (2025-12-28) | `morphMany(Version,'versionable')` | `docs/كشف-Manuscript/النسخ/e47938a3b36949f41f63178df8dc38544a665a72.php:28` |
| إزالة | `7b549ef5` (2025-12-28) | حُذفت مع `authors()`؛ الرسالة: نقلها إلى `HasPolymorphicRelations` | `versions.json` ترتيب 4 (`first_seen.message`) |
| عودة بصيغة `hasMany` | `adf45188` (2026-01-13) | `hasMany + where versionable_type = self::class` | `docs/كشف-Manuscript/النسخ/adf451886e34ae0ba3d50ffafb0b07bbab765454.php:108` |
| استمرار | 8 blobs حتى `a60246e7` | نفس الصيغة | `docs/كشف-Manuscript/النسخ/a60246e7fe0a2a4e36e9376738ca311642e19cec.php:231` |

**الأدلة (≥3):** التعريفان أعلاه؛ Reflection + tinker SQL/Bindings؛ morphMap + `getMorphClass`؛ الكاتب `MediaManagerService:131`؛ قيد CHECK؛ eager load في `ManuscriptController:25`.

---

## 4. `children()`: التاريخية مقابل `Entity::children()`

### 4.1 التاريخ

| الفترة | blob | الهدف | الدليل |
|---|---|---|---|
| 2026-01-03 | `a8be4fd9` | `hasMany(ManuscriptChild::class,'manuscript_id','id')` | `docs/كشف-Manuscript/النسخ/a8be4fd9cd8d056f9312ea50cdf2ba0858e4ea63.php:68-71` |
| 2026-01-11 → 2026-04-05 | `34bd12ff`, `fef44339`, `638e8097`, `adf45188`, `c8122542`, `f2cb5baa` | `hasMany(ManuscriptPage::class,'manuscript_id','id')` | `docs/كشف-Manuscript/النسخ/f2cb5baa4cb6135d5108d8f8ef57bdfe51d96d4b.php:100-103` |
| 2026-09-30 → الآن | `42e03ae9`, `55d56921`, `eb9af4f1`, `a60246e7` | **لا شيء محلي** | `grep "function children"` = 0 في الأربعة |

إذن `children()` المحلية عاشت في **7 blobs** فقط، واختفت نهائياً في 2026-09-30.

### 4.2 ما الذي يعنيه `Entity::children()` الآن؟

```php
// app/Models/Entity.php:74-85
public function nodes()   { return $this->morphMany(ContentNode::class, 'entity')->orderBy('order'); }
public function children() { return $this->nodes(); }
```

| البُعد | `children()` التاريخية | `Entity::children()` الحالية |
|---|---|---|
| النموذج الهدف | `ManuscriptPage` / `ManuscriptChild` | `ContentNode` |
| نوع العلاقة | `hasMany` صريحة | `morphMany` |
| مفتاح الربط | `manuscript_pages.manuscript_id` | `content_nodes.entity_id` + `entity_type='manuscript'` |
| نوع الصف | صفحة مخطوطة | عقدة محتوى؛ النوع الافتراضي للمخطوطة `folio` (`app/Models/ContentNode.php:96`) |
| الترتيب | لا يوجد | `orderBy('order')` |
| الحذف المتسلسل | **لا** (لم يكن في `deleting`) | **نعم** عبر `Entity::deleting` (`Entity.php:62-68`) |
| العائد | صفحات | عقد/أوراق/فصول موحّدة |

### 4.3 هل تغطيها؟

- **بالاسم والشكل:** نعم — `$manuscript->children` يعمل ويعيد `MorphMany`.
- **بالبيانات:** لا — جدول/نموذج مختلفان، وربط مختلف، ودلالة مختلفة (عقد محتوى لا صفحات).
- **بالكود القديم:** النموذجان `app/Models/ManuscriptPage.php` و`ManuscriptChild.php` **غير موجودين** في الشجرة الحالية، ولا مايجريشن `manuscript_pages`. لذا العلاقة القديمة كانت ميتة أصلاً قبل حذفها.
- **بالآثار الجانبية:** `Entity::deleting` يحذف عقد `ContentNode` فقط؛ أي صفوف قديمة في `manuscript_pages` (إن وُجدت في بيئة قديمة) لا تُحذف ولا تُقرأ.

**الأدلة (≥3):** `Entity.php:74-85`؛ `f2cb5baa:100` (آخر `ManuscriptPage`) و`a8be4fd9:68` (الاسم الأول)؛ غياب الملفين (`ls` فشل)؛ `ContentNode.php:96,131-133,169-177`؛ `Entity.php:62-68`. ملاحظة: بعض الاختبارات ما زالت تشير إلى `App\Models\ManuscriptPage` (`tests/Browser/Studio/StudioHierarchyTest.php:9`) — إرث مكسور يخص M6.

---

## 5. `$fillable`: 51 مفتاحاً = 44 عموداً + 7 مفاتيح توافق

### 5.1 العدّ والتصنيف

- `Manuscript.php:28-81` = **51 مفتاحاً** (عدّ آلي + tinker `fillable=51`).
- مقابل أعمدة مايجريشن `2026_01_01_000021_create_manuscripts_table.php`: **44 مفتاحاً له عمود**.
- **7 مفاتيح بلا أعمدة**، كلها في نهاية المصفوفة تحت تعليق «أسماء توافقية (mutators)» (`Manuscript.php:73`):

| المفتاح | Accessor | Mutator | العمود الحقيقي |
|---|---|---|---|
| `manuscript_century` | `getManuscriptCenturyAttribute` (86) | `setManuscriptCenturyAttribute` (91) | `century` |
| `manuscript_century_label` | `getManuscriptCenturyLabelAttribute` (103) | `setManuscriptCenturyLabelAttribute` (108) | `century` (مشتق) |
| `pages` | `getPagesAttribute` (121) | `setPagesAttribute` (126) | `pages_count` |
| `dimensions` | `getDimensionsAttribute` (134) | `setDimensionsAttribute` (143) | `width_cm` + `height_cm` |
| `location` | `getLocationAttribute` (154) | `setLocationAttribute` (159) | `repository` |
| `manuscript_start` | `getManuscriptStartAttribute` (167) | `setManuscriptStartAttribute` (172) | `incipit` |
| `manuscript_end` | `getManuscriptEndAttribute` (177) | `setManuscriptEndAttribute` (182) | `explicit` |

### 5.2 «تجاوز» أم «تكرار»؟

**تجاوز/توافق، لا تكرار.** ليست أعمدة مكررة، وليست زخرفة: هي **واجهات إدخال قديمة** تُعيد توجيه الـmass assignment إلى الأعمدة الجديدة. ثلاثة أدلة متقاطعة:

1. **الـfillable هو بوابة التعبئة:** `GuardsAttributes::isFillable()` يفحص `getFillable()` فقط (`vendor/laravel/framework/src/Illuminate/Database/Eloquent/Concerns/GuardsAttributes.php:171-181`)، و`getFillable()` يعيد `$this->fillable` حرفياً (`:42-45`). فلا دمج مع `$fillable` الأب.
2. **الـgetter يعمل بلا عمود:** `hasAttribute()` يعتبر وجود get-mutator كافياً (`vendor/laravel/framework/src/Illuminate/Database/Eloquent/Concerns/HasAttributes.php:457-465`)، لذا `$m->pages` يُقرأ من `pages_count`.
3. **الـsetter يكتب العمود الحقيقي:** tinker بعد `fill(['pages'=>350,'manuscript_century'=>'14','dimensions'=>'15x30 سم','location'=>'مكتبة'])`:
   ```
   attributes = {"pages_count":350,"century":14,"width_cm":15,"height_cm":30,"repository":"مكتبة"}
   pages=350  pages_count=350  century=14  manuscript_century='14'
   ```

### 5.3 أثر حذفها من `$fillable`

| السيناريو | الأثر |
|---|---|
| حذفها مع بقاء mutators | `create()/fill()` يتجاهلها **بصمت** (لا `preventSilentlyDiscardingAttributes` في المشروع؛ grep = 0)، فتفقد الطلبات قيمها |
| حذفها مع تفعيل الوضع الصارم لاحقاً | `MassAssignmentException` |
| إبقاؤها وحذف mutator | Eloquent يكتب `attributes['pages']` ثم `save()` → خطأ SQL «column pages does not exist» |
| إبقاؤها مع mutators | السلوك الحالي الصحيح |

**أدلة أن هذه المفاتيح مدخلات حقيقية، لا بقايا:**
- `app/Http/Requests/StoreManuscriptRequest.php:27,29,33-34,36-37` و`UpdateManuscriptRequest.php` تتحقق من `dimensions/pages/manuscript_start/manuscript_end/manuscript_century(_label)`.
- `app/Services/MediaManagerService.php:110-112` يمرّر `manuscript_century`, `dimensions`, `pages`, `manuscript_start`, `manuscript_end`.
- `tests/Unit/Models/ManuscriptTest.php:24-33` ينشئ بـ`manuscript_century` و`pages` ثم يؤكد القيمتين.
- `tests/Unit/Models/ActivityTest.php:65,166-167` ينشئ مخطوطات بـ`manuscript_century`.

### 5.4 `title` و`slug`: موروثان نظرياً، محليان عملياً

رغم أن `Entity::$fillable = ['title','slug']` (`Entity.php:37`)، فإن إعادة تعريف الخاصية في `Manuscript` **تستبدل** قيمة الأب ولا تدمجها. لذلك:
- `title` و`slug` موجودان في `$fillable` المحلي في **15/15** (فحص آلي).
- حذفهما من المحلي لا يورّثهما؛ بل يجعلهما غير قابلين للتعبئة (لأن `$fillable` الأب مُغطّى).
- `slug` يُولَّد في `saving` الموروث، لكنه أيضاً قابل للتعبئة صراحةً.

### 5.5 ملاحظات جانبية على الـ51

- `created_at` و`updated_at` قابلان للتعبئة (كل النسخ) — يسمح للعميل بضبط الطوابع.
- `metadata` و`codicological_records` أعمدة `jsonb` بلا `$casts` محلي أو موروث؛ المصنع يرمّزهما يدوياً `json_encode([])` (`database/factories/ManuscriptFactory.php:48-49`). إسناد مصفوفة مباشرة سيسبب خطأ تحويل.
- المفاتيح السبعة **لا تظهر** في `toArray()` (ليست `$appends`)، بينما تظهر الأعمدة الحقيقية (`pages_count`, `century`, …) — متحقَّق بـtinker.
- الـPHPDoc المحلي (`Manuscript.php:5-23`) يوثّق `author/language/publisher` وهي **ليست أعمدة** في المخطط الحالي، ولا يوثّق `book_id` ولا الحقول الجديدة ولا `$appends` الموروثة — انحراف توثيقي.

**الأدلة (≥3):** العدّ الآلي 51/44/7؛ أزواج accessor/mutator بأرقامها؛ tinker `attributes`؛ `isFillable('pages')=true` و`isFillable('serial_number')=false`؛ Requests + MediaManagerService + الاختبارات.

---

## 6. `book_id` و`book()` — تصريح صريح

| السؤال | الجواب | الدليل |
|---|---|---|
| هل `book_id` عضو موروث؟ | **لا** | `Entity.php` كله لا يذكره؛ لا في `$fillable` ولا في أي علاقة |
| هل هو محلي؟ | **نعم، في `a60246e7` فقط** (السطر 35) | فحص 15 blobاً: `book_id` = 1/15 |
| هل `book()` موجودة؟ | **لا** | `grep "function book"` = 0؛ `method_exists($m,'book')=false`؛ ولا في `Entity` ولا في السمة |
| هل هو عمود؟ | نعم، `foreignUuid('book_id')->nullable()->constrained('books')->nullOnDelete()` | `..._create_manuscripts_table.php:28` |
| هل هو قابل للتعبئة؟ | نعم (`isFillable('book_id')=true`) | tinker |
| ما أثر الحذف؟ | `nullOnDelete` على مستوى DB | نفس السطر 28 |

**الخلاصة:** `book_id` **حقل محلي خالص** أُضيف في النسخة الأخيرة، بلا علاقة Eloquent مقابلة داخل `Manuscript`. وجوده في `$fillable` يعني أن أي طلب يستطيع تعيينه مباشرة (مقيداً بوجود الصف في `books`). لا يُنسب إلى الوراثة، ولا يُنسخ من `Entity`، ولا تُضاف `book()` إلى M7 بحجة الوراثة. الطرف العكسي `Book::manuscripts()` ومسارات الحذف مسؤولية **M4/M3**.

**الأدلة (≥3):** `Manuscript.php:35`؛ `Manuscript.php` grep `function book` = 0؛ `Entity.php:37` و`Entity.php` grep = 0؛ tinker `method_exists=false`؛ مايجريشن السطر 28؛ فحص 15 blobاً.

---

## 7. أهم المخاطر (مرتبة)

| # | الخطر | الشدة | الأثر | الدليل |
|---|---|---|---|---|
| 1 | `versions()` المحلية تطلب FQCN والبيانات تُكتب بـalias | **حرجة/صامتة** | كل `versions` لمخطوطة = فارغة؛ `versions()->save()` يفشل NOT NULL؛ FQCN يخالف CHECK | §3.2-3.4 |
| 2 | `children()` لم تعد تغطي صفحات المخطوطة | **عالية** | تغيّر دلالي كامل؛ لا حذف متسلسل للصفحات القديمة؛ كود/اختبارات قديمة تشير لنموذج غير موجود | §4 |
| 3 | 7 مفاتيح fillable مقترنة بـmutators | **عالية** | حذفها يفقد المدخلات بصمت؛ فصلها عن mutators يسبب خطأ SQL | §5.3 |
| 4 | `$appends['type']` = `Manuscript` بينما morph alias = `manuscript` | متوسطة | `EntityType::tryFrom($entity->type)` = `null` → صيغة افتراضية `mp4` بدل `pdf` في `MediaManagerService:138`؛ متحقَّق بـtinker | §2.1، `EntityType.php:10,31` |
| 5 | `book_id` قابل للتعبئة بلا علاقة/تحقق كياني | متوسطة | تعيين مباشر لأي Book موجود؛ لا traverse لكائن Book | §6 |
| 6 | كاش ثلاثي المفاتيح + دوال تنادي `reviews()` غير الموجودة | منخفضة/كامنة | لا مستهلكين حاليين؛ تفشل عند أول استدعاء | §2.4 |
| 7 | `formatted_serial_number` على `serial_number` غير مهيأ | منخفضة | `#00000` + deprecation؛ يعتمد على ملء DB | §2.3 |

---

## 8. ما يجب على M7 ألا ينسخه (قائمة تحقق)

- السمات الخمس وأي `use` داخل الصنف.
- `booted/saving/deleting`، ومنطق slug/التفرّد، وحذف `nodes`.
- `nodes()`، `children()`، `getRouteKeyName()`.
- `$dates` و`$appends` وأي accessor موروث (`type`, `formatted_serial_number`, `cover_url`, `file_url`).
- `getCached`، `getCachedWithRelations`، `getCachedStats`.
- علاقات السمة الـ12 ودوالها المساعدة، وscopes الثلاثة.
- عقد UUID و`serial_number` (يُوثَّق، لا يُعاد تعريفه).
- كتلة `$fillable` الأب — ومع ذلك **يبقى `title/slug` محلياً** لأن الخاصية مُعادة التعريف.
- `book()` — غير موجودة أصلاً، ولا تُضاف بذرية الوراثة.

---

## 9. الفجوات وحدود التحقق

1. **`serial_number` على PostgreSQL:** `bigInteger()->autoIncrement()` لعمود غير PK — هل يولّد sequence/default؟ **M3**.
2. **`versions` على بيانات حقيقية:** لم يُنفَّذ استعلام DB؛ الاستنتاج من SQL bindings + قيد CHECK + كاتب `getMorphClass`. أي صف قديم بـFQCN كان سيخالف القيد.
3. **`manuscript_pages` تاريخياً:** لا مايجريشن في الشجرة الحالية؛ لا يمكن الجزم بوجود بيانات قديمة في بيئات منشورة. **M3/M6**.
4. **مراقبات `Entity*Observer`:** مسجّلة مركزياً (`AppServiceProvider.php:206-219`) لا بالميراث؛ أثرها على كاش/تدقيق المخطوطة **M5**.
5. **`Book::manuscripts()` وسلوك حذف `book_id`:** **M4/M3**.
6. **حقول المحتوى (`folio_number`/`page_number`/`transcription_status`):** تعيش في `content_nodes` (`ContentNode.php:62-64`)؛ ليست موروثة ولا محلية في `Manuscript`. **M3/M4**.
7. **`reviews()`:** غير معرّفة في أي من الملفات الثلاثة؛ لم يُبحث في نماذج أخرى. لا تُفترض.

---

## 10. فهرس الأدلة التنفيذية

```text
# تطابق الشجرة مع blobs
git hash-object app/Models/Manuscript.php app/Models/Entity.php \
  app/Traits/HasPolymorphicRelations.php app/Traits/HasCommonScopes.php
# a60246e7... / 0ad16f62... / 8621b566... / 0e28b1d9...

# إثبات الوراثة والتعارض
php artisan tinker --execute="..."
# morph=manuscript
# versions=HasMany            children=MorphMany
# fillable=51                 keyType=string inc=false
# appends=type,formatted_serial_number,cover_url,file_url
# dates=created_at,updated_at
# SQL bindings: ["App\\Models\\Manuscript"]

# العدّ
python3: 51 fillable / 7 no-column / 15 blobs with title+slug / book_id 1/15
```

**ملفات المصدر المقروءة:** `app/Models/Entity.php`, `app/Models/Manuscript.php`, `app/Traits/HasPolymorphicRelations.php`, `app/Traits/HasCommonScopes.php`, `app/Providers/AppServiceProvider.php`, `database/migrations/2026_01_01_000021_*`, `2026_01_01_000024_*`, `app/Services/MediaManagerService.php`, `app/Http/Controllers/ManuscriptController.php`, `app/Enums/EntityType.php`, `app/Observers/EntityCacheObserver.php`, `app/Models/ContentNode.php` (كطرف فقط)، `vendor/laravel/framework/**`, `docs/كشف-Entity-المجرد/**`, `docs/كشف-Manuscript/versions.json`, `docs/كشف-Manuscript/النسخ/**`.

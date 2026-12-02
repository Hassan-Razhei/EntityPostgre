# R4 — سمات `App\Models\Entity` المجرّد

**النطاق:** السمات الخمس المستخدمة في `app/Models/Entity.php` فقط، عبر المستودعات الثلاثة (`zaidd.git`, `hassan.git`, `postgre.git`) والنسخة المثبّتة في مشروع العمل.
**قيود التُزمت:** لم يُفتح أي وارث (`Book` / `Manuscript` / `Audio` / `Video`) ولا أي نموذج آخر؛ المستودعات المرجعية الثلاثة bare ولم يُنفَّذ فيها إلا أوامر قراءة (`log/cat-file/for-each-ref/rev-parse`)؛ كل الأرقام أدناه مستخرجة من git/vendor مباشرةً لا من مخرجات سابقة.

---

## 0) المنهج والأدلة

| # | الأمر / المصدر | الغرض |
|---|---|---|
| E1 | `git log --all --follow --format='%H|%ct|%ci|%s' -- app/Traits/Has{PolymorphicRelations,CommonScopes}.php` في المستودعات الثلاثة | جرد تاريخي لكل كوميت يمسّ الملفين |
| E2 | `git rev-parse <commit>:<path>` | blob كل كوميت |
| E3 | `git cat-file -p <blob> \| sha256sum` + `git cat-file -s` | البصمة والحجم لكل نسخة |
| E4 | `php token_get_all` (`/tmp/opencode/r4gen/methods.php`) | استخراج الدوال **النشطة** فقط (يستثني ما داخل `/* */`) |
| E5 | `diff -u <blob> <blob>` بين النسخ المتتالية | تصنيف كل تغيير |
| E6 | `git for-each-ref --contains <commit>` | المراجع التي تحتوي كل نسخة |
| E7 | `php -r 'ReflectionClass(App\Models\Entity::class)->getTraits()'` | إثبات السمات الخمس المركّبة فعليًا وقت التشغيل |
| E8 | `grep -n 'use HasFactory' docs/كشف-Entity-المجرد/النسخ/*.php` | هل تغيّرت قائمة السمات عبر نسخ Entity الـ11؟ |
| E9 | `composer.lock:1527-1528` | إصدار Laravel = `v12.74.0` |
| E10 | `sha256sum` + `wc -l` لملفات `vendor/laravel/framework/...` | هوية سمات الإطار المثبّتة |
| E11 | `database/migrations/2026_01_01_000020_create_books_table.php` و`..._000030_create_content_nodes_table.php` | ربط `deleted_at` و`uuid` بالمخطط الفعلي |
| E12 | `php -r` + `grep` على `app/Observers/EntityCacheObserver.php` و`app/Providers/AppServiceProvider.php` | ربط الكاش و`morphMap` |

**تصفية التكرار:** 15 صفًا (repo×blob) لـ`HasPolymorphicRelations` + 3 صفوف لـ`HasCommonScopes` = **18 صفًا** تقابل **10 blobs فريدة**. لم يوجد أي مسار تاريخي آخر للملفين (`git log --all --name-only` عبر الثلاثة = المساران الحاليان فقط، بلا rename).

---

## 1) الهوية المثبّتة للسمات الخمس

| # | السمة | النوع | المسار | الهوية المثبّتة في مشروع العمل | ما تضيفه | الحالة |
|---|---|---|---|---|---|---|
| 1 | `HasPolymorphicRelations` | محلية | `app/Traits/HasPolymorphicRelations.php` | blob `8621b566…` · 330 سطرًا · 8942 بايت · sha256 `5dbea7e8…` | 12 دالة علاقة (11 morphMany/morphToMany + `contents`) + 13 دالة مساعدة | نشطة |
| 2 | `HasCommonScopes` | محلية | `app/Traits/HasCommonScopes.php` | blob `0e28b1d9…` · 22 سطرًا · 429 بايت · sha256 `afedd37d…` | 3 scopes: `active`, `recent`, `popular` (no-op) | نشطة شكليًا / شبه خاملة |
| 3 | `HasFactory` | إطار | `vendor/laravel/framework/src/Illuminate/Database/Eloquent/Factories/HasFactory.php` | Laravel `v12.74.0` · 62 سطرًا · sha256 `b6cb2b16…` | `factory()` + `newFactory()` + دعم `#[UseFactory]` | نشطة بالوراثة |
| 4 | `SoftDeletes` | إطار | `vendor/laravel/framework/src/Illuminate/Database/Eloquent/SoftDeletes.php` | Laravel `v12.74.0` · 292 سطرًا · sha256 `da1b0c13…` | `deleted_at` + Global Scope + `forceDelete/restore/trashed` | نشطة |
| 5 | `HasUuids` | إطار | `vendor/laravel/framework/src/Illuminate/Database/Eloquent/Concerns/HasUuids.php` | Laravel `v12.74.0` · 31 سطرًا · sha256 `f75b8db3…` | مفتاح UUIDv7 + `uniqueIds()` + تحقق UUID | نشطة |

**دليل عدم وجود سمة تاريخية سادسة (E7+E8):**
- `ReflectionClass(Entity::class)->getTraits()` يعيد الخمسة أعلاه حصرًا.
- كل نسخ `Entity.php` الـ11 (V01…V11) تحمل السطر نفسه حرفيًا:
  `use HasFactory, SoftDeletes, HasPolymorphicRelations, HasCommonScopes, HasUuids;`
- إذن أول ظهور لكل سمة في `Entity` = أول كوميت `4434edff` (2025-12-26)، وآخر تغيير في قائمة السمات = **لا شيء** حتى `0ad16f62` (2026-11-30، V11).

---

## 2) `App\Traits\HasPolymorphicRelations`

### 2.1 الهوية

- مطابق حرفيًا لـblob `8621b566f3001ff575f4e5fc9e2e84c1d9a999cf` (آخر نسخة في `postgre`, commit `651b24e291274e0cf07ebb4aef2a527e25776812`, 2026-11-30).
- `sha256sum app/Traits/HasPolymorphicRelations.php` = `5dbea7e8524ad34eaf191a8b4d00ba17535bf9e8020a3a3799bd2728851159e5`، وهو نفسه ناتج `git cat-file -p 8621b566… | sha256sum`.
- لا خصائص ولا ثوابت ولا `$casts`/`$table`/`$fillable`/`bootX`/`initializeX` (grep = لا نتائج). 16 استيرادًا: 15 نموذجًا + `EloquentCollection`.

### 2.2 كل النسخ (9 blobs فريدة)

| الإصدار | blob | LOC | بايت | sha256 (بادئة) | أول ظهور (مُلتزم) | repo | commit الظهور | موجود في | دوال نشطة |
|---|---|---|---|---|---|---|---|---|---|
| V01 | `b00ddf26b1bf…` | 245 | 6565 | `546b057b6152…` | 2025-12-26 18:01:47 +0300 | zaidd | `4434edff5a` | zaidd,hassan | 21 |
| V02 | `604f067ea41c…` | 272 | 7204 | `e317c73a93f1…` | 2025-12-28 20:18:46 +0300 | zaidd | `4b9a88733c` | zaidd,hassan | 24 |
| V03 | `3255b5df8cb0…` | 281 | 7506 | `4cae4c79c1cb…` | 2026-01-04 17:11:45 +0300 | zaidd | `94c9baea3d` | zaidd,hassan | 25 |
| V04 | `0168c8e6b6a9…` | 289 | 7562 | `88532afe40de…` | 2026-01-12 17:02:26 +0300 | zaidd | `6d387f5d61` | zaidd,hassan | 21 |
| V05 | `60b9e2e424d4…` | 297 | 7773 | `73b247350999…` | 2026-02-07 17:54:45 +0300 | zaidd | `78ed7f08ad` | zaidd,hassan (IndexedDB فقط) | 22 |
| V06 | `065f19b3ecf7…` | 288 | 7449 | `8d82ba0d7a8e…` | 2026-09-30 02:28:11 +0300 | hassan | `f495c3fd48` | hassan,postgre | 21 |
| V07 | `c6ca7734fd00…` | 359 | 9421 | `c59f0266a644…` | 2026-10-13 20:40:53 +0300 | postgre | `712a60a1e9` | postgre | 25 |
| V08 | `80741be88452…` | 330 | 8928 | `ff5ef1716947…` | 2026-10-13 21:00:33 +0300 | postgre | `8659439f05` | postgre | 25 |
| V09 | `8621b566f300…` | 330 | 8942 | `5dbea7e8524a…` | 2026-11-30 00:28:39 +0300 | postgre | `651b24e291` | postgre (EntityAdapter) | 25 |

> **ملاحظة `postgre`:** تاريخه يبدأ من جديد في `5563536a` (2026-10-04) ببلوب V06 نفسه الموجود في `hassan` (2026-09-30)، ثم يتفرّع. لذلك أول ظهور **عالمي** لـV06 هو 2026-09-30 لا 2026-10-04.
> **ملاحظة V05:** موجود فقط في `refs/heads/IndexedDB` في `zaidd` و`hassan`؛ لم يُدمج في أي فرع رئيسي، لذا `assignments()` لم تصل mainline.

### 2.3 الأعضاء النشطة في النسخة المثبّتة (25)

| النوع | الأعضاء (السطر في الملف الحالي) |
|---|---|
| morphMany | `versions` (27, `Version,'versionable'`)، `activities` (51)، `comments` (56)، `notes` (61)، `deletions` (66) — كلها `'entity'` |
| morphToMany | `authors` (35, `'authorable'`)، `bookers` (43, `'bookable'`) |
| morphToMany + pivot | `tags` (74, `taggables`, `withPivot('created_at')`)، `categories` (84, `categorizables`, `withPivot('created_at')`)، `collections` (94, `collectables`, `order_column/added_at`)، `series` (100, `seriables`, `position`) |
| محتوى | `contents` (255) → `return $this->nodes();` (257) |
| مساعدات محمية | `getSupportedEntityTypes` (111)، `getPolymorphicEntities` (124)، `getEntitiesFromTags` (158)، `getEntitiesFromCollections` (166)، `getEntitiesFromSeries` (178) |
| مساعدات عامة | `attachToEntity` (190)، `detachFromEntity` (205)، `isAttachedTo` (220)، `getPivotDataForEntity` (236)، `attachTagsByName` (263)، `attachCategoriesByName` (285)، `copyTagsFrom` (307)، `getCommonTagsWith` (321) |

### 2.4 التطور (8 تغييرات، كلها مدعومة بـdiff)

| # | الانتقال | النوع | التفصيل | الأثر على Entity |
|---|---|---|---|---|
| 1 | V01 → V02 (2025-12-28) | إضافة | `+versions()` `+authors()` `+bookers()` واستيرادات `Author/Booker/Version` | أصبحت `versions()/authors()/bookers()` متاحة لأبناء Entity |
| 2 | V02 → V03 (2026-01-04) | إضافة | `+contents()` = `hasMany(EntityContent)` مفلترة بـ`entity_type` (MongoDB) | واجهة محتوى موحّدة |
| 3 | V03 → V04 (2026-01-12) | تعطيل | `reviews/favourites/searchTerms/views` لُفّت بـ`/* */` (لم تُحذف) | انخفضت الدوال النشطة 25→21 |
| 4 | V04 → V05 (2026-02-07) | إضافة | `+assignments()` على فرع IndexedDB فقط | لم يصل mainline |
| 5 | V05 → V06 (2026-09-30) | ترحيل معماري | `contents()` → `nodes()` (PostgreSQL)؛ `assignments` غير موجودة؛ بقيت الكتل المعلّقة واستيراد `Review` | ربط مباشر بـ`Entity::nodes()` |
| 6 | V06 → V07 (2026-10-13 20:40) | إضافة | `+attachTagsByName` `+attachCategoriesByName` `+copyTagsFrom` `+getCommonTagsWith` | دوال وسوم/تصنيفات جديدة |
| 7 | V07 → V08 (2026-10-13 21:00) | حذف كود ميت | حذف الكتل المعلّقة الأربع + `use App\Models\Review;` | **`reviews()` لم تعد موجودة نهائيًا** |
| 8 | V08 → V09 (2026-11-30) | تعديل | `tags()`/`categories()`: `withTimestamps()` → `withPivot('created_at')` | لم يعد Laravel يضبط `created_at` تلقائيًا عند `attach` |

### 2.5 الاعتماد المتبادل مع Entity

- `contents()` تنادي `$this->nodes()` المعرّفة في `Entity.php:74` → **اعتماد عكسي**: السمة تعتمد على عضو في Entity.
- `tags/categories/activities/comments` تُستدعى من `getCachedWithRelations()` (`Entity.php:155`) و`getCachedStats()` (`Entity.php:162-177`).
- `reviews()` **مفقودة** في V08/V09 بينما ما زالت مستدعاة في `Entity.php:155` و`:171` → `BadMethodCallException` متوقّع. (لا توجد استدعاءات حالية لـ`getCachedWithRelations/getCachedStats` خارج تعريفهما في `app/`، فالعطل **كامن** لا فوري.)

### 2.6 فجوات

1. `reviews()` مفقودة (حُذفت في V08) مع بقاء استدعائها في Entity.
2. `favourites()` و`searchTerms()` و`views()` حُذفت نهائيًا بلا بديل.
3. في V01–V03، وفي الكتل المعلّقة في V04–V07، تُستخدم `Favourite::class` و`SearchTerm::class` و`View::class` **بلا استيراد** → تُحلّ إلى `App\Traits\Favourite`… (خطأ كامن تاريخي؛ لم يُتحقق من autoload بديل).
4. `withPivot('created_at')` يعني أن `attach()` لا يعبّئ `created_at` تلقائيًا؛ يعتمد على قيمة العمود في القاعدة.
5. `getSupportedEntityTypes()` يحصر الأنواع في 4 (`Book/Video/Audio/Manuscript`) رغم أن `Entity` مجرّد.

---

## 3) `App\Traits\HasCommonScopes`

### 3.1 الهوية

- **blob واحد فقط** `0e28b1d962bc6e9f8e1fbb85432a8e2ccc6fd17e` في المستودعات الثلاثة، بلا أي تغيير لاحق.
- 22 سطرًا، 429 بايت، sha256 `afedd37d10393c3f8ba901b125d8f6216a6d30fd4a18cf30ebc33e21b88b11de`.
- لا استيرادات، لا خصائص/ثوابت/casts/hooks.

| repo | blob | LOC | بايت | sha256 | أول ظهور داخل المستودع | commit |
|---|---|---|---|---|---|---|
| zaidd | `0e28b1d9…` | 22 | 429 | `afedd37d…` | 2025-12-26 18:01:47 +0300 | `4434edff5a` |
| hassan | `0e28b1d9…` | 22 | 429 | `afedd37d…` | 2025-12-26 18:01:47 +0300 | `4434edff5a` |
| postgre | `0e28b1d9…` | 22 | 429 | `afedd37d…` | 2026-10-04 00:18:50 +0300 | `5563536aef` |

### 3.2 الأعضاء

| العضو | السطر | ما يفعله |
|---|---|---|
| `scopeActive` | 7 | `whereNull('deleted_at')` — يكرّر Global Scope القادم من `SoftDeletes` |
| `scopeRecent($days = 7)` | 12 | `where('created_at','>=', now()->subDays($days))` |
| `scopePopular` | 17 | `return $query;` — no-op صريح |

**الحالة:** السمة مثبّتة وتُحمّل، لكن `grep -rnE '\->(active|recent|popular)\(|::(active|recent|popular)\(' app/` لم يجد أي استدعاء؛ فهي شبه خاملة. `scopeActive` زائد عن الحاجة لأن `SoftDeletingScope` يطبّق `whereNull(deleted_at)` تلقائيًا على كل استعلام.

---

## 4) سمات الإطار — Laravel `v12.74.0`

دليل الإصدار: `composer.lock:1527` = `"name": "laravel/framework"`، `:1528` = `"version": "v12.74.0"`.
لا تاريخ blobs لهذه السمات داخل مستودعات المشروع (هي تبعية خارجية)؛ «أول ظهور» أدناه = أول ظهور لاستخدامها في `Entity`، و«آخر تغيير» = آخر تغيير في قائمة سمات Entity (لا شيء).

### 4.1 `HasFactory`
- الملف: 62 سطرًا، sha256 `b6cb2b164e90168e80963a5549541f5f3188a3ec8cfd368bf3611bd94fbd46a7`.
- الأعضاء: `factory()` (19)، `newFactory()` (33)، `getUseFactoryAttribute()` (47).
- ما تضيفه: `Model::factory()` كواجهة موحّدة لإنشاء Factory، مع دعم `protected static $factory` أو سمة `#[UseFactory]` (Laravel 12).
- ارتباط Entity: `Entity` مجرّد ولا يملك Factory خاصًا به؛ السمة تمنح **الأبناء** القدرة على `Model::factory()` والاكتشاف التلقائي في `Database\Factories\` (المجلد يحتوي مصانع مثل `ContentNodeFactory`, `BookFactory`…).

### 4.2 `SoftDeletes`
- الملف: 292 سطرًا، sha256 `da1b0c13d78ba2f62e97e5627c3149f4e81b9cf9b6092d4ca7f02ca5e5bbcfec`.
- الأعضاء: `bootSoftDeletes()` (29) يسجّل `SoftDeletingScope`؛ `initializeSoftDeletes()` (39) يضيف cast `datetime` لعمود `deleted_at`؛ `forceDelete()` (51)؛ `performDeleteOnModel()` (121)؛ `runSoftDelete()` (137)؛ `restore()` (165)؛ `trashed()` (203)؛ `isForceDeleting()` (268).
- `SoftDeletingScope`: `apply()` (23) = `whereNull($model->getQualifiedDeletedAtColumn())`؛ `extend()` (34) يضيف `Restore/RestoreOrCreate/CreateOrRestore/WithTrashed/WithoutTrashed/OnlyTrashed`.
- ارتباط Entity:
  - `$dates = ['deleted_at']` (سطر 39) **خاصية قديمة لا يقرأها Laravel 12**؛ `HasAttributes::getDates()` يعيد `created_at/updated_at` فقط، والتحويل الفعلي يأتي من `initializeSoftDeletes()`.
  - `booted()` في Entity يسجّل `deleting()` (سطر 62) ويستخدم `isForceDeleting()` لاختيار `forceDelete()` أو `delete()` على `nodes()`.
  - مخطط `books` و`content_nodes` يحتوي `deleted_at` (`books:58`، `content_nodes:64`).

### 4.3 `HasUuids`
- الملف: 31 سطرًا، sha256 `f75b8db33aafd61f17652a5e4bb5b8989e62197b306e9f7ae60bb3ac2c34d534`.
- يستخدم `HasUniqueStringIds` (108 أسطر، sha256 `3d5612d3…`).
- الأعضاء: `newUniqueId()` (16) = `(string) Str::uuid7()`؛ `isValidUniqueId()` = `Str::isUuid()`؛ وفي `HasUniqueStringIds`: `initializeHasUniqueStringIds()` (29) يفعّل `usesUniqueIds`؛ `uniqueIds()` (39) = `[keyName]`؛ `resolveRouteBindingQuery()` (54)؛ `getKeyType()` (72) = `'string'`؛ `getIncrementing()` (86) = `false`.
- `Str::uuid7()` موجود في `vendor/laravel/framework/src/Illuminate/Support/Str.php:1942`.
- ارتباط Entity:
  - `@property string $id` + مفتاح UUID في `books.id` (`uuid('id')->primary()`) و`content_nodes.id` و`content_nodes.entity_id` (uuid مع فهرس `idx_content_nodes_entity`).
  - `Entity::nodes()` يعتمد على `entity_id` UUID.
  - `getCached($id)` يستخدم `find($id)` على UUID.
  - `getRouteKeyName()` = `'slug'`؛ وبما أن `uniqueIds()` = `['id']` فقط، فإن `slug` **لا يخضع** لتحقق `Str::isUuid` في `resolveRouteBindingQuery` (سلوك مقصود، لكنه يعني أن حماية UUID للـroute لا تشمل slug).

---

## 5) مصفوفة اعتماد `Entity` على السمات (nodes / cache / soft delete / UUID)

| السمة | ما يعتمد عليه Entity | الدليل | الحالة |
|---|---|---|---|
| `HasPolymorphicRelations` | `contents() → nodes()`؛ `tags/categories/activities/comments` في الكاش؛ `reviews` مفقود | `Entity.php:74, 152-177`؛ السمة:255 | جزئي (عطل كامن `reviews`) |
| `HasCommonScopes` | لا شيء فعليًا؛ `scopeActive` مكرّر لـSoftDeletes | `Entity.php:31`؛ السمة:7-21؛ لا استدعاءات في `app/` | خامل |
| `HasFactory` | `factory()` لأبناء Entity؛ Entity نفسه مجرّد | `Entity.php:31`؛ `vendor/.../HasFactory.php:19` | موروث |
| `SoftDeletes` | `deleted_at`، `scopeActive`، `booted()->deleting()`، `isForceDeleting()` | `Entity.php:39,62-68`؛ migrations | نشط |
| `HasUuids` | `$id` string، `nodes()` عبر `entity_id`، `find($id)` | `Entity.php:15,74,138-144`؛ migrations | نشط |

### 5.1 الكاش — ربط دقيق

- `Entity::getCached()` مفتاحه `"entity." . static::class . ".{$id}"` → مثال `entity.App\Models\Book.<uuid>`.
- `Entity::getCachedWithRelations()` و`getCachedStats()` مفتاحهما `"entity." . $this->getMorphClass() . ".{$id}…"` → `getMorphClass()` يعيد alias الـmorphMap (`book`, `audio`…) حسب `AppServiceProvider.php:166-176`.
- `EntityCacheObserver` يمسح: `entity.{class_basename}.{id}[.with_relations|.stats]` (`EntityCacheObserver.php:144-146`).
- **عدم تطابق مؤكد:** `static::class` (FQCN) ≠ `class_basename`، و`getMorphClass()` (lowercase alias) ≠ `class_basename` (PascalCase) → `getCached` و`getCachedWithRelations`/`getCachedStats` لا تُبطَل عند التحديث/الحذف.

### 5.2 Soft delete — ربط دقيق

- `SoftDeletingScope` يطبّق `whereNull(deleted_at)` تلقائيًا؛ لذا `scopeActive` زائد.
- `Entity::booted()->deleting()` يحذف `nodes()` ناعمًا أو قسريًا حسب `isForceDeleting()` — وهذا هو المسار الوحيد في Entity الذي يستخدم `SoftDeletes` صراحةً.

---

## 6) الاعتمادات غير المحققة (ملخص)

| # | الاعتماد | الأثر | الدليل |
|---|---|---|---|
| 1 | `reviews()` غير معرّفة | `getCachedWithRelations()` و`getCachedStats()` سيرميان `BadMethodCallException` عند استدعائهما (لا استدعاءات حالية في `app/`) | `Entity.php:155,171` + السمة V09 |
| 2 | مفاتيح كاش Entity لا تطابق مفاتيح الـObserver | بيانات قديمة تبقى ساعة/نصف ساعة (كامن: لا استدعاءات حالية لـ`getCached*`) | `Entity.php:140,152,164` vs `EntityCacheObserver.php:144-146` |
| 3 | `$dates = ['deleted_at']` | خاصية مهملة في Laravel 12 (لا تأثير) | `Entity.php:39` + `HasAttributes::getDates()` |
| 4 | `scopePopular` no-op | ترتيب «شائع» لا يعمل | السمة:17-21 |
| 5 | `getSupportedEntityTypes()` ثابت على 4 أنواع | أي كيان جديد لن يظهر في accessors الوسوم | السمة:111-119 |
| 6 | `contents()` تعتمد على `Entity::nodes()` | حلقية بين السمة والنموذج | السمة:255-258 + `Entity.php:74` |
| 7 | استيراد `Review` بقايا في V06 (وV01–V03) | استيراد غير مستخدم / استيرادات ناقصة تاريخيًا | `diff` V06→V08 |

---

## 7) التحقق من مخرجات R4 السابقة (`/tmp/opencode/entity-scope/agents/R4/`)

أُعيد توليد كل الأرقام من git مباشرةً (`/tmp/opencode/r4gen/gen.py`) ولم يُعتمد على الملفات السابقة:

| الفحص | المخرج السابق | إعادة التحقق | النتيجة |
|---|---|---|---|
| عدد الصفوف repo×blob | 18 | 18 | ✅ |
| blobs فريدة | 10 | 10 | ✅ |
| HasPolymorphicRelations blobs | 9 (zaidd 5، hassan 6، postgre 4) | 9 (5/6/4) | ✅ |
| HasCommonScopes blobs | 1 | 1 | ✅ |
| Laravel | `v12.74.0` | `v12.74.0` | ✅ |
| `reviews()` مفقودة | مذكور | مؤكد | ✅ |
| أعضاء النسخة الحالية | 25 | 25 (tokenizer) | ✅ |
| تواريخ/بصمات blobs | مطابقة | مطابقة | ✅ |

**إضافات هذه النسخة (لم تكن في السابق أو كانت أقل دقة):**
1. فصل **أول ظهور عالمي** عن **أول ظهور داخل كل مستودع** في CSV (مهم لـV06: 2026-09-30 عالميًا، 2026-10-04 في postgre).
2. إثبات قائمة السمات الخمس عبر **ReflectionClass** وقت التشغيل، لا بالقراءة فقط.
3. توثيق **عدم تطابق مفاتيح الكاش** بين Entity والـObserver (اكتشاف جديد خارج نطاق التقرير السابق).
4. إثبات أن `$dates` خاصية مهملة في Laravel 12.
5. تثبيت sha256 لكل blob + لسمات vendor (قابلية تحقق بايتية).

**لا تعارضات جوهرية** مع المخرج السابق؛ الفروق أعلاه إضافات تدقيق لا تصحيحات.

---

## 8) فهرس الأدلة القابلة لإعادة التشغيل

```bash
BASE=/home/z/Documents/0-project/.git-refs/entity
for r in zaidd hassan postgre; do
  git -C "$BASE/$r.git" log --all --follow --raw --no-renames \
    -- app/Traits/HasPolymorphicRelations.php app/Traits/HasCommonScopes.php
done
git -C "$BASE/postgre.git" cat-file -p 8621b566f3001ff575f4e5fc9e2e84c1d9a999cf | sha256sum
sha256sum "/home/z/Documents/0-project/EntityAdapter/app/Traits/HasPolymorphicRelations.php"
grep -n '"name": "laravel/framework"\|"version": "v12.74.0"' "/home/z/Documents/0-project/EntityAdapter/composer.lock"
php -r 'require "/home/z/Documents/0-project/EntityAdapter/vendor/autoload.php";
  foreach ((new ReflectionClass(App\Models\Entity::class))->getTraits() as $n=>$t) echo $n,PHP_EOL;'
```

**ملفات المخرج:**
- `docs/كشف-Entity-المجرد/traits.md` (هذا الملف)
- `docs/كشف-Entity-المجرد/traits-evolution.csv` (18 صفًا، 10 blobs)
- `docs/كشف-Entity-المجرد/agents/R4/report.md`

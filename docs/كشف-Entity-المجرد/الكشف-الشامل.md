# الكشف الشامل لتاريخ `app/Models/Entity.php` المجرد

> **النطاق:** الصنف المجرد `App\Models\Entity` فقط، وسماته المباشرة. لم يُفتح أي وارث (`Book` / `Manuscript` / `Audio` / `Video`) ولم يُحلَّل أي مستهلك.
>
> **المصادر:** `ZaiddCloud/Entity` · `Hassan-Razhei/Entity` · `Hassan-Razhei/EntityPostgre` بكل مراجعها.
>
> **تاريخ التوليد:** 2026-11-30.

---

## 1. الهوية التاريخية

| البند | القيمة | الدليل |
|---|---|---|
| المسار | `app/Models/Entity.php` | ثابت في 34 مرجعاً |
| الصنف | `abstract class Entity extends Model` | كل النسخ |
| النطاق | `App\Models` | كل النسخ |
| أول ظهور | **2025-12-26 18:01:47 +0300** | commit `4434edff5abdf9225e409dcb59f201699fb7f884` — «Initial commit» — ZaiddCloud |
| آخر ظهور | **2026-11-30 00:28:39 +0300** | commit `651b24e291274e0cf07ebb4aef2a527e25776812` — «مواءمة المصانع والنماذج…» — ZaiddCloud |
| مدى التاريخ | 339 يوماً | من أول commit إلى آخره |
| عدد النسخ الفريدة | **11 blob** | `git rev-list --all --objects` + عزل blobs |
| عدد المراجع | **34** | 13 في zaidd، 14 في hassan، 7 في postgre |
| مراجع بلا الملف | **0** | `git cat-file -e <ref>:app/Models/Entity.php` |
| إعادة تسمية/حذف | **لا يوجد** | `git log --all --follow --diff-filter=AR --summary` |
| مسارات بديلة | **لا يوجد** | `git ls-tree -r --name-only` على كل ref |

### العلاقة بين المستودعات

- `zaidd.git` و`hassan.git` يشتركان في السلسلة نفسها حتى **V08** (2026-01-26)، بنفس commit hashes.
- `hassan.git` يضيف فرع `EntityPostgre` الذي يحمل **V09** (2026-09-30).
- `postgre.git` يبدأ تاريخه في 2026-10-04 بنسخة أساس هي **V09** نفسها، ثم ينتج **V10** (2026-10-04) و**V11** (2026-11-30).
- لذلك أول ظهور **عالمي** لـV09 هو 2026-09-30 في `hassan`، وليس 2026-10-04 في `postgre`.

### الوسوم

كل الوسوم في `zaidd` و`hassan`:

| الوسم | commit بعد الفكّ | النسخة |
|---|---|---|
| `v1.0.0` | `99296e9a…` | V01 |
| `v1.0.1` | `73fd6461…` | V01 |
| `v1.0.2` | `99f74244…` | V01 |
| `v1.0.3` | `fa85dec7…` | V01 |
| `Basics` | `686e7cae…` | V04 |

> الوسوم لا تضيف نسخة؛ جميعها تشير إلى V01 أو V04. `v1.0.0` وسم annotated، والبقية commits مباشرة.

---

## 2. جدول النسخ

الترتيب بأول ظهور عالمي. `المراجع عند الرأس` = المراجع التي طرفها الحالي هذه النسخة (وليست كل من مرّت عليها).

| # | blob | التاريخ | المستودع | LOC | bytes | +/− | المراجع عند الرأس | التغيير |
|---|---|---|---|---|---|---|---|---|
| V01 | `597eb2993a31` | 2025-12-26 | zaidd | 92 | 2796 | — | 8 (وسوم v1.0.0–v1.0.3 في المستودعين) | إنشاء |
| V02 | `a5678fe0ab91` | 2025-12-27 | zaidd | 94 | 2765 | +9/−7 | 0 | hooks + routing |
| V03 | `a669731ce7f8` | 2025-12-27 | zaidd | 92 | 2740 | +3/−5 | 0 | hooks |
| V04 | `e45a828b145b` | 2025-12-28 | zaidd | 99 | 2954 | +7/−0 | 4 (`editor` + `Basics` في المستودعين) | accessors + appends |
| V05 | `622f0d369324` | 2026-01-12 | zaidd | 110 | 3332 | +14/−3 | 0 | توثيق + إحصاءات |
| V06 | `475ee36438ea` | 2026-01-12 | zaidd | 112 | 3425 | +2/−0 | 0 | توثيق |
| V07 | `730ca9bf2688` | 2026-01-12 | zaidd | 114 | 3493 | +2/−0 | 6 (`BookContents`، `BookEditor`، `technologies`) | توثيق |
| V08 | `f39cd9d9d042` | 2026-01-26 | zaidd | 114 | 3517 | +1/−1 | 8 (`IndexedDB`، `Reader`، `TechEnhance`، `master`) | slug |
| V09 | `1f191704e335` | 2026-09-30 | hassan | 138 | 4222 | +24/−0 | 1 (`EntityPostgre`) | علاقات + hooks |
| V10 | `4c1d893d4911` | 2026-10-04 | postgre | 166 | 4979 | +29/−1 | 6 (كل فروع postgre عدا `EntityAdapter`) | accessors |
| V11 | `0ad16f6200d8` | 2026-11-30 | postgre | 179 | 5545 | +15/−2 | 1 (`EntityAdapter`) | slug |

> الأرقام الكاملة (sha256، المراجع التاريخية، الفرق الحرفي) في `versions.json` و`evolution.csv`. النسخ الحرفية في `النسخ/<blob>.php`.

### توزيع المراجع

| المستودع | الفروع | الوسوم | الإجمالي | بلا الملف |
|---|---|---|---|---|
| `ZaiddCloud/Entity` | 8 | 5 | 13 | 0 |
| `Hassan-Razhei/Entity` | 9 | 5 | 14 | 0 |
| `Hassan-Razhei/EntityPostgre` | 7 | 0 | 7 | 0 |
| **الإجمالي** | **24** | **10** | **34** | **0** |

> إضافة إلى `refs/pull/1/head` على خادم postgre: commit `30d8412b…`، ويحتوي `1f191704…` نفسها؛ لا يضيف نسخة.

---

## 3. درجات الاكتمال والنسخة الأساس

### وحدة القياس

بُنيت مصفوفة من **61 مفتاح عضوية** ظهرت في نسخة واحدة على الأقل: imports، أسطر PHPDoc، السمات، الخصائص، الدوال، hooks، مفاتيح الإحصاءات، وصيغ السلوك (slug/stats/boot). كل صف له عمود لكل نسخة.

**استُبعد 6 مفاتيح** لأنها إمّا محذوفة أو مستبدلة بصيغة أحدث:

| المفتاح | السبب | البديل |
|---|---|---|
| `stat(active):views_count` | عُطّل في V05 واستُبدل بمفتاح معطّل | `stat(disabled):views_count` |
| `stat(active):favourites_count` | عُطّل في V05 واستُبدل بمفتاح معطّل | `stat(disabled):favourites_count` |
| `stat(active):average_rating` | عُطّل في V05 واستُبدل بمفتاح معطّل | `stat(disabled):average_rating` |
| `method:boot` | استُبدل بـ`booted()` في V03 | `booted` |
| `behavior:saving-empty-only` | استُبدل بشرط `isDirty('title')` في V11 | `saving-empty-or-dirty` |
| `behavior:str-slug` | استُبدل بـ`SlugHelper` في V08 | `slughelper` |

النتيجة: **55 عضواً صالحاً** من أصل 61 مفتاحاً مكتشفاً.

### الجدول

| النسخة | blob | حاضر خام | حاضر صالح | نسبة الاكتمال الصالحة |
|---|---|---|---|---|
| V01 | `597eb2993a31` | 28/61 | 24/55 | 43.6% |
| V02 | `a5678fe0ab91` | 32/61 | 27/55 | 49.1% |
| V03 | `a669731ce7f8` | 33/61 | 28/55 | 50.9% |
| V04 | `e45a828b145b` | 35/61 | 30/55 | 54.5% |
| V05 | `622f0d369324` | 44/61 | 42/55 | 76.4% |
| V06 | `475ee36438ea` | 46/61 | 44/55 | 80.0% |
| V07 | `730ca9bf2688` | 48/61 | 46/55 | 83.6% |
| V08 | `f39cd9d9d042` | 48/61 | 47/55 | 85.5% |
| V09 | `1f191704e335` | 52/61 | 51/55 | 92.7% |
| V10 | `4c1d893d4911` | 54/61 | 53/55 | 96.4% |
| **V11** | `0ad16f6200d8` | **55/61** | **55/55** | **100%** |

### النسخة الأساس

**V11 (`0ad16f62…`) هي النسخة الأساس**، بنسبة **100% من الأعضاء الصالحة (55/55)**، و**90.2% خاماً (55/61)** لأن الـ6 الباقية محذوفة/مستبدلة.

V11 ليست الأساس لأنها «الأحدث» فقط، بل لأنها:
- تجمع سلوك V02 (`isDirty('title')`) مع سلوك V03 (`booted` + UUID fallback) مع سلوك V08 (`SlugHelper`) مع سلوك V11 (حلقة التفرّد).
- تحوي علاقات V09 (`nodes`/`children`/`deleting`) وaccessors V10 (`cover_url`/`file_url`).
- تحوي كامل PHPDoc المتراكم من V05–V07.

النسخة التالية الأقرب هي V10 بنسبة **96.4% (53/55)**، وتنقصها عضويتان صالحتان فقط: إعادة توليد الـslug عند تغيّر العنوان، وحلقة ضمان التفرّد.

---

## 4. العقد الحالي (V11)

هذه أعضاء النسخة `0ad16f6200d89b4ccbc8568e76e48fc9e90103de`، وهي نسخة `EntityAdapter` الحالية.

### الرأس والسمات

| العضو | القيمة | ملاحظة |
|---|---|---|
| `namespace` | `App\Models` | ثابت |
| `class` | `abstract class Entity extends Model` | مجرد |
| `use` | `HasFactory, SoftDeletes, HasPolymorphicRelations, HasCommonScopes, HasUuids` | بهذا الترتيب |
| `$fillable` | `['title', 'slug']` | `serial_number` ليس قابلاً للتعبئة |
| `$dates` | `['deleted_at']` | خاصية قديمة؛ SoftDeletes يضبط الـcast فعلياً |
| `$appends` | `['type', 'formatted_serial_number', 'cover_url', 'file_url']` | تُضاف إلى JSON |

### Hooks

| العضو | السلوك | مصدره |
|---|---|---|
| `booted()` | يسجّل `saving` و`deleting` | V03+ |
| `saving` | إذا كان `slug` فارغاً **أو** تغيّر `title`: يولّد slug عبر `SlugHelper::generate`، وإلا `Str::uuid()`، ثم يضمن التفرّد بلاحقة `-2`، `-3`… مع استثناء السجل الحالي عبر `whereKeyNot` | V11 (الجمع بين V02 وV03 وV08) |
| `deleting` | إن كان حذفاً نهائياً (`isForceDeleting`) ينفّذ `nodes()->forceDelete()`، وإلا `nodes()->delete()` | V09+ |

### العلاقات

| العضو | التعريف | مصدره |
|---|---|---|
| `nodes()` | `morphMany(ContentNode::class, 'entity')->orderBy('order')` | V09+ |
| `children()` | alias يعيد `$this->nodes()` | V09+ |

### التوجيه والتمثيل

| العضو | السلوك | مصدره |
|---|---|---|
| `getRouteKeyName(): string` | يعيد `'slug'` | V02+ |
| `getTypeAttribute(): string` | `class_basename($this)` | V01+ |
| `getFormattedSerialNumberAttribute(): string` | `'#' . str_pad($this->serial_number, 5, '0', STR_PAD_LEFT)` | V04+ |
| `getCoverUrlAttribute(): ?string` | يقرأ `cover_path`؛ يمرّر http/https؛ وإلا `Storage::disk('media')->url()` | V10+ |
| `getFileUrlAttribute(): ?string` | يقرأ `file_path` بالمنطق نفسه | V10+ |

### الكاش

| العضو | المفتاح | TTL | المحتوى | مصدره |
|---|---|---|---|---|
| `getCached($id)` | `entity.{class}.{id}` | ساعة | `static::find($id)` | V01+ |
| `getCachedWithRelations()` | `entity.{morphClass}.{key}.with_relations` | ساعة | `load(['tags','categories','activities','comments','reviews'])` | V01+ |
| `getCachedStats()` | `entity.{morphClass}.{key}.stats` | 30 دقيقة | `comments_count`، `reviews_count`، `tags_count`، `categories_count`، `last_activity` | V01+؛ `views_count`/`favourites_count`/`average_rating` معطّلة من V05 |

### PHPDoc

```
@property string $id
@property string $title
@property string $slug
@property int $serial_number
@property \Illuminate\Support\Carbon|null $created_at
@property \Illuminate\Support\Carbon|null $updated_at
@property \Illuminate\Support\Carbon|null $deleted_at
@property string|null $file_path
@property int|null $duration
@property-read string $type
@property-read string $formatted_serial_number
@mixin \Illuminate\Database\Eloquent\Builder
@mixin \Illuminate\Database\Query\Builder
```

**فجوة توثيق:** `cover_path` (يستخدمه accessor) و`cover_url`/`file_url` (مضافتان إلى `$appends`) غير موثّقة في PHPDoc في أي نسخة.

---

## 5. السمات وما تضيفه وتطورها

### جدول السمات الخمس

| السمة | النوع | المسار | ما تضيفه | النسخ التاريخية |
|---|---|---|---|---|
| `App\Traits\HasPolymorphicRelations` | محلية | `app/Traits/HasPolymorphicRelations.php` | 12 علاقة polymorphic + 13 دالة مساعدة | **9 blobs** (zaidd 5، hassan 6، postgre 4 = 15 صفاً) |
| `App\Traits\HasCommonScopes` | محلية | `app/Traits/HasCommonScopes.php` | 3 scopes: `active`، `recent`، `popular` (no-op) | **blob واحد** `0e28b1d9…` في المستودعات الثلاثة |
| `Illuminate\...\HasFactory` | إطار | `vendor/.../Factories/HasFactory.php` | `factory()`، `newFactory()`، دعم `#[UseFactory]` | Laravel v12.74.0 |
| `Illuminate\...\SoftDeletes` | إطار | `vendor/.../SoftDeletes.php` | `deleted_at` + global scope + `forceDelete/restore/trashed` | Laravel v12.74.0 |
| `Illuminate\...\HasUuids` | إطار | `vendor/.../Concerns/HasUuids.php` | UUIDv7 + `uniqueIds()` + مفتاح string غير متزايد | Laravel v12.74.0 |

> إصدار Laravel من `composer.lock`: **v12.74.0**. سمات الإطار غير متعقّبة في git المشروع، لذا وُثّقت النسخة المثبّتة فقط.

### `HasPolymorphicRelations` — التطور

| # | الانتقال | التاريخ | التغيير |
|---|---|---|---|
| 1 | `b00ddf26` → `604f067e` | 2025-12-28 | إضافة `versions()`، `authors()`، `bookers()` واستيراداتها |
| 2 | `604f067e` → `3255b5df` | 2026-01-04 | إضافة `contents()` بنمط MongoDB (`hasMany(EntityContent)`) |
| 3 | `3255b5df` → `0168c8e6` | 2026-01-12 | **تعطيل** `reviews()`، `favourites()`، `searchTerms()`، `views()` بالتعليق |
| 4 | `0168c8e6` → `60b9e2e4` | 2026-02-07 | إضافة `assignments()` على فرع `IndexedDB` فقط |
| 5 | `60b9e2e4` → `065f19b3` | 2026-09-30 | `contents()` صارت `return $this->nodes();` (PostgreSQL)؛ `assignments()` غابت عن mainline |
| 6 | `065f19b3` → `c6ca7734` | 2026-10-13 | إضافة `attachTagsByName`، `attachCategoriesByName`، `copyTagsFrom`، `getCommonTagsWith` |
| 7 | `c6ca7734` → `80741be8` | 2026-10-13 | حذف كتل التعليق الأربع + `use App\Models\Review;` |
| 8 | `80741be8` → `8621b566` | 2026-11-30 | `tags()`/`categories()`: `withTimestamps()` → `withPivot('created_at')` |

**الأعضاء الحالية:** 12 علاقة (`versions`, `authors`, `bookers`, `activities`, `comments`, `notes`, `deletions`, `tags`, `categories`, `collections`, `series`, `contents`) + 13 دالة مساعدة.

### `HasCommonScopes` — بلا تطور

| العضو | السلوك |
|---|---|
| `scopeActive($query)` | `whereNull('deleted_at')` — يكرّر global scope الخاص بـ`SoftDeletes` |
| `scopeRecent($query, $days = 7)` | `created_at >= now()->subDays($days)` |
| `scopePopular($query)` | لا يفعل شيئاً (`return $query;`) |

### اعتماد `Entity` على السمات

| السمة | ما يعتمد عليه `Entity` فعلياً | الحالة |
|---|---|---|
| `HasPolymorphicRelations` | `comments()`، `tags()`، `categories()`، `activities()` في الكاش | سليم |
| `HasPolymorphicRelations` | `reviews()` في `getCachedWithRelations()` و`getCachedStats()` | **مفقود** من السمة؛ قد يعرّفه الوارث (لم يُفتح) |
| `HasPolymorphicRelations` | `contents()` تنادي `$this->nodes()` | **اعتماد عكسي**: السمة تعتمد على عضو في `Entity` (V09+) |
| `HasCommonScopes` | لا استدعاء مباشر داخل `Entity` | ساكنة |
| `HasFactory` | `use` فقط | موروثة للأبناء |
| `SoftDeletes` | `isForceDeleting()`، `forceDelete()`، `delete()`، `deleted_at` | فعّال |
| `HasUuids` | `id` كـstring، `find($id)` | فعّال |

**نتيجة مهمة:** تعطيل `reviews/favourites/searchTerms/views` في السمة (2026-01-12) يفسّر تعطيل `views_count`/`favourites_count`/`average_rating` في `Entity` في V05. لكن `reviews()` نفسها لم تعد معرّفة، بينما `Entity` ما زال يناديها. هذا اعتماد مكسور محتمل، ولا يمكن الجزم بسلوكه دون فتح الوارث.

> **حدود الفحص:** R4 لم يفتح أي وارث. أُجريت لقطة `grep` على تصريح `ContentNode` فقط للتأكد من أنه `extends Model` وليس وارثاً لـ`Entity`، ولم يُحلَّل محتواه.

---

## 6. الثوابت وأين تُفرض فعلاً

**لا يوجد أي `const` داخل `Entity.php` في أي نسخة.** الثوابت التالية عقدية (اصطلاحية) وليست تعريفات PHP:

| الثابت | القيمة | أين تُفرض فعلاً | التحقق |
|---|---|---|---|
| اسم الجدول | `entities` (اشتقاق Eloquent) | لا يوجد `$table` | ضمني |
| المفتاح الأساسي | `id` من نوع UUID | `HasUuids` → `HasUniqueStringIds` | `uniqueIds()` في vendor |
| مفتاح التوجيه | `slug` | `getRouteKeyName()` | V02+ |
| الحقول القابلة للتعبئة | `title`, `slug` | `$fillable` | V01+ |
| الحذف الناعم | `deleted_at` | `SoftDeletes` + `$dates` (الأخير غير مقروء في Laravel 12) | vendor `getDates()` |
| رقم تسلسلي معروض | `#00000` | accessor + `$appends` | V04+ |
| بادئة مفاتيح الكاش | `entity.` | الدوال الثلاث | V01+ |
| مدة كاش الكيان/العلاقات | 3600 ثانية | `now()->addHours(1)` | V01+ |
| مدة كاش الإحصاءات | 1800 ثانية | `now()->addMinutes(30)` | V01+ |
| ربط العقد | morph `entity` | `nodes()` | V09+ |
| تفرّد الـslug | لاحقة `-2`، `-3`… | حلقة `while` داخل `saving` | V11؛ لا يثبت وجود فهرس DB فريد |

### ملاحظة على `$dates`

في Laravel **12.74.0** (المثبت في المشروع)، `HasAttributes::getDates()` يعيد `created_at` و`updated_at` فقط، ولا يقرأ خاصية `$dates`. لذلك `protected $dates = ['deleted_at'];` **عديم الأثر** في الإصدار الحالي، لكنه محفوظ في كل النسخ و`SoftDeletes::initializeSoftDeletes()` يضبط cast `deleted_at` تلقائياً. لا يُحذف من النسخة المثالية لأنه لم تُحذف في أي نسخة تاريخية.

---

## 7. خط التطور الزمني

| المحطة | التاريخ | الحدث | الأثر |
|---|---|---|---|
| V01 | 2025-12-26 | إنشاء الصنف | `title`/`slug`، خمس سمات، كاش، `getTypeAttribute`، hooks slug **معلّقة** |
| V02 | 2025-12-27 | توجيه بالـslug | تفعيل `saving` مع `isDirty('title')`، `getRouteKeyName` |
| V03 | 2025-12-27 | `booted()` + UUID fallback | إزالة `isDirty` (انحدار)، إضافة `Str::uuid()` |
| V04 | 2025-12-28 | الترقيم التسلسلي | `$appends` + `formatted_serial_number` |
| V05 | 2026-01-12 | توثيق + تعطيل إحصاءات | PHPDoc، تعطيل `views_count`/`favourites_count`/`average_rating` |
| V06 | 2026-01-12 | `@mixin` | توثيق Builder/Query Builder |
| V07 | 2026-01-12 | توثيق الوسائط | `file_path`، `duration` |
| V08 | 2026-01-26 | `SlugHelper` | دعم العربية/cross-db بدل `Str::slug`؛ نهاية `zaidd/master` |
| V09 | 2026-09-30 | ContentNode | `nodes()`، `children()`، `deleting` cascade |
| V10 | 2026-10-04 | روابط الوسائط | `cover_url`، `file_url`، توسيع `$appends` |
| V11 | 2026-11-30 | تفرّد الـslug | إعادة `isDirty`، حلقة `-2`/`-3`، `whereKeyNot` |

### قراءة الخط

- **V01→V04** بناء العقد الأساسي: توجيه، ترقيم، تمثيل.
- **V05→V08** نضج التوثيق ودعم العربية، مع تعطيل صامت لثلاثة عدّادات.
- **V09→V10** تحوّل PostgreSQL/الوسائط: العقد صارت مرتبطة بـ`ContentNode`، والملفات صارت روابط.
- **V11** إصلاح انحدار الـslug الذي استمر من V03 إلى V10: عاد التحديث عند تغيّر العنوان، وأُضيف ضمان التفرّد.

---

## 8. النسخة المثالية: مكوّناتها ومصدر كل عضو

### التعريف والمنهج

«المثالي» هنا = **اتحاد مدقَّق للأعضاء الصالحة** (55 عضواً) بعد استبعاد 6 مفاتيح محذوفة/مستبدلة. النسخة الأساس هي **V11** لأنها تحوي 55/55 (100%)، وليست لأنها الأحدث فقط.

**النتيجة: لم يُضف أي عضو صالح مفقود (0 مضاف).** V11 جامعة لكل ما بقي صالحاً من V01–V10. الأعضاء الستة غير الموجودة فيها كلها **مستبدلة** بصيغة أحدث أو معطّلة؛ لا يوجد محذوف بلا بديل، ولا توجد في الوثيقة الحاكمة إشارة إلى إعادة أي منها.

### المكوّنات (55 عضواً)

| المكوّن | العدد | مصدره |
|---|---|---|
| Imports | 8 | V01+ |
| أسطر PHPDoc | 13 (11 `@property` + 2 `@mixin`) | V05–V07 |
| السمات | 5 | V01+ |
| الخصائص | 3 (`$fillable`, `$dates`, `$appends`) | V01/V04/V10 |
| الدوال | 11 | V01+ |
| Hooks | 2 (`saving`, `deleting`) | V02+/V09+ |
| صيغ السلوك | 5 (empty-or-dirty، uniqueness، uuid-fallback، slughelper، cascade-nodes) | V03–V11 |
| مفاتيح الإحصاءات | 8 (5 نشطة + 3 معطّلة) | V01+/V05+ |
| **الإجمالي** | **55** | — |

### قرارات التعارض

| التعارض | الصيغتان | المختار | التبرير |
|---|---|---|---|
| دورة حياة النموذج | `boot()` + `parent::boot()` (V01–V02) مقابل `booted()` (V03–V11) | **`booted()`** | الأحدث، وأسلوب Laravel الصحيح؛ `boot()` مع `parent::boot()` لا يضيف قيمة هنا. الوثيقة الحاكمة لا تفرض أياً منهما. |
| شرط توليد slug | الفراغ فقط (V03–V10) مقابل `empty slug || isDirty('title')` (V02، V11) | **`empty slug || isDirty('title')`** | يعيد سلوك V02 المفقود، ويصلح انحدار V03–V10؛ الأحدث V11. |
| مولّد slug | `Str::slug` (V01–V07) مقابل `SlugHelper::generate` (V08–V11) | **`SlugHelper::generate`** | الأحدث، ويدعم العربية/cross-db؛ الاستبدال موثّق في V08. |
| الإحصاءات | `views_count`/`favourites_count`/`average_rating` نشطة (V01–V04) مقابل معطّلة (V05–V11) | **معطّلة** | `views/favourites/reviews` عُطّلت ثم حُذفت من السمة؛ إعادة العدّادات تخلق اعتماداً مكسوراً. الوثيقة لا تفرضها. |
| `$appends` | عضوان (V04–V09) مقابل أربعة (V10–V11) | **أربعة** | الأحدث، ويشمل `cover_url`/`file_url` مع accessorsهما. |
| `$dates` | موجود في كل النسخ | **يبقى** | لم تُحذف في أي نسخة؛ حتى لو كان عديم الأثر في Laravel 12 فلا يجوز حذفه بلا سابقة تاريخية. |

### المحذوف/المستبدل (6)

| العضو | آخر ظهور | الحالة | السبب |
|---|---|---|---|
| `method:boot` | V02 | مستبدل | `booted()` في V03+ |
| `behavior:saving-empty-only` | V10 | مستبدل | شرط `isDirty('title')` في V11 |
| `behavior:str-slug` | V07 | مستبدل | `SlugHelper` في V08+ |
| `stat(active):views_count` | V04 | مستبدل | عُطّل في V05، والعلاقة `views()` أُزيلت من السمة |
| `stat(active):favourites_count` | V04 | مستبدل | عُطّل في V05، والعلاقة `favourites()` أُزيلت من السمة |
| `stat(active):average_rating` | V04 | مستبدل | عُطّل في V05، ويعتمد `reviews()` المفقودة |

كما لا تُعدّ `creating`/`updating` المعلّقتان في V01 أعضاءً فعّالة؛ لم تُفعّلا في أي نسخة.

### لماذا لم تُضف `cover_path` أو `cover_url`/`file_url` إلى PHPDoc؟

لأنها لم تظهر في أي نسخة تاريخية. إضافتها «تحسين» لا يجيزه قانون «لا اختراع». تبقى فجوة موثّقة في §9.

### جدول المصادر

الجدول الكامل (55 صفاً) في `تركيب-مثالي.md`، ويشمل لكل عضو: السطر في الملف المثالي، الحالة، النسخة/blob المصدر، والدليل. لا يوجد عضو في `Entity-المثالي.php` بلا صف.

### التحقق

- `php -l` ينجح.
- الملف الناتج مطابق حرفياً لنسخة V11 (`0ad16f62…`)، وعدد أسطره 179.
- sha256 المتوقع: `450f0960f55f82513e6c2c07caa034e9179987e26e549e8ff80dc3cb128a9d77`.
- لا كود خاص بأي وارث، ولا أعضاء من `Book`/`Manuscript`/`Audio`/`Video`.

---

## 9. الفجوات والأدلة

### الفجوات

1. **`reviews()` غير معرّفة في `Entity` ولا في `HasPolymorphicRelations`** (المفحوصة)، لكن `getCachedWithRelations()` و`getCachedStats()` تناديانها. قد يعرّفها وارث؛ لم يُفتح. الاعتماد مكسور في المستوى المجرد.
2. **`cover_path` غير موثّق** في PHPDoc رغم استخدامه في `getCoverUrlAttribute()`.
3. **سبب تعطيل `views_count`/`favourites_count`/`average_rating`** في V05 أصبح واضحاً جزئياً: السمة عطّلت `views/favourites/reviews` في 2026-01-12 ثم حذفتها في 2026-10-13. لكن قرار تعطيل الحقول في `Entity` لم يُوثّق صراحةً.
4. **`$dates` عديم الأثر** في Laravel 12، لكنه باقٍ في كل النسخ.
5. **تفرّد الـslug** مضمون على مستوى التطبيق (حلقة `while`)؛ لم يُتحقق من فهرس `UNIQUE` في قاعدة البيانات (خارج نطاق الملف).
6. **انحدار V03→V10:** إزالة `isDirty('title')` جعلت الـslug لا يتحدّث مع تغيّر العنوان؛ عاد في V11. لا توثيق للنية.
7. **`serial_number` غير قابل للتعبئة** (`$fillable` لا يضمه) ولا يوجد له cast؛ مصدر قيمته خارج الملف.
8. **V01 يحوي hooks معلّقة** (`creating`/`updating`) لم تُفعّل؛ ليست أعضاء فعّالة.
9. **وسوم v1.0.1–v1.0.3** تواريخها أحدث من V02/V03 لكنها تشير إلى V01؛ لا تصلح كمؤشر تطور.
10. **`refs/remotes/*` غير موجودة** في النسخ bare بعد `fetch`؛ جميع الفروع المحلية هي 24 فرعاً، وتم التحقق منها.
11. **اعتماد عكسي:** `HasPolymorphicRelations::contents()` تنادي `$this->nodes()` المعرّفة في `Entity` منذ V09 فقط؛ في V01–V08 لا يوجد `nodes()`.
12. **`Favourite`/`SearchTerm`/`View`** تُستخدم في بعض نسخ السمة بلا `use`، فتُحلّ نظرياً إلى `App\Traits\*`؛ لم يُتحقق من alias/autoload.
13. **`HasCommonScopes::scopePopular`** لا يفعل شيئاً، و`scopeActive` يكرّر global scope الخاص بـ`SoftDeletes`.
14. **`withPivot('created_at')`** بدل `withTimestamps()`: لم يُتحقق من أن قاعدة البيانات تضبط الطابع الزمني عند `attach`.

### الأدلة

- **G1:** `refs.md` — 34 مرجعاً، كلها `نعم`؛ لا `لا`.
- **G2:** `versions.json` — `unique_blobs: 11`، وكل blob له LOC/bytes/sha256/first_seen.
- **G3:** `members-matrix.csv` — كل عضو مكتشف له صف.
- **G4:** `Entity-المثالي.php` + `php -l` + `تركيب-مثالي.md`.
- **G5:** لم يُفتح أي ملف وارث؛ جميع أوامر `cat-file`/`show` اقتصرت على `app/Models/Entity.php` وملفات السمات.

### ما لم يُفهم

- هل تعطيل العدّادات الثلاثة في V05 كان بسبب تعطيل `views/favourites/reviews` في السمة، أم قراراً مستقلاً؛ ولماذا لم تعُد.
- هل إزالة `isDirty` في V03 كانت قراراً لتثبيت الروابط أم سهواً.
- هل `reviews()` موجودة في كل وارث أم في بعضها فقط.
- هل تفرّد الـslug مفروض بفهرس DB أم بالكود فقط.
- هل توجد آلية alias/autoload تحلّ `Favourite`/`SearchTerm`/`View` إلى `App\Models\*`.
- هل `withPivot('created_at')` يُغني فعلاً عن `withTimestamps()` في قواعد البيانات المستهدفة.
- ما نية `scopePopular` النهائية؛ فهي no-op معلّقة.

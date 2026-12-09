# الكشف الشامل لنموذج `Manuscript`

> **الموضوع:** `app/Models/Manuscript.php` فقط، عبر `ZaiddCloud/Entity` و`Hassan-Razhei/Entity` و`Hassan-Razhei/EntityPostgre` وكل مراجعها.
>
> **ملحق ارتباط فقط:** `Entity` وسماته، `Book` من جهة `book_id`/العلاقة العكسية، المستهلكون، جدول `manuscripts`، المصنع/الباذر، الاختبارات، الواجهة، و`ContentNode` بمقدار ملكية حقول المحتوى.
>
> **مستبعد:** تحليل `Book`/`Audio`/`Video`/`ContentNode` ككشوف مستقلة.

---

## 1. الهوية التاريخية

| البند | القيمة | الدليل |
|---|---|---|
| المسار | `app/Models/Manuscript.php` | ثابت في 36 مرجعاً |
| الصنف | `class Manuscript extends Entity` | **15/15** نسخة |
| النطاق | `App\Models` | 15/15 |
| أول ظهور | **2025-12-26 18:01:47 +0300** | `4434edf` — «Initial commit» — ZaiddCloud |
| آخر ظهور | **2026-11-30 00:28:39 +0300** | `651b24e` — «مواءمة المصانع والنماذج…» — ZaiddCloud |
| مدى التاريخ | 339 يوماً | أول/آخر commit |
| النسخ الفريدة | **15 blob** | `rev-list --all --objects` + عزل blobs |
| المراجع | **36** | zaidd 14، hassan 14، postgre 8 |
| مراجع بلا الملف | **0** | `git cat-file -e <ref>:app/Models/Manuscript.php` |
| إعادة تسمية/حذف | **لا يوجد** | `git log --all --follow --diff-filter=AR` |
| مسارات بديلة | **لا يوجد** | `git ls-tree -r --name-only` |
| traits محلية | **لا يوجد في 15/15** | `grep '^use '` = 0 |

### توزيع المراجع

| المستودع | الفروع | الوسوم | PR | الإجمالي | بلا الملف |
|---|---|---|---|---|---|
| `ZaiddCloud/Entity` | 8 | 5 | 1 | 14 | 0 |
| `Hassan-Razhei/Entity` | 9 | 5 | 0 | 14 | 0 |
| `Hassan-Razhei/EntityPostgre` | 7 | 0 | 1 | 8 | 0 |
| **الإجمالي** | **24** | **10** | **2** | **36** | **0** |

### اكتشافان مبكران

1. **`book_id` لا يظهر إلا في النسخة الأخيرة `a60246e` (2026-11-30، سطر 35).** كل النسخ السابقة (2025-12-26 → 2026-10-13) لا تعرف `book_id` إطلاقاً.
2. **`Manuscript::book()` غير موجودة في أي نسخة (0/15).** و`Book::manuscripts()` غير موجودة أيضاً (سيُثبتها M4). أي علاقة `Book↔Manuscript` غائبة من الكود؛ `book_id` عمود يتيم بلا علاقة.

---

## 2. جدول النسخ

| # | blob | التاريخ | LOC | bytes | fillable | العلاقات | `book_id` | التغيير |
|---|---|---|---:|---:|---:|---|---|---|
| 1 | `43f8a2109d14` | 2025-12-26 | 52 | 1236 | 10 | — | لا | إنشاء |
| 2 | `41f87d3e59d6` | 2025-12-26 | 53 | 1286 | 13 | — | لا | +`description`/`cover_path`/`file_path` |
| 3 | `e47938a3b369` | 2025-12-28 | 78 | 1736 | 13 | `versions`, `authors` | لا | morph versions + authors |
| 4 | `7b549ef5e813` | 2025-12-28 | 64 | 1360 | 13 | — | لا | حذف العلاقات إلى التريت |
| 5 | `a8be4fd9cd8d` | 2026-01-03 | 72 | 1566 | 13 | `children` | لا | `children()` ManuscriptChild |
| 6 | `34bd12ff8d02` | 2026-01-11 | 72 | 1565 | 13 | `children` | لا | ManuscriptChild→ManuscriptPage |
| 7 | `fef44339d5e6` | 2026-01-12 | 91 | 2185 | 13 | `children` | لا | توحيد/تنظيف |
| 8 | `638e80973b7f` | 2026-01-13 | 104 | 2464 | 26 | `children` | لا | fillable 13→26 |
| 9 | `adf451886e34` | 2026-01-13 | 113 | 2710 | 26 | `children`, `versions` | لا | عودة versions كـhasMany |
| 10 | `c8122542af4d` | 2026-02-17 | 116 | 2865 | 29 | `children`, `versions` | لا | `manuscript_century*` |
| 11 | `f2cb5baa4cb6` | 2026-04-05 | 113 | 2885 | 25 | `children`, `versions` | لا | حذف `author/language/publisher/madhab` |
| 12 | `42e03ae95a9f` | 2026-09-30 | 106 | 2681 | 25 | `versions` | لا | حذف `children()` نهائياً |
| 13 | `55d5692190f7` | 2026-10-02 | 106 | 2690 | 25 | `versions` | لا | معادلة القرن الهجري |
| 14 | `eb9af4f14a9a` | 2026-10-13 | 107 | 2708 | 26 | `versions` | لا | +`status` |
| 15 | `a60246e7fe0a` | 2026-11-30 | 236 | 6140 | 51 | `versions` | **نعم** | مخطط جديد + 14 accessor/mutator |

> 8 نسخ فقط تملك رأس ref حالياً؛ 7 تاريخية. التفاصيل في `versions.json` و`evolution.csv`.

---

## 3. العقد الحالي (`a60246e`)

### الرأس والخصائص

| العضو | القيمة | مصدره |
|---|---|---|
| `class` | `Manuscript extends Entity` | 15/15 |
| traits محلية | **لا يوجد** | 15/15 |
| `$table` | `'manuscripts'` | 15/15 |
| `$fillable` | **51 مفتاحاً**: 44 عموداً حقيقياً + 7 مفاتيح افتراضية | `a60246e:28-80` |
| `$casts` / `$hidden` / `$appends` | **غير موجودة** | 15/15 |
| docblock | 10 `@property` + 3 `@property-read` | `a60246e:7-24` |
| `book_id` | في `$fillable` (سطر 35) | `a60246e:35` |
| `book()` | **غير موجودة** | 15/15 |
| `versions()` | محلية `hasMany(...,'versionable_id')->where('versionable_type', self::class)` | `a60246e:231-235` |

### الأعضاء المعلنة في `Manuscript`

| العضو | النوع | السلوك | مصدره |
|---|---|---|---|
| `getManuscriptCenturyAttribute` / `set...` | accessor/mutator | `manuscript_century` ⇄ `century` | `a60246e:86-99` |
| `getManuscriptCenturyLabelAttribute` / `set...` | accessor/mutator | تسمية القرن ⇄ `century` | `:103-118` |
| `getPagesAttribute` / `set...` | accessor/mutator | `pages` ⇄ `pages_count` | `:121-130` |
| `getDimensionsAttribute` / `set...` | accessor/mutator | `dimensions` ⇄ `width_cm`/`height_cm` | `:134-150` |
| `getLocationAttribute` / `set...` | accessor/mutator | `location` ⇄ `repository` | `:154-162` |
| `getManuscriptStartAttribute` / `set...` | accessor/mutator | `manuscript_start` ⇄ `incipit` | `:167-175` |
| `getManuscriptEndAttribute` / `set...` | accessor/mutator | `manuscript_end` ⇄ `explicit` | `:177-183` |
| `getCenturyDisplayAttribute` | accessor | عرض القرن الميلادي/الهجري | `:193-202` |
| `getAgeAttribute` | accessor | العمر من القرن | `:205-210` |
| `getPagesFormattedAttribute` | accessor | `"{$this->pages} صفحة"` | `:212-215` |
| `isAncient()` | helper | `manuscript_century < 15` | `:217-220` |
| `isModern()` | helper | `manuscript_century >= 19` | `:222-225` |
| `versions()` | علاقة محلية | `hasMany(Version, versionable_id)` + شرط `versionable_type=self::class` | `:231-235` |

### الموروث من `Entity` (لا يُنسخ)

`HasFactory`, `SoftDeletes`, `HasUuids`, `HasCommonScopes`, `HasPolymorphicRelations`، `booted/saving/deleting`، `nodes()/children()`، `getRouteKeyName`، `$appends` والأكسسات، ودوال الكاش. التفصيل في `inherited.md`.

### المفاتيح الافتراضية السبعة

`manuscript_century`, `manuscript_century_label`, `manuscript_start`, `manuscript_end`, `pages`, `dimensions`, `location` — لا أعمدة لها في `manuscripts`؛ تعمل عبر mutators. هذا هو محور قرار M7.

---

## 4. المخطط — `manuscripts`

### الحجم والحالة

| البند | القيمة | الدليل |
|---|---|---|
| أعمدة `manuscripts` النهائية | **60** | `schema.md §2` |
| نسخ المخطط التاريخية | 7 (blobs) | `schema.md §1` |
| الجداول الوسيطة الفعلية | **6** morph pivots (لا `manuscriptable` ولا `manuscript_topic`) | `schema.md §5` |
| `book_id` | `uuid` **nullable**، FK → `books.id`، **`nullOnDelete`** | `000021:28` |
| أول ظهور لـ`book_id` | **`310b7de` — 2026-11-29** فقط | `git log -S'book_id' -- '*create_manuscripts*'` = 310b7de وحده |
| `Manuscript::book()` / `Book::manuscripts()` | **غير موجودتين** | M3 §1، M4 |
| `folio_number`/`page_number`/`transcription_status` | **ليست في `manuscripts`**؛ في `content_nodes` (وبعضها في `metadata`) | `schema.md §6` |
| `canonical_urn` | على `manuscripts` و`content_nodes` و`versions` | `schema.md §7` |
| `path` | على `content_nodes` فقط (LTREE في pgsql) | `schema.md §7` |
| المصنع | 33 مفتاحاً + 3 حالات، لا `slug` ولا `book_id` | `data.md §1` |
| الباذر | 100 مخطوط؛ 30 منها مرتبطة بالتصنيفات/الوسوم/المجموعات/السلاسل | `data.md §2-3` |

### أثر حذف `Book`

| السيناريو | الأثر | الدليل |
|---|---|---|
| حذف ناعم (`$book->delete()`) | **لا أثر**؛ صف `books` باقٍ بـ`deleted_at`، و`manuscripts.book_id` يبقى مشيراً إليه | `Entity` + `SoftDeletes`؛ `books.deleted_at` |
| حذف قسري (`forceDelete`) | **`SET NULL`**؛ المخطوطة تبقى يتيمة بلا `book_id` | `nullOnDelete` |
| Cascade | **غير موجود** | لا `cascadeOnDelete` على `book_id` |
| Restrict | **غير موجود** | لا `restrictOnDelete` |
| اختبار يغطي الحالة | **لا يوجد** | `grep -rn "book_id" tests` = لا اختبار مخطوطات/حذف |

**الخلاصة:** `book_id` عمود يتيم على مستوى ORM: لا `book()` ولا `manuscripts()`، ولا يضبطه المصنع/الباذر، وكل البيانات المزروعة `NULL`. الحذف الناعم لا يفرّغه؛ الحذف القسري يترك المخطوطة بلا أب.

### حقول المحتوى

| الحقل | في `manuscripts`؟ | أين يعيش فعلاً | الدليل |
|---|---|---|---|
| `folio_number` | **لا** | `content_nodes.folio_number` + `metadata['folio_number']` | `000030:40,85,95`؛ `HasNodeMetadata:103-108` |
| `page_number` | **لا** | `content_nodes.page_number` + `metadata['page_number']` | `000030:42,86`؛ `HasNodeMetadata:131-136` |
| `transcription_status` | **لا** | `content_nodes.transcription_status` + `metadata` | `000030:57,92`؛ `HasNodeMetadata:170-175` |

> `manuscripts` يحتفظ فقط بعدّادات (`folios_count`, `pages_count`) ووصف مادي؛ الحقول الذرية للصفحة/اللوحة/النسخ في `content_nodes`. لا تُعاد إلى `Manuscript`.

### أبرز تغييرات المخطط

1. **2025-12-26:** 8 أعمدة أساسية + ملفات.
2. **2026-01-13:** توسّع وصفي كبير (`catalog_number`, `scribe`, `copy_date`, `script_type`, `dimensions`…).
3. **2026-02-17 / 2026-04-05:** `manuscript_century*`، حذف `author/language/publisher/madhab`.
4. **2026-09-30 (`071fc19`):** إعادة بناء PostgreSQL + `content_nodes`؛ حقول المحتوى تنتقل/تتوحّد.
5. **2026-11-29 (`310b7de`):** إعادة كتابة إلى 60 عموداً + `book_id` (nullable, SET NULL) + `canonical_urn` + FKs/فهارس.
6. **2026-11-30 (`a60246e`):** النموذج يضيف 14 accessor/mutator توافقية و51 مفتاح fillable.

---

## 5. العلاقات + الطرف العكسي

**23 صفاً** في `relations.csv`، تشمل **14 علاقة حالية** (1 محلية `versions` + 13 موروثة)، و4 مطلوبة غائبة (`book`, `language`, `publisher`, `topics`)، و`Book::manuscripts()` الغائبة، و4 موروثة تاريخية أُزيلت (`reviews`/`favourites`/`searchTerms`/`views`).

| العلاقة | النوع | الحالة | الدليل |
|---|---|---|---|
| `book` | `belongsTo` — **غائبة** | عمود `book_id` فقط، لا دالة | `relations.csv:2` |
| `manuscripts` (في `Book`) | **غائبة** | لا `hasMany`/`morphMany`؛ لا دالة في أي نسخة من `Book` | `relations.csv:3` |
| `nodes` | `morphMany` | موروثة من `Entity` | `Entity.php:74-77` |
| `children` | `hasMany` ثم alias | تاريخية `ManuscriptChild/ManuscriptPage` ثم `Entity::children()` | `relations.csv:5` |
| `versions` | `hasMany` + `where(versionable_type,self::class)` | **معلنة محلياً ومتعارضة مع morphMap** | `Manuscript.php:231-235` |
| `authors` | `morphToMany` عبر `authorables` | موروثة من التريت | `relations.csv:7` |
| `bookers` | `morphToMany` عبر `bookables` | موروثة | `relations.csv:8` |
| `tags`/`categories`/`collections`/`series` | `morphToMany` | موروثة | `relations.csv:9-12` |
| `language` | **غائبة** | عمود `language_id` فقط، لا دالة | `relations.csv:13` |
| `publisher` | **غائبة** | لا عمود في `manuscripts`؛ `publisher_id` في `versions` | `relations.csv:14` |
| `topics` | **غائبة** | لا `manuscript_topic` | `relations.csv:15` |
| `activities`/`comments`/`notes`/`deletions` | `morphMany` | موروثة | `relations.csv:16-19` |
| `contents` | alias → `nodes()` | موروثة | `relations.csv:20` |
| `reviews`/`favourites`/`searchTerms`/`views` | `morphMany` | تاريخية/محذوفة | `relations.csv:21-24` |

### التعارض الحرج: `versions()`

`Manuscript` تعرّف:
```php
return $this->hasMany(Version::class, 'versionable_id', 'id')
    ->where('versionable_type', self::class);
```
بينما `HasPolymorphicRelations` يعرّف `versions()` كـ:
```php
return $this->morphMany(Version::class, 'versionable');
```
و`morphMap` يسجّل `'manuscript' => Manuscript::class`، و`versions.versionable_type` يخضع لـCHECK يفرض alias. لذلك الشرط `self::class` (FQCN `App\Models\Manuscript`) **لا يطابق** القيم المخزّنة `'manuscript'`؛ العلاقة المحلية قد تعيد صفراً. التعريف الموروث هو الصحيح، والمحلي استثناء/خطأ تاريخي.

### الطرف العكسي

- **`Book::manuscripts()` غير موجودة في أي نسخة من `Book`** (0/9 blobs). `TaxonomyRelationships::manuscripts()` موجودة لـ`Tag`/`Category`/`Series`/`Collection`، وليست علاقة `Book`.
- **`Manuscript::book()` غير موجودة في أي نسخة (0/15)**.
- `book_id` موجود في `a60246e` فقط، nullable، `nullOnDelete`. لا cascade.
- **النتيجة:** لا يمكن التنقل `Book → Manuscripts` ولا `Manuscript → Book` عبر Eloquent؛ الرابط عمود خام فقط.

### morphMap

`'manuscript' => Manuscript::class` في `AppServiceProvider.php:170`. `content_nodes.entity_type` و`versions.versionable_type` يستخدمان alias. لا `$morphClass` محلي في `Manuscript`.

---

## 6. المستهلكون

**69 صفاً** في `consumers.csv`:

| النوع | العدد |
|---|---:|
| controller | 38 |
| service | 8 |
| ai_tool | 6 |
| command | 5 |
| route | 4 |
| observer | 4 |
| provider | 3 |
| ai_adapter | 1 |

### أبرز المستهلكين

| المستهلك | الاستهلاك | العملية | الدليل |
|---|---|---|---|
| `ManuscriptController` (web) | قراءة/كتابة/تفويض | CRUD عبر `MediaManagerService`، تحميل tags/categories/authors/versions/comments | `B5`/M5 §1 |
| `Api\ManuscriptController` | قراءة/كتابة | CRUD API | `api.php` |
| `ManuscriptController@sandbox` | قراءة | عرض Sandbox بـ`{manuscript:slug}` | `routes/web.php` |
| `MediaManagerService` | كتابة | إنشاء/تحديث + نسخة + مؤلفون/وسائط | `M5 §1` |
| `EntityManagerService` | كتابة | CRUD API + morph | `EntityManagerService:151` |
| `AiAccessService` | تفويض/قراءة | `whereHasMorph(Manuscript)` + فلاتر | `AiAccessService:138` |
| `DashboardStatsService` | قراءة | عدّ/حالات/سلة محذوفات | `DashboardStatsService:45-77` |
| `EntityQueryService` | قراءة | دمج نتائج الكيانات | `EntityQueryService:143` |
| 6 أدوات AI | قراءة/كتابة | تفاصيل/بحث/عقد/تصنيفات/تغيير حالة | M5 §3 |
| 4 مراقبون عامون | تفويض | Lifecycle/Audit/Cache/Content | `AppServiceProvider` |
| `EntityLifecycleObserver` | كتابة | توليد `code` إن كان فارغاً | `EntityLifecycleObserver:21` |

### المسارات

**16 تعريف مسار** (9 web + 7 API) في `routes/web.php` و`routes/api.php`، منها `manuscripts.*` resource + editor + sandbox و`api.manuscripts.*`. لا مسار خاص بـ`book_id` أو ربط/فك ربط كتاب.

### morphMap

`'manuscript' => Manuscript::class` في `AppServiceProvider.php:170`. الاسم مستخدم في `content_nodes.entity_type` و`versions.versionable_type` (CHECK يفرض alias).

### ما لم يوجد

- **لا مستهلك صريح لـ`book_id`**: 0 قراءة/فلترة/تحميل مسبق، وكتابة ضمنية واحدة عبر `Api\ManuscriptController` (`$request->all()` + fillable) بلا تحقق `exists:books,id`.
- **لا `Book::manuscripts()`** ولا `Manuscript::book()` في أي مستهلك.
- **لا observer خاص بـ`Manuscript`** (المراقبون عامون).
- **لا cascade/سياسة يتيمة** عند حذف Book.

---

## 7. الاختبارات

**45 ملف اختبار** يذكر `Manuscript`/`manuscripts`/morph:

| النوع | العدد |
|---|---:|
| Feature (منها 1 Pest) | 28 |
| Unit | 9 |
| Browser/Dusk | 8 |
| **الإجمالي** | **45** |

**7 ملفات مباشرة** لـ`Manuscript`، لكن **1 فقط قابل للتنفيذ** (`ManuscriptCRUDTest`). ثلاثة ملفات Dusk (`ManuscriptCompareTest`, `ManuscriptInspectionTest`, `ManuscriptVerificationTest`) **تالفة**: أول بايت `"` ثم `<?php` مهروب كنص، فلا يحمّلها PHPUnit/Dusk رغم مرور `php -l`.

### التغطية

- CRUD: `ManuscriptCRUDTest`، `ManuscriptCreationIntegrationTest`.
- المحتوى: `ManuscriptContentNodeTest` (children/ContentNode).
- المقارنة/الفحص: `ManuscriptCompareTest`، `ManuscriptInspectionTest`، `ManuscriptVerificationTest`.
- Studio: `StudioContentProcessTest`، `StudioHierarchyTest`، `StudioConstitutionalStandardTest`.
- نسخ/مؤلفون: `EntityVersioningTest`، `CompletePolymorphicSystemTest` (علاقات عامة).

### الفجوات

1. **لا اختبار لـ`book_id`** (ربط/فك/حذف)؛ كل البيانات المزروعة `NULL` (0 اختبار).
2. **لا اختبار لعلاقة `versions()` المحلية المكسورة** (FQCN مقابل alias).
3. **لا اختبار للمفاتيح الافتراضية السبعة** في `$fillable` عبر mass assignment.
4. **لا اختبار لحذف Book** وأثره على المخطوطات (يتيمة/`SET NULL`).
5. **`ManuscriptContentNodeTest` يعتمد `metadata['folio_number']`** لا العمود، ما يؤكد ازدواج التخزين.

---

## 8. الواجهة

**4 صفحات Inertia** تحت `resources/js/Pages/Manuscripts/**`:

| الصفحة | route | الحقول/الوظيفة | ملاحظة |
|---|---|---|---|
| `Index.vue` | `manuscripts.index` | جدول: `title`, `code`, `catalog_number`, `scribe`, `century`, `status`, `repository` | لا `book_id` |
| `Create.vue` | `manuscripts.create/store` | `title`, `original_title`, `code`, `catalog_number`, `scribe`, `copy_date`, `century`, `script_type`, `material_type`, `folios_count`, `pages_count`, `dimensions`, `repository`, `location`, `description`, مؤلفون/تصنيفات/وسوم | يحوّل `dimensions/location/pages` إلى مفاتيح توافقية |
| `Edit.vue` | `manuscripts.edit/update` | نفس Create + قيم أولية | — |
| `Show.vue` | `manuscripts.show` | بيانات وصفية، مؤلفون، نسخ، محتوى/children، ملفات | لا `book_id` |

### الفجوات

1. **`book_id` غير موجود في أي صفحة** — لا اختيار كتاب ولا عرض/ربط.
2. **`Book::manuscripts()` غائبة** — لا قائمة مخطوطات داخل صفحة الكتاب.
3. **حقول المحتوى** (folio/page/transcription) تعرض من `ContentNode` لا من `Manuscript`.
4. **`dimensions/location/pages`** تُرسل عبر مفاتيح توافقية؛ أي حذف لها من fillable يكسر الواجهة.
5. **لا صفحة ربط/فك ربط بكتاب** ولا اختبار واجهة لذلك.

---

## 9. النسخة المثالية

### الأساس والاكتمال

| البند | القيمة |
|---|---|
| الأساس | `a60246e7fe0a2a4e36e9376738ca311642e19cec` (`a60246e`، postgre، 2026-11-30) |
| `completeness_raw` | **64** عضواً صالحاً (44 مفتاح مخطط + 19 دالة + 1 docblock) |
| `completeness_weighted` | **127** (44×2 + 19×2 + 1) |
| الأساس | الأعلى raw وweighted؛ لا تعادل |
| المضاف | **0** |
| المستبعد محلياً | **15** = 12 مفتاح `$fillable` + `versions()` + `authors()`/`children()` التاريخيتان |
| المستبعد الموروث | **49** (Entity + سماته) |

### المكوّنات

| المكوّن | العدد |
|---|---:|
| مفاتيح `$fillable` الصالحة (كلها أعمدة) | **44** |
| الدوال الصالحة (accessors/mutators/helpers) | **19** |
| docblock | 1 |
| علاقات محلية | **0** (`versions` موروثة، و`book` غير موجودة) |
| `book_id` في `$fillable` | نعم (عمود nullable) |

### قرارات التركيب

| القرار | الحكم | السبب |
|---|---|---|
| `versions()` المحلية | **مستبعدة** | `hasMany` + `where(versionable_type,self::class)` يخالف morphMap alias `manuscript` وقيد CHECK؛ الموروث `morphMany` هو الصحيح |
| 7 مفاتيح توافقية | **مستبعدة من `$fillable`** | `manuscript_century`, `manuscript_century_label`, `manuscript_start`, `manuscript_end`, `pages`, `dimensions`, `location` بلا أعمدة؛ تبقى accessors/mutators |
| `book_id` | **مُبقى** | عمود حقيقي nullable `nullOnDelete` |
| `book()` | **غير موجودة؛ لم تُخترع** | 0/15 نسخة |
| `Book::manuscripts()` | **غير موجودة؛ لم تُضف** | 0/6 blobs من Book |
| حقول `folio_number`/`page_number`/`transcription_status` | **لم تُضف** | تعيش في `content_nodes` (+metadata) |
| `children()`/`authors()` التاريخية | **لم تُعد** | موروثة/تاريخية؛ النماذج القديمة غير موجودة |
| docblock | **يبقى** | توثيق لا كود؛ انحرافه موثّق |

### الملف والتحقق

- `Manuscript-المثالي.php`: **223 سطراً**، sha256 `b1bd6ae5d6742b0df159567877f6cc886189353c169290c313702b9565b85a39`.
- `php -l`: ناجح.
- الفحوص: 9 ناجحة، والفحص العاشر (**مرساة `book()`**) **غير قابل للتحقق كعلاقة عاملة**؛ لأنه غير موجود في أي نسخة ولم يُخترع.
- كل عضو في الملف له صف مصدر في `تركيب-مثالي.md`؛ الاستبعادات في `استبعادات.md` (15 صفاً).

### ما لم يُنسخ من الموروث

`HasFactory`, `SoftDeletes`, `HasUuids`, `HasCommonScopes`, `HasPolymorphicRelations`، `booted/saving/deleting`، `nodes()/children()`، `getRouteKeyName`، `$appends` والأكسسات، ودوال الكاش. التفصيل في `inherited.md`.

---

## 10. الفجوات والأدلة

### الفجوات

1. **`book_id` عمود يتيم:** لا `Manuscript::book()` (0/15) ولا `Book::manuscripts()` (0/6)، ولا قراءة/فلترة/تحميل مسبق. الكتابة الوحيدة ضمنية عبر API بلا `exists:books,id`.
2. **الحذف:** حذف Book الناعم لا يفرّغ `book_id` (SoftDeletes)؛ الحذف القسري `SET NULL` فقط. لا cascade/orphan policy، ولا اختبار.
3. **`versions()` المحلية مكسورة:** `self::class` = FQCN بينما morphMap/CHECK = `manuscript`؛ تُرجع فارغاً دائماً. التعريف الموروث هو الصحيح.
4. **7 مفاتيح توافقية** أُزيلت من `$fillable` لأنها بلا أعمدة؛ التعبئة الجماعية لها تنكسر بصمت (accessors/mutators باقية).
5. **حقول المحتوى** `folio_number`/`page_number`/`transcription_status` في `content_nodes`، مع ازدواج بين العمود و`metadata`؛ ليست في `manuscripts`.
6. **`children()`** تحوّلت من `ManuscriptPage/ManuscriptChild` إلى `Entity::children()` alias لـ`nodes()`؛ النماذج القديمة غير موجودة.
7. **`language_id` بلا علاقة `language()`**، و`publisher` بلا عمود/علاقة؛ الناشر عبر `versions.publisher_id`.
8. **`base_manuscript_id`/`composite_parent_id`** أعمدة/FK بلا علاقات (`baseManuscript()`, `compositeParent()`).
9. **`$appends['type']`** يعيد `Manuscript` (PascalCase) بينما alias `manuscript`؛ أثر على `EntityType::tryFrom` وصيغة الوسائط.
10. **docblock متخلف:** يوثّق `author/language/publisher/pages/location` (ليست أعمدة)، ويغفل `book_id/status`.
11. **20 عموداً خارج `$fillable`** (منها `canonical_urn`, `serial_number`, `created_by`, `views_count`).
12. **لا `$casts`** لـ`metadata`/`codicological_records` (jsonb).
13. **الاختبارات:** 0 لـ`book_id`/حذف Book/`Book::manuscripts()`؛ 3 من 4 Dusk للمخطوطة **تالفة** (تبدأ بعلامة اقتباس).
14. **الواجهة:** 4 صفحات، لا `book_id`، لا ربط/فك ربط بكتاب.
15. **المسارات:** 16 تعريفاً (14 قابلة للتنفيذ)؛ `api.manuscripts.create/edit` بلا دالتين، وروابط `restore/edit` مولّدة بلا مسارات.
16. **كشف عام:** `dev.manuscripter` و`reader.show` مساران عامان بلا `auth`/Gate ويحملان المحتوى كاملاً.
17. **ازدواج morph:** بعض الكتّاب يكتبون alias `manuscript` وآخرون FQCN `App\Models\Manuscript`.
18. **بيانات:** المصنع/الباذر لا يضبطان `book_id`؛ كل المخطوطات المزروعة بلا كتاب.

### الأدلة

- **G1:** `refs.md` — 36 مرجعاً، كلها `نعم`.
- **G2:** `versions.json` — 15 blob، كلها sha256/bytes/LOC/first_seen.
- **G3:** `relations.csv` — 23 صفاً، كلها بطرف/نوع/دليل + حالة `book_id`.
- **G4:** `consumers.csv` — 69 صفاً بنوع استهلاك.
- **G5:** لم يُنتج كشف مستقل لـ`Book`/`Audio`/`Video`/`ContentNode`؛ ذُكرت كأطراف فقط.
- **G6:** `members-matrix.csv` — 1,365 صفاً = 15 نسخة × 91 عضواً، كلها بحالة.
- **G7:** `Manuscript-المثالي.php` + `php -l` + 9 فحوص ناجحة + فحص المرساة موثّق كغير قابل للتحقق + 64 عضواً مسنداً.
- **G8:** لا تعديل على أي مستودع مصدر.

### ما لم يُفهم

- هل إضافة `book_id` في 2026-11-29 كانت خطوة أولى لعلاقة لم تُكتمل، أم عموداً لحفظ مرجع بلا استخدام.
- هل `Manuscript::versions()` المحلية مقصودة لتصفية FQCN قديم، أم خطأ نسخ.
- هل إزالة `children()` كانت استبدالاً مقصوداً بـ`ContentNode` أم إزالة MongoDB.
- هل ازدواج `metadata` والعمود في `content_nodes` مقصود أم ترحيل ناقص.
- هل `book_id` يجب أن يكون إلزامياً/`cascade` أم يبقى nullable `SET NULL`.

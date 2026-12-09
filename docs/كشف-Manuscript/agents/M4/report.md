# تقرير M4 — علاقات `Manuscript` والطرف العكسي في `Book`

> النطاق: كل علاقة يعلنها أو يرثها `Manuscript` + الطرف `Book` إلزاماً. لم يُحلَّل `Book`/`Audio`/`Video`/`ContentNode` ككشف مستقل؛ ذُكرت فقط كأطراف/جداول. لم يُعدَّل أي ملف في المستودعات ولا في كود المشروع.
>
> تاريخ المرجع: 2026-11-30 (رأس العمل = `postgre/refs/heads/EntityAdapter` @ `1d8e483`، blob `a60246e7`).

## 0. الخلاصة التنفيذية

| البند | القيمة |
|---|---|
| نسخ `Manuscript.php` المفحوصة | **15 blob** عبر 36 مرجعاً في 3 مستودعات (`versions.json` لـM1) |
| نسخ `Book.php` المفحوصة للطرف العكسي | **6 blobs** تغطي 36/36 مرجعاً |
| علاقات حالية لـ`Manuscript` | **14** = 1 معلنة محلياً (`versions`) + 13 موروثة |
| علاقات مطلوبة غائبة | **4**: `book`, `language`, `publisher`, `topics` |
| `Book::manuscripts()` | **غير موجودة** في أي نسخة/مرجع/سمة |
| `Manuscript::book()` | **غير موجودة** في أي من 15 نسخة |
| `book_id` | عمود `nullable` + `nullOnDelete` (2026-11-29) و`fillable` (2026-11-30) بلا علاقة ولا مستهلك |
| حذف `Book` العادي | **لا يُفرّغ `book_id`** لأن الحذف Soft؛ التفريغ يحدث فقط عند `forceDelete` (FK) وغير مُختبَر |
| أخطر اكتشاف | `versions()` المحلية تُرشِّح `versionable_type = 'App\\Models\\Manuscript'` بينما `morphMap`/CHECK يفرضان `manuscript` ⇒ العلاقة تُرجع فارغاً دائماً |

عدد صفوف `relations.csv` = **23** (14 حالية + 4 غائبة مطلوبة + صف `Book::manuscripts()` + 4 موروثة تاريخية أُزيلت).

## 1. المنهج والأدلة

- المصادر: `zaidd.git` (14 مرجعاً)، `hassan.git` (14)، `postgre.git` (8).
- استُخدمت نسخ M1 الحرفية في `docs/كشف-Manuscript/النسخ/` (15 ملفاً) للتحقق من كل نسخة، مع `versions.json` لسلسلة الأب والتواريخ.
- لكل مرجع: `git -C <repo>.git rev-parse <ref>:app/Models/Book.php` (نجح 36/36) ثم عُزلت blobs بـ`cat-file -p`.
- أدلة إضافية: `git log --all -S` على `app/Models/Manuscript.php` و`app/Models/Book.php` و`app/Traits/HasPolymorphicRelations.php` و`app/Models/Entity.php`.

أدلة أن المسح شامل:

1. `refs.json` يطابق `git for-each-ref` في المستودعات الثلاثة: 14 مرجعاً لـzaidd + 14 لـhassan + 8 لـpostgre = 36.
2. `versions.json` يعطي 15 blob مرتبة بـ`order` وسلسلة `parent_blob` وتواريخ `first_seen`.
3. كل النسخ الـ15 تبدأ بـ`class Manuscript extends Entity` (`grep -c` على مجلد `النسخ`).
4. `Book.php` موجود في 36/36 مرجعاً ويُختزل إلى 6 blobs فقط.

## 2. الخط الزمني لعلاقات `Manuscript` (15 نسخة)

| # | blob | أول ظهور | العلاقات المعلنة داخل الملف |
|---|---|---|---|
| 1 | `43f8a210` | 2025-12-26 18:01 (`4434edf`) | لا شيء |
| 2 | `41f87d3e` | 2025-12-26 21:03 (`d311744`) | لا شيء |
| 3 | `e47938a3` | 2025-12-28 19:50 (`33a791e`) | `versions` (morphMany) + `authors` (morphToMany) |
| 4 | `7b549ef5` | 2025-12-28 20:18 (`4b9a887`) | لا شيء (نُقلت إلى trait) |
| 5 | `a8be4fd9` | 2026-01-03 21:44 (`c8c2b38`) | `children` = hasMany(`ManuscriptChild`) |
| 6 | `34bd12ff` | 2026-01-11 23:57 (`e137d64`) | `children` = hasMany(`ManuscriptPage`) |
| 7 | `fef44339` | 2026-01-12 17:02 (`6d387f5`) | `children` |
| 8 | `638e8097` | 2026-01-13 18:01 (`4ff4f85`) | `children` |
| 9 | `adf45188` | 2026-01-13 22:35 (`0ed98ba`) | `children` + `versions` (hasMany) |
| 10 | `c8122542` | 2026-02-17 22:38 (`5815a9c`) | `children` + `versions` |
| 11 | `f2cb5baa` | 2026-04-05 00:52 (`609edf7`) | `children` + `versions` |
| 12 | `42e03ae9` | 2026-09-30 01:33 (`ddf0011`) | `versions` فقط (حُذف `children` محلياً) |
| 13 | `55d56921` | 2026-10-02 02:24 (`e5965a3`) | `versions` |
| 14 | `eb9af4f1` | 2026-10-13 01:42 (`91af14f`) | `versions` |
| 15 | `a60246e7` | 2026-11-30 00:28 (`651b24e`) | `versions` + `book_id`/`language_id` في `fillable` |

## 3. العلاقات المعلنة محلياً في تاريخ `Manuscript`

### 3.1 `versions`

| البند | القيمة |
|---|---|
| معلنة/موروثة | **معلنة محلياً** في الرأس الحالي |
| النوع الحقيقي | `hasMany(Version::class, 'versionable_id', 'id')->where('versionable_type', self::class)` |
| الطرف | `Version` (`versions.versionable_id`) |
| morph name | `versionable`؛ لكن القيمة المفروضة في الاستعلام هي FQCN لا alias |
| أول ظهور | `33a791e`/`e47938a` 2025-12-28 19:50 كـ`morphMany(Version,'versionable')` |
| التحول | نُقلت إلى trait في `4b9a887` (20:18) ثم أُعيد إعلانها محلياً بـ`hasMany` في `0ed98ba`/`adf4518` 2026-01-13 22:35 |
| الحالة | معلنة، **متجاوزة** لـ`HasPolymorphicRelations::versions()`، ومتعارضة مع `morphMap` |

الأدلة:
1. `app/Models/Manuscript.php:231-235` (التعريف الحالي).
2. `app/Traits/HasPolymorphicRelations.php:27-30` (التعريف الموروث الصحيح `morphMany(Version::class,'versionable')`).
3. `docs/كشف-Manuscript/النسخ/e47938a3….php:28-31` (أول ظهور morphMany).
4. `database/migrations/2026_01_01_000024_create_versions_table.php:20-21,58` (عمودان NOT NULL + CHECK يسمح بالـalias فقط).
5. `app/Services/MediaManagerService.php:70,131` (يكتب `getMorphClass()` ثم يعيد التحميل عبر العلاقة المحلية).

### 3.2 `children` (تاريخياً)

| البند | القيمة |
|---|---|
| معلنة/موروثة | **كانت معلنة** 2026-01-03 → 2026-09-30، ثم **موروثة** |
| النوع الحقيقي | `hasMany(ManuscriptChild::class,'manuscript_id','id')` ثم `hasMany(ManuscriptPage::class,'manuscript_id','id')` |
| الطرف | `ManuscriptChild` ثم `ManuscriptPage` (نماذج MongoDB) |
| morph name | لا يوجد (hasMany عادية) |
| أول ظهور | `c8c2b38`/`a8be4fd` 2026-01-03 21:44 |
| التغيير | `e137d64`/`34bd12f` 2026-01-11 23:57: `ManuscriptChild` → `ManuscriptPage` |
| الحذف | `ddf0011`/`42e03ae` 2026-09-30: حُذفت من `Manuscript` وأُضيفت `nodes()`/`children()` إلى `Entity` |

الأدلة:
1. `docs/كشف-Manuscript/النسخ/a8be4fd9….php:68-71` (ManuscriptChild).
2. `docs/كشف-Manuscript/النسخ/34bd12ff….php:68-70` (ManuscriptPage).
3. `git -C zaidd.git show ddf0011 -- app/Models/Manuscript.php` (حذف الدالة) و`-- app/Models/Entity.php` (إضافة nodes/children).
4. `docs/كشف-Manuscript/النسخ/42e03ae9….php` (لا `children`).

### 3.3 `authors` (تاريخياً ثم موروثة)

| البند | القيمة |
|---|---|
| معلنة/موروثة | معلنة في `33a791e` ثم موروثة من `4b9a887` |
| النوع | `morphToMany(Author::class,'authorable')` |
| الطرف/الجدول | `Author`؛ `authorables` (`authorable_type`,`authorable_id`) |
| morph name | `authorable` |
| أول ظهور | `33a791e`/`e47938a` 2025-12-28 19:50 |

الأدلة: `النسخ/e47938a3….php:36-39`؛ `app/Traits/HasPolymorphicRelations.php:35-38`؛ `app/Models/Author.php:135-138`؛ `database/migrations/2026_01_01_000013_create_authorables_table.php:18-21,27`.

## 4. العلاقات الموروثة الحالية (13 + `versions` متجاوَزة)

كلها من `Entity` (الذي يستخدم `HasPolymorphicRelations`) أو من `Entity` مباشرة:

| العلاقة | النوع | الطرف | الجدول/المفتاح | morph | أول ظهور للوراثة |
|---|---|---|---|---|---|
| `nodes` | morphMany | ContentNode | `content_nodes.entity_id` | `entity` | `ddf0011` 2026-09-30 |
| `children` | morphMany (alias) | ContentNode | `content_nodes.entity_id` | `entity` | `ddf0011` 2026-09-30 |
| `versions` | **مُتجاوَزة محلياً** | Version | `versions.versionable_id` | `versionable` (FQCN) | `e47938a` 2025-12-28 ثم `4b9a887` |
| `authors` | morphToMany | Author | `authorables` | `authorable` | `4b9a887` 2025-12-28 |
| `bookers` | morphToMany | Booker | `bookables` | `bookable` | `4b9a887` 2025-12-28 |
| `tags` | morphToMany | Tag | `taggables` | `entity` | `4434edf` 2025-12-26 |
| `categories` | morphToMany | Category | `categorizables` | `entity` | `4434edf` 2025-12-26 |
| `collections` | morphToMany | Collection | `collectables` (+order_column, added_at) | `entity` | `4434edf` 2025-12-26 |
| `series` | morphToMany | Series | `seriables` (+position) | `entity` | `4434edf` 2025-12-26 |
| `activities` | morphMany | Activity | `entity_type/entity_id` | `entity` | `4434edf` 2025-12-26 |
| `comments` | morphMany | Comment | `entity_type/entity_id` | `entity` | `4434edf` 2025-12-26 |
| `notes` | morphMany | Note | `entity_type/entity_id` | `entity` | `4434edf` 2025-12-26 |
| `deletions` | morphMany | Deletion | `entity_type/entity_id` | `entity` | `4434edf` 2025-12-26 |
| `contents` | alias → `nodes()` | ContentNode | `content_nodes.entity_id` | `entity` | `94c9bae` 2026-01-04 |

أدلة:
1. `app/Models/Entity.php:31` (`use … HasPolymorphicRelations …`) و`:74-77` (`nodes`) و`:82-85` (`children`).
2. `app/Traits/HasPolymorphicRelations.php:27-104` (versions/authors/bookers/activities/comments/notes/deletions/tags/categories/collections/series) و`:255-258` (`contents`).
3. مخططات الجسور: `authorables:18-21`، `bookables:18-22`، `taggables:18-20`، `categorizables:18-20`، `collectables:18-21`، `seriables:18-21`.
4. `app/Traits/TaxonomyRelationships.php:33-36` (الطرف العكسي `manuscripts()` للتصنيفات).

> ملاحظة وراثة تاريخية: trait الالتزام الأول (`4434edf`) كان يحوي أيضاً `reviews`/`favourites`/`searchTerms`/`views`. عُلّقت في حقبة postgre (`065f19b:62-98`) وأُزيلت نهائياً في نسخة `EntityAdapter` (`8621b56`). مسجّلة في `relations.csv` كتاريخية، وتفصيلها ملك M2.

### 4.1 الطرف العكسي في `Book`

| علاقة `Manuscript` | طرف `Book` |
|---|---|
| `book_id` | **لا يوجد `Book::manuscripts()`**؛ لا طرف عكسي |
| `nodes`/`children` | `Book` يرث نفس `Entity::nodes/children` لِعُقده هو (صفوف مستقلة) |
| `versions`/`authors`/`bookers`/`tags`/`categories`/`collections`/`series`/`activities`/`comments`/`notes`/`deletions`/`contents` | `Book` يرث نفس الـtrait عبر `Entity`؛ لا علاقة خاصة تربط مخطوطة بكتاب (سوى العمود) |
| `language`/`publisher`/`topics` | لا طرف عكسي في `Book` |

أدلة: `app/Models/Book.php:20-52`؛ `app/Models/Entity.php:29-31,74-85`؛ `app/Traits/HasPolymorphicRelations.php` (لا `manuscripts`)؛ `app/Traits/TaxonomyRelationships.php:33-36`.

## 5. الأسئلة الإلزامية

### 5.1 هل `Book::manuscripts()` موجودة فعلاً؟

**لا. غير موجودة.**

- كل `Book.php` (6 blobs / 36 مرجعاً) لا يحوي كلمة `manuscript` إطلاقاً: `b71d9a3e` (v1.0.0–v1.0.3)، `8c2643c2` (Basics)، `4bd3fb22` (editor)، `e2b43a6b` (BookContents…master لـzaidd/hassan)، `854a3109` (EntityPostgres/pull1)، `00f386cd` (postgre main/AISDK/EntityAdapter).
- `git log --all -S "function manuscripts" -- app/Models/Book.php` = **صفر نتيجة** في المستودعات الثلاثة.
- `Book` يستخدم `HasFactory` فقط (`app/Models/Book.php:22`) ويرث `Entity`؛ و`HasPolymorphicRelations` لا يعرّف `manuscripts`.
- `manuscripts()` الوحيدة في المشروع هي `TaxonomyRelationships::manuscripts()` (`app/Traits/TaxonomyRelationships.php:33-36`) وتُستخدم في `Tag`/`Category`/`Collection`/`Series`، لا في `Book`.
- لا `resolveRelationUsing` ولا accessor ديناميكي (`grep` على `app/` = 0).
- النموذج الحالي: `app/Models/Book.php:20-52` (انتهى عند `topics()`).

### 5.2 هل `Manuscript::book()` موجودة؟ وما حالة `book_id`؟

**لا. `book()` غير موجودة في أي من 15 نسخة.** لا `belongsTo` ولا `morphTo` ولا accessor `getBookAttribute`:

- `grep -rn "belongsTo|function book|morphTo(" docs/كشف-Manuscript/النسخ/` = **صفر**.
- `book_id` يظهر مرة واحدة فقط: `docs/كشف-Manuscript/النسخ/a60246e7….php:35` داخل `fillable`.
- `app/Models/Manuscript.php:35` (fillable) و`:24-235` (لا دالة `book`).

حالة `book_id`:

| الجانب | الحالة | الدليل |
|---|---|---|
| المخطط | `foreignUuid('book_id')->nullable()->constrained('books')->nullOnDelete()` | `database/migrations/2026_01_01_000021_create_manuscripts_table.php:28` |
| الفهرس | `index(['book_id','status'],'idx_manuscripts_book_status')` | نفس الملف `:93` |
| النموذج | `fillable` فقط (منذ 2026-11-30) | `app/Models/Manuscript.php:35`؛ `651b24e` |
| المصنع | لا يضبطه | `database/factories/ManuscriptFactory.php:15-54` |
| الطلب/المتحكم/الواجهة | لا استخدام | `grep -rn book_id app/Http app/Services resources/js/Pages/Manuscripts` = 0 |
| العلاقة | **غائبة** | أعلاه |

> النتيجة: `book_id` عمود «ميت» وظيفياً — موجود في المخطط و`fillable` فقط، بلا `book()` ولا `Book::manuscripts()` ولا أي مستهلك.

### 5.3 الحذف: ماذا يحدث لـ`book_id` عند حذف `Book`؟

- **مستوى قاعدة البيانات:** `nullOnDelete` (`migrations/…000021:28`) ⇒ عند `DELETE` فعلي يُفرَّغ `book_id` إلى `NULL`. لا cascade ولا restrict.
- **مستوى Eloquent:** `Book` يستخدم `SoftDeletes` عبر `Entity` (`app/Models/Entity.php:31`) ⇒ `$book->delete()` = `UPDATE deleted_at`، **ولا يُطلق FK**، فيبقى `book_id` مشيراً إلى كتاب محذوف ناعماً (مرجع معلّق).
- `Entity::booted()` عند الحذف يعالج `nodes()` فقط (`app/Models/Entity.php:62-68`)، ولا يمس `book_id`.
- `EntityLifecycleObserver` لا يعالج الحذف ولا `book_id` (`app/Observers/EntityLifecycleObserver.php:1-77`).
- **لا اختبار** يتحقق من تفريغ `book_id`: لا في `tests/Feature/Entities/Manuscripts/*` ولا في `tests/Feature/Entities/Books/*` (`BookChildTest.php:163-167` يخص `BookChild`/content nodes ويستخدم `forceDelete`). `grep "assertNull.*book"` = 0.

الحالات الثلاث عملياً:

| العملية | الأثر على `manuscripts.book_id` | الدليل |
|---|---|---|
| `$book->delete()` (الافتراضي) | **لا تغيير** (Soft Delete) | `Entity.php:31`؛ `EntityLifecycleObserverTest.php:230-240` |
| `$book->forceDelete()` | `NULL` عبر FK | `migrations/…000021:28` (غير مُختبَر) |
| حذف مخطوطة | لا أثر على `Book` | لا FK عكسي |

### 5.4 `versions`: موروثة أم محلية؟ وما تعارض `self::class` مع morphMap؟

**محلية ومُتجاوِزة للـtrait.** `app/Models/Manuscript.php:231-235`:

```php
return $this->hasMany(Version::class, 'versionable_id', 'id')
    ->where('versionable_type', self::class);
```

- دالة الصنف تتغلب على دالة الtrait في PHP، لذا `HasPolymorphicRelations::versions()` (`trait:27-30`) **لا تُستدعى** لـ`Manuscript`.
- `self::class` داخل `Manuscript` = `App\Models\Manuscript` (FQCN)، لا alias.
- `Relation::morphMap` يسجّل `'manuscript' => Manuscript::class` (`app/Providers/AppServiceProvider.php:166-191`، السطر 170) و`getMorphClass()` يعيد `manuscript`.
- كل الكتابات الفعلية تستخدم الـalias: `MediaManagerService.php:131` (`getMorphClass()`)، `SeedRealisticData.php:665-666` (`$type` = `manuscript`)، ومخطط `versions` يفرض `CHECK (versionable_type IN ('book','manuscript','audio','video'))` (`migrations/…000024:58`) و`versionable_type` **NOT NULL** (`:20`).

النتيجة:
1. قراءة `$manuscript->versions` تُنشئ `WHERE versionable_type = 'App\\Models\\Manuscript'` ⇒ **صفر صفوف دائماً** لأن الصفوف مخزّنة `manuscript`.
2. `MediaManagerService.php:46` يُنشئ الصف بنجاح لأنه يمرّر `versionable_type='manuscript'` صراحةً، لكن `fresh(['versions'])` في `:48` يعيد قائمة فارغة؛ و`:70` (`$entity->versions()->first()`) لا يجد النسخة أبداً.
3. `hasMany` لا يضبط morph type تلقائياً؛ فأي `$manuscript->versions()->create([...])` بلا `versionable_type` صريح يفشل بـNOT NULL.
4. التعارض لم يكن موجوداً في أول ظهور: `e47938a:28-31` كان `morphMany(Version,'versionable')` (صحيح)، واستُبدل بالـhasMany في `0ed98ba`/`adf4518` 2026-01-13.

أدلة إضافية: `app/Services/EntityContentService.php:226` (يجمع النسخ عبر نفس العلاقة ⇒ فارغة للمخطوطات).

### 5.5 `children`: هل كانت `hasMany(ManuscriptPage)`؟ متى اختفت؟ وهل `nodes()`/`children()` موروثة الآن؟

- نعم، كانت `hasMany(ManuscriptPage::class,'manuscript_id','id')` (وقبلها `ManuscriptChild`).
- أول ظهور: `c8c2b38`/`a8be4fd` 2026-01-03 21:44 (`ManuscriptChild`).
- تغيّر الطرف: `e137d64`/`34bd12f` 2026-01-11 23:57 إلى `ManuscriptPage`.
- **اختفت** من `Manuscript` في `ddf0011`/`42e03ae` 2026-09-30، وفي الالتزام نفسه أُضيفت `Entity::nodes()` و`Entity::children()`.
- الآن: **موروثة**؛ `Entity::children()` تعيد `$this->nodes()` أي `morphMany(ContentNode,'entity')->orderBy('order')` (`app/Models/Entity.php:74-85`).
- دليل سلوكي: `tests/Feature/Entities/Manuscripts/ManuscriptContentNodeTest.php:32,42-47` ينشئ عبر `nodes()` ويقرأ عبر `children` ويتحقق أن `entity_id` = معرّف المخطوطة.

### 5.6 `authors`: `belongsToMany` أم `morphToMany` عبر `authorables`؟ متى؟

- **`morphToMany` عبر `authorables`**، وليس `belongsToMany`.
- أول ظهور على `Manuscript`: `33a791e`/`e47938a` 2025-12-28 19:50 (`morphToMany(Author::class,'authorable')`).
- نُقلت إلى `HasPolymorphicRelations` في `4b9a887` 2025-12-28 20:18، ومنذ ذلك الحين موروثة.
- الجسر: `authorables(author_id, authorable_type, authorable_id, is_primary)` بمفتاح مركّب.
- في `f2cb5b` (2026-04-05) عُطّل العمود النصي `author` نهائياً: `'// author, // Removed: migrated to authorables polymorphic relation'` (سطر 42).

الأدلة: `app/Traits/HasPolymorphicRelations.php:35-38`؛ `app/Models/Author.php:135-138`؛ `database/migrations/2026_01_01_000013_create_authorables_table.php:18-21,27`؛ `النسخ/f2cb5baa….php:42`.

### 5.7 `series`/`collections`: مباشرة أم عبر `Book`؟

- **مباشرة وموروثة** كـ`morphToMany` من `Manuscript` نفسه، وليست عبر `Book`.
- `collections`: `morphToMany(Collection,'entity','collectables')->withPivot(['order_column','added_at'])`.
- `series`: `morphToMany(Series,'entity','seriables')->withPivot('position')`.
- morph name = `entity` (أي `entity_type`/`entity_id` في الجدولين) وليس `manuscript`.
- الطرف العكسي للتصنيفات: `TaxonomyRelationships::manuscripts()` (`app/Traits/TaxonomyRelationships.php:33-36`) عبر نفس الجدول.

الأدلة: `app/Traits/HasPolymorphicRelations.php:94-104`؛ `database/migrations/2026_01_01_000030_create_collectables_table.php:18-21,24,27`؛ `database/migrations/2026_01_01_000031_create_seriables_table.php:18-21`؛ `app/Models/Collection.php:25-28` (`collectables`)؛ `app/Models/Series.php:24-27` (`seriables`).

### 5.8 `language`/`publisher`: علاقات أم أعمدة/نسخ؟

| | `language` | `publisher` |
|---|---|---|
| علاقة على `Manuscript` | **لا** | **لا** |
| عمود في `manuscripts` | `language_id` FK → `languages`, nullable, nullOnDelete | **لا يوجد إطلاقاً** |
| في `fillable` | `language_id` (منذ 2026-11-30) | `publisher` نصي قديم فقط، أُزيل في 2026-04-05 |
| الطريق الفعلي | عمود مباشر؛ والطرف العكسي `Language::manuscripts` عبر `versions` | عبر `versions.publisher_id` فقط |

الأدلة:
1. `app/Models/Manuscript.php:67` (`language_id`) ولا وجود لدالة `language()` في الملف.
2. `database/migrations/2026_01_01_000021_create_manuscripts_table.php:74` (`language_id`)، ولا `publisher` في المخطط كله (`:14-95`).
3. `app/Models/Version.php:113-120` (`publisher()`, `language()`) و`migrations/…000024:27-28`.
4. `app/Models/Language.php:89-99` و`app/Models/Publisher.php:80-90` (الطرفان العكسيان عبر `versions` بشرط `versionable_type='manuscript'`).
5. `'publisher'` في `fillable` موجود في 10 blobs (`41f87d3e`…`c8122542`) وغائب من `f2cb5baa` فصاعداً، بلا عمود مقابل — أي أنه كان حقل «شبح».

### 5.9 أين يظهر الاسم `manuscript` في `*_type`/morphMap؟ وما CHECK constraints؟

| الموضع | القيمة/القيد | الدليل |
|---|---|---|
| morphMap | `'manuscript' => Manuscript::class` | `app/Providers/AppServiceProvider.php:170` (التسجيل في `boot()` سطر 81) |
| `versions.versionable_type` | `CHECK (… IN ('book','manuscript','audio','video'))` + NOT NULL | `migrations/…000024:20,58` |
| `content_nodes.entity_type` | `CHECK (… IN ('book','manuscript','audio','video'))` | `migrations/…000030:89` |
| `matn_nodes.matn_entity_type` | `CHECK (… IN ('book','manuscript'))` | `migrations/…000043:70` |
| `knowledge_links.source_type`/`target_type` | `CHECK (… 'manuscript' …)` | `migrations/…000046:52-53` |
| `authorables.authorable_type` | بلا CHECK (قيمة alias) | `migrations/…000013:19` |
| `bookables.bookable_type` | بلا CHECK للنوع (CHECK للدور فقط) | `migrations/…000014:19,33` |
| `taggables/categorizables/collectables/seriables.entity_type` | بلا CHECK | `…000029:19`، `…000028:19`، `…000030:19`، `…000031:19` |
| Enum | `EntityType::MANUSCRIPT = 'manuscript'` | `app/Enums/EntityType.php:10` |
| تطبيع ContentNode | يحوّل FQCN إلى alias قبل الحفظ | `app/Models/ContentNode.php:80-87,169-177` |

**لا يوجد أي قيد أو موضع يقبل/يفرض `App\Models\Manuscript`**؛ كل المواضع تستخدم alias `manuscript`.

## 6. الفجوات والمخاطر

1. **`versions` مكسورة فعلياً** (أعلى خطورة): القيد في قاعدة البيانات + morphMap يفرضان `manuscript`، والعلاقة تطلب FQCN. النتيجة: واجهة النسخ/المقارنة و`EntityContentService` لا ترى نسخ المخطوطات. الإصلاح المفهوم من الدستور: حذف التعريف المحلي والاعتماد على `morphMany` الموروث (M7 يقرر).
2. **`book_id` ميت**: عمود + fillable بلا `book()` ولا `Book::manuscripts()` ولا تحقق/واجهة. أي ربط كتاب–مخطوطة غير قابل للاستخدام عبر Eloquent حالياً.
3. **حذف `Book` لا يُيتّم المخطوطات**: Soft Delete لا يفعّل `nullOnDelete`، فلا توجد سياسة يتيمة/حذف واضحة، ولا اختبار.
4. **`publisher`/`language` كانا حقلين شبحيين** في `fillable` بلا أعمدة حتى 2026-04-05؛ والآن `language_id` عمود بلا علاقة، و`publisher` لا مسار مباشر له إطلاقاً.
5. **`contents()` كانت alias معلّقاً**: أُضيفت 2026-01-04 وهي تنادي `nodes()` الذي لم يوجد في `Entity` قبل 2026-09-30 — أي أنها كانت قابلة للانهيار لو استُدعيت (ملك التحليل الدقيق لـM2).
6. **`topics` غير موجودة** لأي مخطوطة؛ الربط بالمواضيع حصري لـ`Book` عبر `book_topic`.

## 7. حدود النطاق (ما لم يُفعل)

- لم يُحلَّل تاريخ `Book`/`Audio`/`Video`/`ContentNode` ككشف؛ ذُكرت فقط أطرافاً وجداول.
- لم يُحلَّل تاريخ `Entity.php` كاملاً؛ اقتُصر على ما يورّثه لـ`Manuscript`.
- لم يُعدَّل أي ملف في المستودعات أو كود المشروع؛ المخرجات فقط: `relations.csv` وهذا التقرير.
- لم تُخترع أي علاقة: كل صف في `relations.csv` له دليل `path:line` أو `blob:line` أو أمر Git مباشر.

## 8. الملفات

- `docs/كشف-Manuscript/relations.csv` — 23 صفاً.
- `docs/كشف-Manuscript/agents/M4/report.md` — هذا التقرير.

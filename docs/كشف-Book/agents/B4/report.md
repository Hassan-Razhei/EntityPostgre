# كشف `Book` — العلاقات (الوكيل B4)

> النطاق: كل علاقة يعلنها `Book` أو يرثها، مع الطرف المقابل فقط.
> المصادر: `zaidd.git` (14 مرجعاً)، `hassan.git` (14 مرجعاً — مطابق لـ`zaidd` في هاشات `Book.php`)، `postgre.git` (9 مراجع)، ومشروع العمل `/home/z/Documents/0-project/EntityAdapter` على `refs/heads/EntityAdapter` (`1d8e483`).
> لم يُعدَّل أي ملف في المستودعات أو في كود المشروع؛ التسليم وثائقي فقط.

---

## 0. الخلاصة التنفيذية

| المقياس | القيمة |
|---|---|
| أسماء علاقات ظهرت في تاريخ/وراثة `Book` | **20** |
| صفوف `relations.csv` | 23 (بسبب نسختَي `children` + صفَّي «غير موجود») |
| علاقات نشطة على `Book` الآن (مشروع العمل) | **15**: 1 صريحة + 14 موروثة |
| علاقات معلنة صراحةً في `Book` الآن | **1** فقط: `topics` |
| علاقات معلنة صراحةً تاريخياً ثم نُقلت/حُذفت | **4**: `authors`، `bookers`، `versions` (نُقلت للتريت)، `children` (نسخة `BookChild` — حُذفت) |
| علاقات موروثة معطّلة (معلّقة/محذوفة والنموذج غير موجود) | **4**: `reviews`، `favourites`، `searchTerms`، `views` |
| علاقات تاريخية (ظهرت ثم غادرت) | **2**: `children`/`BookChild`، `assignments` |
| علاقات مطلوبة **غير موجودة** | **2**: `language`، `publisher` |
| blobs فريدة لـ`Book.php` | **9** (8 في zaidd/hassan + 1 إضافي في postgre هو نفسه 854a3109) |

**الحكم على الأسئلة الستة باختصار:**
1. `authors` **بوليمورفية عبر `authorables`** منذ `33a791e` (2025-12-28 19:50). `author_book` عاشت **65 دقيقة** فقط (`1aa7fa5` 18:45 → `33a791e` 19:50).
2. نعم: `versions` كانت `hasMany(Version::class)` (مفتاح `book_id`) في `1aa7fa5`، ثم `morphMany(Version::class,'versionable')` في `33a791e`، ثم انتقلت إلى التريت في `4b9a887` (20:18 من اليوم نفسه).
3. `nodes()` **لم تُعرَّف في `Book` قط**؛ وُلدت في `Entity` في `ddf001` (2026-09-30). `children()` عُرِّفت في `Book` كـ`hasMany(BookChild)` بين `1df7060` (2025-12-29) و`ddf001`، ثم صارت موروثة كاسم بديل لـ`nodes()`.
4. نعم: `topics` هي `belongsToMany(Topic::class,'book_topic')` في **كل** النسخ التسع، بلا تغيير.
5. `language` و`publisher` **غير موجودتين** كعلاقتين في `Book` — لا في أي blob، ولا في المشروع الحالي.
6. الاسم البوليمورفي `book` يُسجَّل في `Relation::morphMap` (`AppServiceProvider.php:167` في postgre، `:78` في zaidd master)، ويُخزَّن في `versions.versionable_type` و`content_nodes.entity_type` (وقيود `CHECK` تفرضه)، إضافة إلى `matn_nodes.matn_entity_type` و`knowledge_links.source_type/target_type`.

---

## 1. المنهج والأوامر

كل ادعاء تاريخي مبني على blob محدد، وكل ادعاء حالي على `path:line` في مشروع العمل.

```bash
# تاريخ Book.php في المستودعين
git -C /tmp/opencode/book-scope/zaidd.git  log --all --format='%H|%ad|%s' --date=iso -- app/Models/Book.php
git -C /tmp/opencode/book-scope/postgre.git log --all --format='%H|%ad|%s' --date=iso -- app/Models/Book.php

# كل blobs + محتواها
git -C .../zaidd.git rev-parse <commit>:app/Models/Book.php
git -C .../zaidd.git cat-file -p <blob> | nl -ba

# تاريخ التريت (العلاقات الموروثة)
git -C .../zaidd.git log --all --format='%H|%ad|%s' -- app/Traits/HasPolymorphicRelations.php
git -C .../zaidd.git log --all -S"author_book" -- database/ app/
git -C .../zaidd.git log --all -S"create('book_topic'" -- database/migrations

# نفي الوجود
for b in <كل blobs>; do git -C .../zaidd.git cat-file -p $b | grep -icE 'language|publisher|function nodes'; done   # 0 في كلها
```

**حدود المنهج:** `hassan.git` يعطي نفس هاشات `zaidd` لـ`Book.php` (تحقق: `e2b43a6b`, `4bd3fb22`, `854a3109`, `8c2643c2`, `b71d9a3e`)، فلم تُكرَّر الأدلة. `postgre.git` يبدأ من blob `854a3109` ثم `00f386cd` فقط.

---

## 2. خريطة نسخ `Book.php` (9 blobs)

| blob | commit | التاريخ | العلاقات المعلنة في `Book` | التريت/الأب في تلك اللحظة |
|---|---|---|---|---|
| `ddbae16e` | `4434ed` | 2025-12-26 18:01 | **لا شيء** | Entity يستخدم `HasPolymorphicRelations` (`b00ddf26`) |
| `b71d9a3e` | `d311744` | 2025-12-26 21:03 | **لا شيء** | نفسه |
| `76d3f7eb` | `1aa7fa5` | 2025-12-28 18:45 | `versions` (hasMany)، `authors` (belongsToMany)، `bookers`، `topics` | نفسه |
| `dc590a8b` | `33a791e` | 2025-12-28 19:50 | `versions` (morphMany)، `authors` (morphToMany)، `bookers`، `topics` | نفسه |
| `8c2643c2` | `4b9a887` | 2025-12-28 20:18 | `topics` فقط | `versions`/`authors`/`bookers` انتقلت إلى التريت (`604f067e`) |
| `4bd3fb22` | `1df7060` | 2025-12-29 23:02 | `children` (hasMany BookChild)، `topics` | `HybridRelations` مضاف |
| `e2b43a6b` | `6d387f` | 2026-01-12 17:02 | `children` (hasMany BookChild)، `topics` | `contents` موجود في التريت (`0168c8e6`) |
| `854a3109` | `ddf001` | 2026-09-30 01:33 | `topics` فقط | `children` أُزيلت؛ `Entity` اكتسب `nodes()`/`children()` |
| `00f386cd` | `91af14f` (postgre) | 2026-10-13 | `topics` فقط (+`status` في fillable) | `Entity` فيه `nodes()`/`children()` |

**أدلة:**
- `git -C zaidd.git show ddbae16e:app/Models/Book.php | nl -ba` → لا يوجد أي `function` علاقة (السطر 20 هو accessor فقط).
- `blob 76d3f7eb:35-62` → أربع علاقات معلنة.
- `blob dc590a8b:35-62` → نفس الأسماء بأنواع بوليمورفية.
- `blob 8c2643c2:37-40` → `topics` فقط.
- `blob e2b43a6b:51-62` → `children` + `topics`.
- `git -C zaidd.git diff 6d387f ddf001 -- app/Models/Book.php` → حذف `children` و`HybridRelations` (13 سطراً).

---

## 3. العلاقات المعلنة صراحةً في `Book`

### 3.1 `topics` — الوحيدة الباقية

```php
// app/Models/Book.php:49-52
public function topics()
{
    return $this->belongsToMany(Topic::class, 'book_topic');
}
```

| البند | القيمة |
|---|---|
| النوع | `belongsToMany` (ليست بوليمورفية) |
| الطرف | `App\Models\Topic` (جدول `topics`) |
| الجدول الوسيط | `book_topic`، أعمدته `book_id` + `topic_id`، مفتاح أساسي مركّب |
| morph | لا يوجد — لا أعمدة `*_type` |
| أول ظهور | `1aa7fa5` 2025-12-28 18:45، `blob 76d3f7eb:59-62` |
| الحالة | نشطة، **لم تتغيّر حرفياً في أي blob** |

**الأدلة (4):**
1. `app/Models/Book.php:49-52` (المشروع الحالي).
2. `database/migrations/2026_01_01_000032_create_book_topic_table.php:14-21` — `Schema::create('book_topic')` + `book_id`/`topic_id` + `primary(['book_id','topic_id'])`.
3. `app/Models/Topic.php:50-52` — الطرف المقابل `books(): belongsToMany(Book::class,'book_topic')`.
4. `blob 00f386cd:49-52` (postgre) و`blob 8c2643c2:37-40` (zaidd) و`blob 76d3f7eb:59-62` (أول ظهور) — النص نفسه حرفياً.
5. تاريخ المايجريشن: `git log -S"create('book_topic'"` → `1aa7fa5` (2025-12-28) ثم أُعيد بناؤها في `071fc196` (2026-09-30).

### 3.2 `authors` — من `belongsToMany` إلى `morphToMany` ثم إلى التريت

| الفترة | التعريف | الدليل |
|---|---|---|
| 2025-12-28 18:45 → 19:50 | `belongsToMany(Author::class,'author_book')` | `blob 76d3f7eb:43-46` |
| 2025-12-28 19:50 → 20:18 | `morphToMany(Author::class,'authorable')` | `blob dc590a8b:43-46` |
| 20:18 → الآن | في التريت، يرثها `Book` عبر `Entity` | `blob 604f067e:36-39` · `app/Traits/HasPolymorphicRelations.php:35-38` |

**الجدولان:**
- `author_book` (`book_id`, `author_id`, مفتاح مركّب) — أُنشئ في `database/migrations/2025_12_28_152000_create_authors_table.php:21-25` عند `1aa7fa5`.
- `authorables` (`author_id`, `authorable_type`, `authorable_id`, `is_primary`) — أُنشئ في `33a791e` (`.../create_authors_table.php:21-25`)، والحالي: `database/migrations/2026_01_01_000013_create_authorables_table.php:14-28`.

**الطرف المقابل:** `app/Models/Author.php:111-113` → `morphedByMany(Book::class,'authorable')`.

**دقة التوقيت (دليل حاسم):** `1aa7fa5` 18:45:26، `33a791e` 19:50:36، `4b9a887` 20:18:46 — أي أن `author_book` عاشت **65 دقيقة**، والتعريف البوليمورفي داخل `Book` عاش **28 دقيقة** قبل نقله للتريت.

### 3.3 `bookers`

| الفترة | التعريف | الدليل |
|---|---|---|
| 2025-12-28 18:45 → 20:18 | `morphToMany(Booker::class,'bookable')` معلنة في `Book` | `blob 76d3f7eb:51-54` · `blob dc590a8b:51-54` |
| 20:18 → الآن | موروثة من التريت | `app/Traits/HasPolymorphicRelations.php:43-46` |

الوسيط: `bookables` (`booker_id`, `bookable_type`, `bookable_id`, `role`, `order_index`) — `database/migrations/2026_01_01_000014_create_bookables_table.php:14-29`.
الطرف: `app/Models/Booker.php:30-32` → `morphedByMany(Book::class,'bookable')`.

### 3.4 `versions`

| الفترة | التعريف | الجدول/المفتاح | الدليل |
|---|---|---|---|
| 18:45 → 19:50 | `hasMany(Version::class)` | `versions.book_id` | `blob 76d3f7eb:35-38` + migration `2025_12_28_152001:14` |
| 19:50 → 20:18 | `morphMany(Version::class,'versionable')` | `versionable_type/versionable_id` | `blob dc590a8b:35-38` + migration `2025_12_28_152001:14` |
| 20:18 → الآن | موروثة | نفسه | `app/Traits/HasPolymorphicRelations.php:27-30` |

**الطرف:** `app/Models/Version.php:106-109` → `morphTo()`.
**قيد النوع:** `database/migrations/2026_01_01_000024_create_versions_table.php:58` يفرض `versionable_type IN ('book','manuscript','audio','video')` — دليل مباشر أن القيمة المخزّنة لعلاقة `Book` هي `book`.

### 3.5 `children` (نسخة `BookChild` — تاريخية)

```php
// blob 4bd3fb22:38-41 (= app/Models/Book.php في zaidd master:51-54)
public function children()
{
    return $this->hasMany(BookChild::class, 'book_id', 'id');
}
```

| البند | القيمة |
|---|---|
| النوع | `hasMany` على نموذج MongoDB |
| الطرف | `App\Models\BookChild` — اتصال `mongodb`، مجموعة `book_children`، مفتاح `_id` (`app/Models/BookChild.php` في zaidd master:28-32) |
| المفتاح الأجنبي | `book_id` → `books.id` |
| أول ظهور | `1df7060` 2025-12-29 23:02 (`blob 4bd3fb22`) |
| آخر ظهور | `6d387f` 2026-01-12 (`blob e2b43a6b:51-54`) |
| الإزالة | `ddf001` 2026-09-30 (`git diff 6d387f ddf001 -- app/Models/Book.php`) |

**لماذا وُجدت:** أُضيفت مع `use MongoDB\Laravel\Eloquent\HybridRelations;` لجسر MySQL↔MongoDB. أُزيلت عندما انتقل المحتوى إلى `content_nodes` في PostgreSQL.

---

## 4. العلاقات الموروثة

### 4.1 موروثة من `Entity` مباشرة

| العلاقة | النوع | الطرف | morph | أول ظهور | الدليل |
|---|---|---|---|---|---|
| `nodes` | `morphMany` | `ContentNode` (`content_nodes`) | `entity` → القيمة `book` | `ddf001` 2026-09-30 | `app/Models/Entity.php:74-77`؛ `app/Models/ContentNode.php:111-113`؛ migration `..._create_content_nodes_table.php:28,67,89` |
| `children` | alias لـ`nodes()` | `ContentNode` | `entity` → `book` | `ddf001` 2026-09-30 | `app/Models/Entity.php:82-85`؛ diff `ddf001` على `Entity.php` |
| `contents` | `hasMany(EntityContent)` ثم `nodes()` | `EntityContent` (Mongo `entity_contents`) ثم `ContentNode` | `entity` → `book` | `94c9baea` 2026-01-04 | `blob 3255b5df:276-279`؛ `app/Traits/HasPolymorphicRelations.php:255-258` |

**ملاحظة حاسمة:** `Book` **لم يعلن `nodes()` أبداً**؛ البحث `function nodes` في كل blobs التسعة أعطى 0. أول تعريف لها هو `Entity.php:61-64` في `ddf001`، و`children()` في `Book` أُزيلت في الالتزام نفسه — أي أنهما لم تتواجدا في `Book` معاً.

### 4.2 موروثة من `HasPolymorphicRelations` (عبر `Entity`)

كلها معلنة في التريت منذ الالتزام الأول `4434ed` (2025-12-26)، ما عدا `versions`/`authors`/`bookers` (انضمت للتريت في `4b9a887` 2025-12-28).

| العلاقة | النوع | الطرف | الجدول الوسيط / الأعمدة | morph (البادئة → القيمة) | السطر الحالي |
|---|---|---|---|---|---|
| `versions` | `morphMany` | `Version` | `versions.versionable_type/id` | `versionable` → `book` | `HasPolymorphicRelations.php:27-30` |
| `authors` | `morphToMany` | `Author` | `authorables` (`authorable_type/id`, `author_id`) | `authorable` → `book` | `:35-38` |
| `bookers` | `morphToMany` | `Booker` | `bookables` (`bookable_type/id`, `booker_id`, `role`) | `bookable` → `book` | `:43-46` |
| `activities` | `morphMany` | `Activity` | `activities.entity_type/id` | `entity` → `book` | `:51-54` |
| `comments` | `morphMany` | `Comment` | `comments.entity_type/id` | `entity` → `book` | `:56-59` |
| `notes` | `morphMany` | `Note` | `notes.entity_type/id` | `entity` → `book` | `:61-64` |
| `deletions` | `morphMany` | `Deletion` | `deletions.entity_type/id` | `entity` → `book` | `:66-69` |
| `tags` | `morphToMany` | `Tag` | `taggables` (`entity_type/id`, `tag_id`) | `entity` → `book` | `:74-82` |
| `categories` | `morphToMany` | `Category` | `categorizables` | `entity` → `book` | `:84-92` |
| `collections` | `morphToMany` | `Collection` | `collectables` (+`order_column`,`added_at`) | `entity` → `book` | `:94-98` |
| `series` | `morphToMany` | `Series` | `seriables` (+`position`) | `entity` → `book` | `:100-104` |

**أدلة (أكثر من 3):**
1. `blob b00ddf26:25-98` — النسخة الأولى من التريت تحتوي `activities`…`series`.
2. `Entity.php:31` — `use HasFactory, SoftDeletes, HasPolymorphicRelations, HasCommonScopes, HasUuids;` (فكل `Book` يرثها).
3. `database/migrations/2026_01_01_000029_create_taggables_table.php:14-27` و`..._000028_create_categorizables_table.php:14-27` و`..._000030_create_collectables_table.php:14-28` و`..._000031_create_seriables_table.php:14-25`.
4. `database/migrations/2026_01_01_000036_create_activities_table.php:19-20` و`..._000034_create_comments_table.php:19-20` و`..._000035_create_notes_table.php:20-21` و`..._000037_create_deletions_table.php:19-20`.
5. `blob 604f067e:28-47` — `versions`/`authors`/`bookers` أول ظهور في التريت.

### 4.3 العلاقات المعلّقة/المحذوفة (وراثة معطّلة)

| العلاقة | الحالة في `App\Traits\HasPolymorphicRelations` | النموذج المقابل | الدليل |
|---|---|---|---|
| `reviews` | معلّقة `/* ... */` في zaidd master (سطر 62-67)، ومحذوفة كلياً في postgre `651b24e` | `App\Models\Review` — **غير موجود** | `blob 0168c8e6:62-67` · `blob 8621b566` (لا `reviews`) · `ls app/Models` |
| `favourites` | معلّقة (69-74) ثم محذوفة | `Favourite` — غير موجود، وبلا `use` | `blob b00ddf26:40-43` |
| `searchTerms` | معلّقة (86-91) ثم محذوفة | `SearchTerm` — غير موجود | `blob b00ddf26:55-58` |
| `views` | معلّقة (93-98) ثم محذوفة | `View` — غير موجود | `blob b00ddf26:60-63` |

**دليل القطع:** `git -C zaidd.git ls-tree -r --name-only <ref> app/Models` لا يضم `Review.php`/`Favourite.php`/`SearchTerm.php`/`View.php` في أي مرجع، و`git log --all -- app/Models/Review.php` يعيد فراغاً. كما أن قائمة `use` في التريت (`app/Traits/HasPolymorphicRelations.php:1-20`) لا تستورد `Favourite`/`SearchTerm`/`View` أصلاً؛ أي أن `morphMany(Favourite::class, ...)` كان يُحلّ إلى `App\Traits\Favourite` غير الموجود. **هذه العلاقات الأربع لم تكن قابلة للتنفيذ عملياً في أي نسخة.**

### 4.4 `assignments` (تاريخية)

- `78ed7f` 2026-02-07: `commit 78ed7f:app/Traits/HasPolymorphicRelations.php:89-92` → `morphMany(\App\Models\Assignment::class,'entity')`.
- `app/Models/Assignment.php` موجود في ذلك الالتزام.
- غابت عن `zaidd master` (`blob 0168c8e6`) وعن postgre (`blob 8621b566`)، فلا أثر لها في المشروع الحالي.

---

## 5. أسئلة يجب حسمها

### س1 — `authors`: بوليمورفية أم `author_book`؟ ومتى تغيّر؟
**بوليمورفية عبر `authorables`**، والتغيير في `33a791e` (2025-12-28 19:50:36).
- `blob 76d3f7eb:45` → `belongsToMany(Author::class,'author_book')`.
- `blob dc590a8b:45` → `morphToMany(Author::class,'authorable')`.
- المايجريشن: `1aa7fa5:.../create_authors_table.php:21-25` (`author_book`) → `33a791e:.../create_authors_table.php:21-25` (`authorables`), والفرق 65 دقيقة فقط.
- `blob 604f067e:36-39` → نُقلت إلى التريت في `4b9a887` 20:18:46.

### س2 — `versions`: `hasMany` ثم `morphMany`؟
**نعم، في اليوم نفسه.**
- `hasMany(Version::class)` في `blob 76d3f7eb:35-38`؛ الجدول فيه `book_id` (مايجريشن `2025_12_28_152001:14`).
- `morphMany(Version::class,'versionable')` في `blob dc590a8b:35-38`؛ الجدول فيه `uuidMorphs('versionable')` (مايجريشن `33a791e:14`).
- انتقلت للتريت في `blob 604f067e:28-31`، ومنه إلى `app/Traits/HasPolymorphicRelations.php:27-30`.
- قيد `CHECK` الحالي يحصر القيمة في `book|manuscript|audio|video` (`..._create_versions_table.php:58`).

### س3 — `nodes()`/`children()`: في `Book` أم موروثة؟ ومتى؟
- `nodes()`: **موروثة دائماً، لم تُعلَن في `Book` قط** (0/9 blobs). وُلدت في `Entity` (`blob 1f19170:61-64`) في `ddf001` 2026-09-30.
- `children()`: **معلنة في `Book`** بين `1df7060` 2025-12-29 (`blob 4bd3fb22:38-41`) و`ddf001`؛ ثم أُزيلت وأصبحت موروثة من `Entity` كاسم بديل لـ`nodes()` (`app/Models/Entity.php:82-85`).
- لا توجد نسخة يملك فيها `Book` الاثنين معاً.

### س4 — هل `topics` ما زالت `belongsToMany(Topic,'book_topic')`؟
**نعم، في كل النسخ بلا استثناء.**
- `76d3f7eb:59-62` · `dc590a8b:59-62` · `8c2643c2:37-40` · `4bd3fb22:46-49` · `e2b43a6b:59-62` · `854a3109:48-51` · `00f386cd:49-52`.
- المشروع الحالي: `app/Models/Book.php:49-52`.
- المايجريشن الحالي: `..._create_book_topic_table.php:14-21`.

### س5 — `language`/`publisher`: علاقات فعلية؟
**لا. غير موجودة.**
- أمر النفي: `for b in <9 blobs>; do git cat-file -p $b | grep -icE 'language|publisher|function nodes'; done` → **0** في كل الـ9.
- المشروع: `grep -icE 'language|publisher|function nodes' app/Models/Book.php` → **0**.
- وجود نموذجَي `Language`/`Publisher` لا يعني وجود علاقة في `Book`: `Publisher` يُستخدم فقط في `Version::publisher()` (`app/Models/Version.php:111-114`) وعبر `versions.publisher_id`، و`language` عبر `versions.language_id`. لا عمود `publisher_id`/`language_id` في `books` ضمن نطاق علاقات `Book`.
- `Book` لا يعلن `$with` ولا `$appends` لعلاقات.

### س6 — أين يظهر الاسم البوليمورفي `book`؟
| الموضع | الدليل |
|---|---|
| تسجيل morphMap | `app/Providers/AppServiceProvider.php:167` (`'book' => Book::class`)؛ zaidd master: `AppServiceProvider.php:78` |
| `versions.versionable_type` | `..._create_versions_table.php:58` — `CHECK (... IN ('book','manuscript','audio','video'))` |
| `content_nodes.entity_type` | `..._create_content_nodes_table.php:89` — `CHECK entity_type IN (...)`؛ وفهرس `:67` |
| تحويل الوصول لـ`book_id` | `app/Models/ContentNode.php:140-147` (`getBookIdAttribute`/`setBookIdAttribute` تضع `entity_type='book'`) |
| `matn_nodes.matn_entity_type` | `..._create_matn_nodes_table.php:70` |
| `knowledge_links.source_type/target_type` | `..._create_knowledge_links_table.php:52-53` |

**تمييز مهم:** أعمدة `taggables.entity_type` و`categorizables.entity_type` و`collectables.entity_type` و`seriables.entity_type` و`versions.versionable_type` و`content_nodes.entity_type` تحمل **القيمة** `book` بفضل morphMap، بينما **بادئة العلاقة** في الكود هي `entity`/`authorable`/`bookable`/`versionable`. أما `book_topic` فليست بوليمورفية ولا تحتوي أي `*_type`.

---

## 6. العلاقات غير الموجودة (بدليل البحث)

| الاسم المطلوب | الحكم | دليل النفي |
|---|---|---|
| `language` | **غير موجود** كعلاقة في `Book` | `grep -icE 'language'` = 0 على 9 blobs + المشروع |
| `publisher` | **غير موجود** كعلاقة في `Book` | `grep -icE 'publisher'` = 0 على 9 blobs + المشروع |
| `nodes` (كإعلان في Book) | **غير موجود** في `Book`؛ موجود موروثاً | `grep -c 'function nodes'` = 0 على كل blobs |
| `tags`/`categories`/`collections`/`series` (كإعلان في Book) | **غير موجودة في `Book`**؛ موروثة فقط | لا ترد في أي blob من التسعة |

---

## 7. أهم الاكتشافات

1. **`authors` غيّرت شكلها مرتين في 93 دقيقة**: `author_book` (18:45) → `authorables` (19:50) → التريت (20:18). أي تحليل يعتمد على `author_book` فقط خاطئ تاريخياً، وتحليل يعتمد على `authorables` فقط يفوّت أول 65 دقيقة.
2. **`topics` هي العلاقة الوحيدة الصامدة حرفياً** في `Book` عبر 9 blobs و11 شهراً (2025-12-28 → 2026-11-30)، وهي أيضاً الوحيدة غير البوليمورفية.
3. **`nodes()` لم تُعلَن في `Book` أبداً**؛ من يبحث عنها في `Book.php` سيخطئ. هي في `Entity` منذ `ddf001`، و`children()` في `Book` كانت `BookChild` (MongoDB) ثم أُزيلت في الالتزام نفسه الذي أضاف `nodes()` إلى `Entity`.
4. **أربع علاقات موروثة كانت معطّلة من اليوم الأول**: `reviews`, `favourites`, `searchTerms`, `views` — نماذجها غير موجودة، وبعضها بلا `use` أصلاً، ثم عُلّقت في `6d387f` (2026-01-12) وحُذفت نهائياً في postgre.
5. **`contents()` علاقة مزدوجة الهوية**: `hasMany(EntityContent)` في MongoDB (منذ `94c9baea` 2026-01-04) ثم صارت مجرد alias لـ`nodes()` في `ddf001` (2026-09-30) — وهذا يفسّر ازدواجية `EntityContent`/`ContentNode` في الكود.
6. **`assignments` شبح**: ظهرت في فرع `78ed7f` (2026-02-07) فقط، ولم تصل `master` ولا postgre.
7. **`book` ليس بادئة علاقة، بل قيمة morph**: البادئات `entity`/`authorable`/`bookable`/`versionable`، بينما القيمة المخزّنة `book` (مثبتة بـ`CHECK` في `versions` و`content_nodes`).

---

## 8. تحفظات وحدود

- اعتمدتُ «الحالة الحالية» على مشروع العمل (`EntityAdapter` = `1d8e483`، 2026-11-30) وعلى `zaidd master` عند الاختلاف. الاختلاف الجوهري الوحيد: `zaidd master` لا يزال يعلن `children()` (BookChild) بينما postgre حذفها لصالح `Entity::children()`.
- لم أحلّل `Manuscript`/`Audio`/`Video`/`ContentNode` ككشوف مستقلة؛ ذُكرت فقط كأطراف/جداول بوليمورفية.
- لم أتحقق من سلوك الاستعلامات وقت التشغيل (هل تُحمَّل العلاقات فعلاً)؛ الحكم على التعريفات فقط.
- `hassan.git` مطابق لـ`zaidd` في هاشات `Book.php`، فلم تُحسب نسخ مكررة (قاعدة «blob فريد = نسخة»).

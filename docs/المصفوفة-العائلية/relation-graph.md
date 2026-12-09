# رسم علاقات العائلة الرباعية — الوكيل F3

> **النطاق:** علاقات `Book` / `Manuscript` / `Audio` / `Video` فقط، مع الجداول البوليمورفية والوسيطة التي تخدمها.
> **المصادر:** `relations.csv` الأربعة، `schema.md` الأربعة، `app/Providers/AppServiceProvider.php:166-191`، النماذج/السمات الحالية، ومهاجرات `database/migrations/2026_01_01_0000*`.
> **قاعدة الدليل:** ادعاء حالي `path:line`، وادعاء تاريخي `commit/blob` من ملفات الكشوف. لا إعادة اشتقاق ولا تعديل كود.
> **الرموز:** `[حقيقة]` من الكشوف/الكود · `[استنتاج]` تحليلي.

---

## 0. الخلاصة

`[حقيقة]` العائلة الرباعية متصلة بـ**مفتاحين مباشرين فقط** بين أصل وأصل:

1. `manuscripts.book_id → books.id` — **بلا علاقة Eloquent في أي اتجاه**.
2. `videos.audio_id → audios.id` — **بلا علاقة Eloquent في أي اتجاه**.

`[حقيقة]` توجد أعمدة مباشرة إضافية بنفس النمط (بلا علاقة): `audios.book_id` و`videos.book_id` و`manuscripts.language_id` و`audios.language_id` و`videos.language_id`.

`[حقيقة]` كل ما عدا ذلك يمر عبر **`morphMap` بـ21 قيمة**، لكن الجداول المقيدة تقبل 4 قيم فقط (`content_nodes`, `versions`) أو 7 (`knowledge_links`)، والبقية بلا قيد.

---

## 1. العلاقات المباشرة بين الأصول (FK بلا Eloquent)

| المسار | العمود/FK | Nullable | onDelete | علاقة أمامية | طرف عكسي | `$fillable` | استخدام فعلي | الدليل |
|---|---|---|---|---|---|---|---|---|
| **Book → Manuscript** | `manuscripts.book_id → books.id` | نعم | `SET NULL` | **غائبة** — لا `Manuscript::book()` | **غائبة** — لا `Book::manuscripts()` | نعم في `Manuscript` (`:35`) | 0 كاتب: لا factory/seeder يضبطه؛ كل الصفوف `NULL` | `000021:28`، `000021:93`، `Manuscript.php:35`، `Book.php:20-52`؛ `Manuscript/relations.csv:2-3` |
| **Audio → Video** | `videos.audio_id → audios.id` | نعم | `SET NULL` | **غائبة** — لا `Video::audio()` | **غائبة** — لا `Audio::videos()` | لا — ليس في `Video::$fillable` | 0/100 صف بـ`audio_id` غير `NULL` | `000023:65`، `000023:87`، `Video.php:22-37`، `Audio.php:25-97`؛ `Video/schema.md §4` |
| **Book → Audio** | `audios.book_id → books.id` | نعم | `SET NULL` | **غائبة** — لا `Audio::book()` | **غائبة** — لا `Book::audios()` | لا | عمود مخطط فقط | `000022:58`، `000022:79`، `Audio.php:25-97`؛ `Audio/relations.csv:14` |
| **Book → Video** | `videos.book_id → books.id` | نعم | `SET NULL` | **غائبة** — لا `Video::book()` | **غائبة** — لا `Book::videos()` | لا | عمود مخطط فقط | `000023:66`، `000023:88`، `Video.php:22-37` |

### 1.1 Book → Manuscript بالتفصيل

`[حقيقة]` العمود أُضيف في `310b7de` فقط (2026-11-29)، وهو `foreignUuid('book_id')->nullable()->constrained('books')->nullOnDelete()` مع فهرس مركّب `idx_manuscripts_book_status (book_id, status)`.

`[حقيقة]` `book_id` موجود في `$fillable` (`Manuscript.php:35`)، لكن:

- `grep -n "function book" app/Models/Manuscript.php` = لا نتيجة.
- `grep -n "manuscripts" app/Models/Book.php` = لا نتيجة.
- لا factory/seeder يضبط `book_id` (schema §4).
- لا اختبار حذف يغطي `book_id`.

`[استنتاج]` العلاقة «عمود يتيم»: يمكن تعبئته يدوياً، لكن لا يمكن التنقل من المخطوطة إلى الكتاب أو العكس عبر Eloquent.

### 1.2 Audio → Video بالتفصيل

`[حقيقة]` `videos.audio_id` أُضيف في `310b7de` على فرع `EntityAdapter` وحده، `nullable` + `nullOnDelete` + فهرس `idx_videos_audio_status (audio_id, status)`.

`[حقيقة]` `audio_id` **ليس** في `Video::$fillable` (`Video.php:22-37`)، ولا يضبطه `VideoFactory`/`VideoSeeder`، ولا يوجد `audio()`/`videos()` في أي من النموذجين.

`[حقيقة]` القاعدة الحيّة: 100 صف `videos`، منها **0** بـ`audio_id` غير `NULL` (`Video/schema.md §4.4`).

`[استنتاج]` العلاقة معطّلة تشغيلياً رغم وجود FK؛ الحذف القسري فقط هو ما ينفّذ `SET NULL`.

---

## 2. العلاقات الأفقية (morph / pivots)

`[حقيقة]` كلها معلنة في `Entity` (الأب المجرّد) أو في `HasPolymorphicRelations`، أي **موروثة** إلى الأربعة.

| العلاقة | النوع | الجدول/المفتاح | morph name | الطرف المقابل | الطرف العكسي | الحذف | الدليل |
|---|---|---|---|---|---|---|---|
| `nodes()` | `morphMany` | `content_nodes.entity_type/entity_id` | `entity` | `ContentNode` | `ContentNode::entity()` + `book/audio/video/manuscript()` | soft delete يحذف العقد ناعماً؛ force يحذفها نهائياً؛ لا FK | `Entity.php:74-77`؛ `ContentNode.php:111-134`؛ `000030:28,89` |
| `children()` | alias لـ`nodes()` | نفسه | `entity` | `ContentNode` | نفسه | نفسه | `Entity.php:82-85` |
| `versions()` | `morphMany` | `versions.versionable_type/versionable_id` | `versionable` | `Version` | `Version::versionable()` | لا FK؛ تبقى يتيمة عند الحذف | `HasPolymorphicRelations.php:27-30`؛ `Version.php:106-109`؛ `000024:20-21,58` |
| `tags()` | `morphToMany` | `taggables.tag_id/entity_type/entity_id` | `entity` | `Tag` | `Tag::entities()` **معلّق** | FK على `tag_id` فقط cascade؛ صفوف الربط تبقى | `HasPolymorphicRelations.php:74-82`؛ `Tag.php:154-157`؛ `000029:18-27` |
| `categories()` | `morphToMany` | `categorizables.category_id/entity_type/entity_id` | `entity` | `Category` | **غائب** (لا علاقة، فقط هرمية أب/ابن) | FK على `category_id` cascade؛ الربط يبقى | `HasPolymorphicRelations.php:84-92`؛ `Category.php:77-87`؛ `000028:18-27` |
| `collections()` | `morphToMany` | `collectables.collection_id/entity_type/entity_id` + `order_column`, `added_at` | `entity` | `Collection` | accessor `getEntitiesAttribute` لا علاقة | FK على `collection_id` cascade؛ الربط يبقى | `HasPolymorphicRelations.php:94-98`؛ `Collection.php:43-51`؛ `000030:18-28` |
| `series()` | `morphToMany` | `seriables.series_id/entity_type/entity_id` + `position` | `entity` | `Series` | accessor `getEntitiesAttribute` لا علاقة | FK على `series_id` cascade؛ الربط يبقى | `HasPolymorphicRelations.php:100-104`؛ `Series.php:38-46`؛ `000031:18-25` |
| `authors()` | `morphToMany` | `authorables.author_id/authorable_type/authorable_id` | `authorable` | `Author` | `Author::books/audios/videos/manuscripts()` معلن | FK على `author_id` cascade؛ الربط يبقى | `HasPolymorphicRelations.php:35-38`؛ `Author.php:111-137`؛ `000013:18-28` |
| `bookers()` | `morphToMany` | `bookables.booker_id/bookable_type/bookable_id/role` | `bookable` | `Booker` | `Booker::books/audios/videos/manuscripts()` معلن | FK على `booker_id` cascade؛ الربط يبقى | `HasPolymorphicRelations.php:43-46`؛ `Booker.php:32-56`；`000014:18-29` |
| `activities()` | `morphMany` | `activities.entity_type/entity_id` | `entity` | `Activity` | `Activity::entity()` | لا FK؛ تبقى | `HasPolymorphicRelations.php:51-54`؛ `000036:19-20` |
| `comments()` | `morphMany` | `comments.entity_type/entity_id` | `entity` | `Comment` | `Comment::entity()` | لا FK؛ تبقى | `HasPolymorphicRelations.php:56-59`；`000034:19-20` |
| `notes()` | `morphMany` | `notes.entity_type/entity_id` | `entity` | `Note` | `Note::entity()` | لا FK؛ تبقى | `HasPolymorphicRelations.php:61-64`；`000035:20-21` |
| `deletions()` | `morphMany` | `deletions.entity_type/entity_id` | `entity` | `Deletion` | `Deletion::entity()` | لا FK؛ تبقى | `HasPolymorphicRelations.php:66-69`；`000037:19-20` |
| `topics()` | `belongsToMany` | `book_topic.book_id/topic_id` | — | `Topic` | `Topic::books()` معلن | FK على الطرفين cascade | `Book.php:49-52`؛ `Topic.php:50-52`؛ `000032:18-23` |
| `publisher` | غير مباشرة | `versions.publisher_id` | — | `Publisher` | `Publisher::versions()` + `hasManyThrough` للأربعة | `SET NULL` | `000024:27`；`Publisher.php:27-89` |
| `language` | غير مباشرة / أعمدة | `versions.language_id` وأعمدة `language_id` | — | `Language` | `Language::versions()` + `hasManyThrough` | `SET NULL` | `000024:28`；`Language.php:48-99` |
| `shelf` | غير مباشرة | `versions.shelf_id` | — | `Shelf` | `Shelf::versions()` | `SET NULL` | `000024:29`；`Shelf.php:75-78` |
| `base_manuscript_id` / `composite_parent_id` | FK ذاتي | `manuscripts.* → manuscripts.id` | — | `Manuscript` | **غائب** | `SET NULL` | `000021:54,57,97-100` |

### 2.1 ملاحظات أفقية

- `[حقيقة]` `audios.series_id` و`videos.series_id` FK مباشر **بالإضافة** إلى `seriables` — ازدواج مسار للسلسلة، والعمود المباشر غير مستخدم في الكود (`000022:30`، `000023:30`، `HasPolymorphicRelations:100-104`).
- `[حقيقة]` `content_nodes` يقبل 4 أنواع فقط: `book, manuscript, audio, video` (`000030:89`)، و`versions` نفسها (`000024:58`).
- `[حقيقة]` `knowledge_links` يقبل 7 أنواع: الأربعة + `content_node, quran_ayah, matn_node` (`000046:52-53`).
- `[حقيقة]` `comments`/`activities`/`deletions` **بلا CHECK على النوع**؛ تقبل أي سلسلة (`000034`، `000036`، `000037`).
- `[استنتاج]` `morphMap` يعلن 21 قيمة، لكن 6 فقط تُكتب فعلياً كنوع: `book, manuscript, audio, video, content_node, matn_node`؛ و`quran_ayah` مسموحة في `knowledge_links` بلا كاتب.

---

## 3. سلوك الحذف

`[حقيقة]` الأربعة تستخدم `SoftDeletes` عبر `Entity` (`Entity.php:31`).

### 3.1 الحذف الناعم `$entity->delete()`

| الأثر | التفصيل | الدليل |
|---|---|---|
| الصف الأصلي | يُكتب `deleted_at` فقط | `Entity.php:31`؛ `000020:58`، `000021:60`، `000022:74`، `000023:57` |
| `content_nodes` | `Entity::deleting` ينفّذ `nodes()->delete()` → حذف ناعم للعقد | `Entity.php:72-78` |
| `manuscripts.book_id` | **لا يُمسّ**؛ يبقى مشيراً إلى كتاب محذوف ناعماً | `000021:28` (`nullOnDelete` لا يعمل إلا بالحذف القسري) |
| `videos.audio_id` | **لا يُمسّ**؛ يبقى مشيراً إلى صوت محذوف ناعماً | `000023:65` |
| pivots (tags/categories/collections/series/authors/bookers) | **لا تُنظَّف**؛ لا FK إلى الكيان | `000028-000031`، `000013`، `000014` |
| `versions` / `comments` / `activities` / `deletions` | **لا تُنظَّف**؛ لا FK إلى الكيان | `000024`، `000034`، `000036`، `000037` |

### 3.2 الحذف القسري `forceDelete()`

| الأثر | التفصيل | الدليل |
|---|---|---|
| `content_nodes` | `nodes()->forceDelete()` | `Entity.php:72-78` |
| `manuscripts.book_id` | `ON DELETE SET NULL` → `NULL`، والمخطوطة تبقى | `000021:28` |
| `videos.audio_id` | `ON DELETE SET NULL` → `NULL`، والفيديو يبقى | `000023:65` |
| `audios.book_id` / `videos.book_id` | `SET NULL` | `000022:58`، `000023:66` |
| `versions.publisher_id/language_id/shelf_id` | `SET NULL` | `000024:27-29` |
| pivots + سجلات morph | **لا cascade ولا restrict**؛ تبقى صفوف يتيمة | غياب FK في الجداول المذكورة |

`[حقيقة]` لا يوجد أي `cascadeOnDelete` على مسارات العائلة؛ كلها `nullOnDelete` (`000021:28`، `000022:58-59`، `000023:65-67`).

`[حقيقة]` لا منطق Observer يعالج حذف `Book` من جهة `Manuscript`؛ المراقبات مسجّلة على الأربعة لكنها للتدقيق/الكاش/المحتوى (`AppServiceProvider.php:206-227`).

`[تعارض]` `EntityManagerService` يكتب `entity_type => get_class($entity)` (FQCN) في `activities`/`deletions` (`EntityManagerService.php:62-66,90-95`)، بينما `EntityAuditObserver` يكتب alias الـmorphMap (`EntityAuditObserver.php:74,86`). النتيجة: قيمتان مختلفتان لنفس الكيان في نفس العمود.

---

## 4. الطرف العكسي: المعلن والغائب

| العلاقة | الأمامي | العكسي | الحالة |
|---|---|---|---|
| `nodes` | `Entity::nodes()` / `children()` | `ContentNode::entity()` + `book/audio/video/manuscript()` | **معلن في الاتجاهين** (`Entity.php:74-85`؛ `ContentNode.php:111-134`) |
| `versions` | `Entity::versions()` | `Version::versionable()` | **معلن**؛ لكن `Manuscript::versions()` يتجاوزه بـ`hasMany` + `where(versionable_type, self::class)` (`Manuscript.php:231-235`) |
| `tags` | `Entity::tags()` | `Tag::entities()` | **العكس معلّق** (`Tag.php:154-157`) |
| `categories` | `Entity::categories()` | — | **غائب** (لا علاقة عكسية) |
| `collections` | `Entity::collections()` | accessor فقط | **غائب كعلاقة** (`Collection.php:43-51`) |
| `series` | `Entity::series()` | accessor فقط | **غائب كعلاقة** (`Series.php:38-46`) |
| `authors` | `Entity::authors()` | `Author::books/audios/videos/manuscripts()` | **معلن** (`Author.php:111-137`) |
| `bookers` | `Entity::bookers()` | `Booker::books/audios/videos/manuscripts()` | **معلن** (`Booker.php:32-56`) |
| `activities` | `Entity::activities()` | `Activity::entity()` | **معلن** (`Activity.php:45-47`) |
| `comments` | `Entity::comments()` | `Comment::entity()` | **معلن** (`Comment.php:33-35`) |
| `notes` | `Entity::notes()` | `Note::entity()` | **معلن** (`Note.php:34-36`) |
| `deletions` | `Entity::deletions()` | `Deletion::entity()` | **معلن** (`Deletion.php:68-70`) |
| `topics` | `Book::topics()` | `Topic::books()` | **معلن للكتاب فقط** (`Book.php:49-52`؛ `Topic.php:50-52`) |
| **Book → Manuscript** | — | — | **غائب في الاتجاهين** |
| **Audio → Video** | — | — | **غائب في الاتجاهين** |
| Book → Audio/Video (`book_id`) | — | — | **غائب في الاتجاهين** |
| Manuscript الذاتي | — | — | **غائب** (`base_manuscript_id`/`composite_parent_id` بلا دوال) |

---

## 5. Mermaid

### 5.1 المفاتيح المباشرة

```mermaid
graph LR
  B["Book"]
  M["Manuscript"]
  A["Audio"]
  V["Video"]

  B -. "book_id · FK SET NULL · بلا علاقة Eloquent" .-> M
  A -. "audio_id · FK SET NULL · بلا علاقة Eloquent" .-> V
  B -. "book_id · عمود فقط" .-> A
  B -. "book_id · عمود فقط" .-> V
```

### 5.2 العلاقات الأفقية

```mermaid
graph LR
  FAM["Book · Manuscript · Audio · Video<br/>(Entity المشترك)"]

  FAM -->|"entity · morphMany"| CN["ContentNode"]
  FAM -->|"versionable · morphMany"| VER["Version"]
  FAM -->|"entity · morphToMany"| TAG["Tag"]
  FAM -->|"entity · morphToMany"| CAT["Category"]
  FAM -->|"entity · morphToMany"| COL["Collection"]
  FAM -->|"entity · morphToMany"| SER["Series"]
  FAM -->|"authorable · morphToMany"| AUT["Author"]
  FAM -->|"bookable · morphToMany"| BKR["Booker"]
  FAM -->|"entity · morphMany"| ACT["Activity / Comment / Note / Deletion"]

  B2["Book"] -->|"book_topic"| TOP["Topic"]
  VER -->|"publisher_id"| PUB["Publisher"]
  VER -->|"language_id"| LANG["Language"]
  VER -->|"shelf_id"| SHELF["Shelf"]
```

> ملاحظة: `FAM` عقدة تجميعية للعرض فقط؛ العلاقات معلنة في `Entity`/`HasPolymorphicRelations` وتُورَّث إلى الأربعة.

### 5.3 مسار الحذف

```mermaid
flowchart TD
  D["$entity->delete()"] --> S["SoftDeletes: deleted_at"]
  S --> N["Entity::deleting → nodes()->delete()"]
  S --> X["لا يمس FKs ولا pivots ولا versions/comments/activities"]

  F["forceDelete()"] --> FN["nodes()->forceDelete()"]
  F --> FK["ON DELETE SET NULL<br/>manuscripts.book_id<br/>videos.audio_id<br/>audios/videos.book_id"]
  F --> ORPH["pivots + سجلات morph بلا FK → صفوف يتيمة"]
```

---

## 6. التعارضات المرصودة

| # | التعارض | الدليل |
|---:|---|---|
| 1 | `Manuscript::versions()` يفلتر `self::class` (FQCN) بينما morphMap/الباذر يكتبان `manuscript` | `Manuscript.php:231-235`؛ `AppServiceProvider.php:170`؛ `Manuscript/schema.md §10.8` |
| 2 | `EntityManagerService` يكتب FQCN في `entity_type`، والمراقب يكتب alias | `EntityManagerService.php:62-66,90-95`؛ `EntityAuditObserver.php:74,86` |
| 3 | `audios.series_id` / `videos.series_id` FK مباشر يزدوج مع `seriables` | `000022:30`؛ `000023:30`；`HasPolymorphicRelations:100-104` |
| 4 | `Tag::entities()` معطّل بالتعليق، فلا طرف عكسي فعّال | `Tag.php:154-157` |
| 5 | `Book→Manuscript` و`Audio→Video` FK بلا أي علاقة Eloquent | `Manuscript/relations.csv:2-3`؛ `Video/relations.csv:2`؛ `Audio/relations.csv:27` |

---

## 7. فهرس الأدلة

- `app/Providers/AppServiceProvider.php:166-191` — morphMap بـ21 قيمة.
- `database/migrations/2026_01_01_000030_create_content_nodes_table.php:28,89` — `entity_type` وقيد الأنواع الأربعة.
- `database/migrations/2026_01_01_000046_create_knowledge_links_table.php:52-53` — قيد الأنواع السبعة.
- `database/migrations/2026_01_01_000024_create_versions_table.php:20-21,27-29,58` — `versionable` + FKs + القيد الرباعي.
- `database/migrations/2026_01_01_000021_create_manuscripts_table.php:28,93` — `book_id` وفهرسه.
- `database/migrations/2026_01_01_000023_create_videos_table.php:65,87` — `audio_id` وفهرسه.
- `database/migrations/2026_01_01_000022_create_audios_table.php:58` / `000023:66` — `book_id` المباشر.
- `app/Models/Entity.php:31,72-85` — SoftDeletes + `nodes()`/`children()` + حذف العقد.
- `app/Traits/HasPolymorphicRelations.php:27-104,255-258` — العلاقات الموروثة.
- `app/Models/ContentNode.php:111-177` — الطرف العكسي والـaccessors.
- `app/Models/Manuscript.php:35,231-235` — `book_id` والـ`versions()` المتجاوز.
- `app/Models/Publisher.php:27-89` / `Language.php:48-99` / `Shelf.php:75-78` — مسار `versions` غير المباشر.

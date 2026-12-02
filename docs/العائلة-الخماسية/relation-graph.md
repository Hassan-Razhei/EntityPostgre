# رسم علاقات العائلة الخماسية — الوكيل X2

> **النطاق:** `Book` · `Manuscript` · `Audio` · `Video` · `ContentNode`، مع الجداول البوليمورفية والوسيطة التي تخدمها.
> **المصادر:** `relations.csv` للكشوف الستة، `schema.md`، `docs/كشف-Node/{tree,relations,contract-gap}.md`، `app/Providers/AppServiceProvider.php:166-191`، النماذج/السمات الحالية، ومهاجرات `database/migrations/2026_01_01_0000*`.
> **الرموز:** `[حقيقة]` من الكشوف/الكود · `[استنتاج]` تحليلي. كل صف مكتمل الأركان الثلاثة: **الاتجاه · الحذف · الطرف العكسي**.

---

## 0. الخلاصة والعدّ

`[حقيقة]` **عدد قيم `morphMap` = 21**. المستخدم فعلياً كنوع مكتوب/مقروء = **6** (`book`, `manuscript`, `audio`, `video`, `content_node`, `matn_node`). غير المستخدم = **15** (منها `quran_ayah` مسموح في `knowledge_links` بلا كاتب، و8 أهداف `morphToMany`/FK فقط، و4 سجلات تُكتب بأنواع الأصول لا بأسمائها).

`[حقيقة]` **عدد العلاقات المرصودة = 30**، موزّعة:

| المحور | العدد | الصفوف |
|---|---:|---|
| مباشرة بين الأصول/البيانات الوصفية (FK بلا Eloquent) | 11 | R1–R11 |
| محور `ContentNode` (أصل↔عقدة، عقدة↔عقدة، عقدة↔جداولها) | 7 | R12–R18 |
| أفقية موروثة/محورية (morph + pivots) | 12 | R19–R30 |

`[حقيقة]` لا توجد ولا علاقة Eloquent واحدة بين أصل وأصل: `Book→Manuscript` و`Audio→Video` (و`Book→Audio` و`Book→Video`) أعمدة FK فقط، والطرفان الأمامي والعكسي **غائبان في كل اتجاه**.

`[حقيقة]` الجسر الوحيد بين شجرة الأصول وشجرة المحتوى هو `content_nodes.entity_type + entity_id`، **بلا FK**؛ أي أن القاعدة لا تضمن وجود الأصل، والتطبيق وحده يحذف العقد عند حذف الأصل عبر `Entity::deleting`.

---

## 1. العلاقات المباشرة بين الأصول/البيانات الوصفية (FK بلا Eloquent)

| # | العلاقة | الاتجاه (العمود/FK) | الحذف | الطرف العكسي | استخدام فعلي | الدليل |
|---:|---|---|---|---|---|---|
| R1 | **Book → Manuscript** | `manuscripts.book_id → books.id` (nullable) | `ON DELETE SET NULL` على الحذف الصلب؛ الحذف الناعم **لا يمسّ** فيبقى المؤشر إلى كتاب محذوف ناعماً | **غائب**: لا `Manuscript::book()` ولا `Book::manuscripts()` | `book_id` في `$fillable` لكن 0 مصنع/باذر يضبطه؛ كل الصفوف `NULL` | `000021:28,93`؛ `Manuscript.php:35`؛ `Book.php:20-52`؛ `Manuscript/relations.csv:2-3`؛ `Manuscript/data.md:10,30,178` |
| R2 | **Audio → Video** | `videos.audio_id → audios.id` (nullable) | `SET NULL` صلباً؛ الناعم لا يمسّ | **غائب**: لا `Video::audio()` ولا `Audio::videos()` | `audio_id` ليس في `Video::$fillable`؛ 0/100 صف غير `NULL` | `000023:65,87`؛ `Video.php:22-37`؛ `Audio.php:25-97`؛ `Video/schema.md:15-16,192-195` |
| R3 | **Book → Audio** | `audios.book_id → books.id` (nullable) | `SET NULL` صلباً؛ الناعم لا يمسّ | **غائب** في الاتجاهين | عمود مخطط فقط؛ ليس في `$fillable` | `000022:58,79`؛ `Audio/relations.csv:14` |
| R4 | **Book → Video** | `videos.book_id → books.id` (nullable) | `SET NULL` صلباً؛ الناعم لا يمسّ | **غائب** في الاتجاهين | عمود مخطط فقط؛ ليس في `$fillable` | `000023:66,88`؛ `Video/relations.csv:2` |
| R5 | **Manuscript → Manuscript** (`base_manuscript_id`) | self-FK `manuscripts.base_manuscript_id → manuscripts.id` | `SET NULL` صلباً | **غائب**: لا `baseManuscript()` ولا `derivedManuscripts()` | عمود فقط؛ لا مصنع/باذر يضبطه | `000021:99`؛ `Manuscript/schema.md` |
| R6 | **Manuscript → Manuscript** (`composite_parent_id`) | self-FK `composite_parent_id → manuscripts.id` | `SET NULL` صلباً | **غائب** | عمود فقط؛ `composite_order` بلا منطق | `000021:100`؛ `Manuscript/relations.csv` |
| R7 | **Manuscript → Language** | `manuscripts.language_id → languages.id` (nullable) | `SET NULL` صلباً | غير مباشر: `Language::manuscripts()` عبر `versions` (hasManyThrough) لا عبر العمود | عمود فقط؛ لا `Manuscript::language()` | `000021:74`؛ `Language.php:89-99` |
| R8 | **Audio → Language** | `audios.language_id → languages.id` (nullable) | `SET NULL` صلباً | غير مباشر: `Language::audios()` عبر `versions` | عمود فقط؛ لا `Audio::language()` | `000022:59`؛ `Language.php:65-77` |
| R9 | **Video → Language** | `videos.language_id → languages.id` (nullable) | `SET NULL` صلباً | غير مباشر: `Language::videos()` عبر `versions` | عمود فقط؛ لا `Video::language()` | `000023:67`؛ `Language.php:77-86` |
| R10 | **Audio → Series** (العمود المباشر) | `audios.series_id → series.id` (nullable) | `SET NULL` صلباً | غير مباشر عبر pivot `seriables` (R23)؛ لا علاقة على العمود | عمود «يتيم» مزدوج مع pivot؛ غير مستخدم في الكود | `000022:30,77`؛ `Audio/relations.csv:10` |
| R11 | **Video → Series** (العمود المباشر) | `videos.series_id → series.id` (nullable) | `SET NULL` صلباً | غير مباشر عبر pivot `seriables` (R23) | عمود «يتيم» مزدوج مع pivot | `000023:30`؛ `Video/relations.csv:10` |

`[حقيقة]` لا يوجد `cascadeOnDelete` على أي مسار من R1–R11؛ كلها `nullOnDelete`، ولا Eloquent يحرس أيًّا منها.

---

## 2. محور `ContentNode` — الجسر البوليمورفي وشجرة المحتوى

| # | العلاقة | الاتجاه | الحذف | الطرف العكسي | الدليل |
|---:|---|---|---|---|---|
| R12 | **Asset → ContentNode** (`nodes()` / `children()` / `contents()`) | `morphMany` من `Entity`: `content_nodes.entity_type + entity_id`، مرتّبة `order`؛ morph name = `entity` | **تطبيقي**: `Entity::deleting` → `nodes()->delete()` ناعماً، و`nodes()->forceDelete()` عند الحذف القسري؛ **لا FK** من `content_nodes` إلى الأصل | `ContentNode::entity()` + `book()/audio()/video()/manuscript()` | `Entity.php:62-68,74-85`؛ `HasPolymorphicRelations.php:255-258`؛ `ContentNode.php:111-134`؛ `000030:28-29,89` |
| R13 | **ContentNode → Asset** (`entity_type/entity_id`) | `morphTo()` على `entity_type/entity_id` + 4 اختصارات `belongsTo(...,'entity_id')` **بلا فلتر `entity_type`** | لا حذف تابع؛ حذف العقدة لا يمسّ الأصل | الأصل يعلن `nodes()` (R12) | `ContentNode.php:111-134`؛ `000030:28-29`؛ `ContentNode/relations.csv:2-6` |
| R14 | **ContentNode → ContentNode** (`parent` / `children` / `recursiveChildren`) | `parent_id → content_nodes.id` ذاتي، `children()` مرتّبة `order`، و`recursiveChildren` eager-load متكرر | **قاعدة**: `ON DELETE NO ACTION DEFERRABLE INITIALLY DEFERRED` — حذف أب له أبناء يفشل عند `COMMIT`. **تطبيق**: SoftDeletes على العقد؛ لا تتالي لأن محفّز `fn_sync_content_node_soft_delete` يشترط `path IS NOT NULL` و`path` فارغ (0/51) | `parent()` + `children()` معلنان | `ContentNode.php:184-203`؛ `000030:30,68,80-84`؛ `000048:117-193`؛ `كشف-Node/tree.md §1,§5` |
| R15 | **ContentNode → ContentChunk** (`chunks` غير معلنة) | `content_chunks.content_node_id → content_nodes.id` | **FK CASCADE** + `ContentNodeObserver::deleted/forceDeleted` يحذف الـchunks صراحةً (ازدواج تنظيف) | `ContentChunk::node()` فقط؛ **لا `chunks()` على ContentNode** | `ContentChunk.php:58-61`؛ `2026_11_26_220215:18`؛ `ContentNodeObserver.php:32-40`؛ `Node/relations.csv:10,19` |
| R16 | **ContentNode → NodeRevision** (`versions` كـaccessor) | `node_revisions.node_id + node_type='content_node'`؛ ليست `Relation` بل `getVersionsAttribute()` | **لا FK ولا تتالي**؛ المراجعات تبقى بعد حذف العقدة | `NodeRevision::node()` morphTo | `ContentNode.php:209-229,234-256`؛ `000022:19-20`؛ `NodeRevision.php:54-56` |
| R17 | **ContentNode → NodeRedirect** (`redirects` غير معلنة) | `node_redirects.node_id → content_nodes.id` | **FK CASCADE** على الحذف الصلب؛ الحذف الناعم لا يحرّك FK | `NodeRedirect::node()` فقط؛ لا `redirects()` على ContentNode | `000045:21-25`؛ `NodeRedirect.php:45-48`؛ `Node/relations.csv:22,24` |
| R18 | **ContentNode ↔ KnowledgeLink** (`source`/`target`) | `knowledge_links.source_type/source_id` و`target_type/target_id`؛ `content_node` مسموح في القيدين | **لا FK**؛ حذف العقدة يترك روابط يتيمة تشير إلى `content_node` | `KnowledgeLink::source()` و`target()` morphTo؛ لا طرف عكسي على ContentNode | `KnowledgeLink.php:67-75`؛ `000046:52-53`؛ `KnowledgeLinkFactory.php:16,22-23` |

`[حقيقة]` `content_nodes.entity_type` مقيد بأربع قيم فقط (`book,manuscript,audio,video`) — **لا يقبل `content_node` نفسه**؛ فلا شجرة عقد داخل عقدة عبر morph، بل عبر `parent_id` وحده.

`[حقيقة]` `versions` (R19) لا تخدم `ContentNode`: قيد `chk_versions_type` يسمح بالأصول الأربعة فقط، و«نسخ» العقدة في `node_revisions` (R16).

---

## 3. العلاقات الأفقية الموروثة/المحورية

`[حقيقة]` كل ما يلي معلن في `Entity` المجرّد أو `HasPolymorphicRelations`، أي **موروث** إلى الأربعة؛ و`ContentNode` لا يرثه لأنه `extends Model` لا `Entity`.

| # | العلاقة | الاتجاه | الحذف | الطرف العكسي | الدليل |
|---:|---|---|---|---|---|
| R19 | Assets → **Version** | `morphMany` `versionable_type/versionable_id`؛ morph name `versionable` | لا FK؛ النسخ تبقى يتيمة بعد حذف الأصل | `Version::versionable()` | `HasPolymorphicRelations.php:27-30`؛ `Version.php:106-109`؛ `000024:20-21,58` |
| R20 | Assets → **Tag** | `morphToMany` `taggables(tag_id, entity_type, entity_id)` | FK على `tag_id` cascade فقط؛ صفوف الربط تبقى بعد حذف الأصل | `Tag::entities()` **معلّق** (لا طرف عكسي فعّال) | `HasPolymorphicRelations.php:74-82`؛ `Tag.php:154-157`؛ `000029` |
| R21 | Assets → **Category** | `morphToMany` `categorizables` | FK على `category_id` cascade فقط؛ الربط يبقى | **غائب** (لا علاقة عكسية) | `HasPolymorphicRelations.php:84-92`؛ `000028` |
| R22 | Assets → **Collection** | `morphToMany` `collectables` (+`order_column`,`added_at`) | FK على `collection_id` cascade فقط؛ الربط يبقى | accessor `getEntitiesAttribute` لا علاقة | `HasPolymorphicRelations.php:94-98`؛ `Collection.php:43-51`؛ `000030` |
| R23 | Assets → **Series** | `morphToMany` `seriables` (+`position`) | FK على `series_id` cascade فقط؛ الربط يبقى | accessor فقط + العمود المباشر المزدوج R10/R11 | `HasPolymorphicRelations.php:100-104`؛ `Series.php:38-46`؛ `000031` |
| R24 | Assets → **Author** | `morphToMany` `authorables(author_id, authorable_type, authorable_id)` | FK على `author_id` cascade فقط | `Author::books/videos/audios/manuscripts()` معلن | `HasPolymorphicRelations.php:35-38`؛ `Author.php:111-137`؛ `000013` |
| R25 | Assets → **Booker** | `morphToMany` `bookables(..., role)` | FK على `booker_id` cascade فقط | `Booker::books/manuscripts/audios/videos()` معلن | `HasPolymorphicRelations.php:43-46`؛ `Booker.php:30-56`؛ `000014` |
| R26 | Assets → **Comment** | `morphMany` `comments.entity_type/entity_id` | **لا FK**؛ التعليقات تبقى | `Comment::entity()` | `HasPolymorphicRelations.php:56-59`؛ `Comment.php:33-35`؛ `000034:19` |
| R27 | Assets → **Activity** | `morphMany` `activities.entity_type/entity_id` | **لا FK**؛ الأنشطة تبقى | `Activity::entity()` | `HasPolymorphicRelations.php:51-54`؛ `Activity.php:45-47`؛ `000036:20` |
| R28 | Assets → **Note** | `morphMany` `notes.entity_type/entity_id` | **لا FK**؛ الملاحظات تبقى | `Note::entity()` | `HasPolymorphicRelations.php:61-64`؛ `Note.php:34-36`؛ `000035` |
| R29 | Assets → **Deletion** | `morphMany` `deletions.entity_type/entity_id` | **لا FK**؛ سجلات الحذف تبقى (مقصودة كتدقيق) | `Deletion::entity()` | `HasPolymorphicRelations.php:66-69`؛ `Deletion.php:68-70`؛ `000037:19` |
| R30 | **Book → Topic** | `belongsToMany` `book_topic(book_id,topic_id)` | FK على الطرفين cascade | `Topic::books()` معلن | `Book.php:49-52`؛ `Topic.php:50-52`؛ `000032:18-23` |

`[حقيقة]` `content_nodes`/`versions` تقبل 4 أنواع فقط؛ `knowledge_links` تقبل 7؛ `comments`/`activities`/`deletions` **بلا CHECK** على النوع، فتقبل أي سلسلة (بما فيها FQCN).

---

## 4. سلوك الحذف — دليل مزدوج (FK + Hook)

### 4.1 حذف أصل ناعماً `$asset->delete()`

| الأثر | التفصيل | الدليل |
|---|---|---|
| صف الأصل | `deleted_at` فقط (SoftDeletes) | `Entity.php:31` |
| `content_nodes` | `Entity::deleting` → `nodes()->delete()` (ناعم) | `Entity.php:62-68` |
| FK بين الأصول (R1–R11) | **لا يعمل**؛ يبقى `manuscripts.book_id` مشيراً إلى كتاب محذوف ناعماً | `000021:28` (`nullOnDelete` لا يعمل إلا بالصلب) |
| pivots (R20–R25) | **لا تُنظَّف** | `000028–000031`, `000013`, `000014` |
| versions/comments/activities/notes/deletions (R19,R26–R29) | **لا تُنظَّف** | `000024`, `000034`, `000036`, `000037` |

### 4.2 حذف أصل قسرياً `$asset->forceDelete()`

| الأثر | التفصيل | الدليل |
|---|---|---|
| `content_nodes` | `nodes()->forceDelete()` (صلب) | `Entity.php:62-68` |
| `manuscripts.book_id` | `ON DELETE SET NULL` → `NULL`، والمخطوطة تبقى | `000021:28` |
| `videos.audio_id` | `SET NULL`، والفيديو يبقى | `000023:65` |
| `audios/videos.book_id` | `SET NULL` | `000022:58`، `000023:66` |
| `versions.publisher_id/language_id/shelf_id` | `SET NULL` | `000024:27-29` |
| pivots + سجلات morph | لا cascade/restrict؛ صفوف يتيمة | غياب FK |

`[استنتاج]` **نتيجتان مختلفتان لنفس الحذف**: أثرُه على **شجرة المحتوى** يمر عبر Hook تطبيقي (حذف العقد دائماً)، وأثرُه على **شجرة الأصول** يمر عبر FK (تصفير المؤشر عند الصلب فقط). لا يوجد مسار واحد يضمن الاتساقين معاً.

### 4.3 حذف عقدة محتوى

- ناعم: `deleted_at` فقط؛ لا تتالي أبناء (المحفّز خامل بسبب `path IS NULL`)؛ لا مسّ للمراجعات/الروابط.
- صلب: `parent_id` FK `NO ACTION` يمنع حذف أب له أبناء عند `COMMIT`؛ `content_chunks` و`node_redirects` cascade؛ `node_revisions` و`knowledge_links` تبقى يتيمة.

---

## 5. Mermaid

### 5.1 الأصول (FK بلا Eloquent)

```mermaid
graph LR
  B["Book"]
  M["Manuscript"]
  A["Audio"]
  V["Video"]

  B -. "R1 book_id · SET NULL · لا علاقة" .-> M
  A -. "R2 audio_id · SET NULL · لا علاقة" .-> V
  B -. "R3 book_id · SET NULL · عمود فقط" .-> A
  B -. "R4 book_id · SET NULL · عمود فقط" .-> V
  M -. "R5 base_manuscript_id · SET NULL" .-> M
  M -. "R6 composite_parent_id · SET NULL" .-> M
```

### 5.2 محور ContentNode

```mermaid
graph LR
  ASSET["Book · Manuscript · Audio · Video"]
  CN["ContentNode"]
  CH["ContentChunk"]
  NR["NodeRevision"]
  NRD["NodeRedirect"]
  KL["KnowledgeLink"]

  ASSET -->|"R12 nodes · morphMany · Hook حذف"| CN
  CN -->|"R13 entity · morphTo · بلا FK"| ASSET
  CN -->|"R14 parent/children · NO ACTION"| CN
  CN -. "R15 content_node_id · CASCADE (العكس فقط)" .-> CH
  CN -. "R16 node_id · بلا FK (accessor)" .-> NR
  CN -. "R17 node_id · CASCADE (العكس فقط)" .-> NRD
  CN -. "R18 source/target · بلا FK" .-> KL
```

### 5.3 مسار الحذف المزدوج

```mermaid
flowchart TD
  D["$asset->delete()"] --> S["SoftDeletes: deleted_at"]
  S --> N["Hook: Entity::deleting → nodes()->delete()"]
  S --> X["FK لا يعمل: manuscripts.book_id / videos.audio_id يبقيان"]
  F["$asset->forceDelete()"] --> FN["Hook: nodes()->forceDelete()"]
  F --> FK["FK: ON DELETE SET NULL<br/>R1–R11"]
  F --> ORPH["pivots + versions + comments/activities/deletions بلا FK → يتيمة"]
```

---

## 6. التعارضات والفجوات المرصودة

| # | التعارض/الفجوة | الدليل |
|---:|---|---|
| 1 | `Book→Manuscript` و`Audio→Video` FK بلا أي علاقة Eloquent، وبلا كاتب بيانات | `000021:28`؛ `000023:65`؛ `Manuscript/data.md:178`؛ `Video/data.md:33` |
| 2 | `Manuscript::versions()` يفلتر `self::class` (FQCN) بينما morphMap يكتب `manuscript` | `Manuscript.php:231-235`؛ `AppServiceProvider.php:170` |
| 3 | `EntityManagerService` يكتب FQCN في `entity_type`، و`EntityAuditObserver` يكتب alias | `EntityManagerService.php:64,93`؛ `EntityAuditObserver.php:74,86` |
| 4 | `Tag::entities()` معلّق؛ لا طرف عكسي لـ`tags` | `Tag.php:154-157` |
| 5 | `audios.series_id`/`videos.series_id` FK مباشر يزدوج مع `seriables` | `000022:30`؛ `000023:30`؛ `HasPolymorphicRelations.php:100-104` |
| 6 | `ContentNode` لا يعلن `chunks()`/`redirects()`/`revisions()`؛ العكس فقط | `ContentChunk.php:58-61`؛ `NodeRedirect.php:45-48`؛ `NodeRevision.php:54-56` |
| 7 | `ContentNode::book()/audio()/video()/manuscript()` تربط `entity_id` بلا فلتر `entity_type` → قد تُرجع أصلًا من نوع آخر | `ContentNode.php:116-134`؛ `000030:28-29` |

---

## 7. فهرس الأدلة

- `app/Providers/AppServiceProvider.php:166-191` — morphMap بـ21 قيمة.
- `app/Models/Entity.php:31,62-68,74-85` — SoftDeletes + `deleting` hook + `nodes()/children()`.
- `app/Models/ContentNode.php:111-134,184-203,209-256` — `entity`/4 اختصارات + `parent/children/recursiveChildren` + `versions` accessor.
- `app/Traits/HasPolymorphicRelations.php:27-104,255-258` — العلاقات الموروثة R19–R29 + `contents`.
- `app/Models/{Book,Manuscript,Audio,Video}.php` — غياب علاقات الأصول المتبادلة.
- `database/migrations/2026_01_01_000021` (R1,R5,R6,R7) · `000022` (R3,R8,R10) · `000023` (R2,R4,R9,R11) · `000030` (R12–R14) · `000024` (R19) · `000034/000036/000037` (R26–R29) · `000046` (R18) · `000048` (R14) · `2026_11_26_220215` (R15) · `000045` (R17) · `000022_create_node_revisions` (R16).
- `docs/كشف-Node/tree.md` · `docs/كشف-Node/relations.csv` · `docs/كشف-Node/contract-gap.md`.

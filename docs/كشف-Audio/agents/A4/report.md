# A4 — كشف علاقات `Audio` والابن `Video`

> النطاق: كل علاقة يعلنها أو يرثها `Audio`، مع `Video` كطرف/ابن إلزامي.
> المصادر: 34 مرجعاً في `zaidd`/`hassan`/`postgre` (`/tmp/opencode/audio-scope/refs.json`, `refs.md`)،
> و11 blobاً مختلفاً لـ`app/Models/Audio.php`، و10 blobs لـ`app/Models/Video.php`،
> ومشروع العمل `/home/z/Documents/0-project/EntityAdapter` عند `1d8e483`.
> لم يُعدَّل أي ملف خارج تسليم A4.

## 0. المنهج (كيف حُسمت «غير موجود»)

1. `refs.md:3` — «عدد المراجع: 34 — فُحص كل مرجع بـ`git cat-file -e <commit>:app/Models/Audio.php`». كل المراجع تحتوي `Audio.php`.
2. `git rev-list --all --objects | grep 'app/Models/Audio.php$'` أعطى blob واحداً فقط للمسار؛ لا يوجد `Audio.php` متداخل في أي ref. و`git rev-list --objects` لـ`Audio.php` في المستودعات الثلاثة أنتج 11 hash فقط (كلها دُرست).
3. للعلاقة الغائبة استُخدم بحث تاريخي عدائي: `git log --all -S'videos' -- app/Models/Audio.php` و`-S'function audio' -- app/Models/Video.php` في المستودعات الثلاثة = مخرَج فارغ، إضافة إلى `grep` على كل blobs المستخرجة.
4. التواريخ من `%(committerdate)`؛ والترتيب داخل اليوم من `--date=iso` (مثال: `33a791e 19:50` ثم `4b9a887 20:18` في 2025-12-28).

## 1. الخلاصة: 26 صفاً في `relations.csv`

| الفئة | العدد | العلاقات |
|---|---|---|
| نشطة على `Audio` الآن | 14 | `versions`, `authors`, `bookers`, `tags`, `categories`, `collections`, `series`, `nodes`, `children`, `contents`, `activities`, `comments`, `notes`, `deletions` |
| تاريخية أُزيلت | 5 | `segments` (2026-02-07→02-09)، `reviews`, `favourites`, `searchTerms`, `views` (حتى 2026-10-13) |
| غائبة/أعمدة فقط | 4 | `videos` (غائبة كلياً)، `language` (عمود)، `publisher` (عبر versions)، `book` (عمود) |
| علاقات عكسية على الطرف الآخر | 3 | `AudioSegment::audio` (منقرضة)، `ContentNode::audio` (نشطة)، `Video::audio` (غائبة) |
| **الإجمالي** | **26** | — |

الأدلة الجامعة: `docs/كشف-Audio/relations.csv`؛ `app/Models/Audio.php:25-97`؛ `app/Traits/HasPolymorphicRelations.php:27-104`؛ `app/Models/Entity.php:31,74-85`.

## 2. العلاقات النشطة على `Audio` (14)

### 2.1 الموروثة من `HasPolymorphicRelations` (8)

`Entity` يستورد ويستخدم الـtrait: `app/Models/Entity.php:12,31`.

| العلاقة | النوع | الجدول/المفتاح | morph | الدليل الحالي | أول ظهور |
|---|---|---|---|---|---|
| `versions` | morphMany | `versions.versionable_type/id` | `versionable` | trait:27-30؛ migration 000024:20-21,58 | 2025-12-28 `33a791e` محلياً (blob `fef5df78:27-30`) |
| `authors` | morphToMany | `authorables.author_id + authorable_type/id` | `authorable` | trait:35-38؛ migration 000013:18-20,27 | 2025-12-28 `33a791e` محلياً (blob `fef5df78:35-38`) |
| `bookers` | morphToMany | `bookables.booker_id + bookable_type/id + role` | `bookable` | trait:43-46؛ migration 000014:18-21,28 | 2025-12-28 `4b9a887` (blob `604f067e:43-46`) |
| `tags` | morphToMany | `taggables.tag_id + entity_type/id` | `entity` | trait:74-82؛ migration 000029:18-20,26 | 2025-12-26 `4434edf` (blob `b00ddf26:68-74`) |
| `categories` | morphToMany | `categorizables.category_id + entity_type/id` | `entity` | trait:84-92؛ migration 000028:18-20,26 | 2025-12-26 (blob `b00ddf26:78-84`) |
| `collections` | morphToMany | `collectables.collection_id + entity_type/id (+order_column, added_at)` | `entity` | trait:94-98؛ migration 000030:18-21,27 | 2025-12-26 (blob `b00ddf26:88-92`) |
| `series` | morphToMany | `seriables.series_id + entity_type/id (+position)` | `entity` | trait:100-104؛ migration 000031:18-21,24 | 2025-12-26 (blob `b00ddf26:94-98`) |
| `contents` | morphMany (alias لـ`nodes`) | `content_nodes.entity_type/id` | `entity` | trait:255-258 | 2026-01-04 `94c9bae` |

### 2.2 الموروثة من `Entity` (2)

| العلاقة | النوع | الجدول/المفتاح | morph | أول ظهور |
|---|---|---|---|---|
| `nodes` | morphMany | `content_nodes.entity_type + entity_id` (NOT NULL) | `entity` | 2026-09-30 `ddf0011` (Entity blob `1f191704:61-63`) |
| `children` | alias إلى `nodes()` | نفس `content_nodes` | `entity` | 2026-09-30 `ddf0011` (blob `1f191704:69-71`) |

### 2.3 الموروثة morphMany الأخرى (4)

`activities` (trait:51-54)، `comments` (56-59)، `notes` (61-64)، `deletions` (66-69). كلها morphMany بمفتاح `entity_type/entity_id` وmorph `entity`، وموجودة منذ `4434edf` (2025-12-26).

أدلة القسم (≥3): `app/Models/Entity.php:12,31`؛ `app/Traits/HasPolymorphicRelations.php:27-104,255-258`؛ خمس migrations للـpivots (`000013`, `000014`, `000028`–`000031`)؛ blobs `fef5df78`, `604f067e`, `b00ddf26`.

## 3. العلاقات التاريخية التي أُزيلت (5)

| العلاقة | كانت | الفترة | سبب/دليل الإزالة |
|---|---|---|---|
| `segments` | `return $this->children();` في `Audio` | 2026-02-07 `78ed7f0` → 2026-02-09 `a70f1bf` (31 ساعة) | blob `7507d923:88-91`؛ أُزيلت في `a70f1bf` برسالة «remove redundant segments alias from Audio model»؛ `git log -S'->segments()'` على `app/` في `78ed7f0` = ∅ (لم تُستدعَ قط) |
| `reviews` | morphMany `Review` | 2025-12-26 → 2026-10-13 `8659439` | blob `b00ddf26:35-37`؛ trait الحالي بلا `reviews` |
| `favourites` | morphMany `Favourite` | 2025-12-26 → 2026-10-13 | blob `b00ddf26:40-42`؛ trait الحالي بلا `favourites` |
| `searchTerms` | morphMany `SearchTerm` | 2025-12-26 → 2026-10-13 | blob `b00ddf26:55-57` |
| `views` | morphMany `View` | 2025-12-26 → 2026-10-13 | blob `b00ddf26:60-62` |

كذلك `children()` المحلية لم تُزل بل تغيّر مصدرها (انظر §4.10): كانت `hasMany(AudioSegment)` ثم صارت موروثة `morphMany(ContentNode)`.

أدلة: `git --git-dir=zaidd.git log --all -- app/Models/Audio.php` (تسلسل `78ed7f0` ثم `a70f1bf`)؛ `git --git-dir=postgre.git log --all -- app/Traits/HasPolymorphicRelations.php` (`8659439`)؛ مقارنة blob `b00ddf26` بالملف الحالي.

## 4. الأسئلة الإلزامية

### 4.1 `Audio::videos()` — غائبة نهائياً

- لا توجد في أي من 11 blobاً: `grep "function videos" /tmp/opencode/a4/Audio-*.php` = ∅.
- `git log --all -S'videos' -- app/Models/Audio.php` فارغ في `zaidd` و`hassan` و`postgre`.
- الملف الحالي `app/Models/Audio.php:25-97` لا يحوي إلا accessors للـduration و`$fillable`.
- `Audio` لا تستخدم إلا `HybridRelations` (تاريخياً) ولا trait يوفّر `videos()`؛ `HasPolymorphicRelations` الحالي لا يحويها (`grep -n "public function"` = 27,35,43,51,56,61,66,74,84,94,100,190,205,220,236,255,263,285,307,321).
- **الحكم:** `videos()` لم تُعلن قط، ولم تُورَّث قط.

### 4.2 `Video::audio()` — غائبة، و`videos.audio_id` عمود مخطط يتيم

- `grep "function audio"` على 10 blobs لـ`Video.php` = ∅؛ و`git log -S'function audio' -- app/Models/Video.php` فارغ في المستودعات الثلاثة.
- `app/Models/Video.php:18-51`: لا method `audio()`، و`$fillable` (22-37) لا يحوي `audio_id`؛ الوحيد المتعلق بالصوت هو `audio_codec` (31).
- العمود أُضيف فقط في 2026-11-29 `310b7de`: `database/migrations/2026_01_01_000023_create_videos_table.php:65` (`foreignUuid('audio_id')->nullable()->constrained('audios')->nullOnDelete()`) و`:87` فهرس `idx_videos_audio_status`. في `5563536` و`91af14f` لا وجود لـ`audio_id` في أي migration (`git grep audio_id <commit> -- database/migrations` = ∅).
- لا factory/controller/service يكتبه: `grep -rn "audio_id" database/factories app/Http/Controllers app/Services app/Observers` = ∅.
- `ContentNode` له `audio_id` **افتراضي** (mutator إلى `entity_id` + `entity_type='audio'`): `app/Models/ContentNode.php:66,148-157`، وليس عموداً (`grep audio_id` في migration `000030` = ∅). هذا ليس `Video.audio_id`.
- **الحكم:** لا `Video::audio()` في أي نسخة؛ و`videos.audio_id` عمود بلا علاقة وبلا كاتب.

### 4.3 الحذف: `nullOnDelete` على مستوى القاعدة فقط، والـSoftDeletes يمنع تفعيله

- القيد: `...create_videos_table.php:65` — `audio_id` **nullable** + `constrained('audios')` + `nullOnDelete()`.
- `Audio` (عبر `Entity`) يستخدم `SoftDeletes`: `app/Models/Entity.php:31`، والجدول يحوي `deleted_at` (`000022:74`). الحذف العادي يُبقي الصف و`audio_id` كما هو.
- `Entity::booted()` عند الحذف يحذف/يفرض حذف `nodes()` فقط، ولا يلمس `videos`: `app/Models/Entity.php:62-68`.
- `EntityManagerService::delete()` ينشئ `Deletion` ثم `$entity->delete()` (soft)؛ لا cascade: `app/Services/EntityManagerService.php:60-71`.
- `EntityController::destroy`/`forceDelete` لا يمرّان على Video: `app/Http/Controllers/EntityController.php:485-500,548-560`.
- الاختبار الوحيد لحذف Audio يتحقق من soft delete فقط: `tests/Feature/Entities/Media/MediaControllersTest.php:64-70` (`assertSoftDeleted`). لا اختبار يفحص `videos.audio_id` بعد حذف/forceDelete Audio (`grep -rn "audio_id" tests` لا يظهر إلا ContentNode/segments).
- **الحكم:** عند forceDelete فقط يُفعّل `ON DELETE SET NULL` على `videos.audio_id`؛ عند الحذف العادي لا شيء. لا cascade ولا restrict ولا منطق تطبيقي.

### 4.4 `versions`: `morphMany` موروثة، وليست `hasMany` محلية

- trait: `return $this->morphMany(Version::class, 'versionable')` (`app/Traits/HasPolymorphicRelations.php:27-30`).
- أُعلنت محلياً في `Audio` مرة واحدة: blob `fef5df78:27-30` (commit `33a791e` 2025-12-28 19:50)، ثم نُقلت إلى الـtrait في `4b9a887` 2025-12-28 20:18 (blob `604f067e:28-30`) — عمر الإعلان المحلي 28 دقيقة.
- المخطط: `versions.versionable_type` + `versionable_id` + فهرس `idx_versions_entity` (`000024:20-21,52`)، وCHECK يسمح `'audio'` (`000024:58`).
- لم تكن `hasMany` ولا `belongsToMany` في أي نسخة (`grep "function versions"` على كل blobs = `fef5df78` فقط، ونصّها `morphMany`).

### 4.5 `authors`: نعم، بوليمورفي عبر `authorables`

- trait: `morphToMany(Author::class, 'authorable')` (`app/Traits/HasPolymorphicRelations.php:35-38`).
- الجدول: `authorables.author_id + authorable_type + authorable_id` بمفتاح مركّب (`000013:18-20,27`).
- متى: محلياً في `Audio` عند `33a791e` (2025-12-28 19:50، blob `fef5df78:35-38`)، ثم موروثاً من `4b9a887` (20:18) في اليوم نفسه.
- الطرف الآخر: `Author::audios()` = `morphedByMany(Audio::class,'authorable')` (`app/Models/Author.php:127-129`).

### 4.6 `series`/`collections`: مباشرة عبر pivots، وليس عبر علاقة وسيطة

- `series`: `morphToMany(Series::class,'entity','seriables')` + `withPivot('position')` (trait:100-104؛ `seriables:18-21,24`).
- `collections`: `morphToMany(Collection::class,'entity','collectables')` + `withPivot(['order_column','added_at'])` (trait:94-98؛ `collectables:18-21,27`).
- كلا الـpivots مباشر من `Audio` (لا يمرّ بـ`Version` أو `ContentNode`)؛ morph name = `entity`.
- استثناء مهم: `audios.series_id` عمود FK مباشر (`000022:30,77`) لا تقرأه أي علاقة في `Audio` ولا أي استعلام على الجدول؛ الظهور الوحيد لكلمة `series_id` في `app/` هو مفتاح استجابة JSON في `app/Http/Controllers/SeriesController.php:49` وليس قراءة للعمود. فهو مسار موازٍ ميت، لا علاقة.
- الطرف الآخر: `Series::audio()`/`Collection::audio()` عبر `TaxonomyRelationships` (`app/Traits/TaxonomyRelationships.php:28-31`).

### 4.7 `language`/`publisher`: لا علاقات على `Audio`

- `language`: **عمود فقط** `audios.language_id -> languages.id, nullable, nullOnDelete` (`000022:59,79`)، و`Audio` لا تحوي `language()` (`Audio.php:25-97`). يوجد أيضاً `versions.language_id` (`000024:28`).
- `publisher`: **لا عمود في `audios`** (`grep publisher_id 000022` = ∅) و**لا method**. الوصول الوحيد عبر النسخ: `versions.publisher_id` (`000024:27`)، ويصرّح به المستهلك `AudioController::getRelations()` = `['tags','categories','authors','versions.publisher','comments.user']` (`app/Http/Controllers/AudioController.php:25`).
- الطرف الآخر: `Publisher::audios()` و`Language::audios()` = `hasManyThrough(Audio, Version, ...)` مع `where versionable_type='audio'` (`Publisher.php:50-63`؛ `Language.php:65-77`).
- **الحكم:** ليست علاقات في `Audio`؛ اللغة عمود مزدوج (audios + versions)، والناشر خاصية نسخة فقط.

### 4.8 `segments`/`AudioSegment`

- `segments()` وُجدت في `Audio` مرة واحدة فقط: blob `7507d923:88-91` = `return $this->children();` (commit `78ed7f0` 2026-02-07 17:54)، وأُزيلت في `a70f1bf` 2026-02-09 01:10 (رسالة «remove redundant segments alias from Audio model»). عمرها ~31 ساعة، ولم تُستدعَ في `app/` قط (`git grep -- "->segments()" 78ed7f0 -- app` = ∅).
- `children()` التي كانت تحتها: `hasMany(AudioSegment::class,'audio_id','id')` (blob `7507d923:93-96`؛ `1c554d21:64-67`).
- `AudioSegment` كان نموذج Mongo: `$collection='audio_segments'` و`audio_id` (blob `7331f0c8:22-28`، أول ظهور 2026-01-07 `3ccc288`), ثم صار alias لـ`ContentNode` في postgre (blob `c1c66f85:8-38`, 2026-10-04 `5563536`)، ثم حُذف في 2026-10-13 `85f84fe` (Cycle 4).
- في المشروع الحالي لا يوجد `app/Models/AudioSegment.php` (`ls` = NOT FOUND)، ولا `segments()` في `Audio`.
- **الحكم:** `segments()` علاقة تاريخية يتيمة، و`AudioSegment` منقرض؛ بديله `ContentNode` عبر `nodes()/children()`.

### 4.9 الاسم `audio` في morphMap و`*_type` وCHECK

- morphMap: `'audio' => Audio::class` (`app/Providers/AppServiceProvider.php:166-169`)، وموجود منذ أول commit `4434edf` 2025-12-26 (`git show 4434edf:app/Providers/AppServiceProvider.php` → السطر 63).
- CHECK constraints تسمح بـ`'audio'` صراحةً:
  - `versions.versionable_type IN ('book','manuscript','audio','video')` — `000024:58`.
  - `content_nodes.entity_type IN ('book','manuscript','audio','video')` — `000030:89`.
  - `knowledge_links.source_type/target_type` تحوي `'audio'` — `000046:52-53`.
- `authorables.authorable_type`, `bookables.bookable_type`, `taggables/categorizables/collectables/seriables.entity_type` بلا CHECK (فقط length 50): `000013:19`, `000014:19`, `000029:19`, `000028:19`, `000030:19`, `000031:19`.
- تجسيد الاسم في الكود: `ContentNode` يحوّل `audio_id` إلى `entity_type='audio'` (`ContentNode.php:148-157`)، والاختبار يؤكد ذلك (`tests/Feature/Entities/Books/BookChildTest.php:187-199`).
- فجوة morph: `EntityManagerService` يكتب `get_class($entity)` في `activities/deletions.entity_type` لا alias `audio` (`app/Services/EntityManagerService.php:64,93`)، بينما `ContentNode`/`versions` يفرضان alias. لا CHECK على الجدولين، لكنه تضارب اصطلاحي.

### 4.10 `nodes()`/`children()`: موروثة الآن، و`children` كانت محلية بمعنى مختلف

- الآن: `Entity::nodes()` = `morphMany(ContentNode::class,'entity')->orderBy('order')` و`Entity::children()` = `return $this->nodes();` (`app/Models/Entity.php:74-77,82-85`). أول ظهور لهما 2026-09-30 `ddf0011` (blob `1f191704:61-71`).
- سابقاً: `Audio::children()` محلية = `hasMany(AudioSegment::class,'audio_id','id')` منذ 2026-01-12 `c620275` (blob `1c554d21:64-67`) حتى 2026-09-30 `ddf0011`، حيث حُذفت من `Audio` (blob `843e11bc:25-79` بلا أي method) وحلّت محلها الموروثة.
- إذن `children()` الحالية **موروثة**، لكنها ليست نفس العلاقة التاريخية: تغيّر النوع (`hasMany`→`morphMany`) والطرف (`AudioSegment`→`ContentNode`) والمفتاح (`audio_id`→`entity_type/entity_id`).
- `nodes()` لم تكن محلية في `Audio` قط (`grep "function nodes"` على كل blobs = ∅).

## 5. أهم الاكتشافات

1. **`videos()` و`Video::audio()` لم توجدا أبداً.** `audio_id` أُضيف للمخطط في 2026-11-29 فقط، وهو nullable/nullOnDelete، غير موجود في `$fillable`، ولا يكتبه أي factory/controller. الرابط الفعلي بين Audio وVideo تاريخياً وعملياً هو `content_nodes` (morph `entity`) لا `videos.audio_id`.
2. **`versions()`/`authors()` عاشتا محلياً في `Audio` 28 دقيقة فقط** (2025-12-28 19:50→20:18) قبل نقلهما إلى `HasPolymorphicRelations`. هذا يفسر ظهورهما في blob `fef5df78` واختفاءهما في `812d04`.
3. **`children()` غيّرت معناها جذرياً** في 2026-09-30: من `hasMany(AudioSegment)` إلى alias لـ`morphMany(ContentNode)`. أي كود قديم يتوقع `audio_id` سيجد `entity_id`.
4. **`segments()` alias عمرها 31 ساعة ولم تُستدعَ قط**، وأُزيلت عام 2026-02-09. لا توجد اليوم علاقة `segments` في `Audio`، و`AudioSegment` حُذف في 2026-10-13.
5. **مخطط `audios` يحوي ثلاث أعمدة FK ميتة:** `series_id`, `book_id`, `language_id` (كلها nullable/nullOnDelete) لا تقرأها أي method في `Audio`؛ وكل استخدامات `language_id/book_id` في `app/` تخص `Version`/`Manuscript`/`ContentNode` لا جدول `audios`؛ و`publisher` لا عمود له أصلاً ويُوصل عبر `versions.publisher_id` فقط.
6. **ازدواج مسار السلسلة:** `series()` موروثة عبر `seriables`، وفي الوقت نفسه `audios.series_id` عمود FK غير مستخدم — تعارض بنيوي يجب حسمه في A7.
7. **`Video` لا يعرف `audio_id`:** العمود موجود في الجدول لكنه غائب من `$fillable` ومن أي علاقة؛ فهو عمود «معلّق» لا وظيفة له في الكود الحالي.

## 6. الفجوات ومخاطر التحقق

- لا اختبار يغطي سلوك `videos.audio_id` عند حذف/forceDelete Audio؛ الاستنتاج من DDL + SoftDeletes فقط.
- `git log -S` يثبت غياب النص في تاريخ `app/Models/Audio.php`، لكنه لا يثبت غياب علاقة ديناميكية عبر `__call`/trait خارجي؛ فُحصت traits المستخدمة (`HybridRelations` تاريخياً، `HasPolymorphicRelations` حالياً) ولا `videos()` فيها.
- `AudioSegment` كان على اتصال Mongo؛ «الحذف» هنا يعني حذف الصنف لا حذف collection (`audio_segments` قد تبقى بياناتها).
- `docs/كشف-Audio/relations.csv` يوثّق 26 صفاً؛ الأعمدة السبعة المطلوبة كلها مملوءة، والدليل إمّا `path:line` أو `blob:line` أو أمر git.

## 7. الملفات

- `docs/كشف-Audio/relations.csv` — 26 صفاً.
- `docs/كشف-Audio/agents/A4/report.md` — هذا التقرير.
- المستخرجات المؤقتة للقراءة فقط: `/tmp/opencode/a4/Audio-*.php`, `/tmp/opencode/a4/Video-*.php`.

# تقرير الوكيل F3 — البوليمورفيا ورسم العلاقات

> **التاريخ:** 2026-12-01 · **الحالة:** مكتمل
> **الملفات المُنتَجة:** `docs/المصفوفة-العائلية/polymorphic.csv` · `docs/المصفوفة-العائلية/relation-graph.md` · هذا التقرير.
> **لم يُحذف ولم يُعدَّل أي ملف قائم** (لا كشوف، لا كود، لا مستودعات).

---

## 1. الأرقام

| البند | العدد | الدليل |
|---|---:|---|
| قيم `morphMap` | **21** | `app/Providers/AppServiceProvider.php:166-191` |
| صفوف `polymorphic.csv` | **21** | كل قيمة = صف |
| خلايا العلاقات (21 × 6) | **126** | `content_nodes` + `knowledge_links` + `versions` + `comments` + `activities` + `deletions` |
| خلايا فارغة | **0** | — |
| قيم مستخدمة فعلياً كنوع | **6** | `book, manuscript, audio, video, content_node, matn_node` |
| قيم غير مستخدمة كقيمة | **14** | `tag, category, activity, comment, note, deletion, collection, series, author, booker, publisher, topic, shelf, version` |
| `quran_ayah` | **مسموحة غير مستخدمة** | مقيّدة في `knowledge_links`، ولا كاتب كود |
| **المجموع** | **6 + 14 + 1 = 21** | — |

### 1.1 توزيع القيود

| الجدول | `معلن` (داخل CHECK) | `غائب` (خارج CHECK) | `مظلَّل` (بلا CHECK) |
|---|---:|---:|---:|
| `content_nodes` | **4**: book/manuscript/audio/video | **17** | — |
| `knowledge_links` | **7**: الأربعة + content_node/quran_ayah/matn_node | **14** | — |
| `versions` | **4**: book/manuscript/audio/video | **17** | — |
| `comments` | — | — | **21** |
| `activities` | — | — | **21** |
| `deletions` | — | — | **21** |
| **المجموع** | **15** | **48** | **63** |

`[حقيقة]` القيود `CHECK` تُنشأ على `pgsql` فقط (`000030:84-92`، `000046:51-53`، `000024:57-59`)؛ على SQLite (بيئة الاختبار) لا حصر. لذلك `مظلَّل` في هذا الملف تعني: **النوع مقبول ضمنياً بلا قيد حاصر**، وليست بمعنى «مظلَّل بعضو آخر» في `family-matrix.csv`.

`[استنتاج]` لا يوجد أي جدول يقبل الـ21 قيمة؛ أوسعها `knowledge_links` بـ7. أي توحيد مستقبلي يحتاج توسيع ثلاثة قيود مختلفة، لا قيمة واحدة.

---

## 2. القيم المستخدمة / غير المستخدمة

### 2.1 الست المستخدمة

| القيمة | كيف تُكتب | الدليل |
|---|---|---|
| `book` | `getMorphClass()` في المراقب/الخدمات + factories | `EntityAuditObserver.php:74,86`؛ `ContentNodeFactory:27` |
| `manuscript` | نفسه + `ContentNodeFactory:76` | `Manuscript.php:35`؛ `ContentNodeFactory:76` |
| `audio` | نفسه + `ContentNodeFactory:91` | `Audio.php:25`؛ `ContentNodeFactory:91` |
| `video` | نفسه + `ContentNodeFactory:109` | `Video.php:18`؛ `ContentNodeFactory:109` |
| `content_node` | مصنع `KnowledgeLink` + `EntityResolver` | `KnowledgeLinkFactory:16`；`EntityResolver:24` |
| `matn_node` | `KnowledgeLinkSeeder` عبر `getMorphClass()` | `KnowledgeLinkSeeder:64-67` |

### 2.2 غير المستخدمة كقيمة

- **أهداف علاقات فقط** (لا تُكتب كنوع): `tag`, `category`, `collection`, `series`, `author`, `booker`.
- **مكتوبة دائماً بنوع الكيان لا بنوعها** (`activity`, `comment`, `note`, `deletion`, `version`): السجل يحمل نوع الأصل لا نوع السجل نفسه (`EntityAuditObserver:71-76`، `CommentController:34-38`، `MediaManagerService:131`).
- **مسجّلة في morphMap فقط**: `publisher`, `topic`, `shelf` (علاقاتها FK/`belongsToMany`، لا morph).
- **مسموحة بلا كاتب**: `quran_ayah` (`000046:52-53`؛ `KnowledgeLinkFactory:16` لا تضمها).

`[استنتاج]` 15 قيمة من 21 هي «تسجيل بلا كتابة»؛ وجودها في morphMap لا يعني أنها مستخدمة.

---

## 3. العلاقات المباشرة

| المسار | FK | عكسي | حالة الكود |
|---|---|---|---|
| **Book → Manuscript** | `manuscripts.book_id` nullable `SET NULL` | لا | العمود في `$fillable`، لكن `Manuscript::book()` و`Book::manuscripts()` غائبتان |
| **Audio → Video** | `videos.audio_id` nullable `SET NULL` | لا | ليس في `$fillable`، ولا `Video::audio()`/`Audio::videos()`، و0/100 مستخدم |
| **Book → Audio** | `audios.book_id` nullable `SET NULL` | لا | عمود مخطط فقط |
| **Book → Video** | `videos.book_id` nullable `SET NULL` | لا | عمود مخطط فقط |

`[حقيقة]` الأربعة كلها `nullOnDelete`، ولا `cascade`/`restrict` في أي منها (`000021:28`، `000022:58`، `000023:65-66`).

`[استنتاج]` النمط المباشر كله «عمود يتيم»: قاعدة البيانات تحفظ السلامة المرجعية، لكن Eloquent لا يعرف العلاقة؛ الحذف الناعم لا يفرّغ العمود، والحذف القسري فقط يجعله `NULL`.

---

## 4. العلاقات الأفقية

| المجموعة | النوع | ملاحظة |
|---|---|---|
| `nodes` / `children` | `morphMany` → `ContentNode` | الطرف العكسي معلن (`ContentNode::entity/audio/video/book/manuscript`) |
| `versions` | `morphMany` → `Version` | الطرف العكسي معلن؛ `Manuscript` يتجاوزه بـ`hasMany` + FQCN |
| `tags` / `categories` / `collections` / `series` | `morphToMany` | morph name = `entity`؛ العكس غائب/معلّق/accessor |
| `authors` / `bookers` | `morphToMany` | morph name = `authorable` / `bookable`؛ العكس معلن في `Author`/`Booker` |
| `activities` / `comments` / `notes` / `deletions` | `morphMany` | morph name = `entity`؛ العكس معلن |
| `topics` | `belongsToMany` | `book_topic` للكتاب فقط |
| `publisher` / `language` / `shelf` | عبر `versions` | FKs في `versions` لا في الأصول |

`[حقيقة]` `audios.series_id` و`videos.series_id` FK مباشر يزدوج مع `seriables` (`000022:30`، `000023:30`).

---

## 5. سلوك الحذف

`[حقيقة]` الحذف الناعم:

1. يكتب `deleted_at` على الأصل (SoftDeletes في `Entity.php:31`).
2. يحذف `content_nodes` ناعماً عبر `Entity::deleting` (`Entity.php:72-78`).
3. **لا يمس** `manuscripts.book_id` ولا `videos.audio_id` ولا pivots ولا `versions`/`comments`/`activities`/`deletions`.

`[حقيقة]` الحذف القسري:

1. `nodes()->forceDelete()`.
2. FK `SET NULL` على `manuscripts.book_id` و`videos.audio_id` و`audios/videos.book_id` و`versions.publisher/language/shelf`.
3. الجداول الوسيطة وسجلات morph **بلا FK إلى الكيان**، فتبقى صفوف يتيمة.

---

## 6. أهم 5 نتائج

1. **`Book → Manuscript` ميت في الاتجاهين:** عمود + FK + `$fillable`، بلا `Manuscript::book()` وبلا `Book::manuscripts()`، و0 كاتب. (`000021:28,93`؛ `Manuscript.php:35`؛ `Manuscript/relations.csv:2-3`)
2. **`Audio → Video` ميت في الاتجاهين:** `videos.audio_id` + فهرس، ليس في `$fillable`، لا علاقة، و0/100 صف. (`000023:65,87`؛ `Video.php:22-37`؛ `Video/schema.md §4`)
3. **`Book → Audio/Video` نفس النمط:** `audios.book_id` و`videos.book_id` عمودان فقط بلا علاقة. (`000022:58`؛ `000023:66`)
4. **عدم تطابق قوائم morph:** `content_nodes`/`versions` = 4، `knowledge_links` = 7، والبقية بلا قيد؛ 21 alias لكن 6 فقط تُكتب، و15 تسجيل بلا كتابة (منها `quran_ayah`). (`000030:89`؛ `000024:58`؛ `000046:52-53`؛ `AppServiceProvider:166-191`)
5. **الحذف ينظّف العقد فقط:** pivots و`versions`/`comments`/`activities`/`deletions` بلا FK إلى الكيان، فتبقى يتيمة بعد الحذف القسري؛ والحذف الناعم يترك `book_id`/`audio_id` مشيرين إلى صف محذوف ناعماً. (`Entity.php:72-78`؛ `000028-000031`؛ `000034/000036/000037`)

---

## 7. تعارضات مرفوعة (لا تُحسم بالترجيح)

| # | التعارض | الدليل |
|---:|---|---|
| 7.1 | `Manuscript::versions()` يفلتر `versionable_type = self::class` (FQCN)، بينما morphMap/الباذر يكتبان `manuscript` | `Manuscript.php:231-235`؛ `AppServiceProvider:170`؛ `Manuscript/schema.md §10.8` |
| 7.2 | `EntityManagerService` يكتب `get_class($entity)` (FQCN) في `entity_type`، و`EntityAuditObserver` يكتب alias | `EntityManagerService.php:62-66,90-95`؛ `EntityAuditObserver.php:74,86` |
| 7.3 | `Tag::entities()` معلّق، فلا عكس فعّال لـ`taggables` | `Tag.php:154-157` |
| 7.4 | `audios.series_id`/`videos.series_id` FK مباشر يزدوج مع `seriables` | `000022:30`；`000023:30`；`HasPolymorphicRelations:100-104` |

---

## 8. الأدلة (≥3)

1. **morphMap:** `app/Providers/AppServiceProvider.php:166-191` — 21 قيمة مسجّلة.
2. **قيد `content_nodes`:** `database/migrations/2026_01_01_000030_create_content_nodes_table.php:28,89` — `entity_type` + `CHECK` رباعي.
3. **قيد `knowledge_links`:** `database/migrations/2026_01_01_000046_create_knowledge_links_table.php:52-53` — سبعة أنواع.
4. **قيد `versions`:** `database/migrations/2026_01_01_000024_create_versions_table.php:20-21,58` — `versionable` + `CHECK` رباعي.
5. **جداول بلا CHECK:** `000034:19`، `000036:20`، `000037:19` — `entity_type` بلا حصر.
6. **Book → Manuscript:** `000021:28,93`؛ `app/Models/Manuscript.php:35`؛ `Manuscript/relations.csv:2-3` (غياب العلاقة في الاتجاهين).
7. **Audio → Video:** `000023:65,87`؛ `app/Models/Video.php:22-37`؛ `Video/relations.csv:2`؛ `Audio/relations.csv:27`.
8. **العلاقات الأفقية:** `app/Traits/HasPolymorphicRelations.php:27-104,255-258`؛ `app/Models/Entity.php:74-85`.
9. **الحذف:** `app/Models/Entity.php:31,72-78`؛ غياب FKs في `000028-000031` و`000034/000036/000037`.
10. **`Manuscript::versions()`:** `app/Models/Manuscript.php:231-235` مقابل `AppServiceProvider:170`.

---

## 9. الحدود

- لم يُحلَّل أي نموذج كاملاً؛ فقط العلاقات وأعمدة الربط.
- لم تُعدَّل الكشوف أو الكود أو المستودعات.
- `polymorphic.csv` يحكم على قيود المخطط؛ على SQLite لا تُطبَّق قيود `CHECK`، فالقيم «الغائبة» قد تمرّ في الاختبارات.
- أعداد الصفوف الحيّة (0/100) منقولة من `Video/schema.md §4.4` ولم تُعَد الاستعلامات.

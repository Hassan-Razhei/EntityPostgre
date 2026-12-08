# مخطط `content_nodes` و`content_chunks` وتوابعهما — الوكيل N3

> **النطاق:** جدول `content_nodes`، جدول `content_chunks`، والجداول المرتبطة: `node_revisions`، `node_redirects`، `knowledge_links`، `block_lineage`، `studio_locks`، `pending_tree_operations`.
> **مشروع العمل:** `/home/z/Documents/0-project/EntityAdapter` عند `HEAD = 7c5155b` (2026-12-08)، ونسخة الأساس للمهمة `ad3b54e`.
> **التاريخ:** المستودع `postgre` (المراجع `EntityAuth`/`EntityRefactor`/`EntityAISDK` ثم `EntityAdapter`).
> **قاعدة الدليل:** كل ادعاء حالي بـ`path:line` داخل لقطة `7c5155b` أو بـ`migration:line`، مع لقطة قراءة فقط من قاعدة `entity_adapter` بتاريخ 2026-12-09 للتحقق من `pg_constraint`/`pg_indexes`/`pg_trigger` وعدد الصفوف. لم يُعدَّل أي ملف كود أو ترحيل.
> **اختصارات الترحيل:** `000030` = `2026_01_01_000030_create_content_nodes_table.php`، `000000` = `2026_12_03_000000_add_content_node_tree_triggers.php`، `000001` = `2026_12_03_000001_replace_move_content_node_function.php`، `000002` = `2026_12_03_000002_backfill_and_enforce_content_node_path.php`، `215717` = `2026_12_02_215717_add_content_and_matn_node_type_check_constraints.php`، `chunks` = `2026_11_26_220215_create_content_chunks_table.php`.

---

## 0. ملخص تنفيذي

| البند | النتيجة | الدليل |
|---|---|---|
| عدد أعمدة `content_nodes` | **31 عموداً** (بلا أي عمود جديد في `650a58f`) | `000030:26-64,77` + `information_schema.columns` |
| إضافة `650a58f` | **صفر أعمدة**؛ 4 مفاتيح `fillable` و4 `casts` فقط | `git show 650a58f -- app/Models/ContentNode.php` |
| `entity_type` | `varchar(50) NOT NULL` + `CHECK` بأربع قيم: `book,manuscript,audio,video` | `000030:28,89` |
| `parent_id` | `uuid NULL` + FK ذاتي **`DEFERRABLE INITIALLY DEFERRED`** | `000030:80-84` |
| `path` | **`LTREE NOT NULL`** على PostgreSQL بعد التعبئة، و`text NULL` خارجه | `000030:31-33,77` + `000002:105` |
| `path` مكتوب فعلياً؟ | **نعم: 32 من 32 صفاً** في لقطة 2026-12-09 | `select count(path)` |
| القيود | **15 قيداً، كلها `convalidated=true`** | `pg_constraint` |
| الفهارس | **13 فهراساً** بأسمائها (القسم 3.2)، منها تكرار `canonical_urn` | `pg_indexes` |
| `move_content_node()` | **مستدعاة إنتاجياً** من `BookContentService::updateOrder`؛ و7 استدعاءات مباشرة في الاختبارات | `app/Services/BookContentService.php:118-121` |
| محفّزات الشجرة | 4 محفّزات + محفّز الحذف الناعم | `000000:64,88,115,138` + `000048:188-192` |
| `content_json` | الشكلان مقبولان: مصفوفة كتل TipTap أو وثيقة `doc`؛ لا تطبيع مخترع | `000030:53` + `ContentNode.php:86-94` |

---

## 1. أعمدة `content_nodes` النهائية (31)

الملف الحالي: `database/migrations/2026_01_01_000030_create_content_nodes_table.php`، مع ترحيل لاحق (`000002`) يعبّئ `path` ويفرض `NOT NULL` وقيود العمق (`000002:105-107`).

| # | العمود | النوع (PostgreSQL) | Null | Default | FK / CHECK / فهرس | أول ظهور | السطر |
|---:|---|---|---|---|---|---|---|
| 1 | `id` | `uuid` | لا | — | **PK** `content_nodes_pkey` | `5563536` | `:26` |
| 2 | `canonical_urn` | `varchar(255)` | نعم | — | **UNIQUE** `content_nodes_canonical_urn_unique` + فهرس عادي `idx_content_nodes_canonical_urn` (تكرار مرشح للحذف) | `310b7de` | `:27` |
| 3 | `entity_type` | `varchar(50)` | لا | — | `chk_entity_type` + `idx_content_nodes_entity` + `idx_content_nodes_type` | `5563536` (كان `uuidMorphs`) | `:28` |
| 4 | `entity_id` | `uuid` | لا | — | `idx_content_nodes_entity`؛ **بلا FK** (بوليمورفي) | `5563536` | `:29` |
| 5 | `parent_id` | `uuid` | نعم | — | **FK ذاتي DEFERRABLE** `content_nodes_parent_id_fkey` + `idx_content_nodes_parent` | `5563536` | `:30` |
| 6 | `depth` | `integer` | لا | `0` | `idx_content_nodes_depth` + `chk_content_nodes_path_depth` + `chk_content_nodes_depth_non_negative` | `310b7de` | `:34` |
| 7 | `is_leaf` | `boolean` | لا | `false` | — (يكتبه محفّز الإدراج/النقل) | `310b7de` | `:35` |
| 8 | `type` | `varchar(50)` | لا | — | `chk_content_node_type` + `chk_book_no_page_row` + `chk_no_section_row` + `idx_content_nodes_type` | `5563536` | `:36` |
| 9 | `title` | `varchar(500)` | لا | — | — | `5563536` | `:37` |
| 10 | `slug` | `varchar(255)` | لا | — | — (فهرس `entity_slug` القديم حُذف) | `5563536` | `:38` |
| 11 | `order` | `integer` | لا | `0` | ضمن `idx_content_nodes_parent` | `5563536` | `:39` |
| 12 | `folio_number` | `integer` | نعم | — | `chk_folio_number (>0)` + فهرس جزئي `idx_content_nodes_folio` | `310b7de` | `:40` |
| 13 | `folio_side` | `varchar(5)` | نعم | — | `chk_folio_side (a,b,recto,verso)` + الفهرس الجزئي نفسه | `310b7de` | `:41` |
| 14 | `page_number` | `integer` | نعم | — | `chk_page_number (>0)` | `310b7de` | `:42` |
| 15 | `start_ms` | `bigint` | نعم | — | `chk_time_range` + فهرس جزئي `idx_content_nodes_time` | `310b7de` | `:43` |
| 16 | `end_ms` | `bigint` | نعم | — | `chk_time_range` | `310b7de` | `:44` |
| 17 | `word_count` | `integer` | لا | `0` | — | `310b7de` | `:45` |
| 18 | `char_count` | `integer` | لا | `0` | — | `310b7de` | `:46` |
| 19 | `reading_time_minutes` | `numeric(5,1)` | لا | `0` | — | `310b7de` | `:47` |
| 20 | `content_hash` | `char(64)` | نعم | — | فهرس `idx_content_nodes_hash` | `310b7de` | `:50` |
| 21 | `content_html` | `text` | نعم | — | — | `5563536` | `:51` |
| 22 | `plain_text` | `text` | نعم | — | — | `5563536` | `:52` |
| 23 | `content_json` | `jsonb` | نعم | — | **GIN** `idx_content_nodes_json_gin` | `5563536` | `:53` |
| 24 | `metadata` | `jsonb` | لا | `'{}'` | **GIN** `idx_content_nodes_metadata_gin` | `5563536` (كان nullable بلا default) | `:56` |
| 25 | `transcription_status` | `varchar(30)` | لا | `'draft'` | `chk_transcription_status` (5 قيم) | `310b7de` | `:57` |
| 26 | `is_manually_edited` | `boolean` | لا | `false` | — | `310b7de` | `:58` |
| 27 | `last_editor_id` | `uuid` | نعم | — | **FK → `users.id`** `content_nodes_last_editor_id_foreign` `nullOnDelete` | `310b7de` | `:59` |
| 28 | `created_at` | `timestamptz(6)` | لا | `CURRENT_TIMESTAMP` | — | `5563536` | `:62` |
| 29 | `updated_at` | `timestamptz(6)` | لا | `CURRENT_TIMESTAMP` | — (لا محفّز تحديث تلقائي) | `5563536` | `:63` |
| 30 | `deleted_at` | `timestamptz(6)` | نعم | — | SoftDeletes + محفّز `trg_sync_content_node_soft_delete` | `5563536` | `:64` |
| 31 | `path` | **`ltree` على PostgreSQL، `text` خارجه** | **لا على PostgreSQL** (بعد `000002:105`)، نعم خارجه | — | **GiST** `idx_content_nodes_path_gist` + `chk_content_nodes_path_depth` + `chk_content_nodes_depth_non_negative` | `310b7de` | `:31-33,77` + `000002:105-107` |

> **تحقّق حيّ:** `select count(*) from information_schema.columns where table_name='content_nodes'` = **31**؛ و`path` نوعه `USER-DEFINED` (أي `ltree` من ملحق `ltree 1.3` المثبّت)، و`is_nullable='NO'`.
> **`650a58f`:** لم يضف أي عمود. أضاف إلى `$fillable` أربعة مفاتيح هي `word_count`, `char_count`, `reading_time_minutes`, `content_hash` (`ContentNode.php:58-61`)، وإلى `$casts` أربعة هي `word_count`, `char_count`, `reading_time_minutes`, `is_manually_edited` (`ContentNode.php:88-93`). هذا مطابق لطلب «+4 fillable/casts فقط».

---

## 2. تطوّر المخطط تاريخياً (أول ظهور وتغيّرات)

| النسخة | commit | الحالة |
|---|---|---|
| `5563536` (2026-10-04) | «نسخة عند آخر تعديل في entity-postgres ك أساس جديد» | **16 عموداً** أولياً |
| `310b7de` (2026-11-29) | «تحديث مايجريشنات قاعدة البيانات وفق استدراكات المخطط» | إعادة بناء إلى **31 عموداً** على PostgreSQL |
| `13a379e` (2026-11-29) | «تطبيق البنود السبعة كمايجريشنات وتثبيت حسم تعارضات content_nodes» | إضافة قيدَي `chk_book_no_page_row` و`chk_no_section_row` |
| `7b15979` (2026-12-03) | «توحيد أنواع العقد وفرض قيود الأنواع» | إضافة `chk_content_node_type` و`chk_matn_node_type` بصيغة `NOT VALID` ثم `VALIDATE` (`215717:21-39`) |
| `320a0b9` (2026-12-03) | «تحصين الشجرة الهرمية وتثبيت path/depth/is_leaf» | محفّزات الشجرة (`000000`)، إعادة تعريف `move_content_node` (`000001`)، تعبئة `path` وإلزامه وقيود العمق (`000002`) |
| `650a58f` (2026-12-07) | «تنفيذ حفظ آمن ومراجعات موقعة للعقد» | **صفر أعمدة جديدة**؛ +4 `fillable` و+4 `casts`، وإدخال `NodeRevisionService` |
| `7c5155b` (2026-12-08) | HEAD الحالي | تحديث وثائق الجلسة فقط |

**نسخة `5563536` (16 عموداً):** `id` · `entity_type` · `entity_id` (عبر `uuidMorphs('entity')`) · `parent_id` · `type` · `title` · `slug` · `order` · `content_html` · `plain_text` · `content_json` · `metadata` · `versions` · `created_at` · `updated_at` · `deleted_at`.

**`310b7de`:** أضاف 16 عموداً (`canonical_urn`, `depth`, `is_leaf`, `folio_number`, `folio_side`, `page_number`, `start_ms`, `end_ms`, `word_count`, `char_count`, `reading_time_minutes`, `content_hash`, `transcription_status`, `is_manually_edited`, `last_editor_id`, `path`)، وحذف `versions` (jsonb) لصالح `node_revisions`، وغيَّر `metadata` إلى `NOT NULL DEFAULT '{}'`، و`parent_id` إلى `DEFERRABLE INITIALLY DEFERRED`، وأعاد بناء الفهارس.

**`320a0b9`:** لم يغيّر عدد الأعمدة، لكنه غيّر عقد `path` من «عمود نائم يقبل NULL» إلى «مسار مشتق إلزامي»: محفّز `BEFORE INSERT` يحسبه، وترحيل `000002` يعبّئه ثم يفرض `NOT NULL` و`depth = nlevel(path)-1` و`depth >= 0`.

---

## 3. القيود والفهارس والمحفّزات الفعلية

### 3.1 القيود (`pg_constraint` حيّ — كلها `convalidated = true`)

| القيد | النوع | التعريف الفعلي / المصدر |
|---|---|---|
| `content_nodes_pkey` | PK | `PRIMARY KEY (id)` — `000030:26` |
| `content_nodes_canonical_urn_unique` | UNIQUE | `UNIQUE (canonical_urn)` — `000030:27` |
| `content_nodes_last_editor_id_foreign` | FK | `FOREIGN KEY (last_editor_id) REFERENCES users(id) ON DELETE SET NULL` — `000030:59` |
| `content_nodes_parent_id_fkey` | FK | `FOREIGN KEY (parent_id) REFERENCES content_nodes(id) DEFERRABLE INITIALLY DEFERRED` — `000030:80-84` |
| `chk_entity_type` | CHECK | `entity_type IN ('book','manuscript','audio','video')` — `000030:89` |
| `chk_folio_number` | CHECK | `folio_number IS NULL OR folio_number > 0` — `000030:85` |
| `chk_page_number` | CHECK | `page_number IS NULL OR page_number > 0` — `000030:86` |
| `chk_folio_side` | CHECK | `folio_side IS NULL OR folio_side IN ('a','b','recto','verso')` — `000030:87` |
| `chk_time_range` | CHECK | `start_ms IS NULL OR end_ms IS NULL OR start_ms <= end_ms` — `000030:88` |
| `chk_book_no_page_row` | CHECK | `NOT (entity_type='book' AND type='page')` — `000030:90` |
| `chk_no_section_row` | CHECK | `type NOT IN ('section','qism')` — `000030:91` |
| `chk_transcription_status` | CHECK | `transcription_status IN ('draft','in_progress','transcribed','verified','published')` — `000030:92` |
| `chk_content_node_type` | CHECK | مصفوفة الأصل/النوع: `book` = 5 (`sub-book`,`volume`,`part`,`bab`,`chapter`)، `manuscript` = 2 (`folio`,`page`)، `audio` = 1 (`segment`)، `video` = 2 (`segment`,`scene`) — `215717:21-29` |
| `chk_content_nodes_path_depth` | CHECK | `depth = nlevel(path) - 1` — `000002:106` |
| `chk_content_nodes_depth_non_negative` | CHECK | `depth >= 0` — `000002:107` |

> **المجموع:** 15 قيداً = 11 CHECK + PK + UNIQUE + 2 FK. تحقّق `pg_constraint` أعطى `convalidated=true` لها جميعاً.
> **`NOT VALID` ثم `VALIDATE`:** `chk_content_node_type` أُضيف `NOT VALID` (`215717:28`) ثم `VALIDATE CONSTRAINT` (`215717:38`). نجح التحقق لأن الجدول كان فارغاً وقت الترحيل وفق قرار **D13** (لا إعادة بذر بلا موافقة؛ قياس 2026-12-01: `content_nodes=0` في `docs/العائلة-الخماسية/README.md:34`). القيد نفسه على `matn_nodes` اسمه `chk_matn_node_type` بخمس قيم (`sub-book`,`bab`,`fasl`,`matn_sentence`,`matn_bayt`) — `215717:31-36,39` — وليس على `content_nodes`.
> **`entity_id` بلا FK** لكونه طرفاً بوليمورفياً؛ لا يوجد قيد تكامل مرجعي يضمن وجود الأصل.
> **ملاحظة D13 الإضافية:** `VALIDATE` لا يفحص إلا الصفوف الموجودة؛ لذلك نجاحه لا يعني أن كل بيانات لاحقة ستكون صحيحة، بل يمنع المخالف مستقبلاً. اللقطة الحالية (32 صفاً) كلها مطابقة للمصفوفة.

### 3.2 الفهارس الفعلية (13)

| # | الفهرس | النوع/الأعمدة | المصدر |
|---:|---|---|---|
| 1 | `content_nodes_pkey` | btree فريد `(id)` | `000030:26` |
| 2 | `content_nodes_canonical_urn_unique` | btree فريد `(canonical_urn)` | `000030:27` |
| 3 | `idx_content_nodes_canonical_urn` | btree عادي `(canonical_urn)` — **تكرار زائد** للفهرس الفريد | `000030:71` |
| 4 | `idx_content_nodes_depth` | btree `(depth)` | `000030:69` |
| 5 | `idx_content_nodes_entity` | btree `(entity_type, entity_id)` | `000030:67` |
| 6 | `idx_content_nodes_folio` | btree جزئي `(entity_id, folio_number, folio_side) WHERE folio_number IS NOT NULL` | `000030:95` |
| 7 | `idx_content_nodes_hash` | btree `(content_hash)` | `000030:70` |
| 8 | `idx_content_nodes_json_gin` | GIN `(content_json)` | `000030:96` |
| 9 | `idx_content_nodes_metadata_gin` | GIN `(metadata)` | `000030:97` |
| 10 | `idx_content_nodes_parent` | btree `(parent_id, order)` | `000030:68` |
| 11 | `idx_content_nodes_path_gist` | GiST `(path)` | `000030:93` |
| 12 | `idx_content_nodes_time` | btree جزئي `(entity_id, start_ms) WHERE start_ms IS NOT NULL` | `000030:94` |
| 13 | `idx_content_nodes_type` | btree `(entity_type, type)` | `000030:72` |

> **دين مرشح للحذف (لا يُحذف الآن):** `canonical_urn` يحمل فهرسين: فريد `content_nodes_canonical_urn_unique` وعادياً `idx_content_nodes_canonical_urn`. العادي زائد عن الحاجة لأن الفريد يخدم نفس الاستعلامات؛ يُترك كما هو حتى قرار صريح. هذا هو التكرار الوحيد بين الفهارس الـ13.
> **اعتماد خارجي:** `ADD COLUMN path LTREE` (`000030:77`) يفترض وجود امتداد `ltree` مسبقاً؛ لا يوجد `CREATE EXTENSION ltree` في `database/` أو `app/` أو `config/`. الامتداد مثبّت في قاعدة العمل (`ltree 1.3`) لكن الترحيل سيفشل على قاعدة جديدة غير مهيّأة. (بالمقابل يضمن ترحيل الـpgvector الامتداد عبر `Schema::ensureVectorExtensionExists()` في `chunks:12-14`.)

### 3.3 المحفّزات (`pg_trigger` حيّ)

| المحفّز | الجدول/الحدث | الوظيفة | المصدر |
|---|---|---|---|
| `trg_content_node_before_write` | `BEFORE INSERT` | `fn_content_node_before_write()` — يحسب `path` و`depth` من `parent_id` ويضبط `is_leaf=true`، ويرفض الأب غير الموجود أو ذا `path` فارغ | `000000:23-58,64-67` |
| `trg_content_node_mark_parent_non_leaf` | `AFTER INSERT` | `fn_content_node_mark_parent_non_leaf()` — يجعل الأب `is_leaf=false` | `000000:70-82,88-91` |
| `trg_content_node_refresh_parent_leaf` | `AFTER DELETE` | `fn_content_node_refresh_parent_leaf()` — يعيد حساب `is_leaf` للأب بعد الحذف الفيزيائي | `000000:94-108,115-118` |
| `trg_content_node_parent_id_guard` | `BEFORE UPDATE OF parent_id` | `fn_content_node_parent_id_guard()` — يرفض تغيير `parent_id` خارج علم `entity.tree_move_in_progress='on'` | `000000:121-132,138-141` |
| `trg_sync_content_node_soft_delete` | `AFTER UPDATE OF deleted_at` (عند التغيّر) | `fn_sync_content_node_soft_delete()` — تتالي الحذف/الاستعادة عبر `path`، أو إدراج في `pending_tree_operations` فوق 500 سليل | `000048:117-193`, خاصة `:188-192` |

---

## 4. `entity_type` وأنواع العقد

### 4.1 `entity_type` مقابل `morphMap`

| المصدر | القيم |
|---|---|
| `chk_entity_type` | `book`, `manuscript`, `audio`, `video` (`000030:89`) |
| `App\Enums\EntityType` | `book`, `audio`, `video`, `manuscript` (مطابق تماماً) |
| `Relation::morphMap()` (`app/Providers/AppServiceProvider.php:166-191`) | 21 اسماً: `book, video, audio, manuscript, tag, category, activity, comment, note, deletion, collection, series, author, booker, publisher, topic, shelf, version, content_node, matn_node, quran_ayah` |

**النتيجة:** `chk_entity_type` = **مجموعة فرعية من 4** من morphMap. الـmorphMap أوسع (21 نوعاً) لأنه يخدم علاقات أخرى (`knowledge_links`, `versions`, …)، لكن `content_nodes.entity_type` لا يقبل إلا الأنواع الأربعة. مطبِّع النموذج يحوّل اسم الصنف الكامل إلى alias قبل الكتابة:

```php
// app/Models/ContentNode.php:102-107
$aliases = array_flip(Relation::morphMap());
$this->attributes['entity_type'] = $aliases[$value] ?? $value;
```

**فجوة عملية:** تمرير alias مثل `tag` أو `content_node` (موجود في morphMap) يمر من المطبِّع ثم يرفضه CHECK بقاعدة البيانات. القيد هو الحاكم الفعلي، لا morphMap.

**لقطة 2026-12-09:** 32 صفاً موزّعة على 6 أصول: `book` = 31 (7 `sub-book` + 10 `part` + 14 `chapter`) و`audio` = 1 (`segment`). لا صفوف `manuscript` أو `video` حالياً.

### 4.2 أنواع الصفوف مقابل أنواع المحرر (JSONB)

- **أنواع الصفوف** (`App\Enums\ContentNodeType`، 9 قيم): `sub-book, volume, part, bab, chapter, folio, page, segment, scene` (`app/Enums/ContentNodeType.php:12-20`). المصفوفة المسموحة لكل أصل: `book` 5 / `manuscript` 2 / `audio` 1 / `video` 2 (`ContentNodeType.php:29-51`)، وهي مطابقة حرفياً لـ`chk_content_node_type` (`215717:24-27`).
- **أنواع المحرر** (`App\Enums\EditorNodeType`، **18 نوعاً**): `section`, `qism`, `masalah`, `paragraph`, `page_break_anchor`, `quranic_verse`, `hadith`, `athar`, `heritage_poetry`, `scientific_footnote`, `blockquote`, `isnad_chain`, `segment_link`, `cross_entity_link`, `matn`, `sharh`, `hashiyah`, `taqrir` (`app/Enums/EditorNodeType.php:13-30`). هذه تعيش **داخل `content_json` حصراً**، ولا تُستخدم قيماً لعمود `content_nodes.type` (`EditorNodeType.php:5-9`).
- **بالاسم:** `section` و`qism` ممنوعان صفاً بقيد `chk_no_section_row` (`000030:91`) وأيضاً خارج مصفوفة `chk_content_node_type`؛ `masalah` ممنوع صفاً لأنه ليس في مصفوفة `chk_content_node_type`؛ `page_break_anchor` يعيش في `content_json` فقط (وليس في `ContentNodeType`).
- **الأنواع الممنوعة صفاً:** `track`, `marker`, `shot` (وكذلك `masalah`, `section`) — يثبته اختبار `tests/Unit/Enums/ContentNodeTypeTest.php:41-43` عبر `ContentNodeType::tryFrom(...) === null`. وهي ليست ضمن `EditorNodeType` الـ18.
- **فصل التعدادين:** تقاطع قيم `ContentNodeType` و`EditorNodeType` = ∅، وهو مؤكَّد في `tests/Unit/Enums/ContentNodeTypeTest.php:45-50`.

---

## 5. `content_json`: الشكل والأعمدة المرتبطة

- العمود: `jsonb NULL` (`000030:53`)، بلا CHECK على الشكل، مع فهرس GIN.
- **الشكلان المقبولان، بلا تطبيع مخترع:**
  1. **مصفوفة كتل TipTap-like** (الشكل الغالب في البيانات الحالية):
     ```json
     [{"type":"paragraph","content":[{"type":"text","text":"..."}]}]
     ```
  2. **وثيقة `doc`** كما في الاختبار: `{"type":"doc","content":[...]}` (`tests/Feature/ContentNodes/ContentNodeArchitectureTest.php:36-46`).
  النموذج يقبل الشكلين لأن الـcast `'content_json' => 'array'` (`ContentNode.php:91`) مجرد `json_decode`، ولا يوجد تحويل قسري بينهما.
- **لقطة التوزيع (2026-12-09):** 31 صفاً `content_json` مصفوفة، وصف واحد `NULL`. أنواع الكتل: `paragraph` 74، `hadith` 5، `quranic_verse` 5، `blockquote` 5، `page_break_anchor` 5، `verse` 1. وجود `page_break_anchor` و`hadith` و`quranic_verse` دليل حي على استخدام `EditorNodeType` داخل JSONB.
- **الكتّاب/القرّاء:**
  - `BookContentService::addBlock()` يضيف كتلة `paragraph` إلى المصفوفة ويحفظ (`app/Services/BookContentService.php:61-87`).
  - accessors توافقية: `content_blocks` ↔ `content_json` (`ContentNode.php:329-337`)، و`json_content` (`:342-350`).
  - `section`/`qism`/`page_break_anchor` تعيش داخل `content_json` وفق تعليق الترحيل (`000030:14-19`)، لكن لا قيد يفرض ذلك.
- الأعمدة المرتبطة: `content_html` و`plain_text` (مشتقّان يدوياً عبر `strip_tags`، لا محفّز)، و`content_hash` (يكتبه `NodeSaveService` كـ`sha256` للنص المجرد عند الحفظ: `app/Services/Studio/NodeSaveService.php:78-89`؛ ويستخدمه مسار التقطيع لبصمة القطعة: `LegacyChunkStore.php:51`).

---

## 6. `content_chunks` — الملكية والتقطيع (RAG)

**الترحيل:** `database/migrations/2026_11_26_220215_create_content_chunks_table.php` (16 عموداً).

| العمود | النوع | Null | ملاحظات |
|---|---|---|---|
| `id` | `uuid` | لا | PK — `chunks:17` |
| `content_node_id` | `uuid` | لا | **FK → `content_nodes.id` ON DELETE CASCADE** — `chunks:18` |
| `entity_type` | `varchar` | لا | من `uuidMorphs('entity')` — مرآة نوع الأصل — `chunks:19` |
| `entity_id` | `uuid` | لا | من `uuidMorphs` — `chunks:19` |
| `chunk_index` | `integer` | لا | ترتيب القطعة داخل العقدة — `chunks:20` |
| `hierarchy_path` | `text` | نعم | نص حر (ليس `ltree`) يأتي من `metadata['hierarchy_path']` — `chunks:21` |
| `content` | `text` | لا | نص القطعة — `chunks:22` |
| `normalized_content` | `text` | لا | نص مطبَّع للبحث — `chunks:23` |
| `search_vector` | `tsvector` | نعم | GIN `content_chunks_search_vector_gin` — `chunks:24,33` |
| `embedding` | `vector(1536)` | نعم | HNSW `content_chunks_embedding_hnsw_idx` (`vector_cosine_ops`) — `chunks:25,37` |
| `estimated_tokens` | `integer` | لا | `0` — `chunks:26` |
| `embedding_model` | `varchar(100)` | نعم | — `chunks:27` |
| `content_hash` | `varchar(64)` | لا | فهرس عادي `content_chunks_content_hash_index` — `chunks:28` |
| `metadata` | `jsonb` | نعم | — `chunks:29` |
| `created_at` | `timestamp` | نعم | `timestamps()` بلا tz — `chunks:30` |
| `updated_at` | `timestamp` | نعم | `timestamps()` بلا tz — `chunks:30` |

**العلاقة والملكية:** الجدول مملوك لمسار RAG، وليس لطبقة `ContentNode`:

1. الربط: `config/entity-ai.php:47` يربط `chunk_store => App\Ai\Adapters\LegacyChunkStore::class`، والجدول `content_chunks` (`config/entity-ai.php:66`).
2. الكتابة: `LegacyChunkStore::upsertMany()` يحذف قطع المستند ثم يُدرج صفوفاً جديدة، ويكتب `search_vector` بـ`to_tsvector('simple', normalized_content)` (`app/Ai/Adapters/LegacyChunkStore.php:23-72`، خاصة `:62-67`).
3. التقطيع: يتم داخل حزمة `hassan-razhei/entity-ai` (`EntityAi\Rag\IndexingService`) التي يستدعيها `ArchiveIndexingService::indexNode()` (`app/Services/Ai/Rag/ArchiveIndexingService.php:33-44`)، عبر `IndexContentNodeJob`.
4. التنظيف: `ContentNodeObserver` يحذف القطع عند حذف العقدة (`app/Observers/ContentNodeObserver.php:32-40`)، بالإضافة إلى `ON DELETE CASCADE`.
5. القيد الفريد: `content_chunks_node_chunk_unique (content_node_id, chunk_index)` — `chunks:32`.

**حالة فعلية (لقطة 2026-12-09):** 45 صفاً، و`hierarchy_path` نصّي حر لا يعتمد على `content_nodes.path`. الجدول 16 عموداً و3 قيود (`pkey`, `unique`, `FK`) و6 فهارس، كلها `convalidated=true`.

---

## 7. الجداول التابعة: كاتب فعلي أم جدول بلا كاتب؟

| الجدول | الأعمدة | الربط | الكاتب | صفوف اللقطة | الحكم |
|---|---:|---|---|---:|---|
| `node_revisions` | 15 | `node_id` بلا FK (orphan ممكن)، `created_by` → users | `ContentNode::createVersion()` (`ContentNode.php:227-235`) يفوض إلى `NodeRevisionService::createMilestone()` (`NodeRevisionService.php:26`)؛ يستدعيه `UpdateContentNodeTool:89`، ويستدعي `NodeSaveService` الخدمة مباشرة (`NodeSaveService.php:94`) | **0** | **كاتب موجود، لا بيانات إنتاجية بعد** |
| `node_redirects` | 8 | `node_id` → content_nodes `CASCADE` | لا شيء خارج المصنع/الاختبار | **0** | **نموذج + مصنع بلا كاتب إنتاجي** |
| `knowledge_links` | 19 | URNs + `(source/target_type,id,anchor)`؛ `created_by`/`verified_by` → users | `KnowledgeLinkSeeder` فقط (`updateOrCreate`) | **280** | **بيانات بذور، بلا كاتب وقت تشغيل** |
| `block_lineage` | 7 | `(entity_type, entity_id)` نصي، بلا FK | المصنع/الاختبارات فقط + محفّزان (`trg_prevent_cyclic_block_lineage`, `trg_auto_reconcile_knowledge_links`) | **0** | **جدول بلا كاتب، محفّزاته جاهزة** |
| `studio_locks` | 5 | `node_id` PK بلا FK، **UNLOGGED** | `StudioLockService` (`app/Services/Studio/StudioLockService.php:15-160`): `acquire`/`heartbeat`/`release`/`assertHeld`/`cleanup`، عبر `StudioLockController` و`NodeSaveService`، وأمر `studio:cleanup-locks` | **0** | **جدول أقفال فعّال بلا FK، لا صفوف في اللقطة (الأقفال قصيرة العمر وتُحرَّر/تنتهي)** |
| `pending_tree_operations` | 11 | `root_path LTREE`، بلا FK | محفّز `fn_sync_content_node_soft_delete` فقط عند >500 سليل | **0** | **صندوق صادر بلا مستهلك من PHP** |

**تفاصيل حاسمة:**

- `node_revisions`: محفّز `trg_auto_version_node_revisions` (BEFORE INSERT) يعبّئ `version_number` إذا كانت `0/NULL` (`000022:47-65`). القيد `uq_node_version (node_id, version_number)`. لا FK على `node_id` ⇒ لا حذف تتابعي للمراجعات.
- `knowledge_links`: 280 صفاً موزّعة `book > matn_node` (160) و`book > book` (120)، مصدرها `database/seeders/KnowledgeLinkSeeder.php`؛ لا استدعاء إنتاجي في `app/` سوى النموذج.
- `studio_locks`: `ALTER TABLE ... SET UNLOGGED` (`000044:33`)؛ يوجد نموذج `App\Models\StudioLock` (`app/Models/StudioLock.php:17-43`، مفتاحه `node_id`، بلا timestamps)، وخدمة `StudioLockService` (`app/Services/Studio/StudioLockService.php:15-160`: `acquire`/`heartbeat`/`release`/`assertHeld`/`cleanup`)، ومتحكم `Api\StudioLockController` بثلاثة مسارات (`routes/web.php:119-121`)، وأمر `studio:cleanup-locks` (`app/Console/Commands/CleanupStudioLocks.php:15-38`). `NodeSaveService` يستدعي `assertHeld` داخل معاملة الحفظ (`app/Services/Studio/NodeSaveService.php:24,58`). الصفر في اللقطة طبيعي لأن الأقفال مؤقتة (TTL 45 ثانية) وتُحرَّر/تنتهي، وليس دليل غياب كاتب.
- `pending_tree_operations`: المحفّز يُدرج فقط إذا كان `NEW.path IS NOT NULL` وعدد الأسلاف > 500 (`000048:127-150`). بعد `000002` أصبح `path` غير فارغ، فالفرع **صار قابلاً للوصول عملياً** عند تجاوز العتبة، لكن الدالة `fn_process_pending_tree_operations_batch` (`000049:18-77`) **لا يستدعيها أي PHP** (`git grep` = لا نتائج). الصندوق ما زال بلا مستهلك مجدول.

---

## 8. تعارض/تظليل (shadowing) بين الأعمدة و`HasNodeMetadata`

سمة `HasNodeMetadata` تعرّف accessors/mutators لأسماء **هي نفسها أعمدة حقيقية**، وEloquent يقدّم الـaccessor على العمود:

| العمود الحقيقي | الـaccessor في السمة | النتيجة |
|---|---|---|
| `folio_number` | `get/setFolioNumberAttribute` (`HasNodeMetadata.php:101-109`) | القراءة/الكتابة تذهب إلى `metadata['folio_number']` |
| `page_number` | `get/setPageNumberAttribute` (`:129-137`) | تذهب إلى `metadata['page_number']` |
| `transcription_status` | `get/setTranscriptionStatusAttribute` (`:168-176`) | تذهب إلى `metadata` |

**تحديث `650a58f`:** حُذف من السمة accessors/mutators الخاصان بـ`is_manually_edited` و`last_editor_id` (كانا يظلّلان العمودين)، فانتفت هذه التظليلات. تبقى الثلاثة أعلاه.

**دليل حيّ (2026-12-09):** `page_number` العمود = 0 و`metadata ? 'page_number'` = 0؛ `transcription_status='draft'` = 32 (القيمة الافتراضية للعمود فقط) و`metadata ? 'transcription_status'` = 0؛ `folio_number` العمود = 0 و`metadata ? 'folio_number'` = 0؛ `last_editor_id` = 1. أي أن التظليل **كامن** لا يظهر في البيانات الحالية، لكن أي كتابة عبر Eloquent لهذه الأسماء ستذهب إلى `metadata` لا إلى العمود. هذا تظليل وظيفي لا خطأ SQL، ويجب حسمه في التصميم المثالي (إما إزالة الـmutators أو إزالة الأعمدة).

كذلك `$fillable` يحتوي 14 مفتاحاً بلا أعمدة (`content`, `content_blocks`, `json_content`, `last_updated`, `start_time`, `end_time`, `image_url`, `description`, `resource_url`, `book_id`, `manuscript_id`, `audio_id`, `video_id`, `duration`) لكنها جميعاً مغطاة بـmutators/accessors، فلا تفشل الكتابة.

---

## 9. أوامر التحقق

```bash
# عدد الأعمدة والقيود والفهارس الفعلية
psql -d entity_adapter -Atc "select count(*) from information_schema.columns where table_name='content_nodes';"   # 31
psql -d entity_adapter -Atc "select conname, contype, convalidated, pg_get_constraintdef(oid) from pg_constraint where conrelid='content_nodes'::regclass order by 1;"  # 15, convalidated=t
psql -d entity_adapter -Atc "select indexname from pg_indexes where tablename='content_nodes' order by 1;"  # 13

# حالة الشجرة الفعلية
psql -d entity_adapter -Atc "select count(*), count(path), count(parent_id), max(depth) from content_nodes;"

# المحفّزات
psql -d entity_adapter -Atc "select tgname from pg_trigger where tgrelid='content_nodes'::regclass and not tgisinternal order by 1;"

# هل تُستدعى الدالة من PHP؟
git grep -n "move_content_node" -- app routes tests database config
# app/Services/BookContentService.php:118-121 (إنتاجي) + 7 استدعاءات في الاختبارات

# الكتّاب
git grep -n "createVersion\|KnowledgeLink\|BlockLineage\|NodeRedirect\|studio_lock\|pending_tree" -- app database routes tests

# تاريخ المخطط
git --git-dir=/home/z/Documents/0-project/.git-refs/entity/postgre.git \
  diff 5563536 13a379e -- database/migrations/2026_01_01_000030_create_content_nodes_table.php
```

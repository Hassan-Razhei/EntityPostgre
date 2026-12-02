# مخطط `content_nodes` و`content_chunks` وتوابعهما — الوكيل N3

> **النطاق:** جدول `content_nodes`، جدول `content_chunks`، والجداول المرتبطة: `node_revisions`، `node_redirects`، `knowledge_links`، `block_lineage`، `studio_locks`، `pending_tree_operations`.
> **مشروع العمل:** `/home/z/Documents/0-project/EntityAdapter` عند `HEAD = 1d8e483` (2026-11-30).
> **التاريخ:** المستودع `postgre` (المراجع `EntityAuth`/`EntityRefactor`/`EntityAISDK` ثم `EntityAdapter`)، مع `hassan` (نموذج فقط) و`zaidd` (لا وجود لـ`ContentNode`).
> **قاعدة الدليل:** كل ادعاء حالي بـ`path:line` أو باستعلام `psql` فعلي على قاعدة `entity_adapter`، وكل ادعاء تاريخي بـ`commit`/`blob`.
> **حدود:** لا كشف لأصل/شقيق (`Book`/`Manuscript`/`Audio`/`Video`)؛ تُذكر أسماؤها عند الاقتضاء فقط. لم يُعدَّل أي ملف كود أو ترحيل.

---

## 0. ملخص تنفيذي

| البند | النتيجة | الدليل |
|---|---|---|
| عدد أعمدة `content_nodes` | **31 عموداً** | `2026_01_01_000030_create_content_nodes_table.php:26-64,77` + `information_schema.columns` |
| عدد أعمدة `content_chunks` | **16 عموداً** | `2026_11_26_220215_create_content_chunks_table.php:16-34` |
| `entity_type` | `varchar(50) NOT NULL` + `CHECK` بأربع قيم: `book,manuscript,audio,video` | `000030:28,89` |
| `parent_id` | `uuid NULL` + FK ذاتي **`DEFERRABLE INITIALLY DEFERRED`** | `000030:80-84` + `pg_constraint` |
| `path` | عمود **`LTREE`** على PostgreSQL (آخر عمود ترتيباً)، وفهرس GiST | `000030:77,93` |
| `move_content_node()` | معرّفة في SQL، **غير مستدعاة من أي PHP** | `git grep` (القسم 3.6 في `tree.md`) |
| `path` مكتوب فعلياً؟ | **لا**: 0 من 51 صفاً | `select count(path)` = 0 |
| `node_revisions` | كاتب موجود (`createVersion`) لكن الجدول فارغ (0 صف) | `app/Models/ContentNode.php:209-229` |
| `knowledge_links` | 280 صفاً من البذور فقط، بلا كاتب وقت تشغيل | `database/seeders/KnowledgeLinkSeeder.php` |
| `studio_locks`/`pending_tree_operations`/`node_redirects`/`block_lineage` | 0 صف، بلا كاتب إنتاجي (الأول بلا نموذج أصلاً) | استعلام العدّ + `git grep` |

---

## 1. أعمدة `content_nodes` النهائية (31)

الملف الحالي: `database/migrations/2026_01_01_000030_create_content_nodes_table.php`، وblob الحالي `dca023a` (مطابق لـ`HEAD`، ومصدره commit `13a379e` في `postgre`).

| # | العمود | النوع (PostgreSQL) | Null | Default | FK / CHECK / فهرس | أول ظهور | السطر |
|---:|---|---|---|---|---|---|---|
| 1 | `id` | `uuid` | لا | — | **PK** | `5563536` | `:26` |
| 2 | `canonical_urn` | `varchar(255)` | نعم | — | **UNIQUE** + فهرس عادي (تكرار) | `310b7de` | `:27` |
| 3 | `entity_type` | `varchar(50)` | لا | — | `chk_entity_type` + `idx_content_nodes_entity` + `idx_content_nodes_type` | `5563536` (كان `uuidMorphs`) | `:28` |
| 4 | `entity_id` | `uuid` | لا | — | `idx_content_nodes_entity`؛ **بلا FK** (بوليمورفي) | `5563536` | `:29` |
| 5 | `parent_id` | `uuid` | نعم | — | **FK ذاتي DEFERRABLE** + `idx_content_nodes_parent` | `5563536` | `:30` |
| 6 | `depth` | `integer` | لا | `0` | فهرس `idx_content_nodes_depth` | `310b7de` | `:34` |
| 7 | `is_leaf` | `boolean` | لا | `false` | — | `310b7de` | `:35` |
| 8 | `type` | `varchar(50)` | لا | — | `chk_book_no_page_row` + `chk_no_section_row` + `idx_content_nodes_type` | `5563536` | `:36` |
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
| 25 | `transcription_status` | `varchar(30)` | لا | `'draft'` | `chk_transcription_status (draft,in_progress,transcribed,verified,published)` | `310b7de` | `:57` |
| 26 | `is_manually_edited` | `boolean` | لا | `false` | — | `310b7de` | `:58` |
| 27 | `last_editor_id` | `uuid` | نعم | — | **FK → `users.id`** `nullOnDelete` | `310b7de` | `:59` |
| 28 | `created_at` | `timestamptz(6)` | لا | `CURRENT_TIMESTAMP` | — | `5563536` | `:62` |
| 29 | `updated_at` | `timestamptz(6)` | لا | `CURRENT_TIMESTAMP` | — (لا محفّز تحديث تلقائي) | `5563536` | `:63` |
| 30 | `deleted_at` | `timestamptz(6)` | نعم | — | SoftDeletes + محفّز `trg_sync_content_node_soft_delete` | `5563536` | `:64` |
| 31 | `path` | **`ltree`** | نعم | — | **GiST** `idx_content_nodes_path_gist`؛ يُضاف بـ`ALTER` فيأتي آخر الترتيب | `310b7de` | `:77` |

> تحقّق حيّ: `select count(*) from information_schema.columns where table_name='content_nodes'` = **31**؛ و`path` نوعه `USER-DEFINED` (أي `ltree` من ملحق `ltree 1.3` المثبّت).

---

## 2. تطوّر المخطط تاريخياً (أول ظهور وتغيّرات)

| النسخة | commit | blob | الحالة |
|---|---|---|---|
| `5563536` (2026-10-04) | «نسخة عند آخر تعديل في entity-postgres ك أساس جديد» | `3947559` | **16 عموداً** أولياً |
| `310b7de` (2026-11-29) | «تحديث مايجريشنات قاعدة البيانات وفق استدراكات المخطط» | `a2f54ba` | إعادة بناء إلى **31 عموداً** على PostgreSQL |
| `13a379e` (2026-11-29) | «تطبيق البنود السبعة كمايجريشنات وتثبيت حسم تعارضات content_nodes» | `dca023a` | إضافة قيدَي `chk_book_no_page_row` و`chk_no_section_row` |

**نسخة `5563536` (16 عموداً):** `id` · `entity_type` · `entity_id` (عبر `uuidMorphs('entity')`) · `parent_id` · `type` · `title` · `slug` · `order` · `content_html` · `plain_text` · `content_json` · `metadata` · `versions` · `created_at` · `updated_at` · `deleted_at`.

**التغيّرات الجوهرية في `310b7de`:**

1. **إضافة 16 عموداً:** `canonical_urn`, `depth`, `is_leaf`, `folio_number`, `folio_side`, `page_number`, `start_ms`, `end_ms`, `word_count`, `char_count`, `reading_time_minutes`, `content_hash`, `transcription_status`, `is_manually_edited`, `last_editor_id`, `path`.
2. **حذف `versions` (jsonb):** استُبدل بجدول `node_revisions`؛ النموذج يقرأ التوافقية من الجدول لا العمود (`app/Models/ContentNode.php:231-256`).
3. **`entity_type`:** من `varchar(255)` (نتاج `uuidMorphs`) إلى `varchar(50)`.
4. **`metadata`:** من `nullable` بلا default إلى `NOT NULL DEFAULT '{}'` مع فهرس GIN.
5. **`parent_id`:** من `ON DELETE CASCADE` إلى `ON DELETE NO ACTION DEFERRABLE INITIALLY DEFERRED`.
6. **الفهارس:** حُذف `idx_content_nodes_tree` و`idx_content_nodes_entity_slug`، وأُضيفت 13 فهرسة (القسم 3).
7. **`timestamps`/`softDeletes`:** من `timestamp` بلا منطقة زمنية إلى `timestamptz(6)` مع `useCurrent()`.

**`13a379e`:** أضاف فقط قيدَي `chk_book_no_page_row` (منع `page` صفاً للكتب) و`chk_no_section_row` (منع `section`/`qism` صفاً). لم يتغيّر أي عمود.

---

## 3. القيود والفهارس الفعلية

### 3.1 القيود (`pg_constraint` حيّ)

| القيد | التعريف الفعلي |
|---|---|
| `content_nodes_pkey` | `PRIMARY KEY (id)` |
| `content_nodes_canonical_urn_unique` | `UNIQUE (canonical_urn)` |
| `content_nodes_last_editor_id_foreign` | `FOREIGN KEY (last_editor_id) REFERENCES users(id) ON DELETE SET NULL` |
| `content_nodes_parent_id_fkey` | `FOREIGN KEY (parent_id) REFERENCES content_nodes(id) DEFERRABLE INITIALLY DEFERRED` |
| `chk_entity_type` | `entity_type = ANY ('{book,manuscript,audio,video}')` |
| `chk_book_no_page_row` | `NOT (entity_type='book' AND type='page')` |
| `chk_no_section_row` | `type NOT IN ('section','qism')` |
| `chk_folio_number` | `folio_number IS NULL OR folio_number > 0` |
| `chk_folio_side` | `folio_side IS NULL OR folio_side IN ('a','b','recto','verso')` |
| `chk_page_number` | `page_number IS NULL OR page_number > 0` |
| `chk_time_range` | `start_ms IS NULL OR end_ms IS NULL OR start_ms <= end_ms` |
| `chk_transcription_status` | `IN ('draft','in_progress','transcribed','verified','published')` |

> ملاحظة: `entity_id` **بلا FK** لكونه طرفاً بوليمورفياً؛ لا يوجد قيد تكامل مرجعي يضمن وجود الأصل.

### 3.2 الفهارس الفعلية (13)

| الفهرس | النوع/الأعمدة |
|---|---|
| `content_nodes_pkey` | btree (id) فريد |
| `content_nodes_canonical_urn_unique` | btree (canonical_urn) فريد |
| `idx_content_nodes_canonical_urn` | btree (canonical_urn) — **تكرار زائد** للفهرس الفريد |
| `idx_content_nodes_entity` | btree (entity_type, entity_id) |
| `idx_content_nodes_parent` | btree (parent_id, order) |
| `idx_content_nodes_depth` | btree (depth) |
| `idx_content_nodes_hash` | btree (content_hash) |
| `idx_content_nodes_type` | btree (entity_type, type) |
| `idx_content_nodes_path_gist` | GiST (path) |
| `idx_content_nodes_time` | btree جزئي (entity_id, start_ms) `WHERE start_ms IS NOT NULL` |
| `idx_content_nodes_folio` | btree جزئي (entity_id, folio_number, folio_side) `WHERE folio_number IS NOT NULL` |
| `idx_content_nodes_json_gin` | GIN (content_json) |
| `idx_content_nodes_metadata_gin` | GIN (metadata) |

**اعتماد خارجي:** الترحيل يفترض وجود امتداد `ltree` مسبقاً (`ADD COLUMN path LTREE`)، ولا يوجد أي `CREATE EXTENSION` في `database/`, `app/`, `config/`, أو `deploy/`. الامتداد مثبّت في قاعدة العمل (`ltree 1.3`)، لكن الترحيل سيفشل على قاعدة جديدة غير مهيّأة. (بالمقابل يضمن ترحيل الـpgvector الامتداد عبر `Schema::ensureVectorExtensionExists()` في `2026_11_26_220209`.)

---

## 4. `entity_type`: قيم CHECK مقابل `morphMap`

| المصدر | القيم |
|---|---|
| `chk_entity_type` | `book`, `manuscript`, `audio`, `video` |
| `App\Enums\EntityType` | `book`, `audio`, `video`, `manuscript` (مطابق تماماً) |
| `Relation::morphMap()` (`app/Providers/AppServiceProvider.php:166-191`) | 20 اسماً: `book, video, audio, manuscript, tag, category, activity, comment, note, deletion, collection, series, author, booker, publisher, topic, shelf, version, content_node, matn_node, quran_ayah` |

**النتيجة:** `chk_entity_type` = **مجموعة فرعية من 4** من morphMap. الـmorphMap أوسع (20 نوعاً) لأنه يخدم علاقات أخرى (`knowledge_links`, `versions`, …)، لكن `content_nodes.entity_type` لا يقبل إلا الأنواع الأربعة. مطبِّع النموذج يحوّل اسم الصنف الكامل إلى alias قبل الكتابة:

```php
// app/Models/ContentNode.php:83-88
$aliases = array_flip(Relation::morphMap());
$this->attributes['entity_type'] = $aliases[$value] ?? $value;
```

**فجوة عملية:** تمرير alias مثل `tag` أو `content_node` (موجود في morphMap) يمر من المطبِّع ثم يرفضه CHECK بقاعدة البيانات. القيد هو الحاكم الفعلي، لا morphMap. جميع الصفوف الحالية `entity_type='book'` (51 صفاً، 5 أصول).

---

## 5. `content_json`: الشكل والأعمدة المرتبطة

- العمود: `jsonb NULL` (`000030:53`)، بلا CHECK على الشكل، مع فهرس GIN.
- **الشكل الفعلي في قاعدة العمل:** **مصفوفة كتل** (TipTap-like)، وليست كائناً واحداً:
  ```json
  [{"type":"paragraph","content":[{"type":"text","text":"..."}]}]
  ```
  توزيع أنواع الكتل في 51 صفاً: `paragraph` = 74، `verse` = 1.
- **الشكل المتوقع في الاختبار:** كائن مستند `{"type":"doc","content":[...]}` (`tests/Feature/ContentNodes/ContentNodeArchitectureTest.php:38-50`). النموذج يقبل الشكلين لأن الـcast `'content_json' => 'array'` مجرد `json_decode`.
- **الكتّاب/القرّاء:**
  - `BookContentService::addBlock()` يضيف كتلة `paragraph` إلى المصفوفة ويحفظ (`app/Services/BookContentService.php:45-70`).
  - accessors توافقية: `content_blocks` ↔ `content_json` (`ContentNode.php:321-329`)، و`json_content` (`:334-342`).
  - الملحق `page_break_anchor` و`section/qism` يُفترض أن يعيشا داخل `content_json` وفق تعليق الترحيل (`000030:14-19`)، لكن لا قيد يفرض ذلك.
- الأعمدة المرتبطة: `content_html` و`plain_text` (مشتقّان يدوياً عبر `strip_tags`، لا محفّز)، و`content_hash` (لا كاتب آلي؛ `createVersion` يحسب hash للنص المجرد عند النسخ فقط).

---

## 6. `content_chunks` — الملكية والتقطيع (RAG)

**الترحيل:** `database/migrations/2026_11_26_220215_create_content_chunks_table.php` (16 عموداً).

| العمود | النوع | Null | ملاحظات |
|---|---|---|---|
| `id` | `uuid` | لا | PK |
| `content_node_id` | `uuid` | لا | **FK → `content_nodes.id` ON DELETE CASCADE** |
| `entity_type` | `varchar` | لا | من `uuidMorphs('entity')` — مرآة نوع الأصل |
| `entity_id` | `uuid` | لا | من `uuidMorphs` |
| `chunk_index` | `integer` | لا | ترتيب القطعة داخل العقدة |
| `hierarchy_path` | `text` | نعم | نص حر (ليس `ltree`) يأتي من `metadata['hierarchy_path']` |
| `content` | `text` | لا | نص القطعة |
| `normalized_content` | `text` | لا | نص مطبَّع للبحث |
| `search_vector` | `tsvector` | نعم | GIN `content_chunks_search_vector_gin` |
| `embedding` | `vector(1536)` | نعم | HNSW `content_chunks_embedding_hnsw_idx` (`vector_cosine_ops`) |
| `estimated_tokens` | `integer` | لا | `0` |
| `embedding_model` | `varchar(100)` | نعم | — |
| `content_hash` | `varchar(64)` | لا | فهرس عادي |
| `metadata` | `jsonb` | نعم | — |
| `created_at` | `timestamp` | نعم | `timestamps()` بلا tz |
| `updated_at` | `timestamp` | نعم | `timestamps()` بلا tz |

**العلاقة والملكية:** الجدول مملوك لمسار RAG، وليس لطبقة `ContentNode`:

1. الربط: `config/entity-ai.php:47` يربط `chunk_store => App\Ai\Adapters\LegacyChunkStore::class`، والجدول `content_chunks` (`config/entity-ai.php:66`).
2. الكتابة: `LegacyChunkStore::upsertMany()` يحذف قطع المستند ثم يُدرج صفوفاً جديدة، ويكتب `search_vector` بـ`to_tsvector('simple', normalized_content)` (`app/Ai/Adapters/LegacyChunkStore.php:23-77`).
3. التقطيع: يتم داخل حزمة `hassan-razhei/entity-ai` (`EntityAi\Rag\IndexingService`) التي يستدعيها `ArchiveIndexingService::indexNode()` (`app/Services/Ai/Rag/ArchiveIndexingService.php:33-50`)، عبر `IndexContentNodeJob` و`AiIndexArchiveCommand`.
4. التنظيف: `ContentNodeObserver` يحذف القطع عند حذف العقدة (`app/Observers/ContentNodeObserver.php:32-40`)، بالإضافة إلى `ON DELETE CASCADE`.
5. القيد الفريد: `(content_node_id, chunk_index)` — قطعة واحدة لكل موضع.

**حالة فعلية:** 45 صفاً (من 51 عقدة)، أي أن RAG يعمل ويكتب في الجدول. `hierarchy_path` نصّي حر ولا يعتمد على `content_nodes.path` (الفارغ أصلاً).

---

## 7. الجداول التابعة: كاتب فعلي أم جدول بلا كاتب؟

| الجدول | الأعمدة | الربط | الكاتب | صفوف العمل | الحكم |
|---|---:|---|---|---:|---|
| `node_revisions` | 15 | `node_id` بلا FK (orphan ممكن)، `created_by` → users | `ContentNode::createVersion()` (`ContentNode.php:209-229`) من `UpdateContentNodeTool:89` و`BookContentController:80` والاختبارات | **0** | **كاتب موجود، لا بيانات إنتاجية بعد** |
| `node_redirects` | 8 | `node_id` → content_nodes `CASCADE` | لا شيء خارج المصنع/الاختبار (`NodeRedirectFactory`, `FactorySmokeTest:348`) | **0** | **نموذج + مصنع بلا كاتب إنتاجي** |
| `knowledge_links` | 19 | URNs + `(source/target_type,id,anchor)`؛ `created_by`/`verified_by` → users | `KnowledgeLinkSeeder` فقط (`updateOrCreate`) | **280** | **بيانات بذور، بلا كاتب وقت تشغيل** |
| `block_lineage` | 7 | `(entity_type, entity_id)` نصي، بلا FK | المصنع/الاختبارات فقط + محفّزان (`trg_prevent_cyclic_block_lineage`, `trg_auto_reconcile_knowledge_links`) | **0** | **جدول بلا كاتب، محفّزاته جاهزة** |
| `studio_locks` | 5 | `node_id` PK بلا FK، **UNLOGGED** | **لا نموذج ولا كاتب**؛ فقط دالة `cleanup_orphaned_locks()` | **0** | **جدول معزول تماماً** |
| `pending_tree_operations` | 11 | `root_path LTREE`، بلا FK | محفّز `fn_sync_content_node_soft_delete` فقط عند >500 سليل، ودالة `fn_process_pending_tree_operations_batch` | **0** | **صندوق صادر بلا مُنتِج فعلي ولا مستدعٍ من PHP** |

**تفاصيل حاسمة:**

- `node_revisions`: محفّز `trg_auto_version_node_revisions` (BEFORE INSERT) يعبّئ `version_number` إذا كانت `0/NULL` (`000022:47-65`). القيد `uq_node_version (node_id, version_number)`. لا FK على `node_id` ⇒ لا حذف تتابعي للمراجعات.
- `knowledge_links`: 280 صفاً موزّعة `book > matn_node` (160) و`book > book` (120)، مصدرها `database/seeders/KnowledgeLinkSeeder.php`؛ لا استدعاء إنتاجي في `app/` سوى النموذج (تحقّق بـ`git grep "KnowledgeLink"`).
- `studio_locks`: `ALTER TABLE ... SET UNLOGGED` (`000044:33`)؛ لا توجد `StudioLock` في `app/Models`، ولا أي `git grep "studio_lock"` خارج الترحيل.
- `pending_tree_operations`: المحفّز يُدرج فقط إذا كان `NEW.path IS NOT NULL` وعدد الأسلاف > 500 (`000048:127-150`)، وبما أن `path` فارغ في كل الصفوف (0/51) فإن الفرع **غير قابل للوصول عملياً**. الدالة `fn_process_pending_tree_operations_batch` موجودة في القاعدة لكن **لا يستدعيها أي PHP** (`git grep` = لا نتائج).

---

## 8. تعارض/تظليل (shadowing) بين الأعمدة و`HasNodeMetadata`

سمة `HasNodeMetadata` تعرّف accessors/mutators لأسماء **هي نفسها أعمدة حقيقية**، وEloquent يقدّم الـaccessor على العمود:

| العمود الحقيقي | الـaccessor في السمة | النتيجة |
|---|---|---|
| `folio_number` | `get/setFolioNumberAttribute` (`HasNodeMetadata.php:101-109`) | القراءة/الكتابة تذهب إلى `metadata['folio_number']` |
| `page_number` | `get/setPageNumberAttribute` (`:129-137`) | تذهب إلى `metadata['page_number']` |
| `transcription_status` | `get/setTranscriptionStatusAttribute` (`:168-176`) | تذهب إلى `metadata` |
| `is_manually_edited` | `get/setIsManuallyEditedAttribute` (`:181-189`) | تذهب إلى `metadata` |
| `last_editor_id` | `get/setLastEditorIdAttribute` (`:194-202`) | تذهب إلى `metadata` |

**دليل حيّ:** من 51 صفاً، `page_number` العمود = 0 بينما `metadata ? 'page_number'` = **5**؛ و`transcription_status='draft'` = 51 (القيمة الافتراضية للعمود فقط) و`metadata ? 'transcription_status'` = 0؛ و`last_editor_id` = 0. أي أن البيانات الفعلية تُكتب في `metadata` لا في الأعمدة المخصصة لها. هذا تظليل وظيفي لا خطأ SQL، ويجب حسمه في التصميم المثالي (إما إزالة الـmutators أو إزالة الأعمدة).

كذلك `$fillable` يحتوي 14 مفتاحاً بلا أعمدة (`content`, `content_blocks`, `json_content`, `last_updated`, `start_time`, `end_time`, `image_url`, `description`, `resource_url`, `book_id`, `manuscript_id`, `audio_id`, `video_id`, `duration`) لكنها جميعاً مغطاة بـmutators/accessors، فلا تفشل الكتابة.

---

## 9. أوامر التحقق

```bash
# عدد الأعمدة والقيود والفهارس الفعلية
psql -d entity_adapter -Atc "select count(*) from information_schema.columns where table_name='content_nodes';"
psql -d entity_adapter -Atc "select conname, pg_get_constraintdef(oid) from pg_constraint where conrelid='content_nodes'::regclass order by 1;"
psql -d entity_adapter -Atc "select indexname from pg_indexes where tablename='content_nodes' order by 1;"

# حالة الشجرة الفعلية
psql -d entity_adapter -Atc "select count(*), count(path), count(parent_id), max(depth) from content_nodes;"

# هل تُستدعى الدالة من PHP؟
git grep -n "move_content_node" -- app routes tests database config

# الكتّاب
git grep -n "createVersion\|KnowledgeLink\|BlockLineage\|NodeRedirect\|studio_lock\|pending_tree" -- app database routes tests

# تاريخ المخطط
git --git-dir=/home/z/Documents/0-project/.git-refs/entity/postgre.git \
  diff 5563536 13a379e -- database/migrations/2026_01_01_000030_create_content_nodes_table.php
```

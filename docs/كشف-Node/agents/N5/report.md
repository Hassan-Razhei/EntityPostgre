# تقرير الوكيل N5 — مستهلكو `ContentNode`

- **الهدف:** `app/Models/ContentNode.php` وجدول `content_nodes` وتوابعه، من جهة **المستهلكين** فقط.
- **المشروع:** `/home/z/Documents/0-project/EntityAdapter` (فرع `EntityAdapter`).
- **المصادر:** شجرة العمل الحالية + `git log` + قاعدة `entity_adapter` الحيّة.
- **حدود الالتزام:** لم يُحذف أي ملف، ولم يُعدَّل أي كود أو ترحيل. المُنتَج ملفان فقط:
  - `docs/كشف-Node/consumers.csv`
  - `agents/N5/report.md`
- **الملف المرافق للمخطط/الشجرة:** `docs/كشف-Node/schema.md` و`docs/كشف-Node/tree.md` (للوكيل N3) — هذا التقرير لا يعيد اشتقاق المخطط.

---

## 1. الأرقام المباشرة

| المقياس | القيمة |
|---|---:|
| صفوف `consumers.csv` (عملية/رمز) | **117** |
| كيانات/رموز مستهلكة مميّزة | **61** |
| مستهلكون فعليون بعد استبعاد غير المستهلكين وملفات المسارات | **53** |
| غير مستهلكين موثّقين بدليل | **6**: `NodeRevision` (تعريف فقط)، `NodeRedirect` (تعريف فقط)، `move_content_node` (SQL بلا استدعاء)، `studio_locks`، `pending_tree_operations`، `node_redirects` |
| ملفات مسارات (تعريف فقط) | **2**: `routes/web.php`، `routes/api.php` |
| عقد `content_nodes` الحيّة | **51** (كلها `entity_type=book`) |
| عقود لها `content_html` / `content_json` / `plain_text` | **31 / 51 / 31** |
| عقود لها `path` | **0 من 51** |
| صفوف `content_chunks` | **45** لـ **31** عقدة؛ **0** embedding |
| صفوف `node_revisions` / `node_redirects` / `studio_locks` / `pending_tree_operations` | **0 / 0 / 0 / 0** |

> ملاحظة `first_seen`: في CSV هو تاريخ **أول إضافة للملف** في هذا المستودع (`git log --diff-filter=A`)، وليس تاريخ أول استخدام دلالي. خط الأساس `2026-10-04` (استيراد postgre)، وطبقة AI `2026-11-27/28`، وباذر التقطيع `2026-11-30`.

> **لا يوجد `App\Services\ContentService`.** المدقّق `grep -rn "class ContentService" app` = صفر. الخدمتان الفعليتان هما `App\Services\EntityContentService` و`App\Services\BookContentService`، وكلتاهما مرصودتان في `consumers.csv`.

---

## 2. أهم 5 مستهلكين

| # | المستهلك | لماذا هو الأهم | الملف |
|---:|---|---|---|
| 1 | `UnifiedEditorController` | أكبر كاتب/قارئ: `show` يجمع `aggregateFullContent` + `getBranchContent` + `children`، و`save`/`handleFullViewSave` يكتبان `content_html` و`content_json` و`plain_text` ويوزّعان الحفظ على كل الأبناء | `app/Http/Controllers/UnifiedEditorController.php:49-138,190-339` |
| 2 | `EntityContentService` | بوابة الإنشاء والقراءة الشجرية: `createNode/addNode` تكتب `parent_id` و`content_html` و`metadata`، و`getHierarchy/aggregateFullContent/getDepth/getBranchContent` تقرأ الشجرة فعلياً من `parent_id` | `app/Services/EntityContentService.php:36-121,152-468` |
| 3 | `BookContentService` + `BookContentOrderController` | **الكاتب الفعلي لـ`parent_id` خارج `move_content_node`**: `updateOrder` يكتب `order` و`parent_id` مباشرة عبر query builder؛ و`addChild/addBlock` يكتبان `content_json` | `app/Services/BookContentService.php:13-86`؛ `app/Http/Controllers/Api/BookContentOrderController.php:24-34` |
| 4 | `ContentNodeObserver` ← `IndexContentNodeJob` ← `ArchiveIndexingService` ← `LegacyChunkStore` | خط إنتاج `content_chunks` الوحيد في التشغيل: observer يكتشف تغيّر `title/content_html/plain_text/content_json` ثم job ثم chunk store | `app/Observers/ContentNodeObserver.php:11-30`؛ `app/Jobs/Ai/IndexContentNodeJob.php:47-57`؛ `app/Ai/Adapters/LegacyChunkStore.php:23-77` |
| 5 | `ReaderController` + `Technologies/Reader` | المستهلك العرضي الأكبر: يقرأ `content_html` و`content_json` و`plain_text` ويعرض `hierarchy` و`siblings_content`، وواجهة `TableOfContents` تبني الشجرة من `parent_id` | `app/Http/Controllers/ReaderController.php:58-116`؛ `resources/js/Technologies/Reader/UI/TableOfContents.vue:13-88` |

---

## 3. الإجابات الإلزامية

### 3.1 من يكتب `content_json` / `content_html` / `content_blocks`؟

**أولاً:** `content_blocks` **ليس عموداً في `content_nodes`**. هو accessor/mutator على `content_json`:

- `getContentBlocksAttribute()` = `content_json ?? []` — `app/Models/ContentNode.php:321-324`
- `setContentBlocksAttribute()` = `content_json = json_encode(...)` — `app/Models/ContentNode.php:326-329`
- مخطط `content_nodes` لا يحتوي `content_blocks` — `database/migrations/2026_01_01_000030_create_content_nodes_table.php:22-61`

إذن أي كتابة لـ`content_blocks` هي كتابة لـ`content_json` عبر الـmutator.

#### كتاب `content_html`

| الكاتب | الموضع | العملية |
|---|---|---|
| `UnifiedEditorController::save` | `app/Http/Controllers/UnifiedEditorController.php:200-206` | من `content.html` أو `html_content` أو `content` |
| `UnifiedEditorController::handleFullViewSave` | `:308-331` | توزيع HTML الكامل على كل الأبناء |
| `BookContentService::addChild` | `app/Services/BookContentService.php:17-27` | `content`/`content_html` عند الإنشاء |
| `BookContentService::addBlock` | `:60-62` | إلحاق `<p>` بالنص الحالي |
| `EntityContentService::createNode` | `app/Services/EntityContentService.php:111-117` | من `content` أو `content_html` |
| `SegmentController::store` | `app/Http/Controllers/Api/SegmentController.php:71` | `'<p></p>'` |
| `UpdateContentNodeTool::handle` | `app/Ai/Tools/UpdateContentNodeTool.php:95-97` | `setAttribute('content', ...)` أي `content_html` + `plain_text` |
| `SyncManuscriptPages::storePages` | `app/Console/Commands/SyncManuscriptPages.php:281-284` | `content` أي `content_html` |
| `SyncManuscriptsData::syncPages` | `app/Console/Commands/SyncManuscriptsData.php:414-417` | `content_html` |
| `ImportTranscripts` | `app/Console/Commands/ImportTranscripts.php:322-329` | عبر `createNode` |
| `SyncStorage::syncMarkdownContent` | `app/Console/Commands/SyncStorage.php:275-286` | عبر `content_blocks`/`createNode` |

#### كتاب `content_json` (ومنهم من يكتب عبر `content_blocks`)

| الكاتب | الموضع | المدخل |
|---|---|---|
| `UnifiedEditorController::save` | `UnifiedEditorController.php:201,208` | `content.json` أو `json_content` |
| `UnifiedEditorController::handleFullViewSave` | `:327-329` | `segments[].json` |
| `UnifiedEditorController::restoreVersion` | `:394` | `versions[].content_json` أو `content_blocks` |
| `BookContentController::updateValidation` | `app/Http/Controllers/BookContentController.php:82` | `content_blocks` → `content_json` |
| `BookContentController::restoreVersion` | `:100` | `versions[].content_blocks` |
| `BookContentService::addChild` | `BookContentService.php:27` | `content_blocks` |
| `BookContentService::addBlock` | `:67` | كتلة TipTap |
| `EntityContentService::createNode` | `EntityContentService.php:120` + `ContentNode:326-329` | `content_blocks` إن مُرِّر في `$data` |
| `SyncStorage::syncMarkdownContent` | `SyncStorage.php:278` | `content_blocks` |
| `SyncManuscriptPages` | `:283` | `json_content` → `content_json` |
| `SyncManuscriptsData` | `:416` | `content_json` |
| `ImportTranscripts` | `:327` | `json_content` → `content_json` |
| `BookContentSeeder` | `database/seeders/BookContentSeeder.php:422+` | عبر `BookContentService` |

> `content_json` مقروء أيضاً في `ReaderController:71,97`، `ContentNodeTextExtractor:18`، `EntityContentProvider:52`، `ReaderClient.vue:248`، `Books/Reader/Index.vue:217-223`، `BookExportController:54,84`.

---

### 3.2 من يقرأ/يكتب `path` و`parent_id`؟ وهل `move_content_node` مستدعاة؟

#### `parent_id` — مكتوب فعلياً في PHP

| الكاتب | السطر | كيف |
|---|---|---|
| `EntityContentService::addNode/createNode` | `EntityContentService.php:45,120` | `parent_id` ضمن `$data` ثم `morphMany->create()` |
| `BookContentService::addChild` | `BookContentService.php:20` | `$data['parent_id'] ?? null` |
| `BookContentService::updateOrder` | `:83` | `update(['parent_id' => ...])` **مباشرة** |
| `BookContentOrderController::update` | `BookContentOrderController.php:33` | يمرر `items[].parent_id` إلى `updateOrder` |
| `ContentNodeController::store` | `ContentNodeController.php:59` | يمرر `parent_id` إلى `addNode` |
| `useStudioContentProcess.js::insertNode` | `resources/js/Technologies/Studio/Composables/useStudioContentProcess.js:57-62` | يرسل `parent_id` من محرر TipTap |
| `TreeItem.vue::onDragEnd` | `resources/js/Pages/Books/Reader/TreeItem.vue:200-208` | يرسل `parent_id` مع reorder |

#### `parent_id` — مقروء

- `ContentNode::parent()/children()/recursiveChildren()` — `app/Models/ContentNode.php:184-203`
- `ContentNodeTextExtractor::buildHierarchyPath` — `app/Services/Ai/Text/ContentNodeTextExtractor.php:55`
- `EntityContentService::aggregateFullContent` (`whereNull('parent_id')`) — `:294-297`
- `EntityContentService::getDepth` — `:397-402`
- `EntityContentService::getHierarchy` — `:155`
- `GetEntityDetailsTool` — `app/Ai/Tools/GetEntityDetailsTool.php:77,83`
- `TableOfContents.vue` — `resources/js/Technologies/Reader/UI/TableOfContents.vue:26,52,81-83`
- `Books/Reader/Index.vue` — `:370,409`
- `TreeItem.vue` — `:170`
- `HierarchySidebar.vue` / `HierarchyTreeItem.vue` — `:91` / `:91`

#### `path` — لا قارئ ولا كاتب في PHP

- العمود مضاف في PostgreSQL: `ALTER TABLE content_nodes ADD COLUMN path LTREE;` — `database/migrations/2026_01_01_000030_create_content_nodes_table.php:77`
- فهرس GiST موجود — `:93`
- `ContentNode` لا يضم `path` في `$fillable` — `app/Models/ContentNode.php:38-69`
- البحث في `app/` عن كتابة `content_nodes.path` لا يعطي شيئاً خارج `SystemController`/`EntityQueryService` (مسارات ملفات، ليست `path` العقدة).
- الحالة الحيّة: `count(path)=0` من 51.

#### `move_content_node()` — **غير مستدعاة إطلاقاً**

- التعريف الكامل: `database/migrations/2026_01_01_000048_create_node_utility_functions.php:37-116`.
- لا استدعاء في `app/` ولا `routes/` ولا `tests/` ولا `database/` (خارج تعريف الترحيل).
- البديل الفعلي: `BookContentService::updateOrder` يكتب `parent_id` مباشرة (`:76-86`)، فلا يُحدَّث `path` ولا تُمنع الدوران.
- النتيجة الحيّة: `path` فارغ في **0/51**.

---

### 3.3 من يولّد `content_chunks`؟

**خط الإنتاج (observer → job → service → chunk store):**

```text
ContentNode::save/update
  └─ ContentNodeObserver::saved()                     app/Observers/ContentNodeObserver.php:11-30
       └─ IndexContentNodeJob::dispatch()             (auto_index=true فقط)
            └─ IndexContentNodeJob::handle()          app/Jobs/Ai/IndexContentNodeJob.php:47-57
                 └─ ArchiveIndexingService::indexNode() app/Services/Ai/Rag/ArchiveIndexingService.php:33-44
                      └─ EntityContentProvider::documentForNode()  (يستخرج النص)
                      └─ EntityAi\Rag\IndexingService::indexDocument() (التقطيع)
                           └─ LegacyChunkStore::upsertMany()  app/Ai/Adapters/LegacyChunkStore.php:23-72
                                └─ INSERT INTO content_chunks + to_tsvector(...)
```

- `auto_index` مفعّل في `.env`: `AI_AUTO_INDEX=true` (`/.env:79`)؛ والافتراضي في `config/ai.php:72` هو `false`.
- الدفعة الثانية: `IndexEntityArchiveJob` تقرأ `ContentNode` حسب `entity_type/entity_id` وتطلق `IndexContentNodeJob` لكل عقدة (`app/Jobs/Ai/IndexEntityArchiveJob.php:35-47`).
- مسار بذر تطويري فقط: `ContentChunkSeeder` يقسّم `plain_text` (600/60) ويكتب `content_chunks` بلا embeddings (`database/seeders/ContentChunkSeeder.php:18-19,41-59`).
- الحذف: `ContentNodeObserver::deleted/forceDeleted` (`:32-40`)، `ArchiveIndexingService::removeNodeChunks` (`:51-58`)، `LegacyChunkStore::deleteDocument` (`:74-77`)، وFK `cascadeOnDelete` (`database/migrations/2026_11_26_220215_create_content_chunks_table.php:18`).
- الحالة الحيّة: 45 صفاً لـ31 عقدة، **0 embedding**. وجودها بلا تضمين متوافق مع `ContentChunkSeeder` (لا يولّد متجهات)؛ لا يوجد سجل يثبت أن observer هو من كتبها في هذه القاعدة.

---

### 3.4 `node_revisions` / `studio_locks` / `pending_tree_operations` / `node_redirects` — مستهلك فعلي؟

| الجدول | مستهلك فعلي؟ | الكاتب | القارئ | الدليل الحي |
|---|---|---|---|---|
| `node_revisions` | **نعم في الكود، لا في البيانات الحيّة** | `ContentNode::createVersion()` (`ContentNode.php:209-229`) يُستدعى من `BookContentController::updateValidation` (`:80`) و`UpdateContentNodeTool::handle` (`:89`) | `getVersionsAttribute()` (`:234-256`) يقرأه `BookContentController::restoreVersion` (`:97-101`) و`UnifiedEditorController::restoreVersion` (`:383-396`) و`UpdateContentNodeTool` (`:119`) | `count=0`؛ محفّز `trg_auto_version_node_revisions` موجود |
| `studio_locks` | **لا** | لا نموذج ولا كاتب PHP | لا قارئ PHP | `count=0`؛ فقط دالة `cleanup_orphaned_locks()` في `000044:35-47` |
| `pending_tree_operations` | **لا** | لا مُنتِج PHP؛ تريجر الحذف يشترط `NEW.path IS NOT NULL` (`000048:127-150`) وكل `path` فارغ | لا مستدعي PHP لـ`fn_process_pending_tree_operations_batch` (`000049:19-77`) | `count=0` |
| `node_redirects` | **لا** | لا كاتب إنتاجي | لا قارئ إنتاجي؛ `NodeRedirect` نموذج + مصنع/اختبار فقط | `count=0` |

> `NodeRevision` و`NodeRedirect` كلاهما **تعريف نموذج فقط**؛ `grep -rn "NodeRevision\|NodeRedirect" app routes config database/seeders` لا يعطي إلا ملفي النموذج. (المصنّعان والاختبارات خارج نطاق المستهلك الإنتاجي.)

---

### 3.5 `entity_type` / `entity_id` و`morphTo`

**التعريف:**
- `ContentNode::entity()` = `morphTo()` — `app/Models/ContentNode.php:111-114`
- `Entity::nodes()` = `morphMany(ContentNode::class, 'entity')` — `app/Models/Entity.php:74-77`
- `Entity::children()` alias — `:82-85`
- `setEntityTypeAttribute()` يطبّع اسم الصنف إلى alias morphMap — `ContentNode.php:83-88`
- morphMap يسجّل `'content_node' => ContentNode::class` بين 20 alias — `app/Providers/AppServiceProvider.php:166-191`
- قيد SQL يسمح فقط بـ`book|manuscript|audio|video` — `000030:89`

**المستهلكون:**
- كتابة: `EntityContentService::createNode` عبر `morphMany` (يملأ `entity_type/entity_id` تلقائياً) — `:120`؛ `ContentNodeController:54-60`؛ `SegmentController:63-75`.
- قراءة/تصفية: `AiAccessService::scopeVisibleNodes` عبر `whereHasMorph` — `:136-141`؛ `ReadContentNodeTool:67-70`؛ `IndexEntityArchiveJob:37-46`؛ `EntityContentProvider:66-67`؛ `HybridRagSearchService:62-63`؛ `GetEntityDetailsTool:76-92`.
- `content_chunks` تنسخ `entity_type/entity_id` من الوثيقة — `LegacyChunkStore:42-43`، والمخطط `uuidMorphs('entity')` — `content_chunks:19`.
- `NodeRedirect` يخزّن `entity_type/entity_id` — `000045:21-22`.
- `ContentNode::entity` مستخدم في `AiAccessService::canViewNode:65` و`UpdateContentNodeTool:72` و`ContentNodeTextExtractor:59`.

**فجوة مرصودة:** `entity_type` في `content_nodes` هو نوع **الكيان المالك** (book/manuscript/audio/video)، وليس alias `content_node` الموجود في morphMap. لذلك `Relation::getMorphedModel('content_node')` لا يطابق أي صف في `content_nodes`؛ كل الصفوف الحيّة `book`.

---

## 4. المسارات (Routes)

| Method | URI | Handler | Name | الاستهلاك |
|---|---|---|---|---|
| GET | `/studio/{type}/{slug}/{childId?}` | `UnifiedEditorController@show` | `studio.show` | قراءة/عرض/شجرة |
| POST | `/studio/{type}/{slug}/{childId?}/save` | `UnifiedEditorController@save` | `studio.save` | كتابة `content_html/json/plain_text` |
| POST | `/studio/{type}/{slug}/nodes` | `ContentNodeController@store` | `studio.nodes.store` | إنشاء عقدة + `parent_id` |
| POST | `/studio/{type}/{slug}/{childId}/restore/{versionIndex}` | `UnifiedEditorController@restoreVersion` | `studio.restore` | قراءة `node_revisions` + كتابة |
| GET | `/books/{book}/reader/{child?}` | `BookContentController@show` | `books.reader` | قراءة `content_blocks` + شجرة |
| GET | `/book-contents/{child}` | `BookContentController@getChildContent` | `book-contents.show` | قراءة عقدة |
| POST | `/api/book-children/{id}/save` | `BookContentController@updateValidation` | `api.book-children.save` | كتابة `content_json` + `createVersion` |
| POST | `/api/book-children/{id}/restore/{version?}` | `BookContentController@restoreVersion` | `api.book-children.restore` | نسخ/استرجاع |
| POST | `/api/segments` | `SegmentController@store` | `api.segments.store` | إنشاء مقطع |
| PUT | `/api/segments/{id}` | `SegmentController@update` | `api.segments.update` | تعديل مقطع |
| DELETE | `/api/segments/{id}` | `SegmentController@destroy` | `api.segments.destroy` | حذف ناعم |
| GET | `/reader/{type}/{slug}/{childId?}` | `ReaderController@show` | `reader.show` | قراءة/عرض |
| GET | `/reader/{type}/{slug}/search` | `ReaderController@search` | `reader.search` | بحث `plain_text` |
| POST | `/api/reader/position` | `ReaderController@savePosition` | `reader.save-position` | حفظ موضع القراءة |
| POST | `/api/books/{book}/contents/reorder` | `BookContentOrderController@update` | `api.books.contents.reorder` | كتابة `order`/`parent_id` |
| GET | `/api/books/{book}/export/{format}` | `BookExportController@exportBook` | `api.books.export` | تصدير |
| GET | `/api/book-children/{child}/export/{format}` | `BookExportController@exportChild` | `api.book-children.export` | تصدير عقدة |

- التعريفات: `routes/web.php:88-104,146-147,214-226`؛ `routes/api.php:41-45`.
- **لا يوجد** مسار مستقل لـ`nodes` خارج `/studio/.../nodes`، ولا مسار لـ`move_content_node`، ولا مسار لـ`studio_locks` أو `node_redirects`.

---

## 5. واجهة Studio / Reader

### Studio

| الملف | القراءة | الكتابة | الدليل |
|---|---|---|---|
| `resources/js/Technologies/Studio/StudioLayout.vue` | `contentNode`, `content`, `content_html`, `editorContent`, `fullContent` | — | `:22,54-67,185-195` |
| `resources/js/Technologies/Store/EditorStore.js` | `loadDocument` يبني `currentContentNode` | `save()` يرسل `studio.save` ويحدّث `currentContentNode.content_html` محلياً | `:32-45,197-226` |
| `resources/js/Technologies/Studio/Composables/useStudioContentProcess.js` | `currentEntity` | `insertNode` يرسل `type/title/time/parent_id` إلى `/studio/.../nodes` | `:36-79` |
| `resources/js/Technologies/Editor/Core/TiptapEditor.vue` | `mark.attrs.content_json` | — | `:306` |

### Reader

| الملف | الاستهلاك | الدليل |
|---|---|---|
| `resources/js/Technologies/Reader/ReaderClient.vue` | `content` (JSON) + `html_content` + `hierarchy` + `siblings_content` | `:16-24,239-274` |
| `resources/js/Technologies/Reader/UI/TableOfContents.vue` | يبني الشجرة من `parent_id` ويصعد الآباء للبحث | `:26,52,81-88` |
| `resources/js/Technologies/Reader/Core/ReaderStore.js` | `hierarchy` + `savePosition` | `:54-61,113-125` |
| `resources/js/Pages/Books/Reader/Index.vue` | `content_blocks` + `parent_id` | `:217-223,362-371` |
| `resources/js/Pages/Books/Reader/TreeItem.vue` | `parent_id` + إرسال reorder | `:170,200-208` |
| `resources/js/Technologies/Common/HierarchySidebar.vue` / `HierarchyTreeItem.vue` | `parent_id` | `:91` / `:91` |
| `resources/views/exports/book_pdf.blade.php` | `content_blocks` | `:61` |

---

## 6. البوابات (Gates)

- **لا يوجد `ContentNodePolicy`** في `app/Policies`؛ الموجود `EntityPolicy` فقط (`app/Policies/EntityPolicy.php:12`).
- `EntityPolicy::view/update` تستقبل `$model` عاماً وتفحص الكيان الأب — `:25-48`.
- `UnifiedEditorController` يفوّض: `Gate::authorize('update', $entity)` حيث `$entity` هو Book/Manuscript/Audio/Video، لا العقدة — `:81,166,380`.
- `AiAccessService::canViewNode` هو جسر العقدة→الكيان→Gate — `:58-72`.
- النتيجة: **أي عقدة ترث صلاحية كيانها المالك**، ولا صلاحية مستقلة لكل عقدة.

---

## 7. الأدلة (أكثر من 3)

### د1 — تعداد المستهلكين وعدّهم من CSV

```bash
python3 - <<'PY'
import csv
rows=list(csv.DictReader(open('docs/كشف-Node/consumers.csv',encoding='utf-8')))
print(len(rows), len({r['consumer'] for r in rows}))
PY
# 117 61
```

### د2 — `move_content_node` بلا استدعاء PHP

```bash
grep -rn "move_content_node" app routes config | wc -l
# 0
psql ... -Atc "select count(*), count(path) from content_nodes;"
# 51|0
```

### د3 — لا نموذج/كاتب لـ`studio_locks` ولا مستدعي لـoutbox

```bash
grep -rn "studio_lock\|StudioLock" app routes | wc -l       # 0
grep -rn "pending_tree_operations\|fn_process_pending_tree_operations_batch" app routes | wc -l  # 0
```

### د4 — العدّ الحيّ للجداول

```sql
select 'content_nodes',count(*),count(path),count(parent_id) from content_nodes
union all select 'content_chunks',count(*),null,null from content_chunks
union all select 'node_revisions',count(*),null,null from node_revisions
union all select 'node_redirects',count(*),null,null from node_redirects
union all select 'studio_locks',count(*),null,null from studio_locks
union all select 'pending_tree_operations',count(*),null,null from pending_tree_operations;
-- content_nodes|51|0|44
-- content_chunks|45||
-- node_revisions|0||
-- node_redirects|0||
-- studio_locks|0||
-- pending_tree_operations|0||
```

### د5 — خط إنتاج التقطيع

```bash
grep -rn "ContentChunk::\|content_chunks" app --include='*.php'
# Observer:32-40 (delete)؛ ArchiveIndexingService:51-58 (delete)
# LegacyChunkStore:23-77 (upsert/delete/search)
```

### د6 — `content_blocks` ليس عموداً

```bash
grep -n "content_blocks" database/migrations/2026_01_01_000030_create_content_nodes_table.php
# لا نتائج
grep -n "ContentBlocksAttribute" app/Models/ContentNode.php
# 321,326
```

### د7 — الصلاحية غير مستقلة

```bash
find app/Policies -type f          # EntityPolicy.php فقط
grep -rn "ContentNode" app/Policies # لا نتائج
```

---

## 8. «غير موجود» بدليل

| الادعاء | الدليل |
|---|---|
| لا `ContentNodePolicy` | `find app/Policies` = `EntityPolicy.php` فقط؛ `grep ContentNode app/Policies` = 0 |
| لا كاتب PHP لـ`path` | `ContentNode` `$fillable` لا يضم `path`؛ `grep content_nodes.path` في `app/` = 0؛ `count(path)=0` |
| لا استدعاء لـ`move_content_node` | `grep -rn move_content_node app routes tests database` = تعريف الترحيل فقط |
| لا نموذج `StudioLock` | `ls app/Models | grep -i lock` = 0؛ `grep StudioLock app` = 0 |
| لا مُنتِج/مستهلك PHP لـ`pending_tree_operations` | `grep pending_tree_operations app routes` = 0؛ شرط `path IS NOT NULL` غير متحقق |
| لا كاتب/قارئ إنتاجي لـ`node_redirects` | `grep NodeRedirect app routes database/seeders` = ملف النموذج فقط |
| لا عمود `content_blocks` | مخطط `000030` لا يضمه؛ accessor فقط في `ContentNode:321-329` |
| لا علاقة `ContentNode` مباشرة في `Entity`? | موجودة: `Entity::nodes()` = `morphMany(ContentNode::class,'entity')` (`Entity.php:74-77`) |

---

## 9. الملفات المُنتَجة

| الملف | المحتوى |
|---|---|
| `docs/كشف-Node/consumers.csv` | 117 صفاً؛ 10 أعمدة: `consumer,kind,file,line,symbol,consumption,operation,route,first_seen,evidence` |
| `agents/N5/report.md` | هذا التقرير |

**ملفات مصدر مرجعية (لم تُعدَّل):**
- `app/Models/ContentNode.php` · `app/Models/ContentChunk.php` · `app/Models/Entity.php` · `app/Models/NodeRevision.php` · `app/Models/NodeRedirect.php`
- `app/Http/Controllers/{ContentNodeController,UnifiedEditorController,BookContentController,ReaderController}.php`
- `app/Http/Controllers/Api/{SegmentController,BookExportController,BookContentOrderController}.php`
- `app/Services/{EntityContentService,BookContentService,AiAccessService}.php`
- `app/Services/Ai/Rag/{ArchiveIndexingService,HybridRagSearchService}.php` · `app/Services/Ai/Text/ContentNodeTextExtractor.php`
- `app/Observers/{ContentNodeObserver,EntityContentObserver}.php`
- `app/Jobs/Ai/{IndexContentNodeJob,IndexEntityArchiveJob,RunEntityCatalogingJob}.php`
- `app/Ai/{Tools,Adapters,Agents}/*` · `app/Providers/AppServiceProvider.php` · `app/Policies/EntityPolicy.php`
- `routes/web.php` · `routes/api.php`
- `resources/js/Technologies/{Studio,Reader,Store,Common}/*` · `resources/views/exports/book_pdf.blade.php`
- `database/migrations/2026_01_01_000030/000044/000045/000048/000049` · `database/migrations/2026_11_26_220215_create_content_chunks_table.php`

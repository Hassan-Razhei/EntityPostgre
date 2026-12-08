# واجهات `ContentNode` — Studio / Reader / الاستوديو (لقطة `7c5155b`)

> **اللقطة:** `7c5155be03cf556be7694d8083206d9aff4c976f` (`HEAD`، 2026-12-08). كل أدلة هذا الملف من شجرة هذه اللقطة، لا من نسخة الأساس.
>
> **المصدر الأساسي:** `consumers.csv` — **145 صفاً** إجمالاً، منها **29 `ui` + 1 `view` = 30 صفاً** في نطاق الواجهة. (الأساس كان 117 صفاً و15 صف UI/View؛ العدد الحالي محسوب من الملف لا منقولاً.)
>
> **الالتزامان الحاكمان:** `c97fa38` — «استخدام depth/is_leaf/path في عرض الشجرة» (2026-12-07)، و`1941385` — «توحيد أنواع العقد واعتماد visual_map في الواجهة» (2026-12-07).
>
> **التحقق الحي (2026-12-09):** `content_nodes` = **32 صفاً** (chapter 14، part 10، sub-book 7، segment 1؛ 8 جذور `depth=0`، 15 ورقة). `node_revisions` = **0**، `studio_locks` = **0**، `node_redirects` = **0**. تحذير **D13** (51→0) يبقى تاريخياً؛ لا يدّعي هذا الملف أن الحالي صفر، بل 32 صفاً أُعيد بذرها قبل المهمة. لم تُشغَّل اختبارات ولا مايجريشنات ولا بذر.

---

## 1. خريطة الشاشات

| الشاشة | المسار | المُتحكِّم | المكوّن الجذري | أين تظهر العقدة |
|---|---|---|---|---|
| Studio الموحّد | `GET /studio/{type}/{slug}/{childId?}` | `UnifiedEditorController@show` | `Technologies/Studio/StudioLayout.vue` | prop `contentNode` + `editorContent` + `fullContent` + `entity.children` |
| حفظ Studio | `POST /studio/{type}/{slug}/{childId?}/save` | `UnifiedEditorController@save` | `EditorStore.save` ← `useEditorSave` | `child_id`/`content`/`json_content`/`lock_token`/`save_mode`/`summary` |
| سجل النسخ (Studio) | `GET .../versions` · `GET .../versions/{n}` · `POST .../versions/{n}/restore` | `indexVersions`/`showVersion`/`restoreVersionByNumber` | `VersionHistoryPanel.vue` + `useVersionSummaries`/`useVersionHistory` | ملخصات ثم معاينة ثم استرجاع مشروط بالقفل |
| قفل التحرير (Studio) | `POST /api/studio/locks` · `POST .../{nodeId}/heartbeat` · `DELETE .../{nodeId}` | `Api\StudioLockController` | `useStudioLock.js` + `StudioLockStatus.vue` | `lock_token` (TTL 45s، نبضة 30s) |
| Reader الكتب | `GET /books/{book}/reader/{child?}` | `BookContentController@show` | `Pages/Books/Reader/Index.vue` | `initialContent.content_blocks` + `initialHierarchy[].depth/is_leaf/path` |
| Reader العام | `GET /reader/{type}/{slug}/{childId?}` | `ReaderController@show` | `Technologies/Reader/ReaderClient.vue` | `content` (JSON) + `html_content` + `hierarchy` + `siblings_content` |
| شجرة Studio/Reader | — | — | `Technologies/Common/HierarchySidebar.vue` + `HierarchyTreeItem.vue` | `depth`/`is_leaf`/`path` من الباكند مع fallback |
| تصدير PDF | `GET /api/books/{book}/export/pdf` | `BookExportController` | `resources/views/exports/book_pdf.blade.php` | `content_blocks` |

- **لا توجد** صفحة `Pages/ContentNodes/*` ولا مورد `content-nodes`؛ العقدة تظهر كـ prop/كائن داخل Studio أو Reader. `find resources/js -iname '*contentnode*'` = صفر، و`grep content-nodes routes` = لا مورد.
- `Pages/Reader/Show.vue` موجود لكنه غير مستخدم: `ReaderController@show` يعرض `Technologies/Reader/ReaderClient` مباشرة (`app/Http/Controllers/ReaderController.php:104`).

---

## 2. صفوف CSV (30 صفاً: 29 `ui` + 1 `view`)

| # | المكوّن | الملف:السطر | الرمز | الاستهلاك | العملية | المسار |
|---:|---|---|---|---|---|---|
| 1 | `StudioLayout.vue` | `resources/js/Technologies/Studio/StudioLayout.vue:18-31,39-125,193-222` | `contentNode/editorContent/fullContent` | عرض/قراءة/قفل/نسخ | يستقبل contentNode/editorContent/fullContent/visual_map، يحمّل العقدة إلى Pinia، يمرر depth/is_leaf/path إلى availableNodes (346-360)، ويحجز/يحرر قفل العقدة (53-59,83-125) | /studio/{type}/{slug} |
| 2 | `EditorStore.js` | `resources/js/Technologies/Store/EditorStore.js:39-52` | `loadDocument` | قراءة/عرض | يبني currentContentNode من content أو content_html/html_content | Studio UI |
| 3 | `EditorStore.js` | `resources/js/Technologies/Store/EditorStore.js:141-289` | `save` | كتابة/قفل/نسخ | يرسل child_id/title/content/html_content/plain_text/json_content + save_mode + lock_token/lock_node_id، ويرفض الحفظ المفرد بلا قفل مطابق (152-158)، ثم يقرأ revision/revisions ويحدّث الحالة | POST /studio/{type}/{slug}/{childId}/save |
| 4 | `useStudioContentProcess.js` | `resources/js/Technologies/Studio/Composables/useStudioContentProcess.js:37-87` | `insertNode` | كتابة/شجرة | يرشّح النوع عبر isAllowedContentNodeType/allowedVisualMap ثم يرسل type/title/time/parent_id إلى studio.nodes.store ويعيد تحميل props | POST /studio/{type}/{slug}/nodes |
| 5 | `TiptapEditor.vue` | `resources/js/Technologies/Editor/Core/TiptapEditor.vue:306` | `mark.attrs.content_json` | قراءة | يقرأ content_json من attrs الحاشية العلمية | Studio/Reader editor |
| 6 | `ReaderStore.js` | `resources/js/Technologies/Reader/Core/ReaderStore.js:54-61` | `hierarchy/activeChildId` | قراءة/شجرة | يخزّن hierarchy ويحدد العقدة النشطة بـ _id/id | Reader |
| 7 | `ReaderStore.js` | `resources/js/Technologies/Reader/Core/ReaderStore.js:113-125` | `savePosition` | كتابة (قراءة موضع) | POST reader.save-position مع node_slug وscroll_offset | POST /api/reader/position |
| 8 | `ReaderClient.vue` | `resources/js/Technologies/Reader/ReaderClient.vue:15-31` | `content/html_content/hierarchy/siblings_content` | عرض/قراءة | يستقبل content (json) وhtml_content وhierarchy وsiblings_content ويعرضها | /reader/{type}/{slug} |
| 9 | `TableOfContents.vue` | `resources/js/Technologies/Reader/UI/TableOfContents.vue:13-88` | `treeData/filteredHierarchy` | قراءة/شجرة | يبني الشجرة من parent_id ويصعد الآباء للبحث | Reader |
| 10 | `Books/Reader/Index.vue` | `resources/js/Pages/Books/Reader/Index.vue:216-224` | `content_blocks` | عرض/قراءة | يعرض TiptapEditor بقيمة content_blocks أو fallback | books.reader |
| 11 | `Books/Reader/Index.vue` | `resources/js/Pages/Books/Reader/Index.vue:363-373` | `rootItems/flattenedHierarchy` | قراءة/شجرة | يفلتر الجذور بـ depth===0 إن كان depth عدداً وإلا !parent_id (c97fa38) ويرتب بـorder؛ flattenedHierarchy يبني القائمة للتنقل | books.reader |
| 12 | `Books/Reader/TreeItem.vue` | `resources/js/Pages/Books/Reader/TreeItem.vue:138-167,186-204` | `displayDepth/nodeIsLeaf/onDragEnd` | قراءة/كتابة/شجرة | displayDepth من nodeDepth وhasChildren من nodeIsLeaf (c97fa38)، وonDragEnd Send items بـorder/parent_id إلى reorder API | POST /api/books/{book}/contents/reorder |
| 13 | `HierarchySidebar.vue` | `resources/js/Technologies/Common/HierarchySidebar.vue:89-97` | `rootItems` | قراءة/شجرة | يفلتر الجذور بـ depth===0 إن وُجد وإلا !parent_id (c97fa38)، ويبحث في كل hierarchy | Studio/Reader sidebar |
| 14 | `HierarchyTreeItem.vue` | `resources/js/Technologies/Common/HierarchyTreeItem.vue:89-96` | `children` | قراءة/شجرة | displayDepth من nodeDepth وhasChildren من nodeIsLeaf؛ الأطفال يفلترون بـparent_id | Studio/Reader sidebar |
| 15 | `useStudioLock.js` | `resources/js/Technologies/Studio/Composables/useStudioLock.js:14-36` | `resolveStudioLockNodeId` | قفل/قراءة | يعيد null في العرض الكامل أو إذا لم يكن المعرّف UUID؛ يفضّل currentContentNode.id ثم contentNode.id ثم legacy ثم activeChildId | StudioLayout lockNodeId (53-59) |
| 16 | `useStudioLock.js` | `resources/js/Technologies/Studio/Composables/useStudioLock.js:176-255` | `acquire/release/heartbeat` | قفل/كتابة/قراءة | POST acquire مع node_id، DELETE release مع lock_token، ونبضة كل 30s عبر api.studio.locks.heartbeat؛ الحالة مشتركة على مستوى الوحدة | POST /api/studio/locks؛ DELETE /api/studio/locks/{nodeId}؛ POST /api/studio/locks/{nodeId}/heartbeat |
| 17 | `useVersionSummaries.js` | `resources/js/Technologies/Studio/Composables/useVersionSummaries.js:48-100` | `load` | قراءة/نسخ | GET studio.versions.index عند الطلب فقط، ويحدّث versions/count من props عند إعادة Inertia | GET /studio/{type}/{slug}/{childId}/versions |
| 18 | `useVersionHistory.js` | `resources/js/Technologies/Studio/Composables/useVersionHistory.js:67-173` | `loadPreview/restore` | قراءة/كتابة/نسخ | GET versions.show لمعاينة رقم مستقر؛ POST versions.restore مع lock_token؛ يرفض الاسترجاع بلا قفل مطابق | GET .../versions/{versionNumber}؛ POST .../versions/{versionNumber}/restore |
| 19 | `VersionHistoryPanel.vue` | `resources/js/Technologies/Studio/Components/VersionHistoryPanel.vue:6-82` | `versions/count/restore` | عرض/قراءة/نسخ | يعرض الملخصات والمعاينة ويستدعي restore عند وجود قفل مطابق؛ يعرض أخطاء التحميل | StudioLayout history panel (766-777) |
| 20 | `StudioLockStatus.vue` | `resources/js/Technologies/Studio/Components/StudioLockStatus.vue:5-39` | `status/conflict/retryAcquire` | عرض/قفل | يعرض acquiring/locked/conflict/error مع expires_at وزر إعادة المحاولة | StudioLayout header (531) |
| 21 | `StudioAddButton.vue` | `resources/js/Technologies/Studio/Components/StudioAddButton.vue:28-33,85-100` | `allowedTypes/handleSubmit` | عرض/كتابة/شجرة | allowedTypes = Object.entries(allowedVisualMap(visualMap))؛ handleSubmit يبث insert-node بـtype/title/time | StudioLayout handleInsertNode (490-493) |
| 22 | `nodeTypeLabels.ts` | `resources/js/types/nodeTypeLabels.ts:4-23` | `CONTENT_NODE_LABELS/contentNodeLabel` | عرض | تسميات عربية للأنواع التسعة فقط؛ contentNodeLabel تعيد «عقدة» لنوع غير معروف | Books/Reader Index:205؛ TreeItem:50,159 |
| 23 | `visualMapGuard.js` | `resources/js/Technologies/Studio/Composables/visualMapGuard.js:11-36` | `isAllowedContentNodeType/allowedVisualMap` | عرض/كتابة/تفويض | Set من CONTENT_NODE_TYPES التسعة؛ allowedVisualMap يبقي مفاتيح هذه الأنواع فقط ويرفض EditorNodeType الـ18 وأي نوع غير معروف | StudioAddButton:29؛ useStudioContentProcess:40-45؛ EditorStore:294-303 |
| 24 | `treeDisplay.js` | `resources/js/types/treeDisplay.js:9-31` | `nodeDepth/nodeIsLeaf` | عرض/شجرة | depth/is_leaf من الباكند هما المصدر؛ fallback = level/childrenCount عند غياب الحقل فقط | TreeItem:138-167؛ HierarchyTreeItem:89-96 |
| 25 | `studioContracts.ts` | `resources/js/types/studioContracts.ts:11-43,101-130` | `CONTENT_NODE_TYPES/EDITOR_NODE_TYPES/SaveNodeRequest` | عقد/تفويض | 9 أنواع صفوف مقابل 18 نوع محرر داخل content_json؛ عقود حفظ studio وbook-children | visualMapGuard/nodeTypeLabels |
| 26 | `useEditorSave.js` | `resources/js/Technologies/Editor/Composables/useEditorSave.js:4-47` | `useEditorSave/startAutoSave` | كتابة/حفظ تلقائي | autosave كل 30s عند hasUnsavedChanges وليس isSaving؛ يستدعي store.save({mode:autosave,silent:true}) | StudioLayout:37 |
| 27 | `Books/Reader/Index.vue` | `resources/js/Pages/Books/Reader/Index.vue:205,216-224` | `contentNodeLabel/content_blocks` | عرض/قراءة | يعرض التسمية العربية للنوع، ويمرر content_blocks إلى TiptapEditor للقراءة فقط | books.reader |
| 28 | `Books/Reader/TreeItem.vue` | `resources/js/Pages/Books/Reader/TreeItem.vue:116,138-167` | `contentNodeLabel/displayDepth/nodeIsLeaf` | عرض/قراءة/شجرة | displayDepth من nodeDepth وis_leaf يحسم hasChildren؛ التسمية من contentNodeLabel | books.reader sidebar |
| 29 | `StudioLayout.vue` | `resources/js/Technologies/Studio/StudioLayout.vue:39-125,127-177,531,766-777` | `useStudioLock/useVersionSummaries/history` | قفل/نسخ/عرض | يحجز ويحرر قفل العقدة بتسلسل، يجلب الملخصات عند فتح السجل، ويمررها إلى VersionHistoryPanel مع StudioLockStatus | studio.show |
| 30 | `book_pdf.blade.php` | `resources/views/exports/book_pdf.blade.php:61` | `item->content_blocks` | عرض/قراءة | foreach على content_blocks لتوليد PDF | GET /api/books/{book}/export/pdf |

> **توزيع الأنواع في `consumers.csv` كاملاً:** `service` 34 · `ui` 29 · `controller` 22 · `model` 15 · `command` 8 · `ai-adapter` 7 · `observer` 5 · `ai-tool` 4 · `route` 4 · `database` 4 · `job` 3 · `ai-agent` 2 · `provider` 2 · `seeder` 2 · `trait` 1 · `ai-service` 1 · `view` 1 · `gate` 1 = **145**.

---

## 3. `c97fa38` — `depth`/`is_leaf`/`path` من الباكند إلى الشجرة

**القاعدة:** `depth` و`is_leaf` القادمان من الباكند هما المصدر؛ `treeDisplay.js` احتياط فقط عند غياب الحقل.

### 3.1 الباكند هو مصدر الحقول
- `EntityContentService::getHierarchy` يضمّن `depth` و`is_leaf` و`path` في `select` (`app/Services/EntityContentService.php:171`).
- `BookContentService::getHierarchy` يضمّن الأعمدة الثلاثة (`app/Services/BookContentService.php:55`).
- `BookContentController@show` يحوّلها إلى `depth: int` و`is_leaf: bool` و`path: string` في `initialHierarchy` (`app/Http/Controllers/BookContentController.php:50-52`).

### 3.2 احتياط `treeDisplay.js`
- `nodeDepth(node, fallbackLevel)` يعيد `node.depth` فقط إذا كان `Number.isInteger`، وإلا `fallbackLevel` (`resources/js/types/treeDisplay.js:9-15`).
- `nodeIsLeaf(node, childrenCount)` يعيد `node.is_leaf` فقط إذا كان boolean، وإلا `childrenCount === 0` (`resources/js/types/treeDisplay.js:25-31`).

### 3.3 الجذور
- `Books/Reader/Index.vue` يفلتر `Number.isInteger(item.depth) ? item.depth === 0 : !item.parent_id` (`resources/js/Pages/Books/Reader/Index.vue:371`).
- `HierarchySidebar.vue` يستخدم نفس القاعدة (`resources/js/Technologies/Common/HierarchySidebar.vue:91`).
- `TreeItem.vue` يستخدم `nodeDepth` للعرض (`:139`) و`nodeIsLeaf` لتحديد `hasChildren` (`:167`)؛ لكن بناء `localChildren` ما زال بـ`parent_id` (`:155-160`).
- `HierarchyTreeItem.vue` يستخدم `nodeDepth` (`:90`) و`nodeIsLeaf` (`:96`)؛ والأطفال يفلترون بـ`parent_id` (`:92-94`).

### 3.4 `StudioLayout` و`path`
- `StudioLayout.vue` يمرر `depth: c.depth` و`is_leaf: c.is_leaf` و`path: c.path` إلى `availableNodes` من `entity.children` ومن `_legacy.hierarchy` (`resources/js/Technologies/Studio/StudioLayout.vue:346-348` و`:358-360`).
- `path` يظهر في **حمولة العرض** فقط؛ لا يوجد أي منطق شجرة يقرأه في الواجهة. الشجرة الفعلية في Studio هي `availableNodes` المسطّحة (قائمة منسدلة، `:335-396`)، وليست شجرة أب/ابن.
- **فجوة اتساق:** `TableOfContents.vue` في Reader العام ما زال يبني الشجرة من `parent_id` فقط (`resources/js/Technologies/Reader/UI/TableOfContents.vue:26` و`:52` و`:81-83`) ولم يستخدم `depth` كما فعلت شجرة الكتب/Common.

---

## 4. `1941385` — 9 أنواع صفوف مقابل 18 نوع محرر

### 4.1 الأنواع والتسميات
- `CONTENT_NODE_TYPES` تسعة فقط: `sub-book, volume, part, bab, chapter, folio, page, segment, scene` (`resources/js/types/studioContracts.ts:11-21`).
- `CONTENT_NODE_LABELS` تسميات هذه التسعة فقط (`resources/js/types/nodeTypeLabels.ts:4-14`)، و`contentNodeLabel` تعيد «عقدة» لأي نوع غير معروف (`:17-23`).
- في المقابل `EDITOR_NODE_TYPES` ثمانية عشر نوعاً تعيش داخل `content_json` فقط: `section, qism, masalah, paragraph, page_break_anchor, quranic_verse, hadith, athar, heritage_poetry, scientific_footnote, blockquote, isnad_chain, segment_link, cross_entity_link, matn, sharh, hashiyah, taqrir` (`resources/js/types/studioContracts.ts:24-43`). **لا تخلط بين المجموعتين.**

### 4.2 الحارس
- `isAllowedContentNodeType(type)` يفحص عضوية `Set(CONTENT_NODE_TYPES)` (`resources/js/Technologies/Studio/Composables/visualMapGuard.js:11-13`).
- `allowedVisualMap(visualMap)` يمرّ على الأنواع التسعة فقط ويُبقي ما وُجد منها، ويرفض أي نوع محرر أو غير معروف (`:22-36`).
- الاستخدام:
  - `StudioAddButton.allowedTypes = Object.entries(allowedVisualMap(props.visualMap))` (`resources/js/Technologies/Studio/Components/StudioAddButton.vue:28-33`).
  - `useStudioContentProcess.insertNode` يرفض النوع إن لم يمرّ الحارس أو لم يوجد في `visual_map` (`resources/js/Technologies/Studio/Composables/useStudioContentProcess.js:40-45`).
  - `EditorStore.insertNode` يفحص النوع و`allowedVisualMap` قبل الإدراج (`resources/js/Technologies/Store/EditorStore.js:294-303`).
- الباكند يرسل `visual_map` كمجموعة فرعية حسب نوع الكيان: book 5، manuscript 2، audio 1، video 2 (`app/Enums/ContentNodeType.php:32-55` و`:58-80`). الحارس يبقي التسعة كحد أقصى، فلا يسمح بأنواع المحرر الـ18 حتى لو تسرّبت من الباكند.

> **ملاحظة:** `EditorStore.insertNode` مُصدَّر (`resources/js/Technologies/Store/EditorStore.js:334`) لكن لا مستدعي إنتاجي له في `resources/js` خارج الاختبارات؛ مسار الإضافة الفعلي هو `StudioAddButton → useStudioContentProcess.insertNode → POST studio.nodes.store`.

---

## 5. مسارا الكتابة ومسارا الاسترجاع

### 5.1 `studio.save` عبر `NodeSaveService` (كتابة محتوى داخل معاملة)

| العنصر | الدليل |
|---|---|
| المسار | `POST /studio/{type}/{slug}/{childId?}/save` (`routes/web.php:96`)؛ العرض الكامل يمرر `childId=full` |
| الواجهة | `EditorStore.save` يبني `child_id/title/content/html_content/plain_text/json_content` ويضيف `save_mode` و`lock_token` (`resources/js/Technologies/Store/EditorStore.js:168-224`) |
| إلزام القفل | الحفظ المفرد يُرفض محلياً بلا `lock_token` مطابق (`EditorStore.js:152-158`)؛ والباكند يفرض `requireLock=true` (`UnifiedEditorController.php:238-255`) |
| المتحكم | `UnifiedEditorController@save` (`:149-267`)؛ يحوّل `content` إلى `content_html`، و`json_content` إلى `content_json`، ويقبل `summary`/`change_summary` (`:200-236`) |
| الخدمة | `NodeSaveService::save` داخل `DB::transaction` (`app/Services/Studio/NodeSaveService.php:35-102`) |
| الكتابة | `ContentNode::query()->whereKey(...)->update([...])` (`:78-89`) — **query builder**: يتجاوز casts/observers/mutators، ولا يمرّ عبر محفّزات الشجرة لأن `parent_id` ليس في التحديث |
| الإحصاءات | `word_count`/`char_count`/`reading_time_minutes`/`content_hash=sha256(plain_text)` (`:74-88`) |
| المراجعة | عند `save_mode=milestone` فقط ينادي `NodeRevisionService::createMilestone` (`:93-95`) |
| الاستجابة | `revision` أو `revisions[]` (`UnifiedEditorController.php:257-266` و`:440-459`) |

- **`lock_token`/`save_mode`/`summary`:** كلها اختيارية في التحقق (`UnifiedEditorController.php:151-163`)؛ لكن `lock_token` يصبح إلزامياً عملياً في الحفظ المفرد (`NodeSaveService.php:49-51` مع `requireLock=true`). `save_mode` قيمته `autosave|milestone` (`:159`)، والافتراضي `autosave` (`:234`). `summary` يصل إلى `change_summary` في المراجعة (`NodeSaveService.php:228-233` و`NodeRevisionService.php:77`)؛ **لا حقل `summary` في حمولة `EditorStore` الحالية**، لذا مراجعات واجهة Studio تُسجَّل بلا وصف.
- **العرض الكامل:** `handleFullViewSave` يحفظ كل طفل عبر `NodeSaveService` بـ`requireLock=false` (`UnifiedEditorController.php:273-462`، والنداء `:431-438`). إذا مُرّر `lock_token` فيجب تمرير `lock_node_id` وإلا 422 (`:289-297` و`:307-314`)، والرمز يُطبَّق على عقدة واحدة فقط (`:424-428`).
- **أثر تجاوز النموذج:** `ContentNodeObserver::saved` يعتمد على أحداث Eloquent (`app/Observers/ContentNodeObserver.php:11-30`)؛ وبما أن `NodeSaveService` يحدّث بـquery builder، فلا يُطلق `IndexContentNodeJob` عند الحفظ من Studio (فجوة فهرسة RAG، §8).

### 5.2 `api.books.contents.reorder` عبر `BookContentService::updateOrder` (كتابة شجرة ذرية)

| العنصر | الدليل |
|---|---|
| الواجهة | `TreeItem.onDragEnd` يبني `items[{id, order, parent_id}]` ويرسلها (`resources/js/Pages/Books/Reader/TreeItem.vue:186-204`) |
| المسار | `POST /api/books/{book}/contents/reorder` (`routes/api.php:41`) |
| المتحكم | `BookContentOrderController@update` يتحقق من `items.*.id/order/parent_id` ويفوّض الخدمة (`app/Http/Controllers/Api/BookContentOrderController.php:24-36`) |
| الخدمة | `BookContentService::updateOrder` داخل معاملة، تتحقق من ملكية العقدة للكتاب وتحفظ `parent_id/order` الحاليين عند غيابهما (`app/Services/BookContentService.php:98-124`) |
| النقل | `SELECT move_content_node(?::uuid, ?::uuid, ?::integer)` (`:118-121`) — **المستدعي الإنتاجي الوحيد** للدالة |
| الدالة | `move_content_node` الجديدة تقفل العقدة/الأب، تفحص same-entity والدورة، وتعيد كتابة `path/depth/order` للفرع وتضبط `is_leaf` (`database/migrations/2026_12_03_000001_replace_move_content_node_function.php:22-155`؛ المسارات `:109-127`؛ الأوراق `:130-145`) |

- هذا المسار **لا يكتب محتوى** (`content_html`/`content_json`/`plain_text`)؛ يكتب الشجرة والترتيب فقط.
- `TreeItem` يرسل أطفال العقدة المباشرين فقط، والتحقق من same-entity/الدورة يقع في الدالة لا في الواجهة (`TreeItem.vue:188-192`).

### 5.3 مسارا استرجاع النسخ

1. **استرجاع برقم مستقر (الحالي):** `VersionHistoryPanel` → `useVersionHistory.restore` (`resources/js/Technologies/Studio/Composables/useVersionHistory.js:120-173`) → `POST .../versions/{versionNumber}/restore` (`routes/web.php:102-104`) → `restoreVersionByNumber` (`UnifiedEditorController.php:534-579`) → `NodeVersionService::find` + `toRestorePayload` (`app/Services/Studio/NodeVersionService.php:61-90`) → `NodeSaveService::save` بـ`requireLock=true` (`:562-569`).
2. **استرجاع بالفهرس (مهجور/قديم):** `POST .../restore/{versionIndex}` → `restoreVersion` (`UnifiedEditorController.php:621-657`) يقرأ accessor `versions` ثم يحوّل الفهرس إلى رقم مستقر؛ و`POST /api/book-children/{id}/restore/{version?}` → `BookContentController::restoreVersion` (`app/Http/Controllers/BookContentController.php:150-185`) يقرأ accessor نفسه ويمرر **`content_json` فقط** إلى `NodeSaveService` (`:169-176`)، فلا يُسترجع `content_html`/`plain_text` من المراجعة.
- عرض السجل: `GET .../versions` (`indexVersions`، `UnifiedEditorController.php:467-489`) و`GET .../versions/{n}` (`showVersion`، `:494-529`)؛ والواجهة تجلب الملخصات عند الطلب عبر `useVersionSummaries.load` (`resources/js/Technologies/Studio/Composables/useVersionSummaries.js:48-100`).

---

## 6. أسماء الحقول كما تصل للواجهة

| الاسم في الواجهة | ما هو فعلاً | الدليل |
|---|---|---|
| `content_blocks` | accessor = `content_json` (وليس عموداً) | `app/Models/ContentNode.php:329-332`؛ cast `content_json => array` (`:91`) |
| `content` | accessor = `content_html ?? plain_text` | `app/Models/ContentNode.php:305-308` |
| `html_content` | accessor = `content_html` | `app/Models/ContentNode.php:316-319` |
| `_id` | accessor = `id` نصيّاً | `app/Models/ContentNode.php:269-277` |
| `start_time` / `end_time` / `folio_number` / `image_url` | accessors من `metadata` ومضافة إلى `$appends` | `app/Traits/HasNodeMetadata.php:60-121`؛ `app/Models/ContentNode.php:96` |

- `BookContentController@show` يرسل `content_blocks` من accessor (`app/Http/Controllers/BookContentController.php:36`)، و`getChildContent` مثله (`:65`). `BookContentService::addChild` يكتب `content_json` من `content_blocks` (`app/Services/BookContentService.php:43`).
- `content_json` في النموذج مصفوفة (cast)، لذلك تمريره إلى `TiptapEditor` لا يحتاج `JSON.parse`؛ `NodeRevision.content_json` أيضاً cast array (`app/Models/NodeRevision.php:39-41`).
- `StudioLayout` لا يقرأ `content_blocks`؛ يقرأ `contentNode.content` ثم `content_html` (`StudioLayout.vue:205`). Reader الكتب هو من يقرأ `content_blocks` (`Books/Reader/Index.vue:216-224`).
- `folio_number` و`start_time` ليسا عمودين في `content_nodes`؛ هما accessors من `metadata` (`HasNodeMetadata.php:60-121`)، ويُضافان تلقائياً إلى تسلسل النموذج عبر `$appends` (`ContentNode.php:96`).

---

## 7. الأقفال وسجل النسخ في الواجهة

- **القفل:** `StudioLockService` TTL=45s ونبضة=30s (`app/Services/Studio/StudioLockService.php:17-19`). الواجهة تحجز تلقائياً عند تحميل العقدة وتحرر عند التبديل/الخروج (`StudioLayout.vue:53-59` و`:83-125` و`:222` و`:235-240`).
- **العقدة القابلة للقفل:** `resolveStudioLockNodeId` يعيد `null` في العرض الكامل أو إذا لم يكن المعرّف UUID؛ يفضّل `currentContentNode.id` ثم `contentNode.id` ثم `_legacy` ثم `activeChildId` (`useStudioLock.js:14-36`). النمط في `:6`.
- **الحفظ المفرد:** يرفض بلا قفل مطابق (`EditorStore.js:152-158`)، ويعرض تعارض 423 (`:274-282`). `StudioLockStatus` يعرض acquiring/locked/conflict/error مع `expires_at` وزر إعادة المحاولة (`StudioLockStatus.vue:5-39` و`:42-121`).
- **سجل النسخ:** زر السجل معطّل في العرض الكامل أو عند غياب عقدة مفردة (`StudioLayout.vue:127-139`)؛ و`VersionHistoryPanel` يعطّل الاسترجاع بلا قفل مطابق (`VersionHistoryPanel.vue:33-37`) ويستدعي `restore` (`:60-72`).
- **حدود مقصودة:** العرض الكامل يُحفظ بلا إلزام قفل (`UnifiedEditorController.php:430-438`)، ولا يوجد قفل على مستوى المستند؛ تعليق B4 يوضح أن `lock_token` يخص عقدة `lock_node_id` وحدها (`:289-297`).

---

## 8. الفجوات

1. **لا صفحة مستقلة لـ`ContentNode`.** لا `Pages/ContentNodes/*` ولا مسار `content-nodes`؛ العقدة prop داخل Studio/Reader.
2. **`content_json` غير مرسوم في Reader العام.** `ReaderClient` يمرر `:content="props.content"` إلى `ContentView` (`ReaderClient.vue:246-249`)، لكن `ContentView` يرسم `v-html="html"` فقط (`ContentView.vue:23`)؛ JSON القادم من `ReaderController.php:71` يُهمَل في العرض القياسي.
3. **مسارا قراءة مختلفان.** `books.reader` يستخدم `Books/Reader/Index.vue` مع `content_blocks` (`BookContentController.php:42-56`)، و`reader.show` يستخدم `ReaderClient.vue` مع `html_content` (`ReaderController.php:104-116`).
4. **`Pages/Reader/Show.vue` غير مستخدم.** `ReaderController.php:104` يعرض `Technologies/Reader/ReaderClient` مباشرة.
5. **ثلاث تسميات للمحتوى:** `content_blocks` في Books، و`content`/`content_html` في Studio، و`content` (JSON) + `html_content` في Reader (`ContentNode.php:305-332`)؛ أي تغيير في شكل العقدة يحتاج تعديل ثلاثة مسارات عرض.
6. **ازدواج `_id`/`id`.** `StudioLayout` يستخدم `c._id || c.id` (`:340`)، و`ReaderStore` يستخدم `(n._id || n.id)` (`:60`)، و`TreeItem` يقارن `String(parent_id) === String(item.id)` (`:158`). اختلاف النوع أو غياب `_id` يفكك الشجرة.
7. **`ReaderStore.savePosition` يرسل `entity_type` غير متوافق.** يرسل `this.entity.type` (`ReaderStore.js:117`)، و`Entity::getTypeAttribute` يعيد `class_basename` أي `Book` وليس alias `book` (`app/Models/Entity.php:99-103`)؛ ثم `ReaderController@savePosition` يفعل `Relation::getMorphedModel('Book') ?? 'Book'` (`ReaderController.php:133-134`).
8. **قفل الواجهة موجود لكنه ليس شاملاً.** الحفظ المفرد ملزم بالقفل (`EditorStore.js:152-158`)، أما العرض الكامل فيُحفظ بلا قفل (`UnifiedEditorController.php:430-438`)، ولا قفل متعدد العقد. كما أن `resolveStudioLockNodeId` يرفض غير UUID (`useStudioLock.js:27-33`)، فالتنقل بالـslug لا يقفل حتى يُحمَّل `currentContentNode.id`.
9. **سجل النسخ موجود لكن باسترجاع غير متماثل.** لوحة السجل تسترجع برقم مستقر عبر `NodeSaveService` (`UnifiedEditorController.php:534-579`)، بينما `api.book-children.restore` يمرر `content_json` فقط (`BookContentController.php:169-176`)، و`studio.restore` القديم ما زال مسجلاً (`routes/web.php:108`) ويعتمد على accessor `versions` (`UnifiedEditorController.php:638-645`).
10. **لا حقل `summary` في واجهة الحفظ.** `EditorStore.save` لا يرسل `summary` (`EditorStore.js:168-224`)، وزر الحفظ يرسل `mode:'milestone'` فقط (`StudioLayout.vue:701-706`)؛ لذلك `change_summary` غالباً `null` (`NodeRevisionService.php:77`).
11. **`content_hash` لا يرى تغييرات HTML فقط.** البصمة `sha256(plain_text)` (`NodeRevisionService.php:54`)، فإن تغيّر التنسيق/HTML دون النص لا تُنشأ مراجعة (مقارنة `:62-64`).
12. **`getVersionsAttribute` خطر N+1.** يستعلم `node_revisions` في كل نداء بلا حد، ويفكّ JSON مرتين لكل صف (`ContentNode.php:240-262`)؛ يُستدعى من الاسترجاع القديم (`UnifiedEditorController.php:639`)، ومن `BookContentController.php:163`، ومرة في `UpdateContentNodeTool.php:119`.
13. **`NodeSaveService` يتجاوز `ContentNodeObserver`.** التحديث بـquery builder (`NodeSaveService.php:78-89`) لا يطلق `saved`، فلا يُجدَّل فهرس RAG عند الحفظ من Studio، بخلاف الحفظ عبر Eloquent (`ContentNodeObserver.php:11-30`).
14. **السحب في Studio غائب.** السحب الوحيد في `Books/Reader/TreeItem.onDragEnd` (`TreeItem.vue:186-204`)؛ `updateOrder` أصبح ذرياً عبر `move_content_node` (`BookContentService.php:118-121`) لكن الواجهة لا تتحقق من same-entity/الدورة، والدالة ترفضهما (`000001:68-78`).
15. **الشجرة في Studio ليست شجرة.** `availableNodes` قائمة مسطحة في dropdown (`StudioLayout.vue:335-396`) تنسخ `depth/is_leaf/path` (`:346-360`) لكنها لا تستخدمها لبناء أب/ابن، و`path` لا يدخل أي منطق.
16. **`TableOfContents` لم يُحدَّث مع `c97fa38`.** ما زال `parent_id` فقط (`TableOfContents.vue:26,52,81-83`)، بخلاف `Books/Reader` و`Common`.
17. **وسم نوع الكيان في رأس Studio مضلّل.** القالب يعرض `manuscript ? مخطوط : (audio ? صوت : فيديو)` (`StudioLayout.vue:520`)، فكتاب `book` يظهر «فيديو»، والـprop معلّق كـ`'manuscript' | 'audio' | 'video'` (`:19`).
18. **`ziggy.js` المولّد قديم.** الملف الملتزم (`resources/js/ziggy.js:1`) لا يضم `studio.versions.*` ولا `api.studio.locks.*`؛ سكربتا `build`/`dev` يعيدان توليده عبر `php artisan ziggy:generate` (`package.json:6-7`)، فيجب عدم الاعتماد على النسخة الملتزمة قبل البناء.

---

## 9. أدلة سريعة

| # | الدليل | الأمر/الموضع |
|---|---|---|
| 1 | 30 صف UI/View من 145 | `python3` على `consumers.csv`: 29 `ui` + 1 `view` |
| 2 | `c97fa38` | `git show --stat c97fa38` = 11 ملفاً؛ منها `treeDisplay.js` و`TreePayloadTest.php` |
| 3 | `1941385` | `git show --stat 1941385` = 9 ملفات؛ منها `visualMapGuard.js` و`nodeTypeLabels.ts` |
| 4 | 9 أنواع صفوف / 18 نوع محرر | `studioContracts.ts:11-21` مقابل `:24-43` |
| 5 | لا صفحة ContentNode | `find resources/js -iname '*contentnode*'` = صفر؛ لا مورد `content-nodes` |
| 6 | `content_json` غير مرسوم في Reader | `ReaderClient.vue:246-249`؛ `ContentView.vue:23` |
| 7 | مسارا الكتابة | `NodeSaveService.php:78-89` (query builder) مقابل `BookContentService.php:118-121` (`move_content_node`) |
| 8 | استرجاع غير متماثل | `UnifiedEditorController.php:534-579` مقابل `BookContentController.php:169-176` |
| 9 | قفل الواجهة | `useStudioLock.js:176-255`؛ `EditorStore.js:152-158`؛ `StudioLockStatus.vue:42-121` |
| 10 | خطر N+1 | `ContentNode.php:240-262`؛ ثلاثة مستدعين: `UnifiedEditorController:639`، `BookContentController:163`، `UpdateContentNodeTool:119` |
| 11 | تجاوز المراقب | `NodeSaveService.php:78-89` مقابل `ContentNodeObserver.php:11-30` |
| 12 | الحالة الحية | `content_nodes=32` (14 chapter، 10 part، 7 sub-book، 1 segment)؛ `node_revisions=0`؛ `studio_locks=0` |

> **منهج التحقق:** قراءة فقط من `7c5155b` (لقطة الكود + المشروع)، و`python3 csv` للتحقق من بنية `consumers.csv` (رأس + 145 صفاً × 10 أعمدة، كلها مقتبسة). لم تُشغَّل اختبارات ولا مايجريشنات ولا بذر، ولم يُعدَّل أي ملف في المشروع.

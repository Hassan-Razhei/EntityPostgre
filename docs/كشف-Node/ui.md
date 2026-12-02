# واجهات `ContentNode` — Studio / Reader / التصدير

> **النطاق:** هذا الملف يوثّق **أين تظهر عقدة `ContentNode` في الواجهة**، وأي حقول تُقرأ/تُكتب، وأي مسارات تصل بها، والفجوات. لا يعيد تحليل أصل النموذج أو تاريخه، ولا يحلل أي نموذج شقيق ككشف مستقل.
>
> **المصدر الأساسي:** `docs/كشف-Node/consumers.csv` — صفوف `kind=ui` (**14**) + `kind=view` (**1**) = **15 صفاً**.
>
> **الحالة:** لا توجد صفحة مستقلة باسم `ContentNode` ولا `Pages/ContentNodes/*`؛ العقدة تظهر كـ**prop/كائن** داخل Studio أو Reader.

---

## 1. خريطة الشاشات

| الشاشة | المسار | المُتحكِّم | المكوّن الجذري | أين تظهر العقدة |
|---|---|---|---|---|
| Studio الموحّد | `GET /studio/{type}/{slug}/{childId?}` | `UnifiedEditorController@show` | `Technologies/Studio/StudioLayout.vue` | prop `contentNode` + `entity.children` + `_legacy.contentNode` |
| محرر Studio | `/studio/...` | — | `Studio/Panes/EditorPane.vue` → `Editor/EditorClient.vue` | `store.currentContentNode` (العنوان + `start_time`) |
| Reader العام | `GET /reader/{type}/{slug}/{childId?}` | `ReaderController@show` | `Technologies/Reader/ReaderClient.vue` | props `content` + `html_content` + `hierarchy` + `siblings_content` |
| Reader الكتب | `GET /books/{book}/reader/{child?}` | `BookContentController@show` | `Pages/Books/Reader/Index.vue` | `initialContent.content_blocks` + `hierarchy[].parent_id` |
| شجرة Studio/Reader | — | — | `Technologies/Common/HierarchySidebar.vue` + `HierarchyTreeItem.vue` | `parent_id` فقط |
| تصدير PDF | `GET /api/books/{book}/export/pdf` | `BookExportController` | `resources/views/exports/book_pdf.blade.php` | `content_blocks` |
| صفحة `Pages/Reader/Show.vue` | **غير مستخدمة من المسار الحالي** | — | — | `ReaderController:104` يعرض `ReaderClient` مباشرة |

- **لا يوجد** `Pages/ContentNodes/Index.vue` أو `Show.vue` أو `Edit.vue`، ولا مسار `content-nodes`. الدليل: `find resources/js -iname '*contentnode*'` = صفر، و`routes/web.php` لا يضم مورد `content-nodes`.
- صفحة `Books/Editor/EditorContainer.vue` ليست مساراً مستقلاً للعقدة؛ المحرر يمر عبر `StudioLayout`.

---

## 2. صفوف CSV (15 صفاً)

| # | المكوّن | الملف:السطر | الحقول/الرمز | الاستهلاك | العملية | المسار |
|---:|---|---|---|---|---|---|
| 1 | `StudioLayout.vue` | `resources/js/Technologies/Studio/StudioLayout.vue:22-67` | `contentNode` · `editorContent` · `fullContent` · `content` / `content_html` | عرض/قراءة | يحمّل العقدة إلى Pinia، ويعرض النص، ويطلب `seek` حسب `start_time` | `/studio/{type}/{slug}` |
| 2 | `EditorStore.js` | `resources/js/Technologies/Store/EditorStore.js:32-45` | `loadDocument` | قراءة/عرض | يبني `currentContentNode` من `content` أو `content_html`/`html_content` | Studio UI |
| 3 | `EditorStore.js` | `resources/js/Technologies/Store/EditorStore.js:197-204` | `save` | كتابة | يرسل `studio.save` ويحدّث `currentContentNode.content_html` محلياً بعد النجاح | `POST /studio/{type}/{slug}/{childId}/save` |
| 4 | `useStudioContentProcess.js` | `resources/js/Technologies/Studio/Composables/useStudioContentProcess.js:36-79` | `insertNode` | كتابة/شجرة | يرسل `type/title/time/parent_id` ثم `router.reload` | `POST /studio/{type}/{slug}/nodes` |
| 5 | `TiptapEditor.vue` | `resources/js/Technologies/Editor/Core/TiptapEditor.vue:306` | `mark.attrs.content_json` | قراءة | يقرأ `content_json` من marks الحاشية العلمية | Studio/Reader editor |
| 6 | `ReaderStore.js` | `resources/js/Technologies/Reader/Core/ReaderStore.js:54-61` | `hierarchy` · `activeChildId` | قراءة/شجرة | يخزّن `hierarchy` ويحدد العقدة النشطة بـ `_id`/`id` | Reader |
| 7 | `ReaderStore.js` | `resources/js/Technologies/Reader/Core/ReaderStore.js:113-125` | `savePosition` | كتابة (موضع قراءة) | يرسل `entity_id` · `entity_type` · `node_slug` · `scroll_offset` | `POST /api/reader/position` |
| 8 | `ReaderClient.vue` | `resources/js/Technologies/Reader/ReaderClient.vue:16-24` | `content` · `html_content` · `hierarchy` · `siblings_content` | عرض/قراءة | يعرض `html_content` عبر `ContentView`، و`hierarchy` عبر TOC/MediaSync | `/reader/{type}/{slug}` |
| 9 | `TableOfContents.vue` | `resources/js/Technologies/Reader/UI/TableOfContents.vue:13-88` | `treeData` · `filteredHierarchy` | قراءة/شجرة | يبني الشجرة من `parent_id` ويصعد الآباء للبحث | Reader |
| 10 | `Books/Reader/Index.vue` | `resources/js/Pages/Books/Reader/Index.vue:217-223` | `content_blocks` | عرض/قراءة | يعرض `TiptapEditor` بقيمة `content_blocks` أو fallback وصفي | `books.reader` |
| 11 | `Books/Reader/Index.vue` | `resources/js/Pages/Books/Reader/Index.vue:362-371` | `rootItems` · `flattenedHierarchy` | قراءة/شجرة | يفلتر الجذور بـ `!parent_id` ويرتب بـ `order` | `books.reader` |
| 12 | `Books/Reader/TreeItem.vue` | `resources/js/Pages/Books/Reader/TreeItem.vue:170-215` | `onDragEnd` | قراءة/كتابة/شجرة | يبني `items` ويكتب `order` + `parent_id` | `POST /api/books/{book}/contents/reorder` |
| 13 | `HierarchySidebar.vue` | `resources/js/Technologies/Common/HierarchySidebar.vue:90-97` | `rootItems` | قراءة/شجرة | يفلتر `hierarchy` على `parent_id` | Studio/Reader sidebar |
| 14 | `HierarchyTreeItem.vue` | `resources/js/Technologies/Common/HierarchyTreeItem.vue:90-92` | `children` | قراءة/شجرة | يفلتر `allItems` حسب `parent_id` | Studio/Reader sidebar |
| 15 | `book_pdf.blade.php` | `resources/views/exports/book_pdf.blade.php:61` | `item->content_blocks` | عرض/قراءة | `foreach` على `content_blocks` لتوليد PDF | `GET /api/books/{book}/export/pdf` |

---

## 3. أين تظهر العقدة وحقولها

### 3.0 تعريف الحقول كما تصل للواجهة

| الاسم في الواجهة | ما هو فعلاً | الدليل |
|---|---|---|
| `content` | accessor = `content_html ?? plain_text` | `app/Models/ContentNode.php:297-300` |
| `html_content` | accessor = `content_html` | `:308-316` |
| `content_blocks` | accessor = `content_json` (وليس عموداً) | `:321-329` |
| `_id` | accessor = `id` نصيّاً | `:263-292` |
| `start_time` / `end_time` / `folio_number` / `image_url` | accessors من `metadata` | `app/Traits/HasNodeMetadata.php:60-122` |

### 3.1 Studio — `StudioLayout.vue`

`UnifiedEditorController@show` يمرر:

| Prop | المحتوى | الدليل |
|---|---|---|
| `contentNode` | كائن العقدة الكامل (ما لم يكن العرض كاملاً) | `UnifiedEditorController.php:120-131` |
| `activeChildId` | `id` العقدة النشطة أو `null` | `:132` |
| `editorContent` | `content_html` أو `plain_text` أو HTML الكامل | `:65-72` |
| `fullContent` | تجميع كل العقد (`aggregateFullContent`) | `:49` |
| `entity.children` | كل العقد التابعة (محمّلة من العلاقة) | `:84-88` |
| `_legacy.contentNode` / `_legacy.hierarchy` | توافق خلفي من `prepareEditorData` | `:118-135` |

الحقول التي تصل فعلياً إلى `contentNode`:
- الأساسية: `id`, `_id` (appended), `entity_type`, `entity_id`, `parent_id`, `type`, `title`, `slug`, `order`.
- المحتوى: `content_html`, `plain_text`, `content_json`, `content` (appended = `content_html ?? plain_text`), `html_content` (appended).
- الوسائط/المخطوطات: `start_time`, `end_time`, `folio_number`, `image_url` (كلها appended من `metadata`).
- البيانات: `metadata` (JSONB)، و`is_manually_edited` عبر accessor عند الطلب.

> `StudioLayout` لا يقرأ `content_json` مباشرة؛ يقرأ `contentNode.content` ثم `content_html` ثم `editorContent` (`:55`). المحرر نفسه يتعامل مع HTML عبر `EditorClient`، بينما `json_content` يُرسل عند الحفظ فقط.

### 3.2 Reader العام — `ReaderClient.vue`

`ReaderController@show` يمرر:

| Prop | المصدر | الحقول |
|---|---|---|
| `content` | `node->content_json` أو `['type'=>'doc','content'=>[]]` | TipTap JSON |
| `html_content` | `node->content_html ?? plain_text` | HTML |
| `hierarchy` | `$entity->children` (نماذج كاملة) | `id`, `_id`, `parent_id`, `type`, `title`, `slug`, `order`, `start_time`, `end_time`, `content`, `metadata` |
| `siblings_content` | صفحات المخطوطة | `id`, `slug`, `title`, `content` (=`content_json`), `html_content`, `metadata` |
| `activeChildId` / `activeSlug` | العقدة النشطة | — |
| `readingPosition` | `ReadingPositionService` | `node_slug`, `scroll_offset`, `timestamp` |

- `ContentView.vue` يستقبل `content` و`html` لكنه **يرسم `html` فقط** عبر `v-html` (`ContentView.vue:5,23`).
- `MediaSync.vue` (صوت/فيديو) يقرأ `hierarchy[].content` و`start_time/end_time` (`MediaSync.vue:22-25,107-111`).
- `TableOfContents.vue` يقرأ `parent_id` فقط لبناء الشجرة (`:26,52,81-83`).

### 3.3 Reader الكتب — `Books/Reader/Index.vue`

- `BookContentController@show` يمرر `initialContent = {id,title,type,content_blocks,metadata}` و`initialHierarchy = {id,parent_id,type,title,order}` (`BookContentController.php:31-49`).
- عند اختيار عقدة: `GET /book-contents/{child}` يعيد `content_blocks`, `title`, `type`, `metadata` (`:58-65`).
- `TiptapEditor` يُعرض بوضع `:editable="false"` مع `content_blocks` (`Index.vue:216-220`).
- السحب/الإفلات في `TreeItem.vue` يرسل `order` + `parent_id` إلى `api.books.contents.reorder` (`:200-208`).

### 3.4 التصدير

- `exportToMarkdown` و`exportToWord` يقرآن `$item->content_blocks` (`BookExportController.php:54,84`).
- `book_pdf.blade.php` يكرر على `content_blocks` (`:61`).

---

## 4. من يقرأ/يكتب `content_json` / `content_html` من الواجهة؟

### 4.1 القراءة

| الحقل | من يقرأه في الواجهة | كيف |
|---|---|---|
| `content_html` | `StudioLayout` · `EditorStore.loadDocument` · `EditorClient` · `ContentView` · `MediaSync` | `contentNode.content` → `content_html`؛ `ContentView` يرسم `html` |
| `content_json` | `Books/Reader/Index.vue` عبر `content_blocks` · `TiptapEditor` (حاشية) · `ReaderClient` يمرره كـ`content` | `content_blocks` accessor = `content_json`؛ `ContentView` لا يستخدمه |
| `plain_text` | `Books/Reader` fallback · `MediaSync` fallback · `StudioLayout` fallback | `content_html ?? plain_text` |
| `parent_id` | `TableOfContents` · `HierarchySidebar` · `HierarchyTreeItem` · `Books/Reader/Index` · `TreeItem` | بناء الشجرة والجذور |
| `order` | `Books/Reader/Index` · `TreeItem` · `StudioLayout` (ترتيب القائمة) | ترتيب العرض |
| `start_time` / `end_time` | `StudioLayout` · `EditorClient` · `MediaSync` | seek/مزامنة الصوت |

### 4.2 الكتابة

| الواجهة | ما ترسله | إلى أين | ملاحظة |
|---|---|---|---|
| `EditorStore.save` | `child_id`, `title`, `content`, `html_content`, `plain_text`, `json_content` | `POST /studio/{type}/{slug}/{childId}/save` | `json_content` = `editor.getJSON()` (`EditorStore.js:150-157`) |
| `EditorStore.save` (Full View) | `segments[].json` | نفس المسار مع `childId=full` | يوزّع الحفظ على الأبناء (`:159-195`) |
| `useStudioContentProcess.insertNode` | `type`, `title`, `time`, `parent_id` | `POST /studio/{type}/{slug}/nodes` | لا يرسل محتوى |
| `TreeItem.onDragEnd` | `items[].id`, `order`, `parent_id` | `POST /api/books/{book}/contents/reorder` | يكتب `parent_id` مباشرة بلا `move_content_node` |
| `ReaderStore.savePosition` | `entity_id`, `entity_type`, `node_slug`, `scroll_offset`, `timestamp` | `POST /api/reader/position` | لا يكتب في `content_nodes` |
| `StudioAddButton` | `type`, `title`, `time` | عبر `insertNode` | أنواع من `visual_map` |

> الواجهة **لا تكتب** `content_json` أو `content_html` مباشرة إلى قاعدة البيانات؛ كل الكتابة تمر عبر `studio.save` / `studio.nodes.store` / `reorder`.

---

## 5. المسارات المستخدمة من الواجهة

| Route name | URI | من يستدعيه في الواجهة |
|---|---|---|
| `studio.show` | `GET /studio/{type}/{slug}/{childId?}` | `StudioLayout` (روابط القائمة/التنقل) |
| `studio.save` | `POST /studio/{type}/{slug}/{childId?}/save` | `EditorStore.save` |
| `studio.nodes.store` | `POST /studio/{type}/{slug}/nodes` | `useStudioContentProcess.insertNode` |
| `studio.restore` | `POST /studio/{type}/{slug}/{childId}/restore/{versionIndex}` | **لا مستدعي UI مرصود** |
| `api.book-children.save` | `POST /api/book-children/{id}/save` | **لا مستدعي UI مرصود** |
| `api.book-children.restore` | `POST /api/book-children/{id}/restore/{version?}` | **لا مستدعي UI مرصود** |
| `api.books.contents.reorder` | `POST /api/books/{book}/contents/reorder` | `TreeItem.onDragEnd` |
| `books.reader` | `GET /books/{book}/reader/{child?}` | `Books/Reader/Index.vue` (روابط الفصل) |
| `book-contents.show` | `GET /book-contents/{child}` | `Books/Reader/Index.vue:392` |
| `reader.show` | `GET /reader/{type}/{slug}/{childId?}` | `ReaderStore.navigate` (`:72`) |
| `reader.search` | `GET /reader/{type}/{slug}/search` | `SearchPanel.vue:27` |
| `reader.save-position` | `POST /api/reader/position` | `ReaderStore.savePosition` |
| `books.editor` / `manuscripts.editor` / `audios.editor` / `videos.editor` | `GET /{entity}/{id}/editor/{child}` | `HasEditor` → `StudioLayout` |
| `books.export` / `book-children.export` | `GET /api/.../export/{format}` | زر/رابط تصدير إن وُجد؛ القالب `book_pdf.blade.php` |

---

## 6. الفجوات

1. **لا صفحة مستقلة لـ`ContentNode`.** لا `Pages/ContentNodes/*` ولا `content-nodes` route. العقدة دائماً prop داخل `StudioLayout` أو `ReaderClient`/`Books/Reader`. (`find resources/js -iname '*contentnode*'` = صفر.)

2. **`content_json` غير مستخدم في Reader العام.** `ReaderClient` يمرر `:content="props.content"` إلى `ContentView` (`ReaderClient.vue:248`)، لكن `ContentView` يعرّف `content` ولا يرسمه؛ يرسم `v-html="html"` فقط (`ContentView.vue:5,23`). النتيجة: JSON القادم من `ReaderController:71` يُهمَل في العرض القياسي.

3. **مسارا قراءة مختلفان.** `books.reader` يستخدم `Books/Reader/Index.vue` مع `content_blocks` + `TiptapEditor`، بينما `reader.show` يستخدم `ReaderClient.vue` مع `html_content`. نفس العقدة تُعرض بشكلين مختلفين حسب الرابط.

4. **صفحة `Pages/Reader/Show.vue` غير مستخدمة.** `ReaderController@show` يعرض `Inertia::render('Technologies/Reader/ReaderClient')` مباشرة (`:104`)، والصفحة `Pages/Reader/Show.vue` لا تُستدعى من أي مسار. كما أنها تفتقد `siblings_content` و`isFullView` و`activeChildId` التي يمررها المتحكم.

5. **`content_blocks` / `content_json` / `content_html` ثلاث تسميات لنفس المحتوى.** الواجهة تتعامل مع `content_blocks` في `Books/Reader`، و`content`/`content_html` في Studio، و`content` (JSON) + `html_content` في Reader. هذا يجعل أي تغيير في شكل العقدة يحتاج تعديل ثلاثة مسارات عرض.

6. **`_id` و`id` معاً.** `StudioLayout` و`TableOfContents` و`ReaderStore` تستخدم `n._id || n.id`، و`TreeItem` يقارن `String(parent_id) === String(item.id)`. أي اختلاف في نوع القيمة (UUID/string) أو غياب `_id` يسبب فشل ربط الشجرة. والـ`parent_id` في Reader يأتي من `$entity->children` (نماذج كاملة) بينما في Studio من `getHierarchy` (select محدود).

7. **`ReaderStore.savePosition` يرسل `entity_type` غير متوافق.** يرسل `this.entity.type || this.entity.get_morph_class` (`ReaderStore.js:117`)، و`Entity::getTypeAttribute` يعيد `class_basename` أي `Book` وليس alias `book`. ثم `ReaderController@savePosition` يفعل `Relation::getMorphedModel('Book') ?? 'Book'` ويستدعي `'Book'::findOrFail` (`:133-134`) — أي فشل في حل الكيان. (المسار يحتاج `get_morph_class` أو تطبيع lowercase.)

8. **لا واجهة أقفال تحرير.** لا ذكر لـ`studio_locks` أو `lock_token` في `EditorStore.save` أو `StudioLayout`، ولا مؤشر «عقدة مقفلة». الحفظ يرسل `child_id` فقط. (`grep studio_lock resources/js` = صفر.)

9. **لا واجهة سجل نسخ/استرجاع.** مسارا `studio.restore` و`api.book-children.restore` موجودان في الخلفية، لكن لا مكوّن واجهة يستدعيهما؛ `grep restore` في `resources/js` لا يجد استدعاءً لعقدة/فصل. المستخدم لا يرى تاريخ `node_revisions` ولا يضغط «استرجاع».

10. **لا نقل/سحب في Studio.** السحب الوحيد هو `TreeItem.onDragEnd` داخل `Books/Reader`، ويكتب `parent_id` مباشرة عبر `updateOrder` (لا `move_content_node`). لا يوجد drag/drop في `StudioLayout`، ولا تحقق من الدوران/ same-entity في الواجهة.

11. **`StudioLayout` يعلّق أن `type` هو `manuscript|audio|video`** (`:14`) بينما المسار يمرر `book` أيضاً. لا يسبب خطأً لأن القيمة تُمرر كـString، لكنه تعليق مضلّل لعقد الكتب.

12. **`content_json` كحاشية فقط في Tiptap.** `TiptapEditor.vue:306` يقرأ `content_json` من `mark.attrs` (حاشية علمية) وليس من العقدة؛ لا يوجد محرر JSON مباشر للعقدة في الواجهة.

---

## 7. أدلة سريعة

| # | الدليل | الأمر/الموضع |
|---|---|---|
| 1 | 15 صف UI/View | `python3` على `consumers.csv` = 14 `ui` + 1 `view` |
| 2 | لا صفحة ContentNode | `find resources/js -iname '*contentnode*'` = صفر؛ `grep content-nodes routes` = لا مورد |
| 3 | `content_json` غير مرسوم في Reader | `ReaderClient.vue:248` يمرره؛ `ContentView.vue:5,23` يرسم `html` فقط |
| 4 | `Pages/Reader/Show.vue` غير مستخدم | `ReaderController.php:104` يعرض `ReaderClient` مباشرة؛ لا `Inertia::render('Pages/Reader/Show')` |
| 5 | لا استدعاء restore من UI | `grep -rn "studio.restore\|book-children.restore" resources/js` = لا نتائج |
| 6 | لا أقفال في UI | `grep -rn "studio_lock\|lock_token" resources/js` = صفر |
| 7 | سحب الشجرة يكتب `parent_id` مباشرة | `TreeItem.vue:200-208` → `BookContentService::updateOrder` |
| 8 | خطأ `entity_type` المحتمل | `ReaderStore.js:117` + `ReaderController.php:133-134` |

# بطاقة الصنف — `ContentNode` (9 أقسام)

> **الدور:** عقدة محتوى شجرية لكل أصل — **ليست `Entity`**. **الأساس:** `46f2c275` — V8 — 2026-11-30 — `Node-المثالي.php` 329 سطراً — `sha256 bf19d7311040ab6f363a34d5959edac81cc8b3074e23e06699611b1e8736865e`.
> **الملف الكامل:** `per-model/C/disclosure.md` · **الكشف المصدر:** `docs/كشف-Node/الكشف-الشامل.md`.

## 1. الهوية
`class ContentNode extends Model` (`app/Models/ContentNode.php:32`) — **8/8 نسخ**. 8 blobs؛ 31 عموداً في `content_nodes`. لا `Node.php`، ولا `implements INodeContract` في أي نسخة.

## 2. المخطط والعقد
- `$table = 'content_nodes'` (`:44`).
- `$fillable` = 31 مدخلاً: 16 لها أعمدة + 15 بلا أعمدة (`:48-51`).
- `$casts` = `order:integer`, `content_json:array`, `metadata:array`.
- `$appends` = `_id, start_time, end_time, image_url, folio_number, content, html_content`.
- `parent_id` FK ذاتي `DEFERRABLE INITIALLY DEFERRED` (`000030:80-84`)؛ `path LTREE` + GiST (`:77,93`).
- `entity_type` CHECK بـ4 قيم فقط: `book/manuscript/audio/video` (`:28,89`).

## 3. الوراثة والسمات
- **`extends Model` لا `Entity`** → **0/51 عضو موروث من `Entity`**.
- السمات: `HasFactory`, `HasUuids`, `SoftDeletes`, `HasNodeMetadata` (`:34`).
- 6 تشابهات أسماء فقط: `$fillable`, `$appends`, `booted()`, `children()`, `docblock`, `namespace` — ليست وراثة.
- `HasNodeMetadata` غير موجودة في `Entity`؛ هي مصدر 24 عضواً «منقولاً» في المصفوفة.

## 4. العلاقات
`entity()` (`morphTo`)، `book/audio/video/manuscript()` (belongsTo عبر `entity_id` بلا قيد نوع)، `parent()`, `children()`, `recursiveChildren()` — 8 علاقات. `versions` accessor إلى `node_revisions` وليست علاقة.

## 5. الملكية السطحية
- يملك: 31 عموداً + 40 عضواً خاصاً في `inheritance.csv` + 24 accessor/mutator إضافية في السمة (تصنّفها المصفوفة `منقول`).
- **5 تظليلات مباشرة**: `folio_number`, `page_number`, `transcription_status`, `is_manually_edited`, `last_editor_id` — accessors تقرأ/تكتب `metadata` فتعزل الأعمدة.
- **تظليل دلالي**: `start_time`/`end_time` مقابل `start_ms`/`end_ms`.
- `content`/`content_blocks`/`json_content`/`html_content` aliases لا أعمدة.

## 6. المستهلكون
82 صف اختبار في 29 ملفاً؛ 142 اختباراً تلمس `ContentNode`؛ 45 شُغّلت (211 تأكيداً). `BookContentService:76-86` يكتب `parent_id` مباشرة. `move_content_node()` = **0 مستدعٍ PHP**.

## 7. النسخة المثالية
`Node-المثالي.php`: **59/59 صالح**، **0 مضاف**، **40 مستبعداً** (24 منقولة إلى السمة + 15 fillable بلا عمود + 1 cast)، 329 سطراً، `php -l` ناجح، بلا `implements`.

## 8. الفجوات
1. `INodeContract`/`UnifiedNodeContract` غائب: 0 ملف/0 `implements`.
2. 5 تظليلات مباشرة تعزل أعمدة حقيقية.
3. `path`/`depth`/`is_leaf` معطّلة: 0/51 مسار، و`move_content_node()` بلا مستدعٍ.
4. `content_json` بشكلين: مصفوفة كتل في القاعدة مقابل `{"type":"doc"}` في العقد/الاختبارات.
5. `entity_type` 4 قيم مقابل 21 alias في `morphMap` (17 مرفوضة).
6. 4 جداول بلا كاتب: `node_revisions`, `studio_locks`, `pending_tree_operations`, `node_redirects`.
7. `content_chunks`: 45 صفاً، 0 embedding.

## 9. الأدلة
`ContentNode.php:32,34,44,48-51` · `000030:28,77,80-84,89,93` · `docs/كشف-Node/schema.md §1,§6` · `docs/كشف-Node/shadowing.md §1-4` · `docs/كشف-Node/contract-gap.md §1-4` · `inheritance.csv` (85 صفاً) · `family-matrix.csv` (56 صفاً).

# شجرة `ContentNode`: `parent_id` · `path`/`ltree` · `move_content_node()` — الوكيل N3

> **النطاق:** بنية الشجرة في `content_nodes`، دالة النقل، المحفّزات، وحالة الكتابة الفعلية.
> **المصدر الحيّ:** قاعدة `entity_adapter` على PostgreSQL (استعلامات `psql` فقط، بلا تعديل).
> **المصدر التاريخي:** `postgre` commit `5563536` → `310b7de` → `13a379e`.
> **حدود:** لا كشف لأصل/شقيق.

---

## 0. الخلاصة

| السؤال | الجواب | الدليل |
|---|---|---|
| هل `parent_id` هو مصدر الحقيقة للشجرة؟ | **نعم عملياً** — 44 من 51 عقدة لها أب | `count(parent_id)=44` |
| هل `parent_id` قيد ذاتي؟ | نعم: `FOREIGN KEY (parent_id) REFERENCES content_nodes(id)` | `000030:80-84` |
| هل هو `DEFERRABLE`؟ | **نعم: `DEFERRABLE INITIALLY DEFERRED`** | `pg_constraint` + `000030:83` |
| هل `path` عمود حقيقي؟ | نعم: **`LTREE`** + فهرس GiST | `000030:77,93` + `information_schema` |
| من يكتب `path`؟ | **لا أحد في PHP**؛ فقط دالة `move_content_node()` (SQL) | `git grep "path"` في `app/` = لا كتابة |
| هل `path` مملوء؟ | **لا: 0 من 51** | `count(path)=0` |
| هل `move_content_node()` تُستدعى من PHP؟ | **لا** — لا نتيجة في `app/`, `routes/`, `tests/`, `database/` | `git grep` |
| هل `depth`/`is_leaf` محسوبان؟ | **لا** — كل الصفوف `depth=0`, `is_leaf=false` | استعلام توزيع |
| ماذا يحدث عند إعادة الترتيب من الواجهة؟ | كتابة `parent_id` مباشرة عبر Query Builder، بلا `path` | `BookContentService.php:76-86` |

**الحكم:** الشجرة تعمل فعلياً بـ`parent_id` وحده. `path`/`ltree` بُنية جاهزة في SQL لكنها **معطّلة** لأن `move_content_node()` لا تُستدعى، و`depth`/`is_leaf`/التتالي الناعم تعتمد عليها فلا تعمل. `pending_tree_operations` غير قابل للوصول عملياً.

---

## 1. `parent_id`

### 1.1 التعريف

```php
// database/migrations/2026_01_01_000030_create_content_nodes_table.php:30
$table->uuid('parent_id')->nullable()->comment('العقدة الأب');
```

```sql
-- 000030:79-84 (PostgreSQL فقط)
ALTER TABLE content_nodes
    ADD CONSTRAINT content_nodes_parent_id_fkey
    FOREIGN KEY (parent_id) REFERENCES content_nodes(id)
    ON DELETE NO ACTION DEFERRABLE INITIALLY DEFERRED
```

### 1.2 هل هو `DEFERRABLE`؟ — أدلة قطعية

**الدليل 1 — كود الترحيل:** `000030:83` ينصّ حرفياً على `DEFERRABLE INITIALLY DEFERRED`.

**الدليل 2 — القاعدة الحيّة (`pg_constraint`):**
```
content_nodes_parent_id_fkey | FOREIGN KEY (parent_id) REFERENCES content_nodes(id) DEFERRABLE INITIALLY DEFERRED
```
(لاحظ أن PostgreSQL لا يُظهر `ON DELETE NO ACTION` لأنه الافتراضي.)

**الدليل 3 — التاريخ:** النسخة القديمة `5563536` كانت `->onDelete('cascade')` بلا تأجيل (FK عادي). التأجيل أُدخل في `310b7de` مع إعادة بناء المخطط.

**الأثر:** يمكن إدخال/تحديث عقدة تشير إلى أب يُدرَج في نفس المعاملة قبل الأب، ويُتحقّق القيد عند `COMMIT`. هذا يخدم لصق الشجرة دفعة واحدة، لكنه **لا يحمي من الحلقات** (FK لا يكشف الدوران).

### 1.3 العلاقات والفهارس

- `parent()`: `belongsTo(ContentNode::class, 'parent_id')` — `app/Models/ContentNode.php:184-187`.
- `children()`: `hasMany(...)->orderBy('order')` — `:192-195`.
- `recursiveChildren()`: تحميل متداخل بالـEloquent (`:200-203`)، لا CTE.
- الفهرس: `idx_content_nodes_parent (parent_id, order)` (`000030:68`).
- `ON DELETE NO ACTION`: حذف أب له أبناء يفشل على مستوى القاعدة، إلا إذا حُذف الأبناء أولاً. الحذف في التطبيق ناعم (`SoftDeletes`) عبر `deleted_at`.

---

## 2. `path` و`ltree`

### 2.1 التعريف

| البند | القيمة | الدليل |
|---|---|---|
| النوع | `LTREE` على PostgreSQL، و`text` على غير PostgreSQL | `000030:31-33,77` |
| Null | نعم | `information_schema` |
| الترتيب الفعلي | العمود **31 والأخير** (يُضاف بـ`ALTER` بعد `Schema::create`) | `000030:77` |
| الفهرس | `CREATE INDEX idx_content_nodes_path_gist ON content_nodes USING GIST (path)` | `000030:93` |
| الامتداد | `ltree 1.3` مثبّت في قاعدة العمل | `pg_extension` |
| إنشاء الامتداد | **غير موجود في أي ترحيل** | `git grep "CREATE EXTENSION"` = لا نتائج |

### 2.2 من يكتبه؟

**لا يوجد كاتب PHP.** تحقّق:

```bash
git grep -n "'path'\|\"path\"\|->path" -- app
```
كل النتائج مسارات ملفات/طلبات (`Storage::path`, `request()->url()`)، ولا واحدة منها تكتب `content_nodes.path`.

الكاتب الوحيد المحتمل هو دالة SQL `move_content_node()` (`000048:81-113`):

```sql
UPDATE content_nodes SET parent_id = p_new_parent_id, path = v_new_path, "order" = v_final_order, updated_at = NOW() WHERE id = p_node_id;
-- ثم للأبناء:
UPDATE content_nodes
SET path = v_new_path || subpath(path, nlevel(v_old_path)), updated_at = NOW()
WHERE entity_id = v_entity_id AND path <@ v_old_path AND id <> p_node_id;
```

وبما أن الدالة لا تُستدعى (القسم 3)، يبقى `path` فارغاً دائماً: **0 من 51 صفاً**.

### 2.3 أثر الفراغ

- الفهرس GiST موجود لكنه لا يخدم أي استعلام (كل القيم `NULL`).
- محفّز الحذف الناعم المتتالي `fn_sync_content_node_soft_delete` لا يعمل: يشترط `IF NEW.path IS NOT NULL` (`000048:128`, `:154`)، لذلك **لا تتتالى الحذوفات على الأبناء**.
- دالة الصندوق الصادر `fn_process_pending_tree_operations_batch` تعتمد `path <@ root_path` (`000049:45`)، فلا تجد شيئاً.
- لا توجد أي قراءة إنتاجية لـ`path` في PHP؛ الاستعلامات تستخدم `parent_id`/`order`.

---

## 3. `move_content_node()`

### 3.1 التعريف (SQL)

```sql
CREATE OR REPLACE FUNCTION move_content_node(
    p_node_id UUID,
    p_new_parent_id UUID,
    p_new_order INTEGER DEFAULT NULL
) RETURNS VOID
```
الملف: `database/migrations/2026_01_01_000048_create_node_utility_functions.php:37-116`.

**المنطق:**

1. `SELECT entity_id, path ... FOR UPDATE` — قفل العقدة، وخطأ `P0002` إن لم توجد.
2. `pg_advisory_xact_lock(fn_generate_entity_lock_key('content_node_tree', entity_id))` — قفل شجري لكل أصل.
3. التحقق أن الأب الجديد ضمن **نفس `entity_id`**، وإلا `check_violation`.
4. منع الدوران: `v_new_parent_path <@ v_old_path` → `check_violation`.
5. بناء المسار الجديد: `parent_path || replace(node_uuid,'-','_')::ltree`، أو الجذر وحده.
6. إن كان المسار الجديد = القديم → `RETURN` (تحسين ضد التحديث الكاذب).
7. حساب `order` تلقائياً (`MAX(order)+1`) إن لم يُمرَّر.
8. تحديث العقدة، ثم تحديث مسارات كل الأبناء بـ`subpath(path, nlevel(v_old_path))`.

**الاعتماديات:** `fn_generate_entity_lock_key()` (`000048:20-26`, `hashtextextended`)، `nlevel`, `subpath`, `<@`.

### 3.2 هل تُستدعى من PHP؟ — **لا**

```bash
git grep -n "move_content_node" -- app routes tests database config
```
النتائج:
- `.agent/database/entity_database_content_blueprint*.md` — وثائق تصميم فقط.
- `database/migrations/2026_01_01_000048_create_node_utility_functions.php` — التعريف و`DROP`.

**لا يوجد أي استدعاء** في `app/` أو `routes/` أو `tests/` أو أي خدمة/مهمة/أمر.

### 3.3 البديل الفعلي في التطبيق (يكسر العقد)

`app/Services/BookContentService.php:76-86`:

```php
foreach ($items as $item) {
    $book->nodes()->where('id', $item['id'])->update([
        'order' => $item['order'],
        'parent_id' => $item['parent_id'] ?? null,
    ]);
}
```

- يستدعيه `Api\BookContentOrderController::update()` (`app/Http/Controllers/Api/BookContentOrderController.php:33`).
- يكتب `parent_id` **مباشرة** دون `move_content_node()`، ودون تحديث `path`، ودون التحقق من same-entity/الدوران.
- لا يحدّث `depth` أو `is_leaf` أيضاً.

كذلك `EntityContentService::addNode()` يمرّر `parent_id` عند الإنشاء (`app/Services/EntityContentService.php:40-53`) دون حساب `path`/`depth`.

### 3.4 فجوات العقد

| المطلوب دستورياً | الواقع |
|---|---|
| حظر UPDATE مباشر لـ`parent_id` | غير مطبَّق: `BookContentService` يفعلها |
| إلزام `move_content_node()` لكل سحب/إفلات | غير مطبَّق: صفر استدعاء |
| إعادة حساب `path` للأبناء | لا يحدث |
| تحديث `depth`/`is_leaf` | لا يحدث |

---

## 4. `depth` و`is_leaf`

- التعريف: `depth integer NOT NULL DEFAULT 0` + فهرس؛ `is_leaf boolean NOT NULL DEFAULT false` (`000030:34-35`).
- **لا كاتب لهما.** `move_content_node()` لا يحدّث `depth` ولا `is_leaf`، و`BookContentService` لا يحدّثهما.
- القيمة الفعلية: كل الصفوف `depth=0`, `is_leaf=false` (استعلام: `select depth,is_leaf,count(*) ... group by 1,2` → `0|f|51`).
- `EntityContentService::getDepth()` يحسب العمق **وقت القراءة** بالمشي على `parent_id` (`app/Services/EntityContentService.php:392-405`)، متجاهلاً العمود.

---

## 5. المحفّزات المتعلقة بالشجرة

| المحفّز | الجدول | الحدث | الوظيفة | الحالة |
|---|---|---|---|---|
| `trg_sync_content_node_soft_delete` | `content_nodes` | `AFTER UPDATE OF deleted_at` عندما تتغيّر | `fn_sync_content_node_soft_delete()` — تتالي حذف/استعادة الأبناء | **موجود لكنه خامل** لأن `path` فارغ |
| `trg_auto_version_node_revisions` | `node_revisions` | `BEFORE INSERT` | `trg_assign_node_revision_version()` — ترقيم تلقائي | يعمل |
| `trg_prevent_cyclic_block_lineage` | `block_lineage` | `BEFORE INSERT OR UPDATE` | منع حلقات النسب | جاهز، بلا بيانات |
| `trg_auto_reconcile_knowledge_links` | `block_lineage` | `AFTER INSERT` | تحديث `knowledge_links` عند تغيّر الـanchor | جاهز، بلا بيانات |

**تفصيل محفّز الحذف الناعم** (`000048:117-193`):

```sql
IF COALESCE(current_setting('entity.cascade_in_progress', true), 'off') = 'on' THEN RETURN NEW; END IF;
IF (OLD.deleted_at IS NULL AND NEW.deleted_at IS NOT NULL) THEN
    IF NEW.path IS NOT NULL THEN
        SELECT COUNT(*) ... WHERE path <@ NEW.path AND id <> NEW.id AND deleted_at IS NULL;
        IF v_descendants_count <= 500 THEN
            UPDATE content_nodes SET deleted_at = NEW.deleted_at WHERE path <@ NEW.path ...;
        ELSE
            INSERT INTO pending_tree_operations (... 'soft_delete' ...);
        END IF;
    END IF;
END IF;
```

- مع `path = NULL` يدخل الشرط الخارجي (`deleted_at` تغيّر) لكن `IF NEW.path IS NOT NULL` يفشل، فلا تتالي.
- عتبة 500 تفصل بين التحديث المباشر والإدراج في الصندوق الصادر.

---

## 6. `pending_tree_operations` (الصندوق الصادر)

| البند | القيمة |
|---|---|
| الأعمدة | `id` (bigserial)، `entity_type`، `entity_id`، `root_path` **LTREE NOT NULL**، `operation`، `deleted_at`، `status`، `attempts`، `last_error`، `created_at`، `processed_at` (11) |
| قيود | `operation IN ('soft_delete','restore','hard_delete')`، `status IN ('pending','processing','completed','failed')`، فهرس جزئي `(status, created_at) WHERE status='pending'` |
| المُنتِج | محفّز `fn_sync_content_node_soft_delete` فقط، بشرط `path IS NOT NULL` و`>500` سليل |
| المستهلِك | `fn_process_pending_tree_operations_batch(p_limit)` بـ`FOR UPDATE SKIP LOCKED` (`000049:18-77`) |
| مستدعٍ من PHP | **لا شيء** (`git grep "fn_process_pending_tree_operations_batch"` في `app/` = لا نتائج) |
| صفوف العمل | **0** |

**الحكم:** تصميم Outbox مكتمل على مستوى SQL لكنه **غير موصول** بالتطبيق: لا مُنتِج فعلي (بسبب `path` الفارغ) ولا مستهلك مجدول. النسخة القديمة لم تحتوِ هذا الجدول (أُضيف في `310b7de`).

---

## 7. تسلسل الشجرة كما يعمل فعلاً

```
POST /api/books/{book}/content-order   (BookContentOrderController)
        │
        ▼
BookContentService::updateOrder()
        │
        ├─ UPDATE content_nodes SET "order"=?, parent_id=?   ← تجاوز move_content_node
        │
        └─ (لا path، لا depth، لا is_leaf، لا فحص دوران/أصل)

قراءة الشجرة:
ContentNode::children()  /  getHierarchy()  /  recursiveChildren()
        └─ parent_id + order فقط
```

---

## 8. أوامر إثبات

```bash
# 1) قيد parent_id وتأجيله
psql -d entity_adapter -Atc "select pg_get_constraintdef(oid) from pg_constraint where conname='content_nodes_parent_id_fkey';"

# 2) نوع path وعدد غير الفارغ
psql -d entity_adapter -Atc "select data_type from information_schema.columns where table_name='content_nodes' and column_name='path';"
psql -d entity_adapter -Atc "select count(*), count(path), count(parent_id), max(depth) from content_nodes;"

# 3) غياب الاستدعاء من PHP
git grep -n "move_content_node" -- app routes tests database config
git grep -n "fn_process_pending_tree_operations_batch" -- app routes tests

# 4) وجود الدالة والمحفّز
psql -d entity_adapter -Atc "select proname, pg_get_function_identity_arguments(oid) from pg_proc where proname='move_content_node';"
psql -d entity_adapter -Atc "select tgname from pg_trigger where tgrelid='content_nodes'::regclass and not tgisinternal;"

# 5) تاريخ القيد
git --git-dir=/home/z/Documents/0-project/.git-refs/entity/postgre.git show 5563536:database/migrations/2026_01_01_000030_create_content_nodes_table.php | grep -n "parent_id"
```

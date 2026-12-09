# شجرة `ContentNode`: `parent_id` · `path`/`ltree` · `move_content_node()` — الوكيل N3

> **النطاق:** بنية الشجرة في `content_nodes`، دالة النقل، المحفّزات، وحالة الكتابة الفعلية.
> **المصدر الحالي:** لقطة الكود عند `HEAD = 7c5155b` (2026-12-08)، وقراءة فقط من قاعدة `entity_adapter` بتاريخ 2026-12-09.
> **المصدر التاريخي:** `postgre` commit `5563536` → `310b7de` → `13a379e` → `7b15979` → `320a0b9` → `650a58f` → `7c5155b`.
> **اختصارات:** `000030` = `2026_01_01_000030_create_content_nodes_table.php`، `000000` = `2026_12_03_000000_add_content_node_tree_triggers.php`، `000001` = `2026_12_03_000001_replace_move_content_node_function.php`، `000002` = `2026_12_03_000002_backfill_and_enforce_content_node_path.php`، `000048` = `2026_01_01_000048_create_node_utility_functions.php`، `000049` = `2026_01_01_000049_create_pending_tree_outbox_worker.php`.
> **حدود:** لا كشف لأصل/شقيق (`Book`/`Manuscript`/`Audio`/`Video`).

---

## 0. الخلاصة

| السؤال | الجواب | الدليل |
|---|---|---|
| هل `parent_id` مصدر الحقيقة العلائقي؟ | **نعم** — 24 من 32 عقدة لها أب، و`path` مشتق منه | `select count(parent_id)` |
| هل `path` عمود حقيقي؟ | نعم: **`LTREE NOT NULL`** على PostgreSQL بعد التعبئة، و`text` خارجه | `000030:31-33,77` + `000002:105` |
| هل `parent_id` قيد ذاتي؟ | نعم، وهو **`DEFERRABLE INITIALLY DEFERRED`** | `000030:80-84` + `pg_constraint` |
| هل `path` مملوء؟ | **نعم: 32 من 32** في لقطة 2026-12-09 | `count(path)` |
| من يكتب `path`؟ | محفّز `BEFORE INSERT`، ترحيل التعبئة، `move_content_node()`، وأمر الإصلاح `content:repair-tree` | `000000:23-58`؛ `000002:37-60`؛ `000001:80-128`؛ `RepairContentTree.php:140-155` |
| هل `move_content_node()` تُستدعى من PHP؟ | **نعم إنتاجياً**: `BookContentService::updateOrder` | `BookContentService.php:118-121` |
| كم استدعاء مباشر في الاختبارات؟ | **7** استدعاءات مباشرة | `ContentNodeMoveTest.php:48,115,185,228,286,353,358` |
| هل `depth`/`is_leaf` محسوبان؟ | نعم: محفّز الإدراج + التعبئة + النقل؛ اللقطة: `depth` 0..2 و15 ورقة | `000000:32-54`؛ `000002:53,95-103`؛ `000001:112-146` |
| ماذا يحدث عند إعادة الترتيب من الواجهة؟ | `updateOrder` تستدعي `move_content_node()` ولا تكتب `parent_id` مباشرة | `BookContentService.php:98-124` |
| هل الحارس يمنع التعديل المباشر؟ | نعم، ما لم يُفعَّل علم `entity.tree_move_in_progress='on'` | `000000:121-141` |

**الحكم:** الشجرة صارت **متكاملة على مستوى قاعدة البيانات**: `path`/`depth` مشتقان ومحميان بقيود، و`parent_id` محروس، والنقل يمر بدالة ذرية. تبقى فجوات تطبيقية/عقدية محدودة: عدم فحص تطابق الأصل في محفّز الإدراج، وإمكانية تجاوز الحارس بتفعيل العلم يدوياً، وعدم وجود قيد تفرّد على `(parent_id, order)`، وصندوق `pending_tree_operations` بلا مستهلك من PHP.

---

## 1. `parent_id` والحراسة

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
(PostgreSQL لا يُظهر `ON DELETE NO ACTION` لأنه الافتراضي.)

**الدليل 3 — التاريخ:** النسخة القديمة `5563536` كانت `->onDelete('cascade')` بلا تأجيل (FK عادي)؛ التأجيل أُدخل في `310b7de` مع إعادة بناء المخطط.

**الأثر:** يمكن تأجيل فحص الحذف إلى `COMMIT` (مفيد عند حذف أب وأبنائه في معاملة واحدة). أما الإدخال فالوضع مختلف: محفّز `BEFORE INSERT` (`000000:36-43`) يبحث عن الأب فوراً ويرفع `foreign_key_violation` إن لم يجده، لذلك **لا يمكن إدراج الابن قبل أبيه في نفس المعاملة رغم `DEFERRABLE`**. التأجيل يخدم ترتيب الحذف/التحديث، لا ترتيب الإدخال.

### 1.3 الحراسة (`trg_content_node_parent_id_guard`)

منذ `320a0b9` لم يبقَ تعديل `parent_id` مباشراً مسموحاً:

```sql
-- 000000:121-132 (الوظيفة)، و:138-141 (المحفّز)
IF OLD.parent_id IS DISTINCT FROM NEW.parent_id
   AND COALESCE(current_setting('entity.tree_move_in_progress', true), 'off') <> 'on' THEN
    RAISE EXCEPTION 'يُحظر تعديل parent_id مباشرة؛ استخدم move_content_node() ...'
        USING ERRCODE = 'check_violation';
END IF;
```

- المحفّز `BEFORE UPDATE OF parent_id` (`000000:138-141`).
- `move_content_node()` يفعّل العلم في بداية تنفيذه ويطفئه في النهاية/الاستثناء (`000001:40,105,148,151`)، فيمرّ تحديثه الداخلي.
- الاختبار `ContentNodeParentGuardTest` يثبت الرفض برمز `23514` عند التحديث المباشر (`tests/Feature/ContentNodes/ContentNodeParentGuardTest.php:18-57`)، ومروره بعد `set_config('entity.tree_move_in_progress','on',true)` (`:65-98`).

**فجوة متبقية:** أي جلسة تستطيع تفعيل العلم يدوياً ثم تعديل `parent_id` مباشرة (كما يفعل الاختبار الثاني). الحارس يمنع الخطأ العَرَضي لا الخبيث. كذلك **محفّز الإدراج لا يفحص تطابق `entity_type`/`entity_id`** بين الابن والأب؛ يفحص فقط وجود الأب وكون `path` غير فارغ (`000000:36-51`). فحص «نفس الأصل» موجود في `move_content_node()` فقط (`000001:68-70`)، ما يعني أن الإدراج المباشر قد يصل بابن إلى أب من أصل آخر.

### 1.4 العلاقات والفهارس

- `parent()`: `belongsTo(ContentNode::class, 'parent_id')` — `app/Models/ContentNode.php:202-205`.
- `children()`: `hasMany(...)->orderBy('order')` — `:210-213`.
- `recursiveChildren()`: تحميل متداخل بالـEloquent (`:218-221`)، لا CTE.
- الفهرس: `idx_content_nodes_parent (parent_id, order)` (`000030:68`).
- `ON DELETE NO ACTION` مع `DEFERRABLE`: حذف أب له أبناء يفشل عند `COMMIT` إذا بقوا، إلا إذا حُذف الأبناء في المعاملة نفسها؛ الحذف في التطبيق ناعم (`SoftDeletes`) عبر `deleted_at` فلا يمسّ FK.

---

## 2. `path` و`ltree`

### 2.1 التعريف

| البند | القيمة | الدليل |
|---|---|---|
| النوع | `LTREE` على PostgreSQL، و`text` على غير PostgreSQL | `000030:31-33,77` |
| Null | **لا على PostgreSQL** بعد التعبئة؛ نعم على غير PostgreSQL | `000002:105` |
| الترتيب الفعلي | العمود **31 والأخير** (يُضاف بـ`ALTER` بعد `Schema::create`) | `000030:77` + `information_schema` |
| الفهرس | `CREATE INDEX idx_content_nodes_path_gist ON content_nodes USING GIST (path)` | `000030:93` |
| القيود | `chk_content_nodes_path_depth (depth = nlevel(path)-1)` و`chk_content_nodes_depth_non_negative (depth >= 0)` | `000002:106-107` |
| الامتداد | `ltree 1.3` مثبّت في قاعدة العمل | `pg_extension` |
| إنشاء الامتداد | **غير موجود في أي ترحيل** | `grep "CREATE EXTENSION"` في `database/`, `app/`, `config/` = لا نتائج |

**صيغة المسار:** جذر = `replace(id::text,'-','_')`، وابن = `parent.path || replace(id::text,'-','_')` (`000000:30-51`, `000002:40-47`). مثال: `uuid_root.uuid_child` بفواصل نقطية بلا مسافات، وكل مقطع UUID بشرطات مستبدلة بشرطة سفلية.

### 2.2 من يكتبه؟ (أربعة مسارات فقط)

1. **محفّز الإدراج** `fn_content_node_before_write` (`000000:23-58`، ينفّذه `trg_content_node_before_write` عند `BEFORE INSERT`، `:64-67`):
   - `parent_id IS NULL` ⇒ `path = label(id)` و`depth = 0`;
   - وإلا يقرأ `path`/`depth` للأب، ويرفض الأب غير الموجود (`foreign_key_violation`) أو ذا `path` فارغ (`check_violation`)، ثم `path = parent.path || label(id)` و`depth = parent.depth + 1`;
   - يضبط `is_leaf = TRUE` دائماً عند الإدراج (ثم يصحّحه محفّز `AFTER INSERT` للأب).
2. **ترحيل التعبئة** `000002:37-60`: CTE تعاودية من الجذور تكتب `path` و`depth = nlevel(path)-1` لكل العقد القابلة للوصول. يسبقه فحص أيتام (`:18-34`)، ثم فحص قابلية الوصول/الدورات (`:62-84`)، ثم فحص بقاء `path` فارغاً (`:86-93`)، ثم ضبط `is_leaf` (`:96-103`)، وأخيراً `SET NOT NULL` والقيود (`:105-107`).
3. **دالة النقل** `move_content_node()` (`000001:80-128`): تعيد كتابة مسار العقدة المنقولة وكل شجرتها الفرعية، وتضبط العمق بمقدار الفرق.
4. **أمر الإصلاح** `content:repair-tree` (`app/Console/Commands/RepairContentTree.php:140-155`): يكتب `path`/`depth`/`is_leaf` مباشرة من CTE تعاودية، بعد فحص الأيتام والدورات (`:96-116`)، وهو أمر صيانة وليس مسار كتابة اعتيادي.

**لا يوجد كاتب PHP آخر لـ`path`**؛ `BookContentService` و`ContentNode` لا يكتبان العمود مباشرة.

### 2.3 حالة اللقطة وأثرها

- لقطة 2026-12-09: **32/32** صفاً لها `path`، منها **8 جذور** (`parent_id IS NULL`)، و**24** لها أب، و`max(depth)=2`، و**15** ورقة (`is_leaf=true`).
- GiST `idx_content_nodes_path_gist` أصبح قابلاً للاستخدام بعد امتلاء العمود (`000030:93`).
- `trg_sync_content_node_soft_delete` يعمل الآن: يشترط `NEW.path IS NOT NULL` (`000048:128,154`)، فكان خامداً قبل التعبئة وصار يتتالى على الأبناء عند الحذف الناعم. فوق 500 سليل يُدرج العملية في `pending_tree_operations` بدلاً من التحديث المباشر (`000048:137-150`).
- **أثر D13:** الترحيل `000002` طُبِّق والجدول فارغ (`content_nodes=0` وفق قياس 2026-12-01 في `docs/العائلة-الخماسية/README.md:34`؛ قرار D13 = لا إعادة بذر بلا موافقة). لذلك مرّت التعبئة على صفر صفوف، ونجح `SET NOT NULL` والقيود بلا مواجهة أيتام أو دورات. لكن الكود نفسه يحمل حرّاساً صريحة (`000002:29-34,79-84,88-93`) تُفشل الترحيل على قاعدة قديمة غير نظيفة؛ أي أن النجاح هنا **ليس ضماناً لصالحة الترحيل على بيانات تاريخية**.

---

## 3. `move_content_node()`

### 3.1 التعريف: العدد نفسه، الجسم تغيّر

**قبل `320a0b9`** (`000048:37-116`):

```sql
CREATE OR REPLACE FUNCTION move_content_node(
    p_node_id UUID,
    p_new_parent_id UUID,
    p_new_order INTEGER DEFAULT NULL
) RETURNS VOID
```

**بعد `320a0b9`** (`000001:22-156`):

```sql
CREATE OR REPLACE FUNCTION move_content_node(
    p_node_id UUID,
    p_new_parent_id UUID,
    p_new_order INTEGER DEFAULT NULL
) RETURNS VOID
```

**التوقيع لم يتغيّر: 3 وسائط قبل وبعد** (سطر التعريف `000048:37` وسطر التعريف الجديد `000001:22`؛ الوسائط في `000048:37-41` و`000001:22-26`). التغيير كله في الجسم. و`down()` في `000001:169-249` يعيد تعريف النسخة القديمة (بلا `depth`/`is_leaf`).

### 3.2 الجسم الجديد خطوة بخطوة

| الخطوة | الدليل |
|---|---|
| تفعيل علم النقل `entity.tree_move_in_progress='on'` لعبور حارس `parent_id` | `000001:40` |
| قفل العقدة `FOR UPDATE` وقراءة `entity_id`/`parent_id`/`path`؛ رفع `P0002` إن لم توجد | `000001:43-51` |
| قفل شجري لكل أصل عبر `pg_advisory_xact_lock(fn_generate_entity_lock_key('content_node_tree', entity_id))` | `000001:54-55` |
| قفل الأب الجديد `FOR UPDATE` ورفع `P0002` إن لم يوجد | `000001:57-66` |
| رفض الانتقال إلى أصل مختلف (`check_violation`) | `000001:68-70` |
| رفض الأب ذي `path` فارغ (`check_violation`) — حماية تكامل جديدة | `000001:72-74` |
| منع الدورة: `v_new_parent_path <@ v_old_path` ⇒ `check_violation` | `000001:76-78` |
| بناء المسار الجديد: `parent.path || label(id)` أو `label(id)` للجذر | `000001:80-83` |
| `v_new_depth := nlevel(v_new_path) - 1` | `000001:85` |
| حساب `order` تلقائياً `MAX(order)+1` إن لم يُمرَّر | `000001:87-95` |
| **حالة إعادة الترتيب فقط** (الأب نفسه): تحديث `order` والعودة دون مساس بـ`path`/`depth`/`is_leaf` | `000001:98-107` |
| تحديث العقدة: `parent_id`, `path`, `depth`, `order`, `updated_at` | `000001:109-115` |
| تحديث الشجرة الفرعية: `path = new_path \|\| subpath(path, nlevel(old_path))` و`depth = depth + (new_depth - old_depth)` | `000001:118-128` |
| إعادة حساب `is_leaf` للأب القديم (ورقة فقط إن لم يبقَ له أي ابن فيزيائي، بما فيهم المحذوف ناعماً) | `000001:130-139` |
| جعل الأب الجديد `is_leaf=false` | `000001:141-146` |
| إطفاء العلم في النجاح وفي `EXCEPTION` ثم `RAISE` | `000001:148-153` |

**ملاحظات دقيقة:**

- الدالة **لا تعيد ترقيم إخوة** ولا تفرض تفرّد `(parent_id, order)`؛ تكتفي بكتابة `order` الممرَّر أو `MAX+1`.
- `is_leaf` للعقدة المنقولة نفسها لا يُعاد حسابه في هذه الدالة؛ يُترك كما هو (الابن الورقة يبقى ورقة، والأب يبقى غير ورقة)، بينما يُضبط الأب الجديد إلى `false` ويُعاد حساب الأب القديم.
- في حالة إعادة الترتيب فقط (`same parent`) لا يُعاد حساب `path`/`depth` إطلاقاً، وهذا صحيح لأن الأب لم يتغيّر.
- الدالة لا تمنع نقل عقدة إلى أب محذوف ناعماً؛ لا شرط على `deleted_at` للأب.

### 3.3 المستدعون

**الإنتاج — مستدعٍ واحد فقط:**

```php
// app/Services/BookContentService.php:98-124
public function updateOrder(Book $book, array $items): void
{
    DB::transaction(function () use ($book, $items): void {
        foreach ($items as $index => $item) {
            $node = $book->nodes()->whereKey($item['id'] ?? null)->first();
            // ... التحقق من الملكية ...
            $parentId = array_key_exists('parent_id', $item)
                ? $item['parent_id']
                : $node->parent_id;
            $order = array_key_exists('order', $item) && $item['order'] !== null
                ? (int) $item['order']
                : (int) $node->order;

            DB::select(
                'SELECT move_content_node(?::uuid, ?::uuid, ?::integer)',
                [$node->id, $parentId, $order],
            );
        }
    });
}
```

- يستدعيه `Api\BookContentOrderController::update()` (`app/Http/Controllers/Api/BookContentOrderController.php:24-35`، الاستدعاء في `:33`).
- الاختبار `BookContentServiceOrderTest::it_delegates_writes_to_move_content_node_without_direct_updates` يثبت أن `updateOrder` تُصدر استدعاء `move_content_node` واحداً و**صفر** `UPDATE` مباشر (`tests/Feature/Services/BookContentServiceOrderTest.php:253-299`).
- **لم يعد صحيحاً** القول القديم إن الدالة غير مستدعاة من PHP.

**الاختبارات — 7 استدعاءات مباشرة** في `tests/Feature/ContentNodes/ContentNodeMoveTest.php` عند الأسطر `48, 115, 185, 228, 286, 353, 358` (تغطي النقل للجذر، النقل بين أبوين، رفض الدورة، رفض أصل مختلف، إعادة الترتيب فقط، وإعادة حساب `is_leaf` مع الأبناء المحذوفين ناعماً). هذه **اختبارات فقط** ولا تُنسب للإنتاج؛ N6 يوثّقها تفصيلاً.

**الاختبارات المساندة:** `ContentNodeParentGuardTest` (الحارس) و`BookContentServiceOrderTest` (تفويض الكتابة) و`ContentNodeTreeTest` (ثوابت `path`/`depth`) و`ContentTreeRepairTest` (أمر الإصلاح).

### 3.4 الفجوات المتبقية بعد الإصلاح

| البند | الواقع | الدليل |
|---|---|---|
| حظر UPDATE مباشر لـ`parent_id` | **مطبَّق** عبر المحفّز، إلا عند تفعيل العلم يدوياً | `000000:121-141` |
| إلزام `move_content_node()` لكل سحب/إفلات | **مطبَّق في مسار API** عبر `updateOrder` | `BookContentService.php:118-121` |
| إعادة حساب `path` للأبناء | **مطبَّق** | `000001:118-128` |
| تحديث `depth`/`is_leaf` | **مطبَّق** | `000001:112-146`؛ `000002:53,95-103` |
| تفرّد ترتيب الإخوة | **غير مطبَّق** (لا unique على `(parent_id, order)`) | `000030:68` فهرس عادي فقط |
| فحص نفس الأصل عند الإدراج المباشر | **غير مطبَّق** في المحفّز (موجود في النقل فقط) | `000000:36-51` مقابل `000001:68-70` |
| مستهلك `pending_tree_operations` | **غير موجود في PHP** | `000049:18-77`؛ `git grep` = لا نتائج |

---

## 4. `depth` و`is_leaf`

- التعريف: `depth integer NOT NULL DEFAULT 0` + فهرس؛ `is_leaf boolean NOT NULL DEFAULT false` (`000030:34-35`).
- **الكتّاب الآن:**
  - محفّز الإدراج يحسب `depth` من الأب ويضبط `is_leaf=true` للعقدة الجديدة (`000000:32-54`).
  - محفّز `AFTER INSERT` يجعل الأب `is_leaf=false` (`000000:70-82`).
  - ترحيل التعبئة يضبط `depth = nlevel(path)-1` ويعيد حساب `is_leaf` لكل الآباء (`000002:53,95-103`).
  - `move_content_node()` يحدّث عمق العقدة والشجرة الفرعية ويعيد ضبط أوراق الطرفين (`000001:112-146`).
  - `content:repair-tree` يعيد حسابهما عند الحاجة (`RepairContentTree.php:140-155`).
- **القيود:** `chk_content_nodes_path_depth` و`chk_content_nodes_depth_non_negative` يمنعان أي عمق لا يطابق `nlevel(path)-1` أو سالب (`000002:106-107`).
- **اللقطة (2026-12-09):** `min(depth)=0`, `max(depth)=2`, `is_leaf=true` لـ15 عقدة.
- `EntityContentService::getDepth()` ما زال يحسب العمق وقت القراءة بالمشي على `parent_id` (`app/Services/EntityContentService.php:410-425`)، لكن العمود أصبح متسقاً معه ومحمياً بقيد.
- **دلالة `is_leaf`:** تعني «لا أبناء فيزيائيين»، بما فيهم المحذوفون ناعماً (`000001:130` و`000002:95`). حذف ابن ناعماً لا يجعل الأب ورقة.

---

## 5. المحفّزات المتعلقة بالشجرة

| المحفّز | الجدول | الحدث | الوظيفة | الحالة |
|---|---|---|---|---|
| `trg_content_node_before_write` | `content_nodes` | `BEFORE INSERT` | `fn_content_node_before_write()` — يحسب `path`/`depth` من الأب ويضبط `is_leaf=true`، ويرفض أباً مفقوداً أو بلا مسار | **يعمل** (`000000:23-67`) |
| `trg_content_node_mark_parent_non_leaf` | `content_nodes` | `AFTER INSERT` | `fn_content_node_mark_parent_non_leaf()` — الأب ليس ورقة | **يعمل** (`000000:70-91`) |
| `trg_content_node_refresh_parent_leaf` | `content_nodes` | `AFTER DELETE` | `fn_content_node_refresh_parent_leaf()` — إعادة حساب ورقة الأب | **يعمل** (`000000:94-118`) |
| `trg_content_node_parent_id_guard` | `content_nodes` | `BEFORE UPDATE OF parent_id` | `fn_content_node_parent_id_guard()` — منع التعديل المباشر | **يعمل** (`000000:121-141`) |
| `trg_sync_content_node_soft_delete` | `content_nodes` | `AFTER UPDATE OF deleted_at` | `fn_sync_content_node_soft_delete()` — تتالي الحذف/الاستعادة | **يعمل الآن بعد امتلاء `path`** (`000048:117-192`) |
| `trg_auto_version_node_revisions` | `node_revisions` | `BEFORE INSERT` | ترقيم تلقائي | يعمل (`000022` وفق النسخة الحالية) |
| `trg_prevent_cyclic_block_lineage` | `block_lineage` | `BEFORE INSERT OR UPDATE` | منع حلقات النسب | جاهز، بلا بيانات |
| `trg_auto_reconcile_knowledge_links` | `block_lineage` | `AFTER INSERT` | تحديث `knowledge_links` عند تغيّر الـanchor | جاهز، بلا بيانات |

**تفصيل محفّز الحذف الناعم** (`000048:117-193`):

```sql
IF COALESCE(current_setting('entity.cascade_in_progress', true), 'off') = 'on' THEN RETURN NEW; END IF;
IF (OLD.deleted_at IS NULL AND NEW.deleted_at IS NOT NULL) THEN
    IF NEW.path IS NOT NULL THEN
        SELECT COUNT(*) ... WHERE path <@ NEW.path AND id <> NEW.id AND deleted_at IS NULL;
        PERFORM set_config('entity.cascade_in_progress', 'on', true);
        IF v_descendants_count <= 500 THEN
            UPDATE content_nodes SET deleted_at = NEW.deleted_at WHERE path <@ NEW.path ...;
        ELSE
            INSERT INTO pending_tree_operations (... 'soft_delete' ...);
        END IF;
        PERFORM set_config('entity.cascade_in_progress', 'off', true);
    END IF;
END IF;
```

- بعد `000002` أصبح `path` غير فارغ، فالشرط الداخلي يتحقق، والتتالي يعمل. عتبة 500 تفصل بين التحديث المباشر والإدراج في الصندوق الصادر.
- الاستعادة (`OLD.deleted_at IS NOT NULL AND NEW.deleted_at IS NULL`) تعمل بالمنطق نفسه (`000048:153-179`).
- `is_leaf` لا يتأثر بالحذف الناعم لأنه يُحسب على الأبناء الفيزيائيين.

---

## 6. `pending_tree_operations` (الصندوق الصادر)

| البند | القيمة |
|---|---|
| الأعمدة | `id` (bigserial)، `entity_type`، `entity_id`، `root_path` **LTREE NOT NULL**، `operation`، `deleted_at`، `status`، `attempts`، `last_error`، `created_at`، `processed_at` (11) |
| قيود | `operation IN ('soft_delete','restore','hard_delete')`، `status IN ('pending','processing','completed','failed')`، فهرس جزئي `(status, created_at) WHERE status='pending'` |
| المُنتِج | محفّز `fn_sync_content_node_soft_delete` فقط، بشرط `path IS NOT NULL` و`>500` سليل (صار قابلاً للوصول بعد التعبئة) |
| المستهلِك | `fn_process_pending_tree_operations_batch(p_limit)` بـ`FOR UPDATE SKIP LOCKED` (`000049:18-77`) |
| مستدعٍ من PHP | **لا شيء** (`git grep "fn_process_pending_tree_operations_batch"` في `app/` = لا نتائج) |
| صفوف اللقطة | **0** |

**الحكم:** التصميم مكتمل على مستوى SQL، والمُنتِج أصبح قابلاً للوصول، لكن **لا مستهلك مجدول من التطبيق**؛ الصندوق سيتراكم عند تجاوز عتبة 500 سليل حتى يُضاف أمر/مهمة تستدعي الدالة. النسخة القديمة `5563536` لم تحتوِ هذا الجدول (أُضيف في `310b7de`).

---

## 7. تسلسل الشجرة كما يعمل فعلاً

```
POST /api/books/{book}/content-order   (BookContentOrderController:24-35)
        │
        ▼
BookContentService::updateOrder()      (98-124)
        │
        ├─ التحقق من ملكية العقدة للكتاب
        ├─ SELECT move_content_node(id, parent_id, order)   (118-121)
        │       ├─ تفعيل entity.tree_move_in_progress=on
        │       ├─ قفل العقدة/الأب + قفل شجري للمستأجر
        │       ├─ فحص same-entity + منع الدورة + بناء path/depth
        │       ├─ UPDATE العقدة + كل الشجرة الفرعية
        │       └─ إعادة ضبط is_leaf للطرفين
        └─ (لا UPDATE مباشر)

إدراج عقدة:
ContentNode::create()
        └─ trg_content_node_before_write (BEFORE INSERT)
                ├─ path = parent.path || label(id)  أو  label(id)
                ├─ depth = nlevel(path)-1
                └─ is_leaf = TRUE
           trg_content_node_mark_parent_non_leaf (AFTER INSERT)
                └─ الأب is_leaf=FALSE

قراءة الشجرة:
ContentNode::children()  /  getHierarchy()  /  recursiveChildren()
        └─ parent_id + order (والآن path/depth/is_leaf متسقة أيضاً)
```

---

## 8. أوامر إثبات

```bash
# 1) قيد parent_id وتأجيله
psql -d entity_adapter -Atc "select pg_get_constraintdef(oid) from pg_constraint where conname='content_nodes_parent_id_fkey';"

# 2) نوع path وعدد غير الفارغ والقيود
psql -d entity_adapter -Atc "select data_type, is_nullable from information_schema.columns where table_name='content_nodes' and column_name='path';"
psql -d entity_adapter -Atc "select count(*), count(path), count(parent_id), max(depth), count(*) filter (where is_leaf) from content_nodes;"
psql -d entity_adapter -Atc "select conname, convalidated from pg_constraint where conrelid='content_nodes'::regclass and contype='c' order by 1;"

# 3) المستدعي الإنتاجي والاختبارات
git grep -n "move_content_node" -- app routes tests database config
# app/Services/BookContentService.php:118-121 (إنتاجي)
# tests/Feature/ContentNodes/ContentNodeMoveTest.php:48,115,185,228,286,353,358 (7 اختبارات)

# 4) وجود الدالة والمحفّزات
psql -d entity_adapter -Atc "select proname, pg_get_function_identity_arguments(oid) from pg_proc where proname='move_content_node';"
psql -d entity_adapter -Atc "select tgname from pg_trigger where tgrelid='content_nodes'::regclass and not tgisinternal order by 1;"

# 5) تاريخ القيد
git --git-dir=/home/z/Documents/0-project/.git-refs/entity/postgre.git show 5563536:database/migrations/2026_01_01_000030_create_content_nodes_table.php | grep -n "parent_id"
```

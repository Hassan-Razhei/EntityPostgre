# الشجرة: شجرتان أم واحدة؟ — الوكيل X2

> **السؤال الحاكم:** هل «تسلسل الأصول» (`Book→Manuscript`, `Audio→Video`) وشجرة `content_nodes` (`parent_id`/`path`/`move_content_node()`) شجرة واحدة أم شجرتان؟ ومن يحكم من؟ وماذا يحدث عند حذف أصل؟
> **المصادر:** `relations.csv` الستة، `docs/كشف-Node/tree.md`، `schema.md`، `app/Models/{Entity,ContentNode,Book,Manuscript,Audio,Video}.php`، `app/Services/{BookContentService,EntityContentService}.php`، مهاجرات `000021/000022/000023/000030/000048`، واستعلامات `psql` الموثّقة في كشف Node.
> **الرموز:** `[حقيقة]` من الكشوف/الكود · `[استنتاج]` تحليلي.

---

## 0. الحكم المختصر

**ليست شجرة واحدة. هي شجرتان منفصلتان تلتقيان عند حافة واحدة بوليمورفية:**

1. **شجرة/غابة الأصول** — علاقات أبوة بين الصفوف نفسها عبر FK (`manuscripts.book_id`, `videos.audio_id`, `audios.book_id`, `videos.book_id`, وFKs ذاتية للمخطوطة). لا `path`، لا `order`، لا دالة نقل، ولا علاقة Eloquent.
2. **غابة محتوى** — شجرة واحدة **لكل أصل** داخل `content_nodes` عبر `parent_id` + `order`، مع بنية `path LTREE` جاهزة في SQL لكنها **معطّلة** (`0/51` مسار مكتوب، و`move_content_node()` بلا أي مستدعٍ من PHP).

**الوصلة الوحيدة:** `content_nodes.entity_type + entity_id` (R12/R13 في `relation-graph.md`). **بلا FK**، وباتجاه واحد: الأصل هو المستأجِر (tenant) الذي يملك شجرة المحتوى، ولا تملك شجرة المحتوى أي سلطة على شجرة الأصول. `move_content_node()` نفسها تفرض البقاء داخل `entity_id` واحد.

`[حقيقة]` لا توجد أي علاقة تقرأ/تكتب `content_nodes.parent_id` انطلاقاً من `books.id` أو `manuscripts.book_id`؛ الشجرتان لا تتقاطعان في أي استعلام إنتاجي.

---

## 1. الشجرة الأولى: تسلسل الأصول (FK فقط)

### 1.1 الشكل الفعلي

| الحافة | العمود | الاتجاه | النوع | الحذف | Eloquent |
|---|---|---|---|---|---|
| Book → Manuscript | `manuscripts.book_id` | أب → ابن | FK nullable | `SET NULL` صلباً؛ الناعم لا يمسّ | **غائب** |
| Audio → Video | `videos.audio_id` | أب → ابن | FK nullable | `SET NULL` | **غائب** |
| Book → Audio | `audios.book_id` | أب → ابن | FK nullable | `SET NULL` | **غائب** |
| Book → Video | `videos.book_id` | أب → ابن | FK nullable | `SET NULL` | **غائب** |
| Manuscript → Manuscript | `base_manuscript_id` | أب → ابن | self-FK | `SET NULL` | **غائب** |
| Manuscript → Manuscript | `composite_parent_id` | أب → ابن | self-FK | `SET NULL` | **غائب** |

`[حقيقة]` الأدلة: `000021:28,99,100` · `000022:58` · `000023:65,66`؛ ولا دالة `book()`/`audio()`/`manuscripts()`/`videos()` في أي من النماذج (`Book.php:20-52`، `Manuscript.php:1-236`، `Audio.php:25-97`، `Video.php:18-51`).

### 1.2 هل هي «شجرة» أصلاً؟

`[استنتاج]` **لا؛ هي DAG/غابة لا شجرة.** لأن `Video` له أبوان محتملان في الوقت نفسه: `Book` (عبر `videos.book_id`) و`Audio` (عبر `videos.audio_id`). وكذلك `Audio` له أب `Book` مباشر، و`Manuscript` له أب `Book`. الشجرة المتوقعة `Book→{Manuscript,Audio,Video}` + `Audio→Video` تعني أن `Video` يقع تحت `Book` وتحت `Audio` معاً، بلا قيد يمنع ذلك.

`[حقيقة]` لا `path` ولا `order` ولا `depth` في جداول الأصول؛ الترتيب الزمني/الهرمي غير ممثَّل. الحذف هو الأثر الوحيد المنفَّذ (عبر FK).

`[حقيقة]` البيانات الحيّة: كل `book_id`/`audio_id` في الأصول = `NULL` (0 مصنع/باذر يضبطها). فأي «تسلسل» هو **مخطط بلا بيانات**.

---

## 2. الشجرة الثانية: `content_nodes`

### 2.1 ما يعمل فعلاً

| البند | الواقع | الدليل |
|---|---|---|
| الحافة | `parent_id → content_nodes.id` | `000030:30` |
| نوع القيد | `FOREIGN KEY ... ON DELETE NO ACTION DEFERRABLE INITIALLY DEFERRED` | `000030:80-84` + `pg_constraint` |
| الترتيب | `order` + فهرس `(parent_id, order)` | `000030:39,68` |
| علاقات Eloquent | `parent()`، `children()`، `recursiveChildren()` | `ContentNode.php:184-203` |
| البيانات | 51 عقدة، 44 لها أب (`parent_id`) | `tree.md §0` |
| كاتب `parent_id` | `BookContentService::updateOrder()` عبر Query Builder | `BookContentService.php:76-86` |
| كاتب الإنشاء | `EntityContentService::addNode()` يمرّر `parent_id` | `EntityContentService.php:40-53` |

### 2.2 ما هو معطّل

| البند | الواقع | الدليل |
|---|---|---|
| `path LTREE` | 0 من 51 صفاً | `tree.md §2.2`؛ `000030:77` |
| `move_content_node()` | معرّفة في SQL، **صفر استدعاء** من `app/routes/tests/database` | `000048:37-116`؛ `tree.md §3.2` |
| تحديث `path` للأبناء | لا يحدث (ولا تكتبه أي خدمة) | `BookContentService.php:76-86` |
| `depth` / `is_leaf` | كل الصفوف `depth=0`, `is_leaf=false`؛ والعمق يُحسب قراءةً من `parent_id` | `EntityContentService.php:392-405`؛ `tree.md §4` |
| تتالي الحذف الناعم | المحفّز يشترط `path IS NOT NULL`؛ خامل | `000048:117-193`؛ `tree.md §5` |
| صندوق `pending_tree_operations` | 0 صفوف، بلا منتج/مستهلك فعلي | `tree.md §6` |

### 2.3 مفارقة `move_content_node()`

`[استنتاج]` حتى لو استُدعيت الدالة، فلن تُنتج `path` صالحاً في الوضع الحالي:
- `v_new_parent_path` يُقرأ من أبٍ `path`ه `NULL`، و`NULL || ltree` = `NULL`، فيبقى `path = NULL`.
- فحص الدورة مشروط بـ`v_old_path IS NOT NULL`، و`path` فارغ، فيُتجاوز.
- لذلك `path` ليس مجرد «غير مكتوب»، بل **غير قابل للامتلاء** بالبيانات الحالية دون إعادة بناء الجذور أولاً.

---

## 3. هل هناك ترابط بين الشجرتين؟

### 3.1 الوصلة الوحيدة

```text
Book / Manuscript / Audio / Video
        ▲
        │  entity_type + entity_id   (morphTo / morphMany — بلا FK)
        │
ContentNode ──parent_id──▶ ContentNode ──parent_id──▶ …
```

`[حقيقة]` `Entity::nodes()` = `morphMany(ContentNode::class, 'entity')` (`Entity.php:74-77`)، و`ContentNode::entity()` = `morphTo()` (`ContentNode.php:111-114`). لا يوجد أي عمود في `content_nodes` يشير إلى `books.id`/`manuscripts.id` مباشرة، ولا أي FK.

### 3.2 اتجاه الحكم

| السؤال | الجواب | الدليل |
|---|---|---|
| هل يمكن لعقدة أن تنتقل بين أصلين؟ | **لا** عبر `move_content_node()` (ترفض `check_violation`)؛ **نعم** عبر `BookContentService` (لا فحص) | `000048:75-77`؛ `BookContentService.php:76-86` |
| هل يمكن لعقدة أن تصبح جذر شجرة أصل آخر؟ | نظرياً بتغيير `entity_type/entity_id` مباشرة؛ لا يمنعه FK | غياب FK في `000030:28-29` |
| هل تفرض القاعدة أن `entity_id` موجود؟ | **لا** | `000030:113` (ملاحظة «بلا FK») |
| من يحدّد جذر الشجرة؟ | الأصل المالك (`entity_id`)، لا `parent_id = NULL` وحده | `Entity.php:74-77`؛ `ContentNode.php:111-114` |
| هل تؤثر شجرة المحتوى في شجرة الأصول؟ | **لا** — لا كتابة في جداول الأصول من أي خدمة محتوى | `BookContentService.php`؛ `EntityContentService.php` |

`[استنتاج]` **الأصل يحكم عقدة المحتوى، ولا تحكمه.** `entity_type/entity_id` هو «حديقة» الشجرة (tenant boundary)؛ و`parent_id` هو الشكل داخل الحديقة. عملياً: **غابة من الأشجار**، عددها = عدد الأصول التي لها عقد، وليست شجرة واحدة موحّدة.

### 3.3 تعارض التسمية `children`

`[حقيقة]` `Entity::children()` **ليست** أبناء الشجرة؛ إنها alias لـ`nodes()` أي جذور/كل عقد الأصل (`Entity.php:82-85`). بينما `ContentNode::children()` هي الأبناء الحقيقيون (`ContentNode.php:192-195`). الاسم نفسه يعني شيئين مختلفين في الطبقتين — مصدر لبس مباشر عند قراءة الشجرة.

---

## 4. ماذا يحدث عند حذف أصل؟ — دليل مزدوج

### 4.1 مسار القاعدة (FK)

| الحالة | النتيجة | الدليل |
|---|---|---|
| `$asset->delete()` ناعم | الصف يبقى؛ `deleted_at` فقط؛ **FK لا يعمل**؛ الأبناء في شجرة الأصول يبقون مشيرين إلى صف محذوف ناعماً | `Entity.php:31`؛ `000021:28`؛ `Manuscript/schema.md:164` |
| `$asset->forceDelete()` صلب | `manuscripts.book_id` → `NULL`؛ `videos.audio_id` → `NULL`؛ `audios/videos.book_id` → `NULL`؛ **لا حذف للأبناء** | `000021:28`؛ `000022:58`؛ `000023:65-66`؛ `Video/schema.md:192` |
| `content_nodes` | **لا FK إلى الأصل**؛ القاعدة لا تحذف شيئاً | `000030:28-29,113` |

### 4.2 مسار التطبيق (Hook)

| الحالة | النتيجة | الدليل |
|---|---|---|
| `$asset->delete()` ناعم | `Entity::deleting` → `nodes()->delete()` (ناعم لكل عقد الأصل) | `Entity.php:62-68` |
| `$asset->forceDelete()` صلب | `Entity::deleting` → `nodes()->forceDelete()` | `Entity.php:62-68` |
| حذف عقدة ناعماً | لا تتالي أبناء (المحفّز خامل بسبب `path=NULL`) | `000048:117-193`؛ `tree.md §5` |
| حذف عقدة صلباً | `parent_id` `NO ACTION` يمنع حذف أب له أبناء؛ `content_chunks`/`node_redirects` cascade؛ `node_revisions`/`knowledge_links` تبقى يتيمة | `000030:80-84`؛ `2026_11_26_220215:18`؛ `000045:25` |

### 4.3 الحكم على «الدليل المزدوج»

`[حقيقة]` عند حذف أصل واحد تحدث **عمليتان مستقلتان**:
1. **Hook تطبيقي** يحذف عقد المحتوى (ناعماً أو صلباً) — يغطي الشجرة الثانية.
2. **FK** يصفّر مؤشرات الأبناء في شجرة الأصول — يغطي الشجرة الأولى، وفقط عند الحذف الصلب.

`[استنتاج]` لا يوجد مسار واحد يضمن اتساق الشجرتين. النتيجة العملية:
- حذف ناعم لكتاب: عقد المحتوى تُحذف ناعماً، لكن مخطوطاته تبقى تشير إليه (`book_id` غير `NULL`)، و`nodes()` لاحقاً قد لا تجد الكتاب إن استُخدم نطاق `deleted_at`.
- حذف صلب لكتاب: عقد المحتوى تُحذف صلبة، ومخطوطاته تُصفَّر `book_id` وتبقى.
- لا توجد معاملة (transaction) موحّدة تربط العمليتين؛ كلٌّ منهما على مستوى مختلف.

---

## 5. تسلسل الشجرتين كما يعمل فعلاً

```text
[شجرة الأصول]                          [شجرة المحتوى]
books.id                               content_nodes
  │  book_id (FK, SET NULL)              │  parent_id (FK, NO ACTION)
  ▼                                      ▼
manuscripts.id                         ContentNode(id=1)
  │  (لا علاقة، لا path)                 ├─ ContentNode(id=2)  order=1
  ▼                                      └─ ContentNode(id=3)  order=2
audios.id ── audio_id (FK, SET NULL) ─▶ videos.id

الوصلة: content_nodes.entity_type='book' + entity_id=books.id   (بلا FK)
```

- إعادة الترتيب من الواجهة: `POST /api/books/{book}/content-order` → `BookContentService::updateOrder()` → `UPDATE content_nodes SET order=?, parent_id=?` مباشرة، بلا `path`/`depth`/فحص دورة/فحص same-entity (`BookContentService.php:76-86`؛ `BookContentOrderController.php:33`).
- قراءة الشجرة: `children()`/`getHierarchy()`/`recursiveChildren()` على `parent_id + order` فقط.

---

## 6. التعارضات والفجوات

| # | البند | الحكم | الدليل |
|---:|---|---|---|
| 1 | «تسلسل الأصول» يُسمّى شجرة | **DAG بلا قيود**؛ `Video` بأبوين، ولا منع دورات | `000023:65-66`؛ `000021:99-100` |
| 2 | `move_content_node()` هي الحاكم المفترض | **غير مستدعاة**؛ الخدمة تكتب `parent_id` مباشرة | `000048:37-116`؛ `BookContentService.php:76-86` |
| 3 | `path`/`ltree` جاهز | **0/51**؛ وحتى الاستدعاء لن يملأه لأن مسار الأب `NULL` | `tree.md §2,§3` |
| 4 | `depth`/`is_leaf` عمودان | **بلا كاتب**؛ `depth=0` للجميع | `tree.md §4` |
| 5 | تتالي الحذف الناعم | **خامل** بشرط `path IS NOT NULL` | `000048:117-193` |
| 6 | `content_nodes.entity_id` مضمون الوجود | **لا FK**؛ عقد يتيمه ممكنة | `000030:28-29,113` |
| 7 | `children` في `Entity` مقابل `ContentNode` | اسمان لمعنيين مختلفين | `Entity.php:82-85`؛ `ContentNode.php:192-195` |
| 8 | فحص same-entity في الخدمة | **غائب**؛ يمكن ربط عقدة بأب من أصل آخر | `BookContentService.php:76-86` |

---

## 7. الجواب النهائي

| السؤال | الجواب |
|---|---|
| شجرة واحدة أم اثنتان؟ | **اثنتان**: شجرة/غابة أصول (FK) + غابة محتوى (شجرة لكل أصل). |
| هل هناك ترابط؟ | نعم، **حافة واحدة** `entity_type/entity_id` بوليمورفية، **بلا FK**. |
| من يحكم من؟ | **الأصل يحكم المحتوى** (tenant)؛ المحتوى لا يحكم الأصل. |
| من يحكم شجرة المحتوى فعلياً؟ | الخدمات التطبيقية (`BookContentService`/`EntityContentService`) و`parent_id`، لا `move_content_node()`. |
| ماذا يحدث عند حذف أصل؟ | **Hook** يحذف العقد (ناعم/صلب)، و**FK** يصفّر أبناء الأصول عند الصلب فقط؛ لا مسار موحّد. |

---

## 8. فهرس الأدلة

- `docs/كشف-Node/tree.md` — `parent_id`، `path`، `move_content_node()`، `depth`، `pending_tree_operations`.
- `docs/كشف-Node/schema.md:15-24,96-113` — 31 عموداً والقيود الحيّة.
- `database/migrations/2026_01_01_000030_create_content_nodes_table.php:28-30,68,77,80-84,89`.
- `database/migrations/2026_01_01_000048_create_node_utility_functions.php:37-116,117-193`.
- `database/migrations/2026_01_01_000021_create_manuscripts_table.php:28,93,99-100`.
- `database/migrations/2026_01_01_000022_create_audios_table.php:58`.
- `database/migrations/2026_01_01_000023_create_videos_table.php:65-66,87-88`.
- `app/Models/Entity.php:31,62-68,74-85`.
- `app/Models/ContentNode.php:111-134,184-203`.
- `app/Services/BookContentService.php:76-86`؛ `app/Http/Controllers/Api/BookContentOrderController.php:33`.
- `app/Services/EntityContentService.php:40-53,392-405`.
- `docs/كشف-Manuscript/schema.md:146-164`؛ `docs/كشف-Video/schema.md:177-195`.

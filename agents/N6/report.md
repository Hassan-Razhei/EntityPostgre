# N6 — تظليل `ContentNode` وفجوة العقد والاختبارات

> **الهدف:** `app/Models/ContentNode.php` (blob `46f2c2758689`) + `app/Traits/HasNodeMetadata.php`.
> **المشروع:** `/home/z/Documents/0-project/EntityAdapter` @ `HEAD = 1d8e483` (2026-11-30).
> **المخرجات:** `docs/كشف-Node/shadowing.md` · `docs/كشف-Node/contract-gap.md` · `docs/كشف-Node/tests.csv` (82 صفاً) · هذا التقرير.
> **لم يُعدَّل أو يُحذف أي ملف كود/ترحيل.** كل الأرقام من انعكاس كود + استعلامات حيّة على `entity_adapter`.

---

## 1. الإجابات المطلوبة

| السؤال | الجواب |
|---|---|
| عدد accessors المظلِّلة | **5 باسم مطابق**: `folio_number` · `page_number` · `transcription_status` · `is_manually_edited` · `last_editor_id`، و**2 دلالياً**: `start_time`/`end_time` مقابل `start_ms`/`end_ms`. (إجمالي 44 accessor/mutator في النموذج + السمة) |
| حالة `INodeContract`/`UnifiedNodeContract` | **غائب 0%**: لا ملف واجهة في الشجرة ولا في تاريخ git، ولا `implements` في أي من النسخ الثماني، ولا مستهلك واحد عبر العقد. والمواصفة نفسها **متعارضة** بين ADR-015 (camelCase) و§3.5 (snake_case) |
| عدد الاختبارات | **82 صفاً** في `tests.csv` (142 اختباراً في 29 ملفاً تلمس ContentNode). شُغّل منها **45 اختباراً / 211 تأكيداً** مباشرة: 20 في ملفات ContentNode+السمة، و25 في المصانع/المحرر/الحماية — **كلها ناجحة** |
| أهم 5 | §3 |

---

## 2. التظليل — برهان مركّز

- `HasNodeMetadata.php:101-202` تعرّف `get/set*Attribute` لأسماء هي نفسها أعمدة `content_nodes` (`000030:40-42,57-59`)، وEloquent يقدّم الـmutator على العمود (`ContentNode.php:286-292`).
- **العمود يحمل قيمة والـaccessor لا يراها:** 51 صفاً `transcription_status='draft'` لكن `$node->transcription_status = null` و`toArray()` يعيد `null`.
- **العمود فارغ والـaccessor يعيد قيمة:** 5 صفوف `page_number(column)=NULL` و`metadata={"page_number":12}` → `$node->page_number = 12`.
- **الكتابة تذهب لـmetadata:** `transcription_status='verified'` + `is_manually_edited=true` + `last_editor_id=uuid` بعد `save()` → الأعمدة تبقى `draft/false/NULL`، و`metadata` تحمل القيم الثلاث.
- **فقدان صامت:** `ContentNodeFactory::forManuscript()` يضع `folio_number` ثم `metadata=[]` يمحوها → العمود و`metadata` كلاهما `NULL`.
- **التاريخ:** الـaccessors وُلدت 2026-09-30 (`84569b36`/`3efc8249`)، والأعمدة أُضيفت 2026-11-29 (`310b7de`) — 60 يوماً بلا حسم.

### الأثر
`idx_content_nodes_time` و`idx_content_nodes_folio` و`chk_time_range` و`chk_folio_number` و`chk_page_number` وFK `last_editor_id` **ميتة**. الترتيب الفعلي يستخدم `metadata->>'start_time'` (`EntityContentService.php:158,270,307`). و`tests/Unit/Traits/HasNodeMetadataTest.php:61` يكتب `'completed'` وهي قيمة مرفوضة بقيد العمود لكنها تمرّ عبر metadata.

---

## 3. أهم 5 نتائج

1. **5+2 تظليل مؤكد** لا 5 فقط: `start_time`/`end_time` يحجبان دلالياً `start_ms`/`end_ms` (ثوانٍ float مقابل bigint، وصفر كتابة للأعمدة).
2. **`INodeContract` غير موجود إطلاقاً** (0 ملف/0 `implements`/0 مستهلك)، والمواصفة متعارضة بين ADR-015 و§3.5 — 10/12 عضواً له عمود، 0/12 مُعلَن في PHP.
3. **`urn` و`path` معطّلان:** `canonical_urn` 0/51 وليس في `$fillable` (اختبار: `create(['canonical_urn'=>…])` يُهمل)، و`path` 0/51 و`depth>0`=0 و`is_leaf`=0.
4. **`move_content_node` يتيمة ومخالَفة:** معرّفة في `000048:37-116`، صفر مستدعٍ من PHP، والبديل `BookContentService.php:76-86` يكتب `parent_id` مباشرة — وهو محظور بنص ADR-002:2437.
5. **الاختبارات تكرّس التظليل لا تكشفه:** 82 صفاً، لكن لا اختبار واحد يفصل العمود عن metadata، ولا اختبار لـ`move_content_node`/`path`/`urn`/العقد؛ و`FactorySmokeTest` يعتبر `start_ms<=end_ms` صحيحاً لأن الطرفين `NULL` غالباً، واختبار Dusk يستورد `ManuscriptPage`/`BookChild` غير الموجودين.

---

## 4. حالة بنود ADR-015

| البند | الحالة | دليل |
|---|---|---|
| `INodeContract`/`UnifiedNodeContract` | غائب | لا ملف/كائن git/`implements` |
| `urn` | غائب (عمود فقط، 0 صف، لا مولّد) | `000030:27` + `grep urn` |
| `treePath`/`path` | غائب وظيفياً (0/51) | `000030:77` + استعلام |
| `move_content_node()` من PHP | غائب | 0 مستدعٍ |
| `content_json` موحّد | جزئي (شكلان: doc/مصفوفة) | `ContentNodeArchitectureTest:36-46` مقابل `schema.md §5` |
| مطابقة العقد للأعمدة | 10/12 عمود موجود، 0/12 عقد في PHP | `contract-gap.md §4` |

---

## 5. مسارات الملفات

- `docs/كشف-Node/shadowing.md` — جدول الـ22 حقلاً + البراهين + الأثر + الخط الزمني.
- `docs/كشف-Node/contract-gap.md` — الغياب، التعارض، بند-بند، مطابقة الأعمدة.
- `docs/كشف-Node/tests.csv` — 82 صفاً (`file,class,type,test,coverage,routes,assertions,gaps,evidence`).
- `agents/N6/report.md` — هذا التقرير.
- المصادر الأساسية: `app/Models/ContentNode.php` · `app/Traits/HasNodeMetadata.php` · `database/migrations/2026_01_01_000030_create_content_nodes_table.php` · `database/migrations/2026_01_01_000048_create_node_utility_functions.php` · `.agent/database/entity_database_content_blueprint_corrections.md:841-865,2652-2691`.

# فجوة العقد العائلي — `Entity` و`ContentNode`

> **السؤال:** هل تملك العائلة عقداً واحداً يجمع `Entity` + 5 أصناف؟ **الجواب: لا.** يوجد عقدان متوازيان: وراثة `Entity` للأصول الأربعة، و`ContentNode` معزول بـ`extends Model`. لا واجهة PHP تجمعهما.

---

## 1. ما هو موجود فعلاً

| الطبقة | العقد الفعلي | الحالة | الدليل |
|---|---|---|---|
| الأصول الأربعة | `abstract class Entity extends Model` | **موروث فعلياً** | `Entity.php:29`؛ `Book.php:20`؛ `Manuscript.php:24`； `Audio.php:25`؛ `Video.php:18` |
| `ContentNode` | `class ContentNode extends Model` | **معزول** | `ContentNode.php:32` (8/8) |
| عقد العقدة النصي | `UnifiedNodeContract` في الوثيقة §3.5 | **غير منفَّذ** | 0 ملف `INodeContract`/`UnifiedNodeContract`؛ 0 `implements` في 8/8 |
| عقد الأصل | لا واجهة `EntityContract` | **غير موجود** | لا ملف في `app/Contracts` |

**النتيجة:** لا يوجد «عقد عائلي» واحد. الميراث هو العقد الوحيد، وهو **لا يشمل** `ContentNode`.

## 2. مطابقة `UnifiedNodeContract` بـ`ContentNode`

| حقل العقد | الواقع | الحالة |
|---|---|---|
| `id: string` | UUID | ✅ |
| `origin_table` | غير معرّف | ❌ |
| `entity_type` | CHECK بـ4 قيم (`000030:89`) | ⚠️ ناقص (`quran` مرفوض) |
| `entity_id` | UUID بلا FK | ✅/⚠️ |
| `node_type` | الاسم الفعلي `type` | ⚠️ |
| `parent_id` | موجود + FK مؤجل | ✅ |
| `path` | `LTREE` موجود، 0/51 مكتوب | ⚠️ خامل |
| `title` | `NOT NULL` (العقد يسمح `null`) | ⚠️ |
| `content_json` | شكلان: كتل مقابل `{"type":"doc"}` | ⚠️ |
| `plain_text` | موجود | ✅ |
| `metadata` | 31/51 جذره array لا object | ⚠️ |
| `order_index` | الاسم الفعلي `order` | ⚠️ |

**الخلاصة:** 3 حقول مطابقة، 8 جزئية، 1 غائب (`origin_table`). لا حقل يبرر `implements` اليوم.

## 3. لماذا لا يُضاف `implements` أو أعضاء جدد

1. لا واجهة PHP أصلية؛ إنشاؤها ملف جديد خارج نطاق `ContentNode` وممنوع في هذه المراجعة.
2. `origin_table`/`node_type`/`order_index` ليست أعمدة ولا أعضاء قائمة → إضافتها **اختراع** لا إصلاح.
3. `path` موجود لكنه خامل؛ إضافة accessor تخفي أن القيمة `NULL` في كل الصفوف.
4. `content_json` يحتاج mutator تطبيعي — تغيير سلوك 82 صف اختبار.
5. `entity_type='quran'` يخص `quran_ayahs`/`matn_nodes` خارج العائلة.

## 4. الفجوة البنيوية الحقيقية

`ContentNode` يعلن 8 علاقات أصل (`book/audio/video/manuscript`) عبر `entity_id` **بلا قيد `entity_type`**. أي `entity_id` يمكن أن يشير إلى جدول مختلف، و`entity_type` CHECK يمنع 17 alias من `morphMap`. هذا **عقد ضمني** لا يتحقق منه ORM ولا القاعدة.

## 5. التوصية (خارج التنفيذ)

1. جولة معمارية تنشئ `app/Contracts/UnifiedNodeContract.php` وتطبّقها على `ContentNode`/`MatnNode`/`QuranAyah` معاً.
2. حينها فقط: `originTable()`, `nodeType()`, `orderIndex()` صريحة، أو اعتماد `type`/`order` وتحديث الوثيقة.
3. توحيد `content_json` على وثيقة AST بهجرة + mutator واحد موثّق.
4. حسم `entity_type='quran'`: توسيع CHECK أو استثناء `content_nodes`.
5. **لا `implements` قبل وجود الواجهة** — هذا هو التمثيل الصادق للكود القائم.

## 6. الأدلة

`ContentNode.php:32,34,44` · `docs/كشف-Node/contract-gap.md §1-4` · `docs/كشف-Node/schema.md §1` · `000030:28,89` · `AppServiceProvider.php:167-171` · `grep -nE "implements|Contract" docs/كشف-Node/النسخ/*.php` = 0.

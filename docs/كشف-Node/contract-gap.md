# فجوة العقد `INodeContract` / `UnifiedNodeContract` — وكيل N7

> **الخلاصة:** `ContentNode` **لا ينفّذ أي عقد**، ولم يُضف `implements` في النسخة المثالية. العقد موجود **نصياً** في الوثيقة الحاكمة §3.5، لكنه غير منفَّذ في الكود ولا في أي من النسخ الثماني. إضافة `implements` أو خصائص `origin_table`/`node_type`/`order_index` ستكون **اختراعاً**، لا إصلاحاً.

---

## 1. الأدلة على الغياب

| الدليل | النتيجة |
|---|---|
| `grep -nE "implements\|Contract" docs/كشف-Node/النسخ/*.php` | **0 نتيجة** في 8/8 |
| `grep -n "implements" Node-المثالي.php` | 0 |
| البحث عن ملف `INodeContract`/`UnifiedNodeContract` في المستودعين | لا ملف |
| `relations.csv` / `inherited.md` | لا ذكر لعقد موروث أو منفَّذ |
| تقرير N1 §3 | «هل `implements INodeContract`؟ **لا.**» |

**السطر 32 في كل نسخة:** `class ContentNode extends Model` — بلا `implements`.

---

## 2. ما يطلبه العقد (§3.5) وما يقدّمه النموذج فعلاً

```typescript
export interface UnifiedNodeContract {
  id: string;                     // ✅ ContentNode: id (UUID)
  origin_table: 'content_nodes' | 'matn_nodes' | 'quran_ayahs';  // ❌ غير معرّف
  entity_type: 'book' | 'manuscript' | 'audio' | 'video' | 'quran'; // ⚠️ العمود 4 قيم فقط (بلا quran)
  entity_id: string;              // ✅
  node_type: string;              // ⚠️ الاسم الفعلي type
  parent_id: string | null;       // ✅
  path: string | null;            // ⚠️ عمود LTREE موجود، لا accessor ولا كاتب PHP
  title: string | null;           // ⚠️ العمود NOT NULL
  content_json: Record<string, any>; // ⚠️ شكلان (AST مقابل مصفوفة كتل)
  plain_text: string;             // ✅
  metadata: Record<string, any>;  // ⚠️ 31/51 جذره array لا object
  order_index: number;            // ⚠️ الاسم الفعلي order
}
```

| البند | الفجوة | لماذا لم تُملأ في المثالي |
|---|---|---|
| `implements UnifiedNodeContract` | لا واجهة PHP أصل | PHP لا يملك الواجهة؛ اختراعها ملف جديد خارج نطاق `ContentNode` وممنوع. |
| `origin_table` | لا عمود ولا accessor | قيمة ثابتة `'content_nodes'`؛ إضافتها كخاصية/const عضو مخترع لا يطلبه أي كود قائم. |
| `node_type` | العمود اسمه `type` | إضافة accessor `getNodeTypeAttribute` = عضو مخترع؛ لا نسخة أعلنته. `type` قائم ويعمل. |
| `order_index` | العمود اسمه `order` | إضافة alias `getOrderIndexAttribute` = اختراع؛ لا نسخة أعلنته. |
| `entity_type = 'quran'` | CHECK يسمح 4 فقط: `book/manuscript/audio/video` | توسيع القيد يخص `quran_ayahs`/`matn_nodes` (خارج النطاق). `ContentNode` لا يخدم القرآن مباشرة. |
| `path` | `ltree` موجود، لا كاتب PHP | `move_content_node()` في SQL غير مستدعاة (‏`tree.md`). إضافة accessor `path` تخفي أن القيمة `NULL` في كل الصفوف. |
| `content_json` كوثيقة AST | القاعدة تحوي مصفوفة كتل (74 paragraph + 1 verse) | التطبيع mutator مخترع وممنوع؛ يُثبَّت الشكل الحاكم في `تركيب-مثالي.md §3` التعارض 4. |
| `metadata` كائن | 31/51 جذره array | إصلاحه يحتاج هجرة بيانات + تحقق، لا عضواً في النموذج. |

---

## 3. لماذا لا يُعدّ هذا «نسياناً»

- `ContentNode` **ليس** الوحيد المطالب بالعقد: §3.5 يذكره لـ`ContentNode`, `MatnNode`, `QuranAyah`. لم يُنفَّذ في أي منها؛ هذه فجوة معمارية عبر النماذج الثلاثة، لا نقص في `ContentNode` وحده.
- إضافة `implements` لواجهة غير موجودة في `app/Contracts` تُنتج خطأ تحميل أو تتطلب اختراع ملف واجهة كامل بأعضاء غير منفَّذة — وهو ما تمنعه القواعد صراحةً.
- كل خصائص العقد إمّا موجودة باسم مختلف (`type`, `order`)، أو عمود خامل (`path`), أو شكل بيانات غير موحّد (`content_json`, `metadata`). لا يوجد عضو واحد «جاهز» يمكن إعلانه دون قرار معماري.

---

## 4. التوصية (خارج تنفيذ N7)

1. إنشاء `app/Contracts/UnifiedNodeContract.php` يعرّف الواجهة في جولة معمارية، مع `implements` في `ContentNode`/`MatnNode`/`QuranAyah` معاً.
2. حينها فقط: إضافة `originTable(): string` و`nodeType(): string` و`orderIndex(): int` كتوابع صريحة، أو التحقق من أن `type`/`order` هما الاسمان المعتمدان وتحديث الوثيقة.
3. توحيد `content_json` على وثيقة AST بهجرة + `mutator` واحد موثّق (لا يُنفَّذ الآن).
4. حسم `entity_type='quran'`: إمّا توسيع CHECK، أو استثناء `content_nodes` من خدمة القرآن.

**حتى ذلك الحين:** `Node-المثالي.php` بلا `implements` — وهذا هو التمثيل الصادق للكود القائم.

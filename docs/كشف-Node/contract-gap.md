# فجوة العقد `INodeContract` / `UnifiedNodeContract` — وكيل N6

> **الخلاصة:** `ContentNode` **لا ينفّذ أي عقد PHP**: **0/9** في مجلد النسخ (`النسخ/*.php`) و**0/5** في تاريخ مستودع `postgre` (خمس blobs فريدة). لا توجد واجهة PHP أصلية، ولا `implements`، ولا `app/Contracts`. العقد المجمّد الوحيد في الكود هو **TypeScript** في `resources/js/types/studioContracts.ts` (سياق ADR-015)، وهو عقد حفظ/قفل/مراجعات الاستوديو، **وليس** عقد شكل العقدة. لذلك لا يُضاف `implements` ولا تُخترع `origin_table`/`node_type`/`order_index` في `ContentNode`.

---

## 1. الأدلة على الغياب

| الدليل | النتيجة |
|---|---|
| `grep -cE "implements\|INodeContract\|UnifiedNodeContract\|origin_table\|order_index" النسخ/*.php` | **0** في 9/9 ملفات |
| `Node-المثالي.php:43` (V9 على `a38b275`) | `class ContentNode extends Model` — بلا `implements` (و0 نتائج للبحث نفسه) |
| تاريخ `postgre` لـ`app/Models/ContentNode.php` | **5 blobs فريدة**، كلها 0 `implements`: `5563536`→`90c4d209`، `85f84fe`→`461139fb`، `d8fd4ae`→`356bb039`، `651b24e`→`46f2c275`، `650a58f`→`a38b2756` |
| الحالة عند `7c5155b` | blob `a38b2756` = `ContentNode.php:43` `class ContentNode extends Model`، و`:45` `use HasFactory, HasNodeMetadata, HasUuids, SoftDeletes` — بلا عقد |
| `app/Contracts/` | **لا مجلد** (وبالتالي لا `INodeContract.php`/`UnifiedNodeContract.php`) |
| `resources/js/types/studioContracts.ts` | ملف TypeScript قائم (169 سطراً) لكنه يعرّف `SaveNodeRequest`/`BookChildSaveRequest`/`NodeRevisionPayload`/`StudioLock*` — **لا** `UnifiedNodeContract` |
| `origin_table` / `order_index` في TypeScript | **0** ذكر |
| `node_type` في TypeScript | يظهر فقط في `NodeRevisionPayload:135` (صف `node_revisions`)، لا كعضو عقد عقدة |
| تقرير N6 السابق | «0 ملف/0 `implements`/0 مستهلك» — ما زال صحيحاً |

**ملاحظة عن «0/9» و«0/5»:** مجلد `النسخ` يجمع 9 blobs فريدة: الخمسة أعلاه من `postgre`، وأربعة من `hassan` فقط (`e043b46`، `6ae17e0`، `3efc824`، `84569b3`). جميعها بلا عقد. وليس في الشجرة الحالية أي `implements` لأي عقد عقدة (ولا في `MatnNode`/`QuranAyah`).

---

## 2. ما يطلبه §3.5 وما يقدّمه النموذج فعلاً

المواصفة `UnifiedNodeContract` (snake_case) في §3.5 تطلب 12 عضواً. هذه مطابقتها عند `7c5155b`:

| عضو العقد | الحالة الفعلية | الدليل | لماذا لم يُملأ في المثالي |
|---|---|---|---|
| `id: string` | ✅ موجود | `ContentNode.php:269-272` + `000030:26` | — |
| `origin_table` | ❌ لا عمود ولا accessor | `grep` = 0 | قيمة ثابتة `'content_nodes'`؛ إضافتها عضو مخترع لا يطلبه كود قائم. |
| `entity_type` | ⚠️ العمود 4 قيم فقط: `book/manuscript/audio/video` | `000030:28,89` | توسيع القيد يخص `quran_ayahs`/`matn_nodes` خارج النطاق. |
| `entity_id` | ✅ موجود | `000030:29` | — |
| `node_type` | ⚠️ الاسم الفعلي `type` | `000030:36` | إضافة `getNodeTypeAttribute` = alias مخترع؛ لا نسخة أعلنته. |
| `parent_id` | ✅ موجود | `000030:30` | — |
| `path: string\|null` | ⚠️ العمود موجود و**32/32 غير فارغ** بعد `000002`، لكن لا accessor ولا كاتب PHP | `000030:77`; `2026_12_03_000002_backfill_and_enforce_content_node_path.php:105` | لا حاجة لـaccessor؛ `path` يُحسب بـ`move_content_node()` SQL. إضافة accessor ستوهم بأن PHP يكتبه. |
| `title: string\|null` | ⚠️ العمود `NOT NULL` | `000030:37` | لا تغيير؛ العقد أوسع من المخطط. |
| `content_json: Record<string, any>` | ⚠️ شكلان: مصفوفة كتل `[...]` أو وثيقة `doc {type,content}`، و1 صف `NULL` حالياً | `ContentNode.php:91`; `ContentNodeArchitectureTest.php:36-46`; `schema.md §5` | التطبيع mutator مخترع وممنوع؛ يُثبَّت الشكل الحاكم في `تركيب-مثالي.md §3` التعارض 4. |
| `plain_text: string` | ⚠️ العمود `text NULL` | `000030:52` | لا تغيير؛ العقد يطلب string غير قابل للعدم. |
| `metadata: Record<string, any>` | ⚠️ 31 جذر array + 1 object (32 صفاً) | `000030:56` + استعلام حي 2026-12-09 | إصلاحه يحتاج هجرة بيانات + تحقق، لا عضواً في النموذج. |
| `order_index: number` | ⚠️ الاسم الفعلي `order` | `000030:39` | إضافة alias `getOrderIndexAttribute` = اختراع؛ لا نسخة أعلنته. |

**بند إضافي من ADR-015 (camelCase):** `urn` يقابله `canonical_urn` (`000030:27`) وهو **0/32** وغير مذكور في `$fillable` (`ContentNode.php:49-84`)، فلا يُكتب عبر `create()`/`fill()`. هذا يؤكد أن العقد ليس منفَّذاً حتى في نسخته الأخرى.

> **تعارض المواصفتين:** §3.5 تطلب `UnifiedNodeContract` بأسماء snake_case (`origin_table`, `node_type`, `order_index`)، وADR-015 تصف `INodeContract` بأسماء camelCase (`originTable`, `nodeType`, `orderIndex`) وبعضو `urn`. لم يُحسم أي منهما في الكود؛ ولهذا لا يصح «اختيار» أحدهما واختراع أعضائه في `ContentNode`.

---

## 3. لماذا لا يُعدّ هذا «نسياناً»

- `ContentNode` **ليس** الوحيد المطالب بالعقد: §3.5 تذكره لـ`ContentNode` و`MatnNode` و`QuranAyah`. لا يوجد `implements` في أي منها:
  - `MatnNode.php:35` `class MatnNode extends Model`، وفيه عمود `order_index` (`:53`) لكنه لا ينفّذ عقداً ولا يعرّف `origin_table`/`node_type`.
  - `QuranAyah.php:29` `class QuranAyah extends Model`، وشكله مختلف (`surah_id`, `ayah_number`, ...) ولا ينفّذ عقداً.
  - لا كشف مستقل لهما؛ الفجوة معمارية عبر النماذج الثلاثة، لا نقص في `ContentNode` وحده.
- لا توجد واجهة PHP أصلية في `app/Contracts`، وإضافة `implements` لواجهة غير موجودة تتطلب اختراع ملف واجهة كامل بأعضاء غير منفّذة — وهو ما تمنعه القواعد.
- العقد TypeScript القائم (`studioContracts.ts`) عقد **حفظ/قفل/مراجعة**، لا عقد شكل عقدة؛ لا يصلح أساساً لـ`implements` في PHP.
- كل خصائص العقد إمّا موجودة باسم مختلف (`type`, `order`)، أو عمود يُكتب بـSQL فقط (`path`)، أو شكل بيانات غير موحّد (`content_json`, `metadata`). لا يوجد عضو واحد «جاهز» يمكن إعلانه دون قرار معماري.
- `650a58f` أثبت أن النموذج/السمة يمكن تقليصهما (حُذفت 4 دوال)، لكنه لم يمسّ العقد ولا أضاف `implements`.

---

## 4. التوصية (خارج تنفيذ N6)

1. **حسم الهوية قبل الكود:** جولة معمارية تختار §3.5 (`UnifiedNodeContract` snake_case) أو ADR-015 (`INodeContract` camelCase)، وتوثّق المواءمة بين `urn`/`canonical_urn` و`treePath`/`path`.
2. إنشاء `app/Contracts/UnifiedNodeContract.php` (أو الاسم المحسوم) مع `implements` في `ContentNode`/`MatnNode`/`QuranAyah` **معاً**؛ لا `implements` منفرداً لـ`ContentNode`.
3. حينها فقط: إضافة `originTable(): string` و`nodeType(): string` و`orderIndex(): int` كتوابع صريحة، أو اعتماد `type`/`order` وتحديث الوثيقة — دون خصائص/aliases مخترعة.
4. توحيد `content_json` على وثيقة AST بهجرة + mutator واحد موثّق، وتطبيع `metadata` إلى كائن (لا يُنفَّذ الآن).
5. حسم `entity_type='quran'`: إمّا توسيع CHECK، أو استثناء `content_nodes` من خدمة القرآن.
6. إبقاء `studioContracts.ts` كعقد TypeScript للحفظ/القفل/المراجعة، مع توثيق أنه **ليس** عقد شكل العقدة، وربط أسماء حقوله بالعقد PHP بعد حسمه.

**حتى ذلك الحين:** `Node-المثالي.php` بلا `implements`، و`ContentNode` بلا `origin_table`/`node_type`/`order_index` مخترعة — وهذا هو التمثيل الصادق للكود القائم.

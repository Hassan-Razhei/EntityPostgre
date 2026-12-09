# كشف `ContentNode` — دليل المجلد (اللقطة `7c5155b`)

## تحديد الهدف (Preflight)

- **الهدف = `app/Models/ContentNode.php`** (لا يوجد `app/Models/Node.php`).
- الدليل: `git -C .git-refs/entity/postgre.git ls-tree -r --name-only main -- app/Models | grep -i node` أعاد `app/Models/ContentNode.php` فقط.
- لا `Node.php` في أي مرجع.
- `MatnNode`/`QuranAyah` خارج النطاق.

## المعاني الستة

1. الصنف: `ContentNode.php`.
2. الجدول: `content_nodes` + `content_chunks`.
3. العقد: `INodeContract`/`UnifiedNodeContract`/ADR-015 (لا واجهة PHP).
4. السمة: `HasNodeMetadata` (24 عضواً).
5. الشجرة: `parent_id` · `path` · `depth` · `is_leaf` · `move_content_node()`.
6. البوليمورفي: `entity_type` + `entity_id`.

## المصادر

`/home/z/Documents/0-project/.git-refs/entity/{zaidd,hassan,postgre}.git` — 34 مرجعاً (zaidd 13، hassan 14، postgre 7)، و8 مراجع تحوي الملف عند طرفها. **9 blobs فريدة**:

| # | blob | ملاحظة |
|---:|---|---|
| 1-8 | `84569b36` … `46f2c275` | السلسلة التاريخية (8 نسخ) |
| 9 | **`a38b2756`** | **الجديدة — `650a58f` / `7c5155b`** |

**0/9 `implements` في المجلد · 0/5 في تاريخ postgre.**

## المخرجات (38 ملفاً)

`الكشف-الشامل.md` · `الكشف-الشامل.html` · **`delta.md` (جديد)** · `النسخ/` (**9 ملفات**، منها **`a38b275…php`**) · `Node-المثالي.php` · `تركيب-مثالي.md` · `members-matrix.csv` · `completeness.json` · `استبعادات.md` · `shadowing.md` · `contract-gap.md` · `tree.md` · `versions.json` · `evolution.csv` · `relations.csv` · `consumers.csv` · `schema.md` · `tests.csv` · `ui.md` · `traits.md` · `inherited.md` · `refs.md` · `README.md` · `agents/` (7 تقارير الأساس).

## البوابات

G1 Preflight: 36 ملفاً · نظافة · وسوم غير موجودة · `.git-refs` = 121 · الحالة الابتدائية مسجّلة.
G2 `refs.md`: 3 معرّفات + `a38b275`.
G3 **9 blobs** · 0/9 · 0/5 · `contract-gap` يقول 0/9.
G4 31 عموداً · كل القيود · **الفهارس الـ13** · المحفزات · `path NOT NULL` · `move_content_node` · `convalidated`.
G5 8 علاقات + مسارَا الكتابة + المستدعي الوحيد.
G6 shadowing: 3 + 2 + `$appends` + الزمن + `last_updated` + `content_json`.
G7 مصفوفة الأعضاء محدثة (4 fillable · 4 casts).
G8 المثالي على `a38b275` · `php -l` · 13 فحصاً · مصدر لكل عضو.
G9 `delta.md` بالمعرّفات الثلاثة + `650a58f` + 0/8→0/9.
G10 Manifest: **38** = 36 + `delta.md` + `النسخ/a38b275…php` · sha256 · JSON صالح · HTML بلا موارد خارجية · لا ملف فارغ · **`README` و`contract-gap` = 0/9** · **`ui.md` يذكر c97fa38/1941385** · **`tests.csv` يذكر NodeSaveService** · **`delta.md` يذكر 32 ولا يذكر «الحالية صفر»** · D13 محفوظ.
G11 نقل مُتحقَّق + `git status` خارج النطاق مطابق للابتدائي.
G12 كوميت واحد يمس `docs/كشف-Node/` فقط.
G13 وسم `node-disclosure-7c5155b` يشير إلى `HEAD`.
G14 لا اختبارات · لا مايجريشنات · لا تعديل كود · تحذير D13 محفوظ في `README` و§10.

## النتيجة النهائية

| البند | القيمة |
|---|---|
| الهدف | `ContentNode` (لا `Node.php`) |
| النسخ | **9 blobs**؛ أول `84569b` 2026-09-30، آخر `a38b275` 2026-12-08 |
| الأب | `Model` لا `Entity` (9/9) |
| الجدول | `content_nodes` — **31 عموداً** |
| الفهارس | **13** (منها تكرار `canonical_urn` المرشح للحذف) |
| القيود | **15** كلها `convalidated=true` |
| `path` | `LTREE NOT NULL` على PostgreSQL بعد backfill |
| `chk_content_node_type` | 5/2/1/2 — أُضيف `NOT VALID` ثم `VALIDATE` |
| `move_content_node` | 3 وسائط؛ الجسم تغيّر؛ المستدعي الإنتاجي الوحيد `BookContentService::updateOrder` |
| `content_json` | مصفوفة كتل TipTap أو وثيقة `doc` — شكلان بلا تطبيع |
| التظليل | **3 حقول خطرة** (`folio_number`/`page_number`/`transcription_status`) + `id` غير ضار + **الزوجان المُزالان** (`is_manually_edited`/`last_editor_id`) |
| `INodeContract` | **غائب 0/9** |
| `implements` في postgre | **0/5** |
| الأساس المثالي | **`a38b275`** — V9 — 20 fillable/7 casts/8 علاقات |
| `Node-المثالي.php` | 337 سطراً · `sha256 52bfc464…` · على `a38b275` · `php -l` ناجح · 13 فحصاً |
| الاختبارات | 3 جديدة (+1232 سطراً، 30 اختباراً) + 2 معدّلة؛ 7 استدعاءات مباشرة لـ`move_content_node`؛ `tests.csv` = 127 صفاً/31 ملفاً |
| المستهلكون | `consumers.csv` = 145 صفاً؛ `ui.md` = 30 صفاً (29 ui + 1 view) |

## قواعد

لا إعادة اشتقاق خارج الكشوف؛ git للحسم. لا تعديل كود/مستودعات. لا `implements INodeContract` ولا urn/path مخترعة. لا accessor مظلِّل يُنسخ. لا حذف أي ملف من الأساس.

### تحذير D13 (محفوظ)

> شُغّل سابقاً `php artisan test` مع `RefreshDatabase` على قاعدة `entity_adapter`، فتم تفريغ `content_nodes` من **51 → 0**، ولم يُعَد البذر في تلك الجولة. التحقق الحي بتاريخ 2026-12-09 يظهر **32 صفاً** أُعيد بذرها قبل هذه المهمة؛ **لم نُعِد البذر** ولم نُشغّل أي اختبار أو مايجريشن. القياسات الحية التاريخية تبقى 51، والحالية 32، ولا يُدّعى أن الجدول بقي فارغاً.

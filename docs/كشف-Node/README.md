# كشف `ContentNode` — دليل المجلد

## تحديد الهدف (Preflight)

- **الهدف = `app/Models/ContentNode.php`** (لا يوجد `app/Models/Node.php`).
- الدليل: `git -C .git-refs/entity/postgre.git ls-tree -r --name-only main -- app/Models | grep -i node` أعاد `app/Models/ContentNode.php` فقط.
- لا `Node.php` في أي مرجع.
- `MatnNode`/`QuranAyah` خارج النطاق.

## المعاني الستة

1. الصنف: `ContentNode.php`.
2. الجدول: `content_nodes` + `content_chunks`.
3. العقد: `INodeContract`/`UnifiedNodeContract`/ADR-015 (إن وُجدت).
4. السمة: `HasNodeMetadata`.
5. الشجرة: `parent_id` · `path` · `move_content_node()`.
6. البوليمورفي: `entity_type` + `entity_id`.

## المصادر

`/home/z/Documents/0-project/.git-refs/entity/{zaidd,hassan,postgre}.git` — 34 مرجعاً. ContentNode غير موجود في zaidd، و1 مرجع في hassan (EntityPostgre)، و7 في postgre.

**8 blobs فريدة** أولية (يُثبتها N1).

## المخرجات

`الكشف-الشامل.md` · `الكشف-الشامل.html` · `النسخ/` · `Node-المثالي.php` · `تركيب-مثالي.md` · `members-matrix.csv` · `completeness.json` · `استبعادات.md` · `shadowing.md` · `contract-gap.md` · `tree.md` · `versions.json` · `evolution.csv` · `relations.csv` · `consumers.csv` · `schema.md` · `tests.csv` · `ui.md` · `inherited.md` · `traits.md` · `refs.md` · `README.md`.

## البوابات

G1 الهدف محدد · G2 8 blobs · G3 المخطط/الشجرة · G4 العلاقات · G5 المستهلكون · G6 shadowing/contract · G7 المصفوفة · G8 المثالي + 12 فحصاً · G9 لا كشف شقيق.

## قواعد

لا إعادة اشتقاق خارج الكشوف؛ git للحسم. لا تعديل كود/مستودعات. لا `implements INodeContract` ولا urn/path مخترعة. لا accessor مظلِّل يُنسخ.

## النتيجة النهائية

| البند | القيمة |
|---|---|
| الهدف | `ContentNode` (لا `Node.php`) |
| النسخ | 8 blobs؛ أول 84569b 2026-09-30، آخر 46f2c2 2026-11-30 |
| الأب | `Model` لا `Entity` (8/8) |
| الجدول | `content_nodes` — 31 عموداً |
| `content_json` | مصفوفة كتل TipTap عملياً؛ وثيقة `doc` في العقد → شكلان |
| التظليل | 5 accessors مباشرة + 2 دلالية |
| `INodeContract` | **غائب 0/8** |
| الأساس | 46f2c2 — 59/59 (119/119) |
| `Node-المثالي.php` | 329 سطراً، `sha256 bf19d731…` |
| الأعضاء | 59 صالحاً؛ 0 مضاف؛ 40 مستبعداً |
| الاختبارات | 82 صفاً / 29 ملفاً؛ 45 شغّلت (211 تأكيداً) |
| المستهلكون | 117 صفاً |

### تحذير

شغّل N6 `php artisan test` مع `RefreshDatabase` على قاعدة `entity_adapter`، فتم تفريغ `content_nodes` (51 → 0) ولم يُعَد البذر. القياسات الحية موثّقة قبل التشغيل؛ يلزم قرار بإعادة البذر.

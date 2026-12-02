# الكشف الشامل لنموذج العقدة `ContentNode`

> **الهدف:** `app/Models/ContentNode.php` — لا يوجد `app/Models/Node.php` في أي مرجع.
> **الدليل:** `git ls-tree -r --name-only main -- app/Models | grep -i node` أعاد `ContentNode.php` فقط.
> **النطاق:** النموذج والجدول والشجرة والعقد والسمة والبوليمورفي. لا كشف مستقل لأصل أو `MatnNode`/`QuranAyah`.

---

## 1. الهوية التاريخية

| البند | القيمة | الدليل |
|---|---|---|
| الهدف | `ContentNode` | `refs.md` |
| الأب | **`Illuminate\Database\Eloquent\Model`** لا `Entity` | 8/8 نسخ |
| الجدول | `content_nodes` | 8/8 |
| أول ظهور | **2026-09-30 00:47:54** — `84569b36` — `071fc196` | hassan |
| آخر ظهور | **2026-11-30 00:28:39** — `46f2c275` — `651b24e2` | postgre/EntityAdapter |
| النسخ الفريدة | **8 blobs** | `rev-list --all --objects` |
| المراجع | 34؛ 8 فقط تحتوي الملف عند طرفها | zaidd 0، hassan 1 (EntityPostgre)، postgre 7 |
| `implements INodeContract` | **لا، 0/8** | N1/N6 |

> `ContentNode` ليس وارثاً لـ`Entity`؛ يستخدم `HasFactory`, `HasUuids`, `SoftDeletes`, `HasNodeMetadata` فقط.

---

## 2. جدول النسخ

| # | blob | التاريخ | LOC | bytes | التغيير |
|---|---|---|---:|---:|---|
| V1 | `84569b36` | 2026-09-30 | 152 | 4124 | إنشاء |
| V2 | `3efc8249` | 2026-09-30 | 411 | 11063 | توسّع fillable/accessors |
| V3 | `6ae17e0d` | 2026-10-02 | 450 | 12055 | `_id`/`getAttribute`/duration |
| V4 | `e043b46d` | 2026-10-02 | 450 | 12084 | تثبيت |
| V5 | `90c4d209` | 2026-10-02 | 460 | 12338 | توسيع |
| V6 | `461139fb` | 2026-10-13 | 479 | 12639 | علاقات book/audio/video/manuscript |
| V7 | `356bb039` | 2026-10-13 | 302 | 8052 | نقل accessors إلى HasNodeMetadata |
| V8 | `46f2c275` | 2026-11-30 | 345 | 10135 | `versions` إلى `node_revisions`، تطبيع `entity_type` |

---

## 3. العقد الحالي

| العضو | القيمة |
|---|---|
| `extends` | `Model` |
| السمات | `HasFactory`, `HasUuids`, `SoftDeletes`, `HasNodeMetadata` |
| `$table` | `content_nodes` |
| `$fillable` | **31 مدخلاً**: 16 لها أعمدة، 15 بلا أعمدة |
| `$casts` | `order:integer`, `content_json:array`, `metadata:array` |
| `$appends` | `_id`, `start_time`, `end_time`, `image_url`, `folio_number`, `content`, `html_content` |
| العلاقات | `entity`, `book`, `audio`, `video`, `manuscript`, `parent`, `children`, `recursiveChildren` |
| الدوال | `createVersion`, `getVersionsAttribute`, aliases `content`/`content_blocks`/`json_content`, ID accessors |

---

## 4. المخطط

| البند | القيمة | الدليل |
|---|---|---|
| أعمدة `content_nodes` | **31** | `schema.md §1` |
| `parent_id` | FK ذاتي **`DEFERRABLE INITIALLY DEFERRED`** | `000030:80-84` |
| `path` | **`LTREE`** + GiST | `000030:77,93` |
| `entity_type` | 4 قيم CHECK: `book,manuscript,audio,video` | `000030:28,89` |
| `content_chunks` | 16 عموداً، FK `CASCADE`، 45 صفاً | `schema.md §6` |
| فهارس | 13، منها GIN لـ`content_json` وGiST لـ`path` | `schema.md §3` |
| `canonical_urn` | عمود بلا توليد في النموذج | N3 |

---

## 5. الشجرة

| البند | الحالة |
|---|---|
| `parent_id` | الشجرة الفعلية؛ 44/51 عقدة لها أب |
| `path` | **0/51 صفاً** مملوء؛ لا كاتب PHP |
| `depth` | 0 في كل الصفوف |
| `is_leaf` | false في كل الصفوف |
| `move_content_node()` | معرّفة في SQL، **0 مستدعٍ من PHP** |
| البديل الفعلي | `BookContentService::updateOrder` يكتب `parent_id` مباشرة، متجاوزاً الدالة |
| `pending_tree_operations` | بلا منتج/مستهلك PHP؛ 0 صف |
| `studio_locks` | بلا نموذج/كاتب؛ 0 صف |

> **النتيجة:** الشجرة مُدارة بـ`parent_id` فقط؛ `path`/`depth`/`is_leaf` معطّلة، ودالة النقل يتيمة.

---

## 6. البوليمورفي

- `entity()` = `morphTo()` على `entity_type` + `entity_id`.
- `book`/`audio`/`video`/`manuscript` = `belongsTo` على `entity_id` **بلا قيد `entity_type`**؛ أي عقدة كتاب يمكن أن تُربط بصوت إذا حُمل النموذج الخطأ.
- `entity_type` المقبول في PostgreSQL: **4 قيم**؛ `morphMap`: **21 alias**. 17 alias مرفوضة بقيد الجدول.
- لا FK على `entity_id`؛ الحذف التتابعي عبر `Entity::deleting → nodes()->delete/forceDelete`.

---

## 7. المحتوى و`content_json`

- `content_json` = مصفوفة كتل TipTap في القاعدة عملياً.
- العقد/الاختبار يتوقعان وثيقة `{"type":"doc",…}` — **شكلان** بلا mutator تطبيعي.
- `content`/`content_blocks`/`json_content`/`html_content` aliases إلى `content_html`/`content_json` وليست أعمدة.
- `content_chunks` تُولَّد عبر `ContentNodeObserver → IndexContentNodeJob → ArchiveIndexingService → LegacyChunkStore`؛ 45 صفاً، 0 embedding.
- `node_revisions` تُكتب عبر `createVersion`؛ 0 صف حيّ.

---

## 8. التظليل (Accessors تحجب أعمدة)

| Accessor | العمود الحقيقي | ما يُقرأ فعلاً | الأثر |
|---|---|---|---|
| `folio_number` | `content_nodes.folio_number` | `metadata['folio_number']` | العمود/Fهرس ميت |
| `page_number` | `content_nodes.page_number` | `metadata['page_number']` | العمود/Fهرس ميت |
| `transcription_status` | `content_nodes.transcription_status` | `metadata` | CHECK/الفهرس ميت |
| `is_manually_edited` | `content_nodes.is_manually_edited` | `metadata` | القيمة الافتراضية |
| `last_editor_id` | `content_nodes.last_editor_id` | `metadata` | FK ميت |
| `start_time`/`end_time` | `start_ms`/`end_ms` | `metadata` | تعارض دلالي |
| `content`/`content_blocks`/`json_content`/`html_content` | لا أعمدة | aliases | توافق فقط |
| `versions` | لا عمود | `node_revisions` | accessor لا علاقة |

**العدد:** 5 تظليل مباشر + 2 دلالي. القياس الحيّ: `page_number` العمود `NULL` والنموذج يعيد `12` من metadata.

---

## 9. فجوة العقد

| البند | الحالة | الدليل |
|---|---|---|
| `INodeContract` كواجهة PHP | **غائب** | لا ملف/0 `implements` |
| `UnifiedNodeContract` | **غائب** | لا ملف |
| `implements` في ContentNode | **0/8** | N1/N6 |
| توليد `urn`/`canonical_urn` | **غائب** | عمود بلا كاتب |
| توليد `path`/`treePath` | **غائب** | 0/51 |
| `move_content_node()` من PHP | **غائب** | 0 استدعاء |
| `content_json` موحّد | **جزئي/متعارض** | شكلان |
| مطابقة أعضاء العقد بالأعمدة | **جزئي** | `type` vs `node_type`, `order` vs `order_index` |

> المواصفة نفسها متعارضة: ADR-015 (camelCase) مقابل §3.5 (snake_case). لم يُخترع `implements`.

---

## 10. المستهلكون والاختبارات

- **117 صف استهلاك** في `consumers.csv`: 28 خدمة، 18 متحكم، 14 نموذج، 14 واجهة، 7 AI، 6 أوامر، 5 مراقبين.
- أكبر كاتب: `UnifiedEditorController`؛ أكبر شجرة: `EntityContentService` + `BookContentService`؛ التقطيع: observer→job→LegacyChunkStore.
- `move_content_node` = 0 مستهلك.
- **82 صف اختبار** في 29 ملفاً؛ 142 اختباراً تلمس ContentNode؛ 45 شُغّلت فعلياً (211 تأكيداً) ونجحت.
- لا اختبار لـ`urn`/`path`/`move_content_node`/العقد.

---

## 11. النسخة المثالية

| البند | القيمة |
|---|---|
| الأساس | `46f2c275` — V8 — 2026-11-30 |
| `completeness_raw` | **59/59 = 100%** |
| `completeness_weighted` | **119/119 = 100%** |
| المضاف | **0** |
| المستبعد | **40** (24 منقولة إلى HasNodeMetadata + 15 fillable بلا عمود + 1 cast) |
| `$fillable` | **16/16** لها أعمدة |
| `$casts` | 3/3 |
| العلاقات | 8 |
| الملف | `Node-المثالي.php` — **329 سطراً**، `sha256 bf19d731…`، `php -l` ناجح |

**قرارات:** `extends Model` بقي؛ لا `implements`؛ حُذفت 15 مفتاح fillable بلا أعمدة؛ أُبقيت السمة `HasNodeMetadata` مع توثيق التظليل؛ لا `chunks()`/`revisions()`/`redirects()` مخترعة.

---

## 12. الفجوات والأدلة

1. **`INodeContract` غائب** — 0 ملف/0 `implements`؛ لا يُضاف.
2. **5 تظليلات مباشرة** — أعمدة `folio/page/transcription/is_manually_edited/last_editor_id` معزولة.
3. **`path`/`depth`/`is_leaf` معطّلة** — 0/51، و`move_content_node` غير مستدعاة.
4. **`content_json` بشكلين** — مصفوفة كتل مقابل وثيقة `doc`.
5. **`entity_type` 4 قيم مقابل 21 morphMap** — 17 alias مرفوضة.
6. **جداول بلا كاتب** — `studio_locks`, `pending_tree_operations`, `node_redirects`, `node_revisions` (0 صف).
7. **علاقات أصل غير محكمة** — `book/audio/video/manuscript` على `entity_id` بلا قيد `entity_type`.
8. **`content_chunks`** — 45 صفاً، 0 embedding؛ التوليد خارج النموذج.

### تحذير تشغيلي

> **N6 شغّل `php artisan test` مع `RefreshDatabase` على قاعدة `entity_adapter`، فتم تفريغ بيانات التطوير:** `content_nodes` من **51 صفاً إلى 0**، ولم يُعَد البذر. كل القياسات الحيّة (51/45/5) موثّقة قبل التشغيل. هذا يخالف روح القراءة فقط؛ يلزم قرار المشرف بإعادة البذر.

### الأدلة

`refs.md` · `versions.json` · `schema.md` · `tree.md` · `relations.csv` · `consumers.csv` · `shadowing.md` · `contract-gap.md` · `tests.csv` · `ui.md` · `traits.md` · `inherited.md` · `members-matrix.csv` · `completeness.json` · `استبعادات.md`.

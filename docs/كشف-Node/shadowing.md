# تظليل `HasNodeMetadata` لأعمدة `content_nodes` — وكيل N7

> **النطاق:** أثر السمة على `ContentNode` فقط. القياسات الحيّة الأصلية من `traits.md §3` و`schema.md §8` (كُشفت في جولة N2/N3)؛ قاعدة `entity_adapter` الحالية بها **0 صف** في `content_nodes` عند تنفيذ N7، فلا يُعاد قياس التوزيع.
>
> **القرار:** السمة **تبقى** في النسخة المثالية (`use HasNodeMetadata`). التظليل **يُوثَّق ولا يُدّعى إصلاحه**، ولا تُخترع إزالة سمة أو حذف عمود.

---

## 1. الأعمدة الخمسة المظلَّلة

| العمود الحقيقي | تعريفه | القيد/الفهرس | ما تفعله السمة | الحكم |
|---|---|---|---|---|
| `folio_number` | `integer NULL` (`000030:40`) | `chk_folio_number (>0)` + فهرس جزئي `idx_content_nodes_folio` | تقرأ/تكتب `metadata.folio_number` كـ**نص** | تظليل كامل + اختلاف نوع (`'12b'` يمرّ في metadata ويرفضه العمود) |
| `page_number` | `integer NULL` (`:42`) | `chk_page_number (>0)` | تقرأ/تكتب `metadata.page_number` | تظليل كامل؛ الفهرسة/الفرز على العمود لا يريان القيمة |
| `transcription_status` | `varchar(30) NOT NULL DEFAULT 'draft'` (`:57`) | `chk_transcription_status` بخمس قيم (`:92`) | تقرأ/تكتب `metadata.transcription_status` | تظليل + تجاوز CHECK |
| `is_manually_edited` | `boolean NOT NULL DEFAULT false` (`:58`) | — | تقرأ/تكتب `metadata.is_manually_edited` | تظليل كامل؛ العمود يبقى `false` |
| `last_editor_id` | `uuid NULL` (`:59`) | **FK → `users.id` `ON DELETE SET NULL`** | تقرأ/تكتب `metadata.last_editor_id` كنص | تظليل + تجاوز FK؛ لا تحقق من وجود المستخدم |

**المصدر البرمجي:** `app/Traits/HasNodeMetadata.php:101-202` (‏`get/setFolioNumberAttribute` · `get/setPageNumberAttribute` · `get/setTranscriptionStatusAttribute` · `get/setIsManuallyEditedAttribute` · `get/setLastEditorIdAttribute`).

**لماذا يحدث:** Eloquent يقدّم الـaccessor على العمود في `HasAttributes::getAttributeValue`، والـmutator على الإسناد في `setAttribute`. فكل قراءة/كتابة لهذه الأسماء تمرّ عبر `metadata`، ولا تصل إلى العمود.

---

## 2. الأدلة (كما قيست في `traits.md §3`)

| القياس (51 صفاً) | النتيجة |
|---|---:|
| `count(folio_number)` | 0 |
| `count(page_number)` | 0 |
| `count(*) WHERE is_manually_edited` | 0 |
| `count(last_editor_id)` | 0 |
| `count(*) WHERE transcription_status <> 'draft'` | 0 (الكل `draft`) |
| `count(*) WHERE metadata ? 'page_number'` | **5** (القيمة `"12"`) |
| `count(*) WHERE metadata ? 'folio_number'` | 0 |
| جذر `metadata` = array | 31 |
| جذر `metadata` = object | 20 |

**إثبات أن `fill()` لا يلمس الأعمدة:**

```text
$m->fill(['transcription_status'=>'verified','is_manually_edited'=>true,
          'last_editor_id'=>'1111...','page_number'=>7]);
$m->getAttributes() = {"title":"x","slug":"x",
  "metadata":"{\"transcription_status\":\"verified\",\"is_manually_edited\":true,
               \"last_editor_id\":\"1111...\",\"page_number\":7}"}
$m->getDirty() = {"title":"x","slug":"x","metadata":"..."}   # لا أعمدة
```

> **حدّ التحقق:** لا صفوف في القاعدة الآن؛ الأرقام أعلاه مأخوذة من كشف N2/N3 ولم تُعَد. ما تحقق منه N7: وجود الأعمدة الخمسة في `information_schema.columns` (31)، وأن ملف المثالي لا يعيد تعريف أي accessor منها. **تعذّر** التحقق السلوكي الحيّ.

---

## 3. المستهلكون الذين يجعلون إزالة السمة مكلفة

| الموضع | الاستدعاء | ما يحدث فعلاً |
|---|---|---|
| `app/Ai/Tools/UpdateContentNodeTool.php:96` | `setAttribute('last_editor_id', $user->id)` | يُكتب في `metadata`، والعمود/FK يبقيان `NULL` |
| `app/Ai/Tools/UpdateContentNodeTool.php:39,85` | `getAttribute('is_manually_edited')` | يقرأ metadata؛ العمود `false` دائماً |
| `app/Ai/Tools/ReadContentNodeTool.php:94,98` | `folio_number` / `is_manually_edited` | من metadata أو `null` |
| `app/Ai/Tools/GetEntityDetailsTool.php:88` | `folio_number` | نفسه |
| `app/Http/Controllers/UnifiedEditorController.php:191,312,395` | `last_editor_id` في `fill`/`update` | metadata فقط |
| `app/Http/Controllers/BookContentController.php:83` | `$child->is_manually_edited = true` | metadata فقط |
| `app/Console/Commands/SeedRealisticData.php:558-559,584-586` | `folio_number` نصي + `is_manually_edited` + `last_editor_id` | يفسّر وجود `page_number` في metadata |
| `app/Console/Commands/SyncStorage.php:271` | `$existing->is_manually_edited` | يقرأ metadata |

كذلك `$appends` (`Node-المثالي.php:63`) يضم `start_time` · `end_time` · `folio_number` · `image_url`، وكلها من السمة. حذف السمة يقطع تسلسل API لهذه المفاتيح.

---

## 4. خيارات الحسم ولماذا لم تُتخذ

| الخيار | الأثر | القرار |
|---|---|---|
| حذف السمة (`use HasNodeMetadata`) | كسر 9 مستهلكين + 4 مفاتيح `$appends` + 5 أعمدة تبقى بلا كاتب | **مرفوض** — تغيير وظيفي واسع لا يبرره الدستور، وممنوع اختراع إزالة سمة «إن كانت ضرورة تشغيلية». |
| حذف الأعمدة الخمسة من المخطط | مخالفة صريحة للوثيقة الحاكمة §3.6 (تعرّفها صريحة) | **مرفوض** — لا يملك N7 صلاحية تعديل المخطط. |
| إعادة كتابة accessors لتكتب العمود | تغيير سلوك 9 مستهلكين + احتمال فشل قيم metadata الحرة (`'12b'`) على CHECK | **مرفوض** — «لا تحسينات غير موجودة»؛ يُسجَّل كتوصية لاحقة. |
| إبقاء الوضع + توثيقه | لا تغيير سلوكي؛ الفجوة مرئية | **المعتمد** |

**توصية لاحقة (لا تُنفَّذ هنا):** إمّا إزالة الـaccessors الخمسة من السمة والاعتماد على الأعمدة مع cast مناسب، أو توحيد `metadata` ككائن وإضافة تحقق يطابق CHECK/FK. تحتاج جولة مخطط + هجرة بيانات من `metadata` إلى الأعمدة.

---

## 5. تظليل غير ضار (لا يُصنَّف استبعاداً)

| العضو | العلاقة بالعمود | الحكم |
|---|---|---|
| `getIdAttribute` | يعيد `(string) $this->attributes['id']` | نفس العمود — لا تعارض |
| `get_IdAttribute`/`set_IdAttribute` | `_id` ↔ `id` | توافق تسمية فقط |
| `getAttribute`/`setAttribute` (تجاوز) | يحوّل `_id` إلى `id` ثم `parent::` | لا يغيّر تخزين أي عمود آخر |
| `getContentAttribute`/`setContentAttribute` | `content` → `content_html` + `plain_text` | لا عمود `content`؛ لا تعارض |
| `getContentBlocksAttribute`/`setContentBlocksAttribute` | `content_blocks` → `content_json` | لا عمود `content_blocks`؛ يعمل على عمود فعلي |
| `getJsonContentAttribute`/`setJsonContentAttribute` | `json_content` → `content_json` | alias فقط |
| `getVersionsAttribute` | `node_revisions` | لا عمود `versions`؛ يقرأ جدولاً قائماً |

هذه بقيت في `Node-المثالي.php` لأنها أعلنها الأساس وتخدم توافقاً قائماً، ولا تظلّل عموداً بقيمة مختلفة.

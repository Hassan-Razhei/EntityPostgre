# تقرير الوكيل N2 — الموروث في `ContentNode` وسمة `HasNodeMetadata`

> **النطاق:** `app/Models/ContentNode.php` + السمات التي يستخدمها بمقدار أثرها.
> **المرجع:** `HEAD = 1d8e483` (2026-11-30) · `ContentNode` blob `46f2c275` · السمة blob `e1832268`.
> **المخرجات:** `docs/كشف-Node/inherited.md` · `docs/كشف-Node/traits.md` · هذا التقرير.
> **لم يُعدَّل أي ملف كود أو مستودع git، ولم يُحذف أي ملف.** لم يُفتح أي نموذج شقيق.

---

## 1. الجواب المباشر

| السؤال | الجواب |
|---|---|
| هل `ContentNode` يرث `Entity`؟ | **لا — 0 عضو موروث من `Entity`**، في النسخة الحالية وفي 8/8 نسخ |
| ماذا يرث؟ | `Illuminate\Database\Eloquent\Model` + `HasFactory` + `HasUuids` + `SoftDeletes` + `HasNodeMetadata` |
| `HasPolymorphicRelations`؟ | **غائبة** (0 من 25 دالة حاضرة) |
| `HasCommonScopes`؟ | **غائبة** (0 من 3 دوال حاضرة) |
| أهم 3 مخاطر | (1) تظليل 5 أعمدة حقيقية وتجاوز CHECK/FK · (2) انقلاب شكل `metadata` (31/51 جذره مصفوفة) · (3) تسلسل API مضلِّل عبر `$appends` |

### الأرقام (انعكاس PHP على الشجرة الحالية)

| البند | العدد |
|---|---:|
| دوال جسم `ContentNode` | 33 |
| دوال السمات الأربع | 57 (`HasFactory` 3 · `HasUuids` 8 · `SoftDeletes` 18 · `HasNodeMetadata` 28) |
| دوال سلسلة `Model` | 418 (`Model` 148 + `HasAttributes` 123 + `HasRelationships` 54 + `HasEvents` 28 + `HasTimestamps` 15 + `GuardsAttributes` 15 + `HidesAttributes` 10 + `HasGlobalScopes` 9 + `PreventsCircularRecursion` 5 + `TransformsToResource` 4 + `ForwardsCalls` 3 + `HasUniqueIds` 2 + `HasCollection` 2) |
| **صافي الموروث** | **475** (418 + 57) |
| **من `Entity`** | **0** |
| خصائص/ثوابت موروثة | 64 خاصية + 2 ثابت (`CREATED_AT`, `UPDATED_AT`)، وقاعدة `$guarded=['*']` |

---

## 2. تظليل `HasNodeMetadata` لأعمدة حقيقية

السمة (28 دالة = 4 مساعدات + 12 زوج accessor/mutator) تقرأ وتكتب `metadata` (JSONB)، بينما الجدول يملك أعمدة حقيقية بنفس الأسماء:

| الخاصية | العمود الحقيقي | القيد في القاعدة | الحكم |
|---|---|---|---|
| `folio_number` | `integer NULL` (`000030:40`) | `CHECK > 0` + فهرس جزئي | **مظلَّل** + اختلاف نوع (السمة `string`) |
| `page_number` | `integer NULL` (`:42`) | `CHECK > 0` | **مظلَّل** |
| `transcription_status` | `varchar(30) NOT NULL DEFAULT 'draft'` (`:57`) | `CHECK` بخمس قيم (`:92`) | **مظلَّل + تجاوز CHECK** |
| `is_manually_edited` | `boolean NOT NULL DEFAULT false` (`:58`) | — | **مظلَّل** |
| `last_editor_id` | `uuid NULL` (`:59`) | **FK → `users.id`** | **مظلَّل + تجاوز FK** |

إضافات دلالية: `start_time`/`end_time` (ثوانٍ float) تقابل `start_ms`/`end_ms` (bigint) بلا تحويل؛ `duration` خاصية وهمية بلا عمود؛ `last_updated` في `$fillable` لكن setter فارغ (فقدان صامت).

**قياس حيّ (51 صفاً):** `count(folio_number)=0` · `count(page_number)=0` · `is_manually_edited=true` = 0 · `count(last_editor_id)=0` · `transcription_status` كلها `draft`؛ بينما `metadata ? page_number` = 5 (القيمة `"12"`). أي أن Eloquent يرى `12` والعمود `NULL`.

---

## 3. تاريخ السمة

| البند | القيمة |
|---|---|
| blobs | **1** (`e1832268…`) |
| أول ظهور | `d8fd4ae` — 2026-10-13 22:44 +0300 — `Hassan-Razhei` — «استخراج وحماية الخصائص الذكية … في HasNodeMetadata (Cycle 5)» |
| آخر تغيير | **لا يوجد** (commit واحد فقط يمسّ الملف) |
| الحجم | 6,245 بايت · 216 سطراً · sha256 `2f73ff6d…` |
| المراجع | `postgre/EntityRefactor` · `EntityAISDK` · `EntityAdapter` (3)؛ غائبة في `hassan` و`zaidd` وبقية فروع postgre |
| في `ContentNode` | النسختان 7 (`356bb039`) و8 (`46f2c275`) فقط؛ 1–6 كان المنطق مضمَّناً داخل الصنف (نقل حرفي للسلوك) |

---

## 4. الأدلة (5)

**د1 — لا وراثة من `Entity` (انعكاس + مصدر):**
```text
app/Models/ContentNode.php:32   class ContentNode extends Model
class_parents(...)              = [Illuminate\Database\Eloquent\Model]
is_subclass_of(..., Entity)     = false
ReflectionClass(Entity)         = abstract (Entity.php:29)
grep "^class ContentNode" النسخ/*.php → 8/8 extends Model
```

**د2 — السمات الأربع فقط:**
```text
ContentNode traits = HasFactory, HasUuids, SoftDeletes, App\Traits\HasNodeMetadata
HasPolymorphicRelations: 25 method(s), present via ContentNode = 0
HasCommonScopes:          3 method(s), present via ContentNode = 0
Model.php لا يستوردهما؛ Entity.php:31 وحده
```

**د3 — التظليل بالقياس الحيّ:**
```text
select count(*) total, count(folio_number), count(page_number),
       count(*) filter (where is_manually_edited), count(last_editor_id),
       count(*) filter (where jsonb_exists(metadata,'page_number'))
from content_nodes;
→ total=51, folio=0, page=0, manual=0, editor=0, meta_page=5
select transcription_status,count(*) group by 1 → draft=51
```

**د4 — `fill()` لا يلمس الأعمدة:**
```text
$m->fill(['transcription_status'=>'verified','is_manually_edited'=>true,
          'last_editor_id'=>'1111...','page_number'=>7]);
$m->getDirty() → {title, slug, metadata} فقط
$m->getAttributes()['metadata'] → '{"transcription_status":"verified",...}'
```

**د5 — التاريخ:**
```text
git -C .git-refs/entity/postgre.git log --all -- app/Traits/HasNodeMetadata.php
→ d8fd4ae 2026-10-13 22:44:00 +0300 Hassan-Razhei (وحيد)
git cat-file -s e1832268 = 6245 · git hash-object app/Traits/HasNodeMetadata.php = e1832268…
```

---

## 5. أهم 3 مخاطر

1. **تظليل الأعمدة وتجاوز القيود:** 5 حقول في `$fillable` تُكتب في `metadata` لا في الأعمدة؛ تتعطّل `CHECK`/`FK`/الفهارس الجزئية، وتبقى الأعمدة على `NULL`/`false`/`draft`. أثر مباشر على أدوات AI (`UpdateContentNodeTool.php:96`) والمحرر (`UnifiedEditorController.php:191`).
2. **عدم تجانس شكل `metadata`:** 31/51 صفاً جذره `[]`؛ السمة تفترض كائناً، والكتابة تحوّل `[]` إلى `{...}`، و`jsonb_object_keys` يفشل (`SQLSTATE 22023`) على المصفوفات.
3. **تسلسل مضلِّل وقراءة مزدوجة:** `$appends` يعرض `folio_number`/`start_time`/`end_time` من `metadata`، و`page_number` يظهر في `toArray` رغم أن العمود `NULL`؛ فأي فلترة/فرز SQL على العمود يخالف ما يراه API.

> خطر رابع مسجَّل: غياب `deleting` (لأن `Entity` ليس أباً) يعني أن حذف عقدة لا يحذف أبناءها، و`getRouteKeyName` يعيد `id` لا `slug`.

---

## 6. المسارات

| الملف | المحتوى |
|---|---|
| `docs/كشف-Node/inherited.md` | جدول الموروث من `Model`/السمات (475)، إثبات 0 من `Entity`، التجاوزات، الفجوات مقابل `Entity` |
| `docs/كشف-Node/traits.md` | الـ28 عضواً، جدول التظليل الخمسة، الاعتماد على `metadata`، القياس الحيّ، تاريخ السمة |
| `agents/N2/report.md` | هذا التقرير |
| `app/Models/ContentNode.php` | السطور 32، 34، 52، 74، 77، 278-292 |
| `app/Traits/HasNodeMetadata.php` | 216 سطراً — 13-216 |

---

## 7. ملاحظات للوكلاء اللاحقين

1. لا تُسجَّل أي دالة من `HasPolymorphicRelations`/`HasCommonScopes` ضمن أعضاء `ContentNode`؛ العدد صحيحه **0**.
2. `children` موجودة في `ContentNode` و`Entity` بمعنيين مختلفين (شجرة `parent_id` مقابل `morphMany`)، فلا تُقارن كعضد واحد.
3. أي حكم على `folio_number`/`page_number`/`transcription_status`/`is_manually_edited`/`last_editor_id` يجب أن يفرّق بين **عمود القاعدة** و**قيمة Eloquent**؛ هما مصدران متباعدان حالياً.
4. `docs/كشف-Node/schema.md` هو مرجع تعريف الأعمدة والقيود؛ لم يُعَد اشتقاقه هنا.

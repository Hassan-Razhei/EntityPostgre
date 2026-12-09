# سمة `HasNodeMetadata` وتظليلها لأعمدة `content_nodes`

> **النطاق:** `app/Traits/HasNodeMetadata.php` + أثرها على `app/Models/ContentNode.php` فقط.
> **المرجع:** `HEAD = 7c5155b` (2026-12-08) — السمة مطابقة للـblob `39a7caf5`، والنموذج للـblob `a38b2756` (النسخة التاسعة).
> **لم يُعدَّل أي ملف.** الأرقام من انعكاس PHP واستعلامات `psql` فعلية على قاعدة `entity_adapter` (32 صفاً حالياً؛ 51 قياس تاريخي).

---

## 0. الحكم المباشر

| السؤال | الجواب |
|---|---|
| ما هي؟ | `trait HasNodeMetadata` (`app/Traits/HasNodeMetadata.php:13`) — 190 سطراً، 24 عضواً |
| من يستخدمها؟ | **`ContentNode` وحده** في `app/` (`ContentNode.php:45`)؛ لا `MatnNode` ولا أي نموذج آخر |
| ماذا تضيف؟ | 4 مساعدات + 10 أزواج accessor/mutator؛ 9 أزواج فوق `metadata` و`last_updated` فوق `updated_at` |
| هل تظلّل أعمدة حقيقية؟ | **نعم، 3 أعمدة فقط**: `folio_number` · `page_number` · `transcription_status` |
| هل تظلّل `is_manually_edited`/`last_editor_id`؟ | **لا بعد `650a58f`** — حُذفت أربع دوال كانت تظلّلهما، فصارا عمودين مباشرين (`ContentNode.php:68-69,93`) |
| هل تعتمد على `metadata`؟ | 9 أزواج تقرأ/تكتب `metadata`؛ `last_updated` يقرأ `updated_at` وmutator بلا أثر (`HasNodeMetadata.php:181-189`) |
| متى ظهرت؟ | أول ظهور `d8fd4ae` (2026-10-13) بـ**28 عضواً** (سياق تاريخي)، ثم `650a58f` (2026-12-07) حذف 4 دوال → **24 عضواً** |

---

## 1. الأعضاء الـ24 (انعكاس كامل)

### 1.1 المساعدات (4)

| الدالة | السطر | التوقيع | السلوك |
|---|---|---|---|
| `getMetadata` | `HasNodeMetadata.php:18` | `(string $key, mixed $default = null): mixed` | `$this->metadata[$key] ?? $default` (`:20`) |
| `setMetadata` | `:26` | `(string $key, mixed $value): static` | يقرأ المصفوفة، يضيف المفتاح، يعيد الإسناد إلى `$this->metadata`، ويعيد `$this` |
| `hasMetadata` | `:38` | `(string $key): bool` | `array_key_exists($key, $this->metadata ?? [])` (`:40`) |
| `forgetMetadata` | `:46` | `(string $key): static` | `unset` ثم إعادة إسناد المصفوفة |

### 1.2 الأزواج الـ10

| # | الخاصية | Accessor | Mutator | مفتاح `metadata` | نوع القيمة | عمود حقيقي بنفس الاسم؟ |
|---:|---|---|---|---|---|---|
| 1 | `start_time` | `getStartTimeAttribute(): ?float` (`:60`) | `setStartTimeAttribute($v)` (`:65`) | `start_time` | `float` | لا (يقابله `start_ms` دلالياً) |
| 2 | `end_time` | `getEndTimeAttribute(): ?float` (`:73`) | `setEndTimeAttribute($v)` (`:78`) | `end_time` | `float` | لا (يقابله `end_ms`) |
| 3 | `duration` | `getDurationAttribute(): ?float` (`:86`) | `setDurationAttribute($v)` (`:91`) | `duration` | `float` | **لا عمود** — خاصية وهمية |
| 4 | `folio_number` | `getFolioNumberAttribute(): ?string` (`:101`) | `setFolioNumberAttribute($v)` (`:106`) | `folio_number` | `string` | **نعم — `folio_number integer`** |
| 5 | `image_url` | `getImageUrlAttribute(): ?string` (`:114`) | `setImageUrlAttribute($v)` (`:119`) | `image_url` | `string` | لا |
| 6 | `page_number` | `getPageNumberAttribute(): ?int` (`:129`) | `setPageNumberAttribute($v)` (`:134`) | `page_number` | `int` | **نعم — `page_number integer`** |
| 7 | `description` | `getDescriptionAttribute(): ?string` (`:142`) | `setDescriptionAttribute($v)` (`:147`) | `description` | `string` | لا |
| 8 | `resource_url` | `getResourceUrlAttribute(): ?string` (`:155`) | `setResourceUrlAttribute($v)` (`:160`) | `resource_url` | `string` | لا |
| 9 | `transcription_status` | `getTranscriptionStatusAttribute(): ?string` (`:168`) | `setTranscriptionStatusAttribute($v)` (`:173`) | `transcription_status` | `string` | **نعم — `varchar(30) NOT NULL DEFAULT 'draft'`** |
| 10 | `last_updated` | `getLastUpdatedAttribute(): ?Carbon` (`:181`) | `setLastUpdatedAttribute($v)` (`:186`) | — | — | لا (يقرأ `updated_at:183`؛ الـsetter **فارغ** `:186-189`) |

**ملاحظات نوعية:**
- `folio_number` يعيد `string` بينما العمود `integer` → اختلاف نوع صريح.
- `start_time`/`end_time` بالثواني (`float`) بينما العمودان `start_ms`/`end_ms` بالميلي ثانية (`bigint`) → ازدواج دلالي بلا تحويل.
- `last_updated` مُدرَج في `$fillable` (`ContentNode.php:70`) لكن setter لا يفعل شيئاً → **إسناد صامت يُهمَل**.
- `is_manually_edited` و`last_editor_id` لم يعودا ضمن السمة؛ `is_manually_edited` يُحوَّل إلى `bool` عبر `ContentNode.php:93`، و`last_editor_id` عمود `uuid` مع FK (`2026_01_01_000030_create_content_nodes_table.php:59`).

### 1.3 الدوال الأربع المحذوفة في `650a58f` (سياق تاريخي)

كانت السمة في blob `e1832268` (commit `d8fd4ae`) تضم **28 عضواً**. حذف `650a58f` منها **26 سطراً** تشمل أربع دوال:

| الدالة | سطرها في `650a58f^` | ماذا كانت تظلّل | ماذا صار بعد الحذف |
|---|---|---|---|
| `getIsManuallyEditedAttribute(): bool` | `:181` | تقرأ `metadata.is_manually_edited` (افتراضي `false`) | تُقرأ من العمود مباشرة، مع cast `boolean` (`ContentNode.php:93`) |
| `setIsManuallyEditedAttribute($value)` | `:186` | تكتب `metadata.is_manually_edited` | تُكتب في العمود مباشرة |
| `getLastEditorIdAttribute(): ?string` | `:194` | تقرأ `metadata.last_editor_id` | تُقرأ من العمود مباشرة (`ContentNode.php:69`) |
| `setLastEditorIdAttribute($value)` | `:199` | تكتب `metadata.last_editor_id` كنص | تُكتب في العمود مع FK → `users.id` |

**الأثر السلوكي:** بعد `650a58f` لم يعد تمرير `is_manually_edited` أو `last_editor_id` في `fill()` يكتب `metadata`؛ أصبح يكتب العمودين. التحقق في الذاكرة (بلا حفظ):

```text
fill(['page_number'=>7,'folio_number'=>'12b','transcription_status'=>'verified',
      'is_manually_edited'=>true,'last_editor_id'=>'3333...'])
getAttributes() = {"metadata":"{\"page_number\":7,\"folio_number\":\"12b\",\"transcription_status\":\"verified\"}",
                   "is_manually_edited":true,"last_editor_id":"3333..."}
getDirty() = ["metadata","is_manually_edited","last_editor_id"]
```

---

## 2. أين تعتمد السمة على `metadata`؟

| الموضع | الاعتماد |
|---|---|
| `HasNodeMetadata.php:20,28,40,48` | قراءة/كتابة `$this->metadata` مباشرة (بلا `data_get` ولا تحقق من النوع) |
| `:62,75,88` | `start_time`/`end_time`/`duration` تقرأ `metadata[...]` |
| `:103,116` | `folio_number`/`image_url` عبر `getMetadata` |
| `:131,144,157,170` | `page_number`/`description`/`resource_url`/`transcription_status` عبر `getMetadata` |
| `:183` | `last_updated` يقرأ `updated_at` لا `metadata`؛ والـsetter `:186-189` فارغ |
| `ContentNode.php:92` | `'metadata' => 'array'` — **الشرط الوحيد** لعمل السمة؛ السمة نفسها لا تعرّف `$casts` |
| `ContentNode.php:67` | `metadata` في `$fillable` → يمكن إسنادها كتلةً |
| `ContentNode.php:96` | `$appends` يضم `start_time` · `end_time` · `folio_number` → تُسلسَل من `metadata` |
| `ContentNode.php:227-235,240-262` | `createVersion`/`getVersionsAttribute` لا يستخدمان `metadata` إطلاقاً (`node_revisions` و`content_html`/`content_json`) |

### شكل `metadata` في قاعدة البيانات الفعلية (32 صفاً حالياً)

| القياس | القيمة | الأثر على السمة |
|---|---:|---|
| إجمالي الصفوف | **32** (created_at من 2026-12-07 22:12:17+03 إلى 2026-12-08 20:20:17+03) | القياس الحالي بعد إعادة البذر وقبل المهمة؛ لا نُعيد البذر |
| جذر `metadata` = **array** | 31 | `$this->metadata['start_time']` بمفتاح نصي غير موجود؛ القراءة ترجع `null` (آمنة) لكن الدمج/الاستعلام المفتاحي يفشل |
| جذر `metadata` = **object** | 1 | الوضع المتوقع للسمة؛ محتواه `start_time=0` و`end_time=10` |
| صفوف `metadata` فيها `page_number` | **0** | العمود `page_number` أيضاً 0 |
| صفوف `metadata` فيها `folio_number`/`transcription_status`/`is_manually_edited`/`last_editor_id` | 0 | الأولان مظلَّلان؛ الأخيران لم يعودا مظلَّلين |
| مفاتيح `metadata` المستخدمة فعلاً | `start_time` (1) · `end_time` (1) | الحقل يُستخدم كحاوية حرة، لا كبديل مخطط |

### القياس التاريخي (51 صفاً قبل إعادة البذر)

| القياس | القيمة | ملاحظة |
|---|---:|---|
| إجمالي الصفوف | **51** | لقطة الأساس (`1d8e483`)، ليست الحالة الحالية |
| جذر `metadata` = array / object | 31 / 20 | 31 صفاً جذره `[]` |
| صفوف `metadata` فيها `page_number` | **5** (القيمة `"12"`) | بينما عمود `page_number` = `NULL` في كل الـ51 |
| صفوف `metadata` فيها `folio_number`/`transcription_status`/`is_manually_edited`/`last_editor_id` | 0 | الأعمدة الحقيقية أيضاً فارغة/افتراضية |
| مفاتيح `metadata` المستخدمة | `reference` (10) · `note` (5) · `source` (5) · `page_number` (5) | حاوية حرة |

**إثبات أن `jsonb_object_keys` يفشل** على الجذور المصفوفية:
```text
SQLSTATE[22023]: cannot call jsonb_object_keys on an array
```
أي أن أي استعلام يبني على «`metadata` كائن» سينهار على 31 صفاً من 32 حالياً (و31 من 51 تاريخياً).

**إثبات انقلاب الشكل عند الكتابة** (تشغيل فعلي على نموذج غير محفوظ):
```text
$n->metadata = []; $n->page_number = 5;
raw metadata attribute = '{"page_number":5}'   # جذر array تحوّل إلى object
```
ومثله: `metadata = ['blocks'=>[]]` + `folio_number='12b'` → `{"blocks":[],"folio_number":"12b"}`.
هذا يفسّر توزيع 31 array / 1 object حالياً: الصف الوحيد الذي كُتب عبر السمة صار كائناً، والباقي بقي `[]`.

---

## 3. التظليل الصريح لأعمدة حقيقية (3 أعمدة)

الترحيل الحالي: `database/migrations/2026_01_01_000030_create_content_nodes_table.php` (`schema.md` §1).

| العمود | تعريفه في PostgreSQL | القيد/الفهرس | ما تفعله السمة | الحكم |
|---|---|---|---|---|
| `folio_number` | `integer NULL` (`:40`) | `chk_folio_number (>0)` (`:85`) + فهرس جزئي `idx_content_nodes_folio` (`:95`) | تقرأ/تكتب `metadata.folio_number` كـ**نص** (`HasNodeMetadata.php:101-109`) | **تظليل كامل + اختلاف نوع** (`'12b'` يمرّ في metadata ويرفضه العمود) |
| `page_number` | `integer NULL` (`:42`) | `chk_page_number (>0)` (`:86`) | تقرأ/تكتب `metadata.page_number` (`:129-137`) | **تظليل كامل**؛ الفهرسة/الفرز على العمود لا يريان القيمة |
| `transcription_status` | `varchar(30) NOT NULL DEFAULT 'draft'` (`:57`) | `chk_transcription_status` بخمس قيم (`:92`) | تقرأ/تكتب `metadata.transcription_status` (`:168-176`) | **تظليل + تجاوز CHECK**؛ اختبار السمة نفسه يؤكد `'completed'` (`tests/Unit/Traits/HasNodeMetadataTest.php:61`) وهي قيمة **غير مسموحة** في العمود |

### ما لم يعد مظلَّلاً: `is_manually_edited` و`last_editor_id`

حتى blob `e1832268` (تاريخياً) كانت السمة تظلّل خمسة أعمدة. بعد `650a58f` حُذفت دوال `is_manually_edited` و`last_editor_id` الأربع، فلم يبقَ منهما في السمة أي accessor/mutator:

| العمود | قبل `650a58f` (تاريخي) | بعد `650a58f` (الحالي) | الدليل |
|---|---|---|---|
| `is_manually_edited` | accessor/mutator يقرأ/يكتب `metadata` | عمود مباشر + cast `boolean` | `ContentNode.php:68,93`؛ لا ذكر في `HasNodeMetadata.php` |
| `last_editor_id` | accessor/mutator يقرأ/يكتب `metadata` | عمود مباشر + FK → `users.id` | `ContentNode.php:69`؛ `2026_01_01_000030_create_content_nodes_table.php:59` |

أي قيمة قديمة لهذين المفتاحين داخل `metadata` أصبحت **خاملة**: Eloquent يقرأ العمود ولا يدمج `metadata`. القياس الحالي: `metadata` لا يحوي أيًّا من المفتاحين (0/32)، بينما العمودان يحملان القيمة في **صف واحد** فقط (`is_manually_edited=true` و`last_editor_id` غير `NULL` في 1/32).

### أدلة القياس الحيّ الحالي (32 صفاً)

| القياس | النتيجة |
|---|---:|
| إجمالي الصفوف | **32** (created_at 2026-12-07/08) |
| `count(folio_number)` | 0 |
| `count(page_number)` | 0 |
| `count(*) WHERE is_manually_edited` | **1** (و31 `false`) |
| `count(last_editor_id)` | **1** |
| `count(*) WHERE transcription_status <> 'draft'` | 0 (الـ32 كلها `draft`) |
| `count(*) WHERE metadata ? 'page_number'` | 0 |
| `count(*) WHERE metadata ? 'folio_number'` | 0 |
| `count(*) WHERE metadata ? 'transcription_status'` | 0 |
| `count(*) WHERE metadata ? 'is_manually_edited'` | 0 |
| `count(*) WHERE metadata ? 'last_editor_id'` | 0 |
| `jsonb_typeof(metadata)` | array=31 · object=1 |

**التظليل الحالي كامن:** لا توجد قيم في `metadata` ولا في أعمدة `folio_number`/`page_number` (0/32)، و`transcription_status` كله `draft`؛ لكن السلوك باقٍ: أي كتابة عبر `$node->folio_number` أو `$node->page_number` أو `$node->transcription_status` ستذهب إلى `metadata` لا إلى العمود.

### القياس التاريخي (51 صفاً قبل إعادة البذر)

| القياس | النتيجة |
|---|---:|
| إجمالي الصفوف | 51 |
| `count(folio_number)` | 0 |
| `count(page_number)` | 0 |
| `count(*) WHERE is_manually_edited` | 0 |
| `count(last_editor_id)` | 0 |
| `count(*) WHERE transcription_status <> 'draft'` | 0 (الكل `draft`) |
| `count(*) WHERE metadata ? 'page_number'` | 5 (القيمة `"12"`) |
| `count(*) WHERE metadata ? 'folio_number'` | 0 |
| `jsonb_typeof(metadata)` | array=31 · object=20 |

**قراءة/كتابة فعلية في الذاكرة** (نموذج غير محفوظ، بلا كتابة قاعدة بيانات):
```text
$node->page_number                   = 12          # من metadata
$node->getRawOriginal('page_number') = NULL        # العمود الحقيقي
$node->toArray()['page_number']      = 12          # يُسلسَل من accessor
$node->folio_number                  = '12b'       # من metadata
$node->getRawOriginal('folio_number')= NULL        # العمود الحقيقي
$node->is_manually_edited            = false       # من العمود، رغم أن metadata تقول true
$node->last_editor_id                = NULL        # من العمود، رغم أن metadata تحمل uuid
```

**إثبات أن `fill()` يكتب metadata للثلاثة فقط ويلمس العمودين الآخرين:**
```text
$m->fill(['transcription_status'=>'verified','is_manually_edited'=>true,
          'last_editor_id'=>'1111...','page_number'=>7,'folio_number'=>'12b']);
$m->getAttributes() =
  {"metadata":"{\"page_number\":7,\"folio_number\":\"12b\",\"transcription_status\":\"verified\"}",
   "is_manually_edited":true,"last_editor_id":"1111..."}
$m->getDirty() = ["metadata","is_manually_edited","last_editor_id"]   # metadata + العمودان
```
أي أن الحقول الخمسة موجودة في `$fillable`، لكن الإسناد الجماعي يوزّعها: `page_number`/`folio_number`/`transcription_status` إلى `metadata`، و`is_manually_edited`/`last_editor_id` إلى العمودين.

---

## 4. أثر التظليل على المستهلكين (أمثلة)

| الموضع | الاستدعاء | ما يحدث فعلاً |
|---|---|---|
| `app/Services/Studio/NodeSaveService.php:78-89` | `ContentNode::query()->whereKey(...)->update([... 'is_manually_edited'=>true,'last_editor_id'=>$userId ...])` | **query builder** يكتب العمودين مباشرة، ويتجاوز accessors/السمة |
| `app/Http/Controllers/BookContentController.php:119,169` | `$this->nodeSaveService->save(...)` | لم يعد يكتب `is_manually_edited` بنفسه؛ لا ذكر للحقل في الملف (grep = 0) |
| `app/Http/Controllers/UnifiedEditorController.php:244,431,562` | `$this->nodeSaveService->save(...)` | لم يعد يكتب `last_editor_id` بنفسه؛ لا ذكر للحقل في الملف (grep = 0) |
| `app/Ai/Tools/UpdateContentNodeTool.php:39,85` | `$node->getAttribute('is_manually_edited')` | يقرأ **العمود** الآن (cast bool) |
| `app/Ai/Tools/UpdateContentNodeTool.php:96` | `$node->setAttribute('last_editor_id', $this->user->id)` | يكتب **العمود** الآن (لا accessor) |
| `app/Ai/Tools/ReadContentNodeTool.php:94-95` | `folio_number` / `page_number` | من **metadata** عبر السمة، لا من العمودين |
| `app/Ai/Tools/ReadContentNodeTool.php:98` | `is_manually_edited` | من **العمود** الآن |
| `app/Ai/Tools/GetEntityDetailsTool.php:88` | `folio_number` | من metadata |
| `app/Services/EntityContentService.php:73-84` | يزيل `folio_number`/`page_number` من `$data` ويكتبهما في `$metadata` | يغذّي التظليل الثلاثي (`page_number` يُقصّ إلى `int`) |
| `app/Console/Commands/SyncManuscriptPages.php:237-262` | `whereRaw("(metadata->>'page_number')::int = ?")` ثم `'page_number' => ...` | يعتمد على `metadata.page_number` لا العمود |
| `app/Console/Commands/SyncManuscriptsData.php:381-398` | نفسه | نفسه |
| `app/Console/Commands/SeedRealisticData.php:558-559,584-586` | `is_manually_edited`/`last_editor_id`/`folio_number` | الحقلان الأولان يصلان إلى العمودين الآن؛ `folio_number` يمرّ عبر `EntityContentService` إلى metadata |
| `app/Console/Commands/SyncStorage.php:271` | `$existing->is_manually_edited` | يقرأ **العمود** الآن |

> **دقة أدوات AI:** `UpdateContentNodeTool` لا يقرأ `folio_number`/`page_number`/`transcription_status` عند `7c5155b`؛ يقرأ `is_manually_edited` (`:39,85`) ويكتب `last_editor_id` (`:96`) في العمودين. `ReadContentNodeTool` يقرأ `folio_number`/`page_number` (`:94-95`) و`is_manually_edited` (`:98`)، ولا يقرأ `transcription_status`. ولا مستهلك لـ`transcription_status` في `app/` خارج السمة (`grep` = 0)؛ الاختبار الوحيد يكتب `'completed'` في `metadata` عبر السمة. أما `is_manually_edited`/`last_editor_id` فلم يعد أي مستهلك يكتبهما في `metadata` بعد `650a58f`.

> النتيجة: أي تقرير/فهرسة/تحقق يعتمد على **الأعمدة** يرى `NULL`/`false`/`draft` للحقول الثلاثة المظلَّلة، بينما Eloquent يرى قيماً أخرى من `metadata`؛ أما الحقلان المحرَّران فيُخزَّنان في العمودين لكل المسارات.

---

## 5. تفاعل السمة مع `$appends` و`toArray`

`ContentNode::$appends` = `_id, start_time, end_time, image_url, folio_number, content, html_content` (`ContentNode.php:96`).

| المفتاح | مصدره | ملاحظة |
|---|---|---|
| `start_time` · `end_time` · `folio_number` | **السمة** | تُسلسَل من `metadata` (`HasNodeMetadata.php:60-68,73-81,101-109`) بينما الأعمدة `start_ms`/`end_ms`/`folio_number` قد تحمل شيئاً آخر (أو `NULL`) |
| `image_url` | السمة | لا عمود → لا تعارض |
| `_id` · `content` · `html_content` | `ContentNode` نفسه | ليست من السمة (`ContentNode.php:269-272,305-324`) |
| `page_number` · `transcription_status` | السمة لكن **ليست في `$appends`** | تظهر في `toArray` لأن `HasAttributes::attributesToArray` يمرّر كل مفتاح موجود في `$attributes` عبر الـaccessor — أي أن `page_number` يظهر `12` رغم أن العمود `NULL` |
| `is_manually_edited` · `last_editor_id` | **عمودان مباشران** | ليسا في `$appends` ولا accessor؛ يظهران في `toArray` بقيمة العمود، وأي قيمة في `metadata` تُهمَل |

**إثبات `toArray` (تشغيل في الذاكرة):**
```text
raw: page_number=NULL, folio_number=NULL, is_manually_edited=false, last_editor_id=null
metadata: {"page_number":"12","folio_number":"12b","is_manually_edited":true,
           "last_editor_id":"2222...","transcription_status":"verified"}
toArray()['page_number']          = 12          # من accessor/metadata
toArray()['folio_number']         = '12b'       # من appends/metadata
toArray()['is_manually_edited']   = false       # من العمود
toArray()['last_editor_id']       = null        # من العمود
```

---

## 6. ما لا تفعله السمة

| البند | الحالة |
|---|---|
| `boot*` / `initialize*` | **لا يوجد** — لا أحداث ولا تهيئة، أثرها محصور في تحويل الخصائص |
| خصائص (`$casts`/`$appends`/`$fillable`) | **لا تعرّف شيئاً** — تعتمد كلياً على النموذج المستضيف |
| Scopes | لا |
| تحقق من القيم | لا (لا type-checking مقابل CHECK/FK) |
| تحويل الوحدات | لا (`start_time` ثوانٍ ↔ `start_ms` ميلي ثانية بلا تحويل) |
| دعم جذر مصفوفة | لا — تفترض أن `metadata` كائن |
| `last_updated` | getter يعيد `updated_at` (`:181-184`)؛ setter **فارغ** (`:186-189`) مع أن الحقل في `$fillable` (`ContentNode.php:70`) → إسناد صامت يُهمَل |
| `is_manually_edited` / `last_editor_id` | **لم يعودا من السمة**؛ لا accessor/mutator لهما بعد `650a58f`، ويُقرآن ويُكتبان كعمودين مباشرين |

---

## 7. تاريخ السمة (blobs وأول ظهور وآخر تغيير)

| البند | القيمة |
|---|---|
| عدد الـblobs الفريدة | **2** |
| الحالي (HEAD `7c5155b`) | `39a7caf5212be7a6edc533c67c5f5d0bc0e3ab06` — sha256 `8314a96e80364424f83c01b66ca2cd5dd729bbf778d8bdd12a044c546ff25192` — 5,504 بايت / 190 سطراً / **24 عضواً** |
| السابق (تاريخي) | `e18322684532a070e65f265eb60bfd0bc1d5250a` — sha256 `2f73ff6dacba12351cd1c4aa4204e487b69accb42bce3b7761e78c48373d6a8a` — 6,245 بايت / 216 سطراً / **28 عضواً** |
| أول ظهور | commit `d8fd4aee5883e3f3af8a815e0c423501dd43df9a` — 2026-10-13 22:44:00 +0300 — `Hassan-Razhei` |
| رسالة أول commit | `refactor(models): استخراج وحماية الخصائص الذكية لشجرة المحتوى في HasNodeMetadata (Cycle 5)` |
| آخر تغيير | commit `650a58f090c08a186e67434c45919320717f004a` — 2026-12-07 17:12:02 +0300 — `ZaiddCloud` — **−26 سطراً** (حذف 4 دوال) |
| الشجرة الحالية | `git hash-object app/Traits/HasNodeMetadata.php` = `39a7caf5…` (مطابق) |
| المستودع | `postgre` (فرع `EntityAdapter` هو الوحيد الذي انتقل إلى `39a7caf`) |

### تتبّع الـblobين (سياق تاريخي)

| المرحلة | commit | blob | الأعضاء | الأسطر |
|---|---|---|---:|---:|
| أول استخراج | `d8fd4ae` (2026-10-13) | `e1832268` | 28 (تاريخي) | 216 |
| إزالة تظليل الحفظ | `650a58f` (2026-12-07) | `39a7caf` | **24** | **190** |

### المراجع التي تحوي السمة عند طرفها (3 من 34)

| المرجع | blob السمة | العدد |
|---|---|---:|
| `postgre/refs/heads/EntityRefactor` (`82d03e8`) | `e1832268` | 28 (تاريخي) |
| `postgre/refs/heads/EntityAISDK` (`2f40a1d`) | `e1832268` | 28 (تاريخي) |
| `postgre/refs/heads/EntityAdapter` (`7c5155b`) | `39a7caf` | **24** |
| باقي مراجع postgre (`main`/`EntityAuth`/`EntityFront`/`entity-storage`) | **لا ملف** — `ContentNode` عندها blob `90c4d209` بلا السمة | — |
| `hassan` (14 مرجعاً) | **لا ملف** — حتى `EntityPostgre` (blob `90c4d209`) بلا السمة | — |
| `zaidd` (13 مرجعاً) | لا `ContentNode` أصلاً | — |

### صلة السمة بتاريخ `ContentNode`

| نسخة `ContentNode` | blob | السمة؟ | ملاحظة |
|---:|---|---|---|
| 1–6 | `84569b36` … `461139fb` | **لا** | المنطق داخل الصنف بأحجام متفاوتة: 4 getters في `84569b36` → 43 accessor/mutator (22 getter + 21 setter) في `461139fb` |
| 7 | `356bb039` | **نعم** | commit `d8fd4ae` نفسه: استُخرجت **24 دالة** من الصنف إلى السمة وبقيت 19 توافقية في الصنف (−179/+2 سطراً) |
| 8 | `46f2c275` | **نعم** | `651b24e` (2026-11-30)؛ السمة عندها 28 عضواً (تاريخي) |
| 9 | `a38b2756` | **نعم (24)** | `650a58f` (2026-12-07)؛ الحالة الحالية، 3 تظليلات فقط |

> الاستخراج في `d8fd4ae` كان **نقلاً حرفياً للسلوك** (نفس مفاتيح `metadata` ونفس الأنواع)، فلم يتغيّر التظليل بين النسختين 6 و7؛ تغيّر مكان الكود فقط. أما `650a58f` فغيّر السلوك: حذف تظليل `is_manually_edited`/`last_editor_id`، فانتقل التظليل من 5 أعمدة (تاريخي) إلى **3**.

---

## 8. الأدلة (≥3)

**د1 — الهوية والعدد:**
```text
ReflectionClass(App\Traits\HasNodeMetadata::class)->getMethods() = 24
انقسامها: 4 مساعدات + 10 accessors + 10 mutators
استخدامها في app/: ContentNode.php:45 فقط (grep HasNodeMetadata)
```

**د2 — التظليل بالقياس الحيّ الحالي (32 صفاً) + التاريخي (51):**
```text
الحالي: total=32 · folio_col=0 · page_col=0 · manual_true=1 · editor_col=1
        transcription_status: draft=32 (لا قيمة أخرى) · manual: false=31 · true=1
        metadata ? page_number=0 · folio_number=0 · transcription_status=0
        metadata ? is_manually_edited=0 · last_editor_id=0
        metadata root: array=31 · object=1

التاريخي: total=51 · folio_col=0 · page_col=0 · manual_true=0 · editor_col=0
          transcription_status: draft=51
          metadata ? page_number=5 (القيمة "12") · العمود page_number=NULL في 51
          metadata root: array=31 · object=20
```

**د3 — `fill()` يوزّع الحقول:**
```text
fill([page_number, folio_number, transcription_status, is_manually_edited, last_editor_id])
⇒ getDirty() = ["metadata","is_manually_edited","last_editor_id"]
```

**د4 — التاريخ:**
```text
git log --all -- app/Traits/HasNodeMetadata.php
→ 650a58f 2026-12-07 17:12:02 +0300 ZaiddCloud   (24 عضواً)
→ d8fd4ae 2026-10-13 22:44:00 +0300 Hassan-Razhei (28 عضواً، تاريخي)
git cat-file -s 39a7caf = 5504 · wc -l = 190
git cat-file -s e1832268 = 6245 · wc -l = 216
git hash-object app/Traits/HasNodeMetadata.php = 39a7caf…
```

**د5 — لا دعم لجذر مصفوفة:**
```text
select jsonb_object_keys(metadata) from content_nodes
→ SQLSTATE[22023] cannot call jsonb_object_keys on an array   (31 صفاً من 32)
```

**د6 — الحقلان لم يعودا مظلَّلين:**
```text
raw: is_manually_edited=false, last_editor_id=null
metadata: is_manually_edited=true, last_editor_id="2222..."
$node->is_manually_edited = false · $node->last_editor_id = null   # من العمودين
```

---

## 9. أهم المخاطر (مرتّبة)

1. **تظليل 3 أعمدة حقيقية + تجاوز القيود:** `folio_number`/`page_number`/`transcription_status` تُقرأ وتُكتب من `metadata`، فلا تعمل `CHECK` ولا الفهارس الجزئية، وتبقى الأعمدة فارغة/افتراضية (مثبت حالياً: 0/32). `is_manually_edited`/`last_editor_id` خرجا من هذا الخطر بعد `650a58f`، لكن بلا backfill.
2. **غياب backfill من `metadata` إلى الأعمدة:** القيم التاريخية في `metadata` (مثل `page_number` في 5 صفوف من 51) لا تنتقل تلقائياً إلى العمود؛ وأي قيمة قديمة لـ`is_manually_edited`/`last_editor_id` داخل `metadata` أصبحت خاملة بعد حذف accessors. الحالي: 0/32 لكل مفاتيح التظليل داخل `metadata`.
3. **انقلاب شكل `metadata`:** السمة تفترض كائناً، بينما 31 صفاً من 32 جذره `[]`؛ الكتابة تحوّل `[]` إلى `{"key":...}` وتكسر أي استعلام يعتمد على `jsonb_object_keys`/`?`.
4. **تسلسل مضلِّل:** `$appends` يضم `folio_number`/`start_time`/`end_time` من `metadata`، و`page_number` يظهر في `toArray` من accessor رغم أن العمود `NULL` — فيرى المستهلك (API/أدوات AI) قيمة لا وجود لها في القاعدة.
5. **ازدواج الزمن بلا تحويل:** `start_time`/`end_time` بالثواني (`float`) في `metadata` بينما العمودان `start_ms`/`end_ms` بالميلي ثانية (`bigint`) (`2026_01_01_000030_create_content_nodes_table.php:43-44,88`)؛ لا تحويل ولا مزامنة، و`chk_time_range` يحمي العمودين فقط.
6. **فقدان صامت:** `last_updated` في `$fillable` (`ContentNode.php:70`) لكن setter فارغ (`HasNodeMetadata.php:186-189`).

---

## 10. مسارات ذات صلة

- `app/Traits/HasNodeMetadata.php` — السمة (190 سطراً، 24 عضواً).
- `app/Models/ContentNode.php:43,45,49-84,86-94,96` — التركيب والاعتماد والخصائص.
- `app/Services/Studio/NodeSaveService.php:78-89` — كتابة `is_manually_edited`/`last_editor_id` عبر query builder.
- `database/migrations/2026_01_01_000030_create_content_nodes_table.php:40,42,43-44,57,58,59,85,86,88,92,95` — الأعمدة والقيود المظلَّلة.
- `tests/Unit/Traits/HasNodeMetadataTest.php` — الاختبار الذي يكرّس السلوك (ويثبت تجاوز CHECK عبر `'completed'` في `:61`).
- `docs/كشف-Node/schema.md` §1، §3 — تعريف الأعمدة والقيود.
- `docs/كشف-Node/inherited.md` — الموروث من `Model`.

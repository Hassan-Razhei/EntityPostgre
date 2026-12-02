# سمة `HasNodeMetadata` وتظليلها لأعمدة `content_nodes`

> **النطاق:** `app/Traits/HasNodeMetadata.php` + أثرها على `app/Models/ContentNode.php` فقط.
> **المرجع:** `HEAD = 1d8e483` (2026-11-30) — السمة مطابقة للـblob `e1832268`، والنموذج للـblob `46f2c275`.
> **لم يُعدَّل أي ملف.** الأرقام من انعكاس PHP واستعلامات `psql` فعلية على قاعدة `entity_adapter`.

---

## 0. الحكم المباشر

| السؤال | الجواب |
|---|---|
| ما هي؟ | `trait HasNodeMetadata` (`app/Traits/HasNodeMetadata.php:13`) — 216 سطراً، 28 دالة |
| من يستخدمها؟ | **`ContentNode` وحده** في `app/` (`ContentNode.php:34`)؛ لا `MatnNode` ولا أي نموذج آخر |
| ماذا تضيف؟ | 4 مساعدات + 12 زوج accessor/mutator، كلها فوق حقل `metadata` (JSONB) |
| هل تظلّل أعمدة حقيقية؟ | **نعم، 5 أعمدة**: `folio_number` · `page_number` · `transcription_status` · `is_manually_edited` · `last_editor_id` |
| هل تعتمد على `metadata`؟ | كل الـ12 accessor تقرأ/تكتب `metadata` **عدا** `last_updated` (يقرأ `updated_at` وmutator بلا أثر) |
| متى ظهرت؟ | أول ظهور `d8fd4ae` (2026-10-13 22:44 +0300)، blob واحد لم يتغيّر بعدها |

---

## 1. الأعضاء الـ28 (انعكاس كامل)

### 1.1 المساعدات (4)

| الدالة | التوقيع | السلوك |
|---|---|---|
| `getMetadata` | `(string $key, mixed $default = null): mixed` | `$this->metadata[$key] ?? $default` |
| `setMetadata` | `(string $key, mixed $value): static` | يقرأ المصفوفة، يضيف المفتاح، يعيد الإسناد إلى `$this->metadata`، ويعيد `$this` |
| `hasMetadata` | `(string $key): bool` | `array_key_exists($key, $this->metadata ?? [])` |
| `forgetMetadata` | `(string $key): static` | `unset` ثم إعادة إسناد المصفوفة |

### 1.2 الأزواج الـ12

| # | الخاصية | Accessor | Mutator | مفتاح `metadata` | نوع القيمة | عمود حقيقي بنفس الاسم؟ |
|---:|---|---|---|---|---|---|
| 1 | `start_time` | `getStartTimeAttribute(): ?float` | `setStartTimeAttribute($v)` | `start_time` | `float` | لا (يقابله `start_ms` دلالياً) |
| 2 | `end_time` | `getEndTimeAttribute(): ?float` | `setEndTimeAttribute($v)` | `end_time` | `float` | لا (يقابله `end_ms`) |
| 3 | `duration` | `getDurationAttribute(): ?float` | `setDurationAttribute($v)` | `duration` | `float` | **لا عمود** — خاصية وهمية |
| 4 | `folio_number` | `getFolioNumberAttribute(): ?string` | `setFolioNumberAttribute($v)` | `folio_number` | `string` | **نعم — `folio_number integer`** |
| 5 | `image_url` | `getImageUrlAttribute(): ?string` | `setImageUrlAttribute($v)` | `image_url` | `string` | لا |
| 6 | `page_number` | `getPageNumberAttribute(): ?int` | `setPageNumberAttribute($v)` | `page_number` | `int` | **نعم — `page_number integer`** |
| 7 | `description` | `getDescriptionAttribute(): ?string` | `setDescriptionAttribute($v)` | `description` | `string` | لا |
| 8 | `resource_url` | `getResourceUrlAttribute(): ?string` | `setResourceUrlAttribute($v)` | `resource_url` | `string` | لا |
| 9 | `transcription_status` | `getTranscriptionStatusAttribute(): ?string` | `setTranscriptionStatusAttribute($v)` | `transcription_status` | `string` | **نعم — `varchar(30) NOT NULL DEFAULT 'draft'`** |
| 10 | `is_manually_edited` | `getIsManuallyEditedAttribute(): bool` | `setIsManuallyEditedAttribute($v)` | `is_manually_edited` | `bool` | **نعم — `boolean NOT NULL DEFAULT false`** |
| 11 | `last_editor_id` | `getLastEditorIdAttribute(): ?string` | `setLastEditorIdAttribute($v)` | `last_editor_id` | `string` | **نعم — `uuid` + FK → `users.id`** |
| 12 | `last_updated` | `getLastUpdatedAttribute(): ?Carbon` | `setLastUpdatedAttribute($v)` | — | — | لا (يقرأ `updated_at`؛ الـsetter **فارغ**) |

**ملاحظات نوعية:**
- `folio_number` يعيد `string` بينما العمود `integer` → اختلاف نوع صريح.
- `start_time`/`end_time` بالثواني (`float`) بينما العمودان `start_ms`/`end_ms` بالميلي ثانية (`bigint`) → ازدواج دلالي بلا تحويل.
- `is_manually_edited` يعيد `bool` دائماً، فلا يمكن تمييز «غير مضبوط» عن `false`.
- `last_updated` مُدرَج في `$fillable` (`ContentNode.php:55`) لكن setter لا يفعل شيئاً → **إسناد صامت يُهمَل**.

---

## 2. أين تعتمد السمة على `metadata`؟

| الموضع | الاعتماد |
|---|---|
| `HasNodeMetadata.php:20,28,40,48` | قراءة/كتابة `$this->metadata` مباشرة (بلا `data_get` ولا تحقق من النوع) |
| `:62,75,88` | `start_time`/`end_time`/`duration` تقرأ `metadata[...]` |
| `:103,116` | `folio_number`/`image_url` عبر `getMetadata` |
| `:131,144,157,170,183,196` | `page_number`/`description`/`resource_url`/`transcription_status`/`is_manually_edited`/`last_editor_id` عبر `getMetadata` |
| `ContentNode.php:74` | `'metadata' => 'array'` — **الشرط الوحيد** لعمل السمة؛ السمة نفسها لا تعرّف `$casts` |
| `ContentNode.php:52` | `metadata` في `$fillable` → يمكن إسنادها كتلةً |
| `ContentNode.php:77` | `$appends` يضم `start_time` · `end_time` · `folio_number` → تُسلسَل من `metadata` |
| `ContentNode.php:211,221,223` | `createVersion` لا يستخدم `metadata` إطلاقاً (يستخدم `content_html`/`content_json`/`content_hash`) |

### شكل `metadata` في قاعدة البيانات الفعلية (51 صفاً)

| القياس | القيمة | الأثر على السمة |
|---|---:|---|
| جذر `metadata` = **array** | 31 | `$this->metadata['start_time']` بمفتاح نصي غير موجود؛ القراءة ترجع `null` (آمنة) لكن الدمج/الاستعلام المفتاحي يفشل |
| جذر `metadata` = **object** | 20 | الوضع المتوقع للسمة |
| صفوف `metadata` فيها `page_number` | **5** (القيمة `"12"`) | بينما عمود `page_number` = `NULL` في **كل** الصفوف الـ51 |
| صفوف `metadata` فيها `folio_number`/`transcription_status`/`is_manually_edited`/`last_editor_id` | 0 | الأعمدة الحقيقية أيضاً فارغة/افتراضية |
| مفاتيح `metadata` المستخدمة فعلاً | `reference` (10) · `note` (5) · `source` (5) · `page_number` (5) | الحقل يُستخدم كحاوية حرة، لا كبديل مخطط |

**إثبات أن `jsonb_object_keys` يفشل** على الجذور المصفوفية:
```text
SQLSTATE[22023]: cannot call jsonb_object_keys on an array
```
أي أن أي استعلام يبني على «`metadata` كائن» سينهار على 31 صفاً من 51.

**إثبات انقلاب الشكل عند الكتابة** (تشغيل فعلي على نموذج غير محفوظ):
```text
$n->metadata = []; $n->page_number = 5;
raw metadata attribute = '{"page_number":5}'   # جذر array تحوّل إلى object
```
ومثله: `metadata = ['blocks'=>[]]` + `folio_number='12b'` → `{"blocks":[],"folio_number":"12b"}`.
هذا يفسّر توزيع 31 array / 20 object: الصفوف التي كُتبت عبر السمة صارت كائنات، والباقي بقي `[]`.

---

## 3. التظليل الصريح لأعمدة حقيقية (5 أعمدة)

الترحيل الحالي: `database/migrations/2026_01_01_000030_create_content_nodes_table.php` (`schema.md` §1).

| العمود | تعريفه في PostgreSQL | القيد/الفهرس | ما تفعله السمة | الحكم |
|---|---|---|---|---|
| `folio_number` | `integer NULL` (`:40`) | `chk_folio_number (>0)` (`:85`) + فهرس جزئي `idx_content_nodes_folio` (`:95`) | تقرأ/تكتب `metadata.folio_number` كـ**نص** | **تظليل كامل + اختلاف نوع** (`'12b'` يمرّ في metadata ويرفضه العمود) |
| `page_number` | `integer NULL` (`:42`) | `chk_page_number (>0)` (`:86`) | تقرأ/تكتب `metadata.page_number` | **تظليل كامل**؛ الفهرسة/الفرز على العمود لا يريان القيمة |
| `transcription_status` | `varchar(30) NOT NULL DEFAULT 'draft'` (`:57`) | `chk_transcription_status` بخمس قيم (`:92`) | تقرأ/تكتب `metadata.transcription_status` | **تظليل + تجاوز CHECK**؛ اختبار السمة نفسه يؤكد `'completed'` وهي قيمة **غير مسموحة** في العمود |
| `is_manually_edited` | `boolean NOT NULL DEFAULT false` (`:58`) | — | تقرأ/تكتب `metadata.is_manually_edited` | **تظليل كامل**؛ العمود يبقى `false` |
| `last_editor_id` | `uuid NULL` (`:59`) | **FK → `users.id` `ON DELETE SET NULL`** (`schema.md` §3.1) | تقرأ/تكتب `metadata.last_editor_id` كنص | **تظليل + تجاوز FK**؛ لا تحقق من وجود المستخدم |

### أدلة القياس الحيّ (51 صفاً)

| القياس | النتيجة |
|---|---:|
| `count(folio_number)` | 0 |
| `count(page_number)` | 0 |
| `count(*) WHERE is_manually_edited` | 0 |
| `count(last_editor_id)` | 0 |
| `count(*) WHERE transcription_status <> 'draft'` | 0 (الكل `draft`) |
| `count(*) WHERE metadata ? 'page_number'` | 5 |
| `count(*) WHERE metadata ? 'folio_number'` | 0 |

**قراءة/كتابة فعلية على صف حقيقي فيه `metadata.page_number = "12"`:**
```text
$node->page_number            = 12          # من metadata
$node->getRawOriginal('page_number') = NULL # العمود الحقيقي
$node->toArray()['page_number']     = 12    # يُسلسَل من accessor
```

**إثبات أن `fill()` لا يلمس الأعمدة:**
```text
$m->fill(['transcription_status'=>'verified','is_manually_edited'=>true,
          'last_editor_id'=>'1111...','page_number'=>7]);
$m->getAttributes() =
  {"title":"x","slug":"x",
   "metadata":"{\"transcription_status\":\"verified\",\"is_manually_edited\":true,
                \"last_editor_id\":\"1111...\",\"page_number\":7}"}
$m->getDirty() = {"title":"x","slug":"x","metadata":"..."}   # لا أعمدة
```
أي أن الحقول الخمسة موجودة في `$fillable` لكن الإسناد الجماعي يكتبها **كلها** في `metadata`، وتبقى الأعمدة على قيمها الافتراضية عند الإدراج.

---

## 4. أثر التظليل على المستهلكين (أمثلة)

| الموضع | الاستدعاء | ما يحدث فعلاً |
|---|---|---|
| `app/Ai/Tools/UpdateContentNodeTool.php:96` | `$node->setAttribute('last_editor_id', $user->id)` | يُكتب في `metadata`، والعمود/FK يبقيان `NULL` |
| `app/Ai/Tools/UpdateContentNodeTool.php:39,85` | `$node->getAttribute('is_manually_edited')` | يقرأ metadata؛ القيمة الحقيقية في العمود `false` دائماً |
| `app/Ai/Tools/ReadContentNodeTool.php:94,98` | `folio_number` / `is_manually_edited` | قيم من metadata أو `null`، لا من الأعمدة |
| `app/Ai/Tools/GetEntityDetailsTool.php:88` | `folio_number` | نفسه |
| `app/Http/Controllers/UnifiedEditorController.php:191,312,395` | `last_editor_id` في `fill`/`update` | metadata فقط |
| `app/Http/Controllers/BookContentController.php:83` | `$child->is_manually_edited = true` | metadata فقط |
| `app/Console/Commands/SeedRealisticData.php:558-559,584-586` | `folio_number` نصي + `is_manually_edited` + `last_editor_id` | يفسّر وجود `page_number` في metadata وبقاء الأعمدة فارغة |
| `app/Console/Commands/SyncStorage.php:271` | `$existing->is_manually_edited` | يقرأ metadata |

> النتيجة: أي تقرير/فهرسة/تحقق يعتمد على **الأعمدة** (SQL مباشر، لوحة إدارة، قيود قاعدة البيانات) يرى `NULL`/`false`/`draft`، بينما Eloquent يرى قيماً أخرى من `metadata`.

---

## 5. تفاعل السمة مع `$appends` و`toArray`

`ContentNode::$appends` = `_id, start_time, end_time, image_url, folio_number, content, html_content` (`:77`).

| المفتاح | مصدره | ملاحظة |
|---|---|---|
| `start_time` · `end_time` · `folio_number` | **السمة** | تُسلسَل من `metadata` بينما الأعمدة قد تحمل شيئاً آخر (أو العكس) |
| `image_url` | السمة | لا عمود → لا تعارض |
| `_id` · `content` · `html_content` | `ContentNode` نفسه | ليست من السمة |
| `page_number` · `transcription_status` · `is_manually_edited` · `last_editor_id` | السمة لكن **ليست في `$appends`** | تظهر في `toArray` لأن `HasAttributes::attributesToArray` يمرّر كل مفتاح موجود في `$attributes` عبر الـaccessor — أي أن `page_number` يظهر `12` رغم أن العمود `NULL` |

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

---

## 7. تاريخ السمة (blobs وأول ظهور وآخر تغيير)

| البند | القيمة |
|---|---|
| عدد الـblobs الفريدة | **1** فقط |
| blob | `e18322684532a070e65f265eb60bfd0bc1d5250a` |
| sha256 | `2f73ff6dacba12351cd1c4aa4204e487b69accb42bce3b7761e78c48373d6a8a` |
| الحجم / الأسطر | 6,245 بايت / 216 سطراً |
| أول ظهور | commit `d8fd4aee5883e3f3af8a815e0c423501dd43df9a` — 2026-10-13 22:44:00 +0300 — `Hassan-Razhei` |
| رسالة الـcommit | `refactor(models): استخراج وحماية الخصائص الذكية لشجرة المحتوى في HasNodeMetadata (Cycle 5)` |
| آخر تغيير | **لا يوجد** — `git log --all -- app/Traits/HasNodeMetadata.php` = commit واحد فقط |
| الشجرة الحالية | `git hash-object app/Traits/HasNodeMetadata.php` = `e1832268…` (مطابق) |
| المستودع | `postgre` فقط |

### المراجع التي تحوي السمة عند طرفها (3 من 34)

| المرجع | blob السمة |
|---|---|
| `postgre/refs/heads/EntityRefactor` (`82d03e8`) | `e1832268` |
| `postgre/refs/heads/EntityAISDK` (`2f40a1d`) | `e1832268` |
| `postgre/refs/heads/EntityAdapter` (`1d8e483`) | `e1832268` |
| باقي مراجع postgre (`main`/`EntityAuth`/`EntityFront`/`entity-storage`) | **لا ملف** — `ContentNode` عندها blob `90c4d209` بلا السمة |
| `hassan` (14 مرجعاً) | **لا ملف** — حتى `EntityPostgre` (blob `90c4d209`) بلا السمة |
| `zaidd` (13 مرجعاً) | لا `ContentNode` أصلاً |

### صلة السمة بتاريخ `ContentNode`

| نسخة `ContentNode` | blob | السمة؟ | ملاحظة |
|---:|---|---|---|
| 1–6 | `84569b36` … `461139fb` | **لا** | المنطق نفسه كان **مكتوباً داخل الصنف** (24 accessor/mutator) |
| 7 | `356bb039` | **نعم** | commit `d8fd4ae` نفسه: استُخرجت 24 دالة من الصنف إلى السمة (−179/+2 سطراً) |
| 8 | `46f2c275` | **نعم** | الحالة الحالية |

> الاستخراج كان **نقلاً حرفياً للسلوك** (نفس مفاتيح `metadata` ونفس الأنواع)، فلم يتغيّر التظليل بين النسختين 6 و7؛ تغيّر مكان الكود فقط. الفرق الوحيد أن النسخة المضمّنة كانت تكتب `$this->metadata['x']` مباشرة، والسمة توسّطت `setMetadata`/`getMetadata` — سلوك مكافئ.

---

## 8. الأدلة (≥3)

**د1 — الهوية والعدد:**
```text
ReflectionClass(App\Traits\HasNodeMetadata::class)->getMethods() = 28
انقسامها: 4 مساعدات + 12 accessor + 12 mutator
استخدامها في app/: ContentNode.php:34 فقط (grep HasNodeMetadata)
```

**د2 — التظليل بالقياس الحيّ (51 صفاً):**
```text
total=51 · folio_col=0 · page_col=0 · manual_true=0 · editor_col=0
transcription_status: draft=51 (لا قيمة أخرى)
metadata ? page_number = 5   (القيمة "12")  ·  العمود page_number = NULL في 51
metadata root: array=31 · object=20
```

**د3 — `fill()` يكتب metadata فقط:**
```text
fill([...4 حقول تظلّلها السمة...]) ⇒ getDirty() = {title, slug, metadata} فقط
```

**د4 — التاريخ:**
```text
git log --all -- app/Traits/HasNodeMetadata.php
→ d8fd4ae 2026-10-13 22:44:00 +0300 Hassan-Razhei  (commit وحيد)
git cat-file -s e1832268 = 6245 · wc -l = 216
git hash-object app/Traits/HasNodeMetadata.php = e1832268…
```

**د5 — لا دعم لجذر مصفوفة:**
```text
select jsonb_object_keys(metadata) from content_nodes
→ SQLSTATE[22023] cannot call jsonb_object_keys on an array
```

---

## 9. أهم المخاطر (مرتّبة)

1. **تظليل 5 أعمدة حقيقية + تجاوز القيود:** `folio_number`/`page_number`/`transcription_status`/`is_manually_edited`/`last_editor_id` تُقرأ وتُكتب من `metadata`، فلا تعمل `CHECK` ولا `FK` ولا الفهارس الجزئية، وتصبح القيم الحقيقية في القاعدة فارغة/افتراضية (مثبت: 0/51).
2. **انقلاب شكل `metadata`:** السمة تفترض كائناً، بينما 31 صفاً جذره `[]`؛ الكتابة تحوّل `[]` إلى `{"key":...}` وتكسر أي استعلام يعتمد على `jsonb_object_keys`/`?`.
3. **تسلسل مضلِّل:** `$appends` يضم `folio_number`/`start_time`/`end_time` من `metadata`، و`page_number` يظهر في `toArray` من accessor رغم أن العمود `NULL` — فيرى المستهلك (API/أدوات AI) قيمة لا وجود لها في القاعدة.
4. **فقدان صامت:** `last_updated` في `$fillable` لكن setter فارغ؛ و`is_manually_edited` لا يميّز «غير مضبوط» عن `false`.

---

## 10. مسارات ذات صلة

- `app/Traits/HasNodeMetadata.php` — السمة (216 سطراً).
- `app/Models/ContentNode.php:34,52,74,77` — التركيب والاعتماد.
- `database/migrations/2026_01_01_000030_create_content_nodes_table.php:40,42,57,58,59,85,86,92,95` — الأعمدة والقيود المظلَّلة.
- `tests/Unit/Traits/HasNodeMetadataTest.php` — الاختبار الذي يكرّس السلوك (ويثبت تجاوز CHECK عبر `'completed'` في `:61`).
- `docs/كشف-Node/schema.md` §1، §3 — تعريف الأعمدة والقيود.
- `docs/كشف-Node/inherited.md` — الموروث من `Model`.

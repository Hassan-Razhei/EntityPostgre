# تظليل `HasNodeMetadata` لأعمدة `content_nodes` — وكيل N6

> **اللقطة:** `app/Models/ContentNode.php` (blob `a38b2756`) و`app/Traits/HasNodeMetadata.php` عند `7c5155b` (2026-12-09).
> **النطاق:** أثر السمة على `ContentNode` فقط. القياس الحي الحالي على **32 صفاً**؛ القياس التاريخي **51 صفاً** محفوظ كتاريخ ولا يُعاد بذره (تحذير D13).
> **القرار:** السمة **تبقى** في النسخة المثالية (`use HasNodeMetadata`: `ContentNode.php:45`). التظليل **يُوثَّق ولا يُدَّعى إصلاحه**، ولا تُنسخ accessors في `Node-المثالي.php`، ولا تُخترع إزالة سمة أو حذف عمود.

---

## 1. الحقول الخطرة: ثلاثة فقط

هذه هي الأسماء التي يحجب فيها الـaccessor عموداً حقيقياً في `content_nodes` — **ثلاثة فقط**:

| العمود الحقيقي | تعريفه في المخطط | القيد/الفهرس | ما تفعله السمة | الحكم |
|---|---|---|---|---|
| `folio_number` | `integer NULL` (`000030:40`) | `chk_folio_number (>0)` (`000030:85`) + فهرس جزئي `idx_content_nodes_folio` (`000030:95`) | تقرأ/تكتب `metadata.folio_number` كـ**نص** (`HasNodeMetadata.php:101-109`) | تظليل كامل + اختلاف نوع: `'12b'` يمرّ في metadata ويرفضه العمود |
| `page_number` | `integer NULL` (`000030:42`) | `chk_page_number (>0)` (`000030:86`) | تقرأ/تكتب `metadata.page_number` (`HasNodeMetadata.php:129-137`) | تظليل كامل؛ الفهرسة/الفرز على العمود لا يريان القيمة |
| `transcription_status` | `varchar(30) NOT NULL DEFAULT 'draft'` (`000030:57`) | `chk_transcription_status` بخمس قيم (`000030:92`) | تقرأ/تكتب `metadata.transcription_status` (`HasNodeMetadata.php:168-176`) | تظليل + تجاوز CHECK؛ `'completed'` يمرّ في metadata ويرفضه العمود |

**آلية الحدوث:** Eloquent يقدّم الـget mutator على العمود في `getAttributeValue`، ويقدّم الـset mutator على الإسناد في `setAttribute`. وبما أن `ContentNode` يستعمل `HasNodeMetadata` (`ContentNode.php:45`)، فإن كل قراءة/كتابة لهذه الأسماء الثلاثة تمرّ عبر `getMetadata`/`setMetadata` (`HasNodeMetadata.php:18-33`) ولا تصل إلى العمود. لا يوجد في `ContentNode` أي accessor محلي يعيد تعريفها.

**دليل تجاوز القيد:** `tests/Unit/Traits/HasNodeMetadataTest.php:61` يكتب `transcription_status='completed'`، وهي قيمة غير موجودة في `chk_transcription_status` (`000030:92`)، لكنها تُخزَّن في metadata وتمرّ. العمود يبقى `draft`.

---

## 2. تظليل غير ضار: `id` — والزوجان المُزالان: `is_manually_edited` و`last_editor_id`

### 2.1 `id` (غير ضار)

| العضو | العلاقة بالعمود | الحكم |
|---|---|---|
| `getIdAttribute` (`ContentNode.php:269-272`) | يعيد `(string) $this->attributes['id']` | نفس العمود؛ تحويل نوع فقط (UUID نصي أصلاً) |
| `get_IdAttribute` / `set_IdAttribute` (`:274-282`) | `_id` ↔ `id` | توافق تسمية فقط |
| `getAttribute` / `setAttribute` (`:284-300`) | يحوّل `_id` إلى `id` ثم `parent::` | لا يغيّر تخزين أي عمود آخر |

لا يوجد تعارض قيمة أو موقع: `id` يُقرأ ويُكتب في العمود نفسه. لذلك لا يُصنَّف ضمن الحقول الخطرة.

### 2.2 الزوجان المُزالان (سليمان الآن)

| العمود | التعريف | ما تفعله السمة عند `7c5155b` | الحكم |
|---|---|---|---|
| `is_manually_edited` | `boolean NOT NULL DEFAULT false` (`000030:58`) | **لا accessor**؛ يُقرأ من العمود مباشرة مع cast `boolean` (`ContentNode.php:93`) | سليم — لا تظليل |
| `last_editor_id` | `uuid NULL`، FK → `users.id` `ON DELETE SET NULL` (`000030:59`) | **لا accessor**؛ يُقرأ/يُكتب في العمود مباشرة | سليم — لا تظليل |

**التاريخ:** `650a58f` حذف أربع دوال من السمة: `get/setIsManuallyEditedAttribute` و`get/setLastEditorIdAttribute` (`git show 650a58f -- app/Traits/HasNodeMetadata.php`، 26 سطراً محذوفاً). بعدها أصبح الزوجان عمودين مباشرين، وبقيا في `$fillable` (`ContentNode.php:68-69`). هذا يثبت أن السمة قابلة للتقليص دون هجرة، لكنه لا ينطبق على الثلاثة الخطرة لأن بياناتها ما زالت في metadata.

---

## 3. `$appends` و`folio_number` و`toArray()`

`$appends` عند `7c5155b`:

```php
protected $appends = ['_id', 'start_time', 'end_time', 'image_url', 'folio_number', 'content', 'html_content'];
```

(`ContentNode.php:96`)

- `folio_number` **مضاف صراحةً**، لذا يظهر في كل تسلسل API؛ ومصدره accessor السمة (`HasNodeMetadata.php:101-109`) أي **metadata**، لا العمود.
- `toArray()` يطبّق get mutators على الأعمدة الخام أيضاً، لا على `$appends` فقط. لذلك `page_number` و`transcription_status` — وإن لم يكونا في `$appends` — يخرجان من metadata عند وجودها، لا من العمود.
- النتيجة: قد يحمل العمود `transcription_status='draft'` بينما `toArray()` يعيد `null` (لأن metadata لا تحمل المفتاح)، وقد يحمل `page_number` العمود `NULL` بينما `toArray()` يعيد `12` من metadata.

**إثبات حي (2026-12-09، العقدة `01a25750-67e7-7c2d-aacf-42bab4c5fd4e`):**

| المفتاح في `toArray()` | القيمة | المصدر |
|---|---:|---|
| `transcription_status` | `null` | accessor metadata؛ العمود الخام `draft` |
| `start_time` / `end_time` | `0` / `10` | metadata `{"start_time":0,"end_time":10}` |
| `start_ms` / `end_ms` | `null` / `null` | العمودان بلا accessor |
| `is_manually_edited` | `true` | العمود مباشرة |
| `last_editor_id` | UUID | العمود مباشرة |

**القياس التاريخي (51 صفاً، بحذر):** 5 صفوف كانت تحمل `metadata.page_number` (القيمة `"12"`) بينما `page_number` العمود `NULL`؛ أي أن `toArray()` كان يعيد `12` من metadata. هذا القياس من جولة سابقة (N2/N3) ولم يُعَد في 2026-12-09؛ اللقطة الحالية (32 صفاً) فيها **0** صفوف تحمل `metadata.page_number`. لا نُعِد البذر ولا نستخدم 51 لادعاء حالة حالية (D13).

---

## 4. فجوة الزمن: `start_ms`/`end_ms` مقابل `start_time`/`end_time`

| المصدر | التعريف | من يقرأه/يكتبه |
|---|---|---|
| `start_ms` / `end_ms` | `bigInteger NULL` (`000030:43-44`)، مع `chk_time_range` (`:88`) وفهرس `idx_content_nodes_time` (`:94`) | **لا accessor ولا كاتب PHP**؛ الأعمدة فارغة |
| `start_time` / `end_time` | مفتاحان في `metadata` بنوع `float` بالثواني (`HasNodeMetadata.php:60-81`)، ومضافان في `$appends` (`ContentNode.php:96`) | تُكتب عبر accessors، ويحوّلها `EntityContentService` إلى metadata قبل الإنشاء (`EntityContentService.php:63-72`) |

**الأثر:** الترتيب الفعلي في `EntityContentService` يستخدم `(metadata->>'start_time')::float` (`:174,286,324`)، لا `start_ms`؛ و`chk_time_range`/`idx_content_nodes_time` على العمودين ميتان عملياً. القياس الحي: 0 صفاً بـ`start_ms` غير فارغ، وصف صوتي واحد يحمل `metadata.start_time=0` و`metadata.end_time=10`.

هذه **فجوة دلالية** وليست تظليلاً بالاسم: `start_time` لا يحجب عموداً بنفس الاسم، لكنه يشغل وظيفته بموقع آخر ووحدة أخرى (ثوانٍ مقابل مللي ثانية).

---

## 5. `last_updated`: getter من `updated_at` وsetter بلا أثر

- `last_updated` مذكور في `$fillable` (`ContentNode.php:70`)، لكنه **ليس عموداً** في `content_nodes` (`000030:34-62`).
- `getLastUpdatedAttribute` يعيد `$this->updated_at` (`HasNodeMetadata.php:181-184`).
- `setLastUpdatedAttribute` **no-op** صريح (`HasNodeMetadata.php:186-189`).

**إثبات حي:** إسناد `last_updated = '2000-01-01 00:00:00'` على عقدة قائمة ترك `getDirty()` فارغاً، وأعاد الـgetter `updated_at` الفعلي (2026-12-08 20:20:28). لذلك `fill(['last_updated' => ...])` يُتجاهل بصمت، و`last_updated` لا يظهر في `toArray()` (ليس عموداً ولا مضافاً). المرجع الوحيد للزمن هو `updated_at`، ويضبطه `NodeSaveService` يدوياً (`NodeSaveService.php:88`).

---

## 6. `content_json`: شكلان، setter مباشر، `NodeSaveService`، والترميز المزدوج

### 6.1 شكلان بلا تطبيع

- **مصفوفة كتل TipTap** (الشكل الغالب في القاعدة): `[{"type":"paragraph",...}]`.
- **وثيقة `doc`**: `{"type":"doc","content":[...]}` — كما في `tests/Feature/ContentNodes/ContentNodeArchitectureTest.php:36-46`.

الـcast `'content_json' => 'array'` (`ContentNode.php:91`) مجرد `json_decode` ولا يفرض شكلاً. اللقطة الحية 2026-12-09: **31 صفاً مصفوفة، 0 كائن `doc`، 1 صف `NULL`** (توزيع الكتل في `schema.md §5`: `paragraph` 74، `hadith` 5، `quranic_verse` 5، `blockquote` 5، `page_break_anchor` 5، `verse` 1).

### 6.2 `setContentBlocksAttribute` يكتب JSON string مباشرة

`getContentBlocksAttribute` يعيد `content_json` (`ContentNode.php:329-332`)، و`setContentBlocksAttribute` يكتب:

```php
$this->attributes['content_json'] = json_encode($value ?? []);
```

(`ContentNode.php:334-337`)

أي أنه **يتجاوز cast** ويكتب نص JSON في `attributes` مباشرة. القراءة التالية تمرّ عبر cast `array` فتعيد مصفوفة. هذا مسار كتابة واحد بترميز واحد.

### 6.3 `NodeSaveService`: كتابة عبر Query Builder

`NodeSaveService::save` يحدّث العقدة بـ:

```php
ContentNode::query()->whereKey($lockedNode->getKey())->update([
    ...,
    'content_json' => $this->encodeContentJson($hasContentJson ? $contentJson : $lockedNode->content_json),
    ...
    'is_manually_edited' => true,
    'last_editor_id' => $userId,
    'updated_at' => now(),
]);
```

(`NodeSaveService.php:78-89`)

- `encodeContentJson` (`:235-249`) يمرّر النص كما هو، أو `json_encode` مرة واحدة للمصفوفة.
- `update()` على Query Builder **يتجاوز casts وobservers**؛ فلا يُشغَّل `ContentNodeObserver::saved` (`ContentNodeObserver.php:14-31`) ولا يُطلق فهرسة AI تلقائية.
- التحديث لا يمسّ `parent_id` ولا يُنشئ/يحذف صفاً، فلا تُشغَّل محفّزات الشجرة (`2026_12_03_000000_add_content_node_tree_triggers.php:64-65,88-89,115-116,138-139`).
- `updated_at` يُضبط يدوياً (`:88`) لأن `update()` لا يمرّ بآلية timestamps في Eloquent بنفس الطريقة.

### 6.4 الترميز المزدوج: خطر في طبقة Eloquent، لا في مسار `NodeSaveService` الحالي

إسناد نص JSON جاهز إلى `content_json` عبر Eloquent:

```php
$node->content_json = '[{"type":"paragraph"}]';
```

يجعل cast `array` يطبّق `json_encode` على النص مرة أخرى، فيُخزَّن **JSON string** (سكالر) لا مصفوفة، وتعيد القراءة **string**. هذا ما تحقق منه tinker حياً: `getAttributes()['content_json']` صار `"[{\"type\":\"paragraph\"}]"` (سلسلة مهرَّبة)، والقراءة أعادت string.

**لكن لا مسار حالي يفعل ذلك:**
- وحدات التحكم تمرّر `content_json`/`content_blocks` كمصفوفات لا كنصوص (`BookContentController.php:92-94`؛ `StudioSaveIntegrationTest.php:593-595`).
- `NodeSaveService` يكتب عبر Query Builder ويمرّر النص مرة واحدة عبر `encodeContentJson`، فلا يضاعف.
- `setContentBlocksAttribute` يكتب مرة واحدة مباشرة.

يبقى الخطر قائماً لأي كاتب مستقبلي يستخدم `$node->content_json = '[...]'` عبر Eloquent؛ ولهذا يُوثَّق ولا يُصلَح الآن.

### 6.5 `getVersionsAttribute`: استعلام في كل نداء (N+1)

`getVersionsAttribute` (`ContentNode.php:240-262`) يستعلم `node_revisions` في **كل قراءة** لـ`$node->versions` بلا تحميل مسبق. ليس في `$appends`، لكن مسارات العرض/الاسترجاع تقرأه (`BookEditorControllerTest.php:52`، `BookContentController.php:163`)، وعند المرور على قائمة عقد يصبح N+1. لا كاش ولا علاقة Eloquent.

---

## 7. الأدلة الحية (32 صفاً) وتحذير D13

**الاستعلام الحي 2026-12-09 على `entity_adapter.content_nodes`:**

| القياس | النتيجة |
|---|---:|
| إجمالي الصفوف | 32 |
| `count(folio_number)` (العمود) | 0 |
| `count(page_number)` (العمود) | 0 |
| `transcription_status <> 'draft'` | 0 (الكل `draft`) |
| `is_manually_edited = true` (العمود) | 1 |
| `last_editor_id IS NOT NULL` (العمود) | 1 |
| `metadata ? 'folio_number'` | 0 |
| `metadata ? 'page_number'` | 0 |
| `metadata ? 'transcription_status'` | 0 |
| `metadata ? 'is_manually_edited'` | 0 |
| `metadata ? 'last_editor_id'` | 0 |
| جذر `metadata` = array / object | 31 / 1 |
| `content_json` = array / object / null | 31 / 0 / 1 |

الصف الوحيد ذو `is_manually_edited=true` و`last_editor_id` هو عقدة صوتية (`01a25750-...`)، وmetadata الخاصة به `{"start_time":0,"end_time":10}`؛ أي أن الزوجين في العمودين، والزمن في metadata. هذا يطابق السلوك المتوقع بعد `650a58f`.

**القياس التاريخي (51 صفاً):** `metadata.page_number` = **5**، `metadata.folio_number` = 0، والأعمدة الثلاثة صفر، وجذر metadata array 31/object 20. هذه أرقام جولة سابقة، تُذكر كتاريخ فقط.

> **تحذير D13 (محفوظ):** شُغّل سابقاً `php artisan test` مع `RefreshDatabase` على قاعدة `entity_adapter`، فتم تفريغ `content_nodes` من **51 → 0**، ولم يُعَد البذر في تلك الجولة. التحقق الحي 2026-12-09 يظهر **32 صفاً** أُعيد بذرها قبل هذه المهمة. **لم نُعِد البذر ولم نُشغّل أي اختبار/مايجريشن** في هذه المهمة. القياسات التاريخية (51) تبقى موثّقة، والقياس الحالي (32) لا يُستخدم لادعاء أن الجدول ممتلئ تاريخياً.

---

## 8. المستهلكون الذين يجعلون إزالة السمة مكلفة

| الموضع | الاستدعاء | ما يحدث فعلاً عند `7c5155b` |
|---|---|---|
| `app/Services/Studio/NodeSaveService.php:86-87` | `is_manually_edited` / `last_editor_id` في `update()` | يُكتبان في **العمودين** مباشرة (Query Builder) |
| `app/Ai/Tools/UpdateContentNodeTool.php:96` | `setAttribute('last_editor_id', $user->id)` | يُكتب في العمود مباشرة (لا accessor) |
| `app/Ai/Tools/UpdateContentNodeTool.php:39,85` | `getAttribute('is_manually_edited')` | يقرأ العمود مباشرة |
| `app/Ai/Tools/ReadContentNodeTool.php:94-95,98` | `folio_number` / `page_number` / `is_manually_edited` | الأولان من metadata، والثالث من العمود |
| `app/Ai/Tools/GetEntityDetailsTool.php:88` | `folio_number` | من metadata |
| `app/Ai/Adapters/EntityContentProvider.php:75-76` | `folio_number` / `page_number` | من metadata |
| `app/Services/EntityContentService.php:63-88` | يحوّل `start_time`/`end_time`/`folio_number`/`image_url`/`page_number` إلى metadata قبل الإنشاء | يفسّر لماذا page_number التاريخي في metadata |
| `app/Http/Controllers/ReaderController.php:192` | `$node->metadata['page_number']` | قراءة مباشرة من metadata |
| `app/Console/Commands/SyncManuscriptsData.php:381-398` | بحث/كتابة `metadata->>'page_number'` | يكرّس موقع metadata |
| `app/Console/Commands/SyncManuscriptPages.php:237-262` | بحث/كتابة `metadata->>'page_number'` | يكرّس موقع metadata |
| `app/Console/Commands/SeedRealisticData.php:584-586` | `folio_number` نصي عبر accessor + `is_manually_edited`/`last_editor_id` | folio → metadata؛ الزوجان → العمودان |
| `app/Console/Commands/SyncStorage.php:271` | `$existing->is_manually_edited` | يقرأ العمود مباشرة |
| `app/Services/AiAccessService.php:94` | `getAttribute('is_manually_edited')` | يقرأ العمود مباشرة |

**الأثر المتبقي:** الثلاثة الخطرة (`folio_number`، `page_number`، `transcription_status`) ما زالت مستهلكة عبر metadata في القراءة/الكتابة، بينما الزوجان المُزالان لم يعودا عبئاً. إزالة السمة اليوم تكسر مسارات folio/page/status، لكنها لا تكسر is_manually_edited/last_editor_id.

---

## 9. خيارات الحسم ولماذا لم تُتخذ

| الخيار | الأثر | القرار |
|---|---|---|
| حذف السمة (`use HasNodeMetadata`) | كسر مسارات folio/page/status + مفاتيح `$appends` | **مرفوض** — تغيير وظيفي واسع لا يبرره الدستور، وممنوع اختراع إزالة سمة «إن كانت ضرورة تشغيلية». |
| حذف الأعمدة الثلاثة من المخطط | مخالفة صريحة للوثيقة الحاكمة §3.6 (تعرّفها صريحة) | **مرفوض** — لا يملك N6 صلاحية تعديل المخطط. |
| إعادة كتابة accessors لتكتب العمود | تغيير سلوك 12 مستهلكاً + احتمال فشل قيم metadata الحرة (`'12b'`، `'completed'`) على CHECK | **مرفوض** — «لا تحسينات غير موجودة». |
| إبقاء الوضع + توثيقه | لا تغيير سلوكي؛ الفجوة مرئية | **المعتمد** |

**توصية لاحقة (لا تُنفَّذ هنا):** هجرة بيانات من `metadata.folio_number`/`page_number`/`transcription_status` إلى الأعمدة، مع تطبيع القيم والتحقق من CHECK، ثم تقليص accessors الثلاثة على غرار ما حدث في `650a58f`. تحتاج جولة مخطط + هجرة بيانات، ولا تُنفَّذ في كشف فقط.

---

## 10. حدود هذا المستند

- لم يُعدَّل أي ملف في المشروع (`/home/z/Documents/0-project/EntityAdapter` عند `7c5155b`)؛ كل الاستعلامات قراءة فقط.
- لم تُشغَّل اختبارات ولا مايجريشنات ولا بذر.
- `Node-المثالي.php` حُدِّث في V9 على أساس `a38b275` (20 حقلاً في `$fillable`، و7 casts، و`createVersion` عبر `NodeRevisionService`)، لكنه ما زال **بلا accessors منسوخة** من السمة، وبلا `implements`، وبلا `origin_table`/`node_type`/`order_index` مخترعة.
- التظليل يوثّق الواقع؛ لا يُدّعى إصلاحه، ولا تُضاف أعضاء جديدة لإخفائه.

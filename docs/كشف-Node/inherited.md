# الموروث في `ContentNode` — ما يأتي من `Model` والسمات

> **النطاق:** `app/Models/ContentNode.php` + السمات التي يستخدمها بمقدار أثرها فقط.
> **المرجع الحالي:** `HEAD = 7c5155b` (2026-12-08)، وملف النموذج مطابق للـblob `a38b2756` (النسخة التاسعة، 351 سطراً).
> **القاعدة:** كل عدد أدناه مأخوذ من انعكاس PHP فعلي (`ReflectionClass`) على الشجرة الحالية، لا من قراءة بصرية.
> **لم يُعدَّل أي ملف كود.** لم يُفتح أي نموذج شقيق (أصل/`MatnNode`/`QuranAyah`).

---

## 0. الحكم المباشر

| السؤال | الجواب | الدليل |
|---|---|---|
| هل `ContentNode` يرث `Entity`؟ | **لا. إطلاقاً.** | `app/Models/ContentNode.php:43` → `class ContentNode extends Model`؛ و`class_parents()` تعيد `Illuminate\Database\Eloquent\Model` فقط |
| هل `Entity` أبٌ مباشر أو غير مباشر؟ | **لا**، و`is_subclass_of(ContentNode, Entity)` = `false` | انعكاس PHP على الشجرة الحالية |
| هل `Entity` صنف قابل للوراثة أصلاً؟ | `abstract class Entity extends Model` (`app/Models/Entity.php:29`) — أي أن وراثته كانت ستكون ممكنة، لكنها **لم تحدث** | `ReflectionClass(Entity)->isAbstract()` = `true` |
| على ماذا يعتمد النموذج؟ | `Illuminate\Database\Eloquent\Model` + 4 سمات | `ContentNode.php:45` |
| عدد الأعضاء الموروثة من `Entity` | **0** | لا يوجد أي مسار وراثة بين الصنفين |

### الأرقام الدقيقة (انعكاس PHP)

| الفئة | العدد | التفصيل |
|---|---:|---|
| دوال معرَّفة في جسم `ContentNode` نفسه | **33** | `setEntityTypeAttribute` · `booted` · **8 علاقات** · 8 accessors/mutators للمفاتيح الأجنبية · `createVersion` · `getVersionsAttribute` · `getIdAttribute`/`get_IdAttribute`/`set_IdAttribute` · `getAttribute`/`setAttribute` · 8 accessors توافقية للمحتوى |
| دوال مستعارة من السمات الأربع | **53** | `HasFactory` 3 · `HasUuids` 8 · `SoftDeletes` 18 · `HasNodeMetadata` 24 |
| دوال موروثة من سلسلة `Model` | **418** | `Model` 148 + `HasAttributes` 123 + `HasRelationships` 54 + `HasEvents` 28 + `HasTimestamps` 15 + `GuardsAttributes` 15 + `HidesAttributes` 10 + `HasGlobalScopes` 9 + `PreventsCircularRecursion` 5 + `TransformsToResource` 4 + `ForwardsCalls` 3 + `HasUniqueIds` 2 + `HasCollection` 2 |
| **إجمالي الدوال المرئية** | **504** | 33 + 53 + 418 |
| **صافي الموروث (Model + السمات)** | **471** | 418 + 53 |
| **الموروث من `Entity`** | **0** | — |
| خصائص معرَّفة في الملف | 4 | `$table` · `$fillable` · `$casts` · `$appends` |
| خصائص من السمات | 1 | `$forceDeleting` (من `SoftDeletes`) |
| خصائص موروثة من `Model` | 64 | `$attributes` · `$original` · `$changes` · `$relations` · `$timestamps` · `$hidden` · `$visible` · `$perPage` … |
| ثوابت موروثة | 2 | `CREATED_AT` · `UPDATED_AT` (غير مُعاد تعريفهما) |

> 33 + 53 = 86 دالة تُحسب في الانعكاس على أنها «معلنة في `ContentNode`»، لأن دوال السمات تُدمج في الصنف المستضيف. أما الموروث من سلسلة `Model` فهو 418. الإجمالي المرئي 86 + 418 = **504**، وصافي الموروث 53 + 418 = **471**.

---

## 1. إثبات سلسلة الوراثة

```text
CLASS: App\Models\ContentNode
PARENTS: Illuminate\Database\Eloquent\Model
ENTITY_IN_PARENTS: NO
OWN_METHOD_COUNT: 86            # 33 جسم + 53 سمة
INHERITED_METHOD_COUNT: 418     # من سلسلة Model فقط
TRAITS:
  Illuminate\Database\Eloquent\Factories\HasFactory      (3)
  Illuminate\Database\Eloquent\Concerns\HasUuids         (8)
  Illuminate\Database\Eloquent\SoftDeletes              (18)
  App\Traits\HasNodeMetadata                            (24)
Entity abstract: yes
is_subclass_of(ContentNode, Entity): NO
HasPolymorphicRelations: 25 دالة، حاضر في ContentNode = 0
HasCommonScopes:         3 دوال،  حاضر في ContentNode = 0
```

**تاريخياً:** 9/9 نسخ `class ContentNode extends Model` — لا استثناء واحد.
الدليل المباشر: `grep -n "^class ContentNode" docs/كشف-Node/النسخ/*.php` → 9 نتائج كلها `class ContentNode extends Model`؛ السطر 32 في النسخ 1–8 والسطر 43 في النسخة 9 (`a38b2756`). و`evolution.csv` العمود `extends` = `Model` في الصفوف التسعة.

| # | blob | extends | السمات في `use` |
|---:|---|---|---|
| 1 | `84569b36` | `Model` | `HasFactory, HasUuids, SoftDeletes` |
| 2 | `3efc8249` | `Model` | `HasFactory, HasUuids, SoftDeletes` |
| 3 | `6ae17e0d` | `Model` | `HasFactory, HasUuids, SoftDeletes` |
| 4 | `e043b46d` | `Model` | `HasFactory, HasUuids, SoftDeletes` |
| 5 | `90c4d209` | `Model` | `HasFactory, HasUuids, SoftDeletes` |
| 6 | `461139fb` | `Model` | `HasFactory, HasUuids, SoftDeletes` |
| 7 | `356bb039` | `Model` | `HasFactory, HasUuids, SoftDeletes, \App\Traits\HasNodeMetadata` (28 عضواً، تاريخي) |
| 8 | `46f2c275` | `Model` | `HasFactory, HasUuids, SoftDeletes, \App\Traits\HasNodeMetadata` (28 عضواً، تاريخي) |
| 9 | `a38b2756` | `Model` | `HasFactory, HasNodeMetadata, HasUuids, SoftDeletes` (24 عضواً، الحالي) |

> **`HasPolymorphicRelations` و`HasCommonScopes` غير موجودتين في `ContentNode`** — لا في `use` ولا بين أعضائه. `Entity` وحده يستخدمهما (`Entity.php:31`).

---

## 2. جدول الموروث من سلسلة `Model` (418)

| المصدر | العدد | أعضاء مؤثرة في `ContentNode` | أثر عملي |
|---|---:|---|---|
| `Illuminate\Database\Eloquent\Model` (جسمه) | 148 | `save` · `fill` · `forceFill` · `update` · `delete` · `destroy` · `newQuery` · `query` · `all` · `find` · `refresh` · `replicate` · `getKey` · `getTable` · `getRouteKeyName` · `toArray` · `toJson` · `boot`/`bootIfNotBooted`/`bootTraits` · `__get`/`__set` | دورة حياة السجل والاستعلام؛ **`getRouteKeyName` يعيد مفتاح `id`** (لا `slug` كما في `Entity`) |
| `HasAttributes` | 123 | `getAttribute`* · `setAttribute`* · `getAttributeValue` · `mutateAttribute` · `getRawOriginal` · `getDirty` · `attributesToArray` · `casts`/`getCasts` · `append`/`setAppends` · `isDirty`/`wasChanged` · `syncOriginal` | قلب تحويل الأعمدة إلى خصائص؛ هو ما يجعل accessors السمات تعمل |
| `HasRelationships` | 54 | `morphTo` · `belongsTo` · `hasMany` · `morphMany` · `belongsToMany` · `getMorphClass` · `relationLoaded` · `load`/`loadCount` · `setRelation` | تُبنى بها `entity()` و`book()`/`audio()`/`video()`/`manuscript()` و`parent()`/`children()` |
| `HasEvents` | 28 | `bootHasEvents` · `creating`/`created` · `saving`/`saved` · `deleting`/`deleted` · `observe` · `withoutEvents` | يُشغّل `booted()` الخاص بالنموذج (توليد `type`/`slug`) |
| `HasTimestamps` | 15 | `usesTimestamps` · `updateTimestamps` · `freshTimestamp` · `touch` · `setCreatedAt`/`setUpdatedAt` | `created_at`/`updated_at` تلقائية |
| `GuardsAttributes` | 15 | `fillable` · `getFillable` · `isFillable` · `mergeFillable` · `unguard`/`unguarded` | يحكم الـ**34** حقلاً في `$fillable` |
| `HidesAttributes` | 10 | `getHidden`/`setHidden` · `getVisible`/`setVisible` · `makeHidden` | لا تجاوز في النموذج → لا إخفاء صريح |
| `HasGlobalScopes` | 9 | `addGlobalScope` · `getGlobalScopes` · `registerGlobalScopes` · `withoutGlobalScope` | لا global scopes مسجّلة في النموذج |
| `PreventsCircularRecursion` | 5 | `withoutRecursion` · `getRecursionCache` | حماية `toArray` الدائري (مهم مع `recursiveChildren`) |
| `TransformsToResource` | 4 | `toResource` · `guessResource` | غير مستخدم صراحة في النموذج |
| `ForwardsCalls` | 3 | `forwardCallTo` · `throwBadMethodCallException` | تمرير استدعاءات `Builder` |
| `HasUniqueIds` | 2 | `usesUniqueIds` · `setUniqueIds` | تُكمّل `HasUuids` |
| `HasCollection` | 2 | `newCollection` · `resolveCollectionFromAttribute` | مجموعات مخصصة إن وُجدت |
| **المجموع** | **418** | | |

`*` = `getAttribute`/`setAttribute` معرَّفتان في `HasAttributes` لكن **يُعاد تعريفهما في `ContentNode`** (انظر §4).

---

## 3. جدول الموروث من السمات الأربع (53)

### 3.1 `HasFactory` — 3 أعضاء

| العضو | الأثر في `ContentNode` |
|---|---|
| `factory(...$arguments)` | يستخدم مصنعاً موجوداً فعلاً: `database/factories/ContentNodeFactory.php` |
| `newFactory()` | يحلّ `Database\Factories\ContentNodeFactory` بالاصطلاح |
| `getUseFactoryAttribute()` | خاصية `use_factory` (غير مضافة إلى `$appends`) |

### 3.2 `HasUuids` — 8 أعضاء

| العضو | الأثر |
|---|---|
| `newUniqueId()` | يولّد UUID (سلسلة مرتّبة) عند الإنشاء |
| `uniqueIds()` | يعيد `['id']` |
| `isValidUniqueId($value)` | تحقق من صيغة المعرّف |
| `initializeHasUniqueStringIds()` | يضبط `$keyType='string'` و`$incrementing=false` |
| `getKeyType()` · `getIncrementing()` | يضمنان مفتاحاً نصياً غير متزايد |
| `resolveRouteBindingQuery()` · `handleInvalidUniqueId()` | ربط المسار بـ UUID صالح |

> ملاحظة: `getKeyType`/`getIncrementing` وردت أيضاً ضمن أعضاء `Entity` لأنه يستورد `HasUuids` بدوره — لكنها في `ContentNode` تأتي مباشرة من السمة، لا من `Entity`.

### 3.3 `SoftDeletes` — 18 عضواً

| العضو | الأثر |
|---|---|
| `bootSoftDeletes` · `initializeSoftDeletes` | تفعيل `deleted_at` + خاصية `$forceDeleting` |
| `runSoftDelete` · `performDeleteOnModel` | تحويل `delete()` إلى تحديث `deleted_at` |
| `forceDelete` · `forceDeleteQuietly` · `forceDestroy` | حذف نهائي |
| `restore` · `restoreQuietly` | استرجاع |
| `trashed()` · `softDeleted()` | فحص الحالة |
| `restoring`/`restored` · `forceDeleting`/`forceDeleted` · `isForceDeleting()` | أحداث وأعلام |
| `getDeletedAtColumn` · `getQualifiedDeletedAtColumn` | اسم العمود المؤهَّل |

> `ContentNode` **لا** يعرّف `deleting` خاصاً به، لذا حذف عقدة لا يحذف أبناءها. هذا سلوك `Entity` (الذي يملك `deleting` يحذف `nodes()`) وليس موروثاً هنا.

### 3.4 `HasNodeMetadata` — 24 عضواً

التفصيل الكامل في `docs/كشف-Node/traits.md`. الملخص: 4 مساعدات (`getMetadata`/`setMetadata`/`hasMetadata`/`forgetMetadata`) + **10 أزواج** accessor/mutator. حُذفت في `650a58f` أربع دوال كانت تظلّل `is_manually_edited`/`last_editor_id`، فانتقل التظليل من 5 أعمدة (تاريخي) إلى 3.

---

## 4. التجاوزات (Overrides) — ما يعيد النموذج تعريفه فوق الموروث

| العضو/الخاصية | المصدر الأصلي | موضع التجاوز | السلوك |
|---|---|---|---|
| `getAttribute($key)` | `HasAttributes:473` | `ContentNode.php:293-300` | يعترض `_id` ويعيد `(string) id`، ثم `parent::getAttribute` |
| `setAttribute($key, $value)` | `HasAttributes:1066` | `ContentNode.php:284-291` | يحوّل `_id` إلى `id`، ثم `parent::setAttribute` |
| `booted()` (static) | `Model:408` | `ContentNode.php:109-125` | يضيف `creating`: اشتقاق `type` و`slug` — **بلا حلقة تفرّد** |
| `$table` | `Model::$table` | `ContentNode.php:47` | `content_nodes` |
| `$fillable` | `Model` (فارغ/`$guarded=['*']`) | `ContentNode.php:49-84` | **34 حقلاً** (الـ`fillable_count` في `evolution.csv`) |
| `$casts` | `Model::$casts` | `ContentNode.php:86-94` | **7 مفاتيح في الملف**: `order:int` · `word_count:int` · `char_count:int` · `reading_time_minutes:float` · `content_json:array` · `metadata:array` · `is_manually_edited:bool`؛ و`SoftDeletes` يضيف `deleted_at:datetime` وقت التشغيل (8 فعلياً) |
| `$appends` | `Model::$appends` | `ContentNode.php:96` | `_id,start_time,end_time,image_url,folio_number,content,html_content` (7) |
| `$forceDeleting` | `SoftDeletes` | مدمجة | لا تجاوز فعلي |

**توزيع `$fillable` (34):** **20 لها عمود فعلي** في `content_nodes` (`entity_type` · `entity_id` · `parent_id` · `type` · `title` · `slug` · `order` · `word_count` · `char_count` · `reading_time_minutes` · `content_hash` · `content_html` · `plain_text` · `content_json` · `metadata` · `is_manually_edited` · `last_editor_id` · `folio_number` · `transcription_status` · `page_number`)، و**14 بلا أعمدة**: `content` · `content_blocks` · `json_content` · `last_updated` · `start_time` · `end_time` · `image_url` · `description` · `resource_url` · `book_id` · `manuscript_id` · `audio_id` · `video_id` · `duration`. الحقول الـ14 تُترجم عبر accessors/مفاتيح `metadata` (`ContentNode.php:155-197,305-350`؛ `HasNodeMetadata.php:60-176`)، عدا `last_updated` الذي setterه فارغ.

**غير مُتجاوز:** `$hidden` · `$visible` · `$guarded` · `$connection` · `$primaryKey` · `$keyType` · `$timestamps` → كلها قيم `Model`/السمات الافتراضية (`$guarded = ['*']` من `GuardsAttributes:21`، و`$connection = null` أي الاتصال الافتراضي).

> `getAttribute`/`setAttribute` هما المدخل الذي يمرّ منه **كل** accessor في `HasNodeMetadata`، وكل `fill()`؛ لذلك تجاوزهما في النموذج يوسّع سطح الأثر لأي سمة تُضاف لاحقاً.

---

## 5. ما لم يُورَّث من `Entity` (0 عضو) — والفجوات الناتجة

`Entity` يملك 11 دالة في جسمه (`Entity.php:41-179`) + 25 من `HasPolymorphicRelations` + 3 من `HasCommonScopes` = 39 عضواً لا يصل أيٌّ منها إلى `ContentNode`:

| عضو `Entity` | ما يفعله | البديل في `ContentNode` / الفجوة |
|---|---|---|
| `nodes()` (morphMany) | علاقة الأصل بأبنائه عبر `entity_type/entity_id` | **غائبة**؛ العقدة تعرّف `entity()` (morphTo) + 4 علاقات `belongsTo` صريحة |
| `children()` | اسم بديل لـ`nodes()` (morphMany) | **موجودة بالاسم لكن بمعنى مختلف**: `hasMany(ContentNode::class,'parent_id')` — تعارض دلالي بين الصنفين |
| `getRouteKeyName()` → `slug` | ربط المسار بالـslug | **غائبة**؛ `Model::getRouteKeyName()` تعيد `id` → ربط المسار بـUUID لا slug |
| `booted()` (توليد slug فريد بحلقة) | يمنع تكرار الـslug | `ContentNode::booted` يولّد عند الفراغ فقط، **بلا فحص تفرّد** → قد يتكرر الـslug |
| `deleting` → حذف `nodes()` | تنظيف الأبناء عند الحذف | **غائب**؛ حذف العقدة لا يمسّ أبناءها (`parent_id` بلا cascade) |
| `getTypeAttribute()` + `$appends` (type/formatted_serial_number/cover_url/file_url) | توصيف الصنف والملفات | **غائبة**؛ `$appends` مختلف تماماً |
| `getCached` · `getCachedWithRelations` · `getCachedStats` | كاش على redis | **غائبة** |
| `HasPolymorphicRelations` (25): `versions` · `authors` · `tags` · `categories` · `activities` · `comments` · `notes` · `collections` · `series` · `attachToEntity` · `getSupportedEntityTypes` … | بوليمورفيا التصنيف والتفاعل | **غائبة كلها** (تحقق انعكاسي: 0 حاضر) |
| `HasCommonScopes` (3): `scopeActive` · `scopeRecent` · `scopePopular` | نطاقات جاهزة | **غائبة كلها** (0 حاضر) |
| `$fillable = ['title','slug']` | حقول الأصل | مُستبدل بـ**34** حقلاً |

**الخلاصة:** أي كود يكتب `ContentNode::...` على افتراض أنه `Entity` (كـ`$node->tags` أو `$node->getRouteKeyName()` أو `$node->scopeActive()`) سيفشل أو يسلك سلوك `Model` الافتراضي، لا سلوك `Entity`.

---

## 6. أعضاء `Model` التي يعتمد عليها النموذج فعلياً (داخل الملف)

| الموضع | ما يستدعيه | المصدر |
|---|---|---|
| `ContentNode.php:290,299` | `parent::setAttribute` / `parent::getAttribute` | `HasAttributes` |
| `:106,162-163,174,185,195,281,312-313,336` | `$this->attributes[...]` | `Model` |
| `:132,137,142,147,152` | `morphTo` / `belongsTo` | `HasRelationships` |
| `:204,212,220` | `belongsTo` / `hasMany` / `with` | `HasRelationships` + `Model::with` |
| `:111` | `static::creating` | `HasEvents` |
| `:243` | `$this->getKey()` | `Model` |
| `:234` | `auth()` (خارج النموذج) | Laravel helper |
| `:271,281` | `$this->attributes['id']` | `Model` |
| `:307,312-313` | `$this->content_html` / `$this->plain_text` | `HasAttributes` |

---

## 7. الأدلة (≥3)

**د1 — سلسلة الوراثة بالانعكاس:**
```text
class_parents(App\Models\ContentNode::class) = [Illuminate\Database\Eloquent\Model]
is_subclass_of(App\Models\ContentNode::class, App\Models\Entity::class) = false
ReflectionClass(App\Models\Entity::class)->isAbstract() = true
```

**د2 — السمات الأربع فقط، ولا وجود لسمتي `Entity`:**
```text
ContentNode traits = HasFactory, HasNodeMetadata, HasUuids, SoftDeletes
trait counts = 3 + 24 + 8 + 18 = 53
HasPolymorphicRelations: 25 method(s), present via ContentNode = 0
HasCommonScopes:          3 method(s), present via ContentNode = 0
```

**د3 — 9/9 نسخ `extends Model`:**
```text
grep -n "^class ContentNode" docs/كشف-Node/النسخ/*.php
→ 9 نتائج، كلها: class ContentNode extends Model
   (السطر 32 في النسخ 1–8، والسطر 43 في a38b2756)
evolution.csv: عمود extends = Model في كل الصفوف التسعة
```

**د4 — الأعداد:**
```text
total distinct methods = 504
own body = 33 · trait methods = 53 · Model chain = 418
inherited = 471 · from Entity = 0
Model chain breakdown: 148+123+54+28+15+15+10+9+5+4+3+2+2 = 418
```

**د5 — المصدر الحالي مطابق للنسخة التاسعة:**
```text
git hash-object app/Models/ContentNode.php = a38b2756a8214c801ba9e9a6c9fd452bb7caf31c
git cat-file -s HEAD:app/Models/ContentNode.php = 9943 · wc -l = 351
```

---

## 8. ملاحظات للوكلاء اللاحقين

1. أي مصفوفة أعضاء (`members-matrix.csv`) يجب أن تسجّل **0** في عمود «موروث من Entity» لكل عضو.
2. `children` موجودة في الصنفين بمعنيين مختلفين؛ لا تُدمجا في مقارنة واحدة.
3. غياب `getRouteKeyName()` يعني أن مسارات `ContentNode` تُحلّ بـ`id`، وهذا يخالف عقد `Entity` (slug).
4. غياب `deleting` من `ContentNode` يعني أن حذف عقدة أب يترك أبناءً يتامى (soft delete لا يفعّل FK)، وهي فجوة سلوكية لا علاقة لها بالسمات.
5. لا تُنسب أي دالة من `HasPolymorphicRelations`/`HasCommonScopes` إلى `ContentNode`؛ العدد الصحيح صفر.
6. `HasNodeMetadata` عند `7c5155b` = **24 عضواً**؛ الرقم 28 يخصّ النسختين 7–8 فقط (سياق تاريخي)، بعد حذف `650a58f` لأربع دوال.
7. `is_manually_edited`/`last_editor_id` لم يعودا مظلَّلين: يُقرآن ويُكتبان كعمودين (`ContentNode.php:68-69,93`)، و`NodeSaveService.php:78-89` يكتبهما عبر query builder. لا تعُدّهما من `HasNodeMetadata`.

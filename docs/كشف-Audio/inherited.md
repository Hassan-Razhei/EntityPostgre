# الموروث من `Entity` إلى `Audio` — ما لا يُنسخ

> **النطاق:** `app/Models/Entity.php` وسماته الخمس، **بمقدار ما يؤثر على `Audio` فقط**. لم يُكشف `Entity` ككشف مستقل، ولم يُحلَّل `Book`/`Manuscript`/`Video`/`ContentNode`/`AudioSegment`.
> **المصادر:** `docs/كشف-Entity-المجرد/` (11 نسخة Entity + السمات) و`docs/كشف-Audio/` (11 blob لـ`Audio`) والنسخ الحالية في شجرة العمل.
> **القاعدة:** كل ادعاء حالي `path:line`؛ كل ادعاء تاريخي blob/commit. لا تعديل على أي مستودع.
> **تاريخ الإعداد:** 2026-11-30 — الوكيل A2.

---

## 0. الخلاصة العددية

| البند | العدد | الدليل |
|---|---|---|
| `Audio extends Entity` | **11/11 blob** | §1 |
| سمات موروثة | **5** | `app/Models/Entity.php:31` |
| دوال موروثة معرّفة في `Entity` | **11** | `app/Models/Entity.php:41,74,82,90,100,105,110,124,138,150,162` |
| خصائص موروثة فعلياً | **2** (`$dates`, `$appends`) | `app/Models/Entity.php:39,98` |
| خصائص معاد تعريفها في `Audio` | **1** (`$fillable`) | `app/Models/Audio.php:29` |
| أعضاء تأتي عبر السمات | **28** = 12 علاقة + 13 دالة مساعدة + 3 scopes | `app/Traits/HasPolymorphicRelations.php`، `app/Traits/HasCommonScopes.php` |
| **إجمالي الموروث الفعّال** | **46** = 18 مباشراً + 28 عبر السمات | 5+2+11+28 |
| hooks مسجّلة داخل `booted()` | **2** (`saving`, `deleting`) | `app/Models/Entity.php:43,62` |

> `$table = 'audios'` ليس موروثاً ولا معاد تعريفه؛ `Entity` المجرد لا يعلن `$table` أصلاً (`app/Models/Entity.php` كامل؛ لا تطابق لـ`$table`). `$fillable` وحده معاد تعريفه، فلا تُنقل قائمة `Entity` (`title`, `slug`) كأنها موروثة؛ `Audio` يعيد إعلانها بنفسه.

---

## 1. إثبات `Audio extends Entity` في 11/11

| # | blob `Audio` | التاريخ (أول ظهور) | commit | سطر الصنف | blob `Entity` في commit نفسه |
|---|---|---|---|---|---|
| 1 | `aaec6e9b2398` | 2025-12-26T18:01:47+03:00 | `4434edff` | 5 | `597eb2993a31` (V01) |
| 2 | `37a458baa1b9` | 2025-12-26T21:03:27+03:00 | `d3117441` | 5 | `597eb2993a31` (V01) |
| 3 | `fef5df781a7d` | 2025-12-28T19:50:36+03:00 | `33a791e9` | 5 | `a669731ce7f8` (V03) |
| 4 | `812d047e4c8a` | 2025-12-28T20:18:46+03:00 | `4b9a8873` | 5 | `a669731ce7f8` (V03) |
| 5 | `1c554d21a8fd` | 2026-01-12T01:13:53+03:00 | `c6202754` | 7 | `e45a828b145b` (V04) |
| 6 | `8cd5e0a5144e` | 2026-01-12T17:02:26+03:00 | `6d387f5d` | 26 | `622f0d369324` (V05) |
| 7 | `237a73559c70` | 2026-01-13T18:01:42+03:00 | `4ff4f851` | 26 | `730ca9bf2688` (V07) |
| 8 | `7507d923eacd` | 2026-02-07T17:54:45+03:00 | `78ed7f08` | 26 | `f39cd9d9d042` (V08) |
| 9 | `843e11bcdbae` | 2026-09-30T01:33:02+03:00 | `ddf00112` | 25 | `1f191704e335` (V09) |
| 10 | `5d0538a951c0` | 2026-10-13T01:42:40+03:00 | `91af14fa` | 25 | `4c1d893d4911` (V10) |
| 11 | `ee61bd976df9` | 2026-11-30T00:28:39+03:00 | `651b24e2` | 25 | `0ad16f6200d8` (V11) |

**الأدلة:**

1. **بحث محلي على 11 ملفاً:** `grep -n '^class Audio extends Entity' docs/كشف-Audio/النسخ/*.php` أعاد 11 نتيجة، سطراً واحداً لكل blob، بأرقام الأسطر أعلاه. لا `implements`، ولا `extends` ثانٍ: `grep -L '^class Audio extends Entity'` على المجلد يعيد **صفر ملفات**.
2. **مطابقة git لكل نسخة:** لكل commit في الجدول، `git rev-parse <commit>:app/Models/Audio.php` أعاد blob المذكور حرفياً (11/11). و`git rev-parse <commit>:app/Models/Entity.php` أعاد blob `Entity` المذكور، أي أن `Entity` كان موجوداً وقابلاً للوراثة في اللحظة نفسها.
3. **مطابقة الشجرة الحالية:** `sha256(app/Models/Audio.php) = 095888c360105f2a…` وهو نفس `sha256` المسجل لـ`ee61bd97` في `docs/كشف-Audio/versions.json`. و`php -l` ينجح على `app/Models/Audio.php` و`app/Models/Entity.php` بلا أخطاء نحوية.
4. **لا مسار بديل:** المسار في كل blob هو `app/Models/Audio.php` (`docs/كشف-Audio/versions.json` → `alternate_path`)، فلا توجد وراثة من صنف آخر تحت مسار آخر.

---

## 2. جدول «الموروث — لا يُنسخ»

### 2.1 السمات الخمس

| السمة | ما تعطيه `Audio` | التعريف | أول ظهور | الحالة |
|---|---|---|---|---|
| `HasFactory` | `Audio::factory()` → `Database\Factories\AudioFactory` | `app/Models/Entity.php:31`؛ `vendor/.../Factories/HasFactory.php:19` | V01 | موروثة؛ لا تُستدعى محلياً |
| `SoftDeletes` | `deleted_at` + global scope + `trashed/restore/forceDelete` | `app/Models/Entity.php:31`؛ `vendor/.../SoftDeletes.php:39,268` | V01 | موروثة |
| `HasUuids` | `id` string + `Str::uuid7()` | `app/Models/Entity.php:31`؛ `vendor/.../Concerns/HasUuids.php:16-18` | V01 | موروثة |
| `HasCommonScopes` | `active`، `recent`، `popular` | `app/Models/Entity.php:31`؛ `app/Traits/HasCommonScopes.php:7,12,17` | V01 | موروثة |
| `HasPolymorphicRelations` | 12 علاقة + 13 دالة مساعدة | `app/Models/Entity.php:31`؛ `app/Traits/HasPolymorphicRelations.php:22` | V01 | موروثة |

**الأدلة:** (1) سطر `use` واحد في `Entity:31` يضم الخمس بهذا الترتيب. (2) `Audio` لا يعلن `use` داخل الصنف في النسخة الحالية (`app/Models/Audio.php:25-27`؛ `grep -c '^use '` = 0). (3) `HasUuids` يفسّر `uuid('id')` في `database/migrations/2026_01_01_000022_create_audios_table.php:18`، و`HasFactory` يفسّر وجود `database/factories/AudioFactory.php` رغم غياب أي `HasFactory` عن `Audio`.

### 2.2 الخصائص

| العضو | القيمة/السلوك | التعريف | الحالة في `Audio` |
|---|---|---|---|
| `$fillable` | `['title','slug']` في `Entity` | `app/Models/Entity.php:37` | **مُعاد تعريفه** في `app/Models/Audio.php:29-47`؛ قائمة `Entity` لا تُدمج |
| `$dates` | `['deleted_at']` | `app/Models/Entity.php:39` | موروث كما هو؛ لا يعلنه `Audio` |
| `$appends` | `['type','formatted_serial_number','cover_url','file_url']` | `app/Models/Entity.php:98` | موروث كما هو؛ لا يعلنه `Audio` |

**الأدلة:** (1) `getFillable()` يعيد خاصية الكائن وحدها (`vendor/.../GuardsAttributes.php:42-45`)، و`newModel()` في المصانع ينشئ النموذج بالخصائص (`Factory.php:928-932`)؛ لا دمج تلقائي لـ`$fillable` الأب. (2) `Audio` يعلن `$table` و`$fillable` فقط (`app/Models/Audio.php:27,29`)، ولا يعلن `$dates` ولا `$appends` ولا `$casts`. (3) `$dates` عديم الأثر في Laravel 12.74: `getDates()` يعيد `created_at/updated_at` فقط (`vendor/.../HasAttributes.php:1643-1649`)، و`SoftDeletes` يضبط cast `deleted_at` بنفسه (`vendor/.../SoftDeletes.php:39`).

> **تحذير نقل:** لا تُنسخ `['title','slug']` من `Entity` إلى نسخة `Audio` المثالية بوصفها «موروثة». `Audio` يعلنها داخل قائمته الـ15 الفريدة؛ وإسقاطها من `Audio` يقطع التعبئة الجماعية للعنوان والـslug، لأن `$fillable` الأب ليس فعّالاً بعد إعادة التعريف.

### 2.3 دورة الحياة والـhooks

| العضو | ما يحدث لـ`Audio` | التعريف | أول ظهور |
|---|---|---|---|
| `booted()` | يسجّل الـhooks على الصنف الفعلي عبر `static::` | `app/Models/Entity.php:41` | V03 |
| `saving` | يولد/يعيد توليد `slug` عند الفراغ أو تغيّر `title`، ويضمن التفرّد بلاحقة `-2`… | `app/Models/Entity.php:43-60` | V02 (الشرط)، V03 (`booted`)، V11 (التفرّد + `isDirty`) |
| `deleting` | ينادي `nodes()`: حذف ناعم، أو `forceDelete()` عند الحذف النهائي | `app/Models/Entity.php:62-68` | V09 |

**الأدلة:** (1) `Audio` لا يعرّف `booted()` ولا `saving` ولا `deleting` في 11/11 (`grep` على `النسخ/*.php` = 0). (2) الـ`static::` داخل `Entity` يجعل الـhook يُنفَّذ على `Audio` لا على `Entity` المجرد. (3) أثر `saving` على `Audio` يتغير بتغير نسخة `Entity`: V01 لا يولّد شيئاً، V03–V10 يولّد عند الفراغ فقط، V11 يعيد التوليد عند تغيّر العنوان ويضمن التفرّد (انظر §3). (4) أثر `deleting` لا يظهر قبل V09؛ أي أن حذف `Audio` في النسخ 1–8 لم يكن يحذف أي عقد محتوى تلقائياً.

### 2.4 العلاقات الموروثة

| العلاقة | التعريف | ماذا تعني لـ`Audio` | أول ظهور |
|---|---|---|---|
| `nodes()` | `morphMany(ContentNode::class, 'entity')->orderBy('order')` | عقد محتوى `content_nodes` حيث `entity_type = 'audio'` | V09 (`app/Models/Entity.php:74-77`) |
| `children()` | `return $this->nodes();` | **alias** إلى `nodes()` لا علاقة مستقلة | V09 (`app/Models/Entity.php:82-85`) |

**الأدلة:** (1) `grep -c 'function nodes'` على 11 blob لـ`Audio` = **0**؛ العلاقة موروثة دائماً. (2) `grep -c 'function children'` = 1 في أربع نسخ فقط (`1c55`, `8cd5`, `237a`, `7507`)، وكلها تعرّفها إلى `AudioSegment`؛ أما الحالية فموروثة من `Entity` بعد V09. (3) `morphMap` يربط `'audio' => Audio::class` (`app/Providers/AppServiceProvider.php:169`)، فيُخزَّن `entity_type = 'audio'` في `content_nodes`. (4) `HasPolymorphicRelations::contents()` تنادي `$this->nodes()` (`app/Traits/HasPolymorphicRelations.php:255-258`)، فترث `Audio` اسماً ثانياً لنفس علاقة `ContentNode`.

### 2.5 التوجيه والتمثيل والروابط

| العضو | السلوك | التعريف | أثر على `Audio` |
|---|---|---|---|
| `getRouteKeyName()` | `'slug'` | `app/Models/Entity.php:90-93` | `Route::resource('audios', …)` يربط بـ`slug` لا بـUUID (`routes/web.php:154`) |
| `getTypeAttribute()` | `class_basename($this)` | `app/Models/Entity.php:100-103` | `$audio->type === 'Audio'`، ويُضاف إلى JSON |
| `getFormattedSerialNumberAttribute()` | `'#' . str_pad($serial_number, 5, '0', STR_PAD_LEFT)` | `app/Models/Entity.php:105-108` | يقرأ `serial_number` المولّد في القاعدة (`migration:19`) |
| `getCoverUrlAttribute()` | `cover_path` → null / http(s) / `Storage::disk('media')->url()` | `app/Models/Entity.php:110-122` | `audios.cover_path` موجود وقابل للتعبئة (`Audio.php:43`؛ `migration:42`) |
| `getFileUrlAttribute()` | `file_path` → المنطق نفسه | `app/Models/Entity.php:124-136` | `audios.file_path` موجود وقابل للتعبئة (`Audio.php:44`؛ `migration:41`) |

**الأدلة:** (1) الأربعة في `$appends` (`Entity:98`)، فلا يحتاج `Audio` إلى إعلانها لتظهر في JSON. (2) `Audio` يعيد تعريف `$table` فقط (`Audio.php:27`)؛ لا يعيد تعريف أي accessor موروث. (3) مسار التوجيه الفعلي `routes/web.php:154`، و`:155` يضيف `audios/{audio}/editor/{child}`. (4) `serial_number` ليس في `$fillable` الأب ولا الابن، ويُولَّد بـ`autoIncrement` في القاعدة (`migration:19`)؛ أي أن العقد «UUID للمفتاح + serial تسلسلي للعرض» موروث بالكامل.

### 2.6 الكاش

| الدالة | المفتاح | TTL | المحتوى | التعريف |
|---|---|---|---|---|
| `getCached($id)` | `entity.App\Models\Audio.{id}` | ساعة | `static::find($id)` | `app/Models/Entity.php:138-145` |
| `getCachedWithRelations()` | `entity.audio.{key}.with_relations` | ساعة | `load(['tags','categories','activities','comments','reviews'])` | `app/Models/Entity.php:150-157` |
| `getCachedStats()` | `entity.audio.{key}.stats` | 30 دقيقة | عدّادات comments/reviews/tags/categories + آخر نشاط | `app/Models/Entity.php:162-178` |

**الأدلة:** (1) `static::class` في `getCached` يصبح `App\Models\Audio` تلقائياً. (2) `getMorphClass()` يعيد `audio` بفضل `morphMap` (`app/Providers/AppServiceProvider.php:169`). (3) **عيب موروث:** `reviews()` غير معرّفة في `Entity` ولا في `HasPolymorphicRelations` الحالية (`grep -rn 'function reviews' app/` = 0)، فالدالتان الثانية والثالثة ستفشلان على `Audio` عند استدعائهما. لا مستهلك حالي لـ`Audio` يناديهما (`grep` على `app/` = 0)، لكنهما جزء من السطح الموروث.

### 2.7 أعضاء السمات الـ28

| المجموعة | العدد | الأعضاء | التعريف |
|---|---|---|---|
| علاقات | 12 | `versions`, `authors`, `bookers`, `activities`, `comments`, `notes`, `deletions`, `tags`, `categories`, `collections`, `series`, `contents` | `app/Traits/HasPolymorphicRelations.php:27,35,43,51,56,61,66,74,84,94,100,255` |
| دوال مساعدة | 13 | `getSupportedEntityTypes`, `getPolymorphicEntities`, `getEntitiesFromTags`, `getEntitiesFromCollections`, `getEntitiesFromSeries`, `attachToEntity`, `detachFromEntity`, `isAttachedTo`, `getPivotDataForEntity`, `attachTagsByName`, `attachCategoriesByName`, `copyTagsFrom`, `getCommonTagsWith` | `app/Traits/HasPolymorphicRelations.php:111,124,158,166,178,190,205,220,236,263,285,307,321` |
| scopes | 3 | `active`, `recent`, `popular` | `app/Traits/HasCommonScopes.php:7,12,17` |

**الأدلة:** (1) `getSupportedEntityTypes()` يضم `'Audio' => Audio::class` صراحةً (`HasPolymorphicRelations.php:116`). (2) `versions()`/`authors()` مستهلكتان فعلاً لـ`Audio`: `AudioController::getRelations()` تضم `authors` و`versions.publisher` (`app/Http/Controllers/AudioController.php:25`)، و`routes/web.php:239` تحمّل `['authors','versions.publisher']`. (3) `contents()` تعتمد على `nodes()` الموروثة من `Entity` (اعتماد عكسي موثّق في كشف Entity).

---

## 3. تطور سطح الوراثة عبر 11 نسخة

| نسخة `Audio` | `Entity` المرافق | ما يتغيّر في الموروث وتأثيره على `Audio` |
|---|---|---|
| 1–2 (`aaec`, `37a4`) | V01 | لا `booted` فعّال (hooks معلّقة) ولا `getRouteKeyName`؛ الـ`slug` يُمرَّر يدوياً. |
| 3–4 (`fef5`, `812d`) | V03 | `booted` + `saving` (توليد عند الفراغ فقط) + `getRouteKeyName = slug`. لا `$appends` بعد. |
| 5 (`1c55`) | V04 | يظهر `$appends = ['type','formatted_serial_number']`. |
| 6–8 (`8cd5`, `237a`, `7507`) | V05/V07/V08 | لا إضافة في السطح الموروث ذي الأثر على `Audio`؛ `$appends` كما هو. |
| 9 (`843e`) | V09 | يظهر `nodes()` + `children()` alias + `deleting` cascade إلى `ContentNode`. `$appends` لا يزال ثنائياً. |
| 10 (`5d05`) | V10 | `$appends` يصبح رباعياً: `cover_url` + `file_url`. |
| 11 (`ee61`) | V11 | `saving` يعيد التوليد عند `isDirty('title')` ويضمن التفرّد؛ `$appends` رباعي؛ `nodes/children/deleting` قائمة. |

**الأدلة:** (1) جدول `Entity` في `docs/كشف-Entity-المجرد/versions.json` (V01–V11) وتواريخها. (2) `git rev-parse <commit>:app/Models/Entity.php` لكل صف في §1. (3) `grep -n '\$appends\|function nodes\|function children'` في `docs/كشف-Entity-المجرد/النسخ/<blob>.php`: `e45a` (V04) سطر 46 ثنائي، `1f19` (V09) أسطر 61/69، `4c1d` (V10) سطر 85 رباعي، `0ad1` (V11) سطر 98 رباعي. (4) `saving` في V03/V04 سطور 26–32 بشرط `empty($entity->slug)` فقط، وفي V11 سطور 43–60 بشرط `empty || isDirty('title')` مع حلقة تفرّد.

> **نتيجة عملية:** سلوك `Audio` الحالي (توليد slug عند التغيير، وتفرّده، وروابط `cover_url`/`file_url`، وحذف `ContentNode` معه) **لا يعود إلى كود في `Audio`**، بل إلى V09–V11 من `Entity`. أي نسخة مثالية لـ`Audio` لا تعيد كتابة هذه الأعضاء.

---

## 4. خصوصيات `Audio` (ما لا يجوز نسبته إلى `Entity`)

### 4.1 السمات المحلية: صفر الآن، و`HybridRelations` في 4 نسخ

| النسخة | السمة المحلية | السطر |
|---|---|---|
| `1c554d21` | `MongoDB\Laravel\Eloquent\HybridRelations` | 5 (import) و9 (`use`) |
| `8cd5e0a5` | نفسها | 5 و28 |
| `237a7355` | نفسها | 5 و28 |
| `7507d923` | نفسها | 5 و28 |
| بقية 7 نسخ | **لا شيء** | — |

**ما يعنيه ذلك:**

1. `HybridRelations` سمة MongoDB تربط نماذج SQL بعلاقات MongoDB. وجودها كان مرتبطاً حصراً بـ`children()` → `AudioSegment` في النسخ الأربع نفسها (`1c554d21:64-67`, `8cd5e0a5:83-86`, `237a7355:84-87`, `7507d923:93-96`).
2. حذفها في `843e11bc` (2026-09-30، `ddf00112`) تزامن مع حذف `children()` والانتقال إلى `nodes()` الموروثة من `Entity` V09. الرسالة: «link core entities to ContentNode». أي أن سبب وجودها انتهى بانقراض `AudioSegment`.
3. غيابها اليوم يعني أن `Audio` **نموذج SQL/PostgreSQL خالص**: لا مسار علاقة إلى MongoDB، ولا `AudioSegment`. إعادة أي علاقة من `AudioSegment` تتطلب إعادة السمة نفسها، وهذا خارج نطاق `Audio` الحالي.
4. **ليست 11/11:** `grep -c '^use '` على الـ11 يعيد 0 في سبع نسخ و1 في أربع. النسخة الحالية (`ee61`) بلا أي `use` محلي، لكن سمات `Entity` الخمس تبقى فعّالة بالوراثة.

### 4.2 `versions()`/`authors()`: محليتان 28 دقيقة ثم انتقلتا إلى السمة

| المحطة | الدليل |
|---|---|
| `fef5df78` (2025-12-28 19:50) تعلنهما محلياً | `versions()` س27-30 `morphMany(Version::class,'versionable')`؛ `authors()` س35-38 `morphToMany(Author::class,'authorable')` |
| `812d047e` (2025-12-28 20:18) تحذفهما | الملف 57 سطراً؛ السطور 23–25 فارغة؛ لا `function versions/authors` |
| سمة `Entity` في commit `fef5` (blob `b00ddf26`) لا تحتويهما | `git cat-file -p b00ddf26…` → لا `versions`/`authors` |
| سمة `Entity` في commit `812d` (blob `604f067e`) تحتويهما | `versions()` س28، `authors()` س36 بنفس تعريفيهما |
| النسخة الحالية ترثهما | `app/Traits/HasPolymorphicRelations.php:27,35` |

**ما يعنيه ذلك:** النقل حدث بين commitي `33a791e9` و`4b9a8873` في اليوم نفسه (28 دقيقة). إعادتهما محلياً في `Audio` تعني **ازدواج تعريف** مع السمة الموروثة (PHP يفضّل طريقة الصنف الابن، فتختفي نسخة السمة بلا حاجة). لا تُعادا. الدليل الإضافي على أنهما موروثتان فعلاً: `AudioController` يستخدم `authors` و`versions.publisher` (`AudioController.php:25`)، و`routes/web.php:239` يحمّل `authors` و`versions.publisher` — كلاهما يعمل بلا تعريف محلي في `Audio`.

### 4.3 `children()`/`segments()`: كانتا إلى `AudioSegment`، ولا تُعادا

| العلاقة | الظهور | التعريف | الاختفاء |
|---|---|---|---|
| `children()` | `1c554d21` (2026-01-12) | `hasMany(AudioSegment::class, 'audio_id', 'id')` (`1c55:64-67`) | `843e11bc` (2026-09-30) |
| `segments()` | `7507d923` (2026-02-07) فقط | `return $this->children();` alias (`7507:88-91`) | revert `a70f1bf3` (2026-02-09) ثم غياب كامل |

**ما يعنيه ذلك:**

1. `AudioSegment` منقرض من شجرة العمل: لا `app/Models/AudioSegment.php`، والباقي إشارة seeder فقط (`database/seeders/SeedRealisticData.php:54,115`). إعادة `children()`/`segments()` إلى `AudioSegment` تعيد علاقة إلى جدول/صنف غير موجود.
2. `children()` الحالية **ليست** علاقة مقاطع؛ هي alias في `Entity` إلى `nodes()` (`Entity:82-85`). أي مستهلك قديم كان يتوقع `AudioSegment` من `$audio->children` سيحصل على `ContentNode` أو مجموعة فارغة. هذا تغيّر دلالي، وليس مجرد نقل.
3. `segments()` كانت alias إلى `children()`، لا علاقة مستقلة؛ إعادتها اليوم ستكون alias إلى `nodes()` أيضاً، وهذا تكرار بلا قيمة. لا تُعادا في النسخة المثالية.
4. أربع نسخ أعلنت `children()` محلياً بينما `Entity` في تلك اللحظة (V04–V08) **لا** يعلن `children()`؛ فلا تعارض تاريخي. التعارض كان سيبدأ لو بقيت في V09+ حيث أضاف `Entity` alias بنفس الاسم.

### 4.4 `$fillable` الحالي: 17 مدخلاً / 15 مفتاحاً

| المفتاح | العدد | عمود في `audios`؟ | ملاحظة |
|---|---|---|---|
| `title`, `code`, `slug`, `status` | 4 | نعم (`migration:21,24,23,25`) | سليمة |
| `duration_ms` | 1 | نعم (`migration:38`) | سليم |
| `duration` | 1 | **لا** | افتراضي عبر `setDurationAttribute` → `duration_ms` (`Audio.php:63-66`) |
| `bitrate`, `sample_rate` | **2 + 2** | نعم (`migration:47,48`) | مكرران حرفياً (`Audio.php:36-37,39-40`) |
| `format`, `description`, `cover_path`, `file_path` | 4 | نعم (`migration:46,61,42,41`) | سليمة |
| `file_size` | 1 | **لا**؛ العمود `file_size_bytes` (`migration:45`) | لا accessor ولا mutator |
| `created_at`, `updated_at` | 2 | نعم (`migration:72-73`) | سليمة |

**أثر حذف `duration` من `fillable`:**

- `duration` ليس عموداً؛ هو واجهة توافق ثوانٍ→مللي ثانية عبر `setDurationAttribute` (`Audio.php:58-66`).
- `EntityManagerService::create()` ينادي `create($data)` (`app/Services/EntityManagerService.php:28`)، و`update()` ينادي `update($data)` (`:45`)؛ كلاهما تعبئة جماعية.
- `MediaManagerService::prepareEntityData()` يضع `$entityData['duration'] = $data['duration']` (`app/Services/MediaManagerService.php:120-121`). حذف `duration` من `$fillable` يجعل هذا المفتاح **مُهمَلاً بصمت** (Laravel يفلتر غير القابل للتعبئة)، فتُفقد المدة عند الإنشاء/التحديث من هذه الخدمة، وتبقى `duration_ms` على `0` (القيمة الافتراضية في `migration:38`).
- الإسناد المباشر `$audio->duration = 90` يبقى يعمل لأن الـmutator لا يمر بـ`fillable`. لكن هذا لا ينفع مسارات `create/update` الجماعية.
- **الخلاصة:** لا تُحذف `duration` من `$fillable` ما دام الـmutator و`MediaManagerService` قائمين. إن أُريد تنظيفها، يُستبدل بها `duration_ms` في الخدمة أولاً.

**أثر حذف `file_size` من `fillable`:**

- لا عمود `file_size` في `audios`؛ العمود `file_size_bytes` (`migration:45`). لا accessor `getFileSizeAttribute` ولا mutator في `Audio`.
- إبقاؤها قابلية تعبئة يعني أن أي `create(['file_size'=>…])` يضع السمة، ثم يُدرجها Eloquent في `INSERT`/`UPDATE` → خطأ قاعدة `undefined column` على PostgreSQL. لا يوجد منتج حالي يمرّر `file_size` إلى `Audio`؛ `MediaManagerService` يستخدمه لـ`Version` فقط (`MediaManagerService.php:139`).
- قراءة `$a->file_size` في `AdminDashboardController.php:221` تُرجع `null` دائماً (لا عمود ولا accessor)، ثم يستخدم القيمة الاحتياطية `'95 MB'`. أي أن `file_size` سطح زائف: كتابةً وخطأً، وقراءةً وnull.
- **الخلاصة:** حذف `file_size` من `$fillable` آمن ويُزيل خطأ كتابة كامناً؛ لكنه لا يحل مشكلة `file_size_bytes` غير القابلة للتعبئة جماعياً. الحل الصحيح خارج نطاق A2: mutator/alias إلى `file_size_bytes` أو إضافة العمود للـfillable.

**التكرار (`bitrate`, `sample_rate`):**

- `getFillable()` يعيد المصفوفة كما هي؛ `isFillable()` يستخدم `in_array` (`GuardsAttributes.php:42` وما بعدها)، فالتكرار لا يغيّر السلوك.
- الأثر عملياً: `count($fillable)` = 17 بينما المفاتيح 15؛ أي تقرير آلي يعتمد على العدد الخام يبالغ بمفتاحين. التنظيف تجميلي، ولا يغيّر السلوك.
- دليل العدّ: استخراج القائمة بـPHP يعيد `raw=17`, `unique=15`, و`bitrate=2`, `sample_rate=2`.

**ملاحظة `file_size_bytes`:** غير موجود في `$fillable`؛ لذا لا يمكن تعبئته من `create/update` الجماعيين. المصنع (`AudioFactory.php`) يضعه لأنه يعمل داخل `Model::unguarded` (`vendor/.../Factories/Factory.php:516`)، وليس لأن `$fillable` يسمح به. هذا فرق مهم بين «يعمل في الاختبار/الـseeding» و«يعمل في التطبيق».

**ملاحظة ملكية `$fillable`:** بما أن `Audio` يعيد تعريف `$fillable`، فإن أي مفتاح يضيفه `Entity` مستقبلاً **لن يصل** إلى `Audio` تلقائياً. هذا عقد صيانة مكسور محتمل، وليس مجرد تكرار.

### 4.5 `videos()` غير موجودة في `Audio`

| الادعاء | الدليل |
|---|---|
| `Audio::videos()` غير موجودة في أي نسخة | `grep -c 'videos'` على 11 blob = **0** |
| `Video.audio_id` عمود فقط | `database/migrations/2026_01_01_000023_create_videos_table.php:65`: `foreignUuid('audio_id')->nullable()->constrained('audios')->nullOnDelete()`؛ وفهرس `:87` |
| `Video` لا يعلن `audio()`/`videos()` | `grep -n 'function audio\|function videos\|audio_id' app/Models/Video.php` = **0** |

**ما يعنيه ذلك:** العلاقة العكسية غير معلنة في أي من الطرفين. وجود `audio_id` في جدول `videos` لا يبرر إضافة `Audio::videos()` إلى النسخة المثالية، لأن `Audio` لم يعلنها قط (0/11)، ولأن كشف `Video` خارج نطاق A2/A1. تبقى فجوة موثّقة لـA4/A7.

---

## 5. المخاطر الموروثة (مرتبة بالأثر)

| # | الخطر | السلسلة | الأثر | الدليل |
|---|---|---|---|---|
| 1 | **`children()` غيّرت دلالتها** | `Audio::children()` (مقاطع) → `Entity::children()` (عقد) | أي مستهلك قديم يتوقع `AudioSegment` يحصل على `ContentNode`/فراغ؛ لا خطأ صريح، بل نتائج خاطئة صامتة | `1c55:64-67` مقابل `Entity:82-85` |
| 2 | **`deleting` يحذف `ContentNode` لا المقاطع** | `Entity::deleting` → `$entity->nodes()->delete()` | حذف `Audio` لا يمسّ صفوف `audio_segments` القديمة؛ تَرَكُم أيتام، ولا حذف لملفات الوسائط | `Entity:62-68` |
| 3 | **`$fillable` الزائف** | `file_size` بلا عمود، `duration` افتراضي، `file_size_bytes` غير قابل للتعبئة، `$fillable` يعيد تعريف الأب | خطأ SQL محتمل عند كتابة `file_size`؛ فقدان المدة إذا حُذف `duration`؛ أي مفتاح أب جديد لا يصل | `Audio.php:29-47`؛ `migration:38,45`؛ `EntityManagerService.php:28,45` |
| 4 | **كاش العلاقات مكسور** | `getCachedWithRelations`/`getCachedStats` → `reviews()` | `BadMethodCallException` عند أول استدعاء لـ`Audio` | `Entity:150-178`؛ لا `function reviews` في `app/` |
| 5 | **`$appends` الرباعية تفرض `cover_url`/`file_url`** | `Entity:98` + accessors | أي `toArray()` لـ`Audio` ينفّذ `Storage::disk('media')->url()` إذا كان المسار نسبياً؛ تكلفة/اعتماد على قرص `media` في كل تسلسل | `Entity:110-136` |
| 6 | **الاعتماد على سمات `Entity` في العرض** | `AudioController.php:25`، `routes/web.php:239` | `authors`/`versions` تعمل فقط بفضل `HasPolymorphicRelations` الموروثة؛ أي إزالة لها من `Entity` تكسر `Audio` بلا تعديل في `Audio` | `HasPolymorphicRelations.php:27,35` |

---

## 6. ما لم يُحسم (حدود A2)

1. هل `ContentNode` يحمل صفوف `audio` فعلاً في قاعدة البيانات؟ هذا مخطط/بيانات A3، ولم يُفحص.
2. هل `audio_segments` ما زال جدولاً قائماً بعد حذف النموذج؟ A3/A6.
3. هل `reviews()` معرّفة ديناميكياً عبر `__call`/mixin في `Entity` أو `Audio`؟ البحث النصي يقول لا، لكن لم يُنفَّذ اختبار تشغيل.
4. هل تفرّد `slug` مفروض بفهرس DB؟ `migration:23` يعلن `unique()` على `slug`، لكن سلوك الـslug عبر الـ`SlugHelper` لا يضمن أن كل قيمة مولّدة فريدة قبل الحلقة؛ الحلقة تغطي ذلك على مستوى التطبيق.
5. `Video::audio()` غير موجودة في النموذج رغم وجود `audio_id`؛ هل تُستهلك العلاقة عبر استعلام مباشر؟ A4/A5.

---

## 7. فهرس الأدلة

| المرجع | الاستخدام |
|---|---|
| `app/Models/Entity.php:31,37,39,41-68,74-77,82-85,90-93,98-136,138-178` | العقد الموروث الحالي |
| `app/Models/Audio.php:25,27,29-47,58-66` | الوراثة، `$table`، `$fillable`، mutator المدة |
| `app/Traits/HasPolymorphicRelations.php:27,35,43,51,56,61,66,74,84,94,100,255` | العلاقات الـ12 |
| `app/Traits/HasCommonScopes.php:7,12,17` | الـscopes الثلاثة |
| `docs/كشف-Audio/النسخ/<blob>.php` | 11 نسخة `Audio` حرفية |
| `docs/كشف-Entity-المجرد/النسخ/<blob>.php` | 11 نسخة `Entity` حرفية |
| `docs/كشف-Audio/versions.json` | 11 blob، التواريخ، الـcommits |
| `docs/كشف-Entity-المجرد/versions.json` | نسخ `Entity` وتواريخها |
| `database/migrations/2026_01_01_000022_create_audios_table.php:18,19,38,41,42,45,47,48` | أعمدة `audios` |
| `database/migrations/2026_01_01_000023_create_videos_table.php:65` | `videos.audio_id` |
| `app/Providers/AppServiceProvider.php:169` | `morphMap: audio` |
| `app/Services/EntityManagerService.php:28,45` | التعبئة الجماعية في الإنشاء/التحديث |
| `app/Services/MediaManagerService.php:120-121` | تمرير `duration` |
| `vendor/laravel/framework/.../GuardsAttributes.php:42-45` | `$fillable` لا يُدمج |
| `vendor/laravel/framework/.../HasAttributes.php:1643-1649` | `$dates` عديم الأثر |
| `vendor/laravel/framework/.../HasUuids.php:16-18` | UUIDv7 |
| `vendor/laravel/framework/.../Factories/Factory.php:516,928-932` | المصانع تتجاوز `$fillable` |

# الموروث من `Entity` إلى `Video` — ما لا يُنسخ

> **النطاق:** `app/Models/Entity.php` وسماته الخمس، **بمقدار ما يؤثر على `Video` فقط**. لم يُكشف `Entity` ككشف مستقل، ولم يُحلَّل `Book`/`Manuscript`/`Audio`/`ContentNode`/`VideoSegment`.
> **المصادر:** `docs/كشف-Entity-المجرد/` (11 نسخة `Entity` + السمات) و`docs/كشف-Video/` (10 blob لـ`Video`) والنسخ الحالية في شجرة العمل.
> **القاعدة:** كل ادعاء حالي `path:line`؛ كل ادعاء تاريخي blob/commit. لا تعديل على أي مستودع.
> **تاريخ الإعداد:** 2026-12-01 — الوكيل V2.

---

## 0. الخلاصة العددية

| البند | العدد | الدليل |
|---|---|---|
| `Video extends Entity` | **10/10 blob** | §1 |
| سمات موروثة | **5** | `app/Models/Entity.php:31` |
| دوال موروثة معرّفة في `Entity` | **11** | `app/Models/Entity.php:41,74,82,90,100,105,110,124,138,150,162` |
| خصائص موروثة فعلياً | **2** (`$dates`, `$appends`) | `app/Models/Entity.php:39,98` |
| خصائص معاد تعريفها في `Video` | **1** (`$fillable`) | `app/Models/Video.php:22` |
| أعضاء تأتي عبر السمات | **28** = 12 علاقة + 13 دالة مساعدة + 3 scopes | `app/Traits/HasPolymorphicRelations.php`، `app/Traits/HasCommonScopes.php` |
| **إجمالي الموروث الفعّال** | **46** = 18 مباشراً + 28 عبر السمات | 5+2+11+28 |
| hooks مسجّلة داخل `booted()` | **2** (`saving`, `deleting`) | `app/Models/Entity.php:43,62` |

> `$table = 'videos'` ليس موروثاً ولا معاد تعريفاً بالمعنى الموروث؛ `Entity` المجرد لا يعلن `$table` أصلاً. `Video` يعلنه صراحةً (`app/Models/Video.php:20`). `$fillable` وحده معاد تعريفه، فلا تُنقل قائمة `Entity` (`title`, `slug`) كأنها «القائمة الفعّالة»؛ `Video` يعيد إعلانها بنفسه مع 12 مفتاحاً آخر (§4.5).

---

## 1. إثبات `Video extends Entity` في 10/10

| # | blob `Video` | التاريخ (أول ظهور) | commit | سطر الصنف | blob `Entity` في commit نفسه |
|---|---|---|---|---|---|
| 1 | `fecf461e931f` | 2025-12-26T18:01:47+03:00 | `4434edff` | 5 | `597eb2993a31` (V01) |
| 2 | `433a234e5c2d` | 2025-12-26T21:03:27+03:00 | `d3117441` | 5 | `597eb2993a31` (V01) |
| 3 | `c5f6cfc5a26c` | 2025-12-28T19:50:36+03:00 | `33a791e9` | 5 | `a669731ce7f8` (V03) |
| 4 | `997815ada152` | 2025-12-28T20:18:46+03:00 | `4b9a8873` | 5 | `a669731ce7f8` (V03) |
| 5 | `3324a9d1b0c0` | 2026-01-12T01:13:53+03:00 | `c6202754` | 7 | `e45a828b145b` (V04) |
| 6 | `c6979e83b19c` | 2026-01-12T17:02:26+03:00 | `6d387f5d` | 19 | `622f0d369324` (V05) |
| 7 | `d51763d8792e` | 2026-01-13T18:01:42+03:00 | `4ff4f851` | 19 | `730ca9bf2688` (V07) |
| 8 | `18a964ad7585` | 2026-09-30T01:33:02+03:00 | `ddf00112` | 18 | `1f191704e335` (V09) |
| 9 | `2e96f0e27510` | 2026-10-13T01:42:40+03:00 | `91af14fa` | 18 | `4c1d893d4911` (V10) |
| 10 | `7061f47ca38c` | 2026-11-30T00:28:39+03:00 | `651b24e2` | 18 | `0ad16f6200d8` (V11) |

**الأدلة:**

1. **بحث محلي على 10 ملفات:** `grep -n '^class Video extends Entity' docs/كشف-Video/النسخ/*.php` أعاد 10 نتائج، سطراً واحداً لكل blob، بأرقام الأسطر أعلاه. لا `implements`، ولا `extends` ثانٍ: `grep -L '^class Video extends Entity'` على المجلد يعيد **صفر ملفات**.
2. **مطابقة git لكل نسخة:** لكل commit في الجدول، `git rev-parse <commit>:app/Models/Video.php` أعاد blob المذكور حرفياً (10/10). وللتحقق من وجود الأب في اللحظة نفسها، `git -C <repo>.git rev-parse <commit>:app/Models/Entity.php` أعاد blob `Entity` المذكور (10/10) — أي أن `Entity` لم يغب عن أي commit حمل `Video`.
3. **مطابقة الشجرة الحالية:** `sha256(app/Models/Video.php) = cef8366bd52f…` وهو نفس `sha256` المسجل لـ`7061f47c` في `docs/كشف-Video/versions.json`. و`php -l app/Models/Video.php` ينجح بلا أخطاء نحوية.
4. **لا مسار بديل:** المسار في كل blob هو `app/Models/Video.php` (`docs/كشف-Video/versions.json` → `answers.alternate_path`)، فلا توجد وراثة من صنف آخر تحت مسار آخر.

---

## 2. جدول «الموروث — لا يُنسخ»

### 2.1 الجدول الجامع (18 عضواً مباشراً)

| العضو | النوع | القيمة/السلوك | التعريف | أول ظهور | الحالة في `Video` |
|---|---|---|---|---|---|
| `HasFactory` | سمة | `Video::factory()` → `Database\Factories\VideoFactory` | `Entity.php:31`؛ `vendor/.../Factories/HasFactory.php` | V01 | موروثة؛ لا تُستدعى محلياً |
| `SoftDeletes` | سمة | `deleted_at` + global scope + `trashed/restore/forceDelete` | `Entity.php:31`؛ `vendor/.../SoftDeletes.php:39,268` | V01 | موروثة |
| `HasPolymorphicRelations` | سمة | 12 علاقة + 13 دالة مساعدة | `Entity.php:31`؛ `HasPolymorphicRelations.php:22` | V01 | موروثة |
| `HasCommonScopes` | سمة | `active`، `recent`، `popular` | `Entity.php:31`؛ `HasCommonScopes.php:7,12,17` | V01 | موروثة |
| `HasUuids` | سمة | `id` string + `Str::uuid7()` + مفتاح غير متزايد | `Entity.php:31`؛ `vendor/.../HasUuids.php:16-18`؛ `HasUniqueStringIds.php:72-93` | V01 | موروثة |
| `booted()` | دالة | يسجّل الـhooks على الصنف الفعلي عبر `static::` | `Entity.php:41-69` | V03 | لا يعرّفه `Video` |
| `nodes()` | علاقة | `morphMany(ContentNode::class, 'entity')->orderBy('order')` | `Entity.php:74-77` | V09 | لا يعرّفه `Video` |
| `children()` | علاقة | `return $this->nodes();` (alias) | `Entity.php:82-85` | V09 | لا يعرّفه `Video` |
| `getRouteKeyName()` | دالة | `'slug'` | `Entity.php:90-93` | V02 | لا يعرّفه `Video` |
| `getTypeAttribute()` | accessor | `class_basename($this)` | `Entity.php:100-103` | V01 | لا يعرّفه `Video` |
| `getFormattedSerialNumberAttribute()` | accessor | `'#' . str_pad($serial_number, 5, '0', STR_PAD_LEFT)` | `Entity.php:105-108` | V04 | لا يعرّفه `Video` |
| `getCoverUrlAttribute()` | accessor | `cover_path` → null / http(s) / `Storage::disk('media')->url()` | `Entity.php:110-122` | V10 | لا يعرّفه `Video` |
| `getFileUrlAttribute()` | accessor | `file_path` → المنطق نفسه | `Entity.php:124-136` | V10 | لا يعرّفه `Video` |
| `getCached($id)` | دالة | كاش ساعة | `Entity.php:138-145` | V01 | لا يعرّفه `Video` |
| `getCachedWithRelations()` | دالة | كاش ساعة + `load` خمس علاقات | `Entity.php:150-157` | V01 | لا يعرّفه `Video` |
| `getCachedStats()` | دالة | كاش 30 دقيقة + عدّادات | `Entity.php:162-178` | V01 | لا يعرّفه `Video` |
| `$dates` | خاصية | `['deleted_at']` | `Entity.php:39` | V01 | موروثة كما هي؛ لا يعلنها `Video` |
| `$appends` | خاصية | `['type','formatted_serial_number','cover_url','file_url']` | `Entity.php:98` | V04/V10 | موروثة كما هي؛ لا يعلنها `Video` |

**الأدلة:**

1. سطر `use` واحد في `Entity.php:31` يضم السمات الخمس بهذا الترتيب: `HasFactory, SoftDeletes, HasPolymorphicRelations, HasCommonScopes, HasUuids`.
2. `Video` لا يعلن أي `use` داخل الصنف في النسخة الحالية، ولا `booted`/`nodes`/`children`/`getRouteKeyName`/`$appends`/`$dates`. فحص نصي على الـ10 blobs: `$appends` = 0، `$dates` = 0، `getRouteKeyName` = 0، `function nodes` = 0، `function booted` = 0، `getCached` = 0.
3. مطابقة اسمية للدوال الـ11: `Entity.php:41,74,82,90,100,105,110,124,138,150,162` مقابل `grep 'function ' app/Models/Video.php` = `getDurationAttribute`, `setDurationAttribute` فقط (سطرا 42، 47) — لا تعارض ولا ازدواج.
4. `$fillable` وحده معاد تعريفه (§2.2)؛ اختبار `getFillable()` يعيد خاصية الكائن وحدها (`GuardsAttributes.php:42-45`) ولا يدمج قائمة الأب.

### 2.2 `$fillable`: معاد تعريف، لا موروث

| العضو | القيمة في `Entity` | القيمة الفعّالة في `Video` | الحالة |
|---|---|---|---|
| `$fillable` | `['title','slug']` (`Entity.php:37`) | 14 مدخلاً (`Video.php:22-37`) | **مُعاد تعريفه**؛ قائمة الأب لا تُدمج |

**الأدلة:**

1. `getFillable()` يعيد `$this->fillable` فقط (`GuardsAttributes.php:42-45`)، و`fillableFromArray()` يعتمد عليه (`:272-279`)؛ لا دمج للأب.
2. `title` و`slug` موجودان داخل قائمة `Video` نفسها (`Video.php:23,25`)، فهما قابلان للتعبئة فعلاً — لكن لا بفضل `Entity`.
3. **تحذير نقل:** `serial_number` ليس في `$fillable` الأب ولا الابن، ويُولَّد بـ`autoIncrement` في القاعدة (`database/migrations/2026_01_01_000023_create_videos_table.php:19`)؛ لا يُنسخ إلى `$fillable` لأي سبب.
4. أي مفتاح يضيفه `Entity` مستقبلاً إلى `$fillable` **لن يصل** إلى `Video` تلقائياً بعد إعادة التعريف؛ عقد صيانة مكسور محتمل.

### 2.3 دورة الحياة والـhooks

| العضو | ما يحدث لـ`Video` | التعريف | أول ظهور |
|---|---|---|---|
| `booted()` | يسجّل الـhooks على `Video` نفسه (لا على `Entity` المجرد) عبر `static::` | `Entity.php:41` | V03 |
| `saving` | يولّد/يعيد توليد `slug` عند الفراغ أو تغيّر `title`، ثم يضمن التفرّد بلاحقة `-2`… داخل جدول `videos` | `Entity.php:43-60` | V02 (الشرط)، V03 (`booted`)، V11 (التفرّد + `isDirty`) |
| `deleting` | ينادي `nodes()`: حذف ناعم، أو `forceDelete()` عند الحذف النهائي | `Entity.php:62-68` | V09 |

**الأدلة:**

1. `Video` لا يعرّف `booted()` ولا `saving` ولا `deleting` في 10/10 (`grep` على `النسخ/*.php` = 0).
2. `static::` داخل الـclosure يُحلّ إلى `Video` لأن `booted()` يُنفَّذ عند `bootIfNotBooted` لكل صنف؛ لذلك `static::query()` في `saving` تستعلم `videos` لا `entities`.
3. أثر `saving` يتغيّر بتغيّر نسخة `Entity`: V01 لا يولّد شيئاً (الـhooks معلّقة)؛ V03–V10 يولّد عند الفراغ فقط (`النسخ/a669731c….php:28-32`)؛ V11 يعيد التوليد عند `isDirty('title')` ويضمن التفرّد (`النسخ/0ad16f62….php:43-60`).
4. أثر `deleting` لا يظهر قبل V09؛ فيديوهات النسخ 1–7 لم تكن تحذف عقد محتوى عند الحذف. والـ`onDelete` في `SoftDeletingScope` (`SoftDeletingScope.php:41-47`) يجعل `nodes()->delete()` **تحديثاً** لـ`deleted_at`، و`nodes()->forceDelete()` حذفاً نهائياً غير مُقيَّد بالنطاق (`Builder.php:1474-1493`).

### 2.4 العلاقات الموروثة

| العلاقة | التعريف | ماذا تعني لـ`Video` | أول ظهور |
|---|---|---|---|
| `nodes()` | `morphMany(ContentNode::class, 'entity')->orderBy('order')` | عقد `content_nodes` حيث `entity_type = 'video'` | V09 (`Entity.php:74-77`) |
| `children()` | `return $this->nodes();` | **alias** إلى `nodes()` لا علاقة مستقلة | V09 (`Entity.php:82-85`) |

**الأدلة:**

1. `Video` لا يعلن `nodes()` ولا `children()` في أي blob من العشرة (`grep 'function nodes\|function children'` = 0).
2. `morphMap` يربط `'video' => Video::class` (`app/Providers/AppServiceProvider.php:168`)، و`getMorphClass()` يعيد المفتاح العكسي من الخريطة (`HasRelationships.php:1006-1012`)، فيُخزَّن `entity_type = 'video'` لا اسم الصنف الكامل.
3. `HasPolymorphicRelations::contents()` تنادي `$this->nodes()` (`HasPolymorphicRelations.php:255-258`)، فترث `Video` اسماً ثالثاً لنفس العلاقة.
4. مستهلك فعلي: `SeedRealisticData::createVideoSegments()` تنشئ مشهد الفيديو عبر `$video->nodes()->create([...])` (`database/seeders/SeedRealisticData.php:138-149`).

### 2.5 التوجيه والتمثيل والروابط

| العضو | السلوك | التعريف | أثر على `Video` |
|---|---|---|---|
| `getRouteKeyName()` | `'slug'` | `Entity.php:90-93` | روابط `videos.*` تربط بالـslug لا بالـUUID |
| `getTypeAttribute()` | `class_basename($this)` | `Entity.php:100-103` | `$video->type === 'Video'` ويُضاف إلى JSON |
| `getFormattedSerialNumberAttribute()` | `'#' . str_pad($serial_number, 5, '0', STR_PAD_LEFT)` | `Entity.php:105-108` | يقرأ `serial_number` المولّد في القاعدة (`migration:19`) |
| `getCoverUrlAttribute()` | `cover_path` → null / http(s) / `Storage::disk('media')->url()` | `Entity.php:110-122` | `videos.cover_path` موجود وقابل للتعبئة (`migration:55`؛ `Video.php:33`) |
| `getFileUrlAttribute()` | `file_path` → المنطق نفسه | `Entity.php:124-136` | `videos.file_path` موجود وقابل للتعبئة (`migration:54`؛ `Video.php:34`) |

**الأدلة:**

1. الأربعة (type/formatted_serial_number/cover_url/file_url) في `$appends` (`Entity.php:98`)، فلا يحتاج `Video` إلى إعلانها لتظهر في JSON.
2. `Video` يعيد تعريف `$table` فقط (`Video.php:20`)؛ لا يعيد تعريف أي accessor موروث (`grep 'Attribute' app/Models/Video.php` = `getDurationAttribute`/`setDurationAttribute` فقط).
3. مسار التوجيه الفعلي: `VideoController` يعرّف `getRouteName()` = `videos` (`app/Http/Controllers/VideoController.php:23`)، وواجهة القائمة تبني `route('videos.show', video.slug)` (`resources/js/Pages/Videos/Index.vue:149`) — أي أن الـslug هو مفتاح التوجيه الموروث.
4. فجوة استهلاك: واجهة العرض تقرأ `video.cover_path` وتبني `'/storage/' + video.cover_path` (`resources/js/Pages/Videos/Show.vue:62-63`)، ولا تقرأ `cover_url` الموروثة التي تستخدم قرص `media` (`Entity.php:121`) — استراتيجيتان مختلفتان لرابط الغلاف.

### 2.6 الكاش

| الدالة | المفتاح | TTL | المحتوى | التعريف |
|---|---|---|---|---|
| `getCached($id)` | `entity.App\Models\Video.{id}` | ساعة | `static::find($id)` | `Entity.php:138-145` |
| `getCachedWithRelations()` | `entity.video.{key}.with_relations` | ساعة | `load(['tags','categories','activities','comments','reviews'])` | `Entity.php:150-157` |
| `getCachedStats()` | `entity.video.{key}.stats` | 30 دقيقة | عدّادات comments/reviews/tags/categories + آخر نشاط | `Entity.php:162-178` |

**الأدلة:**

1. `static::class` في `getCached` يصبح `App\Models\Video` تلقائياً (`Entity.php:140`).
2. `getMorphClass()` يعيد `video` بفضل `morphMap` (`AppServiceProvider.php:168`؛ `HasRelationships.php:1010-1011`)، فالمفتاحان الآخران يبدآن بـ`entity.video.`.
3. **عيب موروث:** `reviews()` غير معرّفة في `Entity` ولا في `HasPolymorphicRelations` الحالية (`grep -rn 'function reviews' app/` = 0)، فالدالتان الثانية والثالثة ستفشلان على `Video` عند أول استدعاء. لا مستهلك حالي في `app/` يناديهما (`grep` على `app/` = 0 خارج تعريفهما)، لكنهما جزء من السطح الموروث.

### 2.7 أعضاء السمات الـ28

| المجموعة | العدد | الأعضاء | التعريف |
|---|---|---|---|
| علاقات | 12 | `versions`, `authors`, `bookers`, `activities`, `comments`, `notes`, `deletions`, `tags`, `categories`, `collections`, `series`, `contents` | `HasPolymorphicRelations.php:27,35,43,51,56,61,66,74,84,94,100,255` |
| دوال مساعدة | 13 | `getSupportedEntityTypes`, `getPolymorphicEntities`, `getEntitiesFromTags`, `getEntitiesFromCollections`, `getEntitiesFromSeries`, `attachToEntity`, `detachFromEntity`, `isAttachedTo`, `getPivotDataForEntity`, `attachTagsByName`, `attachCategoriesByName`, `copyTagsFrom`, `getCommonTagsWith` | `HasPolymorphicRelations.php:111,124,158,166,178,190,205,220,236,263,285,307,321` |
| scopes | 3 | `active`, `recent`, `popular` | `HasCommonScopes.php:7,12,17` |

**الأدلة:**

1. `getSupportedEntityTypes()` يضم `'Video' => Video::class` صراحةً (`HasPolymorphicRelations.php:115`).
2. `versions()` و`authors()` مستهلكتان فعلاً لـ`Video`: `VideoController::getRelations()` تضم `authors` و`versions.publisher` (`app/Http/Controllers/VideoController.php:29`)، والواجهة تقرأ `video.authors` و`video.versions[0].publisher.name` (`resources/js/Pages/Videos/Index.vue:123,127-130`).
3. `contents()` تعتمد على `nodes()` الموروثة من `Entity` (اعتماد عكسي موثّق في كشف `Entity` §5)؛ لذلك لا يمكن نقل `HasPolymorphicRelations` إلى `Video` بلا `Entity`.
4. `HasCommonScopes::scopeActive` يكرّر global scope الخاص بـ`SoftDeletes`، و`scopePopular` لا يفعل شيئاً (`HasCommonScopes.php:7-21`) — موروثة كما هي.

### 2.8 عقد UUID و`serial_number`

| البند | العقد | أين يُفرض | أثر على `Video` |
|---|---|---|---|
| المفتاح | `id` من نوع UUIDv7، string، غير متزايد | `HasUuids.php:16-18`؛ `HasUniqueStringIds.php:39-42,72-93` | `videos.id` من نوع `uuid` (`migration:18`) |
| مفتاح التوجيه | `slug` | `Entity.php:90-93` | لا يمرّ عبر `resolveRouteBindingQuery` الخاص بالـUUID لأن `slug` ليس في `uniqueIds()` (`HasUniqueStringIds.php:54-65`) |
| الرقم التسلسلي | `serial_number` bigint autoIncrement في القاعدة، غير قابل للتعبئة | `migration:19` | يُضاف للعرض عبر `$appends` (`Entity.php:98,105-108`) |

**الأدلة:**

1. `uniqueIds()` يعيد `[$this->getKeyName()]` = `['id']` فقط (`HasUniqueStringIds.php:39-42`)؛ `serial_number` ليس معرّفاً فريداً في Eloquent.
2. `getIncrementing()` يعيد `false` لأن `id` في `uniqueIds()` (`HasUniqueStringIds.php:86-93`)، لذلك الإدراج لا يستخدم `insertGetId` ولا يسترجع `serial_number` المولّد في القاعدة.
3. مسار الإنشاء عبر `EntityManagerService::create()` يسجّل النشاط بـ`$entity->toArray()` **قبل** أي `fresh()` (`app/Services/EntityManagerService.php:28-32`)، فتظهر `formatted_serial_number` بقيمة `#` (أو `#00000` حسب القيمة) لأن `serial_number` لم يُقرأ بعد. مسار الوسائط في `MediaManagerService` ينجو لأنه ينادي `$entity->fresh(...)` (`MediaManagerService.php:48`).
4. `VideoFactory` لا يضع `serial_number` (`database/factories/VideoFactory.php:21-45`)، اعتماداً على القاعدة؛ والمصانع تعمل داخل `Model::unguarded` (`Factory.php:514-522`) فلا علاقة لها بـ`$fillable`.

---

## 3. تطور سطح الوراثة عبر 10 نسخ

| نسخة `Video` | `Entity` المرافق | ما يتغيّر في الموروث وتأثيره على `Video` |
|---|---|---|
| 1–2 (`fecf`, `433a`) | V01 | السمات الخمس موجودة، لكن `boot()` فيه `creating`/`updating` **معلّقتان**؛ لا `saving` فعّال ولا `getRouteKeyName` ولا `$appends`. الـslug يُمرَّر يدوياً. |
| 3–4 (`c5f6`, `9978`) | V03 | `booted()` + `saving` (توليد عند الفراغ فقط) + `getRouteKeyName = slug`. لا `$appends` بعد. |
| 5 (`3324`) | V04 | يظهر `$appends = ['type','formatted_serial_number']`، فيبدأ `Video` بإظهار `type` والرقم المنسّق في JSON. |
| 6 (`c697`) | V05 | لا تغيير في السطح الموروث ذي الأثر على `Video`؛ تعطيل عدّادات الإحصاءات داخلي في `Entity`. |
| 7 (`d517`) | V07 | لا تغيير في السطح الموروث؛ إضافة PHPDoc فقط. |
| 8 (`18a9`) | V09 | يظهر `nodes()` + `children()` alias + `deleting` cascade إلى `ContentNode`. `$appends` لا يزال ثنائياً. |
| 9 (`2e96`) | V10 | `$appends` يصبح رباعياً: `cover_url` + `file_url` مع accessorsهما. |
| 10 (`7061`) | V11 | `saving` يعيد التوليد عند `isDirty('title')` ويضمن التفرّد؛ `$appends` رباعي؛ `nodes/children/deleting` قائمة. |

**الأدلة:**

1. `docs/كشف-Entity-المجرد/versions.json` → `change_summary` لكل نسخة (V01 «hooks الـslug معلّقة»، V03 «boot()→booted()»، V04 «$appends»، V09 «nodes/children/deleting»، V10 «cover_url/file_url»، V11 «إعادة `isDirty` + تفرّد»).
2. النسخ الحرفية: `docs/كشف-Entity-المجرد/النسخ/597eb299….php:26-31` (boot + hooks معلّقة)، `a669731c….php:26-32` (saving بالفراغ فقط)، `e45a828b….php:46` (appends ثنائي)، `1f191704….php:49,61,69` (deleting/nodes/children)، `4c1d893d….php:85` (appends رباعي)، `0ad16f62….php:43-60` (isDirty + حلقة التفرّد).
3. جدول المطابقة في §1 يثبت أن كل `Video` blob عاش مع نسخة `Entity` محددة، فلا يمكن نسبة سلوك إلى `Entity` لم يكن قائماً في تلك اللحظة.
4. `Entity.php:31` اليوم = V11، وهو ما يفسّر أن سلوك `Video` الحالي (slug عند التغيير، تفرّده، `cover_url`/`file_url`، حذف `ContentNode` معه) **لا يعود إلى كود في `Video`**.

> **نتيجة عملية:** أي نسخة مثالية لـ`Video` **لا تعيد كتابة** هذه الأعضاء: الـslug، والـUUID، والرقم التسلسلي، و`nodes/children`، والكاش، و`cover_url/file_url`، وأي علاقة من السمات.

---

## 4. خصوصيات `Video` (ما لا يجوز نسبته إلى `Entity`)

### 4.1 السمات المحلية: صفر الآن، و`HybridRelations` في 3 نسخ

| النسخة | السمة المحلية | السطر |
|---|---|---|
| `3324a9d1` (2026-01-12) | `MongoDB\Laravel\Eloquent\HybridRelations` | 5 (import) و9 (`use`) |
| `c6979e83` (2026-01-12) | نفسها | 5 و21 |
| `d51763d8` (2026-01-13) | نفسها | 5 و21 |
| بقية 7 نسخ | **لا شيء** | — |

**ما يعنيه ذلك:**

1. `HybridRelations` سمة MongoDB تربط نماذج SQL بعلاقات MongoDB. وجودها ارتبط حصراً بـ`children()` → `VideoSegment` في النسخ الثلاث نفسها (`3324a9d1:27-30`، `c6979e83:39-42`، `d51763d8:40-43`).
2. حذفها في `18a964ad` (2026-09-30، `ddf00112`، «link core entities to ContentNode») تزامن مع حذف `children()` والانتقال إلى `nodes()` الموروثة من `Entity` V09.
3. غيابها اليوم يعني أن `Video` **نموذج SQL/PostgreSQL خالص**: لا مسار علاقة إلى MongoDB، ولا `VideoSegment`.
4. **ليست 10/10:** `grep -l 'HybridRelations'` على الـ10 يعيد 3 ملفات فقط. النسخة الحالية (`7061f47c`) بلا أي `use` محلي.

**الأدلة:** (1) الجدول أعلاه مع أرقام الأسطر. (2) `grep -n '^use ' docs/كشف-Video/النسخ/18a964ad….php` = **0** بعد `namespace`. (3) `docs/كشف-Video/versions.json` → `answers.local_traits` = `["MongoDB\\Laravel\\Eloquent\\HybridRelations (3 نسخ؛ أُزيل في 18a964ad)"]`. (4) لا `HasPolymorphicRelations` محلياً في أي نسخة: `grep -l` = 0.

### 4.2 `versions()`/`authors()`: محليتان 28 دقيقة ثم انتقلتا إلى السمة

| المحطة | الدليل |
|---|---|
| `c5f6cfc5` (2025-12-28 19:50:36) تعلنهما محلياً | `versions()` س24-27 `morphMany(Version::class,'versionable')`؛ `authors()` س32-35 `morphToMany(Author::class,'authorable')` |
| `997815ad` (2025-12-28 20:18:46) تحذفهما | الملف 22 سطراً؛ لا `function versions/authors`؛ السطور 20–21 فراغ |
| سمة `Entity` في commit `33a791e9` (blob `b00ddf26`) لا تحتويهما | `git cat-file -p b00ddf26…` → لا `versions`/`authors` |
| سمة `Entity` في commit `4b9a8873` (blob `604f067e`) تحتويهما | `versions()` س28، `authors()` س36 بنفس تعريفيهما |
| النسخة الحالية ترثهما | `HasPolymorphicRelations.php:27,35` |

**ما يعنيه ذلك:** النقل حدث بين commitي `33a791e9` و`4b9a8873` في اليوم نفسه (28 دقيقة بالضبط). إعادتهما محلياً في `Video` تعني **ازدواج تعريف** مع السمة الموروثة (PHP يفضّل طريقة الصنف الابن، فتختفي نسخة السمة بلا حاجة). **لا تُعادا.** الدليل على أنهما موروثتان فعلاً: `VideoController` يستخدم `authors` و`versions.publisher` (`VideoController.php:29`) والواجهة تقرأهما (`Index.vue:123,127-130`) — كل ذلك يعمل بلا تعريف محلي في `Video`.

**الأدلة:** (1) `git -C zaidd.git rev-parse 33a791e9:app/Traits/HasPolymorphicRelations.php` = `b00ddf26…`، و`4b9a8873:…` = `604f067e…`. (2) `git cat-file -p b00ddf26… | grep 'function versions\|function authors'` = **لا شيء**؛ و`604f067e…` = سطران 28 و36. (3) `النسخ/c5f6cfc5….php:24-35` مقابل `النسخ/997815ad….php` كامل (لا دوال). (4) `النسخ/d51763d8….php` و`النسخ/7061f47c….php` → `grep 'versions(\|authors('` = 0.

### 4.3 `children()`/`segments()`: كانت إلى `VideoSegment` (منقرض)، ولا تُعاد

| العلاقة | الظهور | التعريف | الاختفاء |
|---|---|---|---|
| `children()` | `3324a9d1` (2026-01-12) | `hasMany(VideoSegment::class, 'video_id', 'id')` (`3324:27-30`) | `18a964ad` (2026-09-30) |
| `segments()` | **لم تُعلن قط (0/10)** | — | — |

**ما يعنيه ذلك:**

1. `VideoSegment` منقرض من الشجرة: لا `app/Models/VideoSegment.php`، ولا جدول SQL. الباقي إشارة مجموعة MongoDB (`database/seeders/MongoIndexSeeder.php:33`: `video_segments->createIndex`) واسم دالة seeder (`SeedRealisticData.php:138` تنشئ عبر `nodes()` لا عبر النموذج). إعادة `children()` إلى `VideoSegment` تعيد علاقة إلى صنف غير موجود.
2. `children()` الحالية **ليست** علاقة مقاطع؛ هي alias في `Entity` إلى `nodes()` (`Entity.php:82-85`). أي مستهلك قديم يتوقع `VideoSegment` من `$video->children` سيحصل على `ContentNode` أو مجموعة فارغة — تغيّر دلالي صامت.
3. `segments()` لم تكن موجودة أصلاً، فلا يوجد ما يُستعاد. وأي `segments()` جديدة ستكون تكراراً لـ`nodes()`.
4. التعارض كان سيبدأ لو بقيت `children()` المحلية مع V09+ حيث أضاف `Entity` alias بنفس الاسم؛ ولم يحدث لأن `Video` أزالها في اللحظة نفسها التي أضاف فيها `Entity` الـalias.
5. **لا مستهلك حالي** لـ`$video->children()` في `app/` أو `database/` أو واجهة `Videos` (`grep -rn 'children('` = 0)، فالتغيّر كامن لا فعّال.

**الأدلة:** (1) `النسخ/3324a9d1….php:27-30`، `c6979e83….php:39-42`، `d51763d8….php:40-43` (التعريف إلى `VideoSegment`). (2) `النسخ/18a964ad….php` كامل → لا `children` ولا `VideoSegment`؛ و`grep -l 'VideoSegment'` على الـ10 = 3 ملفات فقط. (3) `grep -l 'function segments'` على الـ10 = **0**. (4) `ls app/Models | grep -i Video` = `Video.php` فقط.

### 4.4 `audio_id`/`audio()`: غائبان تماماً عن `Video`، والعمود وحده موجود

| الادعاء | الدليل |
|---|---|
| `audio_id` غير موجود في أي نسخة من `Video` | `grep -l 'audio_id'` على 10 blobs = **0** |
| `audio()` / `belongsTo(Audio…)` غير موجودة | `grep -l 'audio(\|Audio'` على 10 blobs = **0** (لا تظهر `Audio` حتى داخل `audio_codec`) |
| العمود موجود في القاعدة فقط | `database/migrations/2026_01_01_000023_create_videos_table.php:65`: `foreignUuid('audio_id')->nullable()->constrained('audios')->nullOnDelete()`؛ وفهرس `:87` |
| لا مستهلك في التطبيق | `grep -rn 'audio_id' app/ database/factories/ database/seeders/` = لا شيء يخص `Video` (الوحيد `app/Models/ContentNode.php:66` لجدول آخر) |

**ما أثره على «التبعية»؟**

1. **التبعية غير معلنة في الكود:** `Video` لا يملك `belongsTo(Audio)`، ولا `audio_id` في `$fillable`، ولا `$video->audio`. العلاقة الأب موجودة كمفتاح أجنبي في القاعدة (`nullOnDelete`) وفهرس (`:87`) فقط.
2. **لا يمكن ربط فيديو بصوت عبر مسار التطبيق:** `EntityManagerService::create()/update()` تعبئة جماعية (`EntityManagerService.php:28,45`)، و`audio_id` غير قابل للتعبئة → يُهمَل بصمت. `MediaManagerService::prepareEntityData()` لا يمرّر `audio_id` أصلاً (`MediaManagerService.php:82-125`). الربط الوحيد الممكن اليوم هو إسناد مباشر `$video->audio_id = …` أو SQL.
3. **مصدران متوازيان للأبوة:** «الأب» الفعلي في الشجرة صار `ContentNode` عبر `nodes()` الموروثة (`Entity.php:74-77`)؛ و`audio_id` مسار أب ثانٍ غير مستخدم. أي نموذج ذهني يبني التسلسل على `audio_id` سيخالف البيانات الفعلية.
4. **الحذف لا يتأثر:** `nullOnDelete` يعني حذف `Audio` يُفرّغ الرابط ولا يحذف `Video`؛ و`deleting` الموروث يعمل على `ContentNode` فقط (`Entity.php:62-68`) ولا يمسّ `audio_id`.
5. **الاتجاه المعاكس** (`Audio::videos()`) ملك V4؛ لا يُضاف `audio()` إلى `Video` بلا سابقة تاريخية (0/10).

**الأدلة:** (1) `versions.json` → `answers.audio_id` = «غير موجود في أي نسخة (0/10)»، و`answers.audio_relation` = «غير موجودة في أي نسخة». (2) فحص نصي على الـ10: `audio_id`, `audio(`, `Audio` كلها **NONE**. (3) `النسخ/7061f47c….php:31` → `'audio_codec'` فقط، وهو عمود ترميز لا علاقة. (4) `migration:65,87` للعمود والفهرس.

### 4.5 `$fillable` الحالي: 14 مدخلاً، 13 عموداً

| المفتاح | عمود في `videos`؟ | الدليل |
|---|---|---|
| `title`, `code`, `slug`, `status` | نعم | `migration:21,24,23,25` |
| `duration_ms` | نعم | `migration:39` |
| `duration` | **لا** — واجهة توافق فقط | لا عمود؛ يُترجم إلى `duration_ms` (`Video.php:47-50`) |
| `format`, `video_codec`, `audio_codec` | نعم | `migration:44,45,46` |
| `description`, `cover_path`, `file_path` | نعم | `migration:69,55,54` |
| `created_at`, `updated_at` | نعم | `migration:80-81` |

العدّ: 14 مدخلاً، 14 مفتاحاً فريداً (لا تكرار)، **13 منها لها عمود**. لا عمود `duration`.

**أثر حذف `duration` من `$fillable`:**

- `duration` ليس عموداً؛ هو واجهة توافق ثوانٍ→مللي ثانية عبر `setDurationAttribute` (`Video.php:42-50`).
- `EntityManagerService::create()` ينادي `create($data)` (`EntityManagerService.php:28`)، و`update()` ينادي `update($data)` (`:45`)؛ كلاهما تعبئة جماعية.
- `MediaManagerService::prepareEntityData()` يضع `$entityData['duration'] = $data['duration']` لكل نوع يدعم المدة (`MediaManagerService.php:120-121`)، و`EntityType::VIDEO` يدعمها (`app/Enums/EntityType.php:40-43`).
- حذف `duration` من `$fillable` يجعل هذا المفتاح **مُهمَلاً بصمت** (Laravel يفلتر غير القابل للتعبئة بـ`fillableFromArray`، `GuardsAttributes.php:272-279`)، فتُفقد المدة عند الإنشاء/التحديث من مسار الوسائط، وتبقى `duration_ms` على `0` (القيمة الافتراضية في `migration:39`).
- الإسناد المباشر `$video->duration = 90` يبقى يعمل لأن الـmutator لا يمرّ بـ`fillable`؛ و`$video->update(['duration'=>90])` يعمل أيضاً لأنه يمرّ بـ`fill`.
- **الخلاصة:** لا تُحذف `duration` من `$fillable` ما دام الـmutator و`MediaManagerService` قائمين. إن أُريد تنظيفها، يُستبدل بها `duration_ms` في الخدمة أولاً.

**ملاحظة `duration` بلا عمود:** أي استعلامات على مستوى Query Builder مثل `Video::where('duration', '>', 60)` أو `Video::query()->update(['duration'=>…])` ستنتج SQL على عمود غير موجود. الـmutator يحمي `Model::fill()` فقط، لا `Query\Builder`.

**ملاحظة المصانع:** `VideoFactory` تعمل داخل `Model::unguarded` (`Factory.php:514-522`) وتكتب حقولاً غير قابلة للتعبئة (`content_type`, `speaker`, `resolution`, `bitrate`, `file_size_bytes` … `VideoFactory.php:21-45`). لذلك نجاح البذور **لا يثبت** أن هذه الحقول قابلة للتعبئة عبر التطبيق.

**الأدلة:** (1) `Video.php:22-37` (14 مدخلاً) و`php -r` عدّ = `raw=14 unique=14`. (2) `migration:39` للعمود `duration_ms` وغياب أي عمود `duration`. (3) `MediaManagerService.php:120-121` + `EntityManagerService.php:28,45`. (4) `GuardsAttributes.php:272-279` (الفلترة الصامتة؛ لا `preventSilentlyDiscardingAttributes` في المشروع: `grep` على `app/` = 0).

### 4.6 `thumbnail_path` و`audio_id`: عمودان غير قابلين للتعبئة

| العمود | في القاعدة | في `$fillable` | أي مستهلك/كاتب في `app/` |
|---|---|---|---|
| `thumbnail_path` | `migration:56` | **لا** | **لا شيء** (`grep` = 0) |
| `audio_id` | `migration:65` | **لا** | **لا شيء يخص `Video`** |

**ما يعنيه ذلك:**

1. `thumbnail_path` عمود ميت من منظور Eloquent: لا يُعبّأ جماعياً، ولا accessor له في `Entity` (لا `thumbnail_url`)، ولا كاتب في `app/` أو المصانع أو البذور. الصورة المصغّرة إن وُجدت تأتي من خارج التطبيق (SQL/مهمة خارجية).
2. `audio_id` عمود أب بلا علاقة ولا تعبئة (§4.4)؛ أي أن «التبعية على `Audio`» في `docs/كشف-Video/README.md:7-8` **عقد قاعدة بيانات فقط**، لا عقد نموذج.
3. إضافتهما إلى `$fillable` بلا علاقة/accessor مقابل لا يحل شيئاً: `audio_id` يحتاج `belongsTo` (ممنوع بلا سابقة)، و`thumbnail_path` يحتاج قرار عرض (V5/V7).
4. أي محاولة لتمريرهما عبر `create/update` تفشل **بصمت** (لا استثناء)، وهي أسوأ من الفشل الصريح.

**الأدلة:** (1) `migration:56,65` (وجود العمودين). (2) `Video.php:22-37` (غيابهما عن القائمة). (3) `grep -rn 'thumbnail_path' app/ database/ --include=*.php` = **0**، و`grep -rn 'audio_id' app/ database/` لا يعيد شيئاً يخص `videos` (الوحيد `ContentNode.php:66`). (4) `Entity.php:110-136` — لا accessor للصورة المصغّرة.

---

## 5. المخاطر الموروثة (مرتبة بالأثر)

| # | الخطر | السلسلة | الأثر | الدليل |
|---|---|---|---|---|
| 1 | **تفرّد الـslug يصطدم بالمحذوف ناعماً** | `Entity::saving` → `static::query()->where('slug',…)` يعمل تحت global scope الخاص بـ`SoftDeletes`، و`videos.slug` فريد على كل الصفوف | إعادة استخدام slug فيديو محذوف تُنتج `INSERT` ينتهك الفهرس الفريد → استثناء قاعدة بيانات عند إنشاء فيديو بعنوان مطابق | `Entity.php:50-56`؛ `SoftDeletingScope.php:20`؛ `migration:23` |
| 2 | **`$fillable` المعاد تعريفه يُسقط حقول المخطط بصمت** | `EntityManagerService::create/update` تعبئة جماعية، و`MediaManagerService::prepareEntityData` يمرّر 6 حقول فقط | كل عمود خارج الـ14 (`content_type`, `speaker`, `resolution`, `bitrate`, `thumbnail_path`, `audio_id`, `season_number` …) لا يمكن ضبطه من التطبيق، وأي مفتاح يضيفه `Entity` مستقبلاً لا يصل | `Video.php:22-37`؛ `EntityManagerService.php:28,45`؛ `MediaManagerService.php:82-125`؛ `GuardsAttributes.php:272-279` |
| 3 | **`duration` افتراضي في قائمة التعبئة** | `duration` بلا عمود + `setDurationAttribute` | حذفه من `$fillable` يفقد المدة بصمت عبر الخدمة (تبقى `duration_ms=0`)؛ واستخدامه في Query Builder ينتج خطأ عمود | `Video.php:42-50`؛ `MediaManagerService.php:120-121`؛ `migration:39` |
| 4 | **دوال الكاش تنادي `reviews()` غير المعرّفة** | `getCachedWithRelations`/`getCachedStats` | `BadMethodCallException` عند أول استدعاء لـ`Video` | `Entity.php:155,171`؛ `grep 'function reviews' app/` = 0 |
| 5 | **`children()` غيّرت دلالتها** | `Video::children()` (مقاطع) → `Entity::children()` (عقد) | أي مستهلك قديم يتوقع `VideoSegment` يحصل على `ContentNode`/فراغ بلا خطأ صريح (لا مستهلك حالي) | `d51763d8:40-43` مقابل `Entity.php:82-85` |
| 6 | **`deleting` لا يمسّ تراث MongoDB** | `Entity::deleting` → `nodes()->delete()`/`forceDelete()` | حذف `Video` يترك مستندات `video_segments` يتيمة في Mongo (لا نموذج لها) | `Entity.php:62-68`؛ `MongoIndexSeeder.php:33` |
| 7 | **`serial_number` غير مُحمَّل بعد الإنشاء** | `HasUuids` يجعل `getIncrementing=false`، والعمود autoIncrement في القاعدة | `formatted_serial_number` = `#` (مع deprecation في PHP 8.4 بسبب `str_pad(null,…)`) قبل `fresh()`؛ سجلّ النشاط في `EntityManagerService` يلتقط هذه القيمة | `Entity.php:105-108`؛ `HasUniqueStringIds.php:86-93`؛ `EntityManagerService.php:28-32`؛ `MediaManagerService.php:48` |
| 8 | **`$appends` الرباعية تُحسب في كل تسلسل** | `Entity.php:98` + accessors `Storage::disk('media')` | كل `toArray()` لـ`Video` (قوائم/سجلّات) ينفّذ حلّ رابط لـ`cover_path`/`file_path`، بينما الواجهة تقرأ `cover_path` الخام بـ`/storage/` | `Entity.php:110-136`؛ `resources/js/Pages/Videos/Show.vue:62-63` |
| 9 | **عرض الرقم التسلسلي مزدوج `#`** | accessor يعيد `#00001` والواجهة تضيف `#` | `##00001` في صفحة العرض | `Entity.php:107`؛ `resources/js/Pages/Videos/Show.vue:102` |

---

## 6. ما لم يُحسم (حدود V2)

1. هل `content_nodes` تحمل صفوف `video` فعلاً في قاعدة البيانات؟ مخطط/بيانات V3، ولم يُفحص.
2. هل `video_segments` ما زال مجموعة MongoDB حيّة بعد حذف النموذج؟ V3/V6.
3. هل `reviews()` معرّفة ديناميكياً عبر `__call`/mixin في `Entity` أو في وارث آخر؟ البحث النصي يقول لا، ولم يُنفَّذ اختبار تشغيل.
4. هل تفرّد الـslug مفروض كذلك على مستوى `SlugHelper` قبل الحلقة؟ الحلقة تغطي التطبيق، وفهرس `unique` يغطي القاعدة، لكنهما لا يتفقان على الصفوف المحذوفة ناعماً.
5. هل `videos.audio_id` يُستخدم في استعلامات مباشرة أو في `Audio::videos()`؟ V4/V5.
6. هل يمكن الاعتماد على `serial_number` بعد `Video::create` في مسارات غير `MediaManagerService`؟ يحتاج اختبار تشغيل (خارج نطاق V2).

---

## 7. فهرس الأدلة

| المرجع | الاستخدام |
|---|---|
| `app/Models/Entity.php:31,37,39,41-69,74-77,82-85,90-93,98-136,138-178` | العقد الموروث الحالي |
| `app/Models/Video.php:18,20,22-37,42-50` | الوراثة، `$table`، `$fillable`، mutator المدة |
| `app/Traits/HasPolymorphicRelations.php:27,35,43,51,56,61,66,74,84,94,100,111,255` | العلاقات الـ12 والدوال الـ13 |
| `app/Traits/HasCommonScopes.php:7,12,17` | الـscopes الثلاثة |
| `docs/كشف-Video/النسخ/<blob>.php` | 10 نسخ `Video` حرفية |
| `docs/كشف-Entity-المجرد/النسخ/<blob>.php` | 11 نسخة `Entity` حرفية |
| `docs/كشف-Video/versions.json` | 10 blob، التواريخ، الـcommits، `answers` |
| `docs/كشف-Entity-المجرد/versions.json` | نسخ `Entity` وتواريخها وتغيّراتها |
| `database/migrations/2026_01_01_000023_create_videos_table.php:18,19,21,23,24,25,39,44,45,46,54,55,56,65,69,80,81,87` | أعمدة `videos` وفهارسها |
| `app/Providers/AppServiceProvider.php:168` | `morphMap: video` |
| `app/Services/EntityManagerService.php:28-32,45` | التعبئة الجماعية وسجل النشاط |
| `app/Services/MediaManagerService.php:48,82-125` | تمرير `duration` وحدود `prepareEntityData` |
| `app/Enums/EntityType.php:40-43` | `VIDEO` يدعم المدة |
| `database/factories/VideoFactory.php:21-45` | المصنع يتجاوز `$fillable` |
| `vendor/.../GuardsAttributes.php:42-45,272-279` | `$fillable` لا يُدمج والفلترة الصامتة |
| `vendor/.../HasAttributes.php:1643-1649` | `$dates` عديم الأثر |
| `vendor/.../HasUuids.php:16-18` | UUIDv7 |
| `vendor/.../HasUniqueStringIds.php:39-42,54-65,72-93` | `uniqueIds`، المفتاح string، `getIncrementing=false` |
| `vendor/.../SoftDeletingScope.php:20,41-47` | global scope و`onDelete` (حذف ناعم جماعي) |
| `vendor/.../Factories/Factory.php:514-522` | المصانع تتجاوز `$fillable` |

# تقرير الوكيل V2 — الموروث من `Entity` إلى `Video`

> **النطاق:** `app/Models/Entity.php` + سماته الخمس، بمقدار ما تؤثر على `Video` فقط.
> لم يُكشف `Entity` ككشف مستقل، ولم يُحلَّل `Book`/`Manuscript`/`Audio`/`ContentNode`/`VideoSegment`، ولم يُعدَّل أي ملف.
> **التسليمات:** `docs/كشف-Video/inherited.md` (378 سطراً، sha256 `e054df4327d2627dfa776024747c09a24054a50f6b2ec18727336e6f9abb16ec`) وهذا التقرير.

---

## 0. الملخص التنفيذي

| البند | النتيجة | الدليل |
|---|---|---|
| `Video extends Entity` | **10/10 blob** | §1 |
| إجمالي الموروث الفعّال | **46** = 18 مباشراً + 28 عبر السمات | `inherited.md` §0 |
| السمات الموروثة | **5** | `app/Models/Entity.php:31` |
| hooks داخل `booted()` | **2** (`saving`, `deleting`) | `Entity.php:43,62` |
| `versions()`/`authors()` محليتان | **28 دقيقة** ثم إلى السمة | §3.2 |
| `children()` → `VideoSegment` | 3 نسخ، ثم حُذفت؛ `segments()` = 0/10 | §3.3 |
| `audio_id`/`audio()` في `Video` | **0/10**؛ العمود فقط في القاعدة | §3.4 |
| `$fillable` | 14 مدخلاً / 13 عموداً؛ `duration` وهمي | §3.5 |
| `thumbnail_path`/`audio_id` | عمودان غير قابلين للتعبئة ولا كاتب لهما | §3.6 |
| السمات المحلية في `Video` اليوم | **صفر**؛ `HybridRelations` في 3 نسخ تاريخية | §3.1 |

---

## 1. إثبات الوراثة (10/10)

| # | blob `Video` | commit | سطر الصنف | `Entity` المرافق |
|---|---|---|---|---|
| 1 | `fecf461e931f` | `4434edff` | 5 | V01 `597eb2993a31` |
| 2 | `433a234e5c2d` | `d3117441` | 5 | V01 |
| 3 | `c5f6cfc5a26c` | `33a791e9` | 5 | V03 `a669731ce7f8` |
| 4 | `997815ada152` | `4b9a8873` | 5 | V03 |
| 5 | `3324a9d1b0c0` | `c6202754` | 7 | V04 `e45a828b145b` |
| 6 | `c6979e83b19c` | `6d387f5d` | 19 | V05 `622f0d369324` |
| 7 | `d51763d8792e` | `4ff4f851` | 19 | V07 `730ca9bf2688` |
| 8 | `18a964ad7585` | `ddf00112` | 18 | V09 `1f191704e335` |
| 9 | `2e96f0e27510` | `91af14fa` | 18 | V10 `4c1d893d4911` |
| 10 | `7061f47ca38c` | `651b24e2` | 18 | V11 `0ad16f6200d8` |

**الأدلة:**

1. `grep -n '^class Video extends Entity' docs/كشف-Video/النسخ/*.php` = 10 نتائج بأرقام الأسطر أعلاه؛ `grep -L` = صفر ملفات مخالفة.
2. لكل commit: `git rev-parse <commit>:app/Models/Video.php` أعاد الـblob المذكور، و`git rev-parse <commit>:app/Models/Entity.php` أعاد نسخة `Entity` المذكورة (10/10) — الأب موجود في كل لحظة.
3. `sha256(app/Models/Video.php)` = `cef8366bd52f…` = sha256 `7061f47c` في `versions.json`؛ `php -l` ينجح.
4. لا مسار بديل: `versions.json → answers.alternate_path` ينص على المسار الوحيد `app/Models/Video.php`.

---

## 2. جدول «الموروث — لا يُنسخ»

### 2.1 المباشر (18)

| العضو | القيمة/السلوك | التعريف |
|---|---|---|
| السمات الخمس | `HasFactory`, `SoftDeletes`, `HasPolymorphicRelations`, `HasCommonScopes`, `HasUuids` | `Entity.php:31` |
| `booted()` | يسجّل `saving` + `deleting` على الصنف الفعلي عبر `static::` | `Entity.php:41-69` |
| `nodes()` | `morphMany(ContentNode,'entity')->orderBy('order')` | `Entity.php:74-77` |
| `children()` | `return $this->nodes();` (alias) | `Entity.php:82-85` |
| `getRouteKeyName()` | `'slug'` | `Entity.php:90-93` |
| `getTypeAttribute()` | `class_basename($this)` | `Entity.php:100-103` |
| `getFormattedSerialNumberAttribute()` | `'#'.str_pad($serial_number,5,'0',STR_PAD_LEFT)` | `Entity.php:105-108` |
| `getCoverUrlAttribute()` | `cover_path` → null/http(s)/`Storage::disk('media')` | `Entity.php:110-122` |
| `getFileUrlAttribute()` | `file_path` بالمنطق نفسه | `Entity.php:124-136` |
| `getCached()` | `entity.App\Models\Video.{id}` / ساعة | `Entity.php:138-145` |
| `getCachedWithRelations()` | `entity.video.{key}.with_relations` / ساعة | `Entity.php:150-157` |
| `getCachedStats()` | `entity.video.{key}.stats` / 30 دقيقة | `Entity.php:162-178` |
| `$dates` | `['deleted_at']` (عديم الأثر في Laravel 12.74) | `Entity.php:39` |
| `$appends` | `['type','formatted_serial_number','cover_url','file_url']` | `Entity.php:98` |
| `$fillable` | `['title','slug']` — **معاد تعريفه** في `Video` | `Entity.php:37`؛ `Video.php:22` |
| عقد UUID | `id` = UUIDv7 string غير متزايد | `HasUuids.php:16-18`؛ `HasUniqueStringIds.php:39-42,72-93` |
| عقد `serial_number` | bigint autoIncrement في القاعدة، غير قابل للتعبئة | `migration:19` |
| `$table` | **ليس موروثاً**؛ `Video` يعلنه | `Video.php:20` |

### 2.2 عبر السمات (28)

12 علاقة (`versions`, `authors`, `bookers`, `activities`, `comments`, `notes`, `deletions`, `tags`, `categories`, `collections`, `series`, `contents`) + 13 دالة مساعدة + 3 scopes (`active`, `recent`, `popular`).

**الأدلة:**

1. `Entity.php:31` سطر `use` واحد يضم الخمس بهذا الترتيب.
2. فحص الـ10 blobs: `$appends`=0، `$dates`=0، `getRouteKeyName`=0، `function nodes`=0، `function booted`=0، `getCached`=0 — لا ازدواج.
3. `getFillable()` يعيد خاصية الكائن وحدها؛ لا دمج للأب (`GuardsAttributes.php:42-45,272-279`).
4. `getMorphClass()` يعيد `video` من `morphMap` (`AppServiceProvider.php:168`؛ `HasRelationships.php:1006-1012`).
5. `HasPolymorphicRelations.php:115` يضم `'Video' => Video::class`، و`VideoController.php:29`/`Index.vue:123,127-130` يستهلكان `authors`/`versions` فعلاً.

---

## 3. خصوصيات `Video` (الرد على أسئلة المشرف)

### 3.1 السمات المحلية: صفر الآن

| النسخة | السمة |
|---|---|
| `3324a9d1`, `c6979e83`, `d51763d8` | `MongoDB\Laravel\Eloquent\HybridRelations` |
| السبعة الأخرى | لا شيء |

**الأدلة:** (1) `grep -l HybridRelations` = 3 فقط. (2) `النسخ/3324a9d1….php:5,9`. (3) `النسخ/18a964ad….php` أوّل 5 أسطر بلا `use`. (4) `versions.json → answers.local_traits`. (5) `HasPolymorphicRelations` محلياً = 0/10.

### 3.2 `versions()`/`authors()`: 28 دقيقة ثم التريت

| المحطة | الدليل |
|---|---|
| `c5f6cfc5` 19:50:36 تعلنهما | `:24-27` morphMany، `:32-35` morphToMany |
| `997815ad` 20:18:46 تحذفهما | لا دوال؛ سطران فراغ |
| تريت `33a791e9` = `b00ddf26` لا يحتويهما | `cat-file` بلا نتائج |
| تريت `4b9a8873` = `604f067e` يحتويهما | س28 `versions()`، س36 `authors()` |
| اليوم موروثتان | `HasPolymorphicRelations.php:27,35` |

**الخلاصة:** لا تُعادا محلياً — إعادتهما ازدواج مع السمة. الفارق الزمني 28 دقيقة بالضبط.
**الأدلة:** blob التريت في commitين، `النسخ/c5f6cfc5…:24-35`، `VideoController.php:29`، `versions.json → answers.has_polymorphic_relations_local`.

### 3.3 `children()` → `VideoSegment` المنقرض

| العلاقة | الظهور | التعريف | الاختفاء |
|---|---|---|---|
| `children()` | `3324a9d1` (2026-01-12) | `hasMany(VideoSegment::class,'video_id','id')` (`:27-30`) | `18a964ad` (2026-09-30) |
| `segments()` | **0/10** | — | — |

**الخلاصة:** `children()` الحالية alias إلى `nodes()` (عقد ContentNode)، لا مقاطع. `VideoSegment` بلا صنف في `app/Models` وبلا جدول SQL؛ الباقي مجموعة Mongo (`MongoIndexSeeder.php:33`) واسم دالة seeder تنشئ عبر `nodes()` (`SeedRealisticData.php:138-149`). لا مستهلك حالي لـ`$video->children()` (`grep` = 0).
**الأدلة:** (1) `النسخ/3324a9d1…:27-30` و`c6979e83…:39-42` و`d51763d8…:40-43`. (2) `النسخ/18a964ad….php` كامل. (3) `grep -l 'function segments'` = 0. (4) `ls app/Models | grep -i Video` = `Video.php` فقط. (5) `Entity.php:82-85`.

### 3.4 `audio_id`/`audio()`: 0/10، والعمود فقط

| الادعاء | الدليل |
|---|---|
| `audio_id` في `Video` | 0/10 (`grep -l` = 0) |
| `audio()` / `belongsTo(Audio…)` | 0/10 (`audio(`/`Audio` = 0) |
| العمود | `migration:65` `foreignUuid('audio_id')->nullable()->constrained('audios')->nullOnDelete()`؛ فهرس `:87` |
| مستهلك/كاتب في التطبيق | لا شيء يخص `Video` (`ContentNode.php:66` لجدول آخر) |

**أثرها على «التبعية»:** التبعية عقد قاعدة بيانات فقط (FK + فهرس)، لا عقد نموذج. لا `$video->audio`، ولا `audio_id` قابل للتعبئة، و`MediaManagerService::prepareEntityData` لا يمرّره (`:82-125`) → الربط غير ممكن عبر مسار التطبيق. الأبوة الفعلية صارت `ContentNode` عبر `nodes()`؛ فـ`audio_id` مسار أب ثانٍ غير مستخدم. `nullOnDelete` يعني حذف `Audio` يفرّغ الرابط ولا يحذف `Video`.
**الأدلة:** (1) `versions.json → answers.audio_id/audio_relation`. (2) فحص نصي على الـ10 = NONE. (3) `النسخ/7061f47c…:31` = `audio_codec` فقط. (4) `migration:65,87`.

### 3.5 `duration` الوهمي: 14 مدخلاً / 13 عموداً

- `duration` ليس عموداً؛ واجهة توافق عبر `setDurationAttribute` → `duration_ms` (`Video.php:42-50`).
- `MediaManagerService.php:120-121` يمرّر `duration`، و`EntityType::VIDEO` يدعم المدة (`EntityType.php:40-43`)، و`EntityManagerService.php:28,45` تعبئة جماعية.
- **حذفه من `$fillable`:** يُهمَل بصمت (Laravel يفلتر بـ`fillableFromArray`، `GuardsAttributes.php:272-279`) → تفقد المدة وتبقى `duration_ms=0` (`migration:39`). الإسناد المباشر يبقى يعمل.
- استخدامه في Query Builder (`where/update`) = خطأ عمود غير موجود؛ الـmutator يحمي `fill` فقط.
- المصانع تتجاوز `$fillable` (`Factory.php:514-522`)، فنجاح `VideoFactory` (`:21-45`) لا يثبت قابلية التعبئة.

**الأدلة:** (1) `Video.php:22-37` والعدّ `raw=14 unique=14`. (2) `migration:39` ولا عمود `duration`. (3) `MediaManagerService.php:120-121`. (4) `GuardsAttributes.php:272-279` ولا `preventSilentlyDiscardingAttributes` في `app/`.

### 3.6 `thumbnail_path`/`audio_id`: عمودان غير قابلين للتعبئة

- `thumbnail_path` (`migration:56`): ليس في `$fillable`، ولا accessor (`Entity` لا يوفّر `thumbnail_url`)، ولا كاتب في `app/`/المصانع/البذور (`grep` = 0) → عمود ميت من منظور Eloquent.
- `audio_id` (`migration:65`): ليس في `$fillable` ولا علاقة → غير قابل للربط عبر `create/update` (فشل صامت).

**الأدلة:** (1) `migration:56,65`. (2) `Video.php:22-37` غيابهما. (3) `grep -rn thumbnail_path app/ database/ --include=*.php` = 0. (4) `Entity.php:110-136` لا accessor للصورة المصغّرة.

---

## 4. أهم المخاطر (9 في `inherited.md` §5)

| # | الخطر | الدليل |
|---|---|---|
| 1 | تفرّد slug في `saving` يتجاهل المحذوف ناعماً، بينما `videos.slug` UNIQUE → فشل `INSERT` عند إعادة استخدام slug فيديو محذوف | `Entity.php:50-56`؛ `SoftDeletingScope.php:20`؛ `migration:23` |
| 2 | `$fillable` المعاد تعريفه يُسقط حقول المخطط بصمت (content_type/speaker/resolution/bitrate/thumbnail_path/audio_id…) وأي مفتاح أب جديد لا يصل | `Video.php:22-37`؛ `EntityManagerService.php:28,45`؛ `MediaManagerService.php:82-125` |
| 3 | `duration` وهمي: حذفه يفقد المدة بصمت، واستخدامه في Query Builder خطأ عمود | `Video.php:42-50`؛ `MediaManagerService.php:120-121` |
| 4 | `getCachedWithRelations`/`getCachedStats` تنادي `reviews()` غير المعرّفة → استثناء | `Entity.php:155,171`؛ `grep 'function reviews' app/` = 0 |
| 5 | `children()` غيّرت دلالتها من `VideoSegment` إلى `ContentNode` | `d51763d8:40-43` مقابل `Entity.php:82-85` |
| 6 | `deleting` لا يمسّ `video_segments` في Mongo → يتامى | `Entity.php:62-68`؛ `MongoIndexSeeder.php:33` |
| 7 | `serial_number` غير مُحمَّل بعد `create` (getIncrementing=false) → `#` في سجل النشاط | `HasUniqueStringIds.php:86-93`؛ `EntityManagerService.php:28-32` |
| 8 | `$appends` تحسب روابط `media` في كل تسلسل بينما الواجهة تقرأ `cover_path` بـ`/storage/` | `Entity.php:110-136`؛ `Show.vue:62-63` |
| 9 | الرقم التسلسلي مزدوج `#` في صفحة العرض | `Entity.php:107`؛ `Show.vue:102` |

---

## 5. تسليمات للوكلاء

- **V1:** مطابقة 10/10 و`extends` مؤكدة؛ لا تعارض مع `versions.json`.
- **V3:** `serial_number` يُولَّد بالقاعدة لا بالنموذج (`migration:19`)، و`duration` بلا عمود (`duration_ms`)، و`thumbnail_path`/`audio_id` بلا كاتب.
- **V4:** `Video::audio()` غير موجودة (0/10)؛ العمود وحده، فلا تصدر `relations.csv` بعلاقة من `Video` إلى `Audio`.
- **V5:** مسار الإنشاء `EntityManagerService::create` + `MediaManagerService::prepareEntityData` يمرّر 6–7 حقول فقط؛ أي حقل آخر يُسقطه `$fillable` بصمت.
- **V6:** `children()` تغيّرت دلالتها، و`segments()` لم تُعلن قط.
- **V7:** لا يُنسخ أي عضو من `inherited.md` (46 عضواً)، ولا `duration` الوهمي، ولا `audio_id`/`thumbnail_path` بلا علاقة/accessor، ولا أي عضو من `VideoSegment`.

---

## 6. حدود V2

لم يُفحص: وجود صفوف `content_nodes` نوع `video` في القاعدة، حياة مجموعة `video_segments` في Mongo، تعريف `reviews()` ديناميكياً، استخدام `audio_id` في استعلامات مباشرة، وتحميل `serial_number` بعد `create` خارج مسار الوسائط. هذه لـV3/V4/V5/V6 أو تحتاج اختبار تشغيل.

---

## 7. ملفات الإنتاج

| الملف | المحتوى | الحالة |
|---|---|---|
| `docs/كشف-Video/inherited.md` | 378 سطراً؛ 8 أقسام؛ 46 عضواً موروثاً؛ 9 مخاطر | كتب (sha256 `e054df43…`) |
| `docs/كشف-Video/agents/V2/report.md` | هذا التقرير | كتب |

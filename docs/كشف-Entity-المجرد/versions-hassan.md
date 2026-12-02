# تاريخ نموذج `app/Models/Entity.php` — مستودع Hassan-Razhei/Entity

> **الوكيل R2** — استكشاف تاريخي مجرّد (read-only). لم يُعدَّل أي مستودع، ولم تُفتح ملفات Book / Manuscript / Audio / Video أو أي وارث، ولم تُستخدم الشبكة.
> المصدر: bare repo محلي `/home/z/Documents/0-project/.git-refs/entity/hassan.git` (14 مرجعاً: 9 فروع + 5 وسوم).

## 0. الخلاصة التنفيذية

- **المراجع:** 14 = 9 فروع + 5 وسوم. جميعها (14/14) تحتوي `app/Models/Entity.php` عند طرفها؛ لا مرجع بدون الملف.
- **النسخ الفريدة:** **9 blobs** مقابل 9 commits لمست المسار (تقابل 1:1، **لا تكرار**). `rev-list --all --objects -- <path>` أعطى 46 كائناً لأن المسار يمرّ عبر commits وtrees أيضاً، وليس 46 نسخة.
- **الأقدم:** `V1` = `597eb2993a31` — 2025-12-26 — commit `4434edff5abd` (Initial commit).
- **الأحدث:** `V9` = `1f191704e335` — 2026-09-30 — commit `ddf001126748`، وحصرياً على فرع **`EntityPostgre`**.
- **`EntityPostgre`:** الفرع الوحيد الذي يحمل V9؛ يضيف علاقة `nodes()` (morphMany إلى `ContentNode`) و`children()` alias وhook حذف متسلسل. أطراف بقية الفروع (master/TechEnhance/IndexedDB/Reader) تقف عند V8.
- **أبرز تحوّل وظيفي:** V1 كان الـslug مولّداً بكود **مُعلَّق**؛ V2 فعّله، وV3 أضاف fallback UUID، وV8 استبدل `Str::slug` بـ`SlugHelper::generate`. V4 أضاف `formatted_serial_number`، وV5–V7 كانت PHPDoc/تعطيل إحصاءات فقط.

## 1. المنهج والأدلة (قابلة لإعادة التنفيذ)

| # | الأمر | النتيجة المرصودة |
|---|---|---|
| د1 | `git for-each-ref --format='%(refname)\|%(objecttype)\|%(objectname)\|%(creatordate:iso-strict)'` | 14 مرجعاً: 9 `refs/heads` + 5 `refs/tags`؛ `v1.0.0` وسم annotated (`9c8e02ce`) والباقي lightweight. |
| د2 | `git cat-file -e <ref>:app/Models/Entity.php` لكل مرجع | 14/14 موجود. طرف `EntityPostgre` = commit `0506ca55`، والـblob = `1f191704`. |
| د3 | `git rev-list --all --objects -- app/Models/Entity.php` | 46 كائناً (commits + trees + blobs) — وليس 46 نسخة. |
| د4 | `git log --all --format='%H\|%cI\|%an\|%s' -- app/Models/Entity.php` | 9 commits فقط لمست الملف. |
| د5 | `git rev-parse <commit>:app/Models/Entity.php` لكل commit من الـ9 | 9 معرفات blob **فريدة**، بلا تكرار. |
| د6 | `git cat-file blob <blob>` + `sha256sum` + `wc -l` | LOC/bytes/sha256 لكل نسخة (الجدول أدناه). |
| د7 | `git diff --no-index` بين كل blob والذي يسبقه زمنياً | الفروق والـhunks الموثّقة في §3 وفي `blobs-hassan.json`. |
| د8 | `git for-each-ref --contains <commit>` + مقارنة blob طرف كل ref | المراجع الحاوية تاريخياً وrefs التي طرفها يحمل النسخة. |
| د9 | `git log --all --follow --diff-filter=AR --summary -- app/Models/Entity.php` | إضافة واحدة فقط في `4434edf`، **بلا rename أو delete**. |
| د10 | `git merge-base --is-ancestor` لكل زوج متتالٍ من الـ9 commits | نجح للجميع: السلسلة متصلة بالوراثة. |

> **تحقق مسبق:** وُجدت مخرجات R2 سابقة في `/tmp/opencode/entity-scope/agents/R2/` (9 ملفات blob + `all.diff` + JSON/MD). لم يُعتمد عليها؛ أُعيد اشتقاق كل شيء من الـbare repo أعلاه، وتطابقت الأعداد والبايتات والـsha256 والـLOC. الاختلاف الوحيد في التوثيق هو إضافة تفاصيل المراجع الحاوية وdiff stats في هذا التقرير.

## 2. جدول المراجع (14)

| # | المرجع | النوع | commit (مفكوك) | تاريخ الـcommit | يحتوي الملف | blob | النسخة عند الطرف |
|---|---|---|---|---|---|---|---|
| 1 | `refs/heads/BookContents` | فرع | `5693b5ca2f79` | 2026-01-24 | نعم | `730ca9bf2688` | V7 |
| 2 | `refs/heads/BookEditor` | فرع | `5693b5ca2f79` | 2026-01-24 | نعم | `730ca9bf2688` | V7 |
| 3 | `refs/heads/EntityPostgre` | فرع | `0506ca55532f` | 2026-10-02 | نعم | `1f191704e335` | V9 |
| 4 | `refs/heads/IndexedDB` | فرع | `2a497df1e200` | 2026-02-11 | نعم | `f39cd9d9d042` | V8 |
| 5 | `refs/heads/Reader` | فرع | `4ef1968d0814` | 2026-02-02 | نعم | `f39cd9d9d042` | V8 |
| 6 | `refs/heads/TechEnhance` | فرع | `609edf73ce5e` | 2026-04-05 | نعم | `f39cd9d9d042` | V8 |
| 7 | `refs/heads/editor` | فرع | `d5429c4a501b` | 2026-01-08 | نعم | `e45a828b145b` | V4 |
| 8 | `refs/heads/master` | فرع | `609edf73ce5e` | 2026-04-05 | نعم | `f39cd9d9d042` | V8 |
| 9 | `refs/heads/technologies` | فرع | `13317d67612b` | 2026-01-25 | نعم | `730ca9bf2688` | V7 |
| 10 | `refs/tags/Basics` | وسم lightweight | `686e7cae1cd9` | 2025-12-29 | نعم | `e45a828b145b` | V4 |
| 11 | `refs/tags/v1.0.0` | وسم annotated | `99296e9aee74` | 2025-12-26 | نعم | `597eb2993a31` | V1 |
| 12 | `refs/tags/v1.0.1` | وسم lightweight | `73fd6461daa0` | 2025-12-26 | نعم | `597eb2993a31` | V1 |
| 13 | `refs/tags/v1.0.2` | وسم lightweight | `99f74244e73a` | 2025-12-27 | نعم | `597eb2993a31` | V1 |
| 14 | `refs/tags/v1.0.3` | وسم lightweight | `fa85dec71301` | 2025-12-27 | نعم | `597eb2993a31` | V1 |

**ملاحظات المراجع:**

- عدد المراجع التي طرفها يحمل ملفاً: **14/14**؛ بدون ملف: **0**.
- `v1.0.0` وسم مُعلَّق (annotated): كائن الوسم `9c8e02ce3a1b…`، والـcommit المفكوك `99296e9aee74…`، وتاريخ الـtagger `2025-12-26T22:34:33+03:00` مقابل تاريخ الـcommit `2025-12-26T22:30:25+03:00`.
- الوسوم `v1.0.0`–`v1.0.3` كلها على V1؛ `Basics` على V4.
- `master` و`TechEnhance` على نفس الـcommit `609edf73`: كلاهما V8. `BookContents` و`BookEditor` على `5693b5ca`: V7.

## 3. تسلسل النسخ (9 blobs)

| النسخة | blob | LOC | bytes | sha256 (16) | أول ظهور (commit) | التاريخ | المراجع الحاوية للـcommit | refs طرفها = هذه النسخة |
|---|---|---|---|---|---|---|---|---|
| **V1** | `597eb2993a31` | 92 | 2796 | `525c663cc444afac` | `4434edff5a` | 2025-12-26 | 14 | v1.0.0, v1.0.1, v1.0.2, v1.0.3 |
| **V2** | `a5678fe0ab91` | 94 | 2765 | `b67ff2aee28e0bb4` | `fa2dd04db5` | 2025-12-27 | 10 | — |
| **V3** | `a669731ce7f8` | 92 | 2740 | `8f311c2d9b30121c` | `3f5feb2b63` | 2025-12-27 | 10 | — |
| **V4** | `e45a828b145b` | 99 | 2954 | `573e16cede1edaef` | `912a69283f` | 2025-12-28 | 10 | editor, Basics |
| **V5** | `622f0d369324` | 110 | 3332 | `1c8595bc14cebe6b` | `6d387f5d61` | 2026-01-12 | 8 | — |
| **V6** | `475ee36438ea` | 112 | 3425 | `516abed14ef20106` | `c2ed907a6e` | 2026-01-12 | 8 | — |
| **V7** | `730ca9bf2688` | 114 | 3493 | `05bd838da8218aaf` | `1603267be8` | 2026-01-12 | 8 | BookContents, BookEditor, technologies |
| **V8** | `f39cd9d9d042` | 114 | 3517 | `fb63d5641a23957b` | `1a0aefa0b8` | 2026-01-26 | 5 | IndexedDB, Reader, TechEnhance, master |
| **V9** | `1f191704e335` | 138 | 4222 | `65bb16d16f2c3b85` | `ddf0011267` | 2026-09-30 | 1 | EntityPostgre |

> **قراءة عمود «المراجع الحاوية»:** عدد المراجع التي يحتوي تاريخها على commit الظهور (أي أن النسخة مرّت في تاريخها). أما العمود الأخير فهو المراجع التي **طرفها الحالي** لا يزال على هذه النسخة. مثلاً V1 ظهر في 2025-12-26 وتحتويه 14 مرجعاً تاريخياً، لكن 4 وسوم فقط تقف عليه الآن (v1.0.0–v1.0.3).

## 4. تفصيل كل نسخة وdiffها عن السابقة

### V1 — `597eb2993a31cb02c2634ae731a11576d81b3fc6`

- **الحجم:** 2796 بايت / 92 سطراً / ترميز utf-8 / نهايات أسطر LF.
- **sha256 الكامل:** `525c663cc444afac6a8e61a9e7fe96ad75d193cbf2fb72c72f2071a5a19cebb3`.
- **أول ظهور:** commit `4434edff5abdf9225e409dcb59f201699fb7f884` — 2025-12-26T18:01:47+03:00 — المؤلف `ZaiddCloud <hsnm774330213@gmail.com>`.
- **رسالة الـcommit:** Initial commit.
- **المراجع الحاوية تاريخياً:** 14 — `BookContents`, `BookEditor`, `EntityPostgre`, `IndexedDB`, `Reader`, `TechEnhance`, `editor`, `master`, `technologies`, `Basics`, `v1.0.0`, `v1.0.1`, `v1.0.2`, `v1.0.3`.
- **مراجع طرفها هذه النسخة:** `refs/tags/v1.0.0`, `refs/tags/v1.0.1`, `refs/tags/v1.0.2`, `refs/tags/v1.0.3`.
- **طبيعة التغيير:** الإصدار الأول: إنشاء الملف في الـcommit الابتدائي.
- لا سابق؛ هذا الإصدار الابتدائي (ملف جديد `create mode 100644`).

### V2 — `a5678fe0ab911ed666dd041094e2181c537cc98f`

- **الحجم:** 2765 بايت / 94 سطراً / ترميز utf-8 / نهايات أسطر LF.
- **sha256 الكامل:** `b67ff2aee28e0bb45f83244e82c63133011292877c21ce1e40c2bd192fdfa171`.
- **أول ظهور:** commit `fa2dd04db5037f21d5dfa293209cd062843e10c2` — 2025-12-27T17:30:13+03:00 — المؤلف `ZaiddCloud <hsnm774330213@gmail.com>`.
- **رسالة الـcommit:** Implement slug-based routing for all entities and standardize factories for automatic slug generation.
- **المراجع الحاوية تاريخياً:** 10 — `BookContents`, `BookEditor`, `EntityPostgre`, `IndexedDB`, `Reader`, `TechEnhance`, `editor`, `master`, `technologies`, `Basics`.
- **مراجع طرفها هذه النسخة:** لا مرجع طرفه على هذه النسخة.
- **طبيعة التغيير:** تفعيل توليد الـslug عند الحفظ (saving) بدل الكود المُعلَّق، وإضافة getRouteKeyName() لإرجاع slug للتوجيه.
- **إحصاء الـdiff عن `597eb2993a31`:** +9 / −7 عبر 1 hunk(s).

```diff
diff --git a/597eb2993a31 b/a5678fe0ab91
--- a/597eb2993a31
+++ b/a5678fe0ab91
@@ -27,17 +27,19 @@ abstract class Entity extends Model
     {
         parent::boot();
 
-        /*static::creating(function ($entity) {
-            if (empty($entity->slug)) {
+        static::saving(function ($entity) {
+            if (empty($entity->slug) || $entity->isDirty('title')) {
                 $entity->slug = Str::slug($entity->title);
             }
         });
+    }
 
-        static::updating(function ($entity) {
-            if ($entity->isDirty('title')) {
-                $entity->slug = \Illuminate\Support\Str::slug($entity->title);
-            }
-        });*/
+    /**
+     * Use slug instead of UUID for routing.
+     */
+    public function getRouteKeyName(): string
+    {
+        return 'slug';
     }
 
     /**
```

### V3 — `a669731ce7f825538bd18d0e78da290f806cf1f4`

- **الحجم:** 2740 بايت / 92 سطراً / ترميز utf-8 / نهايات أسطر LF.
- **sha256 الكامل:** `8f311c2d9b30121c92829929d75848e173d54977a2452f7ad91ee9e85608a965`.
- **أول ظهور:** commit `3f5feb2b63c11e8e89b9f5b1879aa7a9079f2639` — 2025-12-27T18:15:22+03:00 — المؤلف `ZaiddCloud <hsnm774330213@gmail.com>`.
- **رسالة الـcommit:** Consolidate migrations, update admin credentials, and fix seeder/test issues.
- **المراجع الحاوية تاريخياً:** 10 — `BookContents`, `BookEditor`, `EntityPostgre`, `IndexedDB`, `Reader`, `TechEnhance`, `editor`, `master`, `technologies`, `Basics`.
- **مراجع طرفها هذه النسخة:** لا مرجع طرفه على هذه النسخة.
- **طبيعة التغيير:** تحويل boot() إلى booted()، وتوليد الـslug فقط عند فراغه مع fallback إلى UUID.
- **إحصاء الـdiff عن `a5678fe0ab91`:** +3 / −5 عبر 1 hunk(s).

```diff
diff --git a/a5678fe0ab91 b/a669731ce7f8
--- a/a5678fe0ab91
+++ b/a669731ce7f8
@@ -23,13 +23,11 @@ abstract class Entity extends Model
 
     protected $dates = ['deleted_at'];
 
-    protected static function boot()
+    protected static function booted()
     {
-        parent::boot();
-
         static::saving(function ($entity) {
-            if (empty($entity->slug) || $entity->isDirty('title')) {
-                $entity->slug = Str::slug($entity->title);
+            if (empty($entity->slug)) {
+                $entity->slug = Str::slug($entity->title) ?: Str::uuid()->toString();
             }
         });
     }
```

### V4 — `e45a828b145b0589c009c590a8a05b3cec946f80`

- **الحجم:** 2954 بايت / 99 سطراً / ترميز utf-8 / نهايات أسطر LF.
- **sha256 الكامل:** `573e16cede1edaef0cbdf6436a04bc9bf40012e9059c9b8a3568aacecd306045`.
- **أول ظهور:** commit `912a69283f9da9ac60fe082b2f6a7d41ff6800c4` — 2025-12-28T21:12:16+03:00 — المؤلف `ZaiddCloud <hsnm774330213@gmail.com>`.
- **رسالة الـcommit:** Implement auto-incrementing serial numbers for all entities.
- **المراجع الحاوية تاريخياً:** 10 — `BookContents`, `BookEditor`, `EntityPostgre`, `IndexedDB`, `Reader`, `TechEnhance`, `editor`, `master`, `technologies`, `Basics`.
- **مراجع طرفها هذه النسخة:** `refs/heads/editor`, `refs/tags/Basics`.
- **طبيعة التغيير:** إضافة $appends = ['type','formatted_serial_number'] والـaccessor getFormattedSerialNumberAttribute() بخمس خانات.
- **إحصاء الـdiff عن `a669731ce7f8`:** +7 / −0 عبر 1 hunk(s).

```diff
diff --git a/a669731ce7f8 b/e45a828b145b
--- a/a669731ce7f8
+++ b/e45a828b145b
@@ -43,11 +43,18 @@ abstract class Entity extends Model
     /**
      * الخصائص المشتركة
      */
+    protected $appends = ['type', 'formatted_serial_number'];
+
     public function getTypeAttribute(): string
     {
         return class_basename($this);
     }
 
+    public function getFormattedSerialNumberAttribute(): string
+    {
+        return '#' . str_pad($this->serial_number, 5, '0', STR_PAD_LEFT);
+    }
+
     public static function getCached($id)
     {
         $cacheKey = "entity." . static::class . ".{$id}";
```

### V5 — `622f0d369324acaab636afaac0717a739baddec6`

- **الحجم:** 3332 بايت / 110 سطراً / ترميز utf-8 / نهايات أسطر LF.
- **sha256 الكامل:** `1c8595bc14cebe6b605f8ed74b520b2714a18c605daa8e1bfac0f6918d1327a0`.
- **أول ظهور:** commit `6d387f5d61c3990ed984fb55a223b64808c173d9` — 2026-01-12T17:02:26+03:00 — المؤلف `ZaiddCloud <hsnm774330213@gmail.com>`.
- **رسالة الـcommit:** Refactor: Core Services Standardization and Model Cleanup.
- **المراجع الحاوية تاريخياً:** 8 — `BookContents`, `BookEditor`, `EntityPostgre`, `IndexedDB`, `Reader`, `TechEnhance`, `master`, `technologies`.
- **مراجع طرفها هذه النسخة:** لا مرجع طرفه على هذه النسخة.
- **طبيعة التغيير:** إضافة كتلة PHPDoc للخصائص، وتعطيل (تعليق) عدّ views/favourites ومتوسط التقييم داخل getCachedStats().
- **إحصاء الـdiff عن `e45a828b145b`:** +14 / −3 عبر 2 hunk(s).

```diff
diff --git a/e45a828b145b b/622f0d369324
--- a/e45a828b145b
+++ b/622f0d369324
@@ -11,6 +11,17 @@ use Illuminate\Support\Facades\Cache;
 use Illuminate\Support\Str;
 use App\Traits\HasPolymorphicRelations;
 
+/**
+ * @property string $id
+ * @property string $title
+ * @property string $slug
+ * @property int $serial_number
+ * @property \Illuminate\Support\Carbon|null $created_at
+ * @property \Illuminate\Support\Carbon|null $updated_at
+ * @property \Illuminate\Support\Carbon|null $deleted_at
+ * @property-read string $type
+ * @property-read string $formatted_serial_number
+ */
 abstract class Entity extends Model
 {
     use HasFactory, SoftDeletes, HasPolymorphicRelations, HasCommonScopes, HasUuids;
@@ -85,11 +96,11 @@ abstract class Entity extends Model
 
         return Cache::remember($cacheKey, now()->addMinutes(30), function () {
             return [
-                'views_count' => $this->views()->count(),
-                'favourites_count' => $this->favourites()->count(),
+                // 'views_count' => $this->views()->count(),
+                // 'favourites_count' => $this->favourites()->count(),
                 'comments_count' => $this->comments()->count(),
                 'reviews_count' => $this->reviews()->count(),
-                'average_rating' => $this->reviews()->avg('rating') ?? 0,
+                // 'average_rating' => $this->reviews()->avg('rating') ?? 0,
                 'tags_count' => $this->tags()->count(),
                 'categories_count' => $this->categories()->count(),
                 'last_activity' => $this->activities()->latest()->first()?->created_at,
```

### V6 — `475ee36438ea3a795ea48d45fa5cf39188cc73cb`

- **الحجم:** 3425 بايت / 112 سطراً / ترميز utf-8 / نهايات أسطر LF.
- **sha256 الكامل:** `516abed14ef20106cbac5bd2a8f19c06bec3c736e8613e4b36cc9c7b08712d38`.
- **أول ظهور:** commit `c2ed907a6e95e1c8b64f26d3e448a04dd37d8e5b` — 2026-01-12T17:22:54+03:00 — المؤلف `ZaiddCloud <hsnm774330213@gmail.com>`.
- **رسالة الـcommit:** refactor: PHPStan improvements - reduce errors from 233 to 167.
- **المراجع الحاوية تاريخياً:** 8 — `BookContents`, `BookEditor`, `EntityPostgre`, `IndexedDB`, `Reader`, `TechEnhance`, `master`, `technologies`.
- **مراجع طرفها هذه النسخة:** لا مرجع طرفه على هذه النسخة.
- **طبيعة التغيير:** إضافة @mixin Builder وQuery\Builder إلى PHPDoc فقط (لا تغيير في السلوك).
- **إحصاء الـdiff عن `622f0d369324`:** +2 / −0 عبر 1 hunk(s).

```diff
diff --git a/622f0d369324 b/475ee36438ea
--- a/622f0d369324
+++ b/475ee36438ea
@@ -21,6 +21,8 @@ use App\Traits\HasPolymorphicRelations;
  * @property \Illuminate\Support\Carbon|null $deleted_at
  * @property-read string $type
  * @property-read string $formatted_serial_number
+ * @mixin \Illuminate\Database\Eloquent\Builder
+ * @mixin \Illuminate\Database\Query\Builder
  */
 abstract class Entity extends Model
 {
```

### V7 — `730ca9bf268815027139e5b783606481d9a232ef`

- **الحجم:** 3493 بايت / 114 سطراً / ترميز utf-8 / نهايات أسطر LF.
- **sha256 الكامل:** `05bd838da8218aaf0b0d69752334d91ecff0bc5a74a48992be5ef409ba263451`.
- **أول ظهور:** commit `1603267be857efe012709ec9cf519a007514cb5f` — 2026-01-12T18:18:57+03:00 — المؤلف `ZaiddCloud <hsnm774330213@gmail.com>`.
- **رسالة الـcommit:** refactor: Standardize controller types and reduce PHPStan errors to 101.
- **المراجع الحاوية تاريخياً:** 8 — `BookContents`, `BookEditor`, `EntityPostgre`, `IndexedDB`, `Reader`, `TechEnhance`, `master`, `technologies`.
- **مراجع طرفها هذه النسخة:** `refs/heads/BookContents`, `refs/heads/BookEditor`, `refs/heads/technologies`.
- **طبيعة التغيير:** إضافة @property string|null $file_path و@property int|null $duration إلى PHPDoc فقط.
- **إحصاء الـdiff عن `475ee36438ea`:** +2 / −0 عبر 1 hunk(s).

```diff
diff --git a/475ee36438ea b/730ca9bf2688
--- a/475ee36438ea
+++ b/730ca9bf2688
@@ -19,6 +19,8 @@ use App\Traits\HasPolymorphicRelations;
  * @property \Illuminate\Support\Carbon|null $created_at
  * @property \Illuminate\Support\Carbon|null $updated_at
  * @property \Illuminate\Support\Carbon|null $deleted_at
+ * @property string|null $file_path
+ * @property int|null $duration
  * @property-read string $type
  * @property-read string $formatted_serial_number
  * @mixin \Illuminate\Database\Eloquent\Builder
```

### V8 — `f39cd9d9d0426cc6f18970507dfbe0f898823980`

- **الحجم:** 3517 بايت / 114 سطراً / ترميز utf-8 / نهايات أسطر LF.
- **sha256 الكامل:** `fb63d5641a23957bf59c23cd8c53d0e730c3580863e7177c1a0d6f7c0cb77895`.
- **أول ظهور:** commit `1a0aefa0b8d1ed94c0b3538e97733cf09ad62c33` — 2026-01-26T23:39:27+03:00 — المؤلف `ZaiddCloud <hsnm774330213@gmail.com>`.
- **رسالة الـcommit:** refactor: replace magic strings with EntityType and ContentNodeType enums, fix SyncStorage bugs and update tests.
- **المراجع الحاوية تاريخياً:** 5 — `EntityPostgre`, `IndexedDB`, `Reader`, `TechEnhance`, `master`.
- **مراجع طرفها هذه النسخة:** `refs/heads/IndexedDB`, `refs/heads/Reader`, `refs/heads/TechEnhance`, `refs/heads/master`.
- **طبيعة التغيير:** استبدال Str::slug() بـ\App\Helpers\SlugHelper::generate() داخل saving.
- **إحصاء الـdiff عن `730ca9bf2688`:** +1 / −1 عبر 1 hunk(s).

```diff
diff --git a/730ca9bf2688 b/f39cd9d9d042
--- a/730ca9bf2688
+++ b/f39cd9d9d042
@@ -42,7 +42,7 @@ abstract class Entity extends Model
     {
         static::saving(function ($entity) {
             if (empty($entity->slug)) {
-                $entity->slug = Str::slug($entity->title) ?: Str::uuid()->toString();
+                $entity->slug = \App\Helpers\SlugHelper::generate($entity->title) ?: Str::uuid()->toString();
             }
         });
     }
```

### V9 — `1f191704e3359f39e8df319bea22c0a574d54296`

- **الحجم:** 4222 بايت / 138 سطراً / ترميز utf-8 / نهايات أسطر LF.
- **sha256 الكامل:** `65bb16d16f2c3b85ba83918b424239903d8910e6257918bc25d145be9014beed`.
- **أول ظهور:** commit `ddf0011267482f68a8d81c7326939c00fa554008` — 2026-09-30T01:33:02+03:00 — المؤلف `Hassan-Razhei <hsnm774330213@gmail.com>`.
- **رسالة الـcommit:** feat(models): link core entities to ContentNode and make SlugHelper cross-db compatible.
- **المراجع الحاوية تاريخياً:** 1 — `EntityPostgre`.
- **مراجع طرفها هذه النسخة:** `refs/heads/EntityPostgre`.
- **طبيعة التغيير:** إضافة hook deleting لحذف nodes (forceDelete عند الحذف النهائي)، وعلاقة nodes() morphMany إلى ContentNode مرتبة بـorder، وchildren() كاسم بديل. هذه النسخة على فرع EntityPostgre فقط.
- **إحصاء الـdiff عن `f39cd9d9d042`:** +24 / −0 عبر 1 hunk(s).

```diff
diff --git a/f39cd9d9d042 b/1f191704e335
--- a/f39cd9d9d042
+++ b/1f191704e335
@@ -45,6 +45,30 @@ abstract class Entity extends Model
                 $entity->slug = \App\Helpers\SlugHelper::generate($entity->title) ?: Str::uuid()->toString();
             }
         });
+
+        static::deleting(function ($entity) {
+            if (method_exists($entity, 'isForceDeleting') && $entity->isForceDeleting()) {
+                $entity->nodes()->forceDelete();
+            } else {
+                $entity->nodes()->delete();
+            }
+        });
+    }
+
+    /**
+     * العلاقة الموحدة مع عقد المحتوى في PostgreSQL
+     */
+    public function nodes()
+    {
+        return $this->morphMany(ContentNode::class, 'entity')->orderBy('order');
+    }
+
+    /**
+     * الاسم المستعار للعلاقة لضمان التوافق الكامل مع الكود السابق
+     */
+    public function children()
+    {
+        return $this->nodes();
     }
 
     /**
```

## 5. تحليل خاص: `EntityPostgre` والنسخة V9

- `EntityPostgre` طرفه `0506ca55532f8bc6af55787897f932b9670df06f` (2026-10-02) ويحمل `1f191704e3359f39e8df319bea22c0a574d54296`، وهو **الفرع الوحيد** الذي يحتوي commit `ddf0011267482f68a8d81c7326939c00fa554008` (2026-09-30).
- V9 هو أيضاً أكبر نسخة: **138 سطراً / 4222 بايت**، بزيادة +24 سطراً عن V8 دون حذف أي سطر.
- الإضافات الوظيفية في V9:
  1. `static::deleting(...)`: يحذف `nodes()` نهائياً عند `isForceDeleting()`، وإلا حذفاً ناعماً — حماية من يتامى عقد المحتوى.
  2. `nodes(): morphMany(ContentNode::class, 'entity')->orderBy('order')` — علاقة موحدة لعقد المحتوى في PostgreSQL.
  3. `children()` كاسم بديل يعيد `nodes()` للتوافق مع الكود السابق.
- لا تغيير في V9 على `$fillable` أو `getRouteKeyName` أو الـcaching أو الـ`booted()` الخاص بتوليد الـslug؛ كلها موروثة من V8.
- **حدّ التحليل:** V9 يقع خارج تاريخ `master`/`TechEnhance` (طرفاهما 2026-04-05 عند V8)؛ لا يُفترض أن يكون «الأحدث على master»، بل «الأحدث في المستودع» بحسب تاريخ الـcommit وعضوية `EntityPostgre`.

## 6. الفروق الدلالية المتراكمة (V1 → V9)

| القدرة | V1 | V2 | V3 | V4 | V5 | V6 | V7 | V8 | V9 |
|---|---|---|---|---|---|---|---|---|---|
| توليد slug تلقائي | كود معلَّق | ✅ saving | ✅ مع UUID fallback | ✅ | ✅ | ✅ | ✅ | ✅ SlugHelper | ✅ |
| `getRouteKeyName()=slug` | — | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ |
| `boot()` → `booted()` | boot | boot | ✅ booted | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ |
| `formatted_serial_number` | — | — | — | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ |
| PHPDoc properties | — | — | — | — | ✅ | ✅ | ✅ (+file_path/duration) | ✅ | ✅ |
| `@mixin Builder` | — | — | — | — | — | ✅ | ✅ | ✅ | ✅ |
| views/favourites/avg rating في stats | ✅ | ✅ | ✅ | ✅ | معطّلة | معطّلة | معطّلة | معطّلة | معطّلة |
| `nodes()` / `children()` / deleting hook | — | — | — | — | — | — | — | — | ✅ (Postgre) |

## 7. ملاحظات وحدود

- الاعتماد على مراجع المستودع المحلي فقط (14)؛ لا `refs/remotes` ولا شبكة. أي commit غير مُشار إليه من ref لن يظهر في `rev-list --all`؛ لم يُفحص الـreflog/dangling لأن نطاق المهمة «تاريخ المراجع».
- `git log --follow` لم يُظهر أي rename؛ الملف أُضيف مرة واحدة في `4434edf` وبقي في نفس المسار.
- LOC هنا = عدد أسطر الملف (count of `\n`، مع احتساب سطر أخير بلا newline إن وُجد)؛ جميع النسخ LF بلا CRLF.
- لم تُفتح أي ملفات وارثة (Book/Manuscript/Audio/Video)، ولم يُقرأ سوى `app/Models/Entity.php` من كائنات git.

## 8. المخرجات

- `docs/كشف-Entity-المجرد/blobs-hassan.json` — البيانات الكاملة: المراجع، الـ9 blobs، الـsha256، أول ظهور، المراجع الحاوية، وdiff كل نسخة عن سابقتها (بما فيها patches).
- `docs/كشف-Entity-المجرد/versions-hassan.md` — هذا التقرير.
- `docs/كشف-Entity-المجرد/agents/R2/report.md` — تقرير الوكيل ومهارة التحقق.


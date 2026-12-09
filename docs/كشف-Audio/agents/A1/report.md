# تقرير الوكيل A1 — كشف `app/Models/Audio.php`

**النطاق:** `app/Models/Audio.php` فقط، في المستودعات الثلاثة `zaidd` و`hassan` و`postgre` (34 مرجعاً).
**القاعدة:** bare، قراءة فقط (`git --git-dir=/tmp/opencode/audio-scope/<repo>.git`). لم يُعدَّل أي مستودع، ولم يُفتح أي نموذج آخر.
**تاريخ الإعداد:** 2026-11-30.

---

## 0. المنهج والأوامر (قابلة لإعادة التنفيذ)

```bash
# 1) المراجع
git --git-dir=<repo>.git for-each-ref --format='%(refname)'
# 2) كل الـblobs تاريخياً (لا الرؤوس فقط)
git --git-dir=<repo>.git rev-list --all --objects | grep -E 'app/Models/Audio\.php$'
# 3) محتوى blob
git --git-dir=<repo>.git cat-file -p <blob>
# 4) أول ظهور + المؤلف/الرسالة
git --git-dir=<repo>.git log --all --date=iso-strict \
  --format='%H|%ad|%an|%ae|%s' -- app/Models/Audio.php
# 5) المراجع التي تحتوي تاريخ كل blob
git --git-dir=<repo>.git log --format='%H' <ref> -- app/Models/Audio.php \
  | while read c; do git --git-dir=<repo>.git rev-parse "$c:app/Models/Audio.php"; done
```

**النتيجة المجمّعة:** 34 مرجعاً، 11 blobاً فريداً، كلها تحتوي `app/Models/Audio.php`.

الأدلة الرقمية:
- `zaidd`: 13 مرجعاً، 8 blobs، 299 commit.
- `hassan`: 14 مرجعاً، 9 blobs (يضيف `843e11bc`)، 318 commit.
- `postgre`: 7 مراجع، 3 blobs، 101 commit.
- اتحاد المجموعات بعد إزالة التكرار = **11 blobاً** (8 ∪ 9 ∪ 3، والتقاطع `843e11bc`).

---

## 1. حصر المراجع الـ34 (كلها تحتوي `Audio.php`)

| # | repo | ref | commit | تاريخ المراجع | blob للرأس |
|---|---|---|---|---|---|
| 1 | zaidd | refs/heads/BookContents | `5693b5ca2f79` | 2026-01-24 | `237a73559c70` |
| 2 | zaidd | refs/heads/BookEditor | `5693b5ca2f79` | 2026-01-24 | `237a73559c70` |
| 3 | zaidd | refs/heads/IndexedDB | `2a497df1e200` | 2026-02-11 | `237a73559c70` |
| 4 | zaidd | refs/heads/Reader | `4ef1968d0814` | 2026-02-02 | `237a73559c70` |
| 5 | zaidd | refs/heads/TechEnhance | `609edf73ce5e` | 2026-04-05 | `237a73559c70` |
| 6 | zaidd | refs/heads/editor | `d5429c4a501b` | 2026-01-08 | `812d047e4c8a` |
| 7 | zaidd | refs/heads/master | `609edf73ce5e` | 2026-04-05 | `237a73559c70` |
| 8 | zaidd | refs/heads/technologies | `13317d67612b` | 2026-01-25 | `237a73559c70` |
| 9 | zaidd | refs/tags/Basics | `686e7cae1cd9` | 2025-12-29 | `812d047e4c8a` |
| 10 | zaidd | refs/tags/v1.0.0 | `99296e9aee74` | (فارغ في refs.json) | `37a458baa1b9` |
| 11 | zaidd | refs/tags/v1.0.1 | `73fd6461daa0` | 2025-12-26 | `37a458baa1b9` |
| 12 | zaidd | refs/tags/v1.0.2 | `99f74244e73a` | 2025-12-27 | `37a458baa1b9` |
| 13 | zaidd | refs/tags/v1.0.3 | `fa85dec71301` | 2025-12-27 | `37a458baa1b9` |
| 14 | hassan | refs/heads/BookContents | `5693b5ca2f79` | 2026-01-24 | `237a73559c70` |
| 15 | hassan | refs/heads/BookEditor | `5693b5ca2f79` | 2026-01-24 | `237a73559c70` |
| 16 | hassan | refs/heads/EntityPostgre | `0506ca55532f` | 2026-10-02 | `843e11bcdbae` |
| 17 | hassan | refs/heads/IndexedDB | `2a497df1e200` | 2026-02-11 | `237a73559c70` |
| 18 | hassan | refs/heads/Reader | `4ef1968d0814` | 2026-02-02 | `237a73559c70` |
| 19 | hassan | refs/heads/TechEnhance | `609edf73ce5e` | 2026-04-05 | `237a73559c70` |
| 20 | hassan | refs/heads/editor | `d5429c4a501b` | 2026-01-08 | `812d047e4c8a` |
| 21 | hassan | refs/heads/master | `609edf73ce5e` | 2026-04-05 | `237a73559c70` |
| 22 | hassan | refs/heads/technologies | `13317d67612b` | 2026-01-25 | `237a73559c70` |
| 23 | hassan | refs/tags/Basics | `686e7cae1cd9` | 2025-12-29 | `812d047e4c8a` |
| 24 | hassan | refs/tags/v1.0.0 | `99296e9aee74` | (فارغ) | `37a458baa1b9` |
| 25 | hassan | refs/tags/v1.0.1 | `73fd6461daa0` | 2025-12-26 | `37a458baa1b9` |
| 26 | hassan | refs/tags/v1.0.2 | `99f74244e73a` | 2025-12-27 | `37a458baa1b9` |
| 27 | hassan | refs/tags/v1.0.3 | `fa85dec71301` | 2025-12-27 | `37a458baa1b9` |
| 28 | postgre | refs/heads/EntityAISDK | `2f40a1df4e8c` | 2026-11-27 | `5d0538a951c0` |
| 29 | postgre | refs/heads/EntityAdapter | `1d8e483c772a` | 2026-11-30 | `ee61bd976df9` |
| 30 | postgre | refs/heads/EntityAuth | `84f20b7372db` | 2026-10-06 | `843e11bcdbae` |
| 31 | postgre | refs/heads/EntityFront | `7e5639e31f76` | 2026-10-13 | `5d0538a951c0` |
| 32 | postgre | refs/heads/EntityRefactor | `82d03e8cf79a` | 2026-10-17 | `5d0538a951c0` |
| 33 | postgre | refs/heads/entity-storage | `f15fd8885157` | 2026-10-04 | `843e11bcdbae` |
| 34 | postgre | refs/heads/main | `7e5639e31f76` | 2026-10-13 | `5d0538a951c0` |

**تحقق:** لكل مرجع نُفِّذ `rev-parse <commit>:app/Models/Audio.php` فعاد blob (العمود الأخير)، أي أن 34/34 تحتوي الملف. (A1)

---

## 2. جدول الـ11 blobاً (كرونولوجي)

| # | blob | bytes | LOC | sha256 (أول 16) | أول ظهور | أول commit | عدد المراجع الحاوية | repos |
|---|---|---|---|---|---|---|---|---|
| 1 | `aaec6e9b2398c77be1382c7f99c241f430e14293` | 1042 | 46 | `edd1e868df9091e9` | 2025-12-26T18:01:47+03:00 | `4434edff5abd` | 27 | zaidd+hassan |
| 2 | `37a458baa1b9737cdc78d664ee172efc2f9d3e24` | 1092 | 47 | `927326fd42249965` | 2025-12-26T21:03:27+03:00 | `d31174418841` | 27 | zaidd+hassan |
| 3 | `fef5df781a7da1a840cb94f9885129afef9b5a26` | 1534 | 71 | `7785e0a2831365ce` | 2025-12-28T19:50:36+03:00 | `33a791e93d0b` | 19 | zaidd+hassan |
| 4 | `812d047e4c8a8c87a1bf2928cfb15d7488c6db2b` | 1158 | 57 | `05b9e5b147d7b77f` | 2025-12-28T20:18:46+03:00 | `4b9a88733c37` | 19 | zaidd+hassan |
| 5 | `1c554d21a8fdd384b167e59f35f42f3bd25fe30b` | 1430 | 68 | `3be119410d3f3704` | 2026-01-12T01:13:53+03:00 | `c6202754afbb` | 15 | zaidd+hassan |
| 6 | `8cd5e0a5144e4f8a4bb38f1f4d0697a32307d8f2` | 2076 | 87 | `447e3b70929b5358` | 2026-01-12T17:02:26+03:00 | `6d387f5d61c3` | 15 | zaidd+hassan |
| 7 | `237a73559c704aecfd6402a7315286e09b492b61` | 2092 | 88 | `5e6db98b1e405b0b` | 2026-01-13T18:01:42+03:00 | `4ff4f8515bf2` | 15 | zaidd+hassan |
| 8 | `7507d923eacd30f014bf3aa5b654ab84d9732dc0` | 2314 | 97 | `336a3342b982770c` | 2026-02-07T17:54:45+03:00 | `78ed7f08ad9f` | 2 | zaidd+hassan |
| 9 | `843e11bcdbaeb361772b81e8ec057ee0d7df5a4c` | 1822 | 79 | `790a862ba7b9ae06` | 2026-09-30T01:33:02+03:00 | `ddf001126748` | 8 | hassan+postgre |
| 10 | `5d0538a951c0748fda2ec3b6ba81e2b39b1ac7f8` | 1840 | 80 | `63e9dba5a0f1deb9` | 2026-10-13T01:42:40+03:00 | `91af14faaad6` | 5 | postgre |
| 11 | `ee61bd976df978f81be9d5c17223d725fa29bd42` | 2389 | 97 | `095888c360105f2a` | 2026-11-30T00:28:39+03:00 | `651b24e29127` | 1 | postgre |

> ملاحظة عدّ: `LOC` = عدد الأسطر بـ`wc -l` (ملف `ee61` طوله 97 سطراً رغم حجمه الأكبر). `bytes` من `cat-file -p | wc -c` ومطابقة `stat`. `sha256` كامل في `versions.json`.
> `ee61bd97` هو نفس الملف الحالي في شجرة العمل (`sha256 = 095888c3…`، 2389 بايت) — تحقق مباشر.

**المراجع الحاوية لتاريخ كل blob** (كاملة في `versions.json`):
- `aaec…`، `37a4…`: 27 = كل مراجع zaidd+hassan (لا postgre).
- `fef5…`، `812d…`: 19 = مراجع zaidd+hassan عدا وسوم v1.0.0–v1.0.3 (8 وسوم).
- `1c55…`، `8cd5…`، `237a…`: 15 = أفرع zaidd الـ7 + أفرع hassan الـ8.
- `7507…`: 2 فقط (`zaidd:IndexedDB`، `hassan:IndexedDB`).
- `843e…`: 8 = `hassan:EntityPostgre` + مراجع postgre السبعة.
- `5d05…`: 5 (postgre عدا EntityAuth وentity-storage).
- `ee61…`: 1 (`postgre:EntityAdapter`).

---

## 3. تفصيل الـblobs: المحتوى، التصنيف، والفرق عن السابق

### 3.1 `aaec6e9b2398` — 2025-12-26T18:01:47 — «Initial commit»
- **التصنيف:** `fillable` + `accessors` (أول نسخة).
- **المحتوى:** `class Audio extends Entity` (س5)، `$table='audios'` (س7)، fillable بـ9 حقول: `title, slug, duration, format, bitrate, sample_rate, file_size, created_at, updated_at` (س9–13)، ثم 4 accessors: `duration_in_minutes` (س19)، `duration_formatted` (س24)، `bitrate_formatted` (س37)، `sample_rate_formatted` (س42). لا `use`، لا traits، لا علاقات، لا docblock.
- **الفرق عن السابق:** لا سابق (root commit `4434edff`).
- **الأدلة:** blob `aaec…` نفسه؛ `git log` يُظهر `4434edff5abd|2025-12-26T18:01:47+03:00|ZaiddCloud|Initial commit`؛ الملف كامل في `النسخ/aaec….php`.

### 3.2 `37a458baa1b9` — 2025-12-26T21:03:27 — «Implement full file workflow…»
- **التصنيف:** `fillable`.
- **الفرق:** `+ 'description', 'cover_path', 'file_path'` في fillable (12 حقلاً)؛ لا تغيير في accessors.
- **الأدلة:** diff `aaec→37a4` يظهر إضافة سطر واحد فقط في fillable؛ commit `d31174418841`؛ blob 1092 بايت (+50).

### 3.3 `fef5df781a7d` — 2025-12-28T19:50:36 — «Generalize Media Ecosystem…»
- **التصنيف:** `relations` + إعادة تنسيق fillable.
- **الفرق:** أُضيفت علاقتان **محليتان**:
  ```php
  public function versions() { return $this->morphMany(Version::class, 'versionable'); }
  public function authors()  { return $this->morphToMany(Author::class, 'authorable'); }
  ```
  وأُعيد تنسيق fillable سطراً لكل حقل (+26 سطراً، 1534 بايتاً).
- **الأدلة:** diff `37a4→fef5`؛ commit `33a791e93d0b`؛ سطور `morphMany`/`morphToMany` في الملف.

### 3.4 `812d047e4c8a` — 2025-12-28T20:18:46 — «Move common polymorphic relations to HasPolymorphicRelations trait»
- **التصنيف:** `relations` (حذف).
- **الفرق:** حُذفت `versions()` و`authors()` كاملتين (بقيت سطور فارغة س23–25). 1158 بايتاً.
- **عمر العلاقتين:** 28 دقيقة فقط (19:50 → 20:18 في اليوم نفسه)، أي commit واحد.
- **الأدلة:** diff `fef5→812d`؛ commit `4b9a88733c37`؛ الأفرع القديمة `zaidd:editor` و`hassan:editor` ووسم `Basics` ما زالت على هذا الـblob.

### 3.5 `1c554d21a8fd` — 2026-01-12T01:13:53 — «Enhance SeedRealisticData…»
- **التصنيف:** `relations` + `use` (MongoDB).
- **الفرق:** أُضيف `use MongoDB\Laravel\Eloquent\HybridRelations;` و`use HybridRelations;` داخل الصنف، وأُضيفت علاقة محلية:
  ```php
  public function children() { return $this->hasMany(AudioSegment::class, 'audio_id', 'id'); }
  ```
- **الأدلة:** diff `812d→1c55`؛ commit `c6202754afbb`؛ `grep -c children = 1`.

### 3.6 `8cd5e0a5144e` — 2026-01-12T17:02:26 — «Refactor: Core Services Standardization…»
- **التصنيف:** `docblock`.
- **الفرق:** أُضيف docblock من 19 سطراً فوق الصنف: 16 `@property` + 4 `@property-read` (المدة/البِتريت/معدل العينة). لا تغيير سلوكي. 2076 بايتاً.
- **الأدلة:** diff `1c55→8cd5` (إضافة فقط)؛ commit `6d387f5d61c3`؛ أسطر 7–25 في الملف.

### 3.7 `237a73559c70` — 2026-01-13T18:01:42 — «Implement Entity Versioning…»
- **التصنيف:** `fillable`.
- **الفرق:** `+ 'code'` بعد `title` (13 حقلاً). الملف 2092 بايتاً.
- **إعادة إنتاج:** نفس الـblob أُعيد إنتاجه بالـrevert `a70f1bf3309f` (2026-02-09T01:10:55، «remove redundant segments alias»)، فعاد مؤشر معظم الأفرع إليه.
- **الأدلة:** diff `8cd5→237a` سطر واحد؛ `4ff4f8515bf2`؛ `a70f1bf3309f`؛ 15 مرجعاً تشير لتاريخه.

### 3.8 `7507d923eacd` — 2026-02-07T17:54:45 — «feat(pwa): Implement Full Offline PWA Mastery (Phase 13)»
- **التصنيف:** `relations`.
- **الفرق:** أُضيفت `segments()` كـalias:
  ```php
  public function segments() { return $this->children(); }
  ```
  مع تكرار تعليق «العلاقة مع المقاطع الصوتية في MongoDB». الملف 2314 بايتاً، 97 سطراً.
- **الحصر:** هو الـblob **الوحيد** من 11 الذي يعلن `segments()`.
- **الاختفاء:** أُزيل في `a70f1bf3309f` (2026-02-09، أبوه `03f9295` وblob الأب = `7507…`)، فلم يبقَ في أي رأس؛ تاريخه محفوظ في `zaidd:IndexedDB` و`hassan:IndexedDB` فقط.
- **الأدلة:** diff `237a→7507`؛ commit `78ed7f08ad9f` (أبوه `57cc082` وblob الأب = `237a…`)؛ `grep -c segments = 1` في هذا الملف و0 في العشرة الأخرى.

### 3.9 `843e11bcdbae` — 2026-09-30T01:33:02 — «feat(models): link core entities to ContentNode…»
- **التصنيف:** `use` (إزالة Mongo) + حذف علاقة.
- **الفرق:** حُذف `use MongoDB\Laravel\Eloquent\HybridRelations;` و`use HybridRelations;` وحُذفت `children()` (وبالضرورة لم يبقَ `segments`). بقي docblock و`code`. 1822 بايتاً.
- **الانتشار:** نقطة أساس postgre: `5563536aef9c` (2026-10-04، «نسخة عند آخر تعديل في entity-postgres ك أساس جديد») تحمل نفس الـblob؛ لذلك لا يعرف تاريخ postgre الـblobs الثمانية السابقة.
- **الأدلة:** diff `7507→843e`؛ `ddf001126748`؛ `5563536aef9c`؛ 8 مراجع.

### 3.10 `5d0538a951c0` — 2026-10-13T01:42:40 — «feat(dashboard): إضافة حالات دورة الحياة…»
- **التصنيف:** `fillable`.
- **الفرق:** `+ 'status'` بعد `slug` (14 حقلاً). 1840 بايتاً.
- **الأدلة:** diff `843e→5d05`؛ commit `91af14faaad6` (المؤلف `Hassan-Razhei <a@sr1>`)؛ 5 مراجع.

### 3.11 `ee61bd976df9` — 2026-11-30T00:28:39 — «مواءمة المصانع والنماذج مع المخطط الجديد…» (الأحدث)
- **التصنيف:** `accessors` + `fillable` + docblock.
- **الفرق:**
  - docblock: `@property int $duration` → `@property int|null $duration_ms`.
  - fillable: `+ 'duration_ms'`، مع إبقاء `'duration'`، و**تكرار** `'bitrate'` و`'sample_rate'` (17 مدخلاً، 15 فريداً).
  - accessors جديدة: `getDurationAttribute(): ?int` (ms ÷ 1000) و`setDurationAttribute($value)` (ثوانٍ × 1000 إلى `duration_ms`).
  - `duration_in_minutes` أصبحت `(int)$this->duration_ms / 60000`؛ `duration_formatted` تُحسب من `duration_ms` بـ`intdiv`.
  - `bitrate_formatted`/`sample_rate_formatted` بلا تغيير.
- **الأدلة:** diff `5d05→ee61`؛ commit `651b24e29127`؛ مطابقة sha256 لملف الشجرة الحالي؛ `grep -l getDurationAttribute` يعيد هذا الملف وحده.

---

## 4. الأجوبة المدعومة بالدليل

### س1: هل `class Audio extends Entity` في كل النسخ؟
**نعم، 11/11.** لا `use App\Models\Entity` (نفس الـnamespace)، ولا وراثة أخرى.
- دليل 1: `grep -n '^class'` في الـ11 ملفاً يعيد `class Audio extends Entity` فقط، بأرقام أسطر: 5 (aaec, 37a4, fef5, 812d)، 7 (1c55)، 25 (843e, 5d05, ee61)، 26 (8cd5, 237a, 7507).
- دليل 2: لا يوجد أي `implements` أو `extends` ثانٍ في أي blob.
- دليل 3: `git log --all -- app/Models/Audio.php` في المستودعات الثلاثة لا يعرض أي commit يغيّر سطر الصنف.

### س2: اسم الجدول `audios` أم `audio`؟ وهل تغيّر؟
**`audios` في 11/11، ولم يتغيّر قط.** لم يظهر `$table='audio'` في أي نسخة.
- دليل 1: `grep -n "protected \$table"` يعيد `protected $table = 'audios';` في كل ملف (س7/س10/س27/س29).
- دليل 2: `git log -S"protected \$table" -- app/Models/Audio.php` لا يعرض commitاً يغيّر القيمة (الظهور الأول فقط).
- دليل 3: لا يوجد blob واحد يحتوي النص `$table = 'audio'` (بحث نصي على الـ11).
- ملاحظة خارج نطاق A1 (لـA3): اسم ملف الهجرة هو `database/migrations/2025_12_22_232028_create_audio_table.php` (لاحقاً `2026_01_01_000022_create_audios_table.php`) — لا يعني بالضرورة اسم الجدول، والنموذج يعلن `audios`.

### س3: هل ظهر `videos()` أو أي علاقة محلية؟ متى اختفت/ظهرت؟
**`videos()` لم تظهر إطلاقاً (0/11).** العلاقات المحلية الوحيدة ظهرت واختفت كما يلي:

| العلاقة | ظهرت | اختفت | المدة | الدليل |
|---|---|---|---|---|
| `versions()` morphMany Version | `fef5…` (33a791e9، 2025-12-28 19:50) | `812d…` (4b9a8873، 2025-12-28 20:18) | 28 دقيقة | diff `fef5→812d` |
| `authors()` morphToMany Author | نفس أعلاه | نفس أعلاه | 28 دقيقة | نفس الـdiff |
| `children()` hasMany AudioSegment | `1c55…` (c6202754، 2026-01-12 01:13) | `843e…` (ddf00112، 2026-09-30 01:33) | ~8.5 أشهر | diff `7507→843e` |
| `segments()` alias→children | `7507…` (78ed7f08، 2026-02-07 17:54) | `a70f1bf3` revert (2026-02-09 01:10) | يومان | diff `237a→7507` ثم العودة |

- دليل إضافي: `grep -rc 'videos'` على الـ11 blobاً = **0**. ولا ذكر لـ`Video` في أي blob.
- دليل إضافي: `grep -c 'public function'` يعيد فقط accessors + العلاقات المذكورة أعلاه، ولا شيء غيرها.

### س4: متى ظهرت accessors المدة؟
- **`duration_in_minutes`, `duration_formatted`, `bitrate_formatted`, `sample_rate_formatted`: من أول نسخة** `aaec6e9b2398` (2025-12-26T18:01:47، commit `4434edff`). موجودة في 11/11 بلا انقطاع.
- **`duration` كـaccessor (`getDurationAttribute`) وmutator (`setDurationAttribute`): فقط في الأحدث** `ee61bd97` (2026-11-30T00:28:39، commit `651b24e2`)، كطبقة توافق ثوانٍ↔`duration_ms`.
- الأدلة: (1) `grep -l getDurationAttribute` = ملف `ee61` وحده؛ (2) `grep -c duration_in_minutes` = 1 في كل ملف؛ (3) diff `5d05→ee61` يظهر إضافة الـget/set وتحويل الحساب إلى `duration_ms`؛ (4) الـblob الأول يحتوي الأربعة عند الأسطر 19/24/37/42.

### س5: هل هناك `use HasFactory` أو traits محلية؟
**لا `HasFactory` إطلاقاً (0/11)، ولا trait محلي.**
- دليل 1: `grep -rl HasFactory` على الـ11 = 0 ملف.
- دليل 2: الـtrait الوحيد المستخدم هو `MongoDB\Laravel\Eloquent\HybridRelations` في 4 نسخ فقط: `1c55`، `8cd5`، `237a`، `7507` (سطرا `use` الخارجي والداخلي).
- دليل 3: `843e`، `5d05`، `ee61` (ومن قبلها `aaec`–`812d`) بلا أي `use` داخل الصنف؛ ولا trait محلي (`App\Models\Concerns\*`) مذكور.
- ملاحظة: `versions()`/`authors()` نُقلتا إلى `HasPolymorphicRelations` (رسالة commit `4b9a8873`) لكن هذا trait **موروث من `Entity`** ولم يُستدعَ في `Audio`؛ A2 يوثّق أثره.

### س6: متى ظهر `code`/`status`/`duration_ms` في fillable؟
| الحقل | أول ظهور | commit | تاريخ | الموضع |
|---|---|---|---|---|
| `code` | `237a73559c70` | `4ff4f8515bf2` | 2026-01-13T18:01:42 | بعد `title` |
| `status` | `5d0538a951c0` | `91af14faaad6` | 2026-10-13T01:42:40 | بعد `slug` |
| `duration_ms` | `ee61bd976df9` | `651b24e29127` | 2026-11-30T00:28:39 | قبل `duration` |

- الأدلة: diffs `8cd5→237a`، `843e→5d05`، `5d05→ee61`؛ و`code` غائب عن الـ6 نسخ الأولى و`status` غائب عن الـ9 الأولى و`duration_ms` عن الـ10 الأولى (عدّ fillable في `versions.json`).
- تنبيه لـA3/A7: `ee61` يعلن `duration` و`duration_ms` معاً، ويكرّر `bitrate`/`sample_rate` (17 مدخلاً، 15 فريداً) — إعلانٌ في النموذج لا يثبت وجود عمود.

### س7: مسار بديل أو إعادة تسمية؟
**لا. المسار `app/Models/Audio.php` وحده في كامل تاريخ المستودعات الثلاثة.**
- دليل 1: `git rev-list --all --objects | grep -iE 'audio.*\.php$'` في كل repo لا يعرض أي مسار نموذج بديل (فقط `app/Models/Audio.php`، و`AudioSegment.php` خارج نطاقي، وملفات controllers/requests/migrations/tests).
- دليل 2: لا blob لـ`Audio.php` تحت `app/Models/Audio/Audio.php` أو `app/Audio.php` أو أي اسم آخر.
- دليل 3: كل رؤوس المراجع الـ34 تُرجع blob من نفس المسار بالضبط (`rev-parse <commit>:app/Models/Audio.php`).
- ملاحظة: `AudioSegment.php` مسار منفصل لنموذج آخر — لم يُفتح ولا يُحلَّل هنا.

---

## 5. تصنيف التغييرات (11 blobاً / 10 انتقالات)

| # | الانتقال | التصنيف | ملخص |
|---|---|---|---|
| 1 | `aaec→37a4` | fillable | + description/cover_path/file_path |
| 2 | `37a4→fef5` | relations | + versions()/authors() |
| 3 | `fef5→812d` | relations | − versions()/authors() |
| 4 | `812d→1c55` | use+relations | + HybridRelations + children() |
| 5 | `1c55→8cd5` | docblock | + 19 سطر توثيق |
| 6 | `8cd5→237a` | fillable | + code |
| 7 | `237a→7507` | relations | + segments() alias |
| 8 | `7507→843e` | use | − HybridRelations − children/segments |
| 9 | `843e→5d05` | fillable | + status |
| 10 | `5d05→ee61` | accessors | + duration_ms + get/setDuration + تحويل المدة |

> الانتقال 8 ليس ابنًا مباشرًا زمنيًا لـ`7507` في كل الأفرع: `843e` يتفرّع من `237a` (بعد revert إزالة `segments`). أُدرج هنا لأن الناتج الفعلي هو حذف Mongo/children.

إحصاء: `fillable` 4، `relations` 4، `accessors` 2 (منها الأول والآخر)، `docblock` 1، `use` 2 — مع تداخل التصنيفات في بعض النسخ.

---

## 6. الملفات المسلَّمة

| الملف | الوصف |
|---|---|
| `docs/كشف-Audio/versions.json` | 34 مرجعاً، 11 نسخة، لكل نسخة: blob/bytes/LOC/sha256/أول ظهور/قائمة المراجع/العلاقات/الـfillable/التصنيف |
| `docs/كشف-Audio/evolution.csv` | 11 صفاً + رأس، أعمدة زمنية/بنية/تصنيف |
| `docs/كشف-Audio/النسخ/<blob>.php` | 11 ملفاً بمحتوى الـblobs حرفياً |
| `docs/كشف-Audio/agents/A1/report.md` | هذا التقرير |

**تحقق السلامة:** مجموع `refs_count` في `versions.json` = 153 = 27+27+19+19+15+15+15+2+8+5+1 (متسق مع جدول القسم 2).

---

## 7. الحدود والالتزامات

- لم يُفتح/يُحلَّل `Book` أو `Manuscript` أو `Video` أو `ContentNode` أو `AudioSegment` أو `Entity`؛ الاستشهاد بـ`AudioSegment`/`HybridRelations` هو من نص `Audio.php` نفسه فقط.
- لم يُعدَّل أي مستودع؛ كل الأوامر قراءة (`rev-list`, `cat-file`, `log`, `show`, `diff` عبر ملفات مستخرجة في `/tmp`).
- ما لم أتحقق منه وأتركه لأصحابه: وجود أعمدة `code/status/duration_ms` فعلياً (A3)، سلوك العلاقات الموروثة (A2)، وجود `Audio::videos()` كعلاقة معرفة في `Video` (A4).
- أدلة «غير موجود»: عدّ `grep` عبر الـ11 blobاً (`videos`=0، `HasFactory`=0، `casts`=0، `SoftDeletes`=0) وليس استنتاجاً.

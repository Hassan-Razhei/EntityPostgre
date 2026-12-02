# تقرير الوكيل A2 — الموروث من `Entity` إلى `Audio`

**النطاق:** `app/Models/Entity.php` وسماته الخمس، بمقدار تأثيرها على `Audio` فقط.
**الممنوعات الملتزم بها:** لم يُكشف `Entity` ككشف مستقل، ولم يُحلَّل `Book`/`Manuscript`/`Video`/`ContentNode`/`AudioSegment`، ولم يُعدَّل أي ملف أو مستودع.
**المصادر:** المستودعات bare في `/tmp/opencode/audio-scope/{zaidd,hassan,postgre}.git` (قراءة فقط)، ونسخ `Entity` في `docs/كشف-Entity-المجرد/`، ونسخ `Audio` في `docs/كشف-Audio/`.
**تاريخ الإعداد:** 2026-11-30.

---

## 0. المنهج (قابل لإعادة التنفيذ)

```bash
# 1) إثبات الوراثة في كل blob
grep -n '^class Audio extends Entity' docs/كشف-Audio/النسخ/*.php

# 2) ربط كل commit بملفي Audio وEntity
git --git-dir=<repo>.git rev-parse <commit>:app/Models/Audio.php
git --git-dir=<repo>.git rev-parse <commit>:app/Models/Entity.php

# 3) تتبع انتقال versions()/authors()
git --git-dir=zaidd.git cat-file -p b00ddf26b1bffce39bbb126cfa528804afcb2c09 | grep -n 'function versions\|function authors'
git --git-dir=zaidd.git cat-file -p 604f067ea41cf4ad39a1d04a4941a8b6aeb57d4e | grep -n 'function versions\|function authors'

# 4) عدّ fillable
php -r '...'   # raw=17، unique=15

# 5) أدلة "غير موجود"
grep -c 'videos\|HasFactory\|function nodes' docs/كشف-Audio/النسخ/*.php
grep -rn 'function reviews' app/
```

**الحدود:** لم يُنفَّذ أي اختبار تشغيل على قاعدة البيانات؛ الأحكام على `fillable` مبنية على سلوك Eloquent في `vendor/laravel/framework/` وعلى مسارات الاستدعاء في `app/`.

---

## 1. إثبات `Audio extends Entity` — 11/11

| # | `Audio` blob | commit | سطر الصنف | `Entity` في commit نفسه |
|---|---|---|---|---|
| 1 | `aaec6e9b2398` | `4434edff` (2025-12-26) | 5 | `597eb299` (V01) |
| 2 | `37a458baa1b9` | `d3117441` (2025-12-26) | 5 | `597eb299` (V01) |
| 3 | `fef5df781a7d` | `33a791e9` (2025-12-28) | 5 | `a669731c` (V03) |
| 4 | `812d047e4c8a` | `4b9a8873` (2025-12-28) | 5 | `a669731c` (V03) |
| 5 | `1c554d21a8fd` | `c6202754` (2026-01-12) | 7 | `e45a828b` (V04) |
| 6 | `8cd5e0a5144e` | `6d387f5d` (2026-01-12) | 26 | `622f0d36` (V05) |
| 7 | `237a73559c70` | `4ff4f851` (2026-01-13) | 26 | `730ca9bf` (V07) |
| 8 | `7507d923eacd` | `78ed7f08` (2026-02-07) | 26 | `f39cd9d9` (V08) |
| 9 | `843e11bcdbae` | `ddf00112` (2026-09-30) | 25 | `1f191704` (V09) |
| 10 | `5d0538a951c0` | `91af14fa` (2026-10-13) | 25 | `4c1d893d` (V10) |
| 11 | `ee61bd976df9` | `651b24e2` (2026-11-30) | 25 | `0ad16f62` (V11) |

**ثلاثة أدلة:**

1. `grep -n '^class Audio extends Entity'` يعيد 11 نتيجة بالأسطر أعلاه؛ و`grep -L` على المجلد يعيد صفر ملفات (لا صنف بقاعدة أخرى).
2. لكل صف: `git rev-parse <commit>:app/Models/Audio.php` = blob الجدول، و`git rev-parse <commit>:app/Models/Entity.php` = blob Entity المذكور؛ أي أن الأب موجود في اللحظة نفسها.
3. `sha256(app/Models/Audio.php) = 095888c360105f2a…` يطابق `ee61bd976df9` في `docs/كشف-Audio/versions.json`؛ و`php -l` ينجح على الملفين.

**استنتاج:** لا نسخة بلا وراثة، ولا وراثة مزدوجة، ولا `implements`.

---

## 2. جدول «الموروث — لا يُنسخ» (ملخص؛ الكامل في `inherited.md`)

### 2.1 الأعداد

| البند | العدد |
|---|---|
| سمات | 5 |
| خصائص موروثة فعلياً | 2 (`$dates`, `$appends`) |
| خصائص معاد تعريفها | 1 (`$fillable`) |
| دوال معرّفة في `Entity` | 11 |
| hooks داخل `booted` | 2 (`saving`, `deleting`) |
| علاقات من السمات | 12 |
| دوال مساعدة من السمات | 13 |
| scopes | 3 |
| **الإجمالي الفعّال** | **46** (18 مباشراً + 28 عبر السمات) |

### 2.2 ما يجب ألا يُنسخ إلى نسخة `Audio` المثالية

| المجموعة | الأعضاء | لماذا لا تُنسخ |
|---|---|---|
| السمات | `HasFactory`, `SoftDeletes`, `HasUuids`, `HasCommonScopes`, `HasPolymorphicRelations` | موروثة من `Entity:31` |
| دورة الحياة | `booted`, `saving` (slug)، `deleting` (cascade) | `Entity:41-68`؛ `Audio` لا يعرّفها في 11/11 |
| العلاقات | `nodes()`, `children()` | `Entity:74-85`؛ موروثة منذ V09 |
| التوجيه/العرض | `getRouteKeyName`, `getTypeAttribute`, `getFormattedSerialNumberAttribute`, `getCoverUrlAttribute`, `getFileUrlAttribute` | `Entity:90-136` |
| الكاش | `getCached`, `getCachedWithRelations`, `getCachedStats` | `Entity:138-178` |
| الخصائص | `$dates`, `$appends` | `Entity:39,98` |
| trait members | 12 علاقة + 13 دالة + 3 scopes | `HasPolymorphicRelations.php`، `HasCommonScopes.php` |

> `$fillable` حالة خاصة: `Entity` يعلن `['title','slug']` (`Entity:37`)، لكن `Audio` يعيد تعريف الخاصية (`Audio.php:29-47`). لا تُنسخ قائمة الأب حرفياً؛ `Audio` يعلن `title/slug` بنفسه ضمن 15 مفتاحاً.

---

## 3. خصوصيات `Audio` — الأجوبة

### 3.1 السمات المحلية: صفر الآن، لا 11/11

- `Audio` الحالي لا يعلن أي `use` داخل الصنف (`Audio.php:25-27`؛ `grep -c '^use '` = 0).
- أربع نسخ تاريخية فقط تستخدم `MongoDB\Laravel\Eloquent\HybridRelations`: `1c554d21` (س5،9)، `8cd5e0a5` (س5،28)، `237a7355` (س5،28)، `7507d923` (س5،28).
- السمة كانت موجودة فقط لدعم `children()` → `AudioSegment` (MongoDB). حُذفت في `843e11bc` (2026-09-30، `ddf00112`) مع حذف `children()` والانتقال إلى `nodes()`/`ContentNode` (V09).
- **المعنى:** `Audio` اليوم نموذج SQL/PostgreSQL خالص؛ لا علاقة MongoDB ولا `AudioSegment`. `HasFactory` وأخواتها تبقى موروثة، لا محلية.

### 3.2 `versions()`/`authors()`: محليتان 28 دقيقة ثم إلى السمة

| المحطة | الدليل |
|---|---|
| `fef5df78` 2025-12-28 19:50: `versions()` س27-30، `authors()` س35-38 | blob `fef5…` |
| `812d047e` 2025-12-28 20:18: حُذفتا (س23-25 فارغة) | blob `812d…` |
| سمة `Entity` عند `fef5`: blob `b00ddf26` **بلا** `versions/authors` | `git cat-file -p b00ddf26…` |
| سمة `Entity` عند `812d`: blob `604f067e` **بها** `versions` س28 و`authors` س36 | `git cat-file -p 604f067e…` |
| الحالية ترثهما | `app/Traits/HasPolymorphicRelations.php:27,35` |

**الخلاصة:** النقل موثّق بالـblob والـcommit. لا تُعادا محلياً: إعادتهما تكرر تعريف السمة، وطريقة الصنف الابن ستطغى على نسخة السمة. أثرهما حقيقي: `AudioController.php:25` و`routes/web.php:239` يعتمدان عليهما.

### 3.3 `children()`/`segments()`: إلى `AudioSegment` المنقرض

- `children()` ظهرت في `1c554d21` (2026-01-12) كـ`hasMany(AudioSegment::class,'audio_id','id')` (س64-67)، وكرّرت في `8cd5e0a5` و`237a7355` و`7507d923`.
- `segments()` ظهرت في `7507d923` فقط كـalias: `return $this->children();` (س88-91)، وأُزيلت بـrevert `a70f1bf3` (2026-02-09).
- `843e11bc` (2026-09-30) حذفت `children()` نهائياً مع `HybridRelations`.
- `Entity` V09 أضاف `children()` كـalias إلى `nodes()` (`Entity:82-85`)، فصار الاسم موروثاً بدلالة مختلفة.
- **الخلاصة:** لا تُعادا. إعادتهما تعيد علاقة إلى صنف/جدول غير موجود (`app/Models/AudioSegment.php` غير موجود؛ لا سوى إشارة seeder في `SeedRealisticData.php:54,115`). والأخطر أن `children()` الحالية تُرجع `ContentNode` لا مقاطع.

### 3.4 `$fillable`: 17 مدخلاً / 15 مفتاحاً

| المفتاح | عمود؟ | الأثر |
|---|---|---|
| `duration` | لا (`duration_ms` هو العمود) | mutator يحوّل ثوانٍ→ms (`Audio.php:63-66`)؛ حذفه من `fillable` يُفقد المدة في `create/update` الجماعيين، وخصوصاً `MediaManagerService.php:120-121` |
| `file_size` | لا (`file_size_bytes`) | لا accessor/mutator؛ الكتابة الجماعية تُدرج عموداً غير موجود → خطأ SQL؛ القراءة `AdminDashboardController.php:221` ترجع null |
| `bitrate`, `sample_rate` | نعم | مكرران حرفياً (س36-37، 39-40)؛ لا أثر سلوكي لأن `isFillable` يستخدم `in_array`، لكن العدّ الخام يتضخم |
| `file_size_bytes` | نعم | **غير موجود** في `fillable`؛ لا يُعبَّأ جماعياً. المصنع يضعه لأنه يعمل داخل `Model::unguarded` (`Factory.php:516`) |

**جواب السؤال مباشرة:**

- **حذف `duration`:** يكسر مسار التعبئة الجماعية للتوافق (الثواني→`duration_ms`)، ويجعل `MediaManagerService` يفقد المدة بصمت. لا يُحذف قبل تحويل الخدمة إلى `duration_ms`.
- **حذف `file_size`:** آمن، ويُزيل خطأ كتابة كامناً؛ لكنه لا يجعل `file_size_bytes` قابلاً للتعبئة. لا منتج حالي يمرّر `file_size` إلى `Audio` (المستخدم في `Version` فقط، `MediaManagerService.php:139`).
- **التكرار:** تجميلي؛ التنظيف لا يغيّر السلوك.
- **الأثر الخفي:** `Audio` يعيد تعريف `$fillable` بالكامل، فأي مفتاح يضيفه `Entity` مستقبلاً لن يصل إليه.

### 3.5 `videos()` غير موجودة

- `grep -c 'videos'` على 11 blob = 0.
- `Video` لا يعلن `audio()` ولا `videos()` (`grep` على `app/Models/Video.php` = 0).
- `videos.audio_id` عمود nullable مع `nullOnDelete` فقط: `database/migrations/2026_01_01_000023_create_videos_table.php:65`.
- **الخلاصة:** وجود العمود لا يبرر إضافة `Audio::videos()`؛ لم تُعلن قط (0/11). تبقى لـA4/A7.

---

## 4. أهم 3 مخاطر

| # | الخطر | لماذا | الدليل |
|---|---|---|---|
| 1 | **`versions`/`authors`** | انتقالهما إلى السمة يعني أن `Audio` يعتمد على `HasPolymorphicRelations` الموروثة؛ أي تغيير فيها يكسر `AudioController` و`routes`. وإعادتهما محلياً تكرر التعريف وتُخفي نسخة السمة. | `fef5:27-38` → `812d` → `604f067e:28,36`؛ `AudioController.php:25`؛ `routes/web.php:239` |
| 2 | **`children`** | تحوّلت من `AudioSegment` إلى alias لـ`nodes()`/`ContentNode`. لا خطأ صريح، بل نتائج صامتة خاطئة لمن يطلب مقاطع. وحذف `Audio` لا ينظّف `audio_segments` القديمة. | `1c55:64-67` مقابل `Entity:82-85`؛ `Entity:62-68`؛ لا `AudioSegment.php` |
| 3 | **`fillable`** | `file_size` بلا عمود، `duration` افتراضي بلا عمود، `file_size_bytes` غير قابل للتعبئة، وتكرار `bitrate/sample_rate`؛ وإعادة تعريف القائمة تقطع أي إضافة مستقبلية من `Entity`. | `Audio.php:29-47`؛ `migration:38,45`؛ `EntityManagerService.php:28,45`؛ `MediaManagerService.php:120-121` |

**مخاطر ثانوية:** `reviews()` مفقودة فتتعطل `getCachedWithRelations`/`getCachedStats`؛ `$appends` الرباعية تفرض توليد رابطي `cover_url`/`file_url` في كل تسلسل.

---

## 5. الملفات المسلَّمة

| الملف | الوصف |
|---|---|
| `docs/كشف-Audio/inherited.md` | جدول «الموروث — لا يُنسخ» الكامل، تطور سطح الوراثة عبر 11 نسخة، تحليل الخصوصيات، المخاطر، وفهرس الأدلة |
| `docs/كشف-Audio/agents/A2/report.md` | هذا التقرير |

---

## 6. الالتزامات والحدود

- لم يُعدَّل `Entity.php` ولا `Audio.php` ولا أي مستودع؛ كل أوامر git قراءة.
- لم يُفتح `Book`/`Manuscript`/`Video`/`ContentNode`/`AudioSegment` ككشف مستقل. الاستشهاد بـ`Video.audio_id` من ملف الهجرة، وبـ`AudioSegment` من نص `Audio.php` التاريخي وإشارة الـseeder فقط.
- لم يُتحقق من وجود صفوف `audio` في `content_nodes` ولا من بقاء جدول `audio_segments`؛ ذلك لـA3/A6.
- `inherited.md` هو المرجع التفصيلي؛ هذا التقرير ملخص تنفيذي.

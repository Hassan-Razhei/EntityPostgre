# تقرير الوكيل V1 — كشف `app/Models/Video.php`

> النطاق: `app/Models/Video.php` فقط، عبر المستودعات الثلاثة `zaidd` و`hassan` و`postgre`.
> لم يُفتح أو يُحلَّل أي من `Book`/`Manuscript`/`Audio`/`ContentNode`/`VideoSegment`، ولم يُعدَّل أي مستودع.
> التسليمات: `docs/كشف-Video/versions.json`، `docs/كشف-Video/evolution.csv`، `docs/كشف-Video/النسخ/*.php` (10)، وهذا التقرير.

## 0. الملخص التنفيذي

| البند | النتيجة |
|---|---|
| المراجع المحصورة | **34** مرجعاً (zaidd 13، hassan 14، postgre 7) |
| مراجع تحتوي `app/Models/Video.php` | **34/34** |
| blobs فريدة تاريخية | **10** (لا رؤوس فقط) |
| أقدم نسخة | `fecf461e…` — 2025-12-26T18:01:47+03:00 — «Initial commit» |
| أحدث نسخة | `7061f47c…` — 2026-11-30T00:28:39+03:00 — «مواءمة المصانع والنماذج…» |
| `extends Entity` | في **10/10** |
| الجدول | `videos` في **10/10**، لم يتغيّر |
| `audio_id` / `audio()` | **0/10** — لم يظهرا أبداً |
| `children()` / `VideoSegment` محلياً | ظهرا 2026-01-12، واختفيا 2026-09-30 |
| `segments()` | **0/10** — لم تُعلن قط |
| accessors المدة | ظهرت 2026-11-30 فقط (`duration`) |
| traits محلية | `HybridRelations` في 3 نسخ فقط (2026-01-12 → 2026-09-30) |
| مسار بديل/إعادة تسمية | **لا يوجد** |

سلسلة الأسلاف خطية بلا تفرّع: كل blob له أب واحد هو الـblob السابق مباشرة (`versions.json → versions[].diff_from_previous`)، ما يجعل ترتيب «الأقدم/الأحدث» قطعياً لا اجتهادياً.

## 1. الحصر والمنهج

### 1.1 عدد المراجع

`refs.json` (المُتحقَّق منه في `refs.md`) يحوي 34 مدخلاً: zaidd 13، hassan 14، postgre 7. كل مدخل فُحص بـ`git cat-file -e <commit>:app/Models/Video.php` وكلها ناجحة.

**الأدلة:**
1. `refs.json` → مفاتيح `zaidd` (13)، `hassan` (14)، `postgre` (7)؛ مجموع 34.
2. `refs.md` → عمود «يحتوي Video.php» = «نعم» في 34 صفاً.
3. `refs.json` → `video_paths` = `["app/Models/Video.php"]` في كل مدخل، بلا مسار ثانٍ.

### 1.2 استخراج كل الـblobs (لا الرؤوس فقط)

الأمر المُنفَّذ في كل مستودع:

```bash
git -C <repo>.git rev-list --all --objects -- app/Models/Video.php
```

ثم عُزلت الـblobs بـ`git cat-file -p` وأُزيل التكرار عبر المستودعات الثلاثة. النتيجة: **10 blobs فريدة**.

| المستودع | أسطر `rev-list --objects` | blobs فريدة داخله |
|---|---|---|
| zaidd | 36 | 7 |
| hassan | 41 | 8 |
| postgre | 15 | 3 |
| **الاتحاد** | — | **10** |

**الأدلة:**
1. zaidd: `fecf461e`, `433a234e`, `c5f6cfc5`, `997815ad`, `3324a9d1`, `c6979e83`, `d51763d8` (7).
2. hassan: السبع السابقة + `18a964ad` (8).
3. postgre: `18a964ad`, `2e96f0e2`, `7061f47c` (3) — الأخيران حصريان لـpostgre.
4. `versions.json → blobs_total = 10` و`len(versions) = 10`.

### 1.3 التحقق من عضوية كل مرجع

لكل مرجع: `git rev-list <commit> -- app/Models/Video.php` ثم `rev-parse <c>:app/Models/Video.php`، فبُنيت خريطة «blob → المراجع التي يحتوي تاريخها عليه» (`versions.json → versions[].refs`). لذلك `refs_count` يعبّر عن التاريخ الكامل لا عن الرأس وحده.

**الأدلة:**
1. blob 1 `fecf461e` → 27 مرجعاً (zaidd 13 + hassan 14).
2. blob 7 `d51763d8` → 15 مرجعاً، منها 14 رأياً حالياً.
3. blob 10 `7061f47c` → مرجع واحد فقط: `postgre:refs/heads/EntityAdapter`.

## 2. جدول النسخ العشر

| # | blob | أول ظهور (commit) | التاريخ | المؤلف | refs | repos | LOC | bytes | التصنيف |
|---|---|---|---|---|---|---|---|---|---|
| 1 | `fecf461e931f2489c85fd0380c5e7d0b0153ef6f` | `4434edff5a` | 2025-12-26T18:01:47+03:00 | ZaiddCloud | 27 | zaidd+hassan | 13 | 212 | fillable |
| 2 | `433a234e5c2da8d69d98eb8972b50851d12d1ea0` | `d311744188` | 2025-12-26T21:03:27+03:00 | ZaiddCloud | 27 | zaidd+hassan | 14 | 262 | fillable |
| 3 | `c5f6cfc5a26c41c9ff440a4954919aa17de963f6` | `33a791e93d` | 2025-12-28T19:50:36+03:00 | ZaiddCloud | 19 | zaidd+hassan | 36 | 688 | relations |
| 4 | `997815ada1529e4a26a7fd97d3e437fbb96d70bc` | `4b9a88733c` | 2025-12-28T20:18:46+03:00 | ZaiddCloud | 19 | zaidd+hassan | 22 | 312 | relations |
| 5 | `3324a9d1b0c00eff75c0d11fdb1ff79eaba700d2` | `c6202754af` | 2026-01-12T01:13:53+03:00 | ZaiddCloud | 15 | zaidd+hassan | 31 | 578 | relations |
| 6 | `c6979e83b19cd153a400a68a2b02e8d74d678fed` | `6d387f5d61` | 2026-01-12T17:02:26+03:00 | ZaiddCloud | 15 | zaidd+hassan | 43 | 943 | docblock |
| 7 | `d51763d8792e0210263fad5f6a39bfb33a845ccd` | `4ff4f8515b` | 2026-01-13T18:01:42+03:00 | ZaiddCloud | 15 | zaidd+hassan | 44 | 959 | fillable |
| 8 | `18a964ad75852f795e66ca675a0262505a490bb1` | `ddf0011267` | 2026-09-30T01:33:02+03:00 | Hassan-Razhei | 8 | hassan+postgre | 35 | 693 | use |
| 9 | `2e96f0e275107d05d7f56cfcf01c2e0221a6f9ee` | `91af14faaa` | 2026-10-13T01:42:40+03:00 | Hassan-Razhei | 5 | postgre | 36 | 711 | fillable |
| 10 | `7061f47ca38c5a3a5a3cc05dbbcd3003c3baf312` | `651b24e291` | 2026-11-30T00:28:39+03:00 | ZaiddCloud | 1 | postgre | 51 | 1187 | accessors |

**الأدلة:**
1. `docs/كشف-Video/النسخ/fecf461e…php` (13 سطراً) و`…/7061f47c…php` (51 سطراً) — أقصى الطرفين.
2. `evolution.csv` → 10 صفوف، وأعمدة `first_date`/`first_commit`/`refs_count`.
3. `versions.json → versions[*].first_seen` يحوي commit/تاريخ/مؤلف/بريد/رسالة كل نسخة.

## 3. الهوية: `extends Entity` والجدول

كل النسخ العشر تُعلن `class Video extends Entity` و`protected $table = 'videos'` دون استثناء. لا `$connection`، ولا `$primaryKey`، ولا `$guarded`.

**الأدلة:**
1. أقدم نسخة: `النسخ/fecf461e….php:5` → `class Video extends Entity`، وسطر 7 → `protected $table = 'videos';`.
2. نسخة الوسط: `النسخ/c5f6cfc5….php:5` و`:7`.
3. نسخة postgre الأولى: `النسخ/18a964ad….php:18` و`:20`.
4. أحدث نسخة: `النسخ/7061f47c….php:18` و`:20`.
5. `versions.json → answers.extends_entity_all_versions = true` و`table = "videos (ثابت في 10/10)"`.

## 4. العلاقات المحلية: ظهورها واختفاؤها

### 4.1 `versions()` و`authors()` — 2025-12-28 فقط

النسخة 3 أعلنت علاقتين محليتين:

- `versions()` → `morphMany(Version::class, 'versionable')`
- `authors()` → `morphToMany(Author::class, 'authorable')`

ثم حُذفتا في النسخة 4 بعد نقلهما إلى `HasPolymorphicRelations` (حسب رسالة الالتزام `4b9a88733c`)، وبقيت أسطر فارغة.

**الأدلة:**
1. `النسخ/c5f6cfc5….php:24-27` → `public function versions()` و`morphMany(Version::class, 'versionable')`.
2. `النسخ/c5f6cfc5….php:32-35` → `public function authors()` و`morphToMany(Author::class, 'authorable')`.
3. `النسخ/997815ad….php:20-21` → فراغ مكان العلاقتين (لا دوال).
4. `النسخ/d51763d8….php` و`النسخ/7061f47c….php` → لا وجود لـ`versions(` أو`authors(`.

### 4.2 `children()` و`VideoSegment` — 2026-01-12 → 2026-09-30

النسخة 5 أدخلت MongoDB وأعلنت علاقة محلية واحدة:

```php
public function children()
{
    return $this->hasMany(VideoSegment::class, 'video_id', 'id');
}
```

بقيت في النسختين 6 و7، ثم أُزيلت في النسخة 8 (2026-09-30) مع إزالة `HybridRelations`. لم تُعلن `segments()` في أي نسخة.

**الأدلة:**
1. `النسخ/3324a9d1….php:27-30` → `children()` + `hasMany(VideoSegment::class, 'video_id', 'id')`.
2. `النسخ/c6979e83….php:39-42` و`النسخ/d51763d8….php:40-43` → استمرار العلاقة نفسها.
3. `النسخ/18a964ad….php` (كامل الملف) → لا `children` ولا `VideoSegment`؛ آخر إشارة كانت في `d51763d8` (2026-01-13).
4. فحص نصي لكل الـ10: `segments(` → **NONE**؛ `VideoSegment` → 3 نسخ فقط (5،6،7).

### 4.3 `audio_id` و`audio()` — غائبان تماماً

لا يوجد في أي blob:

- `audio_id` في fillable أو أي موضع.
- `audio()` أو `belongsTo(Audio…)` أو أي علاقة محلية نحو `Audio`.
- الكلمة `audio` لا تظهر إلا داخل `audio_codec` في النسخة 10.

**الأدلة:**
1. فحص نصي لكل الـ10: `audio_id` → NONE، `audio(` → NONE، `Audio` → NONE.
2. `versions.json → answers.audio_id = "غير موجود في أي نسخة (0/10)"`.
3. `النسخ/7061f47c….php:31` → `'audio_codec'` فقط، وهو عمود ترميز لا علاقة.
4. حتى في fillable الأكثر توسعاً (14 حقلاً) لا يوجد `audio_id`.

## 5. المدة و accessors

`duration` كان حقلاً عادياً في fillable من النسخة 1 وحتى 9. في النسخة 10 (2026-11-30) حدث تحول ثلاثي:

1. أُضيف `duration_ms` إلى fillable (سطر 27) مع بقاء `duration` (سطر 28).
2. أُضيف `getDurationAttribute()` (أسطر 42-45) و`setDurationAttribute()` (أسطر 47-50).
3. تغيّر docblock من `@property int $duration` إلى `@property int|null $duration_ms` (سطر 10).

الدوال:
```php
public function getDurationAttribute(): ?int
{
    return $this->duration_ms !== null ? (int) round($this->duration_ms / 1000) : null;
}

public function setDurationAttribute($value): void
{
    $this->attributes['duration_ms'] = $value !== null ? (int) round($value * 1000) : null;
}
```

**الأدلة:**
1. `النسخ/7061f47c….php:27-28` → `duration_ms` ثم `duration` في fillable.
2. `النسخ/7061f47c….php:42-50` → الـaccessor والـmutator.
3. `النسخ/2e96f0e2….php:10` → قبلها كان `@property int $duration` فقط.
4. `النسخ/fecf461e….php:10` → `duration` حقل fillable بلا accessor.
5. `versions.json → answers.duration_accessors_first = 7061f47c… (651b24e2, 2026-11-30)`.

## 6. `code` و`status`

- `code`: ظهر في fillable أول مرة في النسخة 7 (2026-01-13) بين `title` و`slug`، واستمر في 8 و9 و10.
- `status`: ظهر في النسخة 9 (2026-10-13) بعد `slug`، واستمر في 10.
- لا accessors ولا قيم افتراضية ولا ثوابت لهما داخل `Video`.

**الأدلة:**
1. `النسخ/d51763d8….php:26` → `'code',` (أول ظهور).
2. `النسخ/18a964ad….php:24` و`النسخ/2e96f0e2….php:24` → استمرار `code`.
3. `النسخ/2e96f0e2….php:26` → `'status',` (أول ظهور).
4. `النسخ/7061f47c….php:24,26` → `code` و`status` معاً في أحدث نسخة.

## 7. الـtraits المحلية

الـtrait الوحيد المستخدم محلياً هو `MongoDB\Laravel\Eloquent\HybridRelations`:

- ظهر في النسخة 5 (`use` في السطر 5، `use HybridRelations;` في السطر 9).
- استمر في 6 (`:5`, `:21`) و7 (`:5`, `:21`).
- اختفى في النسخة 8 (2026-09-30) مع اختفاء `children()`.

`HasPolymorphicRelations` لم يُستخدم محلياً في أي نسخة؛ نُقلت `versions()`/`authors()` إليه خارجياً حسب رسالة الالتزام `4b9a88733c` (النسخة 4)، لكن `Video` نفسه لم يعلن `use HasPolymorphicRelations`.

**الأدلة:**
1. `النسخ/3324a9d1….php:5` و`:9` → أول `use` + `use HybridRelations;`.
2. `النسخ/d51763d8….php:5` و`:21` → آخر نسخة تحمل الـtrait.
3. `النسخ/18a964ad….php:1-5` → لا `use` إطلاقاً بعد `namespace`.
4. فحص نصي لكل الـ10: `HybridRelations` → 3 نسخ فقط؛ `HasPolymorphicRelations` → NONE.

## 8. الـdocblock

أُضيف docblock كامل في النسخة 6 (2026-01-12) بعشرة `@property`، واستمر في 7 و8 و9، وعُدّل في 10 باستبدال `duration` بـ`duration_ms`.

**الأدلة:**
1. `النسخ/c6979e83….php:7-18` → 10 أسطر `@property` (id/title/slug/duration/format/description/cover_path/file_path/created_at/updated_at).
2. `النسخ/fecf461e….php:1-5` و`النسخ/3324a9d1….php:1-7` → لا docblock قبل النسخة 6.
3. `النسخ/7061f47c….php:10` → `@property int|null $duration_ms`.
4. `versions.json → versions[5].docblock = true` مقابل `versions[4].docblock = false`.

## 9. تطوّر fillable

لا حذف أي حقل من fillable في أي نسخة؛ التوسع فقط:

| النسخة | العدد | الإضافة |
|---|---|---|
| 1 | 6 | title, slug, duration, format, created_at, updated_at |
| 2 | 9 | description, cover_path, file_path |
| 3-6 | 9 | لا تغيير (إعادة تنسيق فقط) |
| 7 | 10 | code |
| 8 | 10 | لا تغيير (إزالة trait/علاقة فقط) |
| 9 | 11 | status |
| 10 | 14 | duration_ms, video_codec, audio_codec |

**الأدلة:**
1. `النسخ/fecf461e….php:9-12` → 6 حقول.
2. `النسخ/433a234e….php:9-13` → 9 حقول.
3. `النسخ/2e96f0e2….php:22-34` → 11 حقلاً.
4. `النسخ/7061f47c….php:22-37` → 14 حقلاً.

## 10. المسار وإعادة التسمية

لا مسار بديل ولا إعادة تسمية:

- `git rev-list --all --objects` في المستودعات الثلاثة يُظهر `app/Models/Video.php` فقط لكل blobs النموذج.
- `git log --all --diff-filter=R -- '*Video.php'` في المستودعات الثلاثة → **صفر نتائج**.
- لا `app/Models/Video/Video.php` ولا `app/Video.php` ولا أي مسار آخر.

**الأدلة:**
1. قائمة objects في zaidd: `3324a9d1… app/Models/Video.php` … `fecf461e… app/Models/Video.php` (المسار نفسه لكل blob).
2. hassan: `18a964ad… app/Models/Video.php` هو المسار الوحيد للـmodel.
3. postgre: `7061f47c…`, `2e96f0e2…`, `18a964ad…` كلها تحت `app/Models/Video.php`.
4. `versions.json → answers.alternate_path` ينص على عدم وجود بديل.

## 11. إجابات الأسئلة المطلوبة صراحةً

1. **هل `class Video extends Entity` في كل النسخ؟** نعم، 10/10. الأدلة: `fecf461e:5`، `c5f6cfc5:5`، `18a964ad:18`، `7061f47c:18`.
2. **اسم الجدول `videos`؟ هل تغيّر؟** نعم `videos`، ولم يتغيّر في أي نسخة. الأدلة: `fecf461e:7`، `997815ad:7`، `18a964ad:20`، `7061f47c:20`.
3. **هل ظهر `audio_id` أو `audio()` أو أي علاقة محلية؟ متى؟** لا `audio_id` ولا `audio()` في أي نسخة. العلاقات المحلية الوحيدة تاريخياً: `versions()`/`authors()` (2025-12-28 → 2025-12-28) و`children()` (2026-01-12 → 2026-09-30). الأدلة: فحص `audio_id`/`audio(` = NONE؛ `c5f6cfc5:24-35`؛ `3324a9d1:27-30`.
4. **هل ظهرت `children()`/`segments()`/`VideoSegment` محلياً؟ متى اختفت؟** `children()` و`VideoSegment` ظهرا 2026-01-12 (`3324a9d1`)، واختفيا 2026-09-30 (`18a964ad`). `segments()` لم تظهر قط (0/10). الأدلة: `3324a9d1:27-30`، `d51763d8:40-43`، `18a964ad` كامل الملف، فحص `segments(` = NONE.
5. **متى ظهرت accessors المدة؟ `code`/`status`/`duration_ms`؟** accessors المدة: 2026-11-30 (`7061f47c:42-50`). `code`: 2026-01-13 (`d51763d8:26`). `status`: 2026-10-13 (`2e96f0e2:26`). `duration_ms`: 2026-11-30 (`7061f47c:27`).
6. **هل هناك traits محلية (`HybridRelations`؟) ومتى اختفت؟** نعم `HybridRelations` في 5/6/7، واختفت في 8 (2026-09-30). `HasPolymorphicRelations` لم تُستخدم محلياً. الأدلة: `3324a9d1:5,9`، `d51763d8:5,21`، `18a964ad:1-5`.
7. **مسار بديل/إعادة تسمية؟** لا. الأدلة: `rev-list --all --objects` = مسار واحد؛ `--diff-filter=R` = صفر؛ `versions.json → alternate_path`.

## 12. أدلة النفي (نتائج الفحص النصي على الـ10)

| النمط | النتيجة |
|---|---|
| `audio_id` | NONE |
| `audio(` | NONE |
| `Audio` | NONE |
| `segments(` | NONE |
| `HasPolymorphicRelations` | NONE |
| `factory` / `HasFactory` | NONE |
| `VideoSegment` | 3 نسخ: 5، 6، 7 |
| `children(` | 3 نسخ: 5، 6، 7 |
| `HybridRelations` | 3 نسخ: 5، 6، 7 |
| `duration_ms` | نسخة واحدة: 10 |
| `getDurationAttribute` | نسخة واحدة: 10 |
| `status` | نسختان: 9، 10 |
| `code` | 4 نسخ: 7، 8، 9، 10 |

هذه الفحوص أُجريت على محتوى كل blob بعد `cat-file -p`، لا على رؤوس المراجع.

## 13. ملاحظات تسليم للوكلاء الآخرين

- **V2 (الموروث):** من النسخة 4 فصاعداً لا يعلن `Video` أي علاقة محلية (لا `versions`/`authors`)؛ رسالة `4b9a88733c` تقول إنها نُقلت إلى `HasPolymorphicRelations`. يلزم V2 تأكيد ما إذا كان `Entity`/الـtrait يوفّرها، دون افتراض.
- **V3 (المخطط):** `audio_id` لم يُعلن في `Video.php` مطلقاً؛ أي وجود له في migrations مصدره V3 لا هذا الملف. كذلك `status` و`duration_ms` و`video_codec` و`audio_codec` أُضيفت إلى fillable في 2026-10-13 و2026-11-30؛ يلزم التحقق من الأعمدة.
- **V4 (العلاقات):** لا `Video::audio()` ولا `Video::children()` في أحدث نسخة. `children()` علاقة محلية تاريخية فقط (5-7).
- **V5 (المستهلكون):** الحقول الجديدة `code` (2026-01-13)، `status` (2026-10-13)، `duration_ms`/`video_codec`/`audio_codec` (2026-11-30) هي الأكثر احتمالاً لظهور مستهلكين جدد.
- **V6 (التراث):** آخر إشارة محلية إلى `VideoSegment` في `Video.php` هي `d51763d8` (2026-01-13)، وأُزيلت في `18a964ad` (2026-09-30). لا `segments()` في أي نسخة.
- **V7 (المثالي):** لا يُضاف `audio_id` (غير موجود في fillable)، ولا تُضاف `audio()`، ولا أي عضو من `VideoSegment`. العلاقات المحلية المؤكدة تاريخياً هي `versions()`/`authors()` (نسخة 3 فقط) و`children()` (5-7)؛ وأحدث عقد (10) لا يعلن أي علاقة محلية.

## 14. الملفات المنتجة

| الملف | المحتوى |
|---|---|
| `docs/كشف-Video/versions.json` | 10 نسخ + أول ظهور + refs + fillable + diff + إجابات |
| `docs/كشف-Video/evolution.csv` | 10 صفوف، 19 عموداً |
| `docs/كشف-Video/النسخ/<blob>.php` | 10 ملفات PHP مطابقة بايتاً بـ`cat-file -p` |
| `docs/كشف-Video/agents/V1/report.md` | هذا التقرير |

> تحقق: مجموع bytes في `evolution.csv` = 212+262+688+312+578+943+959+693+711+1187 = **6545** بايت، وهو مجموع أحجام الملفات العشرة في `النسخ/`.

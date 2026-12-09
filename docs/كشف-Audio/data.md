# بيانات `Audio`: المصنع والباذر والتقاطع مع المخطط — الوكيل A3

> **النطاق:** `database/factories/AudioFactory.php`، `database/seeders/AudioSeeder.php`، وما يمسّ `Audio` في `DatabaseSeeder`/`EntityRelationsSeeder`/`SeedRealisticData`، وتقاطع أعمدة `audios` مع `$fillable` والاختبارات.
> **المصدر الحالي:** المشروع عند `HEAD = 1d8e483` (2026-11-30).
> **حدود:** لا تحليل لـ`Video`/`ContentNode`/`AudioSegment` كنماذج؛ تُذكر حقولها فقط عند التقاطع. التفاصيل المخططة في `schema.md`.

---

## 0. ملخص تنفيذي

| البند | النتيجة | الدليل |
|---|---|---|
| حقول `AudioFactory::definition()` | **20 حقلاً** | `database/factories/AudioFactory.php:21-42` |
| حالات المصنع | **2**: `published()`، `transcribed()` | `AudioFactory.php:46-59` |
| حالة المصنع المستخدمة في البذر | **لا شيء** منهما | بحث `->published()/->transcribed()` بلا استدعاء |
| `AudioSeeder` | 100 سجل بالحالة الافتراضية | `database/seeders/AudioSeeder.php:17` |
| `EntityRelationsSeeder` | يربط أول 30 صوتياً بوسوم/تصنيفات/مجموعات/سلاسل | `EntityRelationsSeeder.php:45,56-79` |
| `SeedRealisticData` | ينشئ صوتاً واحداً + عقدتين عبر `nodes()` | `SeedRealisticData.php:47-54,115-136` |
| هل يضبط `AudioSegment`؟ | **لا** | `SeedRealisticData` يستخدم `nodes()` لا collection `audio_segments` |
| مفاتيح `$fillable` | **17 مدخلاً / 15 مفتاحاً فريداً** | `app/Models/Audio.php:29-47` |
| مفاتيح بلا عمود | **2**: `duration` (له mutator)، `file_size` (بلا بديل) | القسم 3 |
| أعمدة بلا مفتاح fillable | **36 عموداً** | القسم 3.3 |

---

## 1. `AudioFactory`

**الملف:** `database/factories/AudioFactory.php` — النموذج: `Audio::class` (`:14`).

### 1.1 الحقول (20)

| الحقل | القيمة/الاحتمال | عمود موجود؟ | داخل `$fillable`؟ | الدليل |
|---|---|---|---|---|
| `title` | `faker->unique()->realText(24)` | نعم | نعم | `:18,22` |
| `code` | `optional(0.4)->bothify('AU-####')` | نعم | نعم | `:23` |
| `status` | `'draft'` ثابت | نعم | نعم | `:24` |
| `content_type` | `randomElement(['lecture','sermon','interview','recitation'])` | نعم | **لا** | `:25` |
| `speaker` | `optional(0.8)->name()` | نعم | **لا** | `:26` |
| `episode_number` | `optional(0.4)->numberBetween(1,100)` | نعم | **لا** | `:27` |
| `recording_date` | `optional(0.6)->date()` | نعم | **لا** | `:28` |
| `recording_hijri_year` | `optional(0.5)->numberBetween(1400,1446)` | نعم | **لا** | `:29` |
| `recording_city` | `optional(0.5)->city()` | نعم | **لا** | `:30` |
| `recording_country` | `optional(0.5)->country()` | نعم | **لا** | `:31` |
| `duration_ms` | `numberBetween(180000,3600000)` | نعم | نعم | `:19,32` |
| `format` | `randomElement(['mp3','wav','aac'])` | نعم | نعم | `:33` |
| `bitrate` | `randomElement([128,192,320])` | نعم | نعم | `:34` |
| `sample_rate` | `randomElement([44100,48000])` | نعم | نعم | `:35` |
| `channels` | `randomElement(['mono','stereo'])` | نعم | **لا** | `:36` |
| `file_size_bytes` | `durationMs * 16` | نعم | **لا** | `:37` |
| `transcription_status` | `'not_started'` ثابت | نعم | **لا** | `:38` |
| `segments_count` | `0` ثابت | نعم | **لا** | `:39` |
| `metadata` | `json_encode([])` | نعم | **لا** | `:40` |
| `is_featured` | `false` ثابت | نعم | **لا** | `:41` |

**حقول لا يملؤها المصنع:** `id` (يُولَّد بـ`HasUuids`)، `serial_number` (autoIncrement)، `canonical_urn`، `slug` (يُولَّد في `Entity::booted` — `app/Models/Entity.php:41-60`)، `subtitle`، `series_id`، `event_name`، `recording_location`، `file_path`، `cover_path`، `stream_url`، `external_id`، `file_checksum`، `waveform_data`، `transcriber_id`، `transcription_completed_at`، `book_id`، `language_id`، `abstract`، `description`، `license_type`، `copyright_status`، `created_by`، `views_count`، `plays_count`، `downloads_count`، `deleted_at`.

> **مهم:** كون المصنع يملأ 13 حقلاً خارج `$fillable` **لا يمنع الحفظ**، لأن Laravel يلفّ إنشاء النموذج في `Model::unguarded(...)` — `vendor/laravel/framework/src/Illuminate/Database/Eloquent/Factories/Factory.php:516` (وأيضاً `:390`). لذلك بيانات المصنع تصل كاملة رغم `$fillable` المحدود.

### 1.2 الحالات (states)

| الحالة | الأثر | الدليل |
|---|---|---|
| `published()` | `status='published'` | `:46-49` |
| `transcribed()` | `status='transcribed'` + `transcription_status='final'` + `transcription_completed_at=now()` | `:51-59` |

**هل تُستخدم؟** لا. البحث `grep -rn "->transcribed()\|->published()" database app tests` أعاد تعريفات المصنع فقط (`AudioFactory.php:52` و`VideoFactory.php:55`)، بلا أي استدعاء. كما أن `published()` تضع `status='published'` وهو ضمن `chk_audios_status` (`000022:87`) لكنه **ليس** ضمن حالات `ContentStatus::forAsset('audio')` الست كما يثبت الاختبار `tests/Unit/Enums/ContentStatusIntegrationTest.php:164` — تناقض دلالي محتمل بين المصنع والـEnum.

---

## 2. الباذر

### 2.1 `AudioSeeder`

```php
Audio::factory()->count(100)->create();
```

- الدليل: `database/seeders/AudioSeeder.php:17`.
- يُستدعى في `DatabaseSeeder` بالترتيب قبل `BookSeeder` (`database/seeders/DatabaseSeeder.php:48`).
- لا يضبط `AudioSegment`، ولا علاقات، ولا حالات (`published/transcribed`) — 100 سجل بحالة `draft`.

### 2.2 `EntityRelationsSeeder` (بذر العلاقات)

| البند | القيمة | الدليل |
|---|---|---|
| العدد المستهدف | `Audio::class => 30` | `EntityRelationsSeeder.php:45` |
| الوسوم | 1–3 لكل صوتي عبر `tags()->syncWithoutDetaching` | `:25,58-62` |
| التصنيفات | 1–2 عبر `categories()->syncWithoutDetaching` | `:26,64-68` |
| المجموعات | كل ثالث صوتي (حتمي) | `:71-74` |
| السلاسل | كل خامس صوتي (حتمي) | `:76-79` |
| البذرة العشوائية | `mt_srand(20261130)` لنتيجة تكرارية | `:23,30` |

> يكتب في `taggables`/`categorizables`/`collectables`/`seriables` (بوليمورفية) لا في أعمدة `audios` — عدا `series()` التي قد تكتب `seriables` بينما `audios.series_id` يبقى فارغاً. هذا ازدواج مسار السلسلة المذكور في `schema.md` §10.

### 2.3 `SeedRealisticData` (غير موصول)

| البند | القيمة | الدليل |
|---|---|---|
| إنشاء الصوت | `Audio::create(['title','slug','type'=>'audio','file_path'=>'audio/sample.mp3'])` | `SeedRealisticData.php:47-52` |
| `type` | **ليس عموداً** في `audios` وليس في `$fillable` → يُهمَل بصمت عند `fill()` | `000022:18-74`، `app/Models/Audio.php:29-47` |
| المقاطع | `$audio->nodes()->create([... 'type'=>'track'|'segment', 'start_time'=>0, 'end_time'=>60|1200 ...])` | `:115-136` |
| هل يضبط `AudioSegment`؟ | **لا**: يكتب `content_nodes` عبر `nodes()`، ولا يلمس collection `audio_segments` | `:117,127` |
| هل يُستدعى؟ | **لا**: غير موجود في `DatabaseSeeder` | `grep -n SeedRealisticData database/seeders/DatabaseSeeder.php` → صفر |
| ملاحظة توافق | يستخدم `start_time`/`end_time` بينما `content_nodes` تعرّف `start_ms`/`end_ms` | `000030:43-44` |

**خلاصة البيانات:** لا يوجد أي باذر يكتب في `audio_segments`؛ المقاطع تُبذر (نظرياً) كعقد `content_nodes`. البذر الفعلي اليوم = مصنع فقط.

---

## 3. التقاطع: أعمدة `audios` (49) ↔ `$fillable` (17) ↔ المصنع ↔ الاختبارات

### 3.1 جدول المفاتيح السبعة عشر

| # | مفتاح `$fillable` | عمود في `audios`؟ | المصنع يضبطه؟ | اختبار يعتمده؟ |
|---:|---|---|---|---|
| 1 | `title` | نعم `:21` | نعم `:22` | `tests/Unit/Models/AudioTest.php:17,24` |
| 2 | `code` | نعم `:24` | نعم `:23` | — |
| 3 | `slug` | نعم `:23` | لا (يُولَّد تلقائياً) | `tests/Browser/Studio/StudioReloadTest.php:27-28` (override) |
| 4 | `status` | نعم `:25` | نعم `:24` | `tests/Unit/Enums/ContentStatusIntegrationTest.php:409` |
| 5 | `duration_ms` | نعم `:38` | نعم `:32` | `tests/Feature/Factories/FactorySmokeTest.php:93` |
| 6 | `duration` | **لا** | لا | `AudioTest.php:26`، `FactorySmokeTest.php:91`، `EntityLifecycleObserverTest.php:139` |
| 7 | `bitrate` | نعم `:47` | نعم `:34` | `AudioTest.php:28`، `FactoryGenerationTest.php:24` |
| 8 | `sample_rate` | نعم `:48` | نعم `:35` | `AudioTest.php:29` |
| 9 | `format` | نعم `:46` | نعم `:33` | `FactoryGenerationTest.php:23` |
| 10 | `bitrate` (**مكرر**) | نعم | نعم | — |
| 11 | `sample_rate` (**مكرر**) | نعم | نعم | — |
| 12 | `file_size` | **لا** | لا | — |
| 13 | `description` | نعم `:61` | لا | — |
| 14 | `cover_path` | نعم `:42` | لا | — |
| 15 | `file_path` | نعم `:41` | لا | `SeedRealisticData.php:51` (غير موصول) |
| 16 | `created_at` | نعم `:72` | لا | — |
| 17 | `updated_at` | نعم `:73` | لا | — |

**الأدلة:** `app/Models/Audio.php:29-47` (المفاتيح)؛ `AudioFactory.php:21-42`؛ الأسطر في الجدول.

### 3.2 المفتاحان بلا عمود

| المفتاح | الحالة | الأثر |
|---|---|---|
| `duration` | **لا عمود**، لكن يوجد `getDurationAttribute()`/`setDurationAttribute()` يحوّلان إلى/من `duration_ms` | `Audio::create(['duration'=>3600])` يعمل ويُخزَّن `3_600_000`؛ `$audio->duration` يُقرأ بالثواني. الدليل: `app/Models/Audio.php:55-63`، والاختبار `FactorySmokeTest.php:91-93` |
| `file_size` | **لا عمود ولا mutator** | أي `Audio::create(['file_size'=>...])` سيضيف `file_size` إلى `$attributes` ثم يُدرجه في `INSERT` → خطأ SQL `unknown column`. لا يوجد مستدعٍ حالياً، لكنه فخّ كامن. الدليل: لا `getFileSizeAttribute` في `app/Models/Audio.php`، والعمود الفعلي `file_size_bytes` (`000022:45`) |

> **المكرران** `bitrate` و`sample_rate` (مرتان في `$fillable`) غير ضارّين وظيفياً لكنهما يفسّران الفارق: **17 مدخلاً = 15 مفتاحاً فريداً**.

### 3.3 الأعمدة الـ36 الغائبة عن `$fillable`

`id, serial_number, canonical_urn, subtitle, content_type, speaker, series_id, episode_number, event_name, recording_date, recording_hijri_year, recording_location, recording_city, recording_country, stream_url, external_id, file_size_bytes, channels, file_checksum, waveform_data, transcription_status, transcriber_id, transcription_completed_at, segments_count, book_id, language_id, abstract, metadata, license_type, copyright_status, created_by, is_featured, views_count, plays_count, downloads_count, deleted_at`

> العدد الدقيق: 49 عموداً − 13 عموداً ممثَّلاً في `$fillable` = **36**.

> الأثر: أي `Audio::create()` عادي لا يستطيع ضبط `content_type`/`speaker`/`series_id`/`transcription_status`/`metadata`/`is_featured`/العدّادات؛ هذه تُضبط فقط عبر المصنع (unguarded) أو عبر إسناد مباشر `$audio->x = ...` ثم `save()`. أما `fill()` فهو الذي يُسقطها.

### 3.4 التقاطع مع المصنع

| الفئة | العدد | الحقول |
|---|---:|---|
| حقول المصنع داخل `$fillable` | 7 | `title, code, status, duration_ms, format, bitrate, sample_rate` |
| حقول المصنع خارج `$fillable` (تعمل بـunguarded) | 13 | `content_type, speaker, episode_number, recording_date, recording_hijri_year, recording_city, recording_country, channels, file_size_bytes, transcription_status, segments_count, metadata, is_featured` |
| أعمدة لا يملؤها المصنع ولا `$fillable` | 23 | الباقي من القائمة أعلاه |

### 3.5 التقاطع مع الاختبارات

| الاختبار | ما يثبته | الدليل |
|---|---|---|
| `tests/Unit/Models/AudioTest.php` | `Audio extends Entity`؛ `duration` alias → ثوانٍ؛ `duration_in_minutes`/`duration_formatted` | `:15-19,24-38,43-50` |
| `tests/Feature/Factories/FactorySmokeTest.php` | `Audio::factory()->create(['duration'=>3600])` → `duration_ms = 3_600_000` | `:91-93` |
| `tests/Unit/Factories/FactoryGenerationTest.php` | المصنع يولّد `format`/`bitrate` غير null | `:21-25` |
| `tests/Unit/Enums/ContentStatusIntegrationTest.php` | قيم `status` في `audios` = 6 حالات ولا `scholarly` | `:164,369-371,409-410` |
| `tests/Unit/Observers/EntityLifecycleObserverTest.php` | `Audio::create(['title','duration'=>100|200])` وتفرّد slug | `:139-142` |
| `tests/Browser/Studio/*` | `Audio::factory()` + عقد `AudioSegment` بـ`audio_id` (لا `Video.audio_id`) | `StudioReloadTest.php:25-44` |

> لا اختبار واحد يختبر `file_size` ولا `disk`/`mime`، ما يطابق غيابها عن المخطط.

---

## 4. تحقق سريع

```bash
php -r '$s=file_get_contents("app/Models/Audio.php"); preg_match("/protected \\\$fillable = \[(.*?)\];/s",$s,$m); preg_match_all("/'"'"'([^'"'"']+)'"'"'/",$m[1],$k); echo count($k[1]),"\n"; print_r($k[1]);'
# 17

grep -nE "\\\$table->" database/migrations/2026_01_01_000022_create_audios_table.php | wc -l
# 49 (بعد استثناء الأسطر غير العمودية يدوياً)

grep -rn "audios" database/migrations | grep -i "audioable\|segment"   # صفر
grep -rn "AudioSegment" database/seeders                                 # صفر
grep -rn "file_size\b" app/Models/Audio.php                              # داخل fillable فقط، بلا mutator
```

---

## 5. خلاصة

1. المصنع غنيّ (20 حقلاً) لكن `$fillable` ضيق (15 مفتاحاً فريداً)؛ الفجوة تعمل فقط بفضل unguarded المصانع.
2. `duration` جسر توافقي عبر mutator؛ `file_size` جسر مفقود → فخّ SQL كامن.
3. البذر الفعلي = 100 سجل عشوائي + 30 ربطاً بوليمورفياً؛ لا حالات مصنع مستخدمة، ولا بذر لمقاطع.
4. لا باذر يلمس `audio_segments`، ولا أحد يضبط `Video.audio_id`.

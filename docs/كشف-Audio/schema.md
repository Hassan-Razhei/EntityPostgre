# مخطط جدول `audios` وتطوّره — الوكيل A3

> **النطاق:** جدول `audios` (وليس `audio`)، الجداول الوسيطة/البوليمورفية التي تخصّ `Audio`، عمود `Video.audio_id`، ومصير `audio_segments`.
> **المصادر:** المستودعات الثلاثة `zaidd` و`hassan` و`postgre` (كل المراجع: 13 + 14 + 7 = 34 مرجعاً)، ومشروع العمل `/home/z/Documents/0-project/EntityAdapter` عند `HEAD = 1d8e483` (2026-11-30).
> **حدود:** لا تحليل لـ`Book`/`Manuscript`/`Video`/`ContentNode`/`AudioSegment` ككشوف مستقلة؛ تُذكر أسماؤها/أعمدتها فقط عند الاقتضاء. لا تعديل على أي مستودع.
> **قاعدة الدليل:** ادعاء حالي `path:line`؛ ادعاء تاريخي `repo@commit:path`.

---

## 0. ملخص تنفيذي

| البند | النتيجة | الدليل |
|---|---|---|
| اسم الجدول | **`audios`** دائماً؛ لم يُنشأ جدول `audio` مطلقاً | القسم 4 |
| عدد أعمدة `audios` النهائية | **49 عموداً** | `database/migrations/2026_01_01_000022_create_audios_table.php:18-74` |
| نسخ المخطط المستقلة | **6 blobs** في جيلين | القسم 3 |
| `Video.audio_id` | `uuid` **nullable**، FK → `audios` بـ**`nullOnDelete`**، أول ظهور `310b7de` (2026-11-29) وفقط على فرع `EntityAdapter` | القسم 5 |
| حذف Audio | **لا يحذف Video**؛ soft-delete لا يمسّ `audio_id`، و`forceDelete` يجعله `NULL` | القسم 5.3 |
| `audio_segments` | **لم يكن جدول SQL قط**؛ كان collection في MongoDB ثم `ContentNode` ثم حُذف الصنف (2026-10-17) | القسم 6 |
| `duration` | عمود SQL **غير موجود**؛ البقاء لـ`duration_ms` في `audios` | القسم 7 |
| `transcription_status` | يعيش في `audios` **وأيضاً** في `content_nodes` بقيمتين مختلفتين | القسم 7 |
| `segments_count` | في `audios` (وفي `videos`)، وليس في `content_nodes`/`content_chunks` | القسم 7 |
| `canonical_urn` | في `audios` **و**`content_nodes`؛ `path` في `content_nodes` فقط | القسم 8 |
| أعمدة الوسائط | كلها داخل `audios`؛ لا جدول وسائط منفصل ولا `disk`/`mime` | القسم 9 |
| مفاتيح `$fillable` بلا عمود | **2**: `duration` (له بديل)، `file_size` (بلا بديل) | `data.md` §3 |

---

## 1. الأعمدة النهائية لجدول `audios` (49)

الملف الحالي: `database/migrations/2026_01_01_000022_create_audios_table.php`، وblob المطابق `842204e` (commit `310b7de`، و`HEAD`).

| # | العمود | النوع (Laravel/PostgreSQL) | Null | Default | قيد/فهرس | التعليق | أول ظهور | السطر |
|---:|---|---|---|---|---|---|---|---|
| 1 | `id` | `uuid` | لا | — | **PK** | المعرّف | `4434edf` | `:18` |
| 2 | `serial_number` | `bigInteger` + `autoIncrement` | لا | تسلسلي | **UNIQUE** | الرقم التسلسلي | `2e61c7e` (SQL خام) | `:19` |
| 3 | `canonical_urn` | `string(255)` | نعم | — | **UNIQUE** + `idx_audios_canonical_urn` | المعرف الكوني | `310b7de` | `:20` |
| 4 | `title` | `string(500)` | لا | — | — | اسم الملف | `4434edf` (كان `string` بلا طول) | `:21` |
| 5 | `subtitle` | `string(500)` | نعم | — | — | العنوان الفرعي | `310b7de` | `:22` |
| 6 | `slug` | `string(255)` | لا | — | **UNIQUE** | المعرف النصي | `4434edf` | `:23` |
| 7 | `code` | `string(50)` | نعم | — | — (فقد فهرسه) | الرمز التحقيقي | `4ff4f851` | `:24` |
| 8 | `status` | `string(30)` | لا | `'draft'` | **CHECK** `chk_audios_status` + فهرسان مركّبان | حالة التسجيل | `91af14f` (enum) ثم `string` في `310b7de` | `:25` |
| 9 | `content_type` | `string(50)` | لا | `'lecture'` | — | نوع المحتوى | `310b7de` | `:28` |
| 10 | `speaker` | `string(255)` | نعم | — | — | المتحدث | `310b7de` | `:29` |
| 11 | `series_id` | `uuid` | نعم | — | **FK** → `series` (`nullOnDelete`) + فهرس مركّب | السلسلة | `310b7de` | `:30` |
| 12 | `episode_number` | `integer` | نعم | — | ضمن `idx_audios_series_episode` | رقم الحلقة | `310b7de` | `:31` |
| 13 | `event_name` | `string(255)` | نعم | — | — | اسم الفعالية | `310b7de` | `:32` |
| 14 | `recording_date` | `date` | نعم | — | — | تاريخ التسجيل | `310b7de` | `:33` |
| 15 | `recording_hijri_year` | `integer` | نعم | — | `idx_audios_year_status` | سنة التسجيل | `310b7de` | `:34` |
| 16 | `recording_location` | `string(255)` | نعم | — | — | مكان التسجيل | `310b7de` | `:35` |
| 17 | `recording_city` | `string(100)` | نعم | — | — | مدينة التسجيل | `310b7de` | `:36` |
| 18 | `recording_country` | `string(100)` | نعم | — | — | دولة التسجيل | `310b7de` | `:37` |
| 19 | `duration_ms` | `bigInteger` | لا | `0` | — | المدة بالمللي ثانية | `310b7de` (بديل `duration`) | `:38` |
| 20 | `file_path` | `string(1000)` | نعم | — | — | مسار الملف | `d311744` | `:41` |
| 21 | `cover_path` | `string(1000)` | نعم | — | — | مسار الغلاف | `d311744` | `:42` |
| 22 | `stream_url` | `string(1000)` | نعم | — | — | رابط البث | `310b7de` | `:43` |
| 23 | `external_id` | `string(255)` | نعم | — | `idx_audios_external_id` | معرّف المنصة | `310b7de` | `:44` |
| 24 | `file_size_bytes` | `bigInteger` | لا | `0` | — | حجم الملف | `310b7de` (بديل `file_size`) | `:45` |
| 25 | `format` | `string(20)` | لا | `'mp3'` | — (فقد فهرسه) | صيغة الملف | `4434edf` | `:46` |
| 26 | `bitrate` | `integer` | نعم | — | — | معدل البت | `4434edf` | `:47` |
| 27 | `sample_rate` | `integer` | نعم | — | — | معدل العينات | `4434edf` | `:48` |
| 28 | `channels` | `string(20)` | لا | `'mono'` | — | عدد القنوات | `310b7de` | `:49` |
| 29 | `file_checksum` | `char(64)` | نعم | — | — | بصمة الملف | `310b7de` | `:50` |
| 30 | `waveform_data` | `jsonb` | نعم | — | — | القمم الترددية | `310b7de` | `:51` |
| 31 | `transcription_status` | `string(30)` | لا | `'not_started'` | **CHECK** `chk_audios_transcription` | حالة التفريغ | `310b7de` | `:52` |
| 32 | `transcriber_id` | `uuid` | نعم | — | **FK** → `users` (`nullOnDelete`) | المفرّغ | `310b7de` | `:53` |
| 33 | `transcription_completed_at` | `timestampTz(6)` | نعم | — | — | اكتمال التفريغ | `310b7de` | `:56` |
| 34 | `segments_count` | `integer` | لا | `0` | — | عدد المقاطع (عدّاد) | `310b7de` | `:57` |
| 35 | `book_id` | `uuid` | نعم | — | **FK** → `books` (`nullOnDelete`) + `idx_audios_book_status` | المصنف المرتبط | `310b7de` | `:58` |
| 36 | `language_id` | `uuid` | نعم | — | **FK** → `languages` (`nullOnDelete`) | اللغة | `310b7de` | `:59` |
| 37 | `abstract` | `text` | نعم | — | — | المستخلص | `310b7de` | `:60` |
| 38 | `description` | `text` | نعم | — | — | الوصف | `d311744` (كان `longText`) | `:61` |
| 39 | `metadata` | `jsonb` | لا | `'{}'` | **GIN** `idx_audios_metadata_gin` (pgsql) | البيانات الوصفية | `310b7de` | `:64` |
| 40 | `license_type` | `string(50)` | لا | `'public_domain'` | — | نوع الترخيص | `310b7de` | `:65` |
| 41 | `copyright_status` | `string(50)` | لا | `'unknown'` | — | حالة حقوق | `310b7de` | `:66` |
| 42 | `created_by` | `uuid` | نعم | — | **FK** → `users` (`nullOnDelete`) | المنشئ | `310b7de` | `:67` |
| 43 | `is_featured` | `boolean` | لا | `false` | — | التسجيل مميز | `310b7de` | `:68` |
| 44 | `views_count` | `integer` | لا | `0` | — | عدد المشاهدات | `310b7de` | `:69` |
| 45 | `plays_count` | `integer` | لا | `0` | — | عدد الاستماعات | `310b7de` | `:70` |
| 46 | `downloads_count` | `integer` | لا | `0` | — | عدد التنزيلات | `310b7de` | `:71` |
| 47 | `created_at` | `timestampTz(6)` | لا | `CURRENT_TIMESTAMP` | — (فقد فهرس `created_at`) | تاريخ الإنشاء | `4434edf` (كان `timestamps()`) | `:72` |
| 48 | `updated_at` | `timestampTz(6)` | لا | `CURRENT_TIMESTAMP` | — | تاريخ التحديث | `4434edf` | `:73` |
| 49 | `deleted_at` | `timestampTz(6)` | نعم | — | Soft Deletes | ختم الحذف | `4434edf` | `:74` |

> **`status`:** العمود `string(30)` وليس `enum`؛ القيم الست (`draft, transcribed, verified, revised, curriculum, published`) يحكمها `CHECK` على `pgsql` فقط (`:87`)؛ على SQLite (بيئة الاختبار) لا يوجد حصر.
> **`transcription_status`:** القيم الأربع (`not_started, in_progress, reviewed, final`) في `CHECK` على `pgsql` فقط (`:88`).

---

## 2. القيود والفهارس والمفاتيح الأجنبية

### 2.1 الفهارس (6 مسمّاة + فريد ضمني + GIN)

| # | الاسم | الأعمدة | النوع | الدليل |
|---:|---|---|---|---|
| 1 | `idx_audios_series_episode` | `(series_id, episode_number)` | btree | `:77` |
| 2 | `idx_audios_content_status` | `(content_type, status)` | btree | `:78` |
| 3 | `idx_audios_book_status` | `(book_id, status)` | btree | `:79` |
| 4 | `idx_audios_year_status` | `(recording_hijri_year, status)` | btree | `:80` |
| 5 | `idx_audios_external_id` | `(external_id)` | btree | `:81` |
| 6 | `idx_audios_canonical_urn` | `(canonical_urn)` | btree | `:82` |
| 7 | `idx_audios_metadata_gin` | `metadata` | GIN (pgsql) | `:89` |
| 8 | ضمني | `serial_number`, `canonical_urn`, `slug` | UNIQUE | `:19-23` |

> **فهارس مفقودة بالمقارنة مع الجيل الأول:** `code` (`4ff4f851` كان `->index()`) و`format` (`4434edf` كان `->index()`) و`created_at` (`4434edf` كان `$table->index('created_at')`). أُسقطت في إعادة كتابة `310b7de`؛ لم يُعوَّض `code` بأي فهرس، و`format`/`status` مغطّى جزئياً بـ`idx_audios_content_status`.

### 2.2 المفاتيح الأجنبية (5، كلها `nullOnDelete`)

| العمود | الهدف | عند الحذف | الدليل |
|---|---|---|---|
| `series_id` | `series(id)` | `SET NULL` | `:30` |
| `transcriber_id` | `users(id)` | `SET NULL` | `:53` |
| `book_id` | `books(id)` | `SET NULL` | `:58` |
| `language_id` | `languages(id)` | `SET NULL` | `:59` |
| `created_by` | `users(id)` | `SET NULL` | `:67` |

> لا `cascadeOnDelete` ولا `restrict` على `audios`؛ ولا FK عكسي إليه إلا `videos.audio_id` (القسم 5).

### 2.3 قيود CHECK (pgsql فقط)

| الاسم | الشرط | الدليل |
|---|---|---|
| `chk_audios_status` | `status IN ('draft','transcribed','verified','revised','curriculum','published')` | `:87` |
| `chk_audios_transcription` | `transcription_status IN ('not_started','in_progress','reviewed','final')` | `:88` |

---

## 3. تطوّر المخطط تاريخياً (6 blobs في جيلين)

### 3.1 خط الزمن

| # | الحدث | التاريخ | المرجع/الـcommit | blob | الأعمدة |
|---:|---|---|---|---|---|
| 1 | إنشاء أولي `create_audio_table.php` (11 عموداً) | 2025-12-26 | `zaidd@4434edf` | `0ffbb69` | id,title,slug,duration,format,bitrate,sample_rate,file_size,created_at,updated_at,deleted_at |
| 2 | + `description`,`cover_path`,`file_path` | 2025-12-26 | `zaidd@d311744` | `cb6b054` | 14 |
| 3 | + `serial_number` (SQL خام) وتصحيح `down()` | 2025-12-28 | `zaidd@2e61c7e` | `1ba13d6` | 15 |
| 4 | + `code` | 2026-01-13 | `zaidd@4ff4f851` | `0902f3c` | 16 |
| 5 | جيل ثانٍ `create_audios_table.php` (إعادة صياغة أصلية) | 2026-09-30 | `hassan@071fc19` | `752f308` | 16 |
| 6 | + `status` كـ`enum` (6 قيم) | 2026-10-13 | `postgre@91af14f` | `7acde7e` | 17 |
| 7 | إعادة كتابة شاملة (49 عموداً) | 2026-11-29 | `postgre@310b7de` | `842204e` | 49 |

**توزيع الـblobs على المراجع:** الجيل الأول `cb6b054` على وسوم `v1.0.0..v1.0.3` فقط؛ `1ba13d6` على `Basics`/`editor`/`BookContents`/`BookEditor`/`IndexedDB`/`Reader`/`Technologies`؛ `0902f3c` على `master`/`TechEnhance`. الجيل الثاني `752f308` على `EntityAuth`/`entity-storage`، و`7acde7e` على `main`/`EntityFront`/`EntityRefactor`/`EntityAISDK`، و`842204e` على `EntityAdapter` **وحده**.
- الأدلة: `git rev-parse <ref>:database/migrations/...` لكل مرجع (سجل التحقق §11)، و`schema.md` للـ`books` يثبت نفس نمط الـblobs.

### 3.2 ما تغيّر فعلياً بين الجيلين

| التغيير | الجيل الأول (حتى `0902f3c`) | الجيل النهائي (`842204e`) | الدليل |
|---|---|---|---|
| `duration` → `duration_ms` | `integer` بالثواني | `bigInteger` بالمللي ثانية | `4434edf:23` مقابل `:38` |
| `file_size` → `file_size_bytes` | `integer` بالكيلوبايت | `bigInteger` بالبايت | `4434edf:29` مقابل `:45` |
| `description` | `longText` | `text` | `d311744` مقابل `:61` |
| `file_path`/`cover_path` | `string(255)` ضمني | `string(1000)` | `d311744` مقابل `:41-42` |
| `status` | غير موجود → `enum` | `string(30)` + CHECK | `91af14f` مقابل `:25` |
| `serial_number` | SQL خام بعد `Schema::create` | تعريف Blueprint أصلي | `2e61c7e` مقابل `:19` |
| `created_at`/`updated_at` | `timestamps()` nullable | `timestampTz(6)` + `useCurrent()` | `4434edf` مقابل `:72-73` |
| تعليقات الأعمدة | لا شيء | تعليق عربي لكل عمود + `comment('الصوتيات')` | `:15-74` |

**صافي الحساب:** 16 (الجيل الثاني الأولي) − 2 (`duration`,`file_size`) + 35 عموداً جديداً = **49**.

### 3.3 ملاحظات على الأخطاء التاريخية

1. `4434edf` كان ينشئ `audios` لكن `down()` يُسقط `audio` (مفرد) — عُدِّل في `2e61c7e`. الدليل: `git show zaidd@4434edf:database/migrations/2025_12_22_232028_create_audio_table.php`.
2. `2e61c7e` استخدم `DB::statement` بلا سطر `use Illuminate\Support\Facades\DB;` اعتماداً على alias الافتراضي للـFacade؛ أضافت إعادة الكتابة `310b7de` الاستيراد الصريح (`:6`) — تحسين أسلوبي لا إصلاح خطأ.
3. ملف `2025_12_28_180533_add_serial_number_to_entities_tables.php` أُضيف ثم حُذف في `2e61c7e` وطُويت وظيفته داخل المهاجرات الأصلية؛ كان يذكر `audios` صراحة ضمن 4 جداول. الدليل: `git show zaidd@2e61c7e^:database/migrations/2025_12_28_180533_add_serial_number_to_entities_tables.php`.

---

## 4. اسم الجدول: `audios` أم `audio`؟

**الحكم: `audios` حصراً، ولم يوجد جدول `audio` قط.**

1. كل `Schema::create` في كل المراجع الثلاثة يستهدف `'audios'`؛ بحث شامل `git grep -E "Schema::(create|table)\('audio'"` على كل المراجع أعاد **صفراً**. (سجل التحقق §11.2)
2. اسم الملف التاريخي `create_audio_table.php` (مفرد) لا يطابق اسم الجدول؛ والملف الحالي `create_audios_table.php` (جمع). الدليل: `2025_12_22_232028_create_audio_table.php` مقابل `2026_01_01_000022_create_audios_table.php`.
3. الموديل يعلن `protected $table = 'audios';` في كل النسخ التي تعلنه: `zaidd@master:app/Models/Audio.php:29`، `postgre@EntityAdapter:app/Models/Audio.php:27`، والمشروع الحالي `app/Models/Audio.php:26`.
4. الاستثناء الوحيد كان `down()` في `4434edf` (يسقط `audio`) — خطأ وليس جدولاً؛ عُدِّل في `2e61c7e`.
5. `AudioSegment` في عصر MongoDB كان collection باسم `audio_segments` لا جدولاً؛ والدليل `zaidd@master:app/Models/AudioSegment.php:25`. (القسم 6)

**أثر الاسم المفرد:** اسم morph هو `audio` (في `morphMap` وقيود `content_nodes`/`versions`/`knowledge_links`)، وهو شيء ثالث مختلف عن اسم الجدول. الأدلة: `database/migrations/2026_01_01_000030_create_content_nodes_table.php:89`، `.../000024_create_versions_table.php:58`، `.../000046_create_knowledge_links_table.php:52-53`.

---

## 5. حالة `Video.audio_id`

### 5.1 التعريف الحالي

```php
$table->foreignUuid('audio_id')->nullable()->constrained('audios')->nullOnDelete()->comment('المسار الصوتي');
$table->index(['audio_id', 'status'], 'idx_videos_audio_status');
```

| الخاصية | القيمة | الدليل |
|---|---|---|
| النوع | `uuid` (`foreignUuid`) | `database/migrations/2026_01_01_000023_create_videos_table.php:65` |
| Nullable | **نعم** | `:65` |
| FK | `audios(id)` | `:65` |
| عند الحذف | **`nullOnDelete` = `ON DELETE SET NULL`** | `:65` |
| الفهرس | `idx_videos_audio_status (audio_id, status)` | `:87` |
| الترتيب | بعد `transcription_completed_at` وقبل `book_id` | `:64-66` |

### 5.2 أول ظهور ونطاقه

| الحدث | التاريخ | الدليل |
|---|---|---|
| أول وأوحد ظهور | 2026-11-29 | `postgre@310b7de:database/migrations/2026_01_01_000023_create_videos_table.php:65` |
| موجود في | فرع `EntityAdapter` فقط | `git branch -a --contains 310b7de` → `EntityAdapter` |
| غائب عن 6 مراجع postgre أخرى | `EntityAuth`, `entity-storage`, `EntityFront`, `main`, `EntityRefactor`, `EntityAISDK` | `git show <ref>:...videos... | grep -c audio_id` = `0` |
| غائب عن الجيل القديم كلياً | `zaidd`/`hassan` (كل المراجع) | جدول `videos` القديم لا يحوي `audio_id` ولا `audio_codec`؛ `zaidd@4434edf:database/migrations/2025_12_22_225756_create_videos_table.php` |

> أي أن `Video.audio_id` **ليس تراثاً**، بل إضافة معمارية حديثة وُلدت مع إعادة كتابة مخطط `audios` نفسها (`310b7de`)، ولم تُدمج في `main` بعد.

### 5.3 أثر حذف Audio على Video

1. `Audio` يستخدم `SoftDeletes` (`database/migrations/2026_01_01_000022_create_audios_table.php:74` + `app/Models/Entity.php:31`)، فـ`$audio->delete()` يكتب `deleted_at` فقط، و**لا يمسّ `videos.audio_id`** ولا يُشغّل أي إجراء FK.
2. الحذف النهائي `forceDelete()` يُنفّذ `ON DELETE SET NULL` → يصبح `videos.audio_id = NULL`، ويبقى صف `videos` كاملاً (لا حذف متسلسل ولا منع).
3. لا يوجد قيد `restrict` على `videos.audio_id`، فلا يمنع حذف Audio.
4. على مستوى النموذج: `Video` في المشروع الحالي لا يعلن `audio_id` في `$fillable` ولا علاقة `audio()` — البحث `grep -n "audio" app/Models/Video.php` أعاد `audio_codec` فقط (`:31`). و`Audio` لا يعلن `videos()`. أي أن العمود قائم في القاعدة بلا طرف علاقة في الكود (تفصيله عند A4).

### 5.4 هل يُبذر `audio_id`؟

لا. `VideoFactory` لا يضبطه (`database/factories/VideoFactory.php` — لا ذكر لـ`audio_id`)، و`VideoSeeder` كذلك. الاختبارات الوحيدة التي تضبط `audio_id` تفعل ذلك على `ContentNode`/`AudioSegment` لا على `Video` (مثال: `tests/Browser/Studio/StudioReloadTest.php:33`).

---

## 6. مصير `audio_segments`

**الحكم: لم يكن جدول SQL في أي مرجع؛ ثم صار جدولاً منطقياً على `content_nodes`؛ ثم حُذف الصنف تماماً.**

### 6.1 المراحل الثلاث

| المرحلة | التمثيل | التخزين | الدليل |
|---|---|---|---|
| 1. MongoDB | `AudioSegment extends Model` | collection `audio_segments` | `zaidd@master:app/Models/AudioSegment.php:22-25` (`$connection='mongodb'`، `$collection='audio_segments'`) |
| 2. PostgreSQL عبر ContentNode | `AudioSegment extends ContentNode` | **لا جدول خاص**؛ يكتب في `content_nodes` بـ`entity_type='audio'` و`type='segment'` | `postgre@EntityAuth:app/Models/AudioSegment.php:8-35` |
| 3. الحذف | لا صنف | — | `refs.json` → `app/Models/AudioSegment.php: null` في `EntityRefactor` (2026-10-17) و`EntityAISDK` و`EntityAdapter`؛ والمشروع الحالي `ls app/Models/AudioSegment.php` → غير موجود |

### 6.2 أدلة إضافية على غياب الجدول

1. بحث أسماء الملفات: لا يوجد `database/migrations/*segment*` في أي من المستودعات الثلاثة (`git log --all -- 'database/migrations/*segments*'` بلا نتائج).
2. بحث المحتوى: كلمة `segments` في مهاجرات المشروع الحالي لا تظهر إلا كعمود عدّاد `segments_count` في `audios` و`videos`; لا `CREATE TABLE audio_segments`.
3. `MongoIndexSeeder` ما زال ينشئ فهرساً على `$db->audio_segments` (`database/seeders/MongoIndexSeeder.php:27-31`) — أثرٌ متبقٍّ من المرحلة 1 رغم حذف الصنف.
4. في مرحلة `ContentNode`، لم يُضف عمود `audio_id` إلى `content_nodes`؛ `AudioSegment::getAudioIdAttribute()` كان يقرأ `entity_id` (`postgre@EntityAuth:app/Models/AudioSegment.php:23-26`). لكن `ContentNode::$fillable` ما زال يضم `audio_id` و`video_id` و`duration` (`app/Models/ContentNode.php:66-68`) مع أنها **ليست أعمدة** في `content_nodes` (`000030:26-59`).

### 6.3 أعمدته

- في MongoDB: بلا مخطط مُهاجر؛ الحقول مستنتجة من الاستخدام فقط (`audio_id`, `order`) — `MongoIndexSeeder.php:28-29`.
- في `content_nodes`: الأعمدة هي أعمدة `content_nodes` نفسها، أهمها `entity_type`, `entity_id`, `type`, `start_ms`, `end_ms`, `order`, `content_json` (`000030:28-53`). **ليست** أعمدته الخاصة.

> لا يُحلَّل `AudioSegment` كصنف هنا (ملكية A6)؛ هذا القسم يثبت **غياب الجدول** فقط.

---

## 7. أين تعيش حقول المحتوى فعلاً: `duration` / `transcription_status` / `segments_count` / `segments`

| الحقل | `audios` | `content_nodes` | `content_chunks` | الحكم |
|---|---|---|---|---|
| `duration` | **لا** (أُزيل في `310b7de`) | **لا** | **لا** | لا عمود SQL باسم `duration` في أي جدول؛ المكافئ `duration_ms` في `audios`، و`ContentNode` يعرض `duration` كـappends فقط |
| `duration_ms` | **نعم** `bigInteger default 0` (`000022:38`) | لا | لا | يعيش في `audios` (و`videos`) حصراً |
| `transcription_status` | **نعم** `string(30) default 'not_started'` (`:52`) | **نعم** `string(30) default 'draft'` (`000030:57`) | لا | **يعيش في الاثنين بقيمتين مختلفتين** |
| `segments_count` | **نعم** `integer default 0` (`:57`) | لا | لا | عدّاد على الأصل نفسه |
| `segments` | **لا** | **لا** | **لا** | لا عمود بهذا الاسم في أي مخطط؛ المقاطع إما JSON داخل `content_json` أو صفوف `content_nodes` |
| `start_ms`/`end_ms` | لا | **نعم** (`000030:43-44`) | لا | توقيت المقاطع في `content_nodes` |

**أدلة الحسم:**
1. `grep -rn "duration" database/migrations | grep -v duration_ms` → صفر؛ أي لا عمود `duration` في المشروع الحالي.
2. `grep -rn "segments" database/migrations` → نتيجتان فقط: `segments_count` في `audios` و`videos`.
3. `content_chunks` أعمدته: `content`, `chunk_index`, `hierarchy_path`, `estimated_tokens`, `embedding`, `content_hash`, `metadata` — بلا `duration` ولا `transcription` ولا `segments` (`2026_11_26_220215_create_content_chunks_table.php:17-33`).
4. تناقض القيم: `chk_audios_transcription` يسمح (`not_started, in_progress, reviewed, final`) بينما `chk_transcription_status` في `content_nodes` يسمح (`draft, in_progress, transcribed, verified, published`) — تقاطع قيمهم = `{in_progress}` فقط. الأدلة: `000022:88` مقابل `000030:92`.

> **الخلاصة:** `duration_ms` و`segments_count` حصرياً في `audios`؛ `transcription_status` مزدوج بأصلين مختلفين؛ لا وجود لعمود `duration` ولا `segments`.

---

## 8. `canonical_urn` و`path`: `audios` أم `content_nodes`؟

| العمود | `audios` | `content_nodes` | الحكم |
|---|---|---|---|
| `canonical_urn` | **نعم** `string(255) nullable unique` + فهرس (`000022:20,82`) | **نعم** `string(255) nullable unique` + فهرس (`000030:27,71`) | **مزدوج**: لكل أصل URN، ولكل عقدة URN مستقل |
| `path` | **لا** | **نعم**: `text` لغير pgsql (`000030:31-33`)، و`LTREE` + GIST على pgsql (`:77,93`) | **في `content_nodes` فقط** |

1. لا أثر لـ`path` في مهاجرة `audios`: `grep -n "'path'" 2026_01_01_000022_create_audios_table.php` → صفر (رغم وجود `file_path`/`cover_path`).
2. `canonical_urn` أُضيف إلى `audios` في `310b7de` فقط؛ الجيلان السابقان لم يحوياه (`4434edf` و`752f308`).
3. `path` في `content_nodes` يُبنى كـ`LTREE` عند pgsql ويُفهرَس GIST؛ هذا يجعل الشجرة الهرمية مسؤولية العقد لا الأصل.

**أثر على `Audio`:** `Audio` لا يملك مساراً هرمياً؛ تسلسل المقاطع يُستمد من `content_nodes.start_ms` أو من `content_json`، لا من عمود على `audios`.

---

## 9. أعمدة الوسائط: في `audios` أم جدول منفصل؟

**كلها داخل `audios`؛ لا جدول وسائط منفصل، ولا أعمدة `disk`/`mime`/`size` مجرّدة.**

| العمود المطلوب | أين يعيش | الدليل |
|---|---|---|
| `file_path` | `audios` `string(1000)` | `000022:41` |
| `disk` | **غير موجود** في أي مخطط | `grep -rn "disk" database/migrations` → صفر |
| `mime`/`mime_type` | **غير موجود** | `grep -rn "mime" database/migrations` → صفر |
| `size` | اسمه `file_size_bytes` `bigInteger` | `000022:45` |
| `stream_url` | `audios` `string(1000)` | `000022:43` |
| `cover_path` | `audios` `string(1000)` | `000022:42` |
| `format`/`bitrate`/`sample_rate`/`channels`/`file_checksum`/`waveform_data` | `audios` | `000022:46-51` |
| `external_id` | `audios` | `000022:44` |

1. لا مهاجرة `media`/`attachments`/`files` في المشروع: `ls database/migrations | grep -i media` → صفر.
2. بحث `disk|mime` في كل المهاجرات → صفر، أي لا استخدام لـSpatie MediaLibrary أو ما يشبهه.
3. الجيل الأول كان يحوي نفس الثلاثي (`file_path`,`cover_path`,`file_size`) داخل `audios`، فلم يُفصل يوماً (`zaidd@master:...create_audio_table.php`).

> **ملاحظة:** غياب `disk`/`mime` يعني أن مسار التخزين مُضمَّن في `file_path` نفسه، ونوع الملف يُستنتج من `format` لا من `mime`.

---

## 10. الجداول الوسيطة والبوليمورفية المرتبطة بـ`Audio`

**لا يوجد جدول `audioables` ولا أي جدول وسيط خاص بـAudio.**

### 10.1 الجسور العامة (بـ`entity_type`)

| الجدول | أعمدة الربط | الدليل |
|---|---|---|
| `authorables` | `author_id`, `authorable_type`, `authorable_id`, `is_primary` | `2026_01_01_000013_create_authorables_table.php:14-21` |
| `categorizables` | `category_id`, `entity_type`, `entity_id` | `2026_01_01_000028_create_categorizables_table.php:14-21` |
| `taggables` | `tag_id`, `entity_type`, `entity_id` | `2026_01_01_000029_create_taggables_table.php` |
| `collectables` | `collection_id`, `entity_type`, `entity_id`, `order_column` | `2026_01_01_000030_create_collectables_table.php` |
| `seriables` | `series_id`, `entity_type`, `entity_id`, `position` | `2026_01_01_000031_create_seriables_table.php:14-19` |

### 10.2 جداول بوليمورفية تشير إلى `audio` بالاسم

| الجدول | الأعمدة | هل `audio` مسموح بقيد DB؟ | الدليل |
|---|---|---|---|
| `content_nodes` | `entity_type`, `entity_id` | **نعم** (`chk_entity_type`) | `000030:89` |
| `versions` | `versionable_type`, `versionable_id` | **نعم** (`chk_versions_type`) | `000024:58` |
| `knowledge_links` | `source_type/source_id`, `target_type/target_id` | **نعم** (قيدان) | `000046:52-53` |
| `comments` | `entity_type`, `entity_id` | لا قيد (عام) | `000034` |
| `notes` | `entity_type`, `entity_id` | لا قيد | `000035` |
| `activities` | `entity_type`, `entity_id` | لا قيد | `000036` |
| `deletions` | `entity_type`, `entity_id` | لا قيد | `000037` |
| `reading_positions` | `entity_type`, `entity_id` | لا قيد | `000041` |

> **ملاحظتان:** (1) `audios.series_id` FK مباشر **بالإضافة** إلى `seriables` العام — ازدواج مسار للسلسلة. (2) كل الجسور بلا FK إلى `audios` (بوليمورفية)، فحذف Audio لا ينظّفها تلقائياً؛ التنظيف مسؤولية التطبيق/`Deletion` snapshot (`000037`).

**أدلة الغياب:**
1. `ls database/migrations | grep -i audioable` → صفر.
2. `grep -rn "'audio'" database/migrations` → 4 نتائج فقط، كلها قيود `content_nodes`/`versions`/`knowledge_links`، ولا ذكر لجدول وسيط.
3. `git grep -l "audios"` على كل مهاجرات `zaidd@master`/`hassan@master` → مهاجرة واحدة فقط (`create_audio_table.php`)، أي لم تُضف أي مهاجرة وسيطة لاحقاً.

---

## 11. أوامر التحقق (قابلة للتشغيل)

```bash
# 11.1 عدد الأعمدة الحالي
grep -nE "\\\$table->" database/migrations/2026_01_01_000022_create_audios_table.php

# 11.2 لا جدول audio مفرد في أي مرجع
for r in zaidd hassan postgre; do
  for ref in $(git --git-dir=/tmp/opencode/audio-scope/$r.git for-each-ref --format='%(refname)'); do
    git --git-dir=/tmp/opencode/audio-scope/$r.git grep -nE "Schema::(create|table)\('audio'" "$ref" -- database/migrations
  done
done   # → لا نتائج

# 11.3 blobs المخطط عبر المراجع
for r in zaidd hassan; do
  for ref in refs/tags/v1.0.0 refs/tags/Basics refs/heads/master; do
    git --git-dir=/tmp/opencode/audio-scope/$r.git rev-parse "$ref:database/migrations/2025_12_22_232028_create_audio_table.php"
  done
done

# 11.4 audio_id موجود في مرجع واحد فقط
for ref in refs/heads/EntityAuth refs/heads/main refs/heads/EntityAdapter; do
  git --git-dir=/tmp/opencode/audio-scope/postgre.git show "$ref:database/migrations/2026_01_01_000023_create_videos_table.php" | grep -c audio_id
done   # → 0, 0, 2

# 11.5 لا جدول audio_segments
grep -rn "segments" database/migrations
git --git-dir=/tmp/opencode/audio-scope/zaidd.git log --all --oneline -- 'database/migrations/*segments*'   # → صفر
```

---

## 12. خلاصة الأحكام

1. الجدول `audios` دائماً؛ `audio` اسم morph فقط (وخطأ `down()` تاريخي).
2. `audios` = 49 عموداً؛ 5 FKs كلها `nullOnDelete`؛ CHECKs على pgsql فقط.
3. `Video.audio_id` = `uuid nullable` + `nullOnDelete` + فهرس مركّب، وُلد في `310b7de` على فرع `EntityAdapter` وحده.
4. حذف Audio: soft-delete لا يمسّ Video؛ `forceDelete` → `SET NULL` (لا cascade/restrict).
5. `audio_segments` لم يكن جدول SQL؛ Mongo → `ContentNode` → محذوف.
6. `duration_ms`/`segments_count` في `audios`؛ `transcription_status` في `audios` و`content_nodes` بقيم متعارضة؛ لا `duration` ولا `segments`.
7. `canonical_urn` مزدوج، `path` في `content_nodes` فقط.
8. الوسائط كلها أعمدة في `audios`، بلا `disk`/`mime`.

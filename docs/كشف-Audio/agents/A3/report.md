# تقرير الوكيل A3 — مخطط `audios` وبياناته

> **النطاق المنفَّذ:** مخطط جدول `audios`/`audio` تاريخياً، الجداول الوسيطة، `Video.audio_id`، `audio_segments`، المصنع والباذر، وتقاطع `$fillable` ↔ الأعمدة ↔ الاختبارات.
> **المصادر:** `zaidd` (13 مرجعاً)، `hassan` (14)، `postgre` (7)، والمشروع عند `HEAD = 1d8e483` (2026-11-30).
> **المخرجات:** `docs/كشف-Audio/schema.md`، `docs/كشف-Audio/data.md`، وهذا التقرير.
> **الالتزام:** لم يُعدَّل أي ملف خارج المخرجات، ولم يُحلَّل أي نموذج شقيق ككشف.

---

## 1. الأجوبة المباشرة المطلوبة

| السؤال | الجواب | الدليل المركزي |
|---|---|---|
| عدد أعمدة `audios` النهائية | **49** | `database/migrations/2026_01_01_000022_create_audios_table.php:18-74` |
| اسم الجدول | **`audios`** دائماً؛ لا جدول `audio` في أي مرجع | بحث `Schema::create('audio'` على 34 مرجعاً → صفر |
| `Video.audio_id` | `uuid` **nullable**، FK → `audios`، **`nullOnDelete`**، فهرس `(audio_id,status)` | `2026_01_01_000023_create_videos_table.php:65,87` |
| أثر حذف Audio على Video | soft-delete: **لا شيء**؛ `forceDelete`: `audio_id → NULL`، الصف يبقى. لا cascade ولا restrict | `000022:74` + `000023:65` |
| `audio_segments` | **لم يكن جدول SQL**؛ collection Mongo ثم `ContentNode` ثم حُذف الصنف (2026-10-17) | `zaidd@master:app/Models/AudioSegment.php:24-25`، `postgre@EntityAuth:...:8`، `refs.json` |
| أين `duration` | لا عمود باسمه؛ العمود `duration_ms` في `audios` فقط | `000022:38`؛ `grep duration` بلا `_ms` → صفر |
| أين `transcription_status` | في `audios` (default `not_started`) **و**`content_nodes` (default `draft`) بقيم CHECK مختلفة | `000022:52,88` مقابل `000030:57,92` |
| أين `segments_count` | في `audios` (و`videos`)، لا في `content_nodes`/`content_chunks` | `000022:57`، `000023:59` |
| أين `segments` | لا عمود بهذا الاسم في أي مخطط | `grep segments database/migrations` → عدّادات فقط |

---

## 2. أهم خمسة تغييرات تاريخية

1. **الولادة (2025-12-26، `zaidd@4434edf`)**: جدول `audios` بـ11 عموداً، و`down()` خاطئ يسقط `audio` مفرداً — أُصلح في `2e61c7e`.
2. **إثراء الملفات (2025-12-26، `d311744`)**: +`description` (`longText`)، `cover_path`، `file_path` — أول ظهور لمسارات الملفات، وبقيت داخل `audios` لا جدول منفصل.
3. **الرقم التسلسلي (2025-12-28، `2e61c7e`)**: حذف مهاجرة `add_serial_number_to_entities_tables` وطيّ `serial_number` داخل المهاجرات الأصلية بـSQL خام لـ`audios`.
4. **الترقية إلى `duration_ms` (2026-11-29، `postgre@310b7de`)**: إعادة كتابة كاملة 11 → 49 عموداً؛ `duration`→`duration_ms`، `file_size`→`file_size_bytes`، +`canonical_urn`/`content_type`/`speaker`/`recording_*`/`transcription_*`/`metadata`/العدّادات، و`status` من `enum` إلى `string(30)+CHECK`. هذه المهاجرة على فرع `EntityAdapter` **وحده**.
5. **ولادة `Video.audio_id` (نفس `310b7de`)**: أول وآخر ظهور؛ لم يكن في الجيل القديم (Video قديماً بلا `audio_codec` أصلاً) ولا في `main`. أي أن علاقة Audio→Video **حديثة وغير مدمجة**.

---

## 3. نتائج المخطط (تفصيل موجز)

- **الفهارس:** 6 مسمّاة + GIN على `metadata` + 3 UNIQUE ضمنية. فقدت إعادة الكتابة فهارس `code`, `format`, `created_at` القديمة.
- **المفاتيح الأجنبية الخارجة (5):** `series_id`, `transcriber_id`, `book_id`, `language_id`, `created_by` — كلها `nullOnDelete`.
- **قيود CHECK:** `chk_audios_status` (6 قيم) و`chk_audios_transcription` (4 قيم) — على `pgsql` فقط، فلا حصر على SQLite في الاختبارات.
- **`canonical_urn`:** مزدوج (`audios` + `content_nodes`)؛ **`path`:** في `content_nodes` فقط (`LTREE` على pgsql).
- **الوسائط:** كلها أعمدة في `audios` (`file_path`, `cover_path`, `stream_url`, `file_size_bytes`, `format`, `bitrate`, `sample_rate`, `channels`, `file_checksum`, `waveform_data`)؛ **لا** `disk`/`mime`/`size` ولا جدول وسائط.
- **الجداول الوسيطة:** لا `audioables`؛ الجسور عامة (`authorables`, `categorizables`, `taggables`, `collectables`, `seriables`) + بوليمورفية (`versions`, `knowledge_links`, `comments`, `notes`, `activities`, `deletions`, `reading_positions`, `content_nodes`). ثلاث فقط تحصر `'audio'` بقيد DB.

## 4. نتائج البيانات

- `AudioFactory`: 20 حقلاً، حالتان (`published`, `transcribed`) **غير مستخدمتين**.
- الحقول خارج `$fillable` تعمل لأن المصانع تُنشئ داخل `Model::unguarded` (`Factory.php:516`).
- `AudioSeeder`: 100 سجل. `EntityRelationsSeeder`: 30 صوتياً × وسوم/تصنيفات/مجموعات/سلاسل.
- `SeedRealisticData`: غير موصول بـ`DatabaseSeeder`، ويستخدم `nodes()` لا `AudioSegment`.
- **لا باذر يكتب في `audio_segments`، ولا أحد يضبط `Video.audio_id`.**

## 5. التقاطع `$fillable` (17) ↔ الأعمدة (49)

| النتيجة | التفصيل |
|---|---|
| 17 مدخلاً = **15 مفتاحاً فريداً** | `bitrate` و`sample_rate` مكرران (`app/Models/Audio.php:32-36`) |
| مفتاح بلا عمود | `duration` (mutator → `duration_ms`، يعمل) و`file_size` (**بلا mutator → خطأ SQL كامن**) |
| أعمدة بلا مفتاح | **36 عموداً**، منها كل حقول التفريغ والوسائط والميتاداتا |
| اختبارات تعتمد `duration` | `AudioTest.php:26`، `FactorySmokeTest.php:91`، `EntityLifecycleObserverTest.php:139` |

## 6. نقاط حدود وتسليم للوكلاء الآخرين

| للوكيل | النقطة |
|---|---|
| A4 | `Video.audio_id` عمود بلا `audio()` في `Video` وبلا `videos()` في `Audio`؛ و`audios.series_id` FK مباشر **مع** `seriables` (مساران). |
| A6 | `AudioSegment` محذوف من الشجرة (`app/Models/AudioSegment.php` غير موجود) لكن اختبارات `tests/Browser/Studio/*` ما زالت تنشئه؛ `ContentNode::$fillable` يضم `audio_id/video_id/duration` بلا أعمدة. |
| A7 | `duration`/`file_size` مفتاحان بلا عمود يجب استبعادهما أو معالجتهما؛ `transcription_status` مزدوج التعريف. |

## 7. أدلة التحقق

- `schema.md` §11 يحوي أوامر: عدّ الأعمدة، إثبات غياب جدول `audio`، جرد blobs، عدّ `audio_id` لكل مرجع، وغياب مهاجرات المقاطع.
- `data.md` §4 يحوي أوامر: عدّ مفاتيح `$fillable`، وعدّ الأعمدة، والتأكد من غياب استدعاء `AudioSegment` في الباذر.

## 8. الحالة

- [x] مخطط `audios` كامل الأعمدة والقيود.
- [x] `Video.audio_id` + أثر الحذف.
- [x] مصير `audio_segments` بأدلة الغياب.
- [x] مواضع `duration`/`transcription`/`segments`.
- [x] المصنع والباذر وتقاطع `$fillable`.
- [x] 3+ أدلة لكل قسم.
- [x] صفر تعديل على المستودعات/المشروع خارج المخرجات.

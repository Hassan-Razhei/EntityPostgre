# تقرير الوكيل F2 — ملكية الحقول في العائلة الرباعية

> **التاريخ:** 2026-12-01 · **الحالة:** مكتمل
> **المُخرَج:** `docs/المصفوفة-العائلية/ownership.csv` (147 صفاً + رأس) · هذا التقرير.
> **لم يُعدَّل أو يُحذف أي ملف آخر:** لا كشوف، لا كود، لا مستودعات، لا `members-index.csv`.

---

## 0. المنهج والرموز

| البند | القرار |
|---|---|
| نطاق الصفوف | **135** حقلاً = اتحاد أعمدة `books` + `manuscripts` + `audios` + `videos` + `content_nodes` بلا تكرار، مضافاً إليها **12 حقلاً غائباً** موثّقاً في الكشوف. |
| ترتيب الصفوف | أول ظهور عائلي: `books` ← `manuscripts` ← `audios` ← `videos` ← `content_nodes`، ثم الغائبات. |
| خلايا الجداول | `معلن` = عمود معرّف في المهاجرة · `غائب` = لا عمود. لا خلية فارغة. |
| `owner` | اسم الجدول المالك، أو `مشترك (n: ...)`، أو `لا مالك`. |
| `status` | `مالك` = جدول واحد · `مكرر` = اسم/دلالة في أكثر من جدول بلا تعارض مسجّل · `متنازع` = تعريفان/مساران متعارضان · `غائب` = لا عمود. |
| `used_in_code` | عدّ إشارات الاسم في `app/` و`database/factories` و`database/seeders` و`routes` و`resources/js` (بحدّ كلمة، **بلا** المهاجرات). `جزئي` = الإشارات لا تخصّ العمود أو تخصّ جدولاً آخر. |
| `evidence` | `books=000020:NN` تعني `database/migrations/2026_01_01_000020_create_books_table.php:NN`؛ وبقية الأدلة بمسار صريح. |

**توزيع الحالات:** `مالك` **86** · `مكرر` **44** · `متنازع` **5** · `غائب` **12** · المجموع **147**.

---

## 1. الحقول الغائبة الـ12 (كلها `غائب`)

| # | الحقل | البديل الفعلي | الدليلان |
|---:|---|---|---|
| 1 | `duration` | `duration_ms` + accessor ثوانٍ | `app/Models/Audio.php:58-60`؛ `app/Models/Video.php:42-44`؛ لا عمود في `000020..000030` |
| 2 | `file_size` | `file_size_bytes` | `app/Models/Audio.php:41`؛ `000022:45` |
| 3 | `segments` | صفوف `content_nodes` | `Audio/relations.csv:15` (alias محذوف)؛ `000030:43-44` |
| 4 | `thumbnail` | `thumbnail_path` | `Video/schema.md:250`؛ `000023:56` |
| 5 | `start_seconds` | `start_ms` | `Video/schema.md:251`؛ `000030:43` |
| 6 | `end_seconds` | `end_ms` | `Video/schema.md:252`؛ `000030:44` |
| 7 | `disk` | مضمّن في `file_path` | `Audio/schema.md:295`؛ `Video/schema.md:289` |
| 8 | `mime` | يُستنتج من `format` | `Audio/schema.md:296`؛ `Video/schema.md:290` |
| 9 | `size` | `file_size_bytes` | `Audio/schema.md:297`؛ `000022:45` |
| 10 | `start_time` | `start_ms` + `metadata` | `app/Models/ContentNode.php:56,77`؛ `000030:43` |
| 11 | `end_time` | `end_ms` + `metadata` | `app/Models/ContentNode.php:57,77`؛ `000030:44` |
| 12 | `content_blocks` | `content_json` / إرث Mongo | `app/Models/ContentNode.php:50`؛ `Video/schema.md:212` |

`[ملاحظة]` `duration` و`file_size` و`start_time`/`end_time` و`content_blocks` **مستخدمة في الكود** رغم غياب أعمدتها؛ لذلك `used_in_code` ليست `لا`، لكن `status` بقي `غائب` لأن التصنيف ملكية مخطط لا كثرة إشارات.

---

## 2. الحالات الخمس الأهم

### 2.1 `duration` / `duration_ms` — غائب واحد ومكرر واحد

| الحقل | الحالة | المالكون | الدليل |
|---|---|---|---|
| `duration` | **غائب** | لا عمود | `Audio.php:35` و`Video.php:28` تعلنانها في `$fillable`؛ `Audio.php:60` و`Video.php:44` تحوّلانها إلى `duration_ms`؛ `ContentNode.php:68` تعلنها بلا عمود |
| `duration_ms` | **مكرر** | `audios` + `videos` | `000022:38` و`000023:39`؛ يكتبها `SyncStorage.php:210-213` |

`[تعارض مرفوع]` الحقل الواحد له ثلاث هويات: عمود `duration_ms` (وسائط)، وaccessor `duration` بالثواني، و`metadata['duration']` على `ContentNode` (`HasNodeMetadata.php:88`). **لم يُحسم** أيها المرجع (انظر §4-1).

### 2.2 `transcription_status` — متنازع (3 جداول، قيمتان مختلفتان)

- `audios=000022:52,88`: أربع قيم `not_started, in_progress, reviewed, final`.
- `videos=000023:60,97`: القيم الأربع نفسها.
- `content_nodes=000030:57,92`: خمس قيم `draft, in_progress, transcribed, verified, published`.

`[تعارض]` التقاطع = `{in_progress}` فقط. نقل صف بين المستويين يخالف CHECK. سُجّل `متنازع` بلا ترجيح.

### 2.3 `status` — متنازع (4 جداول، أربع مجموعات قيم)

| الجدول | CHECK | القيم المميزة |
|---|---|---|
| `books` | `000020:70` | 7 قيم، منها `scholarly` |
| `manuscripts` | `000021:105` | 5 قيم: `draft/typeset/collated/edited/published` |
| `audios` | `000022:87` | 6 قيم، منها `transcribed/curriculum` |
| `videos` | `000023:96` | 6 قيم، مطابقة لـ`audios` |

`[تعارض]` الاسم واحد والدلالة تختلف بحسب النوع؛ لا `enum` عائلي واحد. لم يُرجَّح أي الجداول «الأصل».

### 2.4 `book_id` — متنازع (3 FKs + عمود وهمي + علاقة غائبة)

- أعمدة حقيقية: `manuscripts=000021:28`، `audios=000022:58`، `videos=000023:66` (كلها `nullOnDelete`).
- `ContentNode.php:64` يعلن `book_id` في `$fillable`، لكن `content_nodes` لا عمود به (`000030` بلا `book_id`).
- `Manuscript.php:35` يعلن `book_id` قابلاً للتعبئة، ولا دالة `book()` ولا عكس `Book::manuscripts()` (`Manuscript/schema.md:157-158`).

`[حكم]` `متنازع`؛ الملكية المخططية للثلاثة، لكن الملكية التطبيقية غير مكتملة.

### 2.5 `audio_id` — متنازع (عمود وحيد بلا مستهلك)

- العمود الحقيقي الوحيد: `videos=000023:65` + فهرس `:87`، `nullable` و`nullOnDelete`.
- لا وجود له في `$fillable` ولا علاقة `Video::audio()` (`Video.php:22-37`، `Video/relations.csv:27`).
- `ContentNode.php:66` يعلنه في `$fillable` بلا عمود؛ و`MongoIndexSeeder.php:28` ما زال يفهرس `audio_segments.audio_id`.
- البيانات الحيّة: **0/100** صف `videos` بـ`audio_id` غير فارغ (`Video/schema.md:195`).

---

## 3. بقية الحقول المحورية

| الحقل | الحالة | المالكون/الغياب | أهم دليل |
|---|---|---|---|
| `segments_count` | **مكرر** | `audios=000022:57` + `videos=000023:59` | لا كاتب في `app/`؛ الفاكتوري فقط `AudioFactory.php:39` و`VideoFactory.php:42` → العدّاد لا يُزامَن مع صفوف `content_nodes` |
| `series_id` | **متنازع** | `audios=000022:30` + `videos=000023:30` + جدول `seriables=000031:18-21` | مساران للسلسلة؛ `SeriesController.php:49` يكتب `series_id` للـpivot لا للعمود |
| `language_id` | **مكرر** | `manuscripts=000021:74` + `audios=000022:59` + `videos=000023:67` | `books` غائب ويستخدم `original_language_id` + `translation_language_id` (`000020:31-32`) |
| `canonical_urn` | **مكرر** | 5 جداول + `versions=000024:19` | لا FK/اشتقاق بين المستويات (`Audio/schema.md:277`؛ `Manuscript/schema.md:228`) |
| `slug` | **مكرر** | 5 جداول | `SlugHelper.php:10`؛ `EntityLifecycleObserver.php:17` |
| `code` | **مكرر** | `manuscripts/audios/videos` | `books` غائب؛ التوليد للمخطوطة فقط `EntityLifecycleObserver.php:20-22` |
| `title` | **مكرر** | 5 جداول | `000020:21` … `000030:37` |
| `metadata` | **مكرر** | 5 جداول | `jsonb default '{}'`؛ لكن `VideoFactory` يكتب `[]` (`Video/schema.md:336`) |
| `cover_path` / `file_path` | **مكرر** | 4 جداول لكل منهما | `Entity.php:112,126`؛ `Version.php:130-151` |
| `thumbnail_path` | **مالك** | `videos` وحده (`000023:56`) | **0** إشارة في `app/` → عمود غير مستهلك |
| `stream_url` | **مكرر** | `audios=000022:43` + `videos=000023:52` | **0** إشارة في `app/` → عمودان غير مستهلكين |

---

## 4. التعارضات المرفوعة (لم تُحسم بالترجيح)

| # | الحقل | الطرف الأول | الطرف الثاني | الاختيار في CSV |
|---:|---|---|---|---|
| 4.1 | `duration` | accessor ثوانٍ فوق `duration_ms` (`Audio.php:58-60`، `Video.php:42-44`) | `metadata['duration']` على العقدة (`HasNodeMetadata.php:88`) + `$fillable` بلا عمود (`ContentNode.php:68`) | `غائب` (لا عمود) مع `used_in_code=نعم` |
| 4.2 | `transcription_status` | `audios/videos` 4 قيم (`000022:88`، `000023:97`) | `content_nodes` 5 قيم (`000030:92`) | `متنازع` |
| 4.3 | `status` | `books` 7 قيم (`000020:70`) + `manuscripts` 5 (`000021:105`) | `audios/videos` 6 قيم (`000022:87`، `000023:96`) | `متنازع` |
| 4.4 | `book_id` | 3 FKs حقيقية (`000021:28`، `000022:58`، `000023:66`) | `ContentNode.php:64` بلا عمود + `Manuscript.php:35` بلا علاقة | `متنازع` |
| 4.5 | `audio_id` | عمود `videos` (`000023:65`) | `ContentNode.php:66` وهمي + `MongoIndexSeeder.php:28` + 0/100 صف | `متنازع` |
| 4.6 | `series_id` | عمودان `audios/videos` (`000022:30`، `000023:30`) | pivot `seriables` (`000031:18-21`) | `متنازع` |
| 4.7 | `segments_count` | عدّادان في `audios/videos` (`000022:57`، `000023:59`) | المصدر الفعلي صفوف `content_nodes` (`000030:43-44`)؛ لا مُزامِن | `مكرر` مع تسجيل الخطر |

---

## 5. أدلة التنفيذ (≥3)

1. **العدد 147:** الاتحاد الآلي لأعمدة المهاجرات الخمس = **135** حقلاً (`000020`=33، `000021`=60، `000022`=49، `000023`=57، `000030`=~30 بعد الإسقاط المكرر)، + 12 غائباً موثّقاً في §1 = **147**؛ لا خلية فارغة (تحقق CSV: 10 أعمدة × 148 سطراً).
2. **`duration` ليس عموداً:** `grep -rn "duration" database/migrations | grep -v duration_ms` = صفر في المشروع؛ `Audio.php:58-60` و`Video.php:44` يعرّفانه كـaccessor.
3. **`transcription_status` بقيمتين:** `000022:88` (`not_started,in_progress,reviewed,final`) مقابل `000030:92` (`draft,in_progress,transcribed,verified,published`).
4. **`audio_id` بلا مستهلك:** `000023:65` يعرّف العمود؛ `grep -n audio app/Models/Video.php` لا يعيد إلا `audio_codec`؛ `Video/schema.md:195` يثبت 0/100.
5. **`segments_count` بلا كاتب:** `grep -rn segments_count app database routes resources | grep -v migrations` لا يعيد إلا الفاكتوري (`AudioFactory.php:39`، `VideoFactory.php:42`).
6. **`status` بأربع مجموعات CHECK:** الأسطر `000020:70`، `000021:105`، `000022:87`، `000023:96`.

---

## 6. ملاحظات اتساق

- `parity-gaps.md` (F4) يشير إلى أرقام أسطر `ownership.csv` بصيغة سابقة (`book_id:3`، `code:5`، `subtitle:135`). هذا الملف مرتب بـ**أول ظهور**، فأرقام الأسطر تختلف؛ لم أعدّل `parity-gaps.md` لأن التعليمات تمنع تعديل ملفات الغير.
- `status` صُنّف `متنازع` لأن مجموعات `CHECK` مختلفة، لا لأنه خطأ مخطط؛ إن قرر المشرف أن اختلاف القيم مشروع بحسب النوع، يتحول إلى `مكرر` دون تغيير بقية الملف.
- `owner` لـ`canonical_urn` يسرد الجداول الخمسة فقط؛ `versions` مذكور في `evidence` لأنه خارج أعمدة المصفوفة الخمسة.

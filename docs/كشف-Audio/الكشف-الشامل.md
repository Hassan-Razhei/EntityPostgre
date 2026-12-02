# الكشف الشامل لنموذج `Audio`

> **الموضوع:** `app/Models/Audio.php` فقط، عبر `ZaiddCloud/Entity` و`Hassan-Razhei/Entity` و`Hassan-Razhei/EntityPostgre` وكل مراجعها.
>
> **ملحق ارتباط فقط:** `Entity` وسماته، `Video` من جهة `audio_id`/`videos()`، `AudioSegment` تاريخياً، المستهلكون، جدول `audios`، المصنع/الباذر، الاختبارات، الواجهة، و`ContentNode` بمقدار ملكية حقول المحتوى.
>
> **مستبعد:** تحليل `Book`/`Manuscript`/`Video`/`ContentNode` ككشوف مستقلة.

---

## 1. الهوية التاريخية

| البند | القيمة | الدليل |
|---|---|---|
| المسار | `app/Models/Audio.php` | ثابت في 34 مرجعاً |
| الصنف | `class Audio extends Entity` | **11/11** نسخة |
| النطاق | `App\Models` | 11/11 |
| أول ظهور | **2025-12-26 18:01:47 +0300** | `4434edf` — «Initial commit» — ZaiddCloud |
| آخر ظهور | **2026-11-30 00:28:39 +0300** | `651b24e` — «مواءمة المصانع والنماذج…» — ZaiddCloud |
| مدى التاريخ | 339 يوماً | أول/آخر commit |
| النسخ الفريدة | **11 blob** | `rev-list --all --objects` + عزل blobs |
| المراجع | **34** | zaidd 13، hassan 14، postgre 7 |
| مراجع بلا الملف | **0** | `git cat-file -e <ref>:app/Models/Audio.php` |
| إعادة تسمية/حذف | **لا يوجد** | `git log --all --follow --diff-filter=AR` |
| الجدول | **`audios`** ثابت في 11/11 | `$table = 'audios'` |
| `Audio::videos()` | **غير موجودة 0/11** | `grep "function videos"` = 0 |
| `Video::audio()` | **غير موجودة** في أي نسخة من Video | A4 |
| `AudioSegment` | ظهر **2026-01-07** واختفى **2026-10-13** | A6 |

### توزيع المراجع

| المستودع | الفروع | الوسوم | الإجمالي | بلا الملف |
|---|---|---|---|---|
| `ZaiddCloud/Entity` | 8 | 5 | 13 | 0 |
| `Hassan-Razhei/Entity` | 9 | 5 | 14 | 0 |
| `Hassan-Razhei/EntityPostgre` | 7 | 0 | 7 | 0 |
| **الإجمالي** | **24** | **10** | **34** | **0** |

### البُعدان الخاصان بـAudio

1. **الابن `Video`:** `videos.audio_id` عمود `nullable` + `nullOnDelete` (`000023:65`)، لكن **لا `Audio::videos()` ولا `Video::audio()`**؛ العلاقة غائبة في الاتجاهين. حذف Audio القسري يفرّغ `audio_id`، والحذف الناعم لا يفعله.
2. **التراث `AudioSegment`:** وُجد من 2026-01-07 إلى 2026-10-13، ثم حُذف واستُبدل بـ`ContentNode`. أي عضو منه **لا يُدمج** في `Audio`.

---

## 2. جدول النسخ

| # | blob | التاريخ | LOC | bytes | fillable | traits | العلاقات | التغيير |
|---|---|---|---:|---:|---:|---|---|---|
| 1 | `aaec6e9b2398` | 2025-12-26 | 46 | 1042 | 9 | — | — | إنشاء |
| 2 | `37a458baa1b9` | 2025-12-26 | 47 | 1092 | 12 | — | — | +`description/cover_path/file_path` |
| 3 | `fef5df781a7d` | 2025-12-28 | 71 | 1534 | 12 | — | `versions`, `authors` | morph relations |
| 4 | `812d047e4c8a` | 2025-12-28 | 57 | 1158 | 12 | — | — | حذف العلاقات إلى التريت |
| 5 | `1c554d21a8fd` | 2026-01-12 | 68 | 1430 | 12 | `HybridRelations` | `children` | AudioSegment/MongoDB |
| 6 | `8cd5e0a5144e` | 2026-01-12 | 87 | 2076 | 12 | `HybridRelations` | `children` | تنظيف/توسيع |
| 7 | `237a73559c70` | 2026-01-13 | 88 | 2092 | 13 | `HybridRelations` | `children` | +`code` |
| 8 | `7507d923eacd` | 2026-02-07 | 97 | 2314 | 13 | `HybridRelations` | `segments`, `children` | +`segments()` alias |
| 9 | `843e11bcdbae` | 2026-09-30 | 79 | 1822 | 13 | — | — | حذف Hybrid/children/segments |
| 10 | `5d0538a951c0` | 2026-10-13 | 80 | 1840 | 14 | — | — | +`status` |
| 11 | `ee61bd976df9` | 2026-11-30 | 97 | 2389 | 17 | — | — | +`duration_ms` وaccessors؛ إدخال `file_size`/تكرار |

> 8 نسخ تملك رأس ref حالياً؛ 3 تاريخية فقط. التفاصيل في `versions.json` و`evolution.csv`.

---

## 3. العقد الحالي (`ee61bd`)

### الرأس والخصائص

| العضو | القيمة | مصدره |
|---|---|---|
| `class` | `Audio extends Entity` | 11/11 |
| traits محلية | **لا يوجد** | 11/11 (آخر trait HybridRelations حُذف في `843e11b`) |
| `$table` | `'audios'` | 11/11 |
| `$fillable` | **17 مدخلاً / 15 مفتاحاً فريداً** | `ee61bd:28-45` |
| `$casts` / `$hidden` / `$appends` | **غير موجودة** | 11/11 |
| docblock | 11 `@property` + 4 `@property-read` | `ee61bd:7-21` |
| `videos()` | **غير موجودة** | 0/11 |

### `$fillable` الحالي

`title`, `code`, `slug`, `status`, `duration_ms`, `duration`, `bitrate`, `sample_rate`, `format`, `bitrate` (مكرر), `sample_rate` (مكرر), `file_size`, `description`, `cover_path`, `file_path`, `created_at`, `updated_at`.

| المفتاح | عمود في `audios`؟ | ملاحظة |
|---|---|---|
| `duration` | **لا** | accessor/mutator إلى `duration_ms` |
| `file_size` | **لا** | العمود هو `file_size_bytes`، ولا accessor له |
| `bitrate` / `sample_rate` | نعم | مكرران في المصفوفة (لا أثر وظيفي) |
| الباقي | نعم | — |

### الأعضاء المعلنة

| العضو | النوع | السلوك | مصدره |
|---|---|---|---|
| `getDurationAttribute` / `setDurationAttribute` | accessor/mutator | `duration` (ثوان) ⇄ `duration_ms` | `ee61bd:58-66` |
| `getDurationInMinutesAttribute` | accessor | `duration_ms / 60000` | `:68-71` |
| `getDurationFormattedAttribute` | accessor | `H:MM:SS` أو `MM:SS` | `:73-84` |
| `getBitrateFormattedAttribute` | accessor | `"{bitrate} kbps"` | `:87-90` |
| `getSampleRateFormattedAttribute` | accessor | `"{sample_rate} Hz"` | `:92-95` |

### الموروث من `Entity` (لا يُنسخ)

`HasFactory`, `SoftDeletes`, `HasUuids`, `HasCommonScopes`, `HasPolymorphicRelations`، `booted/saving/deleting`، `nodes()/children()`، `getRouteKeyName`، `$appends` والأكسسات، ودوال الكاش. التفصيل في `inherited.md`.

---

## 4. المخطط — `audios`

### الحجم والحالة

| البند | القيمة | الدليل |
|---|---|---|
| أعمدة `audios` النهائية | **49** | `schema.md §1` |
| اسم الجدول | **`audios`** دائماً (11/11)؛ `audio` alias فقط | `schema.md §4` |
| `Video.audio_id` | `uuid` **nullable**، FK → `audios`، **`nullOnDelete`** | `000023:65` |
| أول ظهور `audio_id` | **`310b7de` — 2026-11-29**، على `EntityAdapter` وحده | `schema.md §5.2` |
| حذف Audio ناعم | لا يمس `videos.audio_id` (SoftDeletes) | `schema.md §5.3` |
| حذف Audio قسري | `SET NULL`، وبقاء الفيديو | `nullOnDelete` |
| Cascade/Restrict | **غير موجود** | لا `cascadeOnDelete`/`restrictOnDelete` |
| `audio_segments` | **لم يكن جدول SQL قط**؛ MongoDB ثم ContentNode ثم حُذف الصنف 2026-10-17 | `schema.md §6` |
| `duration` | لا عمود؛ `duration_ms` في `audios` | `schema.md §7` |
| `transcription_status` | في `audios` **و**`content_nodes` بقيمتين مختلفتين | `schema.md §7` |
| `segments_count` | في `audios` و`videos`؛ لا عمود `segments` | `schema.md §7` |
| مفاتيح fillable بلا عمود | **2**: `duration` (mutator) و`file_size` (**بلا mutator**) | `data.md §3` |

### أثر حذف Audio على Video

| السيناريو | الأثر | الدليل |
|---|---|---|
| حذف ناعم | لا أثر؛ الصف باقٍ و`audio_id` كما هو | SoftDeletes |
| حذف قسري | `videos.audio_id = NULL`، الفيديو يبقى | `nullOnDelete` |
| Cascade | غير موجود | — |
| Restrict | غير موجود | — |
| اختبار | **لا يوجد** اختبار يغطي الحالة | A6 |

### حقول المحتوى

| الحقل | في `audios`؟ | أين يعيش فعلاً |
|---|---|---|
| `duration` | لا (العمود `duration_ms`) | `audios.duration_ms` |
| `transcription_status` | نعم (`not_started` + CHECK) | `audios` + `content_nodes` (`draft` + CHECK مختلف) |
| `segments_count` | نعم (عدّاد) | `audios` و`videos` |
| `segments` | لا | لا عمود؛ كانت `AudioSegment`/Mongo ثم `ContentNode` |

> `file_size` مفتاح fillable بلا عمود (`file_size_bytes`) وبلا mutator؛ أي إسناده يسبب خطأ SQL.

---

## 5. العلاقات + الابن `Video`

**26 صفاً** في `relations.csv`:

| العلاقة | النوع | الحالة | الدليل |
|---|---|---|---|
| `videos` | **غائبة** | لا دالة في Audio (0/11) | `relations.csv:2` |
| `audio` (في Video) | **غائبة** | `videos.audio_id` عمود فقط | `relations.csv:26` |
| `nodes` | `morphMany` | موروثة من `Entity` | `Entity.php:74-77` |
| `children` | alias لـ`nodes()` الآن؛ `hasMany(AudioSegment)` سابقاً | موروثة/تحولت | `relations.csv:3` |
| `versions` | `morphMany` | موروثة من التريت | `relations.csv:4` |
| `authors` | `morphToMany` عبر `authorables` | موروثة | `relations.csv:5` |
| `bookers` | `morphToMany` عبر `bookables` | موروثة | `relations.csv:6` |
| `categories`/`tags` | `morphToMany` | موروثة | `relations.csv:7-8` |
| `series` | `morphToMany` عبر `seriables` | موروثة؛ ويوجد `audios.series_id` غير مستخدم | `relations.csv:9` |
| `collections` | `morphToMany` | موروثة | `relations.csv:10` |
| `language` | **غائبة** | `language_id` عمود فقط | `relations.csv:11` |
| `publisher` | **غير مباشرة** | عبر `versions.publisher_id` | `relations.csv:12` |
| `book` | **غائبة** | `book_id` عمود فقط | `relations.csv:13` |
| `segments` | `hasMany` تاريخية | أُزيلت 2026-02-09 | `relations.csv:14` |
| `contents` | alias لـ`nodes()` | موروثة | `relations.csv:15` |
| `activities`/`comments`/`notes`/`deletions` | `morphMany` | موروثة | `relations.csv:16-19` |
| `reviews`/`favourites`/`searchTerms`/`views` | `morphMany` | محذوفة من التريت 2026-10-13 | `relations.csv:20-23` |
| `audio` (عكسية AudioSegment) | `belongsTo` | محذوفة مع AudioSegment | `relations.csv:24` |
| `audio` (عكسي ContentNode) | `belongsTo` | نشطة على الطرف الآخر | `relations.csv:25` |

### الخلاصة

- **`Audio::videos()` غير موجودة 0/11.**
- **`Video::audio()` غير موجودة**، و`audio_id` عمود مخطط فقط (`nullable`, `nullOnDelete`)، غير موجود في `Video::$fillable` ولا يضبطه مصنع/باذر.
- **`Audio → Book`** عمود `book_id` بلا `book()`.
- **`Audio → Language`** عمود `language_id` بلا `language()`.
- `series` الموروثة عبر pivot لا تستخدم `audios.series_id`.
- `segments()` لم توجد إلا في blob `7507d923` وأُزيلت في `a70f1bf` (2026-02-09).

---

## 6. المستهلكون

**100 صفاً** في `consumers.csv`:

| النوع | العدد |
|---|---:|
| قراءة | 31 |
| كتابة | 22 |
| عرض | 6 |
| تحقق | 6 |
| توجيه HTTP (صفوف تعريف) | 5 → 15 مساراً |
| إحصاء | 4 |
| تفويض | 3 |
| أخرى (تخزين/بث/تسجيل/…) | 23 |

### أبرز المستهلكين

| المستهلك | الاستهلاك | العملية | الدليل |
|---|---|---|---|
| `AudioController` (web) | قراءة/كتابة/تفويض | CRUD عبر `MediaManagerService`، تحميل authors/versions/comments | A5 |
| `Api\AudioController` | قراءة/كتابة | CRUD API | A5 |
| `MediaManagerService` | كتابة/تخزين | إنشاء/تحديث + نسخة + ملفات | `MediaManagerService:120-121` |
| `EntityManagerService` | كتابة | CRUD API + morph | `EntityManagerService` |
| `AiAccessService` | تفويض/قراءة | `whereHasMorph(Audio)` | A5 |
| `DashboardStatsService` | إحصاء | عدّ/حالات/سلة محذوفات | A5 |
| أدوات AI | قراءة/كتابة | تفاصيل/بحث/عقد/تصنيفات/تغيير حالة | A5 |
| 4 مراقبون عامون | تفويض | Lifecycle/Audit/Cache/Content | `AppServiceProvider` |
| منطق البث/الوسائط | قراءة/بث | `stream_url`/`file_path`/player | A5 |

### المسارات

- **5 صفوف تعريف توجيه** تولّد **15 مساراً فعلياً**: `audios.*` web resource + `audios.editor` + `api.audios.*` + `stream.audio` + مسارات reader/player/studio العامة.
- مسارات عامة تستقبل `type=audio`: `reader.show`, `dev.player`, `studio.show`.
- **لا مسار لـ`audio_id`/`videos()`** ولا ربط/فك ربط بفيديو.

### morphMap

`'audio' => Audio::class` في `AppServiceProvider.php:169`. الاسم مستخدم في `content_nodes.entity_type` و`versions.versionable_type` و`knowledge_links`.

### ما لم يوجد

- **0 مستهلك لـ`Audio::videos()` أو `Video.audio_id`**.
- **0 مستهلك لـ`book_id`/`series_id`/`language_id`** في Audio (أعمدة فقط).
- **لا observer/Policy خاص بـAudio** (المراقبون عامون).
- `AudioSegment`: إشارات ميتة في الاختبارات/Seeder فقط (A6).

---

## 7. الاختبارات

**49 ملف اختبار** يذكر `Audio`/`audios`/morph (و50 صفاً في CSV بما فيها صف تدقيق grep):

| النوع | العدد |
|---|---:|
| Feature | 26 |
| Dusk browser | 14 |
| Unit | 8 |
| Dusk (pure assertions) | 1 |
| grep/تدقيق (ليس ملف اختبار) | 1 |

### التغطية

- CRUD: `AudioControllerTest`/`AudioTest` (Feature/Unit).
- الوسائط/البث: اختبارات المشغل/الـstudio.
- العلاقات: مؤلفون/تصنيفات/وسوم/نسخ (عامة).
- AI: وصول/فهرسة.

### الفجوات

1. **0 اختبار لـ`Video.audio_id`/`Audio::videos()`/حذف Audio→Video.**
2. **8 ملفات Dusk تستدعي `AudioSegment`** (نموذج غير موجود) — كود ميت/اختبارات معطّلة.
3. **لا اختبار لـ`file_size`** (المفتاح الوهمي) ولا لسلوك `duration` بعد استبعاده من fillable.
4. **لا اختبار لتقاطع `transcription_status`** بين `audios` و`content_nodes`.
5. **لا اختبار للبث/التخزين** من حيث صلاحية `stream_url`/`file_path`.

---

## 8. الواجهة

**4 صفحات Inertia** تحت `resources/js/Pages/Audios/**`:

| الصفحة | route | الحقول/الوظيفة | ملاحظة |
|---|---|---|---|
| `Index.vue` | `audios.index` | جدول: title/code/duration/format/status/cover | فلترة category/tag |
| `Create.vue` | `audios.create/store` | title/code/duration/description/cover/file + مؤلفون/ناشر | duration حقل افتراضي |
| `Edit.vue` | `audios.edit/update` | نفس Create + قيم من `versions[0]` | — |
| `Show.vue` | `audios.show` | بيانات/مؤلفون/نسخ/مشغل/روابط reader/dev.player/studio | — |

### الفجوات

1. **لا `audio_id` ولا ربط بفيديو** في أي صفحة.
2. **`duration` يُرسل كمفتاح افتراضي**؛ بعد استبعاده من `$fillable` في المثالي، التعبئة الجماعية تفقده (A7).
3. **لا صفحة لإدارة `Video` التابع** أو قائمة فيديوهات الصوت.
4. **فلترة category/tag** تعتمد على علاقات عامة؛ لا عمود `series_id` في الواجهة.
5. **`AudioSegment` editor** مكوّن قديم غير مستخدم (A6).

---

## 9. تراث `AudioSegment`

| البند | القيمة | الدليل |
|---|---|---|
| وُجد صنف؟ | **نعم** `app/Models/AudioSegment.php` | `3ccc288` — 2026-01-07 |
| أول ظهور | MongoDB Model، collection `audio_segments` | blob `7331f0c8` |
| تحوّل | `AudioSegment extends ContentNode` (adapter) | `f495c3f` — 2026-09-30 |
| آخر ظهور/حذف | **حُذف** | `85f84fe` — 2026-10-13 22:11 |
| جدول SQL `audio_segments` | **لم يوجد قط**؛ collection MongoDB فقط | A3/A6 |
| البديل | **`ContentNode`** (`entity_type='audio'`, `type='segment'`) | A6 |
| `content_chunks` | **ليس بديلاً**؛ فهرس RAG للنصوص | A6 |
| كود ميت | 8 ملفات Dusk + `MongoIndexSeeder` + Vue component | A6 |

**القاعدة:** أي عضو من `AudioSegment` (`audio_id`, `start_time`, `end_time`, `content_blocks`, `segments`) **لا يُدمج** في `Audio`.

---

## 10. النسخة المثالية

### الأساس والاكتمال

| البند | القيمة |
|---|---|
| الأساس | `ee61bd976df978f81be9d5c17223d725fa29bd42` (`V11`، postgre، 2026-11-30) |
| `completeness_raw` | **20** (13 مفتاح مخطط + 6 دوال + 1 docblock) |
| `completeness_weighted` | **39** (13×2 + 6×2 + 1) |
| التالي | V10 = 33؛ لا تعادل |
| المضاف | **0** |

### المكوّنات

| المكوّن | العدد |
|---|---:|
| مفاتيح `$fillable` الصالحة (كلها أعمدة) | **13** |
| الدوال (accessors/mutators) | **6** |
| docblock | 1 |
| علاقات محلية | **0** |

### المستبعدات (10)

| العضو | السبب |
|---|---|
| `duration` | لا عمود؛ المكافئ `duration_ms` (mutator فقط) |
| `file_size` | لا عمود؛ المكافئ `file_size_bytes` بلا mutator |
| تكرار `bitrate` | مدخل مكرر حرفياً |
| تكرار `sample_rate` | مدخل مكرر حرفياً |
| `versions()` | انتقلت إلى `HasPolymorphicRelations` |
| `authors()` | انتقلت إلى `HasPolymorphicRelations` |
| `children()` | كانت إلى `AudioSegment` المنقرض |
| `segments()` | alias إلى `children()`؛ أُزيل 2026-02-09 |
| `HybridRelations` | سمة MongoDB مرتبطة بـAudioSegment |
| `@property $file_size` | توثيق خاصية وهمية |

### قرارات التركيب

| القرار | الحكم | السبب |
|---|---|---|
| `duration`/`file_size` | **مستبعدان** | قاعدة 3: لا عمود. `duration` يُفقد من `MediaManagerService` جماعياً؛ `file_size` كان خطأ SQL. |
| `videos()` | **لم تُضف** | غائبة 0/11؛ `Video.audio_id` عمود فقط. |
| `children`/`segments` | **لم تُضف** | `AudioSegment` منقرض؛ قاعدة 6. |
| `versions`/`authors` | **لم تُضف** | موروثة من التريت. |
| `HybridRelations` | **مستبعدة** | MongoDB/AudioSegment. |
| docblock | **يبقى منقّى** | حُذف سطر `file_size` الوهمي فقط. |

### الملف والتحقق

- `Audio-المثالي.php`: **81 سطراً**، sha256 `741652077b281dd4e0ce3fb787dad2d69459cf899c8fc73b9a2e043608de2a63`.
- `php -l`: ناجح.
- الفحوص الأحد عشر: **11/11** (النحو، audios، 13/13 عمود، لا trait/import، لا موروث، لا AudioSegment، لا `videos()`، لا حقول ContentNode، 6/6 دوال، لا تكرار، لا مفتاح بلا عمود).
- تحقق تشغيلي غير ممكن: سلوك `audio_id` عند الحذف (لا علاقة/اختبار)، والتعبئة الجماعية بعد حذف `duration` (استنتاج Eloquent).

### الموروث — لا يُنسخ

`HasFactory`, `SoftDeletes`, `HasUuids`, `HasCommonScopes`, `HasPolymorphicRelations`، `booted/saving/deleting`، `nodes()/children()`، `getRouteKeyName`، `$appends` والأكسسات، ودوال الكاش.

---

## 11. الفجوات والأدلة

### الفجوات

1. **`Audio::videos()` و`Video::audio()` غائبتان:** `videos.audio_id` عمود `nullable` + `nullOnDelete` أُضيف 2026-11-29 فقط، بلا طرف علاقة وبلا كاتب/مصنع/باذر.
2. **الحذف:** حذف Audio الناعم لا يمس `audio_id`؛ `forceDelete` يجعله `NULL` ويبقي الفيديو. لا cascade/restrict ولا اختبار.
3. **`AudioSegment` منقرض:** 2026-01-07 → 2026-10-13؛ لم يكن جدول SQL بل collection MongoDB ثم ContentNode. بقي كود ميت: 8 ملفات Dusk + `MongoIndexSeeder` + Vue component.
4. **`duration` و`file_size` بلا أعمدة:** استُبعدا من المثالي؛ `duration` يُفقد من `MediaManagerService` جماعياً، و`file_size` كان خطأ SQL كامناً.
5. **`file_size_bytes` غير قابل للتعبئة** جماعياً (36 عموداً خارج `$fillable`).
6. **أعمدة يتيمة:** `book_id`, `series_id`, `language_id` في `audios` بلا علاقات/مستهلكين. `series` الموروثة عبر pivot لا تستخدم `series_id`.
7. **`transcription_status` مزدوج:** قيم مختلفة في `audios` و`content_nodes`.
8. **البث:** `stream_url` بلا مستهلك؛ البث عبر `MediaStreamController@streamAudio` بمسار مستقل.
9. **الواجهة:** 4 صفحات، لا `audio_id`/ربط فيديو؛ `duration` يُرسل لكنه غير موجود في `StoreAudioRequest`/`UpdateAudioRequest`، وفلترة category/tag معطّلة.
10. **الاختبارات:** 0 لـ`audio_id`/حذف Audio→Video/`videos()`؛ 8 Dusk ميتة تستورد `AudioSegment`.
11. **`@property $file_size`** وهمي؛ أُزيل من docblock في المثالي.
12. **`$appends['type']`** الموروث يعيد `Audio` (PascalCase) لا alias `audio`؛ أثر على `EntityType::tryFrom`.
13. **`AudioSegment` ما زال في `postgre/main` القديم** (لم يُدمج الحذف فيه)؛ الفرع الحالي `EntityAdapter` يحويه محذوفاً.
14. **`HybridRelations`** تاريخياً 4 نسخ؛ لا أثر حالي.
15. **`audio_segments` collection** بلا نموذج/هجرة؛ `MongoIndexSeeder` ما زال ينشئ فهرسه.

### الأدلة

- **G1:** `refs.md` — 34 مرجعاً، كلها `نعم`.
- **G2:** `versions.json` — 11 blob، sha256/bytes/LOC/first_seen.
- **G3:** `relations.csv` — 26 صفاً، مع `audio_id` و`videos()` وحالة الحذف.
- **G4:** `consumers.csv` — 100 صفاً بنوع استهلاك.
- **G5:** لم يُنتج كشف مستقل لـ`Book`/`Manuscript`/`Video`/`ContentNode`/`AudioSegment`.
- **G6:** `legacy-AudioSegment.md` — أول/آخر ظهور، لا SQL، البديل ContentNode، الكود الميت.
- **G7:** `members-matrix.csv` — 27 صفاً، كلها بحالة.
- **G8:** `Audio-المثالي.php` + `php -l` + 11 فحصاً + 20 عضواً مسنداً.
- **G9:** لا تعديل على أي مستودع مصدر.

### ما لم يُفهم

- هل `Video.audio_id` بداية علاقة لم تكتمل، أم عمود لحفظ مرجع بلا استخدام.
- هل استبعاد `duration` من `$fillable` مقبول مع بقاء `MediaManagerService` على `duration` (سيُفقد جماعياً).
- هل `audio_segments` collection تحتوي بيانات فعلية في بيئات قديمة.
- هل `segments_count` يُحدَّث فعلاً أم بقي صفراً.
- هل `transcription_status` مرجعها `audios` أم `content_nodes`.
- هل `AudioSegment` في `postgre/main` القديم ما زال مستخدماً في بيئة ما.

# تقرير الوكيل A5 — مستهلكو `Audio`

**المصدر:** `/home/z/Documents/0-project/EntityAdapter` @ `1d8e483c772abe9762e934b19bcba6f491ce1625`  
**النطاق:** `app/Http/Controllers/**`، `app/Services/**`، `app/Policies/**`، `app/Providers/**`، `app/Observers/**`، `app/Console/**`، `app/Ai/**`، `routes/**`، مع مسارات الوسائط/التخزين المرتبطة.  
**التسليم:** `docs/كشف-Audio/consumers.csv` + هذا التقرير. لم يُعدَّل أي ملف مصدري.

---

## 0. الملخص التنفيذي

| المؤشر | العدد |
|---|---|
| صفوف الاستهلاك في `consumers.csv` | **100** |
| الملفات المستهلكة | **50** |
| متحكمات (Controllers) | 48 صفاً |
| خدمات (Services) | 21 صفاً |
| أوامر (Console) | 11 صفاً |
| أدوات/مهايئات AI | 6 صفوف |
| مزودون/مراقبون | 7 صفوف |
| طلبات تحقق (Requests) | 2 صف |
| صفوف تعريف مسارات | 5 صفوف تولّد **15 مساراً فعلياً** |
| مستهلكو `Audio::videos()` | **0** |
| مستهلكو `Video.audio_id` | **0** |
| مستهلكو `book_id` / `series_id` / `language_id` مباشرةً من `Audio` | **0** |
| مستهلكو بث الصوت | **1** (`MediaStreamController@streamAudio`) |
| مستهلكو `AudioSegment` في `app/` أو `routes/` | **0** |

**الخلاصة:** `Audio` مستهلك بكثافة في CRUD والبحث والاستوديو والـ AI والإحصاءات، لكن علاقاته المعلنة في المخطط (`videos.audio_id`, `audios.book_id/series_id/language_id`, `audios.stream_url`) **بلا مستهلك واحد** في طبقات PHP/HTTP. البث يعمل بمسار مستقل عن قرص الرفع، وعدة روابط مولّدة في الخادم تشير إلى مسارات غير مسجّلة.

---

## 1. المنهج وحدود الدليل

- بحث نصي شامل عن `Audio`/`audios`/`'audio'` في المجلدات الثمانية، ثم قراءة كل ملف مطابق كاملاً أو الموضع المحدد منه.
- التحقق من المسارات الفعلية عبر `php artisan route:list --json`، لا بالاعتماد على `routes/*.php` وحدها.
- `first_seen` في `consumers.csv` يعني **أول ref تاريخي يحتوي الوحدة/الملف المستهلك**، وليس أول سطر حرفياً. المستودع الحالي مسحوق عند `5563536` (2026-10-04)، لذلك استُخدمت المستودعات العارية `zaidd`/`hassan` لتحديد الأقدم، و`postgre` لما وُجد بعدها فقط.
- القيم المستخدمة: `v1.0.0@2025-12-26`، `Basics@2025-12-29`، `editor@2026-01-08`، `94c9bae@2026-01-04`، `b147fe2@2026-01-06`، `b347fbd@2026-01-08`، `e137d64@2026-01-11`، `BookContents@2026-01-24`، `c401b23@2026-01-31`، `Reader@2026-02-02`، `TechEnhance@2026-04-05`، `f0c6aaa@2026-10-09`، `72c6cef@2026-10-09`، `91af14f@2026-10-13`، `545327f@2026-10-13`، `EntityAISDK@2026-11-27`، و`e63b72d@2026-11-28`.
- «غير موجود» أُثبت بأمر بحث، لا بالاستنتاج.

**أدلة المنهج:**
1. `docs/كشف-Audio/consumers.csv:1` — 100 صفاً في 50 ملفاً (تم التحقق بـ`csv.DictReader`).
2. `php artisan route:list --json` — 14 مساراً خاصاً بـAudio + `dev.player` المشترك.
3. `git --git-dir=zaidd.git log -S"streamAudio"` — أول ظهور `c401b23` (2026-01-31).
4. `git log --diff-filter=A -- app/Http/Controllers/AudioController.php` — `5563536` في المستودع الحالي، لكنه موجود في `v1.0.0` تاريخياً.

---

## 2. جرد المستهلكين حسب الطبقة

### 2.1 المتحكمات (48 صفاً)

| المتحكم | نوع الاستهلاك | أهم العمليات | المسار |
|---|---|---|---|
| `AudioController` | ربط/عرض/كتابة/تخزين/تفويض | CRUD ويب + رفع + MediaManager | `audios.*` |
| `Api\AudioController` | قراءة/كتابة JSON | CRUD API بلا سياسات | `api.audios.*` |
| `AdminDashboardController` | قراءة/عرض/إحصاء | قائمة الصوتيات، `player_url` | `superadmin.dashboard` |
| `GlobalSearchController` | قراءة | بحث بالعنوان | `search` |
| `Series/Collection/Category/Tag/Topic/Publisher/Language/Author/Booker` | قراءة علاقات/أعداد | `audio` أو `audios` | مواردها |
| `Api\Series/Collection/Category/Tag` | قراءة/إحصاء | `withCount`/`load` | `api.*` |
| `Api\SegmentController` | كتابة | إنشاء/تعديل/حذف مقاطع صوت | `api.segments.*` |
| `UnifiedEditorController` | قراءة/كتابة | ترتيب زمني وحفظ كامل | `studio.*` |
| `ReaderController` | قراءة | `EntityType::AUDIO` (استيراد `Audio` غير مستخدم) | `reader.show` |
| `ContentNodeController` | تحقق | `time <= duration` | `studio.nodes.store` |
| `EditorTestController` | عرض | بيانات تجريبية | `editor.test` |
| `MediaStreamController` | بث | Range + `audio/mpeg` | `stream.audio` |
| `Api\AiChatController` | قراءة | تحويل `audio` إلى الصنف (المتحكم المحلي غير موصول؛ `api.ai.*` يستخدم `EntityAi`) | — |

**أدلة:**
1. `app/Http/Controllers/AudioController.php:18,29,53` — الصنف، الرفع، `type=audio`.
2. `app/Http/Controllers/Api/AudioController.php:27,38,61,74` — CRUD API مباشر.
3. `app/Http/Controllers/Api/SegmentController.php:37,96,172` — ثلاثة مسارات كتابة.
4. `app/Http/Controllers/AdminDashboardController.php:190,226,428` — القائمة والرابط والعدّ.

### 2.2 الخدمات (21 صفاً)

| الخدمة | الاستهلاك | العملية |
|---|---|---|
| `MediaManagerService` | كتابة/تحقق | `createMedia`/`updateMedia`، `duration`، `defaultFormat`، morph |
| `EntityManagerService` | كتابة | `resolveEntityClass('audio')` |
| `EntityQueryService` | قراءة | بحث/فلترة/ترقيم شامل |
| `EntityContentService` | قراءة/تحقق | أنواع العقد، ترتيب `start_time`، النسخ، `duration` |
| `DashboardStatsService` | إحصاء/عرض | العدّ، الحالات، سلة المحذوفات |
| `AiAccessService` | تفويض | `whereHasMorph` يشمل `Audio` |

**أدلة:**
1. `app/Services/MediaManagerService.php:29,52,120,131,138` — الكتابة والـmorph والصيغة.
2. `app/Services/EntityContentService.php:21,157,221,225,269` — خمسة فروع خاصة بـAudio.
3. `app/Services/DashboardStatsService.php:46,54,72,78,147` — خمسة استهلاكات إحصائية.
4. `app/Services/AiAccessService.php:138` — تقييد الوصول لعقد الصوت.

### 2.3 المزودون والمراقبون (7 صفوف)

| الموضع | الاستهلاك |
|---|---|
| `AppServiceProvider:60` | `Gate::policy(Audio::class, EntityPolicy::class)` |
| `AppServiceProvider:77` | `Audio::flushEventListeners()` |
| `AppServiceProvider:169` | morphMap: `'audio' => Audio::class` |
| `AppServiceProvider:209` | تسجيل 4 مراقبين على `Audio` |
| `EntityCacheObserver:269` | مفاتيح `entities.Audio.*` |
| `EntityAuditObserver:8` | استيراد غير مستخدم؛ التدقيق عبر `getMorphClass` |
| `EntityContentObserver:14` | حذف `nodes()` عند حذف الصوت |

**أدلة:**
1. `app/Providers/AppServiceProvider.php:57-61` — ربط السياسة.
2. `app/Providers/AppServiceProvider.php:206-219` — حلقة تسجيل المراقبين.
3. `app/Observers/EntityContentObserver.php:12-15` — حذف العقد.
4. `app/Observers/EntityCacheObserver.php:269-274` — مفاتيح الكاش.

### 2.4 الأوامر (11 صفاً)

| الأمر | الاستهلاك |
|---|---|
| `ImportTranscripts` | مطابقة ملفات التفريغ بالصوت عبر `file_path/title/slug` ثم إنشاء مقاطع |
| `SeedRealisticData` | `truncate`، بيانات، حالات، 5 مقاطع، نسخ `mp3` |
| `SyncStorage` | تسجيل `mp3/m4a/wav/ogg`، تحديث `duration_ms/bitrate/format` |
| `AiIndexArchiveCommand` | فهرسة `audio` دلالياً |

**أدلة:**
1. `app/Console/Commands/ImportTranscripts.php:152,170,286` — ثلاث نقاط استهلاك.
2. `app/Console/Commands/SyncStorage.php:117,210` — إنشاء وتحديث الميتاداتا.
3. `app/Console/Commands/SeedRealisticData.php:99,346,590` — تفريغ/إنشاء/مقاطع.
4. `app/Console/Commands/AiIndexArchiveCommand.php:33,38` — خريطة الفهرسة.

### 2.5 أدوات AI (6 صفوف)

`EntityResolver` + `GetEntityDetailsTool` + `ReadContentNodeTool` + `SearchArchiveEntitiesTool` + `SemanticArchiveSearchTool` + `UpdateEntityStatusTool` كلها تحوّل `audio` إلى `Audio::class`. `UpdateEntityStatusTool` هي الوحيدة **الكاتبة** (تحديث الحالة بعد موافقة).

**أدلة:**
1. `app/Ai/Adapters/EntityResolver.php:22`.
2. `app/Ai/Tools/SearchArchiveEntitiesTool.php:41,46`.
3. `app/Ai/Tools/UpdateEntityStatusTool.php:58`.
4. `app/Ai/Tools/ReadContentNodeTool.php:50`.

---

## 3. المسارات `audios.*` / `audio.*` وربطها

### 3.1 المسارات الفعلية (15)

| # | Method | URI | Name | Controller | Middleware |
|---|---|---|---|---|---|
| 1-7 | GET/POST/PUT/DELETE | `audios`, `audios/create`, `audios/{audio}`, `audios/{audio}/edit` | `audios.index/create/store/show/edit/update/destroy` | `AudioController` | `web, auth, active` |
| 8 | GET | `audios/{audio}/editor/{child}` | `audios.editor` | `AudioController@editor` (HasEditor) | `web, auth, active` |
| 9 | GET | `stream/audio/{path}` | `stream.audio` | `MediaStreamController@streamAudio` | `web` فقط |
| 10 | GET | `dev/player/{type}/{slug}` | `dev.player` | Closure يختار `Audio::class` | `web` |
| 11-15 | GET/POST/PUT/DELETE | `api/audios`, `api/audios/{audio}` | `api.audios.index/store/show/update/destroy` | `Api\AudioController` | `api, auth:sanctum` |

**ربط المتحكم:** `Route::resource('audios', AudioController::class)` يستدعي `EntityController` المجرّد؛ `AudioController` يحدد `Audio::class` و`Audios` و`audios` وطلبي التحقق. مسار المحرر يستخدم `HasEditor::editor` ثم `EntityContentService::prepareEditorData`.

**أدلة:**
1. `routes/web.php:154` — `Route::resource('audios', AudioController::class);`
2. `routes/web.php:155` — `audios.editor`.
3. `routes/web.php:66-68` — `stream.audio`.
4. `routes/api.php:25` — `apiResource('audios', ...)`.
5. `app/Http/Controllers/AudioController.php:18-22` — الربط الفعلي.
6. `php artisan route:list --json` — 15 سجلاً بالـmiddleware.

### 3.2 مسارات مشار إليها وغير مسجّلة

| المرجع | الرابط | الحالة |
|---|---|---|
| `AdminDashboardController:226` | `/audios/{slug}/player` | **غير مسجّل** (لا `audios.player`) |
| `DashboardStatsService:155` | `/audios/{id}/restore` | **غير مسجّل** (لا `audios.restore`) |
| `resources/js/Components/Table/AssetTableView.vue:875` | `/audios/${row.slug}/player` | يعتمد على رابط ميت (A6) |
| `resources/js/Components/Table/DenseDataTable.vue:400` | نفس الرابط | يعتمد على رابط ميت (A6) |

`audios.bulk-destroy` و`audios.force-delete` غير مسجّلين أيضاً، ولا مراجع لهما في صفحات Audio.

**أدلة:**
1. `php artisan route:list --json | grep audios` — لا `player` ولا `restore`.
2. `app/Http/Controllers/AdminDashboardController.php:226`.
3. `app/Services/DashboardStatsService.php:155`.
4. `resources/js/ziggy.js` — لا مفاتيح `audios.player`/`audios.restore`.

---

## 4. الاسم البوليمورفي `audio` و`*_type`

`audio` هو اسم morphMap الرسمي، ويُكتب في `versions.versionable_type` و`content_nodes.entity_type` و`activities.entity_type`، ويُقرأ في علاقات الناشر/اللغة.

**أدلة:**
1. `app/Providers/AppServiceProvider.php:166-191` — `'audio' => Audio::class` داخل `Relation::morphMap`.
2. `app/Services/MediaManagerService.php:129-131` — `'versionable_type' => $entity->getMorphClass()`.
3. `app/Models/ContentNode.php:83-88` — `setEntityTypeAttribute` يطبّع اسم الصنف إلى alias، و`:94-98` يجعل `audio` افتراضياً `segment`.
4. `app/Models/Publisher.php:59` و`app/Models/Language.php:74` — `where('versions.versionable_type', 'audio')`.
5. `app/Console/Commands/SeedRealisticData.php:666` — كتابة `versionable_type` بقيمة `audio`.

> ملاحظة: `ContentNode::$fillable` يحتوي `audio_id`، لكنه **ليس** مفتاحاً أجنبياً لـ`videos`؛ هو accessor افتراضي يعيد `entity_id` عندما `entity_type='audio'` (`ContentNode.php:147-156`). لا يجوز الخلط بينه وبين `videos.audio_id`.

---

## 5. إلزامي: `Audio::videos()` و`Video.audio_id`

### النتيجة: **لا يوجد مستهلك واحد.**

| السؤال | الجواب | الدليل |
|---|---|---|
| هل يعرّف `Audio` علاقة `videos()`؟ | **لا** | `app/Models/Audio.php` (97 سطراً) لا يحتوي أي علاقة، فقط accessors للمدة/الصيغة |
| هل يعرّف `Video` علاقة `audio()` أو `audio_id`؟ | **لا** | `app/Models/Video.php` (51 سطراً) لا يحتوي `audio_id` في `$fillable` ولا دالة `audio()` |
| هل يوجد عمود `videos.audio_id`؟ | **نعم، مخطط فقط** | `database/migrations/2026_01_01_000023_create_videos_table.php:65` (`nullable`, `nullOnDelete`) و`:87` فهرس |
| هل يقرأ/يكتب أي كود في `app/` أو `routes/` هذا العمود؟ | **لا** | `grep -rn "audio_id" app routes --include=*.php` يعطي سطراً واحداً فقط: `app/Models/ContentNode.php:66` |
| هل وُجدت `Audio::videos()` تاريخياً؟ | **لا** | `git log -S"function videos" -- app/Models/Audio.php` فارغ في `zaidd`/`hassan`/`postgre` |
| هل وُجد `audio_id` في `Video` تاريخياً؟ | **لا** | `git log -S"audio_id" -- app/Models/Video.php` فارغ في المستودعات الثلاثة |

**سياق تاريخي (إشارة فقط، التفصيل لـA6):** `audio_id` تاريخياً كان مفتاح `AudioSegment` (`master:app/Models/Audio.php:86` — `hasMany(AudioSegment::class, 'audio_id', 'id')`)، لا مفتاح `Video`. بعد حذف `AudioSegment` بقي العمود في مخطط `videos` بلا أي كود.

**أدلة إضافية:**
1. `database/migrations/2026_01_01_000023_create_videos_table.php:65` — العمود موجود.
2. `app/Models/Video.php:22-37` — `$fillable` لا يضم `audio_id`.
3. `app/Models/ContentNode.php:66` — الاستخدام الوحيد لكلمة `audio_id` في `app/`.
4. `git --git-dir=zaidd.git grep -n "audio_id" master` — كله `AudioSegment`/migration، لا `Video`.

---

## 6. إلزامي: `book_id` / `series_id` / `language_id` في `Audio`

### النتيجة: **أعمدة مخطط بلا مستهلك مباشر.**

| العمود | في جدول `audios` | مستهلك PHP/HTTP | البديل الفعلي |
|---|---|---|---|
| `series_id` | `...000022_create_audios_table.php:30` | **0** | علاقة `series()` البوليمورفية عبر `seriables` (`HasPolymorphicRelations.php:100-104`)، و`Series::addEntity` |
| `book_id` | `:58` | **0** | لا شيء لـ`Audio`؛ `ContentNode::getBookIdAttribute` يخص العقد لا الصوت |
| `language_id` | `:59` | **0** مباشر | `Language::audios()` عبر `versions.language_id` (`app/Models/Language.php:65-75`) |

**أدلة الغياب:**
1. `grep -rn "book_id\|series_id\|language_id" app/Http app/Services app/Observers app/Console app/Ai routes --include=*.php` — النتيجة الوحيدة `SeriesController.php:49` وهي مفتاح استجابة JSON، لا استعلام على `Audio`.
2. `grep` على `app/Models/Audio.php` + `StoreAudioRequest` + `UpdateAudioRequest` + `AudioController` + `Api/AudioController` + `MediaManagerService` — **صفر** ذكر لهذه الأعمدة.
3. `app/Models/Audio.php:29-47` — `$fillable` لا يضم `series_id/book_id/language_id`.
4. `database/migrations/2026_01_01_000022_create_audios_table.php:30,58,59` — الأعمدة موجودة فقط.
5. `app/Traits/HasPolymorphicRelations.php:100-104` + `app/Models/Series.php:46-54` — السلسلة تُربط عبر `seriables`، لا عبر `audios.series_id`.
6. `app/Models/Language.php:65-75` — اللغة تُشتق من `Version`، لا من `Audio`.

**أثر عملي:** أي شاشة تعتمد على `audios.series_id` أو `audios.book_id` أو `audios.language_id` لن تجد كاتباً في طبقة PHP. الحقول موجودة في القاعدة وقد تُملأ يدوياً/خارجياً فقط.

---

## 7. منطق الوسائط/البث/التخزين

### 7.1 مسار البث

`MediaStreamController@streamAudio` يبث بـ`audio/mpeg` ويدعم `Range` (206). المسار `stream.audio` مسجّل بـ`web` فقط، بلا `auth` وبلا `can:stream_media`، رغم تعريف البوابة `stream_media` في `AppServiceProvider:97`.

**أدلة:**
1. `app/Http/Controllers/MediaStreamController.php:21-24` — `streamAudio` + `imports/` + `audio/mpeg`.
2. `app/Http/Controllers/MediaStreamController.php:35-40` — قراءة من `storage_path('app/public/...')` ثم fallback `imports/`.
3. `routes/web.php:61-69` — `stream.audio` داخل مجموعة `web` فقط.
4. `app/Providers/AppServiceProvider.php:97` — `Gate::define('stream_media', ...)` غير مستخدمة في المسار.

### 7.2 التخزين والرفع

الرفع يذهب إلى قرص `media` (جذر `storage/app/public/media`) تحت مجلد `audio`، بينما البث يقرأ من `storage/app/public/{path}` وfallback `imports/`. النتيجة: ملف مرفوع عبر النموذج بمسار `audio/xxx.mp3` يُبحث عنه في `storage/app/public/audio/xxx.mp3` لا `storage/app/public/media/audio/xxx.mp3`.

**أدلة:**
1. `app/Http/Controllers/AudioController.php:29` — `'file' => 'audio'`.
2. `app/Http/Controllers/EntityController.php:634-647` — القرص `media` ثم `store($directory, $disk)`.
3. `config/filesystems.php:50-53` — جذر `media` = `storage/app/public/media`.
4. `app/Http/Controllers/MediaStreamController.php:35` — `storage_path('app/public/' . $path)`.
5. `app/Models/Entity.php:124-135` — `file_url` يستخدم قرص `media`، بينما `EntityContentService.php:217` يستخدم `asset('storage/'.$entity->file_path)`؛ مصدران مختلفان للرابط.

### 7.3 حقول الوسائط

| الحقل | مخطط `audios` | `Audio::$fillable` | كاتب عبر الويب | قارئ |
|---|---|---|---|---|
| `file_path` | `:41` | نعم (44) | `EntityController::handleFileUploads` | `ImportTranscripts`، `EntityContentService`، `Entity::file_url` |
| `cover_path` | `:42` | نعم (43) | `handleFileUploads` (`cover`) | `Entity::cover_url` |
| `stream_url` | `:43` | **لا** | **لا** | **لا** (`grep` فارغ) |
| `file_size_bytes` | `:45` | **لا** (`file_size` بدلاً منه) | **لا** | `AdminDashboard:221` يقرأ `file_size` غير الموجود |
| `format` | `:46` | نعم (38) | لا من الويب (DB default) | `AdminDashboard:218`، `SyncStorage:215` |
| `bitrate` | `:47` | نعم (36/39) | **لا** من الويب | `AdminDashboard:219`، `SyncStorage:214` |
| `sample_rate` | `:48` | نعم (37/40) | **لا** من الويب | `AdminDashboard:220` |
| `channels` | `:49` | **لا** | **لا** | **لا** |
| `waveform_data` | `:51` | **لا** | **لا** | **لا** |
| `transcription_status` | `:52` | **لا** | **لا** | **لا** |

**أدلة:**
1. `app/Models/Audio.php:29-47` — `$fillable` يشمل `file_size` لا `file_size_bytes`، ويخلو من `stream_url/channels/waveform_data/transcription_status`.
2. `database/migrations/2026_01_01_000022_create_audios_table.php:41-52` — الأعمدة الفعلية.
3. `app/Http/Requests/StoreAudioRequest.php:12-27` — لا `duration/bitrate/sample_rate/format/stream_url/series_id/book_id/language_id`.
4. `app/Http/Controllers/AdminDashboardController.php:217-221` — قراءة `duration_ms/format/bitrate/sample_rate/file_size`.
5. `grep -rn "stream_url" app routes resources/js` — **صفر** نتيجة.

### 7.4 `MediaManagerService`: ما يكتبه فعلاً

`createMedia`/`updateMedia` يكتبان فقط: `title`, `description`, `type`, `cover_path`, `file_path`, `code`, و`duration` إن وُجد. لا يكتبان `bitrate`, `sample_rate`, `format` على جدول `audios` (بل `format` على `Version`)، ولا `series_id/book_id/language_id/stream_url`.

**أدلة:**
1. `app/Services/MediaManagerService.php:82-124` — `prepareEntityData` (الحقول أعلاه فقط).
2. `app/Services/MediaManagerService.php:127-140` — `format` يُكتب في `Version` لا `Audio`.
3. `app/Services/MediaManagerService.php:145-163` — التحقق لا يضم الحقول المفقودة.
4. `app/Http/Controllers/AudioController.php:50-63` — يمرر بيانات الطلب المفُلترة فقط.

### 7.5 عيب وظيفي: التحديث الجزئي

`MediaManagerService::updateMedia` يستدعي `validateMediaData($data)` التي تشترط `title` دائماً (`:146`). بينما `UpdateAudioRequest` يجعل `title` اختيارياً (`sometimes`). لذلك أي تحديث لا يرسل `title` سيفشل بـ`ValidationException` قبل الوصول لقاعدة البيانات.

**أدلة:**
1. `app/Services/MediaManagerService.php:52-54` + `:145-147`.
2. `app/Http/Requests/UpdateAudioRequest.php:17` — `'title' => 'sometimes|string|max:255'`.
3. `app/Http/Controllers/AudioController.php:56-57` — يمرر `$data` كما هو.

---

## 8. `AudioSegment`: إشارة فقط (التفصيل لـA6)

- لا يوجد صنف `app/Models/AudioSegment.php` في HEAD (`ls` يفشل).
- لا يوجد أي ذكر في `app/` أو `routes/` (`grep -rni "AudioSegment" app routes` فارغ).
- حُذف في `85f84fe` (2026-10-13) ضمن «تطهير آخر نماذج التوافقية الصورية… وتوحيد الشجرة في ContentNode».
- `EntityContentObserver` الحالي يحذف `$entity->nodes()` فقط، لا `AudioSegment`؛ النسخة التاريخية كانت تحذف `AudioSegment::where('audio_id', ...)`.
- بقايا `AudioSegmentEditor.vue` موجودة في الواجهة (A6).

**أدلة:**
1. `git log --diff-filter=D -- app/Models/AudioSegment.php` → `85f84fe`.
2. `app/Observers/EntityContentObserver.php:12-15` — `nodes()`.
3. `grep -rni "AudioSegment" app routes --include=*.php` — لا نتيجة.
4. `resources/js/Technologies/Editor/Core/AudioSegmentEditor.vue` موجود (بقايا واجهة).

---

## 9. مخاطر وفجوات مرصودة

| # | الفجوة | الأثر | الدليل |
|---|---|---|---|
| G1 | `Audio` بلا `videos()` و`Video` بلا `audio()` مع وجود `videos.audio_id` | علاقة أب/ابن غير قابلة للاستخدام من Eloquent؛ العمود يتيم | `app/Models/Audio.php:25-97`، `app/Models/Video.php:18-51`، migration `:65` |
| G2 | `series_id/book_id/language_id` في `audios` بلا مستهلك | حقول ميتة أو تُملأ خارج التطبيق؛ خطر تعارض مع `seriables` | migration `:30,58,59`; `Series.php:46-54` |
| G3 | `stream_url` بلا كاتب/قارئ | عمود ميت؛ البث يعتمد `file_path` فقط | `grep stream_url` فارغ |
| G4 | مسار البث يقرأ `app/public` بينما الرفع إلى قرص `media` | 404 لملفات مرفوعة عبر النموذج | `MediaStreamController:35`; `filesystems.php:52`; `EntityController:646` |
| G5 | `stream.audio` بلا `auth`/`can:stream_media` | بث عام غير مقيّد بالبوابة المعرّفة | `routes/web.php:61-69`; `AppServiceProvider:97` |
| G6 | `player_url` و`restore_url` لمسارات غير مسجّلة | روابط 404 من لوحة التحكم | `AdminDashboard:226`; `DashboardStats:155`; route:list |
| G7 | `TopicController` يحمّل `audios` غير المعرّفة في `Topic` | `RelationNotFoundException` عند فتح Topics | `TopicController:21`; `Topic.php` (لا `audios`) |
| G8 | تحديث الصوت يفشل بلا `title` | تعطّل التحديث الجزئي | `MediaManagerService:146`; `UpdateAudioRequest:17` |
| G9 | `file_size` مقابل `file_size_bytes` | قراءة/كتابة عمود غير موجود؛ واجهة تعرض قيمة وهمية | `Audio.php:41`; migration `:45`; `AdminDashboard:221` |
| G10 | `Api\AudioController` بلا Gate/FormRequest | إنشاء/تعديل/حذف بصلاحية `auth:sanctum` فقط، و`$request->all()` | `Api/AudioController.php:24-78`; `routes/api.php:22-25` |
| G11 | Web create/update لا يكتب `duration/bitrate/sample_rate/format` | البيانات الوصفية للصوت تبقى افتراضية إلا عبر API/SyncStorage | `StoreAudioRequest`; `MediaManagerService:82-124` |
| G12 | `SyncStorage` يمرر `author_id` غير الموجود في `audios` | يُتجاهل بصمت لأن `author_id` ليس في `$fillable`، فلا يُنشأ ارتباط مؤلف فعلي | `SyncStorage:124`; `Audio.php:29-47`; migration `audios` |
| G13 | `EntityAuditObserver` و`ReaderController` و`UnifiedEditorController` تستورد `Audio` بلا استخدام | كود ميت/التباس | `EntityAuditObserver:8`; `ReaderController:7`; `UnifiedEditorController:8` |
| G14 | `app/Http/Controllers/Api/AiChatController.php` غير موصول بأي مسار؛ المسارات الفعلية تستخدم `EntityAi\Http\Controllers\AiChatController` | منطق تحويل `audio` مكرر وغير تنفيذي | `routes/web.php:110-117`; `php artisan route:list`; `Api/AiChatController.php:211-241` |

---

## 10. أدلة «غير موجود» الإلزامية

| الادعاء | أمر الإثبات | الناتج |
|---|---|---|
| لا مستهلك لـ`Audio::videos()` | `grep -rn "Audio::.*videos\|audio->videos\|->videos()" app routes` | لا نتيجة تخص Audio |
| لا تعريف لـ`videos()` في Audio | `grep -n "function videos" app/Models/Audio.php` | لا نتيجة |
| لا `Video::audio()` | `grep -n "function audio" app/Models/Video.php` | لا نتيجة |
| لا كتابة/قراءة لـ`Video.audio_id` | `grep -rn "audio_id" app routes --include=*.php` | `ContentNode.php:66` فقط |
| لا مستهلك لـ`book_id/series_id/language_id` في Audio | `grep -rn "book_id\|series_id\|language_id" app/Http app/Services app/Observers app/Console app/Ai routes` | `SeriesController.php:49` فقط (مفتاح JSON) |
| لا مستهلك لـ`stream_url` | `grep -rn "stream_url" app routes resources/js` | لا نتيجة |
| لا مستهلك لـ`AudioSegment` | `grep -rni "AudioSegment" app routes --include=*.php`؛ `ls app/Models/AudioSegment.php` | لا نتيجة؛ الملف غير موجود |
| لا مسار `audios.player` | `php artisan route:list --json` | غير موجود |
| لا مسار `audios.restore` | `php artisan route:list --json` | غير موجود |

---

## 11. ملفات التسليم

| الملف | المحتوى |
|---|---|
| `docs/كشف-Audio/consumers.csv` | 100 صف استهلاك، 11 عموداً، 50 ملفاً |
| `docs/كشف-Audio/agents/A5/report.md` | هذا التقرير |

**حدود الملكية:** لم يُحلَّل `Book`/`Manuscript`/`Video`/`ContentNode`/`AudioSegment` ككشف مستقل؛ ذُكروا فقط بمقدار ارتباطهم باستهلاك `Audio`. تفاصيل `AudioSegment` و`Video.audio_id` المخططية تبقى لـA3/A4/A6.

# تقرير الوكيل A6 — اختبارات `Audio` وواجهته وتراث `AudioSegment`

## 0. النطاق والمنهج

- الاختبارات: `tests/**` بحثاً عن `Audio` / `audios` / `audio` / `AudioSegment` / `audio_id`.
- الواجهة: `resources/js/Pages/Audios/**` (Index/Create/Edit/Show).
- التراث: `AudioSegment` في المستودعات المحلية الثلاثة + المستودع الحالي، بالتاريخ والـblobs.
- لم يُعدَّل أي ملف خارج `docs/كشف-Audio/`، ولم يُحلَّل `Book`/`Manuscript`/`Video`/`ContentNode` ككشف مستقل.
- كل ادعاء حالي بـ`path:line`، وكل ادعاء تاريخي بـcommit/blob.

## 1. الأرقام

| المقياس | القيمة |
|---|---|
| ملفات اختبار تذكر `Audio`/`audios`/`audio_id`/`AudioSegment` | **49** |
| منها ملفات Dusk | 15 |
| منها ملفات Dusk تشير إلى `AudioSegment` غير الموجود | **8** (27 سطراً) |
| صفحات `Pages/Audios` | **4** (Index/Create/Edit/Show) |
| اختبارات `Video.audio_id` | **0** |
| اختبارات `Audio::videos()` | **0** |
| اختبارات حذف `Audio` → `Video` (nullOnDelete) | **0** |
| اختبارات `Audios/Create` أو `Audios/Edit` | **0** |
| اختبارات cascade حذف `Audio` → `content_nodes` | **0** (المختبر للكتاب فقط) |

## 2. جرد الاختبارات (ملخص)

الملف الكامل بالأعمدة التسعة: `docs/كشف-Audio/tests.csv` (49 صفاً + صف نتيجة سلبية).

### 2.1 اختبارات جوهرية للصوت
- `tests/Unit/Models/AudioTest.php` — الموديل فقط: extends Entity، الحقول، `duration_in_minutes`, `duration_formatted` (`:15-50`). لا DB/media/علاقات.
- `tests/Feature/Entities/Media/MediaControllersTest.php` — create/update/delete عبر الويب (`:33-71`). لا تلمس `audio_id`.
- `tests/Feature/Entities/Common/CoreEntitiesCRUDTest.php` — دورة CRUD كاملة + Inertia Index/Show (`:169-208`). لا Create/Edit.
- `tests/Feature/Api/CoreApiEndpointsTest.php` — إنشاء عبر API فقط (`:48-61`).
- `tests/Feature/Storage/MediaStorageAndUploadTest.php` — رفع `file`/`cover` (`:143-169`).
- `tests/Feature/Entities/Common/EntityWorkflowTest.php` — إنشاء مع ملف (`:74-94`).
- `tests/Feature/Console/ConsoleCommandsTest.php` + `StorageSyncTest.php` — seed ومزامنة التخزين (`:100-147`, `:32-56`).
- `tests/Feature/Entities/Common/EntitySlugRoutingTest.php` — slug في المسار (`:42-54`).
- `tests/Feature/Entities/Common/EntityVersioningTest.php` — تجميع `code` (`:61-69`).
- `tests/Feature/Entities/Manuscripts/ManuscriptCreationIntegrationTest.php` — حقل `code` (`:114-131`).

### 2.2 اختبارات ContentNode بصفتها وعاء مقاطع الصوت
- `tests/Feature/ContentNodes/UnifiedContentTest.php:25-76,195-204`.
- `tests/Feature/ContentNodes/ContentNodeArchitectureTest.php:131-140`.
- `tests/Feature/Entities/Books/BookChildTest.php:187-199` — يسمّيها "Adapter Audio Segment" ويستخدم `ContentNode.audio_id`.
- `tests/Feature/Editor/PolymorphicSaveTest.php:71-88`.
- `tests/Feature/Studio/SegmentEditingAndSaveTest.php`, `SmartSplitterTest.php`, `ComprehensiveStudioSaveAndReloadTest.php`.

### 2.3 اختبارات عرضية (عدّ/إحصاء/سلوك عام)
`DashboardTruthTest`, `ServerSidePaginationTest`, `SuperAdminDashboardTest`, `ControllerAccessTest`, `InertiaResponseTest`, `SecurityValidationTest`, `ContentStatusIntegrationTest`, `FactorySmokeTest`, `FactoryGenerationTest`, `ActivityTest`, `EntityAuditObserverTest`, `EntityLifecycleObserverTest`, `DashboardStatsServiceTest`, `CompletePolymorphicSystemTest`, `PolymorphicRelationsIntegrationTest`.

### 2.4 اختبارات ميتة
ثمانية ملفات Dusk تستورد/تنشئ `App\Models\AudioSegment` غير الموجود:
`StudioContentProcessTest`, `StudioDuplicationTest`, `StudioInteractionTest`, `StudioNavigationTest`, `StudioPlayerEditTest`, `StudioReloadTest`, `StudioSegmentEditTest`, `StudioSmartSplitterTest` (27 سطراً؛ `grep -rn AudioSegment tests` = 27).

إضافة: `tests/Browser/ChromeRealisticVerificationTest.php` ملفه سطر واحد يحتوي `\n` حرفياً، أي ليس PHP صالحاً (`head -c 300 | cat -A`).

## 3. النتيجة الإلزامية: `Video.audio_id` / `Audio::videos()` / حذف Audio→Video

**لا يوجد أي اختبار. العدد = 0.**

الأدلة:
1. `grep -rn "Audio::videos\|->videos()" tests app --include="*.php"` ⇒ لا نتائج.
2. `grep -rn "'audio_id' =>" tests` ⇒ نتيجتان فقط، كلتاهما `ContentNode` وليست `Video`:
   - `tests/Feature/Entities/Books/BookChildTest.php:189` (`ContentNode::create(['audio_id'=>…])`).
   - `tests/Browser/Studio/StudioContentProcessTest.php:103` (`AudioSegment::create(['audio_id'=>…])` — ميت).
3. `grep -n "audio" app/Models/Video.php` ⇒ `audio_codec` فقط (`:31`)؛ **لا علاقة `audio()`**.
4. `grep -n "videos\|audio_id" app/Models/Audio.php` ⇒ لا نتائج.
5. العمود موجود في الهجرة فقط: `database/migrations/2026_01_01_000023_create_videos_table.php:65` (`nullable()->constrained('audios')->nullOnDelete()`) و`:87` فهرس `['audio_id','status']`.

⇒ لا اختبار للعلاقة، ولا اختبار لسلوك `nullOnDelete` عند حذف Audio، ولا اختبار للعلاقة العكسية.

## 4. الواجهة

التفصيل في `docs/كشف-Audio/ui.md`. الخلاصة:

- 4 صفحات، كلها Inertia + `useForm`/`router`، بلا أي `fetch`/`axios` مباشر.
- المسارات: `audios.index/create/store/show/edit/update/destroy` + `reader.show` + `dev.player` + `studio.show` + `authors.show`.
- `Index` يعلن `audios, filters, categories, tags` لكن الخلفية ترسل `audios, filters` فقط (`EntityController.php:244-247`)، و`filters` لا يحوي إلا `search` لأن `getFilterableRelations()` فارغة.
- `duration` يُرسل من Create/Edit (`Create.vue:19`, `Edit.vue:20`) لكنه غير موجود في `StoreAudioRequest`/`UpdateAudioRequest`، و`validated()` يسقطه (`EntityController.php:271-286`).
- لا حقول `categories`/`tags` في Create/Edit رغم دعم الطلب والخدمة.
- لا زر حذف في أي صفحة.
- لا `audio_id` ولا `videos` في أي صفحة.

التغطية: `Audios/Index` و`Audios/Show` فقط (اختبارا وجود component)، و`Create/Edit` = 0.

## 5. تراث `AudioSegment`

التفصيل والأدلة في `docs/كشف-Audio/legacy-AudioSegment.md`. الخلاصة:

| السؤال | الجواب |
|---|---|
| وُجد؟ | نعم، `app/Models/AudioSegment.php` في `zaidd`/`hassan`/`postgre` |
| أول ظهور كود | `3ccc288` — 2026-01-07 19:03 — blob `7331f0c` |
| آخر ظهور (وجود الملف) | `fbe8186` — 2026-10-13 21:45 — blob `c1c66f8` |
| آخر تعديل Mongo | `609edf7` — 2026-04-05 — blob `4197693` |
| تحوّل إلى Adapter | `f495c3f` — 2026-09-30 |
| الحذف | `85f84fe` — 2026-10-13 22:11 |
| جدول SQL؟ | لا. collection MongoDB باسم `audio_segments` فقط |
| أُسقط؟ | لا دليل بعد حذف هجرة `071fc19`; الإسقاط الوحيد كان في `down()` محذوف |
| بقي بلا نموذج؟ | نعم، الاسم في `MongoIndexSeeder.php:26-30` |
| البديل | `ContentNode` (`entity_type='audio'`, `type='segment'`) — لا `content_chunks` ولا JSON في `audios` |
| كود ميت | 8 ملفات Dusk (27 إشارة)، `AudioSegmentEditor.vue` غير مستورد، أصل build، `MongoIndexSeeder`، اسم دالة في `SeedRealisticData` |

**قاعدة الالتزام:** لم يُقترح ولا يُقترح دمج أي عضو من `AudioSegment` (`audio_id`, `slug`, `type`, `title`, `order`, `content_blocks`, `metadata`, `start_time`, `end_time`, `content`, `audio()`) في `Audio`.

## 6. أهم 5 فجوات

1. **صفر تغطية لعلاقة `Video.audio_id`/`Audio::videos()` وحذف Audio→Video** — لا اختبار ولا حتى علاقة معلنة في الموديلين.
2. **8 ملفات Dusk ميتة** تستورد `AudioSegment` غير الموجود (27 إشارة) ⇒ حزمة studio browser tests لا تُحمَّل أصلاً.
3. **`duration` لا يُحفظ من الواجهة**: يُرسل في Create/Edit لكنه غائب عن قواعد التحقق، و`validated()` يأسقطه، رغم دعم `MediaManagerService`.
4. **فلتر/تصنيفات Index معطّل**: `categories`/`tags` غير مرسلة من الخلفية، و`getFilterableRelations` فارغة، فلا فلترة تصنيف/وسم ولا قائمة تصنيفات.
5. **لا اختبارات لصفحتي Create/Edit ولا لعقد props ولا للحذف من الواجهة**، ولا اختبار cascade حذف Audio→`content_nodes` (المختبر كتاب فقط).

فجوة إضافية: لا اختبار لسياسة/تفويض `Audio` تحديداً، ولا لـ`siblings` في صفحة صوت (المختبر مخطوطة فقط).

## 7. الملفات المسلَّمة

- `docs/كشف-Audio/tests.csv` — 49 ملف اختبار + صف نتيجة سلبية.
- `docs/كشف-Audio/ui.md` — 4 صفحات، العقد، الفجوات، الأدلة.
- `docs/كشف-Audio/legacy-AudioSegment.md` — الأجوبة الستة بالأدلة.
- `docs/كشف-Audio/agents/A6/report.md` — هذا التقرير.

## 8. ملحق الأدلة (أوامر منتقاة)

```bash
grep -rlE "Audio|audios|audio_id|AudioSegment|audio_segments" tests --include="*.php" | wc -l
# 49

grep -rn "AudioSegment" tests --include="*.php" | wc -l
# 27

ls app/Models | grep -i segment
# (لا نتائج)

git cat-file -e HEAD:app/Models/AudioSegment.php
# فشل

git --git-dir=…/zaidd.git log --all --diff-filter=A --summary -- '*AudioSegment*'
# 3ccc288 create app/Models/AudioSegment.php
# 7595e17 create …/AudioSegmentEditor.vue

git --git-dir=…/hassan.git show f495c3f -- app/Models/AudioSegment.php
# Mongo Model → extends ContentNode

git show 85f84fe --stat
# delete app/Models/AudioSegment.php (39 lines)

grep -rn "audio_segments" database/migrations
# (لا نتائج)

sed -n '26,30p' database/seeders/MongoIndexSeeder.php
# $db->audio_segments->createIndex(...)
```

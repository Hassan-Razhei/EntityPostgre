# تراث `AudioSegment` — كشف A6

> القاعدة الحاكمة: **أي عضو من `AudioSegment` لا يُدمج في `Audio`**. هذا الملف يوثّق التراث فقط، ولا يوصي بإضافة `audio_id` أو `segments()` أو `start_time/end_time` إلى `Audio`.

## 0. الخلاصة التنفيذية

- **وُجد صنف `AudioSegment`** في `app/Models/AudioSegment.php`، أول كود في `3ccc288` (2026-01-07) داخل مستودعي `zaidd` و`hassan`.
- بدأ **موديل MongoDB** على collection باسم `audio_segments`، ثم تحوّل إلى **محوّل توافق (adapter) يرث `ContentNode`** في `f495c3f` (2026-09-30)، ثم **حُذف** في `85f84fe` (2026-10-13).
- **لا يوجد جدول SQL باسم `audio_segments`** في أي تاريخ. الذي وُجد هو **collection MongoDB** فقط.
- **لا يوجد الآن صنف** `AudioSegment` في أي فرع من فروع المستودع الحالي (`git cat-file -e HEAD:app/Models/AudioSegment.php` = فشل).
- **البديل الفعلي هو `ContentNode`** (`content_nodes`, `entity_type='audio'`, `type='segment'|'track'`)، وليس `content_chunks` ولا JSON داخل `audios`.
- بقي **كود ميت** يشير إليه: 8 ملفات Dusk (27 إشارة)، ومكوّن Vue غير مستورد، وأصل build قديم، و`MongoIndexSeeder`.

## 1. هل وُجد صنف `AudioSegment`؟ وفي أي مستودع/فرع؟

نعم.

| الدليل | النتيجة |
|---|---|
| `git --git-dir=…/zaidd.git log --all --diff-filter=A --summary -- '*AudioSegment*'` | `3ccc288` أضاف `app/Models/AudioSegment.php`، و`7595e17` أضاف `resources/js/Pages/Editor/Components/Content/AudioSegmentEditor.vue` |
| نفس الأمر في `hassan.git` | نفس الـcommit `3ccc288` ونفس الملفات (تاريخ مشترك) |
| نفس الأمر في `postgre.git` | `5563536` أضاف `app/Models/AudioSegment.php` و`resources/js/Technologies/Editor/Core/AudioSegmentEditor.vue` |
| `git cat-file -e HEAD:app/Models/AudioSegment.php` في المستودع الحالي | فشل ⇒ الملف غير موجود في `HEAD` |
| فحص كل الفروع المحلية/البعيدة (`main`, `EntityAdapter`, `EntityAISDK`, `EntityAuth`, `EntityFront`, `EntityRefactor`, `entity-storage`) | `no` في كلها |
| `ls app/Models | grep -i segment` | لا نتائج |

**المستودعات/الفروع التي تحويه تاريخياً:**
- `zaidd.git` — فرع `master` (آخر لمسة `609edf7`, 2026-04-05).
- `hassan.git` — فرع `master` (آخر لمسة `f495c3f`, 2026-09-30).
- `postgre.git` — الفروع `EntityAdapter`, `EntityAISDK`, `EntityRefactor` تحوي commit الحذف `85f84fe`؛ فرع `main` (HEAD `7e5639e`) ما زال يحوي النسخة القديمة لأن الحذف على فرع آخر.
- المستودع الحالي `EntityAdapter` — الفرع `EntityAdapter` يحوي الحذف (`git merge-base --is-ancestor 85f84fe HEAD` = صحيح).

## 2. أول ظهور وآخر ظهور (تاريخ + commit/blob) والمراحل

### الخط الزمني

| التاريخ | الحدث | commit | blob |
|---|---|---|---|
| 2026-01-06 21:26 | أول ذكر تصميمي في وثائق (ليس كوداً) | `b147fe2` (zaidd/hassan) | — |
| 2026-01-07 19:03 | **أول ظهور كود**: موديل MongoDB | `3ccc288` | `7331f0c86120a3a68ed4def8c71b35c373f166cd` |
| 2026-01-14 22:34 | تعديل دعم حزم Audio/Video | `910d9af` | — |
| 2026-02-16 22:38 | تعديل ضمن تقويم Studio | `e8ff364` | — |
| 2026-04-05 00:52 | **آخر تعديل لنسخة MongoDB** | `609edf7` | `4197693aabaca4432973b0f434bdd1b5e94648cc` |
| 2026-09-30 02:28 | **تحوّل إلى محوّل `ContentNode`** | `f495c3f` (hassan) | `c1c66f8559f7951a5b8ddaf834c8d7df279ac63f` |
| 2026-10-04 00:18 | نسخ المحوّل إلى قاعدة postgre | `5563536` | `c1c66f8…` |
| 2026-10-13 21:45 | **آخر commit يوجد فيه الملف** (دون تعديله) | `fbe8186` | `c1c66f8…` |
| 2026-10-13 22:11 | **الحذف النهائي** | `85f84fe` ("تطهير آخر نماذج التوافقية الصورية… Cycle 4") | — |

### المراحل الثلاث

**أ) موديل MongoDB (2026-01-07 → 2026-09-29)**
```php
class AudioSegment extends Model
{
    protected $connection = 'mongodb';
    protected $collection = 'audio_segments';
    protected $primaryKey = '_id';
    protected $keyType = 'string';
    protected $guarded = [];
    public function audio() { return $this->belongsTo(Audio::class, 'audio_id', 'id'); }
}
```
الدليل: `git show 4197693` (zaidd) — وهو blob آخر نسخة Mongo. الحقول المعلنة: `audio_id, slug, type, title, order, content_blocks, metadata, start_time, end_time, content`.

**ب) محوّل `ContentNode` (2026-09-30 → 2026-10-13)**
```php
class AudioSegment extends ContentNode
{
    protected static function booted() { … $model->type='segment'; $model->entity_type='audio'; … }
    public function getAudioIdAttribute(): ?string { return $this->entity_id; }
    public function setAudioIdAttribute($value): void { $this->attributes['entity_id']=$value; … }
    public function audio() { return $this->belongsTo(Audio::class, 'entity_id'); }
}
```
الدليل: `git show f495c3f -- app/Models/AudioSegment.php`؛ و`git show 5563536:app/Models/AudioSegment.php`؛ و`git show 85f84fe^:app/Models/AudioSegment.php`.

**ج) الحذف (2026-10-13)**
`85f84fe` حذف الملف (39 سطراً) مع `BookChild` و`VideoSegment`، وعدّل `ContentNode` و`SeedRealisticData` و`BookChildTest` (`git show --stat 85f84fe`).

## 3. هل وُجد جدول `audio_segments` SQL؟ أم collection MongoDB؟ وهل أُسقط؟

**collection MongoDB، ولا يوجد جدول SQL إطلاقاً.**

1. الموديل يعلن `$connection = 'mongodb'` و`$collection = 'audio_segments'` صراحة (blob `4197693`).
2. هجرة `2026_01_07_000000_migrate_to_separated_collections.php` (في `3ccc288`) تنشئ البيانات عبر `AudioSegment::create`، وفي `down()`:
   ```php
   $connection = app('db')->connection('mongodb');
   $db->dropCollection('manuscript_pages');
   $db->dropCollection('audio_segments');
   $db->dropCollection('video_segments');
   ```
   ⇒ كائن MongoDB، لا `Schema::create`.
3. `git log -S'audio_segments' -- database/migrations`:
   - في `zaidd`/`hassan`: `3ccc288` فقط (الهجرة أعلاه).
   - في `hassan`: أيضاً `071fc19` (حذف تلك الهجرة).
   - **لا نتيجة** لأي `Schema::create('audio_segments')`.
4. الهجرة `071fc19` حذفت `2026_01_07_000000_migrate_to_separated_collections.php`، أي أن **الـ`down()` الذي كان سيسقط الـcollection لم يبق في الشجرة**.
5. لا ذكر لـ`audio_segments` في `database/migrations` الحالية (`grep -rn audio_segments database/migrations` = 0).

**هل أُسقط؟** لا دليل على إسقاطه بعد `071fc19`. الإسقاط الوحيد كان داخل `down()` لهجرة محذوفة. لذلك قد تبقى collection يتيمة في نشرات MongoDB قديمة، لكن **لا نموذج يقرأها**.

## 4. هل بقي الجدول/collection بلا نموذج؟

- **SQL:** لا جدول أصلاً ⇒ لا شيء باقٍ.
- **MongoDB:** نعم، اسم الـcollection ما زال حياً في كود بلا موديل:
  - `database/seeders/MongoIndexSeeder.php:26-30`:
    ```php
    $db->audio_segments->createIndex(
        ['audio_id' => 1, 'order' => 1],
        ['name' => 'audio_hierarchy']
    );
    ```
  - لا يوجد `app/Models/AudioSegment.php` في `HEAD` (فشل `git cat-file`).
  - `config/database.php:116-117` ما زال يعرّف اتصال `mongodb`، والحزمة `mongodb/laravel-mongodb` ما زالت في `composer.json:17`.
  - `SeedRealisticData.php:54,115` يحتفظ باسم الدالة `createAudioSegments` لكنها الآن تستخدم `$audio->nodes()` (ContentNode)، أي **اسم تراثي بلا موديل**.

## 5. ما الذي حلّ محلّه فعلاً؟

**`ContentNode` هو البديل الفعلي.** وليس `content_chunks` ولا JSON داخل `audios`.

### أ) `ContentNode`
1. المحوّل نفسه: `class AudioSegment extends ContentNode` مع `entity_type='audio'` و`type='segment'` (`git show f495c3f`).
2. `Entity::nodes()` = `morphMany(ContentNode::class, 'entity')` و`children()`alias لها (`app/Models/Entity.php:74-85`).
3. `ContentNode` يوفّر `getAudioIdAttribute/setAudioIdAttribute` عبر `entity_id` و`audio()` (`app/Models/ContentNode.php:121-124,147-154`).
4. الاختبارات الحالية تبني مقاطع الصوت كـ`$audio->nodes()->create(['type'=>'segment', …])` وتتحقق من `content_nodes`:
   - `tests/Feature/ContentNodes/UnifiedContentTest.php:37-43,60-65`
   - `tests/Feature/ContentNodes/ContentNodeArchitectureTest.php:131-140`
   - `tests/Feature/Studio/ComprehensiveStudioSaveAndReloadTest.php:36-44`
   - `tests/Feature/Entities/Books/BookChildTest.php:187-199` (يسمّيها "Adapter Audio Segment" ويستخدم `ContentNode` مع `audio_id`).
5. المخطط: `content_nodes` فيه `entity_type/entity_id/type/start_ms/end_ms/content_html/…` (`database/migrations/2026_01_01_000030_create_content_nodes_table.php:28-57`).

### ب) لماذا ليس `content_chunks`؟
- `content_chunks` مبني على `content_node_id` و`entity` morph و`embedding` — أي مخزن RAG، لا مقاطع صوت:
  `database/migrations/2026_11_26_220215_create_content_chunks_table.php:16-36`؛ `app/Models/ContentChunk.php:34`؛ `app/Ai/Adapters/LegacyChunkStore.php:15`.
- لا عمود `audio_id` ولا `start_time/end_time` فيه.

### ج) لماذا ليس JSON داخل `audios`؟
- جدول `audios` يحوي `duration_ms`, `transcription_status`, `segments_count` فقط، ولا عمود JSON للمقاطع:
  `database/migrations/2026_01_01_000022_create_audios_table.php:38,52,57`.
- `segments_count` عدّاد، وليس محتوى المقاطع. المحتوى في `content_nodes`.
- `Audio` نفسه لا يعلن `segments()` ولا `audio_id` (`app/Models/Audio.php` كاملاً؛ `grep -n "videos\|audio_id"` = 0).

### د) أين تعيش `duration/transcription/segments` فعلاً؟
- `duration` → `audios.duration_ms` (مع accessor ثوانٍ في `Audio.php:58-66`).
- `transcription_status` → `audios.transcription_status` (`…create_audios_table.php:52`) وأيضاً `content_nodes.transcription_status` (`…create_content_nodes_table.php:57`).
- `segments` → صفوف `content_nodes` (`entity_type='audio'`, `type='segment'`)، وليس حقل JSON.

## 6. هل بقي كود ميت يشير إليه؟

نعم، ولا يوجد أي مرجع في `app/`, `routes/`, `config/`, أو migrations.

| الملف | النوع | العدد/الدليل |
|---|---|---|
| `tests/Browser/Studio/StudioContentProcessTest.php` | Dusk — `AudioSegment::create` | `:102` |
| `tests/Browser/Studio/StudioDuplicationTest.php` | Dusk — `use App\Models\AudioSegment` + `new` | `:11,34-36` |
| `tests/Browser/Studio/StudioInteractionTest.php` | Dusk — 3 مقاطع | `:10,37-63,155` |
| `tests/Browser/Studio/StudioNavigationTest.php` | Dusk — مقطعان | `:10,40-54` |
| `tests/Browser/Studio/StudioPlayerEditTest.php` | Dusk — مقطع | `:10,28-30` |
| `tests/Browser/Studio/StudioReloadTest.php` | Dusk — مقطعان | `:10,31-44` |
| `tests/Browser/Studio/StudioSegmentEditTest.php` | Dusk — 8 إشارات | `:11,33-41,98-100,151-164,224-226,281-283,334-336` |
| `tests/Browser/Studio/StudioSmartSplitterTest.php` | Dusk — مقطعان | `:7,36-49` |
| **الإجمالي** | **8 ملفات / 27 سطراً** | `grep -rn AudioSegment tests` = 27 |
| `resources/js/Technologies/Editor/Core/AudioSegmentEditor.vue` | مكوّن Vue غير مستورد | `grep -rn AudioSegmentEditor resources/js` = 0 استيراد |
| `public/build/assets/AudioSegmentEditor-CUnmIQKv.js` | أصل build قديم | موجود في `public/build/assets` |
| `database/seeders/MongoIndexSeeder.php` | فهرس collection بلا موديل | `:26-30` |
| `database/seeders/SeedRealisticData.php` | اسم دالة تراثي فقط | `:54,115` (يستخدم `nodes()`) |

**ملاحظة تنفيذية:** ملفات Dusk الثمانية ستُفشل التحميل عند تشغيلها لأن `App\Models\AudioSegment` غير موجود (لا يوجد alias في `AppServiceProvider::morphMap`؛ الخريطة تحوي `'audio' => Audio::class` فقط عند `app/Providers/AppServiceProvider.php:166-169`).

## 7. ما لم يُثبت / حدود الكشف

- لم نفحص قاعدة بيانات MongoDB حيّة؛ الحكم على بقاء الـcollection هو حكم على **الكود** (لا هجرة إسقاط باقية، وفهرس ما زال يُنشأ).
- لا ادعاء بوجود جدول SQL سابق باسم `audio_segments`؛ البحث في كل تاريخ `database/migrations` لم يُظهره.
- لا يُوصى بإضافة أي عضو من `AudioSegment` إلى `Audio`؛ البديل القائم هو `ContentNode` كما هو.

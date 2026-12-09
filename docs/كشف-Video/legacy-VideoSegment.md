# تراث `VideoSegment` — كشف بدليل

> **النطاق:** الصنف `App\Models\VideoSegment` فقط: وجوده، عمره، تخزينه، بديله، وبقاياه.
> **قاعدة الدستور:** أي عضو من `VideoSegment` **لا يُدمج** في `Video`. هذا الملف يوثّق التراث ولا يوسّع عقد `Video`.
> **المستودعات:** `zaidd.git`، `hassan.git`، `postgre.git` (bare، قراءة فقط) + شجرة العمل `/home/z/Documents/0-project/EntityAdapter`.
> **«غير موجود» بدليل بحث** مذكور صراحةً في كل قسم.

---

## 0. الحكم السريع

| السؤال | الجواب |
|---|---|
| هل وُجد صنف `VideoSegment`؟ | **نعم**، `app/Models/VideoSegment.php`، في المستودعات الثلاثة. |
| أول ظهور | **`3ccc288` — 2026-01-07 19:03:23 +0300** (blob أولي 29 سطراً). |
| آخر وجود قبل الحذف | **`fbe81866` — 2026-10-13 21:45:17 +0300** (`85f84fe^`). |
| الحذف | **`85f84fe` — 2026-10-13 22:11:15 +0300** (`app/Models/VideoSegment.php \| 39 ---`). |
| جدول SQL باسم `video_segments`؟ | **لا**. كانت **collection MongoDB**، ثم صفوف `content_nodes`. |
| البديل | **`ContentNode`** مع `entity_type='video'` (وليس `content_chunks`). |
| بقايا | `MongoIndexSeeder.php:33` + `tests/Browser/Studio/StudioContentProcessTest.php:138` + اسم دالة `SeedRealisticData::createVideoSegments()`. |

---

## 1. هل وُجد صنف؟ في أي مستودع/فرع؟

**نعم.** الملف `app/Models/VideoSegment.php` موجود في **21 مرجعاً** من أصل 34 (8 فروع zaidd + 9 فروع hassan + 4 فروع postgre)، وغائب فقط عن الوسوم الخمسة (`Basics`, `v1.0.0`–`v1.0.3`).

| المستودع | فروع تحتوي الملف | فروع/وسوم لا تحتويه | الدليل |
|---|---|---|---|
| `zaidd` | BookContents, BookEditor, IndexedDB, Reader, TechEnhance, editor, master, technologies (8) | tags: Basics, v1.0.0–v1.0.3 (5) | `refs.md:7-19`؛ تحقق `cat-file -e` |
| `hassan` | كل الفروع الثمانية + EntityPostgre (9) | الوسوم الخمسة | `refs.md:20-33` |
| `postgre` | EntityAuth, EntityFront, entity-storage, main (4) | EntityAISDK, EntityAdapter, EntityRefactor | `refs.md:34-40` |

**الأدلة:**
1. `git --git-dir=zaidd.git log --all --format='%H %ad %s' -- app/Models/VideoSegment.php` يعيد 6 كوميتات (آخرها `609edf73` 2026-04-05).
2. `git --git-dir=postgre.git log --all --name-status -- app/Models/VideoSegment.php` يعيد `A` في `5563536` و`D` في `85f84fe`.
3. `git cat-file -e <ref>:app/Models/VideoSegment.php` = ناجح لـ8 فروع zaidd و9 فروع hassan، وفاشل لكل الوسوم الخمسة.
4. الشجرة الحالية: `ls app/Models/VideoSegment.php` → **No such file or directory**.

---

## 2. أول/آخر ظهور ومراحل العمر

### 2.1 الجدول الزمني

| # | التاريخ (+0300) | الحدث | commit | blob | الدليل |
|---|---|---|---|---|---|
| 1 | **2026-01-07 19:03:23** | **أول إنشاء** كـMongoDB Model (29 سطراً) | `3ccc288` | (المحتوى في `3ccc288:app/Models/VideoSegment.php`) | `git show --stat 3ccc288` = `1 file changed, 29 insertions(+)` |
| 2 | 2026-02-09 | تثبيت/توسيع الحقول (`duration`,`file_path`,`json_content`,`plain_text`) | `a70f1bf` (وسم رسالته تخص Audio) | `36ff9a73` | `git cat-file -p 36ff9a73` |
| 3 | 2026-04-05 | تبسيط: `$primaryKey='_id'`, `$keyType='string'`, `$guarded=[]` | `609edf73` | `460f420e` | `git cat-file -p 460f420e` |
| 4 | **2026-09-30 02:28:11** | **تحوّل إلى مهايئ** `extends ContentNode` | `f495c3f` | `f71a8efe` | `git show --stat f495c3f -- app/Models/VideoSegment.php` = `26 insertions(+), 22 deletions(-)` |
| 5 | 2026-10-04 00:18:50 | إعادة إدخال الملف في تاريخ postgre كأساس جديد | `5563536` | `f71a8efe` (نفس blob) | `git log --name-status` = `A` |
| 6 | **2026-10-13 21:45:17** | **آخر وجود** (أب الحذف) | `fbe81866` | `f71a8efe` | `git rev-parse 85f84fe^` = `fbe81866` |
| 7 | **2026-10-13 22:11:15** | **الحذف النهائي** | `85f84fe` | — | `git show --stat 85f84fe` = `app/Models/VideoSegment.php \| 39 ---` |

**العمر:** من 2026-01-07 إلى 2026-10-13 = **279 يوماً**.

### 2.2 المراحل الثلاث

1. **MongoDB Model (2026-01-07 → 2026-09-29):**
   ```php
   use MongoDB\Laravel\Eloquent\Model;
   class VideoSegment extends Model {
       protected $connection = 'mongodb';
       protected $collection = 'video_segments';
       protected $fillable = ['video_id','slug','type','title','order',
           'content_blocks','metadata','start_time','end_time','content'];
       public function video() { return $this->belongsTo(Video::class,'video_id','id'); }
   }
   ```
   الدليل: `git cat-file -p 36ff9a73` و`460f420e` (نسختان من نفس الشكل).
2. **ContentNode adapter (2026-09-30 → 2026-10-13):**
   ```php
   class VideoSegment extends ContentNode {
       // booted(): type='segment', entity_type='video'
       // getVideoIdAttribute() => entity_id
       // setVideoIdAttribute($v) => entity_id=$v, entity_type='video'
       // video() => belongsTo(Video::class,'entity_id')
   }
   ```
   الدليل: `git show 85f84fe^:app/Models/VideoSegment.php` (39 سطراً، 26 إضافة/22 حذفاً في `f495c3f`).
3. **الحذف (2026-10-13):** الملف ذهب مع `BookChild` و`AudioSegment` في نفس الكوميت، ورسالته: «تطهير آخر نماذج التوافقية الصورية … وتوحيد الشجرة في ContentNode (Cycle 4)». الدليل: `git log -1 --format=%B 85f84fe`.

### 2.3 ملاحظة على «أول ظهور» في postgre

تاريخ `postgre` يبدأ من `5563536` (2026-10-04) كنسخة أساس مسطّحة؛ لذلك يظهر الملف هناك كـ`A` لا كـ«إنشاء». أول إنشاء حقيقي في تاريخ المشروع هو `3ccc288` في `zaidd`/`hassan`.

**الأدلة:** (1) `git log --all -- app/Models/VideoSegment.php` في zaidd يعيد `3ccc288` أولاً. (2) `git show 3ccc288:app/Models/VideoSegment.php` = 29 سطراً بلا `extends ContentNode`. (3) `git show 85f84fe^:...` = 39 سطراً بـ`extends ContentNode`.

---

## 3. هل وُجد جدول `video_segments` SQL أم collection MongoDB؟

**collection MongoDB — لا جدول SQL.**

| البُعد | القيمة | الدليل |
|---|---|---|
| النوع | `MongoDB\Laravel\Eloquent\Model` + `$collection='video_segments'` | `git show 36ff9a73:app/Models/VideoSegment.php:24-25` |
| اتصال | `$connection='mongodb'` | نفس الموضع |
| إنشاء البيانات | migration تنقل من `EntityContent` حيث `entity_type='video'` | `git show 609edf73:database/migrations/2026_01_07_000000_migrate_to_separated_collections.php:76-95` |
| الإسقاط | `up()` لا تنشئ collection صراحة (Mongo ينشئها عند أول كتابة)، و`down()` فقط `dropCollection('video_segments')` | نفس الملف `:16-31` و`:100-110` |
| فهرس | `video_hierarchy (video_id, order)` | `database/seeders/MongoIndexSeeder.php:33-36` |
| في عصر postgre | لا DDL؛ الصنف صار `extends ContentNode` أي جدول `content_nodes` | `git show 85f84fe^:app/Models/VideoSegment.php:8` |
| في SQL الحالي | `select ... where table_name ilike '%segment%'` = **0 صف** | استعلام `information_schema.tables` على `entity_adapter` |

**الأدلة الإضافية:**
1. لا يوجد ملف migration باسم `*video_segment*` — `git ls-tree 85f84fe^ database/migrations/` يعرض 23 migration كلها `create_*_table` ولا واحد منها للمقاطع.
2. `content_nodes` هو الجدول الوحيد لأي مقطع: أعمدة `entity_type`, `entity_id`, `start_ms`, `end_ms`, `type` (`database/migrations/2026_01_01_000030_create_content_nodes_table.php:28,43-44,88-94`).
3. `grep -rn "create.*video_segments\|Schema::create('video_segments'"` في كل المستودعات = **0**.

---

## 4. هل بقي الجدول/collection بلا نموذج؟ وهل فيه بيانات؟

### 4.1 الحالة الحالية

| الطبقة | الحالة | الدليل |
|---|---|---|
| جدول SQL `video_segments` | **غير موجود** ⇒ لا «جدول يتيم» | `information_schema.tables` = 0 |
| collection Mongo `video_segments` | **قد تبقى** إن كانت القاعدة القديمة حيّة؛ لا نموذج يقرؤها | `MongoIndexSeeder.php:33` لا يزال يشير إليها |
| صفوف `content_nodes` نوع `video` | **0** (القاعدة الحالية: `book` فقط = 51) | `select entity_type,count(*) from content_nodes group by 1` |
| صفوف `videos` | 100 صف، منها **0** بـ`audio_id` | `select count(*),count(audio_id) from videos` |

### 4.2 هل يمكن الجزم بوجود بيانات Mongo؟

**لا من هذه البيئة.** الأدلة:
1. `database/seeders/MongoIndexSeeder.php` ينشئ الفهرس لكنه **غير مسجّل** في `DatabaseSeeder` (`grep -n MongoIndexSeeder database/seeders/DatabaseSeeder.php` = 0؛ المسجّل فقط `VideoSeeder` في `:57`).
2. امتداد `mongodb` غير محمّل في PHP الحالي (لا يظهر في `php -m`)، فلا يمكن فتح اتصال للتحقق.
3. لا `migration` في مشروع العمل تُسقط `video_segments`؛ آخر إسقاط موثّق هو `down()` في migration قديمة غير موجودة في شجرة postgre.
4. القاعدة الحيّة (`entity_adapter`) PostgreSQL، ولا يوجد فيها أي أثر لجدول المقاطع.

**الاستنتاج:** «الجدول» SQL غير موجود قطعاً؛ «collection» Mongo مسألة بيئة قديمة، ولا نموذج حالي يصل إليها، فتُعدّ **بيانات معزولة محتملة** لا يعرفها التطبيق.

---

## 5. ما الذي حلّ محلّه؟

**`ContentNode` هو البديل الفعلي — لا `content_chunks`، ولا أعمدة `start_seconds`/`end_seconds` في `videos`.**

| المرشح | هل هو البديل؟ | الدليل |
|---|---|---|
| `ContentNode` (`entity_type='video'`, `type='scene'/'segment'/'shot'`) | **نعم** | `app/Models/ContentNode.php:126-129` (`video()`)، `:158-166` (`video_id` ⇄ `entity_id`)، `:38-70` (`video_id` في `$fillable`) |
| `content_chunks` | **لا** — طبقة تجزئة نصية/تضمين، لا شجرة مشاهد | `factory` state `content_chunk` في `FactorySmokeTest.php:261+`؛ لا `video_id` |
| `videos.start_seconds` / `end_seconds` | **لا عمودين** | `information_schema.columns` لـ`videos` = لا وجود لهما |
| `videos.start_ms`/`end_ms` | **لا** | نفس الاستعلام |
| `content_nodes.start_ms`/`end_ms` | **نعم للمدى الزمني** (SQL) | `2026_01_01_000030:43-44` |
| `content_nodes.start_time`/`end_time` | **accessor** فوق `start_ms/end_ms` | `ContentNode.php:56-57,77` (`$fillable`,`$appends`)؛ `HasNodeMetadataTest.php:23-34` |
| `videos.scenes_count`/`segments_count` | عدّادات فقط، ليست مقاطع | `2026_01_01_000023:59` |

**كيف انتقلت الأعضاء؟**

| عضو `VideoSegment` | مصيره الحالي | الدليل |
|---|---|---|
| `video_id` | accessor يكتب `entity_id` + `entity_type='video'` | `ContentNode.php:158-166`؛ `BookChildTest.php:201-212` |
| `slug,title,type,order` | نفس الأعمدة في `content_nodes` | `ContentNode.php:38-70` |
| `content_blocks,metadata` | نفس الأعمدة | `ContentNode.php:46-50` |
| `start_time,end_time` | `start_ms/end_ms` + accessor ثوانٍ | `ContentNode.php:56-57`؛ migration `:43-44` |
| `content` | accessor إلى `content_html`/`content_json` | `ContentNode.php:77` (`$appends`) |
| `video()` | `ContentNode::video()` `belongsTo(Video,'entity_id')` | `ContentNode.php:126-129` |
| `type='segment'` الافتراضي | صار `type='segment'`/`'scene'` حسب `entity_type` | `ContentNode.php:92-98`؛ `StudioContentStructureTest.php:58-68` |

**المسار العملي الحالي:** `$video->nodes()->create([...])` (موروث `Entity::nodes()`) — `tests/Feature/Studio/ComprehensiveStudioSaveAndReloadTest.php:83-91,252-270`، و`database/seeders/SeedRealisticData.php:138-149`.

**الأدلة:** (1) `ContentNode::video()` و`get/setVideoIdAttribute` موجودة (`:126-166`). (2) لا `start_seconds`/`end_seconds` في مخطط `videos` (استعلام `information_schema.columns`). (3) `git show 85f84fe^:app/Models/VideoSegment.php:8` يثبت أن آخر نسخة كانت `extends ContentNode`، أي أن «البديل» كان قد استوعب الصنف قبل حذفه.

---

## 6. هل بقي كود ميت؟

### 6.1 نتائج البحث

`grep -rn "VideoSegment" app/ database/ routes/ resources/ bootstrap/ config/` في شجرة العمل = **نتيجتان فقط**، كلتاهما اسم دالة seeder لا استدعاء صنف:

```
database/seeders/SeedRealisticData.php:64:   $this->createVideoSegments($video);
database/seeders/SeedRealisticData.php:138:  private function createVideoSegments($video)
```

`grep -rn "VideoSegment" tests/ --include=*.php` = **نتيجة واحدة**:

```
tests/Browser/Studio/StudioContentProcessTest.php:138: \App\Models\VideoSegment::create([
```

`grep -rn "video_segments" .` (بلا vendor/node_modules) = `database/seeders/MongoIndexSeeder.php:33` + وثائق/خطط قديمة (`docs/initial_implementation_plan.md`, `docs/final_implementation_plan.md`, `docs/changes_checklist.md`, `README.md`).

### 6.2 تصنيف البقايا

| # | البقية | النوع | خطورتها | الدليل |
|---|---|---|---|---|
| D1 | `tests/Browser/Studio/StudioContentProcessTest.php:138` | **كود ميت مؤكد** — ينادي صنفاً محذوفاً ⇒ `Class "App\Models\VideoSegment" not found` عند تشغيل Dusk | عالية (اختبار يفشل/لا يُشغَّل) | السطر + `ls app/Models/VideoSegment.php` = غير موجود |
| D2 | `database/seeders/MongoIndexSeeder.php:33-36` | **كود ميت غير مُسجَّل** — ينشئ فهرس `video_segments` في Mongo، والـseeder غير مدرج في `DatabaseSeeder` | متوسطة | `grep MongoIndexSeeder DatabaseSeeder.php` = 0؛ `:57` فيه `VideoSeeder` فقط |
| D3 | `SeedRealisticData::createVideoSegments()` | **اسم مضلل** — الدالة تنشئ عبر `$video->nodes()->create([...])` لا عبر الصنف | منخفضة (تعمل) | `:138-149` |
| D4 | `README.md:77,180,192` و`docs/*_plan.md` و`docs/changes_checklist.md` | **وثائق تاريخية** تصف الصنف كأنه قائم | منخفضة | `README.md:192` (`VideoSegment::create(...)`) |
| D5 | `database/seeders/MongoIndexSeeder.php` كملف كامل | يتطلب اتصال `mongodb` غير محمّل | منخفضة (غير مُسجَّل) | `MongoIndexSeeder.php:12` |

**لا يوجد** أي استهلاك في: `app/` (controllers/services/models/policies/observers) — `grep -rn "VideoSegment" app/` = 0. ولا في `routes/` ولا `resources/js/` ولا `config/`.

**الأدلة الإضافية:** (1) `git show --stat 85f84fe` يحذف 39 سطراً فقط من الملف، أي أنه لم يكن يحمل منطقاً بعد التحول إلى adapter. (2) `EntityContentService`/`UnifiedEditorController` انتقلا إلى `nodes()`؛ `SeedRealisticData.php:138-149` يكتب في `content_nodes`. (3) `BookChildTest` حُدِّث في نفس الكوميت (`tests/Feature/Entities/Books/BookChildTest.php \| 18 ++--`) ليستخدم `ContentNode`، بينما `StudioContentProcessTest` لم يُحدَّث.

---

## 7. ما لا يُدمج في `Video` (قاعدة الدستور)

الأعضاء التالية تخصّ `VideoSegment`/`ContentNode`، **ولها موضعها خارج `Video`**، فلا تُضاف إلى النسخة المثالية:

| العضو | لماذا لا يُدمج | أين يعيش |
|---|---|---|
| `segments()` / `children()` بمعناها القديم | كانت `hasMany(VideoSegment)` ثم صارت alias إلى `nodes()` | `Entity::children()` (`app/Models/Entity.php:82-85`) |
| `video_id`, `slug`, `type`, `order`, `content_blocks`, `metadata`, `start_time`, `end_time`, `content` | أعمدة `content_nodes` | `database/migrations/2026_01_01_000030` |
| `video()` (belongsTo Video) | علاقة عكسية على الطرف الآخر | `ContentNode.php:126-129` |
| `type='segment'` / `'scene'` / `'shot'` | أنواع عقد لا سمات فيديو | `ContentNode.php:92-98`؛ `StudioContentStructureTest.php:58-68` |
| `HybridRelations` trait | ارتبط بـMongo فقط ثم أُزيل من `Video` في `18a964ad` | `docs/كشف-Video/versions.json:628-629` |

**تنبيه لـV7:** `Video` الحالي (`app/Models/Video.php:1-51`) لا يعلن أي عضو من هذه القائمة؛ إضافتها تُخالف الدستور (البند 6) وتُعيد علاقة إلى صنف محذوف.

---

## 8. أسئلة مفتوحة / ما لم يُتحقق منه

1. **حياة collection `video_segments` في Mongo:** لا يمكن فتح اتصال في هذه البيئة (امتداد `mongodb` غير محمّل). لم يُتحقق من عدد المستندات ولا من يتامى الحذف.
2. **هل نُقلت بيانات المقاطع إلى `content_nodes`؟** القاعدة الحالية تحوي **0** صف `entity_type='video'`، أي لم يُنقل شيء فعلياً (أو مُسحت). الدليل: `group by entity_type` = `book:51` فقط.
3. **مسار `videos.editor`:** ما زال مسجّلاً (`routes/web.php:159`) ويستخدم `HasEditor` الذي يقرأ `prepareEditorData`؛ لم يُتحقق من سلوكه مع فيديو بلا عقد.
4. **اختبار Dusk الميت:** `StudioContentProcessTest.php:138` لم يُصلح؛ تشغيله يفشل بـ`Class not found` قبل أي تفاعل واجهة.

---

## 9. خلاصة الأدلة (الحد الأدنى المطلوب)

| القسم | دليل 1 | دليل 2 | دليل 3 |
|---|---|---|---|
| 1 وجود الصنف | `3ccc288:app/Models/VideoSegment.php` | `cat-file -e` لكل الفروع | `ls app/Models` = غير موجود |
| 2 العمر | `3ccc288` 2026-01-07 | `f495c3f` 2026-09-30 | `85f84fe` 2026-10-13 |
| 3 التخزين | `$collection='video_segments'` | `information_schema` = 0 جدول | migration `down()` فقط |
| 4 البقايا/البيانات | `MongoIndexSeeder:33` | `DatabaseSeeder` بلا MongoIndexSeeder | `content_nodes` = 0 صف video |
| 5 البديل | `ContentNode::video()` | `get/setVideoIdAttribute` | `nodes()->create()` في الاختبار والباذر |
| 6 الكود الميت | `StudioContentProcessTest:138` | `MongoIndexSeeder:33` | `SeedRealisticData:138` |

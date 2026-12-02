# بيانات `Manuscript` — المصنع والباذر — كشف M3

> المرجع الحالي: `/home/z/Documents/0-project/EntityAdapter` عند `1d8e483` (مطابق `postgre/EntityAdapter`).
> كل ادعاء تاريخي مربوط بـcommit؛ وكل ادعاء حالي بـ`path:line`.

## 0. المنهج

- فُحص `database/factories/ManuscriptFactory.php` و`database/seeders/ManuscriptSeeder.php` كاملين، وكل seeder/factory يذكر `Manuscript`: `DatabaseSeeder`, `EntityRelationsSeeder`, `SeedRealisticData` (seeder) و`app/Console/Commands/SeedRealisticData`, `ContentNodeFactory` (كحالة عقدة مخطوط).
- فُحص تاريخ المصنع في المستودعات: أول ظهور `4434edf`، وتغييرات `4ff4f85`، `609edf7`، ثم إعادة الكتابة `651b24e`.
- لا يوجد أي مصنع/باذر يضبط `book_id` أو `base_manuscript_id` (بحث كامل في `database/` و`tests/`).

## 1. المصنع الحالي `ManuscriptFactory`

**الملف:** `database/factories/ManuscriptFactory.php` (74 سطراً). النموذج: `Manuscript::class` (`:11`).

### 1.1 الحقول الافتراضية — 33 مفتاحاً

| المجموعة | الحقول | الدليل |
|---|---|---|
| الهوية | `title`, `original_title`, `status='draft'`, `code` (40%), `catalog_number` (60%), `parts` | `:18-23` |
| الشكل/المجموع | `is_composite=false`, `is_autograph=false`, `completeness_status='complete'` | `:24-26` |
| النسخ | `scribe` (60%), `copy_date` (60%), `copy_hijri_year` (50%), `century(2..14)` | `:27-30` |
| المادة | `script_type` (5 خطوط), `material_type` (ورق/رق/كاغد) | `:31-32` |
| الأبعاد | `folios_count(10..300)`, `pages_count(20..600)`, `quires_count` (50%), `lines_per_page(15..31)`, `width_cm(10..30)`, `height_cm(15..45)` | `:33-38` |
| الحالة الفيزيائية | `binding_type` (40%), `physical_condition` (40%), `has_tashkeel` (20%), `has_gold_illumination` (15%), `has_marginalia` (30%) | `:39-43` |
| الموقع | `repository` (60%), `shelf_mark` (60%), `country` (60%), `city` (60%) | `:44-47` |
| الميتاداتا | `metadata` = `json_encode([])`, `codicological_records` = `json_encode([])`, `is_verified=false` | `:48-50` |

- **`slug` غير موجود في المصنع**، ويُولّد في `Entity::booted()` من `title` مع ضمان التفرّد (`app/Models/Entity.php:41-60`). لذلك لا يظهر في قائمة المصنع لكنه NOT NULL في المخطط.
- **`book_id` غير موجود**، وكذلك `base_manuscript_id` و`composite_parent_id`، لذا كل مخطوط مصنوع بالمصنع `book_id = NULL`.

### 1.2 الحالات (states) — 3

| الحالة | ما تضبطه | الدليل | مستخدمة في |
|---|---|---|---|
| `composite()` | `is_composite=true`, `composite_order(1..10)` | `:55-61` | `tests/Feature/Factories/FactorySmokeTest.php:84` |
| `fragment()` | `completeness_status='fragment'` | `:64-67` | لا استخدام في الاختبارات (بحث `->fragment()` = فارغ) |
| `verified()` | `status='published'`, `is_verified=true` | `:70-73` | لا استخدام في الاختبارات (بحث `->verified()` = فارغ) |

### 1.3 الاعتمادات

- يعتمد على `faker` فقط (`realText`, `optional`, `bothify`, `numberBetween`, `randomElement`, `randomFloat`, `boolean`, `city`, `country`) — `:15,19,21-22,27-47`.
- يعتمد ضمنياً على `Entity` لتوليد `slug` و`id` (`HasUuids`) و`serial_number` من DB.
- **لا يعتمد** على `BookFactory` أو `LanguageFactory` أو `UserFactory`، لذا حقول `book_id` و`language_id` و`created_by` تبقى `NULL`.

**الأدلة (≥3):**
1. `database/factories/ManuscriptFactory.php:17-51` (33 مفتاحاً).
2. `app/Models/Entity.php:41-60` (توليد `slug`).
3. `database/migrations/2026_01_01_000021_create_manuscripts_table.php:11,28,51,54` (nullable للحقول غير المضبوطة).
4. `grep -rn "book_id" database` = لا نتائج (خارج migrations).

## 2. الباذر `ManuscriptSeeder`

**الملف:** `database/seeders/ManuscriptSeeder.php` (19 سطراً).

| البند | القيمة | الدليل |
|---|---|---|
| العدد | **100 مخطوط** | `:17` |
| الآلية | `Manuscript::factory()->count(100)->create()` | `:17` |
| الاعتماد | `App\Models\Manuscript` فقط | `:8` |
| الترتيب | يُستدعى في `DatabaseSeeder` بعد `CommentSeeder` وقبل `NoteSeeder`/`SeriesSeeder`/`TagSeeder` | `database/seeders/DatabaseSeeder.php:43-61` |
| التاريخ | لم يتغيّر منذ `4434edf` (نفس المحتوى) | `git log --all -- database/seeders/ManuscriptSeeder.php` = commit واحد في zaidd |

- **لا يضبط `book_id`** ولا المؤلفين ولا المساهمين ولا `content_nodes`؛ ينتج 100 صف `manuscripts` فقط.

**الأدلة (≥3):**
1. `database/seeders/ManuscriptSeeder.php:17`.
2. `database/seeders/DatabaseSeeder.php:53`.
3. `git show 4434edf:database/seeders/ManuscriptSeeder.php` = نفس `count(100)`.
4. `git -C postgre.git log --all -- database/seeders/ManuscriptSeeder.php` = `5563536` فقط (نسخة الأساس).

## 3. `EntityRelationsSeeder` — الربط البوليمورفي

**الملف:** `database/seeders/EntityRelationsSeeder.php` (91 سطراً).

| البند | القيمة | الدليل |
|---|---|---|
| المخطوطات المستهدفة | **30** (`Manuscript::class => 30`) | `:42-47` |
| الوسوم | 1–3 لكل مخطوط من أول 30 | `:25,58-62` |
| التصنيفات | 1–2 لكل مخطوط | `:26,64-68` |
| المجموعات | كل ثالث مخطوط (`$index % 3 === 0`) | `:71-74` |
| السلاسل | كل خامس مخطوط (`$index % 5 === 0`) | `:76-79` |
| التكرارية | `mt_srand(20261130)` + `syncWithoutDetaching` | `:23,30,60,66` |

- يربط فقط الجسور الأربعة (`taggables`, `categorizables`, `collectables`, `seriables`).
- **لا يربط `authorables` ولا `bookables`** للمخطوطات؛ المؤلفون والمساهمون يأتون فقط من أمر `SeedRealisticData`.
- 70 مخطوطاً من أصل 100 يبقون بلا أي تصنيف/وسم.

**الأدلة (≥3):**
1. `database/seeders/EntityRelationsSeeder.php:42-47` (30).
2. `:58-79` (أنواع الربط).
3. `database/seeders/DatabaseSeeder.php:56-61` (ترتيب الوسوم/السلاسل قبل `EntityRelationsSeeder`).
4. `grep -rn "authorable\|bookable" database/seeders` = لا نتائج.

## 4. أمر `SeedRealisticData` (بيانات أغنى)

**الملف:** `app/Console/Commands/SeedRealisticData.php`، الخيار `--count=10` (`:40`).

| البند | القيمة | الدليل |
|---|---|---|
| العدد | 10 لكل نوع افتراضياً (قابل للتغيير) | `:40,92,342` |
| حقول المخطوط | `manuscript_century`, `manuscript_century_label`, `status`, `original_title`, `catalog_number`, `is_autograph`, `scribe`, `copy_date`, `parts`, `script_type`, `dimensions`, `lines_per_page`, `inscriptions`, `notes`, `location`, `pages`, `manuscript_start`, `manuscript_end` | `:432-460` |
| الحالات | 5 مراحل موزعة: published/edited/collated/typeset/draft | `:441-449` |
| المحتوى | 5 عقد `page` مع `folio_number` عبر `EntityContentService` | `:565-585` |
| النسخ | 4 `versions` لكل مخطوط (`versionable_type='manuscript'`) | `:655-681` |
| المؤلفون | `$entity->authors()->attach(...)` | `:638-646` |
| المساهمون | `$entity->bookers()->attach(..., ['role'=>'scribe'])` | `:648-653` |
| `book_id` | **لا يُضبط** | لا ذكر لـ`book_id` في الملف |

- يستخدم الأسماء التوافقية (`manuscript_century`, `pages`, `dimensions`, `location`, `manuscript_start/end`) التي يحوّلها النموذج إلى الأعمدة الجديدة (`app/Models/Manuscript.php:86-185`).
- `folio_number` يُمرَّر إلى `createNode()` فيُخزَّن في `metadata` لا في عمود `content_nodes.folio_number` (`app/Services/EntityContentService.php:92-95`).

**الأدلة (≥3):**
1. `app/Console/Commands/SeedRealisticData.php:432-460` (حقول المخطوط).
2. `:565-585` (5 صفحات + folio).
3. `:638-681` (مؤلفون/مساهمون/نسخ).
4. `:101-113` (truncate قبل البذر) — يفترض قاعدة فارغة.

## 5. باذر `database/seeders/SeedRealisticData.php` (غير موصول)

- ملف Seeder مستقل يبني تسلسلاً لمخطوط واحد: `Manuscript::create(['title'=>'Ancient Manuscript','slug'=>'ancient-manuscript','type'=>'manuscript'])` (`:38-42`).
- يمرّر `type` وهو **ليس عموداً** في `manuscripts` وليس في `$fillable`؛ لذلك يُتجاهل بصمت (Mass assignment يسمح فقط بالمفاتيح المعرّفة، و`type` accessor للقراءة فقط `app/Models/Entity.php:100`).
- غير مُستدعى من `DatabaseSeeder` (بحث `SeedRealisticData::class` = فارغ).
- ينشئ 3 عقد `folio` عبر `$manuscript->nodes()->create()` (`:90-112`)، بلا `folio_number`.

**الأدلة (≥3):**
1. `database/seeders/SeedRealisticData.php:38-44`.
2. `app/Models/Manuscript.php:28-81` (لا `type` في fillable).
3. `database/seeders/DatabaseSeeder.php:43-67` (لا يذكره).
4. `app/Models/Entity.php:100` (`getTypeAttribute` قراءة فقط).

## 6. تغطية الحقول: المصنع × الباذر × الاختبارات

| المؤشر | العدد | التفصيل |
|---|---:|---|
| أعمدة `manuscripts` | **60** | `schema.md §2` |
| مفاتيح المصنع الافتراضية | **33** | `ManuscriptFactory:17-51` |
| أعمدة لا يضبطها المصنع | **26** | القائمة أدناه |
| مفاتيح `$fillable` | **51** | 44 أصلية + 7 توافقية (`app/Models/Manuscript.php:28-81`) |
| مفاتيح توافقية بلا عمود | **7** | `manuscript_century`, `manuscript_century_label`, `manuscript_start`, `manuscript_end`, `pages`, `dimensions`, `location` |
| أعمدة غير قابلة للتعبئة | **16** | `id`, `serial_number`, `canonical_urn`, `base_manuscript_id`, `copy_gregorian_year`, `binding_type`, `physical_condition`, `has_tashkeel`, `has_gold_illumination`, `has_marginalia`, `iiif_manifest_url`, `images_count`, `created_by`, `collated_by`, `views_count`, `deleted_at` |

**الأعمدة الـ26 التي لا يضبطها المصنع افتراضياً:**
`id, serial_number, canonical_urn, slug, book_id, base_manuscript_id, composite_parent_id, copy_gregorian_year, incipit, explicit, colophon, inscriptions, collection_name, iiif_manifest_url, cover_path, file_path, images_count, language_id, description, notes, created_by, collated_by, views_count, created_at, updated_at, deleted_at`.

**ملاحظات تقاطع:**
- `composite_order` يُضبط فقط في حالة `composite()` وليس افتراضياً (`ManuscriptFactory:59`).
- `inscriptions` و`description` قابلان للتعبئة لكن المصنع لا يضبطهما، رغم أنهما من أكثر حقول المخطوط الوصفية استخداماً في الاختبارات (`tests/Feature/Entities/Manuscripts/ManuscriptCreationIntegrationTest.php:30-36`).
- 7 مفاتيح توافقية في `$fillable` بلا أعمدة، وتُترجم عبر mutators: `manuscript_century`→`century`, `pages`→`pages_count`, `dimensions`→`width_cm/height_cm`, `location`→`repository`, `manuscript_start`→`incipit`, `manuscript_end`→`explicit`, و`manuscript_century_label` يشتق النص من `century` ويستخرج الرقم عند الكتابة (`app/Models/Manuscript.php:86-185`).

**الأدلة (≥3):**
1. `app/Models/Manuscript.php:28-81` (51 مفتاحاً) و`:86-185` (التحويلات).
2. `database/factories/ManuscriptFactory.php:17-51` (33).
3. `database/migrations/2026_01_01_000021_create_manuscripts_table.php:18-85` (60).
4. `tests/Feature/Factories/FactorySmokeTest.php:65-89` (اختبار التوافقيات).

## 7. تطور المصنع والباذر تاريخياً

| المرحلة | commit | الحالة | الحقول البارزة |
|---|---|---|---|
| أول مصنع | `4434edf` (2025-12-26) | مصنع بسيط | `author`, `century`, `language`, `pages`, `publisher`, `location` |
| بعد إثراء المخطط | `4ff4f85` (2026-01-13) | يواكب V4 | `author`, `madhab`, `century`, `century_label`, `language`, `pages`, `publisher` |
| بعد `aa40d1b` | `609edf7` (2026-04-05) | يواكب V5 | `manuscript_century`, `manuscript_century_label`, `dimensions`, `pages`, `location` (المصنع الحالي في zaidd/master) |
| إعادة الكتابة | `651b24e` (2026-11-30) | يواكب V7 | إزالة الأسماء القديمة من `definition`, إضافة `folios_count/pages_count/width_cm/height_cm/material_type/completeness_status`, وإضافة الحالات الثلاث |

- المصنع القديم كان يضبط `created_at`/`updated_at` يدوياً، والمصنع الحالي لا (تتكفل DB بالـ`useCurrent()`).
- المصنع القديم كان يضبط `manuscript_century` و`dimensions` و`pages` و`location`؛ كلها اليوم توافقيات لا أعمدة.
- إعادة الكتابة `651b24e` هي التي أزالت `slug` المصطنع من المصانع واعتمدت توليد `Entity` (`git show 651b24e --stat` يذكر: «slug: توليد وتحديث تلقائي ... وإزالة الـ slug المصطنع من المصانع»).

**الأدلة (≥3):**
1. `git show 4434edf:database/factories/ManuscriptFactory.php` و`git show 4ff4f85:...`.
2. `git show refs/heads/master:database/factories/ManuscriptFactory.php` في zaidd.
3. `git show 5563536:database/factories/ManuscriptFactory.php` و`git show 651b24e:database/factories/ManuscriptFactory.php` في postgre.
4. `git log --all -S"'folios_count'" -- database/factories/ManuscriptFactory.php` = `651b24e` فقط.

## 8. فجوات البيانات

1. **`book_id` صفر في البيانات:** لا مصنع/باذر/أمر يضبطه؛ كل المخطوطات المزروعة يتيمة من جهة Book (`grep -rn "book_id" database` = لا نتائج).
2. **`base_manuscript_id` صفر:** لا يُضبط حتى في المصنع، وغير قابل للتعبئة؛ ميزة «النسخة الأصل» غير ممثّلة في البيانات.
3. **`composite_parent_id` صفر افتراضياً:** يُضبط فقط لو مرّره المستدعي، والمصنع لا يفعل.
4. **`created_by` و`collated_by` أغلبها NULL:** المصنع لا يضبطها، والباذر لا يضبطها، والأمر لا يضبطها.
5. **JSON بلا cast:** المصنع يمرّر `json_encode([])` لـ`metadata`/`codicological_records` (`ManuscriptFactory:48-49`)، ولا يوجد `$casts` في `Manuscript` ولا `Entity` (بحث `$casts` = فارغ)، فالقيمة تُقرأ كنص لا كمصفوفة.
6. **`versions` غير مرئية من العلاقة:** الباذر/الأمر يكتب `versionable_type='manuscript'` (`SeedRealisticData:666`)، والعلاقة تفلتر `self::class` (`app/Models/Manuscript.php:231-235`).
7. **70 من 100 مخطوط بلا تصنيفات/وسوم:** `EntityRelationsSeeder` يقتصر على أول 30 (`:42-47`).
8. **لا اختبار يغطي `book_id` أو حذف Book:** `grep -rn "book_id" tests` لا يطابق أي اختبار مخطوطات.

**الأدلة (≥3):**
1. `database/factories/ManuscriptFactory.php:17-51` (غياب `book_id`).
2. `database/seeders/ManuscriptSeeder.php:17` و`EntityRelationsSeeder:42-47`.
3. `app/Models/Manuscript.php:28-81` (غياب `base_manuscript_id` و`created_by`).
4. `app/Models/Manuscript.php:231-235` + `app/Console/Commands/SeedRealisticData.php:664-666` (تعارض `versionable_type`).

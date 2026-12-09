# تقرير M7 — تركيب النسخة المثالية لـ`app/Models/Manuscript.php`

> **النطاق:** `app/Models/Manuscript.php` فقط — اتحاد ما يعلنه الصنف نفسه في 15 نسخة، مع استبعاد الموروث ومخالفات الدستور ومفاتيح بلا أعمدة ومنطق الأشقاء وحقول المحتوى المنقولة.
> **المرجع الحاكم:** `/tmp/opencode/manuscript-scope/constitution.md` + الوثيقة الحاكمة `.agent/database/entity_database_content_blueprint_corrections.md` (ADR-007/011، مخطط `manuscripts`، `content_nodes`).
> **تاريخ التنفيذ:** 2026-11-30. **لم يُعدَّل أي مستودع أو ملف كود.**

## 0. الخلاصة التنفيذية

| البند | القيمة |
|---|---|
| الأساس | blob `a60246e7fe0a2a4e36e9376738ca311642e19cec` — النسخة 15 — commit `651b24e` — 2026-11-30 |
| `completeness_raw` للأساس | **64** |
| `completeness_weighted` للأساس | **127** = 44×2 + 19×2 + 0×3 + 0×1 + 1×1 |
| الأساس الأعلى | نعم، raw وweighted؛ التالي `eb9af4f1` = 25/49 |
| أعضاء صالحة | **64** = 44 مفتاح مخطط + 19 دالة + 0 علاقة محلية + 0 ثابت + 1 docblock |
| أعضاء مضافة | **0** |
| أعضاء مستبدلة | **0** |
| استبعادات محلية | **15** = 12 مفتاح `$fillable` + `versions()` + تاريخيتان `authors()`/`children()` (منها 13 من الأساس) |
| علاقات محلية في المثالي | **0** (`versions` موروثة؛ `book` غير موجودة) |
| `php -l` | ✅ `No syntax errors detected` (PHP 8.4.28) |
| الملف | 223 سطراً — sha256 `b1bd6ae5d6742b0df159567877f6cc886189353c169290c313702b9565b85a39` |
| مصفوفة الأعضاء | `members-matrix.csv` — 1,365 صفاً = 15 × 91 |
| فحوص غير قابلة للتحقق | **1**: مرساة `Book` كعلاقة عاملة (`book()` 0/15، `Book::manuscripts()` 0/6) |

## 1. المدخلات والمنهج

**قُرئ:**
1. `constitution.md` (القواعد الست، خريطة الملكية، أسئلة §7).
2. `versions.json` (15 blob، 36 مرجعاً، 3 مستودعات) و`النسخ/*.php` الـ15 كاملة.
3. `schema.md` — 60 عموداً، `book_id` nullable/`nullOnDelete`، حقول المحتوى في `content_nodes`.
4. `inherited.md` — 49 عضواً موروثاً، `versions` المحلية/الموروثة، `children`، `$fillable` 51=44+7، `book_id/book()`.
5. `relations.csv` — 23 صفاً، منها `book` و`Book::manuscripts()` غائبتان.
6. تقارير M1/M2/M3/M4.
7. الوثيقة الحاكمة: مخطط `manuscripts` (60 عموداً)، `content_nodes`، ADR-007 (مراقب دورة الحياة) وADR-011 (الحذف الناعم).

**المنهج:**
- استُخرجت الأعضاء آلياً من كل blob: مفاتيح `$fillable` (بعد تجريد التعليقات)، الدوال وأرقام أسطرها، `docblock`، السمات، الخصائص، الثوابت، scopes، hooks.
- صُنّف كل عضو: `صالح` / `مستبعد` / `غائب` مع سبب، في `members-matrix.csv`.
- حُسبت الدرجات على **الأعضاء الصالحة فقط**، ثم اختير الأعلى weighted (التعادل → الأحدث).
- كُتب الملف المثالي من الأساس، ثم حُذف فقط: 7 مفاتيح بلا أعمدة، و`versions()` المحلية. لم تُضف أي دالة/عمود/علاقة.

## 2. مصفوفة 15 نسخة × الأعضاء

الملف: `members-matrix.csv` — 1,365 صفاً.

**الكون:** 91 عضواً لكل نسخة =
- 1 `$table`
- 56 مفتاح `$fillable` (اتحاد كل النسخ: 44 عموداً صالحاً + 12 مفتاحاً بلا عمود)
- 22 دالة (5 كلاسيكية + 14 توافقية + `versions` + `authors` + `children`)
- 4 علاقات (`versions`, `authors`, `children`, `book`)
- docblock + traits + casts + appends + hidden + constants + scopes + hooks

**التوزيع الكلي:** `صالح` = 337، `مستبعد` = 129، `غائب` = 899.

| # | blob | تاريخ | صالح | مستبعد | غائب | raw | weighted |
|---:|---|---|---:|---:|---:|---:|---:|
| 1 | `43f8a21` | 2025-12-26 | 11 | 5 | 75 | 10 | 20 |
| 2 | `41f87d3` | 2025-12-26 | 14 | 5 | 72 | 13 | 26 |
| 3 | `e47938a` | 2025-12-28 | 14 | 9 | 68 | 13 | 26 |
| 4 | `7b549ef` | 2025-12-28 | 14 | 5 | 72 | 13 | 26 |
| 5 | `a8be4fd` | 2026-01-03 | 14 | 7 | 70 | 13 | 26 |
| 6 | `34bd12f` | 2026-01-11 | 14 | 7 | 70 | 13 | 26 |
| 7 | `fef4433` | 2026-01-12 | 15 | 7 | 69 | 14 | 27 |
| 8 | `638e809` | 2026-01-13 | 25 | 10 | 56 | 24 | 47 |
| 9 | `adf4518` | 2026-01-13 | 25 | 12 | 54 | 24 | 47 |
| 10 | `c812254` | 2026-02-17 | 25 | 15 | 51 | 24 | 47 |
| 11 | `f2cb5ba` | 2026-04-05 | 25 | 11 | 55 | 24 | 47 |
| 12 | `42e03ae` | 2026-09-30 | 25 | 9 | 57 | 24 | 47 |
| 13 | `55d5692` | 2026-10-02 | 25 | 9 | 57 | 24 | 47 |
| 14 | `eb9af4f` | 2026-10-13 | 26 | 9 | 56 | 25 | 49 |
| 15 | `a60246e` | 2026-11-30 | **65** | **9** | 17 | **64** | **127** |

> الصف 15: 65 صالحاً = 44 مفتاحاً + 19 دالة + `$table` + docblock؛ الـ64 في `raw` تستبعد `$table` لأنه بنية لا عضو تقييم.

### 2.1 الثغرة في صفوف «صالح» للنسخ القديمة

النسخ 1–7 تحتوي `versions`/`authors`/`children` محلياً لكنها **مستبعدة**، لذا لا تُرفع درجتها. أكبر أثر: `c8122542` يبدو «أغنى» من `f2cb5baa` (29 مفتاحاً مقابل 25) لكن الصالح متساوٍ (18)، لأن الفارق كله مفاتيح بلا أعمدة (`author`, `language`, `publisher`, `madhab`, `dimensions`, `pages`, `location`).

## 3. اختيار الأساس وإضافة الأعضاء

| المعيار | `a60246e7` | `eb9af4f1` (التالي) |
|---|---:|---:|
| schema_key | 44 | 19 |
| function | 19 | 5 |
| relation | 0 | 0 |
| doc | 1 | 1 |
| raw | **64** | 25 |
| weighted | **127** | 49 |

- **لا تعادل**، فلا حاجة لقاعدة «الأحدث».
- **المضاف = 0:** الأساس يحتوي كل عضو صالح في اتحاد النسخ الـ15.
- **المستبدل = 0:** لم يُستبدل أي عضو صالح بعضو آخر؛ الاستبدال الوحيد سلوكي (`versions` المحلية → الموروثة) وليس عضواً في الملف.

## 4. التعارضات وأحكامها

### 4.1 `versions()` المحلية مقابل الموروثة

| البند | المحلية | الموروثة |
|---|---|---|
| التعريف | `hasMany(Version,'versionable_id','id')->where('versionable_type', self::class)` | `morphMany(Version,'versionable')` |
| الموضع | `a60246e7:231-235` (8 blobs منذ `adf45188`) | `app/Traits/HasPolymorphicRelations.php:27-30` |
| قيمة النوع | FQCN `App\Models\Manuscript` | alias `manuscript` عبر `getMorphClass()` |
| التوافق مع `chk_versions_type` | ❌ FQCN غير مسموح | ✅ alias مسموح |
| الحكم | **مستبعدة** | **المرجع** |

**السبب:** `morphMap` يسجّل `manuscript => Manuscript::class` (`AppServiceProvider.php:170`)، والكتابة الفعلية تستخدم alias (`MediaManagerService:131`)، وقيد PostgreSQL يسمح بالـaliases فقط (`000024:58`). النتيجة: المحلية تعيد صفراً دائماً. حذفها لا يفقد العلاقة لأن السمة موروثة عبر `Entity`.

### 4.2 المفاتيح السبعة بلا أعمدة

`manuscript_century`, `manuscript_century_label`, `manuscript_start`, `manuscript_end`, `pages`, `dimensions`, `location` — مستبعدة من `$fillable`، مع إبقاء 14 accessor/mutator. أثر ذلك: فقدان التعبئة الجماعية بصمت (لا strict mode)، وتفصيله في `استبعادات.md §3` و`تركيب-مثالي.md §5.2`.

### 4.3 `book_id` / `book()` / `Book::manuscripts()`

- `book_id` **محفوظ** في `$fillable` (عمود `uuid nullable` → `books.id` `nullOnDelete`، `000021:28`).
- `book()` **0/15**؛ `Book::manuscripts()` **0/6 blobs**. لم تُخترعا.
- الحذف: ناعم = لا أثر؛ قسري = `SET NULL`؛ لا cascade/restrict، ولا اختبار.

### 4.4 `children()` التاريخية

7 blobs (`ManuscriptChild` ثم `ManuscriptPage`)، اختفت في `42e03ae9` (2026-09-30). النموذجان غير موجودين. `Entity::children()` alias لـ`nodes()` (ContentNode). **لا تُعاد.**

### 4.5 docblock

`a60246e7:5-23` يوثّق `author/language/publisher/pages/location` (ليست أعمدة)، ويغفل `book_id/status` والحقول الكوديكولوجية. **يبقى كما هو** توثيقاً؛ الانحراف موثّق لا مصحّح.

### 4.6 الاسم البوليمورفي

لا `$morphClass` محلي في أي نسخة. الاسم `manuscript` من `morphMap` + `EntityType::MANUSCRIPT`. `$appends['type']` الموروث يعيد `Manuscript` (PascalCase) — انحراف موروث موثّق، لا يُنسخ.

## 5. الملف المثالي

| البند | القيمة |
|---|---|
| المسار | `docs/كشف-Manuscript/Manuscript-المثالي.php` |
| الأسطر | 223 |
| sha256 | `b1bd6ae5d6742b0df159567877f6cc886189353c169290c313702b9565b85a39` |
| `php -l` | `No syntax errors detected` |
| `$fillable` | 44 مفتاحاً، 0 يتيم |
| الدوال | 19 (5 كلاسيكية + 14 توافقية) |
| العلاقات | 0 محلية |
| docblock | 5-23 حرفياً من الأساس |
| الفرق عن الأساس | حذف 7 مفاتيح + `versions()` + تعليقان توثيقيان فقط |

**تدقيق الفرق:** `diff -u` بين `النسخ/a60246e7….php` والملف المثالي يظهر فقط:
1. استبدال كتلة المفاتيح السبعة بتعليق يوثّق الاستبعاد.
2. استبدال كتلة `versions()` بتعليق يوثّق أنها موروثة.
لا تغيير في أي دالة أو قيمة أو ترتيب آخر.

## 6. جدول المصادر

التفصيل الكامل (سطر كل عضو + الحالة + blob/commit/تاريخ + الدليل) في `تركيب-مثالي.md §4`:

- 44 مفتاحاً صالحاً: الأسطر 29-72 في `a60246e7` — حالة «أساسي».
- 7 مفاتيح مستبعدة: الأسطر 74-80 — حالة «مستبعد».
- 19 دالة صالحة: الأسطر 86-185 و193-225 — حالة «أساسي».
- docblock: الأسطر 5-23 — «أساسي».
- `$table`: السطر 26 — «أساسي».
- `versions()`: الأسطر 231-235 — «مستبعد».
- `authors()`/`children()`/`book()`: غائبة/تاريخية — «مستبعد/غائب».

## 7. الفحوص العشرة

| # | الفحص | النتيجة |
|---:|---|---|
| 1 | `php -l` | ✅ `No syntax errors detected` |
| 2 | `extends Entity` | ✅ 15/15 + المثالي (`:24`) |
| 3 | لا سمات محلية | ✅ 0/15 |
| 4 | كل `fillable` له عمود | ✅ 44/44، 0 يتيم |
| 5 | لا نسخ لأعضاء `Entity` | ✅ 49 مستبعداً |
| 6 | لا منطق شقيق | ✅ لا `Book`/`Audio`/`Video` في الملف |
| 7 | لا حقول محتوى مضافة | ✅ `folio_number`/`page_number`/`transcription_status` = 0 |
| 8 | `versions` غير معادة محلياً | ✅ لا `function versions` |
| 9 | مرساة `Book` | ⚠️ **غير قابلة للتحقق كعلاقة عاملة** |
| 10 | docblock + السلامة | ✅ docblock حرفي؛ sha256 مثبت؛ الفرق محصور |

**الفحص 9 بالتفصيل (الأهم):**
- يمكن التحقق من **الغياب**: `grep "function book"` = 0 في 15/15؛ `grep "manuscripts"` في 6 blobs من `Book.php` = 0؛ `method_exists($m,'book')` = false (M2).
- لا يمكن التحقق من **سلوك المرساة**: لا `book()` ولا `Book::manuscripts()`، فالتجربة عبر Eloquent مستحيلة. تسجيلها «غير قابلة للتحقق» هو النتيجة الصحيحة؛ إضافة `book()` لتمرير الفحص ممنوع دستورياً.
- `book_id` نفسه متحقق: عمود nullable + `nullOnDelete`، لكنه بلا علاقة ولا مستهلك ولا اختبار حذف.

## 8. الفجوات (مرتبة)

1. **`book()`/`Book::manuscripts()` غائبتان** → `book_id` يتيم ORM؛ حذف `Book` الناعم يترك مرجعاً معلقاً.
2. **`base_manuscript_id`**: عمود + FK ذاتي، ليس في `$fillable` ولا علاقة `baseManuscript()`.
3. **`composite_parent_id`**: في `$fillable` بلا علاقة `compositeParent()`.
4. **`language_id`**: في `$fillable` بلا علاقة `language()`.
5. **7 مفاتيح توافقية**: خارج `$fillable`؛ الطلبات/الخدمات التي تمررها تفقد قيمها بصمت.
6. **`versions`**: تعتمد على السمة؛ أي إعادة تعريف محلية تعيد كسر `morphMap`.
7. **docblock متخلف** عن المخطط.
8. **14 عموداً غير قابل للتعبئة** في أي نسخة: `serial_number`, `canonical_urn`, `copy_gregorian_year`, `binding_type`, `physical_condition`, `has_tashkeel`, `has_gold_illumination`, `has_marginalia`, `iiif_manifest_url`, `images_count`, `created_by`, `collated_by`, `views_count`, `deleted_at`.
9. **لا `$casts`** لـ`metadata`/`codicological_records`.
10. **`$appends['type']` الموروث = `Manuscript`** بينما alias = `manuscript` (أثر على `EntityType::tryFrom`).

## 9. الملفات المنتجة

| المسار | المحتوى |
|---|---|
| `docs/كشف-Manuscript/Manuscript-المثالي.php` | الملف المثالي (223 سطراً) |
| `docs/كشف-Manuscript/تركيب-مثالي.md` | التركيب والدرجات وجدول المصادر والفحوص |
| `docs/كشف-Manuscript/members-matrix.csv` | 1,365 صفاً |
| `docs/كشف-Manuscript/completeness.json` | درجات 15 نسخة + الأساس + الإضافات |
| `docs/كشف-Manuscript/استبعادات.md` | 15 استبعاداً محلياً + الملخص الموروث |
| `docs/كشف-Manuscript/agents/M7/report.md` | هذا التقرير |

## 10. حدود التحقق

- لم يُنفَّذ أي استعلام DB؛ الاستنتاجات من Git + المخطط + الكود + تقارير M1–M4.
- `book()`/`Book::manuscripts()`: الغياب متحقق، السلوك غير قابل للتحقق (لا كائن).
- `serial_number` على PostgreSQL (autoIncrement لغير PK) — M3.
- `manuscript_pages` التاريخي وبياناته — M3/M6.
- المراقبات مسجّلة مركزياً لا بالميراث — M5.
- لم يُعدَّل أي ملف في المستودعات أو كود المشروع؛ كل المخرجات تحت `docs/كشف-Manuscript/`.

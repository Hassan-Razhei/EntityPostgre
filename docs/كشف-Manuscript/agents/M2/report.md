# تقرير M2 — الموروث في `Manuscript`

> **المهمة:** كشف ما يرثه `Manuscript` من `Entity` وسماته، بمقدار أثره على `Manuscript` فقط. لا إعادة كشف `Entity`، ولا تحليل أشقاء، ولا تعديل ملفات.
>
> **المخرجات:** `docs/كشف-Manuscript/inherited.md` (التسليم الأساسي) + هذا التقرير.
>
> **المرجع:** `Manuscript` blob `a60246e7` (236 سطراً) · `Entity` blob `0ad16f62` (V11) · `HasPolymorphicRelations` blob `8621b566` · رأس `postgre/EntityAdapter` = `1d8e483c`.

---

## 1. النتائج الرقمية

| البند | النتيجة | الدليل |
|---|---|---|
| `Manuscript extends Entity` | **15/15** | 15 ملفاً في `النسخ/` + `versions.json` (`extends: Entity`) |
| سمات محلية داخل `Manuscript` | **0/15** | `grep '^    use '` = 0؛ `traits: []` |
| أعضاء تطبيقية موروثة | **49** | 16 عضواً في `Entity` + 5 سمات + 25 من سمة العلاقات + 3 scopes |
| دوال إطارية موروثة | **29** | HasFactory 3، SoftDeletes 18، HasUuids 2، HasUniqueStringIds 6 |
| الإجمالي الشامل (لو عُدّت الحزم) | **78** | 49 + 29 |
| `$fillable` المحلي | **51** = 44 عموداً + 7 مفاتيح توافق | عدّ آلي مقابل مايجريشن `000021` |
| `versions()` المحلية | **8 blobs** (وليست 9) | `grep -c "function versions"` |
| `children()` المحلية | **7 blobs**، اختفت 2026-09-30 | `grep` + `42e03ae9` |
| `book_id` | **1/15** (`a60246e7:35`) | فحص آلي |
| `book()` | **0/15** | `grep` + `method_exists=false` |

**تصحيح بيانات:** ذكر تقرير M1 (§4) أن `versions` في «9 نسخ»؛ العدّ الفعلي على الملفات الـ15 هو **8** (blobs: `e47938a3`, `adf45188`, `c8122542`, `f2cb5baa`, `42e03ae9`, `55d56921`, `eb9af4f1`, `a60246e7`). الجدول التفصيلي في M1 (الصفوف 3، 9–15) يطابق الرقم 8.

---

## 2. جدول «الموروث — لا يُنسخ» (ملخص)

الجدول الكامل بـ`path:line` في `inherited.md` §2. هنا التصنيف:

| المجموعة | العدد | يمثّلها | الحالة على `Manuscript` |
|---|---|---|---|
| سمات `Entity` | 5 | `HasFactory`, `SoftDeletes`, `HasUuids`, `HasCommonScopes`, `HasPolymorphicRelations` | كلها فعّالة (`class_uses_recursive`) |
| خصائص | 3 | `$fillable`, `$dates`, `$appends` | `$fillable` **مُغطّى** محلياً؛ `$dates/$appends` موروثان فعلياً |
| Hooks | 3 | `booted`, `saving`, `deleting` | slug + تفرّد + cascade عقد المحتوى |
| علاقات `Entity` | 2 | `nodes()`, `children()` | `children()` = alias لـ`nodes()` |
| توجيه/تمثيل | 5 | `getRouteKeyName`, 4 accessors | slug + `type`/`formatted_serial_number`/`cover_url`/`file_url` |
| كاش | 3 | `getCached*` | بلا مستهلكين؛ مفاتيحها لا تطابق المُبطِل |
| علاقات السمة | 12 | `versions`, `authors`, `bookers`, `tags`, `categories`, `collections`, `series`, `activities`, `comments`, `notes`, `deletions`, `contents` | `versions` **مُغطّاة محلياً**؛ الباقي موروث |
| دوال مساعدة | 13 | `attachTagsByName`, `copyTagsFrom`, … | موروثة |
| Scopes | 3 | `active`, `recent`, `popular` | موروثة |

**أدلة (≥3):**
1. `app/Models/Entity.php:31` (السمات)، `:41-69` (hooks)، `:74-93` (العلاقات/التوجيه)، `:98-178` (appends/accessors/كاش).
2. `app/Traits/HasPolymorphicRelations.php:27-104` (12 علاقة) و`:111-328` (13 دالة).
3. `app/Traits/HasCommonScopes.php:7-21`.
4. tinker: `booted/nodes/children/getRouteKeyName/getCached*` كلها `DeclaringClass = App\Models\Entity`؛ و`keyType=string`, `incrementing=false`, `appends=4`, `dates=created_at,updated_at`.
5. `tests/Unit/Models/ManuscriptTest.php:17-18` يثبت الوراثة سلوكياً.

---

## 3. `versions()` — التعارض والحكم

### الوقائع
- **المحلية:** `Manuscript.php:231-235` → `hasMany(Version,'versionable_id','id')->where('versionable_type', self::class)`.
- **الموروثة:** `HasPolymorphicRelations.php:27-30` → `morphMany(Version,'versionable')`.
- **الحكم:** المحلية تُعتمد وقت التشغيل (PHP override). الإثبات:
  - `ReflectionMethod(Manuscript,'versions')->getDeclaringClass()` = `App\Models\Manuscript`.
  - `get_class((new Manuscript)->versions())` = `HasMany`.
  - استدعاء تنفيذ `Entity::versions` على نموذج `Manuscript` يعيد `MorphMany`.
- **التعارض الفعلي:** `self::class` = `App\Models\Manuscript` (FQCN)، بينما morphMap يسجّل `manuscript => Manuscript::class` (`AppServiceProvider.php:166-170`)، فـ`getMorphClass()` = `manuscript` (`HasRelationships.php:1006-1023`).
- **الأثر المُثبت:** `toSql()` + `getBindings()` يعطيان `versionable_type = "App\\Models\\Manuscript"`.
- **الكاتب الحقيقي:** `MediaManagerService.php:131` يكتب `getMorphClass()` = `'manuscript'`. وقيد PostgreSQL يسمح بالـaliases فقط (`..._create_versions_table.php:58`)، فـFQCN غير قابل للتخزين.
- **الكتابة عبر المحلية:** `hasMany::save()` يضبط FK فقط (`HasOneOrMany.php:332-337,494-497`)، و`versionable_type` NOT NULL (`..._create_versions_table.php:20`) → فشل أو صف غير مرئي.

### الانتشار
`ManuscriptController.php:25` يحمّل `versions.publisher` → فارغ دائماً. `Entity.php:150-157` لا يحمّل `versions`. `Entity.php:62-68` لا يحذف النسخ.

**الخلاصة:** ليست ازدواجاً حميداً؛ المحلية **معطوبة بنيوياً**. لا تُنسخ إلى M7. الحل (قرار M7): حذف المحلية واعتماد الموروثة، أو جعل الشرط `$this->getMorphClass()`.

**أدلة (≥3):** التعريفان؛ Reflection/tinker SQL+Bindings؛ morphMap + `getMorphClass`؛ `MediaManagerService:131`؛ قيد CHECK؛ `ManuscriptController:25`.

---

## 4. `children()` — الدلالة المفقودة

| البُعد | التاريخية (`ManuscriptPage/Child`) | الحالية (`Entity::children`) |
|---|---|---|
| الهدف | `ManuscriptPage` (6 blobs) / `ManuscriptChild` (1) | `ContentNode` |
| النوع | `hasMany` | `morphMany` |
| الربط | `manuscript_id` | `entity_id` + `entity_type='manuscript'` |
| الترتيب | لا | `orderBy('order')` |
| الحذف المتسلسل | لا | نعم (`Entity.php:62-68`) |
| دلالة الصف | صفحة | عقدة محتوى (`folio` افتراضاً، `ContentNode.php:96`) |

- **هل تغطيها؟** بالاسم نعم، بالبيانات لا.
- النموذجان القديمان **غير موجودين** في الشجرة، ولا مايجريشن `manuscript_pages`؛ لذا العلاقة القديمة كانت ميتة قبل حذفها.
- بقايا مكسورة: `tests/Browser/Studio/StudioHierarchyTest.php:9` ما زال يستورد `App\Models\ManuscriptPage` (M6).

**أدلة (≥3):** `a8be4fd9:68` (ManuscriptChild)؛ `f2cb5baa:100` (آخر ManuscriptPage)؛ غياب `function children` من `42e03ae9/55d56921/eb9af4f1/a60246e7`؛ `Entity.php:74-85`؛ `ContentNode.php:96,131-133,169-177`.

---

## 5. `$fillable` — 51 مفتاحاً والسبعة الافتراضية

- **51** مفتاحاً (`Manuscript.php:28-81`، tinker `fillable=51`).
- **44** لها عمود في `000021_create_manuscripts_table.php`.
- **7** بلا أعمدة، لها accessor+mutator وتمثل أسماء توافقية:

| المفتاح | Mutator | العمود |
|---|---|---|
| `manuscript_century` | 91 | `century` |
| `manuscript_century_label` | 108 | `century` |
| `pages` | 126 | `pages_count` |
| `dimensions` | 143 | `width_cm`/`height_cm` |
| `location` | 159 | `repository` |
| `manuscript_start` | 172 | `incipit` |
| `manuscript_end` | 182 | `explicit` |

**«تجاوز» أم «تكرار»؟** تجاوز/توافق. ليست أعمدة مكررة، وليست قابلة للحذف:
- `isFillable` يقرأ `$fillable` المحلي فقط (`GuardsAttributes.php:42-45,171-181`).
- `hasAttribute` يعتبر الـgetter سمة موجودة (`HasAttributes.php:457-465`).
- tinker بعد `fill`: `attributes={"pages_count":350,"century":14,"width_cm":15,"height_cm":30,"repository":"مكتبة"}`.
- **حذفها من fillable** = فقدان صامت للمدخلات (لا strict mode في المشروع)؛ **حذف mutator مع بقائها** = خطأ SQL لعمود غير موجود.
- مدخلات حقيقية: `StoreManuscriptRequest.php:27,29,33-37`؛ `MediaManagerService.php:110-112`؛ `ManuscriptTest.php:24-33`؛ `ActivityTest.php:65,166-167`.

**`title/slug`:** موجودان في `Entity::$fillable`، لكن الخاصية مُعادة التعريف في `Manuscript` فتستبدل الأب ولا تدمج. لذلك يبقيان محلياً في 15/15؛ حذفهما لا «يورّثهما».

**ملاحظات:** `created_at/updated_at` قابلان للتعبئة؛ `metadata/codicological_records` بلا `$casts` (المصنع يرمّزهما يدوياً)؛ الـPHPDoc يوثّق `author/language/publisher` غير الموجودة كأعمدة.

**أدلة (≥3):** العدّ 51/44/7؛ أرقام أزواج accessor/mutator؛ tinker attributes؛ `isFillable('pages')=true` و`isFillable('serial_number')=false`؛ Requests/Service/Tests.

---

## 6. `book_id` و`book()`

- `book_id` **ليس موروثاً**: لا في `Entity::$fillable` (`Entity.php:37`) ولا في أي علاقة.
- محلي في **`a60246e7:35` فقط** (1/15).
- `book()` **غير موجودة**: `grep "function book"` = 0؛ `method_exists($m,'book')=false`؛ ولا في `Entity` ولا في السمة.
- العمود: `foreignUuid('book_id')->nullable()->constrained('books')->nullOnDelete()` (`000021:28`).
- قابل للتعبئة (`isFillable('book_id')=true`) → تعيين مباشر ممكن، بلا تحقق كياني في النموذج.
- `Book::manuscripts()` وسلوك الحذف: **M4/M3**.

**أدلة (≥3):** `Manuscript.php:35`؛ فحص 15 blobاً؛ `Entity.php:37`؛ tinker `method_exists=false`؛ مايجريشن `:28`.

---

## 7. المخاطر الثلاث الأولى

1. **`versions` (حرجة/صامتة):** FQCN مقابل alias → قراءة فارغة، كتابة تفشل/تتجاهل، و`ManuscriptController:25` متأثر مباشرة.
2. **`children` (عالية):** لا تغطية لصفحات المخطوطة؛ دلالة/جدول/ربط مختلف؛ لا cascade للصفحات القديمة.
3. **`$fillable` السبعة (عالية):** أزواج fillable+mutator مترابطة؛ كسر أحد الطرفين يفقد بيانات أو يسبب SQL error.

**رابع وخامس (إضافيان):** `$appends['type']='Manuscript'` مقابل `morphMap='manuscript'` → `EntityType::tryFrom()` = `null` وصيغة `mp4` بدل `pdf` (`MediaManagerService:138`)؛ وكاش ثلاثي المفاتيح لا يطابق المُبطِل (كامن، بلا مستهلكين).

---

## 8. المنهج والحدود

**المنهج:**
- `git hash-object` أثبت تطابق ملفات العمل مع blobs المرجعية.
- قراءة 15 نسخة من `النسخ/` + عدّ آلي لـ`fillable`/العلاقات/`book_id`.
- `php artisan tinker` على نفس الشجرة لإثبات: `getMorphClass`, نوع العلاقات, `getFillable`, `getKeyType`, `getAppends`, `getDates`, SQL/Bindings, وسلوك mutators.
- قراءة vendor لتحديد أولوية الـtrait/الـaccessor و`isFillable`.

**الحدود:**
- لم يُنفَّذ استعلام DB على `versions`؛ الاستنتاج من SQL bindings + CHECK + الكاتب.
- `serial_number` على PostgreSQL (autoIncrement لغير PK) → M3.
- `manuscript_pages` التاريخي وبياناته → M3/M6.
- المراقبات مسجّلة مركزياً لا بالميراث؛ أثرها → M5.
- `Book::manuscripts()` والحذف → M4/M3.
- حقول `ContentNode` لم تُحلَّل، ذُكرت كطرف/دلالة فقط.

**لم يُعدَّل أي ملف** خارج `docs/كشف-Manuscript/`؛ التسليم ملفان فقط: `inherited.md` وهذا التقرير.

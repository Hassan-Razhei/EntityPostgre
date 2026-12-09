# تقرير الوكيل M6 — اختبارات وواجهة `Manuscript`

> النطاق: `tests/**` + `resources/js/Pages/Manuscripts/**` فقط. لا تعديل على أي ملف برمجي. المصدر: `/home/z/Documents/0-project/EntityAdapter`.
> المخرجات: `docs/كشف-Manuscript/tests.csv` و`docs/كشف-Manuscript/ui.md` وهذا التقرير.

## 1. الحصيلة الرقمية

| البند | العدد | التفصيل |
|---|---|---|
| ملفات اختبار تذكر `Manuscript`/`manuscript` | **45** | `grep -ril "manuscript" tests --include="*.php"` |
| Feature | **28** | منها 1 Pest (`Ai/ArchiveToolsTest.php`) |
| Unit | **9** | نماذج/مراقبون/خدمات/سمات/Enums |
| Browser (Dusk) | **8** | 4 جذر + 4 تحت `Studio/` |
| ملفات Dusk **صالحة قابلة للتنفيذ** | **1** | `tests/Browser/ManuscriptCRUDTest.php` فقط من اختبارات المخطوطة المباشرة |
| صفحات Vue في `Pages/Manuscripts` | **4** | Index / Create / Edit / Show |
| اختبارات `book_id` خاصة بالمخطوطة | **0** | — |
| اختبارات حذف `Book` وأثره على `Manuscript` | **0** | — |
| اختبارات `Book::manuscripts()` | **0** | — |

- 3 ملفات Dusk (`ManuscriptCompareTest`, `ManuscriptInspectionTest`, `ManuscriptVerificationTest`) **تالفة**: أول بايت `"`، ثم `<?php\n` مهروب كنص، و`grep -c '^<?php'` = 0. أي أنها لا تُحمِّل صنفاً ولا ينفّذها PHPUnit/Dusk، رغم أن `php -l` يمرّ لأنها تُقرأ كـinline HTML.
- العدد 45 أعلاه لا يشمل ملفات `tests/Browser/console/*.log` أو لقطات `screenshots/*` (ليست اختبارات).

## 2. السؤال الإلزامي: `book_id` / حذف `Book` / `Book::manuscripts()`

### 2.1 هل يوجد اختبار لـ`book_id`؟

**لا. صفر اختبار يخص `book_id` في `Manuscript`.**

- `grep -rn "book_id" tests --include="*.php"` أعاد **10 أسطر فقط**، كلها خارج المخطوطة:
  - `tests/Browser/Studio/StudioHierarchyTest.php:40,53,66,99,130,142,250` → `BookChild` فقط.
  - `tests/Browser/Studio/StudioContentProcessTest.php:28` → `BookChild::create` لاختبار الكتاب.
  - `tests/Feature/Entities/Books/BookChildTest.php:176,183` → `ContentNode` تابع لـ`Book`.
- `grep -rn "book_id" tests/Feature/Entities/Manuscripts tests/Unit/Models/ManuscriptTest.php` ⇒ **لا نتائج**.
- `tests/Unit/Models/ManuscriptTest.php` يختبر الوراثة والحقول التاريخية والعمر فقط (الأسطر 14-49)، ولا يذكر `book_id` ولا `book()`.

### 2.2 هل يوجد اختبار لحذف `Book` وأثره على `Manuscript`؟

**لا.**

- الاختبار الوحيد لحذف كتاب وأثره هو `tests/Feature/Entities/Books/BookChildTest.php:153-168` (`deleting_a_book_deletes_its_content_nodes`) ويخص `content_nodes` فقط: soft delete ثم force delete، ولا يذكر `manuscripts`.
- `tests/Feature/Entities/Books/BookControllerTest.php:108-117` يختبر حذفاً ناعماً للكتاب فقط (`assertSoftDeleted('books')`)، بلا أي فحص لجدول `manuscripts` أو `book_id`.
- لا يوجد أي اختبار يتحقق من `nullOnDelete` المعلن في المخطط (`database/migrations/2026_01_01_000021_create_manuscripts_table.php:28`).

### 2.3 هل يوجد اختبار لـ`Book::manuscripts()`؟

**لا.**

- `grep -rn "Book::manuscripts" tests` ⇒ **لا نتائج**.
- `grep -rn "manuscripts()" tests --include="*.php"` أعاد 4 نتائج كلها أسماء دوال اختبار (`..._for_manuscripts()`)، وليست استدعاء علاقة.
- السبب البنيوي: `app/Models/Book.php:41-52` لا يعرّف `manuscripts()` إطلاقاً (فقط `getDisplayNameAttribute` و`topics`)، فلا توجد علاقة عكسية ليُختبرت. هذا يتقاطع مع `relations.csv` (M4).

**الخلاصة الإلزامية:** الجانب السادس (`Book` كطرف) **غير مغطى إطلاقاً** في الاختبارات، ولا توجد علاقة عكسية في الكود. أي ضمان لسلوك الحذف حالياً هو ضمان مخطط (`nullOnDelete`) غير محروس باختبار.

## 3. ما تغطيه الاختبارات فعلاً (خريطة مختصرة)

### 3.1 مسارات CRUD

| المسار | الاختبارات | الدليل |
|---|---|---|
| `manuscripts.store` | `CoreEntitiesCRUDTest`, `ManuscriptCreationIntegrationTest`, `MediaControllersTest`, `SecurityValidationTest`, `EntityWorkflowTest`, `MediaStorageAndUploadTest`, `ManuscriptCRUDTest` (Dusk) | `tests/Feature/Entities/Common/CoreEntitiesCRUDTest.php:124-136`؛ `ManuscriptCreationIntegrationTest.php:44` |
| `manuscripts.index` | `CoreEntitiesCRUDTest`, `InertiaResponseTest`, `ControllerAccessTest` | `CoreEntitiesCRUDTest.php:142-144`؛ `InertiaResponseTest.php:51-54` |
| `manuscripts.show` | `CoreEntitiesCRUDTest`, `EntityVersioningTest`, `ManuscriptCreationIntegrationTest`, `EntitySlugRoutingTest` | `CoreEntitiesCRUDTest.php:146-148`؛ `EntityVersioningTest.php:92-100` |
| `manuscripts.update` | `CoreEntitiesCRUDTest`, `MediaControllersTest` | `CoreEntitiesCRUDTest.php:151-157` |
| `manuscripts.destroy` | `CoreEntitiesCRUDTest`, `MediaControllersTest` — كلاهما حذف ناعم | `CoreEntitiesCRUDTest.php:160-162`؛ `MediaControllersTest.php:152-159` |
| `manuscripts.create` / `manuscripts.edit` (الصفحتان) | **لا اختبار HTTP**؛ فقط Dusk `visit('/manuscripts/create')` | `tests/Browser/ManuscriptCRUDTest.php:27` |
| `/api/manuscripts` | `CoreApiEndpointsTest` — إنشاء فقط | `CoreApiEndpointsTest.php:78-91` |
| `/manuscripts/{slug}/editor/{child}` | `EditorRoutingTest` | `EditorRoutingTest.php:33-53` |
| `/studio/manuscript/...` | `PolymorphicSaveTest`, `ComprehensiveStudioSaveAndReloadTest`, Dusk Studio | `PolymorphicSaveTest.php:44-60`؛ `ComprehensiveStudioSaveAndReloadTest.php:153-185,489-530` |

### 3.2 الحقول

- مغطاة: `title`, `code`, `original_title`, `catalog_number`, `scribe`, `copy_date`, `parts`, `script_type`, `dimensions`, `lines_per_page`, `inscriptions`, `notes`, `manuscript_century`, `manuscript_century_label`, `is_autograph`, `manuscript_start/end`, `pages`, `cover_path`, `file_path`, `status`, `author_ids`, `categories`, `tags`, `code` (siblings).
- **غير مغطاة إطلاقاً:** `book_id`, `is_composite` (إلا factory), `composite_order`, `composite_parent_id`, `base_manuscript_id`, `completeness_status`, `copy_hijri_year`, `copy_gregorian_year`, `material_type`, `folios_count`, `quires_count`, `width_cm/height_cm`, `binding_type`, `physical_condition`, `has_tashkeel`, `has_gold_illumination`, `has_marginalia`, `incipit/explicit/colophon` (مغطاة جزئياً كأسماء توافقية في `FactorySmokeTest`), `repository`, `shelf_mark`, `collection_name`, `country`, `city`, `language_id`, `is_verified`, `metadata`, `codicological_records`.

### 3.3 العلاقات

| العلاقة | مغطاة؟ | الدليل |
|---|---|---|
| `authors` (morphToMany) | نعم | `CoreEntitiesCRUDTest.php:138-139`؛ `ManuscriptCRUDTest.php:49-52` |
| `nodes()` / `children` (ContentNode) | نعم | `ManuscriptContentNodeTest.php:32-48,84-89` |
| `tags` / `categories` (morphToMany) | نعم | `PolymorphicRelationsIntegrationTest.php:39-45`؛ `CoreEntitiesCRUDTest.php:124-139` |
| `versions` + `publisher` | نعم جزئياً | `EntityVersioningTest.php` (code grouping)؛ `Show.vue:221` |
| `series` (morphToMany منفصل) | نعم | `TaxonomyAttachmentTest.php:53-75` |
| `book()` / `book_id` | **لا** | §2 |
| `Book::manuscripts()` | **لا** | §2.3 |

## 4. الواجهة — الخلاصة

- 4 صفحات فقط، كلها Inertia، لا استدعاءات API مباشرة.
- `Index` يعرض `formatted_serial_number/title/tags/authors/versions[0].publisher`، ويرسل `search/category/tag` — لكن الخادم لا يمرّر خيارات التصنيف/الوسم ولا يفلتر بها.
- `Create` يرسل 25 حقلاً؛ `Edit` يضيف `location` و`versions[0].publisher_id/published_year`.
- `Show` يعرض ثلاثة تبويبات (overview/content/details) مع siblings وملف PDF.
- **لا `book_id` في أي صفحة** (ثلاثة أدلة مستقلة في `ui.md` §5).
- **`madhab` معروض ومُرسل لكنه غير محفوظ** (غير موجود في الطلب/`$fillable`/`MediaManagerService`).
- **`manuscript_century_label` نص حر لكنه يُشتق من `century`** فيضيع النص المُدخل.

## 5. أهم 5 فجوات

1. **انعدام تغطية `book_id`/`book()`/`Book::manuscripts()`/حذف `Book` بالكامل** — 0 اختبار، ولا علاقة عكسية في `Book`. الأدلة: §2.1-§2.3؛ `app/Models/Book.php:41-52`.
2. **3 من 4 اختبارات Dusk للمخطوطة تالفة وغير قابلة للتنفيذ** — ملفاتها تبدأ بعلامة اقتباس وتحوي PHP مهروباً، فلا صنف ولا اختبار. الأدلة: `tests/Browser/ManuscriptCompareTest.php:1`؛ `ManuscriptInspectionTest.php:1`؛ `ManuscriptVerificationTest.php:1`.
3. **فلاتر التصنيف/الوسم في Index معطّلة من الطرفين** — `categories/tags` غير ممرَّرة، و`getFilterableRelations()` غير معرَّفة، فالفلاتر تُرسل وتُهمَل. الأدلة: `Index.vue:74-81,245-257`؛ `EntityController.php:129-135,244-247`؛ `ManuscriptController.php` (لا يوجد override).
4. **`madhab` حقل وهمي** — يُدخل ويُعرض لكنه لا يُحفظ في أي طبقة، وسيبقى فارغاً دائماً في Show. الأدلة: `Create.vue:260-266`؛ `Show.vue:493-496`؛ `Manuscript.php:28-81`؛ `StoreManuscriptRequest.php:15-56`؛ `MediaManagerService.php:108-112`.
5. **غياب اختبارات صفحات `Create/Edit` وواجهة المخطوطة** — لا HTTP لصفحتي النموذج، و`PageAccessibilityTest` يستورد `Manuscript` دون اختبار Show/Edit، والـDusk الوحيد الصالح يغطي الإنشاء فقط. الأدلة: `PageAccessibilityTest.php:9,19-69`؛ `ManuscriptCRUDTest.php:19-54`.

فجوات إضافية: `location` غير قابل للتحرير؛ لا تحرير لـtags/categories؛ `published_year` بلا حقل في Create؛ `first_content_slug` لا يُستخدم كرابط.

## 6. أدلة إعادة التنفيذ

```bash
grep -ril "manuscript" tests --include="*.php" | wc -l          # 45
grep -rn "book_id" tests --include="*.php"                     # 10, كلها BookChild/ContentNode
grep -rn "Book::manuscripts" tests                             # 0
grep -rn "manuscripts()" tests --include="*.php"               # 4 أسماء دوال فقط
grep -rn "function manuscripts" app/Models/Book.php            # 0
find resources/js/Pages/Manuscripts -type f                    # 4
grep -rn "book_id" resources/js/Pages/Manuscripts              # 0
for f in tests/Browser/Manuscript{Compare,Inspection,Verification}Test.php; do \
  grep -c '^<?php' "$f"; done                                  # 0 0 0
```

## 7. الملفات المنجزة

| الملف | المحتوى |
|---|---|
| `docs/كشف-Manuscript/tests.csv` | 45 صفاً: file, class, type, covers, book_symbols, routes, assertions, gaps, evidence |
| `docs/كشف-Manuscript/ui.md` | الصفحات الأربع، الحقول، المسارات، `book_id`، الفجوات، الأدلة |
| `docs/كشف-Manuscript/agents/M6/report.md` | هذا التقرير |

**لم يُعدَّل أي ملف في `app/` أو `routes/` أو `resources/` أو `tests/`.**

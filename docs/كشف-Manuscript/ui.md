# واجهة `Manuscript` — كشف `resources/js/Pages/Manuscripts/**`

> الوكيل M6. نطاق هذا الملف: صفحات `Manuscripts` الأربع فقط. لا كشف مستقل لـ`Book`/`Audio`/`Video`/`ContentNode`؛ تُذكر فقط كأطراف أو مسارات مرتبطة. لم يُعدَّل أي ملف برمجي.

## 1. النطاق والمنهجية

- المجلد يحتوي **4 ملفات Vue فقط**، لا صفحات أخرى ولا مجلد مكوّنات فرعي:
  - `resources/js/Pages/Manuscripts/Index.vue`
  - `resources/js/Pages/Manuscripts/Create.vue`
  - `resources/js/Pages/Manuscripts/Edit.vue`
  - `resources/js/Pages/Manuscripts/Show.vue`
- لا توجد صفحة `Manuscripts/` خامسة، ولا `Technologies/Manuscripter/Sandbox.vue` داخل نطاق `Manuscripts` (تُستدعى عبر مسار خارجي فقط).
- الواجهة Inertia + Vue 3 (`<script setup>`)، ولا تستخدم `fetch`/`axios` مباشرة: كل الإرسال عبر `useForm().post()` أو `router.get()`.

**الأدلة:**
1. `find resources/js/Pages/Manuscripts -type f` ⇒ أربعة ملفات فقط (Index/Create/Edit/Show).
2. `resources/js/Pages/Manuscripts/Create.vue:3` يستورد `useForm` من `@inertiajs/vue3`.
3. `resources/js/Pages/Manuscripts/Index.vue:253-261` يستخدم `router.get(route('manuscripts.index'), ...)` لا HTTP client.
4. `grep -rn "book_id" resources/js/Pages/Manuscripts` ⇒ لا نتائج.

## 2. جدول الصفحات

| # | الصفحة | مسار الصفحة (اسم) | المصدر | Props المستقبَلة | مكوّن Inertia |
|---|---|---|---|---|---|
| 1 | `Index.vue` | `manuscripts.index` (`/manuscripts`) | `EntityController::index` | `manuscripts` (paginator), `filters`, `categories`, `tags` | `Manuscripts/Index` |
| 2 | `Create.vue` | `manuscripts.create` (`/manuscripts/create`) | `EntityController::create` | `authors`, `publishers`, `categories` | `Manuscripts/Create` |
| 3 | `Edit.vue` | `manuscripts.edit` (`/manuscripts/{manuscript}`) | `EntityController::edit` | `manuscript`, `authors`, `publishers`, `categories` | `Manuscripts/Edit` |
| 4 | `Show.vue` | `manuscripts.show` (`/manuscripts/{manuscript}`) | `EntityController::show` | `manuscript`, `first_content_slug`, `siblings` | `Manuscripts/Show` |

**الأدلة:**
1. `routes/web.php:150` — `Route::resource('manuscripts', ManuscriptController::class);` (يشمل index/create/store/show/edit/update/destroy).
2. `app/Http/Controllers/EntityController.php:244-247` — يمرّر لـIndex: `{$resourceName} => $items` و`filters` فقط.
3. `app/Http/Controllers/EntityController.php:253-260` — يمرّر لـCreate ناتج `getFormData()` فقط.
4. `app/Http/Controllers/EntityController.php:389` — Show: `manuscript` + `first_content_slug` (391-393) + `siblings` (396-407).
5. `app/Http/Controllers/EntityController.php:422-437` — Edit: `manuscript` + `getFormData()`.
6. `resources/js/Pages/Manuscripts/Index.vue:242-247`، `Create.vue:10-14`، `Edit.vue:10-15`، `Show.vue:12-19` — تعريفات `defineProps` الفعلية.
7. `app/Http/Controllers/ManuscriptController.php:36-43` — `getFormData()` يعيد `authors` (id, full_name)، `publishers` (id, name)، `categories` (id, name).

## 3. المسارات التي تستدعيها الواجهة

| من | إلى (route name) | الشكل/المعاملات | الدليل |
|---|---|---|---|
| Index | `manuscripts.create` | — | `Index.vue:29` |
| Index | `manuscripts.show` | `manuscript.slug` | `Index.vue:171` |
| Index | `manuscripts.edit` | `manuscript.slug` | `Index.vue:193` |
| Index | `reader.show` | `{ type: 'manuscript', slug }` | `Index.vue:161` |
| Index | `manuscripts.index` | `search`, `category`, `tag` | `Index.vue:254-257` |
| Create | `manuscripts.store` | POST | `Create.vue:45` |
| Create | `manuscripts.index` (إلغاء) | — | `Create.vue:449` |
| Edit | `manuscripts.update` | POST + `_method: 'PUT'` مع `manuscript.slug` | `Edit.vue:44,48` |
| Edit | `manuscripts.show` (إلغاء) | `manuscript.slug` | `Edit.vue:453` |
| Show | `reader.show` | `{ type: 'manuscript', slug }` | `Show.vue:113` |
| Show | `dev.manuscripter` | `{ manuscript: slug }` | `Show.vue:122` |
| Show | `studio.show` | `{ type: 'manuscript', slug }` (بشرط `access_studio`) | `Show.vue:133-134` |
| Show | `manuscripts.edit` | `manuscript.slug` (بشرط `curate_metadata`) | `Show.vue:147-148` |
| Show | `manuscripts.show` | `sibling.slug` لكل نسخة | `Show.vue:305` |

**الأدلة:**
1. `routes/web.php:150-151` — مورد `manuscripts` + مسار `manuscripts.editor` (`manuscripts/{manuscript}/editor/{child}`).
2. `routes/web.php:226` — اسم `reader.show`.
3. `routes/web.php:247` — `/dev/manuscripter/{manuscript:slug}` باسم `dev.manuscripter`.
4. `grep -rho "route('[a-z.]*'" resources/js/Pages/Manuscripts/*.vue | sort -u` ⇒ التسعة أسماء أعلاه فقط.

## 4. حقول `Manuscript` في كل صفحة

### 4.1 `Index.vue` — ما يُعرض

| الحقل/العلاقة | كيف يُعرض | الدليل |
|---|---|---|
| `formatted_serial_number` | العمود الأول | `Index.vue:123` |
| `title` | عنوان المخطوطة | `Index.vue:128` |
| `tags[].name` | شارات | `Index.vue:132-137` |
| `authors[].name` | مؤلف/ناسخ مجمّع بفاصلة | `Index.vue:143-146` |
| `versions[0].publisher.name` | «المصدر / الدار» أو «مخطوط أصلي» | `Index.vue:155` |
| `slug` | لبناء روابط العرض/التعديل/القارئ | `Index.vue:161,171,193` |
| `id` | `:key` | `Index.vue:119` |

- لا `book_id`، ولا أي إشارة إلى `Book` الأب في الفهرس.
- لا `cover_path` ولا `status` ولا `catalog_number` معروضة في الفهرس رغم وجودها في النموذج.

**الفجوات:**
- `categories`/`tags` مُعلنة كـprops (`Index.vue:245-246`) لكن `EntityController::index` لا يمرّرهما (`EntityController.php:244-247`) ⇒ `SelectInput :options="categories"` يستقبل `undefined`.
- الفلاتر `category`/`tag` تُرسل (`Index.vue:253-257`) لكن `ManuscriptController` لا يعرّف `getFilterableRelations()`، والافتراضي `[]` (`EntityController.php:129-135`) ⇒ `filters` لا يحتوي إلا `search` (`EntityController.php:247`). أي أن فلترة التصنيف/الوسم غير منفَّذة على الخادم.
- `props.filters.search` يُقرأ بلا تحقق (`Index.vue:249`) — إذا غاب `filters` يتعطل؛ عملياً يُمرَّر دائماً.

### 4.2 `Create.vue` — ما يُرسل

| المجموعة | الحقول | الدليل |
|---|---|---|
| الهوية | `title`, `code` | `Create.vue:17-18,77-108` |
| العلاقات | `author_ids[]`, `publisher_id` | `Create.vue:21-22,115-174` |
| القرن والتاريخ | `manuscript_century`, `manuscript_century_label`, `copy_date`, `catalog_number` | `Create.vue:19-20,29,180-227` |
| الوصف الفيزيائي | `pages`, `original_title`, `scribe`, `madhab`, `parts`, `script_type`, `dimensions`, `lines_per_page`, `is_autograph` | `Create.vue:23,26-37,240-293` |
| البداية/النهاية | `manuscript_start`, `manuscript_end` | `Create.vue:38-39,296-305` |
| نصوص | `inscriptions`, `notes`, `description` | `Create.vue:25,35-36,310-340` |
| ملفات | `cover`, `file` | `Create.vue:40-41,371-417` |
| غير معروض | `published_year` (داخل النموذج لكن بلا حقل واجهة) | `Create.vue:24` |
| غائب | `location` (موجود في Edit فقط) | `Edit.vue:41` مقابل `Create.vue:16-42` |

**الفجوات:**
- `madhab` يُرسل من الواجهة (`Create.vue:260-266`) لكنه غير موجود في قواعد `StoreManuscriptRequest` (`app/Http/Requests/StoreManuscriptRequest.php:15-56`)، وغير موجود في `$fillable` (`app/Models/Manuscript.php:28-81`)، وغير مدرج في `MediaManagerService` (`app/Services/MediaManagerService.php:108-112`) ⇒ يُهمَل صامتاً.
- `categories` prop موجود لكن لا يوجد حقل لاختيار التصنيفات في صفحة الإنشاء؛ `tags` غير موجودة إطلاقاً في نموذج الإنشاء/التعديل.
- `manuscript_century_label` حقل حر في الواجهة (`Create.vue:180-189`) لكن accessor النموذج يعيد قيمة مشتقة من `century` ويتجاهل النص المحفوظ (`app/Models/Manuscript.php:103-106`) ⇒ النص المُدخل لا يُعرض لاحقاً كما كُتب.
- `publisher_id` و`published_year` ليسا عمودين في `manuscripts`؛ يُحوَّلان إلى `versions` عبر `MediaManagerService::prepareVersionData` (`MediaManagerService.php:131-137`).
- لا يوجد أي حقل/مُحدِّد لـ`book_id` (انظر §5).

### 4.3 `Edit.vue` — ما يُعرض ويُرسل

- Props: `manuscript`, `authors`, `publishers`, `categories` (`Edit.vue:10-15`).
- نموذج التهيئة يقرأ من `manuscript` مباشرة، ومن `versions[0]` لقيم النشر:
  - `publisher_id: props.manuscript.versions?.[0]?.publisher_id` (`Edit.vue:23`)
  - `published_year: props.manuscript.versions?.[0]?.published_year` (`Edit.vue:25`)
- كل حقول Create موجودة، بالإضافة إلى `location` (`Edit.vue:41`)، لكن `location` لا يظهر كحقل واجهة في القالب — فقط داخل كائن النموذج؛ فلا يمكن تعديله من المستخدم.
- الإرسال: `form.post(route('manuscripts.update', props.manuscript.slug))` مع `_method: 'PUT'` (`Edit.vue:44,48`).

**الفجوات:**
- لا `book_id` ولا عرض للكتاب الأب.
- لا تحرير للتصنيفات/الوسوم (`categories`/`tags`) رغم أن الـController يزامن `categories` و`tags` (`ManuscriptController.php:45`).
- نفس فجوة `madhab` (`Edit.vue:262-268` مقابل `UpdateManuscriptRequest.php:15-56`).
- `location` يُرسل ضمن النموذج لكنه غير معروض للتحرير؛ قيمته القادمة من `repository` عبر accessor (`Manuscript.php:154-162`) وقد تُرسل فارغة إن لم تُحمَّل.

### 4.4 `Show.vue` — ما يُعرض

| التبويب | المحتوى | الحقول/العلاقات | الدليل |
|---|---|---|---|
| Hero | غلاف وعنوان وشارات | `cover_path`, `formatted_serial_number`, `manuscript_century(_label)`, `is_autograph`, `title`, `description` | `Show.vue:60-109` |
| Overview | بيانات وأوصاف | `authors[].name`, `versions[0].publisher.name`, `categories`, `tags`, `description` | `Show.vue:209-262` |
| Overview (إحصاءات) | القرن، تاريخ النسخ، سنة النشر، عدد الأوراق | `manuscript_century`, `copy_date`, `versions[0].published_year`, `versions[0].pages`/`pages` | `Show.vue:274-289` |
| Overview (نسخ أخرى) | siblings | `siblings[].title`, `catalog_number`, `slug` | `Show.vue:294-315` |
| Content | ملف PDF + فتح المحرر | `versions[0].file_path`/`file_path`, `first_content_slug` | `Show.vue:354-441` |
| Details | جدول تفصيلي | `formatted_serial_number`, `title`, `original_title`, `catalog_number`, `manuscript_century(_label)`, `copy_date`, `scribe`, `madhab`, `script_type`, `lines_per_page`, `dimensions`, `parts`, `inscriptions`, `notes`, `manuscript_start`, `manuscript_end` | `Show.vue:455-537` |

**الفجوات:**
- لا يظهر `book_id` ولا رابط/اسم الكتاب الأب في أي تبويب.
- `first_content_slug` يُستخدم كشرط عرض فقط (`Show.vue:409`) ولا يُبنى منه رابط مباشر؛ زر المحرر يذهب إلى `studio.show` (`Show.vue:435`).
- `madhab` يُعرض (`Show.vue:493-496`) رغم أنه لا يُحفظ (فجوة §4.2) ⇒ سيبقى فارغاً دائماً.
- `versions[0]` يعتمد على ترتيب غير محدد للعلاقة؛ لا فرز ظاهر في `getRelations()` (`ManuscriptController.php:25`).

## 5. `book_id` في الواجهة — غير موجود

**النتيجة الصريحة:** لا توجد أي إشارة إلى `book_id` أو `book` أو علاقة الكتاب الأب في أي من صفحات `Manuscripts` الأربع، لا عرضاً ولا إدخالاً ولا إرسالاً.

**الأدلة:**
1. `grep -rn "book_id\|book\." resources/js/Pages/Manuscripts` ⇒ «NONE» (لا نتائج).
2. `grep -rn "book_id" resources/js/Pages/Manuscripts` ⇒ لا نتائج.
3. `grep -rho "route('[a-z.]*'" resources/js/Pages/Manuscripts/*.vue` ⇒ لا يوجد أي مسار `books.*`.
4. خادمياً: `book_id` موجود في `$fillable` (`app/Models/Manuscript.php:35`) وفي المخطط (`database/migrations/2026_01_01_000021_create_manuscripts_table.php:28` — `nullable()->constrained('books')->nullOnDelete()`)، لكنه **غير موجود** في `StoreManuscriptRequest`/`UpdateManuscriptRequest` (`app/Http/Requests/StoreManuscriptRequest.php:15-56`، `UpdateManuscriptRequest.php:15-56`).
5. `app/Models/Book.php:41-52` لا يعلن `manuscripts()`؛ لا طرف عكسي تستخدمه الواجهة.

⇒ الواجهة تعرض المخطوطة ككيان مستقل تماماً؛ الربط بالمصنف (`Book`) غير قابل للإنشاء أو العرض أو التعديل من أي صفحة.

## 6. المكوّنات التابعة والمكوّنات المشتركة

| المكوّن | تُستخدم في | الدليل |
|---|---|---|
| `AuthenticatedLayout` | الأربع | `Index.vue:2`، `Create.vue:2`، `Edit.vue:2`، `Show.vue:2` |
| `Card` | الأربع | `Index.vue:50`، `Create.vue:4`، `Edit.vue:4`، `Show.vue:5` |
| `TextInput` / `InputLabel` | Create/Edit | `Create.vue:5-6`، `Edit.vue:5-6` |
| `SelectInput` | Index (تصنيف)، Create/Edit (ناشر/مذهب/خط) | `Index.vue:76-81`، `Create.vue:161-167,261-275` |
| `PrimaryButton` | Create/Edit/Show | `Create.vue:8`، `Edit.vue:8`، `Show.vue:7` |
| `Badge` | Index/Show | `Index.vue:131-138`، `Show.vue:231-244` |
| `IconButton` | Index | `Index.vue:84-100,160-208` |
| `Pagination` | Index | `Index.vue:215` |
| `Table/TableHead/TableBody/TableRow/TableHeaderCell/TableCell` | Index | `Index.vue:106-240` |
| `useAuth().can` | Show | `Show.vue:8-10,133,147,434` |
| `Technologies/Manuscripter/Sandbox` (خارج النطاق) | يُفتح من Show/Index عبر `dev.manuscripter` | `app/Http/Controllers/ManuscriptController.php:68-84`؛ `Show.vue:122` |

لا يوجد مكوّن فرعي خاص بـ`Manuscripts` (لا `resources/js/Pages/Manuscripts/Components/`)، ولا `BookSelector` أو ما يشبهه.

## 7. فجوات الواجهة (مرتبة بالأثر)

1. **`book_id` غائب كلياً من الواجهة** — لا إدخال ولا عرض ولا فلترة، مع أن العمود موجود و`nullOnDelete`. الأدلة: §5.
2. **فلاتر التصنيف/الوسم لا تعمل** — تُرسل في الاستعلام لكن الخادم لا يمرّر `categories`/`tags` إلى Index ولا يعرّف `getFilterableRelations()`؛ النتيجة قائمة فارغة في `SelectInput` وفلترة معطّلة. الأدلة: `Index.vue:74-81,245-257`؛ `EntityController.php:129-135,244-247`.
3. **`madhab` يُدخل ويُعرض ولا يُحفظ** — غير موجود في الطلب/`$fillable`/`MediaManagerService`؛ سيظهر دائماً فارغاً في Show. الأدلة: `Create.vue:260-266`؛ `Show.vue:493-496`؛ `Manuscript.php:28-81`؛ `MediaManagerService.php:108-112`.
4. **لا تحرير للتصنيفات/الوسوم** — الواجهة لا تحتوي حقول `categories`/`tags` في Create/Edit رغم دعم الخادم للمزامنة. الأدلة: `Create.vue:16-42`؛ `Edit.vue:17-45`؛ `ManuscriptController.php:45`.
5. **`location` غير قابل للتحرير** — يُقرأ في نموذج Edit لكن لا حقل له في القالب، ولا حقل مقابل في Create؛ المستخدم لا يستطيع ضبطه. الأدلة: `Edit.vue:41` مقابل القالب `Edit.vue:77-448`؛ `Create.vue:16-42`.
6. **`manuscript_century_label` نص حر لكنه غير محفوظ كما هو** — accessor يعيد صياغة مشتقة من `century`، فيضيع النص المُدخل. الأدلة: `Create.vue:180-189`؛ `Manuscript.php:103-106`.
7. **`published_year` داخل النموذج بلا حقل واجهة في Create** — لا يمكن إدخاله عند الإنشاء، مع أنه مدعوم في `MediaManagerService`. الأدلة: `Create.vue:24`؛ `MediaManagerService.php:136`.
8. **لا اختبارات واجهة حقيقية لصفحات `Manuscripts`** — ثلاثة من أربعة ملفات Dusk تالفة (نص PHP مهروب داخل اقتباس، لا وسم `<?php`)، والاختبار الصالح الوحيد يغطي `create` فقط. الأدلة: `tests/Browser/ManuscriptCompareTest.php:1`؛ `ManuscriptInspectionTest.php:1`؛ `ManuscriptVerificationTest.php:1`؛ `ManuscriptCRUDTest.php:19-54`.
9. **`PageAccessibilityTest` يستورد `Manuscript` ولا يختبر صفحتيه** — بينما Book/Video لهما show/edit. الدليل: `tests/Feature/System/PageAccessibilityTest.php:9,19-69`.

## 8. أدلة البحث المستخدمة (قابلة لإعادة التنفيذ)

```bash
find resources/js/Pages/Manuscripts -type f
grep -rn "book_id" resources/js/Pages/Manuscripts
grep -rho "route('[a-z.]*'" resources/js/Pages/Manuscripts/*.vue | sort -u
grep -rn "defineProps" -A8 resources/js/Pages/Manuscripts/*.vue
grep -rn "getFormData\|getFilterableRelations\|getRelations" app/Http/Controllers/ManuscriptController.php
grep -rn "book_id" app/Models/Manuscript.php app/Http/Requests/StoreManuscriptRequest.php app/Http/Requests/UpdateManuscriptRequest.php
grep -rn "function manuscripts" app/Models/Book.php
```

**الخلاصة:** 4 صفحات، 0 ذكر لـ`book_id`، 0 فلترة تصنيف/وسم فعّالة، و3 من 4 اختبارات Dusk تالفة. تفاصيل الاختبارات في `tests.csv`.

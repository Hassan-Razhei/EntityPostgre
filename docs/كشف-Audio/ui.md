# واجهة `Audios` — كشف A6

> النطاق: `resources/js/Pages/Audios/**` فقط (4 ملفات، لا مكوّنات فرعية خاصة). الخلفية المرجعية للعقد: `AudioController` و`EntityController` و`StoreAudioRequest`/`UpdateAudioRequest` — تُقرأ هنا بمقدار أثرها على الواجهة، لا ككشف مستقل.

## 1. جرد الصفحات

| الصفحة | المسار | المكوّن Inertia | Props المعلنة | Props الفعلية من الخلفية | الدليل |
|---|---|---|---|---|---|
| `Index.vue` | `GET /audios` (`audios.index`) | `Audios/Index` | `audios, filters, categories, tags` | `audios, filters` فقط | `resources/js/Pages/Audios/Index.vue:212-217`؛ `app/Http/Controllers/EntityController.php:244-247` |
| `Create.vue` | `GET /audios/create` (`audios.create`) | `Audios/Create` | `authors, publishers, categories` | `authors, publishers, categories` | `Create.vue:10-14`؛ `AudioController.php:34-41` |
| `Edit.vue` | `GET /audios/{audio}/edit` (`audios.edit`) | `Audios/Edit` | `audio, authors, publishers, categories` | نفسها + `audio` | `Edit.vue:10-15`؛ `EntityController.php:435-438` |
| `Show.vue` | `GET /audios/{audio}` (`audios.show`) | `Audios/Show` | `audio, first_content_slug, siblings` | نفسها | `Show.vue:12-16`؛ `EntityController.php:366-389` |

العدد: **4 صفحات**، ولا يوجد أي ملف/مكوّن آخر تحت `resources/js/Pages/Audios/` (`find resources/js/Pages/Audios -type f` = أربعة).

## 2. الصفحة `Index.vue`

### المسارات المستدعاة
- `route('audios.create')` — `Index.vue:9`.
- `route('reader.show', { type: 'audio', slug: audio.slug })` — `:140`.
- `route('audios.show', audio.slug)` — `:149`.
- `route('audios.edit', audio.slug)` — `:169`.
- `router.get(route('audios.index'), { search, category, tag }, { preserveState, replace })` — `:229-238`.
- لا استدعاء `audios.destroy` في الصفحة.

### الحقول المعروضة
`formatted_serial_number` (`:105`)، `title` (`:109`)، `tags[].id/name` (`:113-118`)، `authors[].name` (`:123`)، `versions[0].publisher.name` (`:127-131`)، `slug` (`:140,149,169`)، و`audios.data`/`audios.links` للجدول (`:85,100`).

### الفلاتر
- `filters.search` و`filters.category` و`filters.tag` تُقرأ في `:219-221`.
- `categories` تُمرَّر إلى `SelectInput` (`:55-60`)، لكنها **غير موجودة في props الخلفية**.
- `tags` معلنة (`:216`) وغير مستخدمة في القالب، ولا يوجد عنصر تحكم لوسم.
- `resetFilters` يصفّر `tag` (`:223-227`) رغم عدم وجود واجهة له.

### الأدلة على الفجوات
1. `EntityController@index` يعيد `filters` من `getFilterableRelations()` فقط، و`AudioController` لا يعرّفها؛ الافتراضي `[]` ⇒ `filters` = `{search}` فقط (`EntityController.php:89-92,244-247`).
2. `HandleInertiaRequests@share` لا يشارك `categories` ولا `tags` (`app/Http/Middleware/HandleInertiaRequests.php:39-63`).
3. `SelectInput` يعوّض `options` غير المعرّفة بمصفوفة فارغة، فيظهر التصنيف فارغاً بلا خطأ (`resources/js/Components/SelectInput.vue:7-11`).
4. لا يوجد تحميل مسبق لـ`tags`/`versions.publisher` في `index` (لا `getIndexRelations` في `EntityController`)، فكل صف يقوم بتحميل كسول (N+1). `getRelations()` يُستخدم في `show` فقط (`EntityController.php:353-356`).

## 3. الصفحة `Show.vue`

### المسارات
- `route('audios.show', sibling.slug)` — `:118`.
- `route('reader.show', { type: 'audio', slug })` — `:130`.
- `route('dev.player', { type: 'audio', slug })` — `:140`.
- `route('studio.show', { type: 'audio', slug })` — `:152,477`.
- `route('audios.edit', audio.slug)` — `:174`.
- `route('authors.show', author.slug)` — `:242`.

### الحقول
`title/description/slug/cover_path/file_path/duration/formatted_serial_number/created_at/updated_at`، و`authors[].name/slug`، `categories[].name`، `tags[].name`، `versions[0].publisher.name`، `versions[0].published_year`، `versions[0].file_path` — الأدلة: `:56-57,87,90-106,236-246,259-266,277-283,295-306,329-333,363,385,401,437-444,510-534`.

### التبويبات
`overview / content / details` محلية (`:20-24`)؛ تبويب المحتوى لا يجلب محتوى، بل يعرض مشغل `<audio>` ورابط studio (`:410-491`). شرط الرابط `first_content_slug` يُستخدم كعلم وجود فقط، والمسار لا يمرّر `childId` (`:476-477`).

### فجوات
1. **`audio_id` غير مستخدم ولا معروض** في أي صفحة (بحث `audio_id` في `resources/js/Pages/Audios` = 0).
2. لا زر حذف، رغم وجود `audios.destroy` في `routes/web.php:154`.
3. نوع MIME مثبّت `audio/mpeg` حتى لو كان `format` = wav/ogg (`:443`).
4. `versions[0].file_path` يُقدَّم على `audio.file_path` (`:437-442`)؛ قد يعرض نسخة قديمة إذا حُدّث `file_path` في الجدول.
5. لا عرض لـ`status/format/bitrate/sample_rate/file_size/transcription_status/segments_count`.
6. لا عرض لأي `videos` مرتبطة بـ`audio_id` (العلاقة غير معلنة أصلاً في `Audio`؛ `grep videos app/Models/Audio.php` = 0).

## 4. الصفحة `Create.vue`

### النموذج والمسارات
`useForm` (`:16-26`) ثم `form.post(route('audios.store'))` (`:28-30`). إلغاء إلى `audios.index` (`:320-325`).

### الحقول المرسلة
`title, code, duration, author_ids, publisher_id, published_year, description, cover, file` (`:16-26`) — المدخلات في `:64-71,80-86,101-114,143-149,168-174,183-189,201-206,243-249,283-289`.

### فجوات حرجة
1. **`duration` يُرسل ولا يُحفظ:** `StoreAudioRequest` لا يعرّف قاعدة لـ`duration` (`app/Http/Requests/StoreAudioRequest.php:16-31`)، و`EntityController@store` يستخدم `$formRequest->validated()` (`:271-286`) ⇒ المفتاح يُسقط قبل `MediaManagerService` رغم دعم الأخير له (`MediaManagerService.php:120-121,154`).
2. **لا حقول `categories`/`tags`** في النموذج، رغم أن الطلب يقبلهما (`StoreAudioRequest.php:25-28`) و`AudioController` يزامنهما (`getSyncableRelations` = `categories,tags`) ⇒ لا يمكن ضبط التصنيف/الوسم من الإنشاء.
3. `categories` يُمرَّر كـprop لكنه غير مستخدم في القالب.
4. `Head` مستورد وغير مستخدم (`:3`).
5. لا تحقق عميل لحجم/نوع الملف؛ يعتمد على `accept` فقط (`:246,286`).

## 5. الصفحة `Edit.vue`

### النموذج والمسارات
`useForm` يهيّئ من `props.audio` (`:17-28`)؛ `_method: 'PUT'` ثم `form.post(route('audios.update', props.audio.slug))` (`:27,30-32`). إلغاء إلى `audios.show` (`:358-363`).

### الحقول
نفس حقول Create، مع عرض الملف الحالي `audio.file_path || audio.versions[0].file_path` (`:322-352`)، والرابط `/storage/...` (`:345-350`).

### فجوات
1. `duration` يُرسل ولا يُحفظ: `UpdateAudioRequest` لا يعرّف `duration` (`UpdateAudioRequest.php:16-31`)، و`EntityController` يعتمد `validated()`.
2. لا `categories`/`tags` في النموذج.
3. لا حذف.
4. لا إظهار/تعديل `status`, `format`, `bitrate`, `sample_rate`, `file_size`, `transcription_status`.
5. `publisher_id`/`published_year` يُقرآن من `versions[0]` فقط (`:22-23`)؛ إن تعددت النسخ فالنموذج يعدّل الأولى ضمناً.

## 6. عقد الواجهة مع الخلفية (خلاصة)

| الحقل | Create | Edit | Index | Show | الخلفية |
|---|---|---|---|---|---|
| `title` | ✅ | ✅ | ✅ | ✅ | validated |
| `code` | ✅ | ✅ | — | — | validated |
| `duration` | ✅ مُرسل | ✅ مُرسل | — | ✅ معروض | **غير validated ⇒ يُسقط** |
| `author_ids` | ✅ | ✅ | ✅ عرض | ✅ عرض | validated + sync |
| `publisher_id` | ✅ | ✅ | ✅ عرض | ✅ عرض | validated + version |
| `published_year` | ✅ | ✅ | — | ✅ | validated + version |
| `description` | ✅ | ✅ | — | ✅ | validated |
| `cover` | ✅ | ✅ | — | ✅ عرض | validated + media |
| `file` | ✅ | ✅ | — | ✅ عرض | validated + media |
| `categories` | ❌ | ❌ | فلتر معطّل | ✅ عرض | validated/sync |
| `tags` | ❌ | ❌ | فلتر بلا واجهة | ✅ عرض | sync |
| `status` | ❌ | ❌ | ❌ | ❌ | عمود |
| `format/bitrate/sample_rate/file_size` | ❌ | ❌ | ❌ | ❌ | أعمدة/accessors |
| `transcription_status/segments_count` | ❌ | ❌ | ❌ | ❌ | أعمدة |
| `audio_id`/`videos` | ❌ | ❌ | ❌ | ❌ | `videos.audio_id` فقط |

## 7. تغطية الاختبارات للواجهة

- `Audios/Index`: `tests/Feature/System/InertiaResponseTest.php:37-41` و`tests/Feature/Entities/Common/CoreEntitiesCRUDTest.php:188-190`.
- `Audios/Show`: `CoreEntitiesCRUDTest.php:192-194`.
- `Audios/Create` و`Audios/Edit`: **0 اختبار** (`grep -rn "Audios/Create\|Audios/Edit" tests` = 0؛ `grep audios.create/edit tests` = 0).
- لا اختبار يتحقق من props الصفحات (`audios.data`, `filters`, `categories`, `tags`, `siblings`, `first_content_slug`).
- `tests/Feature/System/PageAccessibilityTest.php` يستورد `Audio` لكنه لا يختبر أي صفحة صوت (`:8-55`).

## 8. أهم فجوات الواجهة

1. `duration` غير قابل للحفظ من Create/Edit بسبب غياب قاعدة التحقق (رغم دعم الخدمة).
2. `categories`/`tags` غير قابلين للضبط من الواجهة، وفلتر التصنيف في Index معطّل لغياب props و`getFilterableRelations`.
3. لا حذف من أي صفحة رغم وجود المسار.
4. لا اختبارات لـCreate/Edit ولا لعقد props.
5. لا تمثيل لـ`audio_id`/`videos` ولا لحقول الوسائط المتقدمة.

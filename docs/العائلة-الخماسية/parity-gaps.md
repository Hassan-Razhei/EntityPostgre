# فجوات التكافؤ 4/6 — العائلة الخماسية (ستة أصناف)

> **الوكيل:** X3 · **التاريخ:** 2026-12-01
> **المصادر:** `docs/المصفوفة-العائلية/ownership.csv` (147 حقلاً × 5 جداول) · `docs/كشف-Node/schema.md` (31 عموداً) · `docs/كشف-Node/تركيب-مثالي.md` · `docs/كشف-Node/استبعادات.md` · `docs/العائلة-الخماسية/family-matrix.csv`.
> **الرموز:** `[حقيقة]` من الكشوف · `[استنتاج]` تحليلي · `[توصية]` قرار.

## 0. المنهج والنتيجة

`[حقيقة]` الأصناف الستة: `Entity` (مجرد، بلا جدول) + `Book` + `Manuscript` + `Audio` + `Video` + `ContentNode`. لذلك «4 من 6» تعني عملياً **4 جداول من 5**، لأن `Entity` لا يملك أعمدة أصلاً، و`ContentNode` يعلن `extends Model` لا `Entity` (0 موروث من `Entity`؛ `docs/كشف-Node/تركيب-مثالي.md:88`).

`[حقيقة]` المقياس: **عمود في المخطط النهائي** معلن في 4 جداول وغائب عن الخامس. حُسبت المجموعة آلياً على الأعمدة الـ**147** في `ownership.csv` (33 `books` + 60 `manuscripts` + 49 `audios` + 57 `videos` + 31 `content_nodes`، مع تكرار المشترك في صفوفه).

`[حقيقة]` **النتيجة = 7 فجوات 4/6**: **3 بقرار** (بديل موثّق) و**4 بإهمال** (لا تفسير مكتوب). لا حقل 4/6 إضافي، ولا حقل من السبعة سقط.

| # | القدرة | المالكون (4/6) | الغائب | التصنيف | الأثر | دليل مركزي |
|---:|---|---|---|---|---|---|
| 1 | `status` | Book, Manuscript, Audio, Video | **ContentNode** | **قرار** | عالٍ | `ownership.csv:14` · `Node/schema.md:57` |
| 2 | `description` | Book, Manuscript, Audio, Video | **ContentNode** | **قرار** | عالٍ | `ownership.csv:20` · `Node/استبعادات.md §1.2 #32` |
| 3 | `serial_number` | Book, Manuscript, Audio, Video | **ContentNode** | **قرار** | متوسط-عالٍ | `ownership.csv:3` · `Node/schema.md:27` |
| 4 | `file_path` | Book, Manuscript, Audio, Video | **ContentNode** | **إهمال** | متوسط | `ownership.csv:22` |
| 5 | `cover_path` | Book, Manuscript, Audio, Video | **ContentNode** | **إهمال** | متوسط-منخفض | `ownership.csv:21` |
| 6 | `created_by` | Book, Manuscript, Audio, Video | **ContentNode** | **إهمال** | منخفض | `ownership.csv:26` |
| 7 | `views_count` | Book, Manuscript, Audio, Video | **ContentNode** | **إهمال** | منخفض | `ownership.csv:30` |

`[حقيقة]` الحقول السبعة كلها `content_nodes = غائب` صراحةً في `ownership.csv`، والحقول الأربعة المشتركة معلنة في `books/manuscripts/audios/videos` بأرقام أسطر المهاجرات المذكورة أدناه. لم يتغيّر أي تصنيف بعد إعادة الحساب.

`[ملاحظة]` `content_nodes` يملك بدائل مجال لثلاثة من السبعة: `transcription_status` بدل `status`، و`metadata.description` بدل `description`، و`canonical_urn` بدل `serial_number`. الأربعة الباقية لا بديل موثّقاً لها في أي كشف، فصُنّفت **إهمالاً** لغياب النص الحاسم، لا لغياب سبب محتمل.

---

## 1. `status` — غائب عن `ContentNode` · **قرار** · أثر عالٍ

`[حقيقة]` `status` معلن في `books` (`000020:30,70`)، `manuscripts` (`000021:24,105`)، `audios` (`000022:25,87`)، `videos` (`000023:25,96`)؛ وغائب عن `content_nodes` (31 عموداً، `Node/schema.md:26-64`).

`[حقيقة]` `content_nodes` يعلن بديلاً دلالياً صريحاً: `transcription_status varchar(30) NOT NULL DEFAULT 'draft'` بقيد `CHECK` من خمس قيم (`draft,in_progress,transcribed,verified,published`) — `Node/schema.md:57` و`:3.1`.

**الأدلة:**
1. `ownership.csv:14` — «4: books, manuscripts, audios, videos»؛ `used_in_code = نعم (197)`، وهو أعلى استخدام في السبعة.
2. `Node/schema.md:57` — العمود البديل وقيده الخماسي.
3. `Node/inherited.md §1` و`Node/تركيب-مثالي.md:88` — `ContentNode` ليس وارثاً لـ`Entity`، فلا `status` موروث.
4. `Node/استبعادات.md §3` — `status` غير مذكور في الغائبات، لأن البديل قائم لا لأن الحقل سقط.

`[استنتاج]` الغياب **بقرار مجال**: حالة العقدة حالة تحرير/نسخ لا حالة نشر كيانية. الأثر: أي استعلام موحّد بـ`status` يحتاج فرعاً خاصاً بـ`content_nodes`؛ هذا ثمن نموذج أضيق، لا سهو.

---

## 2. `description` — غائب عن `ContentNode` · **قرار** · أثر عالٍ

`[حقيقة]` `description` معلن في `books` (`000020:38`)، `manuscripts` (`000021:75`)، `audios` (`000022:61`)، `videos` (`000023:69`)؛ ولا عمود بهذا الاسم في `content_nodes`.

`[حقيقة]` القدرة موجودة عبر `metadata.description`: `HasNodeMetadata::getDescriptionAttribute/setDescriptionAttribute` (`HasNodeMetadata.php:142-150`)، و`fillable:description` مستبعد لأنه **بلا عمود** ويُكتب في `metadata.description` — `Node/استبعادات.md §1.2 #32`.

**الأدلة:**
1. `ownership.csv:20` — «4: books, manuscripts, audios, videos»؛ `used_in_code = نعم (331)`، أعلى استخدام مطلقاً.
2. `Node/استبعادات.md §1.2 #32` — «`fillable:description` بلا عمود؛ يُكتب في `metadata.description`».
3. `Node/traits.md §1.2` — زوج accessor/mutator الوصفي ضمن 24 عضواً منقولاً إلى السمة.
4. `Node/schema.md §1` — لا `description` بين الأعمدة الـ31.

`[استنتاج]` الغياب **بقرار تخزين**: وصف العقدة داخل `metadata` (JSONB مفهرس GIN) لا عمود مستقل. الأثر: `WHERE description LIKE …` لا يعمل على `content_nodes`؛ البحث يحتاج مسار JSON أو `plain_text`.

---

## 3. `serial_number` — غائب عن `ContentNode` · **قرار** · أثر متوسط-عالٍ

`[حقيقة]` `serial_number` معلن في `books` (`000020:19`)، `manuscripts` (`000021:19`)، `audios` (`000022:19`)، `videos` (`000023:19`)؛ وغائب عن `content_nodes`.

`[حقيقة]` `content_nodes` يعلن معرّفاً بديلاً: `canonical_urn varchar(255) UNIQUE` (`Node/schema.md:27`) إضافة إلى `path ltree` (`:77`). وهو ليس وارثاً لـ`Entity`، فلا يكتسب `serial_number` أو `getFormattedSerialNumberAttribute`.

**الأدلة:**
1. `ownership.csv:3` — «4: books, manuscripts, audios, videos»؛ `used_in_code = نعم (17)`.
2. `Node/schema.md:27` — `canonical_urn` فريد + فهرس عادي (تكرار زائد موثّق).
3. `docs/كشف-Node/inherited.md §1` — «من `Entity` = 0».
4. `Node/استبعادات.md §3` — `urn`/`path` عمودان لا يكتبهما النموذج؛ لا accessor مخترع.

`[استنتاج]` الغياب **بقرار بنيوي**: العقدة ليست كياناً مسلسلاً، ومعرّفها الدائم `canonical_urn` وموقعها `path`. الأثر: استيراد موحّد يعتمد `serial_number` يفشل على العقد؛ يلزم تحويل إلى `canonical_urn`.

---

## 4. `file_path` — غائب عن `ContentNode` · **إهمال** · أثر متوسط

`[حقيقة]` `file_path` معلن في `books` (`000020:42`)، `manuscripts` (`000021:68`)، `audios` (`000022:41`)، `videos` (`000023:54`)؛ وغائب عن `content_nodes` (`Node/schema.md §1`).

**الأدلة:**
1. `ownership.csv:22` — «4: books, manuscripts, audios, videos»؛ `used_in_code = نعم (64)`؛ المستهلك `Entity.php:126` و`Version.php:130-135`.
2. `Node/schema.md §1` — لا `file_path` ولا `file_size` بين الأعمدة الـ31.
3. `Node/استبعادات.md §1.2` و`§3` — لا ذكر لـ`file_path`، أي لا قرار استبعاد.
4. `Node/تركيب-مثالي.md:78-142` — لا عضو ملفي في العقد المحلي.

`[استنتاج]` محتوى العقدة **مضمّن** (`content_html`/`plain_text`/`content_json`) لا ملفي، وهذا يفسّر الغياب لكنه **لا يوثّقه كقرار**. الأثر: أي مسار وسائط موحّد يعتمد `file_path` يحتاج فرعاً للعقد، أو كتابة `metadata.file_path`.

---

## 5. `cover_path` — غائب عن `ContentNode` · **إهمال** · أثر متوسط-منخفض

`[حقيقة]` `cover_path` معلن في `books` (`000020:41`)، `manuscripts` (`000021:67`)، `audios` (`000022:42`)، `videos` (`000023:55`)؛ وغائب عن `content_nodes`.

**الأدلة:**
1. `ownership.csv:21` — «4: books, manuscripts, audios, videos»؛ `used_in_code = نعم (35)`؛ المستهلك `Entity.php:112` (وهو accessor على `Entity` لا على `ContentNode`).
2. `Node/schema.md §1` — لا `cover_path`.
3. `Entity.php:31` — `ContentNode` لا يستخدم سمات `Entity`، فلا `getCoverUrlAttribute` موروث.
4. `Node/استبعادات.md` — لا استبعاد لـ`cover_path`.

`[استنتاج]` العقدة ليست وحدة عرض مستقلة، فلا غلاف لها؛ لكن الغياب **صامت** بلا نص. الأثر منخفض اليوم (35 استخداماً كلها على الكيانات)، ويرتفع عند بناء بطاقات عقد مستقلة.

---

## 6. `created_by` — غائب عن `ContentNode` · **إهمال** · أثر منخفض

`[حقيقة]` `created_by` معلن في `books` (`000020:48`)، `manuscripts` (`000021:77`)، `audios` (`000022:67`)، `videos` (`000023:75`)؛ وغائب عن `content_nodes`.

`[حقيقة]` `content_nodes` يملك `last_editor_id uuid FK → users.id` (`Node/schema.md:59`) — وهو **محرر** لا **منشئ**.

**الأدلة:**
1. `ownership.csv:26` — «4: books, manuscripts, audios, videos»؛ `used_in_code = نعم (3)`.
2. `Node/schema.md:59` — `last_editor_id` فقط، بلا `created_by`.
3. `Node/schema.md §1` — لا عمود إنشاء بشري؛ `created_at` طابع زمني فقط.
4. `Node/استبعادات.md` — لا قرار استبعاد.

`[استنتاج]` تتبّع المنشئ مفقود فعلاً؛ `last_editor_id` لا يعوّضه. الأثر منخفض اليوم (3 استخدامات) وعالٍ عند تدقيق الملكية. يبقى **إهمالاً** لأن لا نص يحسمه كقرار.

---

## 7. `views_count` — غائب عن `ContentNode` · **إهمال** · أثر منخفض

`[حقيقة]` `views_count` معلن في `books` (`000020:54`)، `manuscripts` (`000021:80`)، `audios` (`000022:69`)، `videos` (`000023:77`)؛ وغائب عن `content_nodes`.

**الأدلة:**
1. `ownership.csv:30` — «4: books, manuscripts, audios, videos»؛ `used_in_code = نعم (2)`؛ المستهلك `EntityCacheObserver.php:249`.
2. `Node/schema.md §1` — لا عدّادات عرض إطلاقاً.
3. `Entity/تركيب-مثالي.md:150-155` — عدّادات `Entity` معطّلة أصلاً (`views()`/`favourites()` محذوفة).
4. `Node/استبعادات.md` — لا استبعاد لـ`views_count`.

`[استنتاج]` العقدة تُقاس بالقراءة داخل كيانها لا بعدّاد مستقل؛ الأثر التشغيلي شبه صفر اليوم، لكنه يصبح متوسطاً عند تحليلات «أكثر المقاطع قراءة». **إهمال** لغياب النص.

---

## 8. ما لم يُحسب (3/6 و2/6) — للسياق فقط

`[حقيقة]` حقول مشتركة بين **3 من 5** جداول لا تدخل قاعدة 4/6: `subtitle`, `abstract`, `is_featured`, `copyright_status`, `license_type`, `code`, `language_id`, `book_id`, `audio_id` (توزيعها في `ownership.csv`). وحقول 2/6: `duration_ms`, `bitrate`, `format` (Audio+Video)؛ `pages_count` (Book+Manuscript)؛ `series_id` (Audio+Video).

`[ملاحظة]` هذه ازدواجات/ثلاثيات مجال طبيعية، وليست فجوات تكافؤ بالمعنى المطلوب. لا تُدمج مع postgre/zaidd/hassan لأن القياس على مخطط `postgre` النهائي فقط.

---

## 9. قيود وتعارضات

1. `[حقيقة]` الحساب **عمودي** (schema) لا `fillable`؛ لذا `status` في `family-matrix.csv` يظهر «غائب» في `ContentNode`، بينما `transcription_status` ليس صفاً في المصفوفة (ليس عضواً في `members-index`).
2. `[حقيقة]` `description` في `Book` عمود موجود لكنه خارج `$fillable` (`Book.php:25-36`)؛ الفجوة هنا مخططية لا تعبئوية.
3. `[تعارض]` `status` متنازع في `ownership.csv` (CHECK مختلفة: books=7، manuscripts=5، audios/videos=6)؛ وجوده في الأربعة لا يعني تطابق دلالته. لا يغيّر التصنيف.
4. `[تحقق]` الفحص الآلي على 147 حقلاً أكد أن المجموعة مغلقة عند **7** حقول بالضبط، وأن التصنيف 3 قرار + 4 إهمال.

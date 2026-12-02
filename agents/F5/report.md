# تقرير الوكيل F5 — خط الزمن والانحراف (Timeline Drift)

> **التاريخ:** 2026-12-01 · **الحالة:** مكتمل
> **الملفات المُنتَجة:** `docs/المصفوفة-العائلية/timeline-drift.csv` · هذا التقرير.
> **لم يُحذف أي ملف/مجلد، ولم يُعدَّل أي كشف أو كود أو مستودع.** المصادر للقراءة فقط: `README.md` · `members-index.csv` · `versions.json` للكشوف الأربعة + `كشف-Entity-المجرد` · `docs/تاريخية المشروع/commits-all.json` · `relations.csv` · `legacy-AudioSegment.md` · `legacy-VideoSegment.md`.

---

## 1) الأرقام

| البند | القيمة |
|---|---:|
| صفوف `timeline-drift.csv` | **100** (بلا رأس) |
| أعمدة | **8** (`capability,model,first_seen,first_commit,last_change,last_commit,status,evidence`) |
| قدرات مغطاة | **23** |
| نماذج | Book 23 · Manuscript 23 · Audio 23 · Video 23 · Entity 8 |
| خلايا فارغة | **0** |
| صفوف تحمل وسم `جيل1|` | 40 |
| صفوف تحمل وسم `جيل2|` | 18 |
| صفوف تحمل وسم `جيل1→2|` | 42 |

### 1.1 توزيع `status`

| الحالة | العدد | النسبة | المعنى |
|---|---:|---:|---|
| `متسق` | **43** | 43% | القدرة حاضرة من أول ظهور إلى الطرف بلا تغيّر في الشكل/المالك |
| `drift` | **31** | 31% | القدرة تغيّرت (نوع العلاقة، المالك، قيمة `$fillable`، أو عبور جيل) |
| `غائب` | **18** | 18% | القدرة غير موجودة في هذا النموذج ولا في تاريخه |
| `غير متاح` | **8** | 8% | القدرة موجودة في الكود لكن لا دليل مؤرَّخ كافٍ (routes/UI قبل 2026-10-04) |
| **المجموع** | **100** | 100% | — |

### 1.2 توزيع `drift` حسب القدرة

| القدرة | drift | القدرة | drift |
|---|---:|---|---:|
| `$fillable` | 4/4 | `versions` | 4/4 |
| `authors` | 4/4 | `factories` | 4/4 |
| `status` | 4/4 | `legacy` | 4/4 |
| `book_id` | 3/4 | `duration_ms` | 2/4 |
| `audio_id` | 1/4 | `slug` (Entity) | 1/1 |

`[حقيقة]` كل انحرافات `$fillable` و`versions` و`authors` و`factories` و`legacy` تشمل الأبناء الأربعة — أي أنها **ظاهرة عائلية لا شذوذاً فردياً**.

---

## 2) قواعد التأريخ (لم تُدمج الأجيال)

| الوسم | النطاق | أمثلة الفهارس |
|---|---|---|
| `جيل1|` | zaidd/hassan قبل أساس postgre (2025-12-26 → 2026-04-05) | `4434edff` · `1aa7fa5` · `4b9a8873` · `4ff4f851` · `1df7060` |
| `جيل1→2|` | قدرة بدأت في جيل1 واستمرت/تغيّرت بعد جسر 2026-09-30 | `ddf0011` (content_nodes) · `85f84fe` (حذف التراث) · `$fillable` عبر الجيلين |
| `جيل2|` | postgre وحده (2026-09-30 → 2026-11-30) | `91af14fa` · `310b7de` · `651b24e2` |

- تواريخ `postgre` (`91af14fa` 2026-10-13، `310b7de` 2026-11-29، `651b24e2` 2026-11-30) **لم تُدمج** مع تواريخ `zaidd/hassan`.
- عند غياب دليل جيل1 (routes/UI) كُتب `غير متاح` مع السبب، ولم يُخترع تاريخ.
- «آخر تغيير» يعني آخر تغيير في **القدرة** لا آخر تعديل في الملف؛ لذلك يبقى `2025-12-26` عند `$table` رغم تعديل الملفات لاحقاً.

---

## 3) التحقق الخمسة المطلوب

| الفحص | النتيجة في CSV | الدليل |
|---|---|---|
| `status` = **2026-10-13** | 4/4 (Book, Manuscript, Audio, Video) — `first_seen=2026-10-13` · `91af14fa` | `docs/كشف-Book/versions.json:721-790`؛ Audio/Video `answers.status_fillable_first` |
| `book_id`/`audio_id` = **2026-11-29** | `book_id`: Manuscript/Audio/Video = 2026-11-29؛ `audio_id`: Video = 2026-11-29 (الثلاثة الأخرى غائبة) | `310b7de`؛ `Manuscript/schema.md:146-160`؛ `Audio/schema.md:17,69`؛ `Video/schema.md:15,102,177-188` |
| `legacy` delete = **2026-10-13** | Book/Audio/Video `last_change=2026-10-13` · `85f84fe` | `legacy-AudioSegment.md:8,47`؛ `legacy-VideoSegment.md:16-17,53` |
| `content_nodes` = **2026-09-30** | 4/4 — `first_seen=last_change=2026-09-30` · `ddf0011` | `Entity.php:74-77`؛ `Book/relations.csv:6`؛ `Manuscript/relations.csv:4` |
| `duration_ms` = **2026-11-30** | Audio/Video = 2026-11-30 · `651b24e2`؛ Book/Manuscript غائب | `Audio/versions.json:23`؛ `Video/versions.json:25` |

**ملاحظة `legacy`:** حذف الأصناف الثلاثة (`BookChild`/`AudioSegment`/`VideoSegment`) في `85f84fe` 2026-10-13. أما `Manuscript` فتراثه علاقة إلى `ManuscriptChild/ManuscriptPage` أُزيلت في الجسر `42e03ae` 2026-09-30، وليس صنفاً محذوفاً في `85f84fe` — لذلك صفّه لا يحمل 2026-10-13، ولم يُزوَّر ليطابقها.

---

## 4) أهم 5 حالات

### 1. `$fillable` — انحراف كامل في الأبناء الأربعة
- **القيم:** Book 6→10 · Manuscript 10→51 · Audio 9→17 مدخلاً · Video 6→14.
- **الانحراف:** كل ابن يعيد إعلان القائمة فيُظلّل `Entity::$fillable` (‏`['title','slug']`)، فلا دمج. جيل2 أضاف `status` ثم `duration_ms`/أعمدة المخطوط الـ26.
- **الدليل:** `docs/كشف-Book/versions.json:721-790`؛ `Manuscript/versions.json:2272-2420`؛ `Audio/versions.json:11,805`؛ `Video/versions.json:10,733`؛ F1 `الحد-الفاصل.md §1.2`.

### 2. `status` — قدرة جيل2 خالصة
- **الظهور:** 2026-10-13 (`91af14fa`) في الأربعة دفعة واحدة، وغائبة عن **كل** نسخ جيل1.
- **الانحراف:** ليست وراثة ولا نقلة؛ إضافة postgre. وبقيت في `$fillable` رغم تغيّر نوع العمود في المخطط (enum→string+CHECK) في 2026-11-29/30.
- **الخطر:** أي كود يعتمد على `status` لا يعمل على خط zaidd/hassan.
- **الدليل:** `docs/كشف-Book/versions.json:758-790`؛ `Audio/schema.md:140`؛ `Video/versions.json:746`.

### 3. `duration_ms` — انحراف زمني في الوسائط فقط
- **الظهور:** 2026-11-30 (`651b24e2`) في Audio وVideo فقط؛ Book/Manuscript لا يملكان `duration` أصلاً.
- **الانحراف:** تحويل الدلالة من ثوانٍ (`duration`) إلى مللي ثانية (`duration_ms`) مع `get/setDurationAttribute`؛ أي عقد وسائط جديد لا يطابق جيل1.
- **الدليل:** `Audio/versions.json:23,805,821`؛ `Video/versions.json:25,733,746`.

### 4. `book_id`/`audio_id` — أعمدة يتيمة عبر الأجيال
- **`book_id`:** 2026-11-29 (`310b7de`) في Manuscript/Audio/Video؛ غير موجود في جيل1. في Manuscript فقط يدخل `$fillable` (2026-11-30)، وفي Audio/Video عمود بلا علاقة ولا كاتب.
- **`audio_id`:** 2026-11-29 (`310b7de`) في Video فقط، `nullable` + `nullOnDelete`، بلا `audio()` ولا `$fillable`.
- **الخطر:** فجوة تكافؤ موثّقة (F3/F4)؛ لا تُضاف علاقات اختراعاً.
- **الدليل:** `Manuscript/schema.md:146-160`؛ `Audio/schema.md:17,69,182-198`؛ `Video/schema.md:15,102,177-188`.

### 5. `legacy` — انقراض نماذج المقاطع
- **المسار:** `BookChild` (2025-12-29 `1df7060`) و`AudioSegment`/`VideoSegment` (2026-01-07 `3ccc288`) → محوّلات `ContentNode` (2026-09-30) → حذف نهائي 2026-10-13 (`85f84fe`).
- **البديل:** `ContentNode` عبر `Entity::nodes()`، لا أعمدة في الأصول.
- **الخطر:** كود ميت (Dusk/مكوّن Vue/فهرس Mongo) يشير إلى أصناف غير موجودة؛ ولا يجوز دمج أعضائها في `Audio`/`Video`/`Book`.
- **الدليل:** `legacy-AudioSegment.md:8,47,110-130`؛ `legacy-VideoSegment.md:16-17,53,230-260`؛ `Book/relations.csv` سطر `children (BookChild)`.

---

## 5) ما لم يُحسب ولماذا

1. **`casts`** سُجّل `غائب` في الخمسة: لا `$casts` في `Book/Manuscript/Audio/Video/Entity.php` ولا في أي `versions.json`؛ `members-index.csv:9` يذكره بلا دليل كود. لم يُنسب تاريخ وهمي.
2. **`policies`** سُجّل `غائب`: `app/Policies` يحوي `EntityPolicy.php` فقط (سياسة عامة)، ولا سياسة لكل موديل.
3. **`routes`/`UI`** سُجّلا `غير متاح` للأول: تاريخ ما قبل أساس postgre (2026-10-04) غير متاح في هذه البيئة (لا مستودعا zaidd/hassan محلياً)؛ سُجّل آخر تغيير جيل2 فقط.
4. **`timestamps`** ضمني ($timestamps غير معلن) — اعتُمد وجود `created_at/updated_at` في `$fillable` كدليل، لا إعلان غير موجود.
5. **`Entity`** أُضيف بـ8 صفوف فقط (الوراثة، `$table`، `$fillable`، `slug`، UUID، SoftDeletes، timestamps، casts) لأنها القدرات ذات المعنى على الأب؛ وبها اكتمل العدد 100.

---

## 6) حدود الثقة

- كل صف يحمل `path` أو `versions.json:order` أو اسم commit؛ لا ادعاء بلا دليل.
- تواريخ `commits-all.json` استُخدمت للتحقق من الأجيال فقط (419 commit)، لا لاشتقاق تاريخ قدرة لم يُذكر في الكشف.
- «غير متاح» ليس غياباً؛ هو **امتناع عن الاختراع** عند غياب الدليل المؤرَّخ.

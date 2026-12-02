# تقرير الوكيل A7 — تركيب النسخة المثالية لـ`App\Models\Audio`

> **النطاق:** تركيب `Audio-المثالي.php` من اتحاد ما يعلنه `Audio` نفسه، بعد استبعاد موروث `Entity`، مخالفات دستور A7، مفاتيح `fillable` بلا عمود، منطق الأشقاء، حقول `ContentNode`، وكل عضو `AudioSegment`.
> **المصادر:** `constitution.md`؛ `versions.json`؛ 11 blob في `النسخ/`؛ `schema.md`؛ `inherited.md`؛ `relations.csv`؛ تقارير A1–A4؛ والوثيقة الحاكمة `.agent/database/entity_database_content_blueprint_corrections.md` (ADR-007/011، مخطط `audios`، `content_nodes`).
> **الالتزام:** لم يُعدَّل أي مستودع أو ملف كود تشغيلي؛ كل المخرجات تحت `docs/كشف-Audio/`.
> **تاريخ الإعداد:** 2026-11-30.

---

## 0. النتيجة في سطر

الأساس = **V11 `ee61bd976df9`** (commit `651b24e2`، 2026-11-30T00:28:39+03:00) بدرجة **weighted = 39** و**raw = 20**. الأعضاء الصالحة = **20** (13 مفتاح مخطط + 6 دوال + docblock)، المستبعدة = **7** أعضاء فريدة (+2 تكرار +1 سطر توثيق). **المضاف = 0** لأن الأساس يعلن كل الأعضاء الصالحة. `php -l` **نجح**، والفحوص الأحد عشر **كلها ✅**، مع تسجيل صريح لما لا يمكن التحقق منه تشغيلياً (`videos()`).

---

## 1. المنهج

1. استُخرجت كل الأعضاء المعلنة في 11 blob: المفاتيح الـ15 الفريدة، الدوال الـ10، السمة `HybridRelations`، docblock، `$table`.
2. طُبّق الاستبعاد بترتيب: **الدستور ← مخطط `audios` (49 عموداً) ← الوراثة ← التكرار ← الأحدث**.
3. حُسبت `completeness_raw` و`completeness_weighted` (relation=3, function=2, schema_key=2, const=1, doc=1) على الأعضاء الصالحة فقط.
4. الأساس = الأعلى وزناً؛ لا تعادل (39 مقابل 33 للتالي). ثم أُضيفت الأعضاء الصالحة المفقودة (0).
5. كُتب الملف المثالي من جسم V11 بعد حذف المفاتيح غير الصالحة والتكرار والسمة/العلاقات المستبعدة، وتنقية docblock من خاصية `file_size` الوهمية.
6. كل عضوًا في المصفوفة له صف في `members-matrix.csv` (27 صفاً: 20 صالح + 7 مستبعد)، وكل مستبعد له صف في `استبعادات.md` (10 صفوف: 7 أعضاء + 2 تكرار + 1 doc).

---

## 2. جدول النسخ والدرجات (11)

| # | blob | مفاتيح صالحة | دوال صالحة | doc | raw | weighted |
|---:|---|---:|---:|---:|---:|---:|
| 1 | `aaec6e9b2398` | 7 | 4 | 0 | 11 | 22 |
| 2 | `37a458baa1b9` | 10 | 4 | 0 | 14 | 28 |
| 3 | `fef5df781a7d` | 10 | 4 | 0 | 14 | 28 |
| 4 | `812d047e4c8a` | 10 | 4 | 0 | 14 | 28 |
| 5 | `1c554d21a8fd` | 10 | 4 | 0 | 14 | 28 |
| 6 | `8cd5e0a5144e` | 10 | 4 | 1 | 15 | 29 |
| 7 | `237a73559c70` | 11 | 4 | 1 | 16 | 31 |
| 8 | `7507d923eacd` | 11 | 4 | 1 | 16 | 31 |
| 9 | `843e11bcdbae` | 11 | 4 | 1 | 16 | 31 |
| 10 | `5d0538a951c0` | 12 | 4 | 1 | 17 | 33 |
| 11 | **`ee61bd976df9`** | **13** | **6** | **1** | **20** | **39** |

> العلاقات الصالحة = 0 في كل النسخ: `versions`/`authors` انتقلتا إلى السمة، و`children`/`segments` إلى `AudioSegment` المنقرض.

---

## 3. الملف النهائي

- المسار: `docs/كشف-Audio/Audio-المثالي.php`
- الأسطر: **81**
- `sha256`: **`741652077b281dd4e0ce3fb787dad2d69459cf899c8fc73b9a2e043608de2a63`**
- `$fillable`: **13 مفتاحاً فريداً** — `title, code, slug, status, duration_ms, bitrate, sample_rate, format, description, cover_path, file_path, created_at, updated_at`
- الدوال: **6** — `getDurationAttribute`, `setDurationAttribute`, `getDurationInMinutesAttribute`, `getDurationFormattedAttribute`, `getBitrateFormattedAttribute`, `getSampleRateFormattedAttribute`
- لا سمات محلية، لا علاقات، لا `casts`/`hidden`/`appends`/`constants`/`scopes`/`booted`.

---

## 4. أهم 3 تعارضات وحسمها

1. **`duration`/`file_size` بلا عمود** — طُبّقت قاعدة 3 فاستُبعدا من `$fillable`. أثر: `MediaManagerService` الذي يمرّر `duration` (`app/Services/MediaManagerService.php:120-121`) سيفقد التعبئة الجماعية للمدة وتبقى `duration_ms = 0`؛ البديل `duration_ms` أو تعديل الخدمة/alias خارج نطاق A7. أما `file_size` فإبقاؤه كان خطأ SQL كامناً؛ العمود `file_size_bytes` بلا mutator.
2. **`videos()` غائبة 0/11 مع وجود `videos.audio_id`** — لم تُخترع ولم تُضف. العمود `uuid nullable` + `nullOnDelete` (`000023:65`) وفهرس `:87`، بلا `Audio::videos()` وبلا `Video::audio()` وبلا كاتب. تبقى فجوة موثّقة.
3. **`children`/`segments` و`versions`/`authors`** — الأولى إلى `AudioSegment` المنقرض (قاعدة 6) فلم تُعد، والثانية نُقلت إلى `HasPolymorphicRelations` بعد 28 دقيقة فلم تُكرّر. `HybridRelations` استُبعدت لأن سببها (Mongo/AudioSegment) انتهى.

---

## 5. الفحوص الأحد عشر

| # | الفحص | النتيجة |
|---:|---|---|
| 1 | `Audio extends Entity` بلا وراثة ثانية | ✅ |
| 2 | `$table = 'audios'` فقط | ✅ |
| 3 | كل مفاتيح fillable لها عمود (49) | ✅ 13/13 |
| 4 | لا تكرار في fillable | ✅ |
| 5 | لا `duration`/`file_size` بلا عمود | ✅ |
| 6 | لا عضو موروث من Entity منسوخ | ✅ |
| 7 | لا عضو من AudioSegment | ✅ |
| 8 | لا `videos()`/`Video::audio()` | ✅ (غياب مثبت نصياً) |
| 9 | لا حقول ContentNode مضافة | ✅ |
| 10 | كل الدوال الصالحة (6) موجودة | ✅ |
| 11 | `php -l` + لا سمات/ثوابت/casts محلية | ✅ |

**تعذّر التحقق تشغيلياً:** سلوك `videos.audio_id` عند حذف/forceDelete Audio (لا علاقة معلنة ولا اختبار يغطيه — A4 §4.3)؛ وجود الأعمدة في قاعدة حيّة (تحقق من المهاجرة فقط)؛ وسلوك التعبئة الجماعية بعد حذف `duration` (استنتاج من Eloquent بلا تشغيل).

---

## 6. المخرجات

| الملف | الوصف |
|---|---|
| `Audio-المثالي.php` | النموذج المقترح (81 سطراً) |
| `تركيب-مثالي.md` | الأساس، الدرجات، جدول مصادر كل عضو، التعارضات، الفحوص، الفجوات |
| `members-matrix.csv` | 27 صفاً × 11 نسخة + الحالة والسبب |
| `completeness.json` | درجات النسخ الـ11 والأساس والاستبعادات |
| `استبعادات.md` | 10 صفوف صريحة (7 أعضاء + 2 تكرار + 1 doc) |
| `agents/A7/report.md` | هذا التقرير |

## 7. الحدود

- لم يُعدَّل أي نموذج/مهاجرة/خدمة؛ الملف المثالي اقتراح توثيقي فقط.
- لم يُحلّل أي شقيق (`Video`/`Book`) ككشف؛ ذُكر `Video.audio_id` كعمود مخطط فقط.
- لم يُخترع عضو، ولم يُدمج أي عضو `AudioSegment`، ولم يُبقَ مفتاح `fillable` بلا عمود.

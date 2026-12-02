# تقرير الوكيل F4 — مصفوفة العائلة وفجوات التكافؤ

> **التاريخ:** 2026-12-01 · **الحالة:** مكتمل
> **الملفات المُنتَجة:** `docs/المصفوفة-العائلية/family-matrix.csv` · `docs/المصفوفة-العائلية/parity-gaps.md` · هذا التقرير.
> **لم يُعدَّل أي ملف قائم** (لا كشوف، لا كود، لا `members-index.csv`).

---

## 1. الأرقام

| البند | العدد |
|---|---:|
| صفوف `members-index.csv` (النسخة المصحّحة) | **137** |
| أعضاء `Entity` إضافيون (13 دالة مساعدة غير مفهرسة) | **13** |
| **صفوف `family-matrix.csv`** | **150** |
| **الخلايا** (150 × 5 أعمدة نماذج) | **750** |
| خلايا فارغة | **0** |
| صفوف بلا `source` | **0** |
| صفوف مجهولة | **0** |

`[حقيقة]` الصفوف الـ13 المضافة هي دوال `HasPolymorphicRelations` الظاهرة في `Entity` وغير الممثّلة في الفهرس: `getSupportedEntityTypes`, `getPolymorphicEntities`, `getEntitiesFromTags`, `getEntitiesFromCollections`, `getEntitiesFromSeries`, `attachToEntity`, `detachFromEntity`, `isAttachedTo`, `getPivotDataForEntity`, `attachTagsByName`, `attachCategoriesByName`, `copyTagsFrom`, `getCommonTagsWith` (`HasPolymorphicRelations.php:111-328`؛ `inheritance.csv:35-47`).

`[ملاحظة]` `booted`/`saving`/`deleting` و`scopeActive`/`scopeRecent`/`scopePopular` ليست صفوفاً مستقلة لأن الفهرس يمثّلها في صفّي `hooks` و`scopes`؛ أُعطيت قيمها الصحيحة (Entity `معلن`، الأبناء `موروث`) في هذين الصفين.

---

## 2. توزيع القيم

### 2.1 الإجمالي (750 خلية)

| القيمة | العدد | النسبة |
|---|---:|---:|
| `معلن` | **182** | 24.3% |
| `موروث` | **181** | 24.1% |
| `مظلَّل` | **10** | 1.3% |
| `منقول` | **0** | 0.0% |
| `غائب` | **376** | 50.1% |
| `غير متاح` | **1** | 0.1% |
| **المجموع** | **750** | 100% |

### 2.2 لكل عمود

| النموذج | معلن | موروث | مظلَّل | غائب | غير متاح |
|---|---:|---:|---:|---:|---:|
| `Entity` | 52 | 0 | 0 | 98 | 0 |
| `Book` | 15 | 44 | 4 | 87 | 0 |
| `Manuscript` | 72 | 45 | 2 | 30 | 1 |
| `Audio` | 24 | 46 | 2 | 78 | 0 |
| `Video` | 19 | 46 | 2 | 83 | 0 |

### 2.3 `مظلَّل` — تدقيق المطابقة

`[حقيقة]` الخلايا العشر المظلَّلة كلها من `inheritance.csv`، ولا تظليل خارجها:

| الصف | النموذج | مصدر التظليل |
|---|---|---|
| `$fillable` | Book, Manuscript, Audio, Video | `inheritance.csv:2,52,…` |
| `HasFactory` | Book | `inheritance.csv:18` |
| `use HasFactory (+ import` (صف مكرر تطبيعي) | Book | `inheritance.csv:18` |
| `docblock` | Book, Manuscript, Audio, Video | `inheritance.csv:51` + صفوف docblock |

`[استنتاج]` نسبة التظليل الفعلية 5/150 صفاً مظلَّلة على الأقل في خلية واحدة = 3.3%، وتطابق نسبة F1 (6/196 وظيفياً + توثيقي).

### 2.4 `منقول` = 0 — لماذا

`[حقيقة]` لا يوجد في `members-index.csv` أي عضو يطابق حقول `content_nodes` المنقولة: `folio_number`, `folio_side`, `page_number`, `transcription_status` (`000030:40-43,57`). الموجود `pages`/`pages_count`/`folios_count` هي أعمدة `manuscripts` (`Manuscript/schema.md:60-62`)، لا حقول عقد محتوى.

`[حقيقة]` `Entity::nodes()`/`contents()` علاقات موروثة إلى `ContentNode`، لا نقل حقول؛ لذلك بقيت `موروث` ولم تُصنَّف `منقول`.

### 2.5 `غير متاح` = 1 — لماذا

`[تعارض]` خلية واحدة فقط: `versions` / `Manuscript`.
- `inheritance.csv:73` يصنّفها **`موروث`** ويكتب «Manuscript.php بلا تعريف محلي».
- `Manuscript.php:231-235` **يعلنها محلياً** (`hasMany` + `where(versionable_type, self::class)`).
- `الحد-الفاصل.md §1` يعدّها **`مظلَّل`** صراحةً.
- `Manuscript/relations.csv:6` و`Manuscript/استبعادات.md §1.13` يؤكدان التعريف المحلي.

`[توصية]` لم تُحسم بالترجيح: سُجّلت `غير متاح` مع السبب في `source`، وتُرفع للمشرف (البند 5.1 أدناه). لو حُسمت لصالح الكود تصبح `مظلَّل`، ولو حُسمت لصالح `inheritance.csv` تصبح `موروث`.

---

## 3. طريقة البناء (قابلية التتبع)

1. كل صف يحمل رقم سطره في `members-index.csv` داخل `source`.
2. أعضاء `Entity` يأخذون تصنيف الأبناء من `inheritance.csv` حرفياً (لا إعادة اشتقاق).
3. الأعضاء الخاصة بشقيق واحد: الشقيق `معلن`، والبقية `غائب` مع سبب «خاص بـX» في `source`.
4. الأعضاء الغائبة كلياً: `غائب` مع دليل الغياب (كشف الصنف/`grep`).
5. `مظلَّل` لا تُستخدم إلا حيث يقول `inheritance.csv`؛ لا تظليل مستنبط.
6. `$table` في `Entity` = `غائب` (Entity لا يعلن `$table`) — مطابقةً لتوجيه المشرف و`F1 §5.1`، مع `معلن` في الأبناء الأربعة.

---

## 4. الفجوات 3/4

`[حقيقة]` **8 فجوات**: **2 بقرار** و**6 بإهمال**. التفصيل والأدلة في `parity-gaps.md`.

| الترتيب | القدرة | الغائب | التصنيف |
|---:|---|---|---|
| 1 | `code` | Book | إهمال |
| 2 | `language_id` | Book | قرار |
| 3 | `abstract` | Manuscript | إهمال |
| 4 | `is_featured` | Manuscript | إهمال |
| 5 | `subtitle` | Manuscript | إهمال |
| 6 | `copyright_status` | Manuscript | إهمال |
| 7 | `license_type` | Manuscript | إهمال |
| 8 | `book_id` | Book | قرار |

`[استنتاج]` النمط: **Book** يغيب عنه ما يتعلق بالهوية/اللغة (لأنه الأب وله ISBN/لغتان)، و**Manuscript** يغيب عنه ما يتعلق بطبقة النشر والحوكمة (لأنه لم يُلحق بدفعة `310b7de`). الأولى قراران موثّقان، والثانية ستة إهمالات بلا تفسير.

---

## 5. تعارضات مرفوعة للمشرف (لا تُحسم بالترجيح)

| # | الموقع | التعارض | الدليلان | الاختيار في المصفوفة |
|---:|---|---|---|---|
| 5.1 | `versions`/Manuscript | `inheritance.csv:73` = موروث · `Manuscript.php:231-235` = تعريف محلي · `الحد-الفاصل §1` = مظلَّل | `inheritance.csv:73` مقابل `Manuscript.php:231` | `غير متاح` |
| 5.2 | `$table` | الفهرس القديم ضمّ Entity؛ Entity لا يعلن `$table` | `Entity.php` (بلا `$table`) · `Book.php:23` | `Entity=غائب`، الأبناء `معلن` (وفق تصحيح المشرف) |
| 5.3 | `$casts` / `$hidden` | الفهرس: Book;Manuscript · الكشوف/الكود: 0/4 | `Book/members-matrix` probed_absent · `Manuscript/members-matrix` v15 = غائب · `grep $casts/$hidden` = 0 | `غائب` للخمسة |
| 5.4 | `constants` | الفهرس: Book;Manuscript · الكشوف: لا const | `Book/members-matrix` «grep const = 0» · `Manuscript` v15 constant=غائب | `غائب` للخمسة |
| 5.5 | `traits` | الفهرس: Manuscript · الكشف: لا سمات محلية | `Manuscript/members-matrix` v15 traits=غائب · `grep '    use ' Manuscript.php` = 0 | `غائب` للخمسة |
| 5.6 | `author` | الفهرس: Book;Manuscript · Manuscript لا يعلنه | `Manuscript/members-matrix` v15 = غائب · `Manuscript.php:28-81` | Book `معلن`، Manuscript `غائب` |
| 5.7 | `century_label` / `madhab` | الفهرس: Manuscript · لا مفتاح ولا عمود | `Manuscript/members-matrix` v15 = غائب · `Manuscript/استبعادات.md §1.7-8` | `غائب` للخمسة |
| 5.8 | `book` / `language` / `publisher` | الفهرس: Manuscript · لا دوال | `Manuscript/relations.csv:2,13,14` | `غائب` للخمسة |
| 5.9 | `segments` | الفهرس: Audio · أُزيلت | `Audio/members-matrix` «مستبعد — منقرض» · `relations.csv` (a70f1bf) | `غائب` للخمسة |
| 5.10 | `HybridRelations` | الفهرس: Audio;Video · حُذفت | `Audio` (843e11bc) · `Video` (18a964ad) · `Book` (854a31) | `غائب` للخمسة |
| 5.11 | `authors`/`versions`/`nodes`/`children` | الفهرس يسجّل إعلاناً محلياً في الأبناء؛ `inheritance.csv` يقول موروث | `inheritance.csv:23-24,…` · `F1 §5.3` | `موروث` (عدا 5.1) |
| 5.12 | `$fillable` | الفهرس القديم: Book;Entity · الأربعة يعيدون الإعلان | `Book.php:25-36` · `Manuscript.php:28-81` · `Audio.php:29-47` · `Video.php:22-37` | `Entity=معلن`، الأربعة `مظلَّل` |

`[ملاحظة]` 5.3–5.10 ليست أخطاء في `members-index.csv` المصحّح بالضرورة: الفهرس يوثّق «ظهور العضو في أي نسخة تاريخية»، بينما الكشوف تصف الحالة النهائية. الفرق زمني لا منطقي، لكن المصفوفة تصف الحاضر.

---

## 6. الخلاصة

- **150 صفاً × 5 = 750 خلية**، بلا فراغ وبلا صف مجهول.
- التوزيع: معلن 182 · موروث 181 · مظلَّل 10 · منقول 0 · غائب 376 · غير متاح 1.
- **8 فجوات 3/4**: قراران (`language_id`, `book_id`) وستة إهمالات (`code`, `abstract`, `is_featured`, `subtitle`, `copyright_status`, `license_type`).
- أخطر فجوة عملية: **`code` غائب عن Book** (مستهلك في الثلاثة، بلا قرار استبعاد).
- أخطر فجوة دلالية: **`language_id`** — لكنها قرار موثّق (لغتان للكتاب).
- تعارض واحد يحتاج حكماً بشرياً: **`versions()` في Manuscript** (5.1).

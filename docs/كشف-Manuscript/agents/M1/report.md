# تقرير M1 — كشف `app/Models/Manuscript.php`

> النطاق الحصري: ملف واحد فقط داخل المستودعات الثلاثة. لم تُفتح نماذج `Book`/`Audio`/`Video`/`ContentNode` ولم تُحلَّل. كل الأرقام مستخرجة من Git مباشرة.

## 0. الخلاصة التنفيذية

| البند | القيمة |
|---|---|
| المراجع (refs) | **36** = zaidd 14 + hassan 14 + postgre 8 |
| المراجع التي تحتوي الملف | **36/36** (كل ref يresolve إلى blob للملف) |
| إجمالي أسطر كائنات Git للمسار | 66 (zaidd) + 66 (hassan) + 15 (postgre) |
| blobs فريدة بعد عزل `blob` وإزالة التكرار بالـhash | **15** |
| blobs تملك رأس ref حالي | 8 |
| blobs تاريخية فقط (لا رأس يشير إليها) | 7 |
| أقدم نسخة | `43f8a210…` — 2025-12-26T18:01:47+03:00 — `4434edf` |
| أحدث نسخة | `a60246e7…` — 2026-11-30T00:28:39+03:00 — `651b24e` |
| `class Manuscript extends Entity` | **15/15** |
| `HasFactory` أو أي trait داخل الملف | **لا يوجد في أي نسخة** |
| `book_id` | يظهر فقط في `a60246e7` (سطر 35) |
| `book()` | **لم يظهر في أي نسخة** |
| مسار بديل/إعادة تسمية للملف | **لا يوجد**؛ المسار الوحيد `app/Models/Manuscript.php` |

## 1. المنهج والأدلة

المستودعات bare للقراءة فقط:

- `/tmp/opencode/manuscript-scope/zaidd.git`
- `/tmp/opencode/manuscript-scope/hassan.git`
- `/tmp/opencode/manuscript-scope/postgre.git`

الأوامر المستخدمة حرفياً:

```bash
git -C <repo>.git for-each-ref --format='%(refname)'
git -C <repo>.git rev-list --all --objects -- app/Models/Manuscript.php
git -C <repo>.git cat-file -t <object>
git -C <repo>.git log --all --date=iso-strict --pretty=format:'%H|%ad|%an|%ae|%s' \
  --raw --no-abbrev -- app/Models/Manuscript.php
git -C <repo>.git rev-list <ref> --objects -- app/Models/Manuscript.php
```

عزل blobs: أُخذ كل object من `rev-list --all --objects`، ثم `cat-file -t`؛ الناتج 13 blob في zaidd، و13 في hassan (المجموعة نفسها)، و3 في postgre. الاتحاد = 13 + 2 = **15** لأن `55d5692190f7b9feafc01ce4cc344ddf44d289df` مشترك بين الثلاثة.

### دليل أن كل المراجع تحتوي الملف

- `git rev-parse <ref>:app/Models/Manuscript.php` نجح لـ36/36 مرجعاً، وأنتج 8 blobs مختلفة عند الرؤوس.
- أمثلة: `zaidd refs/heads/master` → `f2cb5baa…`؛ `hassan refs/heads/EntityPostgre` → `55d56921…`؛ `postgre refs/heads/EntityAdapter` → `a60246e7…`.
- `refs.json` يطابق Git في أزواج (ref, commit, blob) لكل المراجع الـ36، ومنها 4 وسوم `v1.0.0…v1.0.3` كلها تشير إلى `41f87d3e…`.

## 2. جدول النسخ الخمس عشرة

| # | blob | أول ظهور (commit) | التاريخ | LOC | bytes | fillable | children | versions | authors | book_id | refs |
|---|---|---|---|---|---|---|---|---|---|---|---|
| 1 | `43f8a210` | `4434edf` Initial commit | 2025-12-26T18:01:47+03:00 | 52 | 1236 | 10 | – | – | – | – | 28 |
| 2 | `41f87d3e` | `d311744` | 2025-12-26T21:03:27+03:00 | 53 | 1286 | 13 | – | – | – | – | 28 |
| 3 | `e47938a3` | `33a791e` | 2025-12-28T19:50:36+03:00 | 78 | 1736 | 13 | – | morphMany | morphToMany | – | 20 |
| 4 | `7b549ef5` | `4b9a887` | 2025-12-28T20:18:46+03:00 | 64 | 1360 | 13 | – | – | – | – | 20 |
| 5 | `a8be4fd9` | `c8c2b38` | 2026-01-03T21:44:06+03:00 | 72 | 1566 | 13 | ManuscriptChild | – | – | – | 18 |
| 6 | `34bd12ff` | `e137d64` | 2026-01-11T23:57:41+03:00 | 72 | 1565 | 13 | ManuscriptPage | – | – | – | 16 |
| 7 | `fef44339` | `6d387f5` | 2026-01-12T17:02:26+03:00 | 91 | 2185 | 13 | ManuscriptPage | – | – | – | 16 |
| 8 | `638e8097` | `4ff4f85` | 2026-01-13T18:01:42+03:00 | 104 | 2464 | 26 | ManuscriptPage | – | – | – | 16 |
| 9 | `adf45188` | `0ed98ba` | 2026-01-13T22:35:35+03:00 | 113 | 2710 | 26 | ManuscriptPage | hasMany | – | – | 16 |
| 10 | `c8122542` | `5815a9c` | 2026-02-17T22:38:28+03:00 | 116 | 2865 | 29 | ManuscriptPage | hasMany | – | – | 6 |
| 11 | `f2cb5baa` | `609edf7` | 2026-04-05T00:52:28+03:00 | 113 | 2885 | 25 | ManuscriptPage | hasMany | – | – | 6 |
| 12 | `42e03ae9` | `ddf0011` | 2026-09-30T01:33:02+03:00 | 106 | 2681 | 25 | – | hasMany | – | – | 2 |
| 13 | `55d56921` | `e5965a3` | 2026-10-02T02:24:47+03:00 | 106 | 2690 | 25 | – | hasMany | – | – | 10 |
| 14 | `eb9af4f1` | `91af14f` | 2026-10-13T01:42:40+03:00 | 107 | 2708 | 26 | – | hasMany | – | – | 5 |
| 15 | `a60246e7` | `651b24e` | 2026-11-30T00:28:39+03:00 | 236 | 6140 | 51 | – | hasMany | – | نعم | 1 |

كل السطور أعلاه مولدة من Git؛ الأعمدة `LOC/bytes/sha256` موجودة كاملة في `versions.json` و`evolution.csv`. أول 13 blob موجودة في zaidd وhassan معاً؛ `eb9af4f1` و`a60246e7` في postgre فقط؛ `55d56921` في الثلاثة.

### دليل العدد 15

- zaidd: 13 blob.
- hassan: 13 blob، والمجموعة مطابقة حرفياً لـzaidd.
- postgre: 3 blob، منها `55d56921` مشترك مع zaidd/hassan.
- 13 + (3 − 1) = **15**؛ لا توجد blobs أخرى في أي ref (تحقق `for-each-ref` × `rev-list`).

## 3. الإجابات المسنودة بالدليل

### 3.1 هل `class Manuscript extends Entity` في كل النسخ؟

**نعم، 15/15.** لا توجد نسخة لا ترث `Entity`، ولا تغيّر اسم الأب.

- `43f8a210…`:5 → `class Manuscript extends Entity`
- `adf45188…`:24 → `class Manuscript extends Entity`
- `a60246e7…`:24 → `class Manuscript extends Entity`

كذلك `protected $table = 'manuscripts';` في كل النسخ (سطر 7 في الخمس الأولى، وسطر 26 في العشر اللاحقة).

### 3.2 `children()` — متى ظهر واختفى؟

الظهور الأول باسم `ManuscriptChild`، ثم تحوّل إلى `ManuscriptPage`، ثم حُذف:

- **2026-01-03** `a8be4fd9` (`c8c2b38`): ظهور `children()` →
  `hasMany(ManuscriptChild::class, 'manuscript_id', 'id')` — الأسطر 68–71.
- **2026-01-11** `34bd12ff` (`e137d64`): تحوّل الهدف إلى `ManuscriptPage::class` — الأسطر 68–71 (diff: سطر واحد مستبدل).
- **2026-09-30** `42e03ae9` (`ddf0011`): **اختفى نهائياً**؛ diff `f2cb5baa → 42e03ae9` = 0 مضاف / 7 محذوف، والبحث `function children` في `42e03ae9` و`55d56921` و`a60246e7` = 0.

إذن `children()` بمعنى `ManuscriptPage` عاش من 2026-01-11 إلى 2026-04-05 (آخر blob يحويه `f2cb5baa`)، وحُذف في 2026-09-30.

### 3.3 `versions()` — متى ظهر/اختفى/عاد؟

- **2025-12-28 19:50** `e47938a3` (`33a791e`): ظهور `versions()` →
  `morphMany(Version::class, 'versionable')` — الأسطر 28–31.
- **2025-12-28 20:18** `7b549ef5` (`4b9a887`): حُذف من الملف مع `authors()` (14 سطراً محذوفاً، 0 مضاف)؛ رسالة الـcommit: نقل العلاقات إلى `HasPolymorphicRelations`.
- **2026-01-13 22:35** `adf45188` (`0ed98ba`): عاد بصيغة مختلفة →
  `hasMany(Version::class, 'versionable_id', 'id')->where('versionable_type', self::class)` — الأسطر 108–112.
- بقي بهذه الصيغة حتى `a60246e7` (الأسطر 231–235).

### 3.4 `authors()` — متى ظهر/اختفى؟

- **2025-12-28 19:50** `e47938a3` (`33a791e`): ظهور `authors()` →
  `morphToMany(Author::class, 'authorable')` — الأسطر 36–39.
- **2025-12-28 20:18** `7b549ef5` (`4b9a887`): اختفى، ولم يعد في أي نسخة لاحقة.
- الدليل الإضافي: `authors` موجود في blob واحد فقط من الـ15 (`e47938a3`)، بينما `author` (حقل fillable) بقي حتى `c8122542` ثم عُلّق/حُذف في `f2cb5baa` (السطر 42: `// 'author', // Removed: migrated to authorables polymorphic relation`).

### 3.5 `$fillable` — التغيّرات الجذرية

| المرحلة | blob | العدد | التغيير |
|---|---|---|---|
| الأساس | `43f8a210` | 10 | `title, slug, author, century, language, pages, publisher, location, created_at, updated_at` |
| توسّع ملفات | `41f87d3e` | 13 | +`description, cover_path, file_path` |
| **توسّع جذري 1** | `638e8097` | **26** | +13 حقلاً وصفياً: `original_title, code, catalog_number, madhab, scribe, copy_date, parts, script_type, dimensions, lines_per_page, inscriptions, notes, century_label` |
| إعادة تسمية | `c8122542` | 29 | `century→manuscript_century`، `century_label→manuscript_century_label`، +`manuscript_start, manuscript_end, is_autograph` |
| تنظيف | `f2cb5baa` | 25 | −`madhab, author, language, publisher` |
| حالة | `eb9af4f1` | 26 | +`status` |
| **توسّع جذري 2** | `a60246e7` | **51** | مخطط جديد كامل + `book_id` + أسماء توافقية |

الأدلة: `638e8097` diff عن `fef44339` = 13 مضاف/0 محذوف؛ `a60246e7` diff عن `eb9af4f1` = 138 مضاف/9 محذوف؛ وقائمة `a60246e7` الكاملة في `versions.json`.

### 3.6 accessors التوافقية (`manuscript_century`, `pages`, `dimensions`, `location`, `manuscript_start/end`)

هنا يجب الفصل بين **أسماء الحقول في `$fillable`** و**توابع accessor/mutator الفعلية**:

- حقول `manuscript_century`, `manuscript_century_label`, `manuscript_start`, `manuscript_end` ظهرت كـfillable في `c8122542` (2026-02-17) — الأسطر 44–47.
- `pages` موجود منذ `43f8a210`، و`dimensions` منذ `638e8097`، و`location` منذ `43f8a210`.
- لكن **التوابع التوافقية الفعلية** (14 تابعاً: get/set لـ`manuscript_century`, `manuscript_century_label`, `pages`, `dimensions`, `location`, `manuscript_start`, `manuscript_end`) ظهرت لأول مرة في `a60246e7` فقط (2026-11-30) — الأسطر 86–185.
- في `a60246e7`: `manuscript_century` يقرأ/يكتب `century`، و`pages` يقرأ/يكتب `pages_count`، و`dimensions` يفكك `width_cm`/`height_cm`، و`location` يقرأ/يكتب `repository`، و`manuscript_start/end` يقرأ/يكتب `incipit/explicit`.

### 3.7 هل ظهر `book()` أو `book_id` داخل الملف؟

- `book_id`: **نعم، مرة واحدة فقط** في `a60246e7` السطر 35 داخل `$fillable`. لا وجود له في أي blob آخر.
- `book()`: **لا**. `grep -n "function book"` على 15 ملفاً = 0 نتائج.
- `Book` كاسم/مرجع: لا يظهر داخل الملف إطلاقاً؛ البحث عن `book` (case-insensitive) أعطى نتيجة واحدة فقط هي `'book_id'` في `a60246e7:35`.

هذا لا ينفي وجود `Book::manuscripts()` خارج الملف؛ ذلك نطاق M4 ولم يُحلَّل هنا.

### 3.8 هل يوجد `use HasFactory` أو أي trait؟

**لا في أي نسخة من الـ15.**

- لا يوجد أي سطر `use X;` داخل جسم الصنف.
- `HasFactory` = 0 نتائج في 15 ملفاً.
- `traits` = `[]` لكل النسخ في `versions.json`.
- ملاحظة: اختفاء `versions()/authors()` في `7b549ef5` مقصود حسب رسالة الـcommit (نقل إلى `HasPolymorphicRelations`)، لكن الملف نفسه لا يعلن `use` لأي trait؛ أي أن النقل تم خارج هذا الملف (علاقة ذلك بـ`Entity` نطاق M2).

### 3.9 مسار بديل أو إعادة تسمية؟

**لا يوجد.**

- كل كائنات Git للمسار تحت الاسم `app/Models/Manuscript.php` فقط:
  `git rev-list --all --objects | awk '$2=="app/Models/Manuscript.php"'` → مسار واحد.
- `git log --all --diff-filter=R` لا يُظهر أي rename لهذا الملف.
- إعادات التسمية الوحيدة التي التُقطت تخص ملفات Vue/اختبارات (`ManuscriptViewer.vue`, `ManuscriptContentNodeTest.php`)، وليست نموذج `Manuscript`.

## 4. التصنيف البنيوي لكل نسخة

| الفئة | أين تظهر |
|---|---|
| `class` + `$table` | كل النسخ 15/15 |
| `$fillable` | كل النسخ 15/15 (10→51 عنصراً) |
| docblock `@property` | من `fef44339` (2026-01-12) حتى `a60246e7` — 9 نسخ |
| accessors كلاسيكية (`getCenturyDisplay`, `getAge`, `getPagesFormatted`, `isAncient`, `isModern`) | كل النسخ 15/15 |
| relations | `versions` في 9 نسخ، `authors` في نسخة واحدة، `children` في 7 نسخ |
| accessors/mutators توافقية | `a60246e7` فقط (14 تابعاً) |
| `use` / traits | لا شيء |
| `book` | `book_id` في `a60246e7` فقط |

### أهم 5 تحولات

1. **2026-01-13** `638e8097`: `$fillable` من 13 إلى 26 حقلاً وصفياً (أكبر توسّع قبل 2026-11).
2. **2026-01-13** `adf45188`: `versions()` تعود كـ`hasMany` مرتبطة بـ`versionable_id` + شرط `versionable_type = self::class` بدلاً من `morphMany`.
3. **2026-02-17 → 2026-04-05** `c8122542`/`f2cb5baa`: التحول إلى `manuscript_century*`، وحذف `author/language/publisher/madhab` من `$fillable`، وتثبيت غياب `authors()`.
4. **2026-09-30** `42e03ae9`: حذف `children()` نهائياً (آخر نسخة تحويه `f2cb5baa`).
5. **2026-11-30** `a60246e7`: مخطط جديد بـ51 عنصر `$fillable`، وإدخال `book_id`، و14 accessor/mutator توافقية؛ وهي أحدث نسخة.

## 5. الفجوات والحدود

- `book_id` ظهر كحقل `$fillable` بلا علاقة `book()`؛ لا يمكن من هذا الملف وحده الجزم بنوع العمود أو سلوك الحذف (M3/M4).
- `children()` أُزيل من الملف في 2026-09-30، لكن ذلك لا يثبت حذف الجدول/النموذج `ManuscriptPage` (M3).
- `versions()` الأخيرة `hasMany` وليست `morphMany`؛ علاقة `self::class` بـ`morphMap` خارج نطاق هذا الملف (M4/M2).
- `Manuscript` يستخدم `Entity` الموروث؛ أعضاء `Entity` لم تُحلَّل هنا (مرجعها `docs/كشف-Entity-المجرد/`).
- لم يُفتح أي نموذج شقيق، ولم يُعدَّل أي مستودع.

## 6. الملفات المنتجة

| الملف | المحتوى |
|---|---|
| `docs/كشف-Manuscript/versions.json` | 36 ref + 15 نسخة مع المحتوى الكامل للـfillable/العلاقات/accessors، أول ظهور، المراجع، LOC/bytes/sha256، diff |
| `docs/كشف-Manuscript/evolution.csv` | صف لكل نسخة: التاريخ/commit/المؤلف/الـrefs/الإحصاءات/خصائص بنيوية/ملخص التغيير |
| `docs/كشف-Manuscript/النسخ/<blob>.php` | 15 ملفاً كاملاً بأسماء الـblob (تحقق sha256 مطابق لـGit) |
| `docs/كشف-Manuscript/agents/M1/report.md` | هذا التقرير |

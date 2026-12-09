# تقرير الوكيل B1 — كشف تاريخ `app/Models/Book.php`

> نطاق هذا التقرير: ملف واحد فقط، `app/Models/Book.php`، عبر المستودعات الثلاثة `zaidd` و`hassan` و`postgre`. لم يُفتح أي نموذج شقيق (`Manuscript` / `Audio` / `Video` / `ContentNode`)، ولم يُعدَّل أي مستودع. كل رقم وتاريخ أدناه مأخوذ من Git مباشرة.

## 0. المنهج والأوامر (قابلية إعادة التحقق)

| # | الغرض | الأمر |
|---|---|---|
| 1 | حصر المراجع | `refs.json` (36 مرجعاً) ثم `git -C <repo>.git for-each-ref` |
| 2 | تعداد كل الـblobs | `git -C <repo>.git rev-list --all --objects -- app/Models/Book.php` ثم عزل ما نوعه `blob` عبر `git cat-file -t` |
| 3 | إزالة التكرار | تجميع بالـhash: `sort -u` ثم التحقق أن كل hash فريد |
| 4 | أول ظهور | `git log --all --format='%H|%aI|%an|%s' -- app/Models/Book.php` ثم `git rev-parse <commit>:app/Models/Book.php` |
| 5 | تاريخ كل مرجع | `git rev-list <ref> -- app/Models/Book.php` + `git rev-parse <commit>:app/Models/Book.php` |
| 6 | الفروق | `git diff --numstat <prev-blob> <blob>` و`git diff <prev-blob> <blob>` |
| 7 | المسار البديل/إعادة التسمية | `git log --all --follow --diff-filter=AR --name-status -- app/Models/Book.php` و`--diff-filter=DR` |
| 8 | البصمات | `git cat-file -p <blob>` + `sha256sum` + `wc -c/-l` |

**النتيجة العددية:** 36 مرجعاً، 36 منها تحتوي `app/Models/Book.php`، **0 بلا الملف**، و**9 blobs فريدة** (لا تكرار بالـhash).

## 1. جدول المراجع (36)

العمود «يحتوي الملف» يعني أن `app/Models/Book.php` موجود في شجرة رأس المرجع. العمود «blob الرأس» هو نسخة الملف عند رأس المرجع.

| # | المستودع | المرجع | commit الرأس | تاريخ المرجع | blob الرأس | يحتوي الملف |
|---|---|---|---|---|---|---|
| 1 | zaidd | `refs/heads/BookContents` | `5693b5ca2f79` | 2026-01-24 | `e2b43a6b2b90` | نعم |
| 2 | zaidd | `refs/heads/BookEditor` | `5693b5ca2f79` | 2026-01-24 | `e2b43a6b2b90` | نعم |
| 3 | zaidd | `refs/heads/IndexedDB` | `2a497df1e200` | 2026-02-11 | `e2b43a6b2b90` | نعم |
| 4 | zaidd | `refs/heads/Reader` | `4ef1968d0814` | 2026-02-02 | `e2b43a6b2b90` | نعم |
| 5 | zaidd | `refs/heads/TechEnhance` | `609edf73ce5e` | 2026-04-05 | `e2b43a6b2b90` | نعم |
| 6 | zaidd | `refs/heads/editor` | `d5429c4a501b` | 2026-01-08 | `4bd3fb2256b0` | نعم |
| 7 | zaidd | `refs/heads/master` | `609edf73ce5e` | 2026-04-05 | `e2b43a6b2b90` | نعم |
| 8 | zaidd | `refs/heads/technologies` | `13317d67612b` | 2026-01-25 | `e2b43a6b2b90` | نعم |
| 9 | zaidd | `refs/pull/1/head` | `0506ca55532f` | 2026-10-02 | `854a3109d3f8` | نعم |
| 10 | zaidd | `refs/tags/Basics` | `686e7cae1cd9` | 2025-12-29 | `8c2643c200cc` | نعم |
| 11 | zaidd | `refs/tags/v1.0.0` | `99296e9aee74` | — (فارغ في `refs.json`) | `b71d9a3e94dc` | نعم |
| 12 | zaidd | `refs/tags/v1.0.1` | `73fd6461daa0` | 2025-12-26 | `b71d9a3e94dc` | نعم |
| 13 | zaidd | `refs/tags/v1.0.2` | `99f74244e73a` | 2025-12-27 | `b71d9a3e94dc` | نعم |
| 14 | zaidd | `refs/tags/v1.0.3` | `fa85dec71301` | 2025-12-27 | `b71d9a3e94dc` | نعم |
| 15 | hassan | `refs/heads/BookContents` | `5693b5ca2f79` | 2026-01-24 | `e2b43a6b2b90` | نعم |
| 16 | hassan | `refs/heads/BookEditor` | `5693b5ca2f79` | 2026-01-24 | `e2b43a6b2b90` | نعم |
| 17 | hassan | `refs/heads/EntityPostgre` | `0506ca55532f` | 2026-10-02 | `854a3109d3f8` | نعم |
| 18 | hassan | `refs/heads/IndexedDB` | `2a497df1e200` | 2026-02-11 | `e2b43a6b2b90` | نعم |
| 19 | hassan | `refs/heads/Reader` | `4ef1968d0814` | 2026-02-02 | `e2b43a6b2b90` | نعم |
| 20 | hassan | `refs/heads/TechEnhance` | `609edf73ce5e` | 2026-04-05 | `e2b43a6b2b90` | نعم |
| 21 | hassan | `refs/heads/editor` | `d5429c4a501b` | 2026-01-08 | `4bd3fb2256b0` | نعم |
| 22 | hassan | `refs/heads/master` | `609edf73ce5e` | 2026-04-05 | `e2b43a6b2b90` | نعم |
| 23 | hassan | `refs/heads/technologies` | `13317d67612b` | 2026-01-25 | `e2b43a6b2b90` | نعم |
| 24 | hassan | `refs/tags/Basics` | `686e7cae1cd9` | 2025-12-29 | `8c2643c200cc` | نعم |
| 25 | hassan | `refs/tags/v1.0.0` | `99296e9aee74` | — (فارغ في `refs.json`) | `b71d9a3e94dc` | نعم |
| 26 | hassan | `refs/tags/v1.0.1` | `73fd6461daa0` | 2025-12-26 | `b71d9a3e94dc` | نعم |
| 27 | hassan | `refs/tags/v1.0.2` | `99f74244e73a` | 2025-12-27 | `b71d9a3e94dc` | نعم |
| 28 | hassan | `refs/tags/v1.0.3` | `fa85dec71301` | 2025-12-27 | `b71d9a3e94dc` | نعم |
| 29 | postgre | `refs/heads/EntityAISDK` | `2f40a1df4e8c` | 2026-11-27 | `00f386cdbd6f` | نعم |
| 30 | postgre | `refs/heads/EntityAdapter` | `1d8e483c772a` | 2026-11-30 | `00f386cdbd6f` | نعم |
| 31 | postgre | `refs/heads/EntityAuth` | `84f20b7372db` | 2026-10-06 | `854a3109d3f8` | نعم |
| 32 | postgre | `refs/heads/EntityFront` | `7e5639e31f76` | 2026-10-13 | `00f386cdbd6f` | نعم |
| 33 | postgre | `refs/heads/EntityRefactor` | `82d03e8cf79a` | 2026-10-17 | `00f386cdbd6f` | نعم |
| 34 | postgre | `refs/heads/entity-storage` | `f15fd8885157` | 2026-10-04 | `854a3109d3f8` | نعم |
| 35 | postgre | `refs/heads/main` | `7e5639e31f76` | 2026-10-13 | `00f386cdbd6f` | نعم |
| 36 | postgre | `refs/pull/1/head` | `30d8412ba2a8` | 2026-10-04 | `854a3109d3f8` | نعم |

**أدلة إضافية:** (أ) مجموع refs من `refs.json` = 14 + 14 + 8 = 36. (ب) `git rev-list --all --objects` في كل مستودع لم يُظهر أي مسار آخر يحوي `Book.php` سوى `app/Models/Book.php`. (ج) `git log --all --diff-filter=DR` لم يُظهر أي حذف أو إعادة تسمية للملف في المستودعات الثلاثة.

## 2. جدول النسخ (9 blobs)

| # | blob | LOC / bytes | أول ظهور | commit أول ظهور | في الرؤوس | في التاريخ | النوع |
|---|---|---|---|---|---|---|---|
| 1 | `ddbae16e4c27` | 24 / 466 | 2025-12-26 | `4434edff5abd` | 0 | 28 | other (initial) |
| 2 | `b71d9a3e94dc` | 25 / 516 | 2025-12-26 | `d31174418841` | 8 | 28 | fillable |
| 3 | `76d3f7eb71c9` | 63 / 1267 | 2025-12-28 | `1aa7fa5cc542` | 0 | 20 | relations, other (formatting) |
| 4 | `dc590a8b84c7` | 63 / 1309 | 2025-12-28 | `33a791e93d0b` | 0 | 20 | relations |
| 5 | `8c2643c200cc` | 41 / 742 | 2025-12-28 | `4b9a88733c37` | 2 | 20 | relations |
| 6 | `4bd3fb2256b0` | 50 / 1019 | 2025-12-29 | `1df7060ba1a7` | 2 | 18 | use, relations |
| 7 | `e2b43a6b2b90` | 63 / 1427 | 2026-01-12 | `6d387f5d61c3` | 14 | 16 | docblock |
| 8 | `854a3109d3f8` | 52 / 1148 | 2026-09-30 | `ddf001126748` | 5 | 10 | use, relations |
| 9 | `00f386cdbd6f` | 53 / 1166 | 2026-10-13 | `91af14faaad6` | 5 | 5 | fillable |

> «في الرؤوس» = عدد المراجع الـ36 التي يكون هذا الـblob هو نسخة رأسها. «في التاريخ» = عدد المراجع التي يظهر هذا الـblob في تاريخها. المجموع في الرؤوس = 0+8+0+0+2+2+14+5+5 = 36.

### 2.1 مصفوفة الخصائص

| # | blob | extends | traits | children | versions | authors | bookers | topics | status في fillable | docblock |
|---|---|---|---|---|---|---|---|---|---|---|
| 1 | `ddbae1` | Entity | HasFactory | — | — | — | — | — | لا | لا |
| 2 | `b71d9a` | Entity | HasFactory | — | — | — | — | — | لا | لا |
| 3 | `76d3f7` | Entity | HasFactory | — | hasMany | belongsToMany(`author_book`) | morphToMany(`bookable`) | belongsToMany(`book_topic`) | لا | لا |
| 4 | `dc590a` | Entity | HasFactory | — | morphMany(`versionable`) | morphToMany(`authorable`) | morphToMany(`bookable`) | belongsToMany(`book_topic`) | لا | لا |
| 5 | `8c2643` | Entity | HasFactory | — | — | — | — | belongsToMany(`book_topic`) | لا | لا |
| 6 | `4bd3fb` | Entity | HasFactory + HybridRelations | hasMany(`book_id`,`id`) | — | — | — | belongsToMany(`book_topic`) | لا | لا |
| 7 | `e2b43a` | Entity | HasFactory + HybridRelations | hasMany(`book_id`,`id`) | — | — | — | belongsToMany(`book_topic`) | لا | نعم |
| 8 | `854a31` | Entity | HasFactory | — | — | — | — | belongsToMany(`book_topic`) | لا | نعم |
| 9 | `00f386` | Entity | HasFactory | — | — | — | — | belongsToMany(`book_topic`) | **نعم** | نعم |

### 2.2 أول ظهور: commit / تاريخ / مؤلف / رسالة

| blob | commit | التاريخ (author date) | المؤلف | الرسالة |
|---|---|---|---|---|
| `ddbae1` | `4434edff5abdf9225e409dcb59f201699fb7f884` | 2025-12-26T18:01:47+03:00 | ZaiddCloud `<hsnm774330213@gmail.com>` | `Initial commit` |
| `b71d9a` | `d3117441884183d7bc233e1df8822cf977554fca` | 2025-12-26T21:03:27+03:00 | ZaiddCloud | `Implement full file workflow for all Entities (Book, Video, Audio, Manuscript) using native storage, and add comprehensive tests.` |
| `76d3f7` | `1aa7fa5cc542518fe6211a1d0b565c06da390114` | 2025-12-28T18:45:26+03:00 | ZaiddCloud | `Implement Book Ecosystem: Authors, Publishers, Versions, and UI Updates` |
| `dc590a` | `33a791e93d0bdd7f78e0f186eca7ba9ba2b10d1d` | 2025-12-28T19:50:36+03:00 | ZaiddCloud | `Generalize Media Ecosystem: Polymorphic Authors, Publishers, Versions` |
| `8c2643` | `4b9a88733c371ed06f3a51aa0ba105a9b8870a0a` | 2025-12-28T20:18:46+03:00 | ZaiddCloud | `Refactor: Move common polymorphic relations (authors, versions, bookers) to HasPolymorphicRelations trait` |
| `4bd3fb` | `1df7060ba1a7df75d215c6312effbf5d157f2fe6` | 2025-12-29T23:02:35+03:00 | ZaiddCloud | `feat: implement BookContentService, cross-DB relationships, and cascade deletion` |
| `e2b43a` | `6d387f5d61c3990ed984fb55a223b64808c173d9` | 2026-01-12T17:02:26+03:00 | ZaiddCloud | `Refactor: Core Services Standardization and Model Cleanup` |
| `854a31` | `ddf0011267482f68a8d81c7326939c00fa554008` | 2026-09-30T01:33:02+03:00 | Hassan-Razhei | `feat(models): link core entities to ContentNode and make SlugHelper cross-db compatible` |
| `00f386` | `91af14faaad6caa183c4d961498eac4874b0f13f` | 2026-10-13T01:42:40+03:00 | Hassan-Razhei `<a@sr1>` | `feat(dashboard): إضافة حالات دورة الحياة وترقيم الخادم وتحديث البذور` |

**أين توجد النسخ:** الثماني الأولى في `zaidd` و`hassan` (نفس الـhashes، نفس السلسلة). النسخة `854a31` موجودة في المستودعات الثلاثة. النسخة `00f386` موجودة في `postgre` فقط. تحقّق: `git cat-file -e <blob>` لكل مستودع.

**ملاحظة مهمة عن «أول ظهور عالمي»:** `854a31` ظهر أولاً في `zaidd`/`hassan` في `ddf0011` بتاريخ 2026-09-30، ثم أُعيد استيراده كجذر مستقل في `postgre` عبر `5563536a` بتاريخ 2026-10-04 (`نسخة عند آخر تعديل في entity-postgres ك أساس جديد`). المحتوى متطابق (نفس الـhash) لكن تاريخ `postgre` ليس امتداداً نسبياً لتاريخ `zaidd`.

## 3. الخط الزمني الكامل والفروق

1. **2025-12-26 18:01 — `ddbae1`** (`4434edf`): نسخة أولية. `class Book extends Entity`، `use HasFactory`، `$table='books'`، fillable سداسي، accessor `getDisplayNameAttribute`. لا topics.
2. **2025-12-26 21:03 — `b71d9a`** (`d311744`): `+1` سطر في fillable: `description`, `cover_path`, `file_path`.
3. **2025-12-28 18:45 — `76d3f7`** (`1aa7fa5`): `+41/-3`. إضافة `versions` (hasMany)، `authors` (belongsToMany عبر `author_book`)، `bookers` (morphToMany عبر `bookable`)، `topics` (belongsToMany عبر `book_topic`)، وإعادة تنسيق fillable.
4. **2025-12-28 19:50 — `dc590a`** (`33a791e`): `+4/-4`. `versions`: hasMany → morphMany(`versionable`)؛ `authors`: belongsToMany → morphToMany(`authorable`). `bookers` و`topics` بلا تغيير.
5. **2025-12-28 20:18 — `8c2643`** (`4b9a887`): `0/-22`. حذف `versions` و`authors` و`bookers` من Book. رسالة الـcommit تقول إنها نُقلت إلى `HasPolymorphicRelations` (الـtrait خارج نطاق هذا التقرير).
6. **2025-12-29 23:02 — `4bd3fb`** (`1df7060`): `+10/-1`. إضافة `use HybridRelations` وإضافة `children()` → `hasMany(BookChild::class,'book_id','id')`.
7. **2026-01-12 17:02 — `e2b43a`** (`6d387f5`): `+13/-0`. إضافة docblock كامل (10 `@property` + `@property-read display_name`). لا تغيير وظيفي.
8. **2026-09-30 01:33 — `854a31`** (`ddf0011`): `+1/-12`. حذف `use HybridRelations` وحذف `children()`؛ بقيت `HasFactory` و`topics` والـdocblock.
9. **2026-10-13 01:42 — `00f386`** (`91af14f`): `+1/-0`. إضافة `status` إلى `$fillable` بعد `isbn`. الـdocblock لم يُحدَّث ولم يُضف `@property ... $status`.

## 4. الإجابات بالدليل

### 4.1 هل `class Book extends Entity` في كل النسخ؟ متى تغيّر إن تغيّر؟

**نعم، في 9/9 نسخ.** لم يتغيّر الأب ولا مرة.

- الدليل 1: `grep -n 'class Book extends'` على الملفات التسعة يعطي `Entity` في كل واحد؛ في `ddbae1` السطر 7، وفي `00f386` السطر 20.
- الدليل 2: `git log --all -p -- app/Models/Book.php` لا يحتوي أي تعديل على سطر الصنف؛ كل الفروق في fillable/العلاقات/الـtraits/الـdocblock.
- الدليل 3: نهاية كل نسخة تحتوي `class Book extends Entity` حرفياً (انظر `النسخ/<blob>.php`).

### 4.2 متى ظهر/اختفى `HybridRelations`؟ ومتى `children()` و`versions()` و`authors()` و`bookers()`؟

| العنصر | ظهر | اختفى/تغيّر | الدليل |
|---|---|---|---|
| `HybridRelations` | `1df7060` — 2025-12-29 23:02، blob `4bd3fb` | حُذف في `ddf0011` — 2026-09-30 01:33، blob `854a31` | diff `8c2643→4bd3fb` (`+use ...HybridRelations`, `+use HasFactory, HybridRelations`) وdiff `e2b43a→854a31` (`-use ...HybridRelations`) |
| `children()` | `1df7060` — 2025-12-29، blob `4bd3fb` | حُذف في `ddf0011` — 2026-09-30، blob `854a31` | `4bd3fb.php:38` و`e2b43a.php:51`؛ لا وجود له في `854a31.php`؛ diff `e2b43a→854a31` يحذف 10 أسطر children |
| `versions()` | `1aa7fa5` — 2025-12-28 18:45، blob `76d3f7` كـ`hasMany` | تحوّل إلى `morphMany` في `33a791e` 19:50 (blob `dc590a`)، ثم حُذف في `4b9a887` 20:18 (blob `8c2643`) | `76d3f7.php:35` (`hasMany`)، `dc590a.php:35` (`morphMany`)، `8c2643` لا يحتويه؛ الفرق `+4/-4` ثم `0/-22` |
| `authors()` | `1aa7fa5` — 2025-12-28، blob `76d3f7` كـ`belongsToMany(Author,'author_book')` | تحوّل إلى `morphToMany(Author,'authorable')` في `33a791e` (blob `dc590a`)، ثم حُذف في `4b9a887` (blob `8c2643`) | `76d3f7.php:43`، `dc590a.php:43`، وغيابه من `8c2643` |
| `bookers()` | `1aa7fa5` — 2025-12-28، blob `76d3f7` كـ`morphToMany(Booker,'bookable')` | حُذف في `4b9a887` — 2025-12-28 20:18، blob `8c2643` | `76d3f7.php:51` و`dc590a.php:51`؛ غائب من `8c2643`؛ فرق `0/-22` |
| `topics()` | `1aa7fa5` — 2025-12-28، blob `76d3f7` | لم يُحذف بعدها | موجود في `76d3f7` و`dc590a` و`8c2643` و`4bd3fb` و`e2b43a` و`854a31` و`00f386` |

**ملاحظة:** العمر الفعلي لـ`versions`/`authors`/`bookers` داخل Book كان أقل من ساعتين في 2025-12-28 قبل نقلها إلى trait حسب رسالة `4b9a887`. الـtrait نفسه لم يُفتح (خارج النطاق).

### 4.3 متى أُضيف `status` إلى `$fillable`؟ ومتى ظهر docblock؟

- **`status`:** أُضيف مرة واحدة فقط في `91af14f` — **2026-10-13 01:42** — blob `00f386`، في `postgre` فقط. الدليل: `00f386.php:30` فيه `'status',` بينما `854a31.php` (أحدث نسخة في zaidd/hassan) لا يحتويه. عدّاد المراجع: `00f386` موجود في 5 رؤوس فقط (كلها postgre: EntityAISDK, EntityAdapter, EntityFront, EntityRefactor, main).
- **docblock:** ظهر في `6d387f5` — **2026-01-12 17:02** — blob `e2b43a`، وأُضيف `+13/-0` سطراً. بقي في `854a31` و`00f386`.
- **دليل ثالث:** `git diff 4bd3fb e2b43a` يُظهر إضافة كتلة `/** ... */` فقط فوق الصنف؛ و`git diff e2b43a 854a31` لا يمسّها؛ و`git diff 854a31 00f386` يضيف `status` فقط ولا يمسّ الـdocblock.
- **ملاحظة اتساق:** `00f386` يضيف `status` إلى fillable لكن الـdocblock (الأسطر 7–19) لا يذكر `@property ... $status`؛ أي أن التوثيق تخلف عن الكود.

### 4.4 هل يوجد مسار بديل أو إعادة تسمية؟

**لا.**

- الدليل 1: `git log --all --follow --diff-filter=AR --name-status -- app/Models/Book.php` في المستودعات الثلاثة يعطي سطراً واحداً فقط: `A app/Models/Book.php` عند `4434edf` (zaidd/hassan) و`5563536` (postgre). لا `R`.
- الدليل 2: `git log --all --diff-filter=DR --name-status -- app/Models/Book.php` لا يُخرج شيئاً (لا حذف ولا إعادة تسمية).
- الدليل 3: `git rev-list --all --objects | grep -i 'Book\.php'` في المستودعات الثلاثة يُظهر المسار `app/Models/Book.php` فقط، ولا مساراً بديلاً.

### 4.5 أسئلة إضافية ضمن نطاق الملف

- **`slug`:** لا يوجد أي كود لتوليده داخل Book في أي نسخة من التسع. البحث `grep -nE 'booted|creating|saving|slug'` يُظهر `slug` فقط في `$fillable` وفي docblock (مثال `00f386.php:10` و`:27`). لا `booted()` ولا `creating()` ولا `saving()`.
- **`casts`:** غير موجود في أي نسخة (`grep -n casts` بلا نتائج).
- **`table`:** ثابت `protected $table = 'books';` في التسع (مثال `ddbae1.php:8`، `00f386.php:23`).
- **accessor:** `getDisplayNameAttribute()` موجود في التسع، وصيغته ثابتة `"{$this->title} - {$this->author}"` (مثال `ddbae1.php:20`، `00f386.php:41`).

## 5. أهم 5 تغييرات

1. **التحول البوليمورفي في 2025-12-28** (`33a791e`، `76d3f7 → dc590a`): `versions` من `hasMany` إلى `morphMany(...,'versionable')` و`authors` من `belongsToMany(...,'author_book')` إلى `morphToMany(...,'authorable')`. هذا أكبر تغيير دلالي في العلاقات.
2. **نقل العلاقات الثلاث إلى trait في 2025-12-28** (`4b9a887`، `dc590a → 8c2643`): حذف `versions`/`authors`/`bookers` من Book (`-22` سطراً) بعد 28 دقيقة من إضافتها. أثر ذلك أن Book الحالي لا يعرّف هذه العلاقات محلياً.
3. **دخول ثم خروج `HybridRelations` و`children()`**: أُضيفا معاً في `1df7060` (2025-12-29) وحُذفا معاً في `ddf0011` (2026-09-30). نافذة وجودهما 275 يوماً تقريباً. `children()` كانت `hasMany(BookChild::class,'book_id','id')`.
4. **توثيق الصنف في 2026-01-12** (`6d387f5`، `4bd3fb → e2b43a`): إضافة docblock بـ11 خاصية و`display_name`، دون تغيير السلوك.
5. **إضافة `status` في 2026-10-13** (`91af14f`، `854a31 → 00f386`): تغيير سطر واحد في fillable، حصري لخط `postgre`، ولم يُحدَّث الـdocblock. هذه هي أحدث نسخة تاريخياً.

## 6. ما لم يُفهم / حدود التحليل

1. **مصير `children()` و`HybridRelations` بعد `ddf0011`:** رسالة الـcommit تقول «link core entities to ContentNode»، لكنني لا أستطيع الجزم بأن العلاقة انتقلت إلى `Entity` أو إلى `ContentNode` لأن نطاق B1 يمنع فتح النماذج الشقيقة. الادعاء المؤكد فقط: لم تعد معرَّفة داخل `Book.php` بعد 2026-09-30.
2. **محتوى `HasPolymorphicRelations`:** رسالة `4b9a887` تذكر نقل `authors`/`versions`/`bookers` إليه، لكن الـtrait ليس ضمن نطاق هذا التقرير؛ لم أتحقق من تعريفاته.
3. **سبب إضافة `status` في `postgre` فقط:** غير مذكور في رسالة الـcommit (`إضافة حالات دورة الحياة...`)؛ لا أستنتج سبباً. المؤكد أنه غير موجود في أي مرجع من `zaidd`/`hassan`، ولا في `postgre` قبل `91af14f`.
4. **تاريخ `refs/tags/v1.0.0`:** الحقل `date` فارغ في `refs.json` لكلا المستودعين، ولم أخترع تاريخاً. (يمكن لاحقاً قراءة `taggerdate` إن كان الوسم annotated، لكن ذلك خارج ما طُلب.)
5. **علاقة `postgre` بـ`zaidd`/`hassan`:** `postgre` يبدأ من جذر مستقل `5563536` (2026-10-04) بنفس blob `854a31` الموجود في `zaidd` منذ 2026-09-30. التشابه بالمحتوى مؤكد بالـhash، لكن الاتصال النسبي بين المستودعين غير مثبت من Git.
6. **`author` مقابل `authors`:** الملف يحتفظ بحقل نصي `author` في fillable/docblock، وبعلاقة `authors` كانت موجودة مؤقتاً ثم نُقلت. لا أستنتج أيهما المصدر الفعلي للبيانات في التطبيق؛ هذا خارج نطاق كشف الملف.

## 7. الملفات المُسلَّمة

- `docs/كشف-Book/versions.json` — 9 نسخ بكل الحقول المطلوبة (sha256, bytes, LOC, first_seen, refs_at_tip, refs_history, change_type/summary, content_file, facts)، مع `diff_from_parent.unified` نص الفرق الكامل عن النسخة السابقة (عدا الأولى).
- `docs/كشف-Book/evolution.csv` — صف لكل نسخة مع الأعلام والعلاقات والفروق.
- `docs/كشف-Book/النسخ/<blob>.php` — 9 ملفات محتوى كامل (تم التحقق: sha256 وbytes مطابقة لـ`versions.json`).
- `docs/كشف-Book/agents/B1/report.md` — هذا التقرير.

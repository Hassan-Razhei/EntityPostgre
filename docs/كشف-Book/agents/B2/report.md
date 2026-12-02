# تقرير الوكيل B2 — الموروث من `Entity` إلى `Book`

> **المهمة:** إثبات أبوة `Book extends Entity`، وحصر كل عضو يؤثر على `Book` ويأتي من `Entity`/سماته، وتحديد ما انتقل تاريخياً من `Book` إلى الأعلى، ومراجعة تعارض `use HasFactory` المكرر وتحليل `$fillable`.
>
> **النطاق الملتزم به:** `app/Models/Book.php` + `app/Models/Entity.php` + `HasPolymorphicRelations` + `HasCommonScopes` بمقدار أثرها على `Book`. لم يُحلَّل أي نموذج شقيق، ولم يُعدَّل أي ملف في المستودعات الثلاثة ولا في كود المشروع. التسليم وثائقي فقط.

---

## 0. المنهج والأوامر

| # | الغرض | الأمر | النتيجة |
|---|---|---|---|
| 1 | كل نسخ `Book` | `docs/كشف-Book/versions.json` + `git cat-file -p <blob>` | 9 blobs / 36 مرجعاً |
| 2 | سطر الأبوة | `git cat-file -p <blob> \| nl -ba \| grep 'class Book'` | 9/9 `extends Entity` |
| 3 | `Entity` المعاصر لكل `Book` | `git ls-tree <commit> app/Models/Entity.php` | جدول §1 في `inherited.md` |
| 4 | عقد `Entity` الحالي | `nl -ba app/Models/Entity.php` + `sha256sum` | 179 سطراً، `450f0960…` = V11 |
| 5 | السمة قبل/بعد النقل | `git cat-file -p b00ddf26… / 604f067e…` | `versions/authors/bookers` أُضيفت في `604f067e` |
| 6 | دلالة الإطار | `GuardsAttributes.php`, `Model.php`, `HasFactory.php`, `HasUniqueStringIds.php`, `HasAttributes.php` | §4، §5 |
| 7 | دلالة PHP للسمات | `php -r` (سمة في أب وابن) | §4.3 |
| 8 | التأكد من الغياب | `grep -rn 'function reviews' app --include=*.php` | لا نتائج |

**تحقق الهوية:** `sha256sum app/Models/Entity.php` = `450f0960f55f82513e6c2c07caa034e9179987e26e549e8ff80dc3cb128a9d77`، مطابق لـ`docs/كشف-Entity-المجرد/versions.json` (V11). و`app/Models/Book.php` الحالي = blob `00f386cdbd6f` (آخر نسخة، `postgre`).

---

## 1. إثبات الأبوة (9/9)

| `Book` blob | تاريخ أول ظهور | `Entity` المعاصر | سطر `extends Entity` |
|---|---|---|---|
| `ddbae16e4c27` | 2025-12-26 | `597eb299` (V01) | 7 |
| `b71d9a3e94dc` | 2025-12-26 | `597eb299` (V01) | 7 |
| `76d3f7eb71c9` | 2025-12-28 | `a669731c` (V03) | 7 |
| `dc590a8b84c7` | 2025-12-28 | `a669731c` (V03) | 7 |
| `8c2643c200cc` | 2025-12-28 | `a669731c` (V03) | 7 |
| `4bd3fb2256b0` | 2025-12-29 | `e45a828b` (V04) | 8 |
| `e2b43a6b2b90` | 2026-01-12 | `622f0d36` (V05) | 21 |
| `854a3109d3f8` | 2026-09-30 | `1f191704` (V09) | 20 |
| `00f386cdbd6f` | 2026-10-13 | `4c1d893d` (V10) / `0ad16f62` (V11) | 20 |

**الأدلة:**
1. السطر حرفياً `class Book extends Entity` في كل blob (مثال `النسخ/ddbae16e….php:7`، `النسخ/00f386cd….php:20`).
2. `facts.extends = "Entity"` في كل صفوف `versions.json` التسعة.
3. لا diff على سطر الصنف في `git log --all -p -- app/Models/Book.php` (كل الفروق في fillable/علاقات/traits/docblock).
4. لا مسار بديل ولا إعادة تسمية (`--diff-filter=AR/DR`)، فالأبوة ليست حادثة عابرة.

---

## 2. جدول «الموروث — لا يُنسخ»: 21 عضواً

التفصيل الكامل في `inherited.md §2`. الملخص:

| الفئة | العدد | الأعضاء |
|---|---|---|
| سمات | 5 | `HasFactory`, `SoftDeletes`, `HasUuids`, `HasCommonScopes`, `HasPolymorphicRelations` |
| hooks | 2 | `booted()->saving` (slug)، `deleting` (حذف `nodes`) |
| علاقات | 2 | `nodes()`، `children()` |
| توجيه/تمثيل | 6 | `getRouteKeyName`، `$appends`، `getTypeAttribute`، `getFormattedSerialNumberAttribute`، `getCoverUrlAttribute`، `getFileUrlAttribute` |
| كاش | 3 | `getCached`، `getCachedWithRelations`، `getCachedStats` |
| خصائص | 2 | `$fillable=['title','slug']`، `$dates=['deleted_at']` |
| عقد المفتاح | 1 | `id` UUID (HasUuids) + `serial_number` غير قابل للتعبئة |
| **الإجمالي** | **21** | — |

**الأدلة:**
1. كل عضو له `app/Models/Entity.php:<سطر>` محدد في `inherited.md §2` (مثال: السمات `:31`، `saving` `:43-60`، `nodes` `:74-77`، `getCachedStats` `:162-178`).
2. كل عضو له blob/سطر «أول ظهور» يثبت أنه ليس وليد اللحظة (V01 `597eb299:16/22/24/46/51/63/75`، V04 `e45a828b:46/53`، V09 `1f191704:61/69`، V10 `4c1d893d:85/97/111`).
3. `Book` في الـ9 blobs لا يعلن أياً منها: فحص `grep -nE 'public function|protected \$|use Has'` يعطي فقط `HasFactory` و`$table` و`$fillable` و`getDisplayNameAttribute`، وتاريخياً `versions/authors/bookers/children/topics`.
4. لا `$casts`/`$hidden`/`$appends`/`booted` في أي نسخة من `Book`.

**ملاحظة على المفتاح:** `Book` لا يعلن `$primaryKey`/`$keyType`/`$incrementing`، فيرث `id` نصّياً من `HasUuids` (`HasUniqueStringIds.php:72-93`)، بينما `serial_number` يُعرض فقط عبر accessor (`Entity.php:105-108`) ولا يُعبَّأ (`Entity.php:37`) ولا له cast.

---

## 3. المنتقل من `Book` إلى الأعلى: 4 أعضاء

| العضو | كان في `Book` | نُقل إلى | commit / تاريخ | الدليل |
|---|---|---|---|---|
| `versions` | `76d3f7eb:35-38` hasMany → `dc590a8b:35-38` morphMany | `HasPolymorphicRelations.php:27-30` (blob `604f067e:28-31`) | `4b9a8873` · 2025-12-28 20:18 | diff يحذف 22 سطراً من `Book` |
| `authors` | `76d3f7eb:43-46` belongsToMany(`author_book`) → `dc590a8b:43-46` morphToMany | `HasPolymorphicRelations.php:35-38` (`604f067e:36-39`) | `4b9a8873` · 2025-12-28 | السمة قبل `b00ddf26` لا تحوي `function authors` |
| `bookers` | `76d3f7eb:51-54` morphToMany(`bookable`) | `HasPolymorphicRelations.php:43-46` (`604f067e:44-47`) | `4b9a8873` · 2025-12-28 | رسالة الـcommit تسمّي الثلاثة صراحة |
| `children` | `4bd3fb22:38-41` hasMany(`BookChild`,`book_id`,`id`) | `Entity.php:82-85` alias لـ`nodes()` (`1f191704:69-72`) | `ddf00112` · 2026-09-30 01:33 | نفس الـcommit يعدّل الملفين: `Book→854a3109`، `Entity→1f191704` |

**محذوف لم يُنتقل:** `HybridRelations` (MongoDB) كان `4bd3fb:10,23` و`e2b43a:23`، حُذف في `854a3109` ولم يُضف إلى `Entity`/السمة.

**لماذا «انتقال» لا «حذف»؟** لأن الأب كان يستخدم السمة قبل النقل (`a669731c:16`)، والعلاقات وُجدت في `604f067e` بعد النقل مباشرة، ثم عرّف `Entity` بديل `children` في نفس commit حذفها من `Book`.

**أهم فرق دلالي:** `children` لم تبقَ `BookChild`؛ صارت `morphMany(ContentNode,'entity')`. و`BookChild` غير موجود في الشجرة الحالية (`ls app/Models/BookChild.php` → No such file).

---

## 4. تعارض `use HasFactory` المكرر

| السؤال | الجواب | الدليل |
|---|---|---|
| أين التكرار؟ | `Entity.php:31` + `Book.php:22` (+ استيراد `Book.php:5`) | 9/9 نسخ `Book` |
| هل هو خطأ فادح؟ | لا؛ استخدام السمة في أب وابن مسموح، ولا `initializeHasFactory` يمنع التكرار | `HasFactory.php` (لا `initialize…`) |
| هل يغيّر السلوك اليوم؟ | لا؛ `factory()` تستخدم `static::newFactory()` و`static::class = Book` في الحالتين | `HasFactory.php:19-40` + تجربة `php -r` (النتيجة `B`) |
| ما الخطر الحقيقي؟ | **الحجب:** دالة السمة في الابن تسبق تخصيص الأب. لو أضاف `Entity` `newFactory()` مخصّصاً، فسيتجاهله `Book` وحده | تجربة `php -r`: `B::h()` أعطت `trait` لا `parent-override` |
| القرار | لا يُنسخ إلى عقد `Book`؛ يُحذف (توصية B7) | — |

**الأثر العملي:** التكرار ليس سبب عطل حالي، لكنه يخلق «استثناء صامت» في `Book` عند أي تطور لاحق لإدارة المصانع في `Entity`، ويزيد ضجيج التحليل الساكن.

---

## 5. `$fillable`: تجاوز كامل لا دمج

- `Entity.php:37` = `['title','slug']`؛ `Book.php:25-36` = 10 حقول تشمل `title/slug` + `author/isbn/status/description/cover_path/file_path/created_at/updated_at`.
- إعادة إعلان الخاصية في الابن **تلغي** خاصية الأب؛ لا دمج تلقائي (`GuardsAttributes.php:42`؛ `mergeFillable()` لا تُستدعى تلقائياً — `:68`). أُثبت بـ`php -r`: خاصية الابن = `["author"]` فقط.
- **لو حُذفت `title`/`slug`:** `isFillable=false` (`:180`) و`isGuarded=true` (`:21,208`) → في الوضع الافتراضي تُهمَل بصمت في `Model::fill` (`Model.php:608-630`، `GuardsAttributes.php:272-279`؛ `totallyGuarded` غير متحقق لأن القائمة غير فارغة `:261-264`) → `title` فارغ و`slug` يسقط إلى `Str::uuid()` (`Entity.php:45-46`، `SlugHelper.php:21-24`). أي عطل صامت، لا استثناء واضح.
- **ملاحظة:** `created_at/updated_at` في `$fillable` تسمح بتعيين الطوابع جماعياً؛ `updateTimestamps()` لا يطمس القيمة «المتسخة» (`HasTimestamps.php:67-81`). هذه ليست موروثة، بل قرار محلي يحتاج حسم B3/B7.

**الخلاصة:** `title/slug` في `Book::$fillable` ليست تكراراً؛ حذفهما بحجة الوراثة خطأ.

---

## 6. ما يبقى في `Book`

`$table='books'` (`Book.php:23`، لأن `Entity` بلا `$table`)، `$fillable` المحلي (`:25-36`)، `getDisplayNameAttribute` (`:41-44`)، `topics()` (`:49-52`)، وdocblock (`:7-19`). و`use HasFactory` يُحذف (§4).

---

## 7. أهم 3 مخاطر تكرار/إعادة تعريف

1. **`$fillable` تجاوز لا دمج** — حذف `title/slug` «لأنهما في `Entity`» يعطّل التعبئة الجماعية في `Book` بصمت (§5). وهي أخطر إعادة تعريف لأنها تبدو «تنظيف تكرار» بينما هي إزالة وظيفة.
2. **`children()` أُعيد تعريفها دلالياً باسم قديم** — من `hasMany(BookChild)` إلى alias لـ`nodes()` في نفس commit الحذف (`ddf00112`)؛ أي مستهلك قديم يقرأ فصول MongoDB سيقرأ `ContentNode` بلا إنذار، و`BookChild` لم يعد موجوداً.
3. **`use HasFactory` المكرر يحجب تخصيص الأب** — لا أثر اليوم، لكنه يجعل `Book` يتجاهل أي `newFactory()`/`factory()` مستقبلية في `Entity` (تجربة PHP في §4).

**مخاطر إضافية موثقة:** `getCachedStats`/`getCachedWithRelations` تنادي `reviews()` غير المعرّفة (`Entity.php:155,171`؛ لا نتائج لـ`grep 'function reviews' app`)، و`slug` يُعاد توليده فوق قيمة صريحة عند تغيّر العنوان (`Entity.php:45`)، و`$appends` يفرض قراءة قرص `media` عند كل تمثيل (`Entity.php:98,110-136`؛ `config/filesystems.php:50`)، و`$dates` عديمة الأثر في Laravel 12 (`HasAttributes.php:1643-1649`).

---

## 8. ما لم يُحسم (حدود)

1. تاريخ حذف `BookChild` ومصير بياناته — خارج نطاق B2.
2. مصدر `serial_number` (trigger/observer/DB) — B3/B5.
3. هل `reviews()` تُعرّف عبر macro ديناميكي؟ لم أختبر تشغيل التطبيق.
4. مخطط `content_nodes.entity_type` — B3.
5. `Relation::morphMap` وأثر الاسم البوليمورفي `Book` — B1/B5.
6. أثر `HasFactory` على `BookFactory` نفسه — B3.

---

## 9. التسليم

| الملف | المحتوى |
|---|---|
| `docs/كشف-Book/inherited.md` | جدول الموروث (21)، جدول المنتقل (4 + محذوف)، تحليل `HasFactory`، تحليل `$fillable`، ما يبقى، المخاطر، الفجوات |
| `docs/كشف-Book/agents/B2/report.md` | هذا التقرير |

**لم يُعدَّل أي ملف في `zaidd.git`/`hassan.git`/`postgre.git` ولا في كود المشروع.** كل أوامر Git كانت قراءة (`cat-file`, `ls-tree`, `diff`, `log`).

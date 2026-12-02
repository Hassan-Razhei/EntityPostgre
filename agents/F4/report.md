# تقرير الوكيل F4 — المصفوفة العائلية `family-matrix.csv`

> **التاريخ:** 2026-12-01 · **الحالة:** مكتمل
> **المُنتَج:** `docs/المصفوفة-العائلية/family-matrix.csv` (150 صفاً × 8 أعمدة) · تحديث `docs/المصفوفة-العائلية/parity-gaps.md` · هذا التقرير.
> **لم يُحذف أي ملف أو مجلد، ولم يُعدَّل أي كشف أو كود أو مستودع.** كُتبت ملفات F4 فقط.

---

## 1) الأرقام

| البند | القيمة | الدليل |
|---|---:|---|
| صفوف المصفوفة | **150** | 137 (members-index) + 13 (أعضاء `Entity` غير المذكورة صراحةً) |
| أعمدة | 8 | `member,kind,Entity,Book,Manuscript,Audio,Video,source` |
| أعضاء فريدون | 150 | لا تكرار في عمود `member` |
| خلايا فارغة | **0** | فحص آلي على 150×5 خلية |
| قيم خارج الست | **0** | فحص آلي مقابل `{معلن, موروث, مظلَّل, منقول, غائب, غير متاح}` |
| صفوف مجهولة | **0** | كل صف إمّا من `members-index.csv` أو عضو `Entity` موثّق في `inheritance.csv` |

**الصفوف الـ13 المضافة:** `getSupportedEntityTypes`, `getPolymorphicEntities`, `getEntitiesFromTags`, `getEntitiesFromCollections`, `getEntitiesFromSeries`, `attachToEntity`, `detachFromEntity`, `isAttachedTo`, `getPivotDataForEntity`, `attachTagsByName`, `attachCategoriesByName`, `copyTagsFrom`, `getCommonTagsWith` — كلها أعضاء `Entity` عبر `HasPolymorphicRelations` (`inheritance.csv:134-185`). لم تُضف `booted()`/`saving`/`deleting` ولا `scopeActive/Recent/Popular` لأن صفّي `hooks` و`scopes` في `members-index.csv` يغطيانها.

---

## 2) توزيع القيم

### 2.1 الإجمالي (750 خلية)

| القيمة | العدد | النسبة |
|---|---:|---:|
| معلن | 183 | 24.4% |
| موروث | 173 | 23.1% |
| غائب | 374 | 49.9% |
| مظلَّل | 11 | 1.5% |
| منقول | 8 | 1.1% |
| غير متاح | 1 | 0.1% |
| **المجموع** | **750** | **100%** |

### 2.2 بحسب النموذج

| النموذج | معلن | موروث | مظلَّل | منقول | غائب | غير متاح | المجموع |
|---|---:|---:|---:|---:|---:|---:|---:|
| Entity | 52 | 0 | 0 | 0 | 97 | 1 | 150 |
| Book | 16 | 41 | 4 | 3 | 86 | 0 | 150 |
| Manuscript | 72 | 44 | 3 | 1 | 30 | 0 | 150 |
| Audio | 24 | 44 | 2 | 2 | 78 | 0 | 150 |
| Video | 19 | 44 | 2 | 2 | 83 | 0 | 150 |

**قراءة:** ثقل `Manuscript` (72 معلناً) سببه 44 مفتاح `$fillable` + 19 دالة توافقية + المفاتيح/العلاقات الخاصة. ثقل `غائب` في `Entity` طبيعي: `Entity` لا يعلن أعضاء الأشقاء المحليين، و`$fillable` فيه `['title','slug']` فقط (`Entity.php:37`).

---

## 3) دلالة القيم (مطبَّقة حرفياً في كل خلية)

| القيمة | الدلالة | مثال |
|---|---|---|
| **معلن** | عضو مُعرَّف في ملف النموذج/سمته المحلية | `Book::topics()` — `Book.php:49` |
| **موروث** | عضو في `Entity` أو سماته، لم يُعد تعريفه محلياً (تصنيف `inheritance.csv`) | `nodes()` في الأبناء الأربعة |
| **مظلَّل** | عضو في `Entity` وأُعيد إعلانه محلياً، فيحجب الأب (تصنيف `inheritance.csv`) | `$fillable`×4، `docblock`×4، `HasFactory`/Book، `versions`/Manuscript |
| **منقول** | عضو كان محلياً في الابن ثم انتقل إلى `Entity`/سمته (نقل موثّق) | `versions`/Book، `authors`×4 |
| **غائب** | لا عضو في النموذج، مع سبب في `source` (لا عمود، أو عمود بلا `$fillable`، أو خاص بشقيق) | `book_id` في Book |
| **غير متاح** | غير قابل للتطبيق على هذا العمود | `extends Entity` في عمود Entity (Entity هو الجذر) |

**التتبّع:** عمود `source` يرمّز كل خلية على حدة: `E=…; B=…; M=…; A=…; V=…`. المسارات `app/Models/*.php` نسبية من جذر المستودع، وأرقام `inheritance.csv`/`ownership.csv` هي أرقام الأسطر الفعلية في النسختين الحاليتين.

---

## 4) القواعد المطلوبة — التحقق

| القاعدة | النتيجة | الدليل |
|---|---|---|
| `$table`: Entity غائب والأبناء معلن | ✅ | `Entity=غائب` (`Entity.php` لا `$table`؛ `Entity/تركيب-مثالي.md:143`)؛ Book/Manuscript/Audio/Video = معلن (`Book.php:23`, `Manuscript.php:26`, `Audio.php:27`, `Video.php:20`) |
| `traits` (تجميع): Entity/Book معلن، الباقي غائب | ✅ | Entity: 5 سمات (`Entity.php:31`)؛ Book: `HasFactory` (`Book.php:22`)؛ Manuscript/Audio/Video: 0 `use` محلي |
| `versions`: Manuscript مظلَّل لا «غير متاح» | ✅ | `inheritance.csv:87` + `Manuscript.php:231-235` (hasMany محلية تحجب morphMany) |
| `مظلَّل` حيث `inheritance.csv` | ✅ 10 خلايا مطابقة | `inheritance.csv` يصنّف 10 صفوف مظلَّلة: `$fillable`×4، `docblock`×4، `HasFactory`/Book، `versions`/Manuscript |
| الأعضاء الخاصة بشقيق: الآخرون غائب مع سبب | ✅ | مثال: `topics` → Book معلن، والباقي «خاص بـBook»؛ `segments` → Audio فقط، والباقي «خاص بـAudio»؛ `book`/`language`/`publisher` → غائب حتى في Manuscript مع سبب (0/15) |

**ملاحظة على `مظلَّل` = 11 لا 10:** الفارق خلية واحدة سببها تكرار في `members-index.csv`: الصف `HasFactory` (سطر 16) والصف `use HasFactory (+ import` (سطر 134) يشيران إلى العضو نفسه في `Book`، وكلاهما صدقاً «مظلَّل». الأعضاء المتميزون المظلَّلون 10 فقط، مطابقون تماماً لـ`inheritance.csv`.

**ملاحظة على `منقول` (8 خلايا):** استُخدم حيث يوجد نص صريح بالانتقال، لا استنتاجاً:
- `versions`: Book (`Book/استبعادات.md:3`)، Audio (`Audio/تركيب-مثالي.md:119`)، Video (`Video/تركيب-مثالي.md:116`). Manuscript بقي محلياً → مظلَّل.
- `authors`: الأربعة (`Book/استبعادات.md:4`، `Manuscript/تركيب-مثالي.md:184`، `Audio/تركيب-مثالي.md:120`، `Video/تركيب-مثالي.md:117`).
- `bookers`: Book (`Book/استبعادات.md:5`)؛ الأشقاء الثلاثة لم يعلنوها محلياً قط → موروث.

---

## 5) الفجوات والملاحظات النوعية

1. **8 فجوات تكافؤ 3/4** (تفصيلها §6): خمسة في `Manuscript` (`abstract`, `is_featured`, `subtitle`, `copyright_status`, `license_type`) وثلاثة في `Book` (`code`, `language_id`, `book_id`)، منها قراران: `language_id` و`book_id`.
2. **`book`/`language`/`publisher` علاقات غائبة في `Manuscript` نفسها** رغم وجود الأعمدة (`book_id`, `language_id`) وذكرها في docblock — غياب موثّق في `Manuscript/تركيب-مثالي.md:186,267`، لم يُخترع عضو بديلاً عنه.
3. **`code` في Book**: غياب مخططي (لا عمود) مع مستهلكين فعليين في الأشقاء الثلاثة (`ownership.csv:35`) — أعلى فجوة أثراً.
4. **مفاتيح `$fillable` بلا أعمدة**: `duration` و`file_size` في Audio، و`duration` في Video (`ownership.csv:137-138`)، و7 مفاتيح توافقية في Manuscript (`Manuscript/تركيب-مثالي.md:147-153`). أُعلنت «معلن» لأنها أعضاء فعلية في `$fillable`، مع تسجيل كونها بلا عمود في `source`.
5. **`language_id`/`book_id` في Audio/Video**: العمود معلن في المخطط لكنه ليس في `$fillable` (`ownership.csv:74,38`)، فظهر «غائب» في المصفوفة العضو-المحور. هذا لا يغيّر فجوة التكافؤ المخططية (3/4) — انظر `parity-gaps.md §0.1`.
6. **`$casts` و`$hidden`**: الفهرس يذكرهما لـBook/Manuscript، لكن كشوف `probed_absent` تثبت 0/9 و0/15، والكود الحالي بلا `$casts/$hidden` — صُنّفا «غائب» في الخمسة بدليل الكشوف لا بدليل الفهرس.
7. **`constants`**: الفهرس يذكره لـBook/Manuscript، والكشوف تثبت 0/9 و0/15 (`Book/members-matrix.csv:33`, `Manuscript/members-matrix.csv:90`) → «غائب» في الخمسة.
8. **`extends Entity` في Entity**: القيمة الوحيدة «غير متاح» (Entity جذر مجرد `extends Model`).

---

## 6) فجوات 3/4 — قرار/إهمال (مُعاد التحقق مع `ownership.csv`)

`[حقيقة]` أُعيد الحساب آلياً على 147 حقلاً في `ownership.csv`: **8 حقول فقط** تحقق «معلن في 3 نماذج وغائب في الرابع». لا حقل إضافي ولا حقل ساقط. التفصيل الكامل في `parity-gaps.md §0.1`.

| # | الحقل | الغائب | التصنيف | `ownership.csv` |
|---:|---|---|---|---:|
| 1 | `code` | Book | إهمال | 35 |
| 2 | `language_id` | Book | قرار | 74 |
| 3 | `abstract` | Manuscript | إهمال | 19 |
| 4 | `is_featured` | Manuscript | إهمال | 29 |
| 5 | `subtitle` | Manuscript | إهمال | 6 |
| 6 | `copyright_status` | Manuscript | إهمال | 24 |
| 7 | `license_type` | Manuscript | إهمال | 23 |
| 8 | `book_id` | Book | قرار | 38 |

**الإجمالي: 8 فجوات = 2 قرار + 6 إهمال.**

---

## 7) التحقق الآلي المنفَّذ

```text
rows = 150 ; columns = 8 ; distinct_members = 150
empty_cells = 0 ; invalid_values = 0
distribution = {معلن:183, موروث:173, غائب:374, مظلَّل:11, منقول:8, غير متاح:1}
shadow_cells = 11 (10 مطابقة لـinheritance.csv + 1 صف مكرر HasFactory في members-index)
ownership_3of4_gaps = 8 = 2 قرار + 6 إهمال
missing_from_matrix = [] ; extra_unknown = []
```

**الملفات:**
- `docs/المصفوفة-العائلية/family-matrix.csv` — 150 صفاً.
- `docs/المصفوفة-العائلية/parity-gaps.md` — قسم إعادة التحقق `§0.1` مضاف (بلا حذف أو تغيير تصنيف).
- `agents/F4/report.md` — هذا التقرير.

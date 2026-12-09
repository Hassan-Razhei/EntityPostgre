# تقرير الوكيل F1 — أعضاء `Entity` والحدّ الفاصل

> **التاريخ:** 2026-12-01 · **الحالة:** مكتمل
> **الملفات المُنتَجة:** `docs/المصفوفة-العائلية/inheritance.csv` · `docs/المصفوفة-العائلية/الحد-الفاصل.md` · هذا التقرير.
> **لم يُعدَّل أي ملف قائم، ولم يُحذف أي ملف/مجلد.** لم تُعدَّل الكشوف ولا الكود ولا `members-index.csv`.

---

## 1) الأرقام

| البند | العدد | الدليل |
|---|---:|---|
| أعضاء `Entity` الفعّالون | **49** | `Entity.php:31-178`؛ `HasPolymorphicRelations.php`؛ `HasCommonScopes.php` |
| صفوف `inheritance.csv` | **236** | 49 عضواً × 4 أبناء = 196 + 40 صفاً خاصاً/بنيوياً |
| خلايا فارغة | **0** | تحقق آلي: كل صف 7 أعمدة غير فارغة |
| `موروث` | **190** | `inheritance.csv` |
| `مظلَّل` | **10** | 4×`$fillable` + `HasFactory`/Book + `versions()`/Manuscript + 4×docblock |
| `خاص` | **36** | 4×`namespace` + 4×`$table` + 28 عضواً خاصاً (بعد جمع `isAncient/isModern` في صف واحد) |
| **مرشحو الانتقال إلى `Entity`** | **0** | `الحد-الفاصل.md §2-ب` |

### 1.1 تفكيك الـ49

| المجموعة | العدد | الأعضاء |
|---|---:|---|
| سمات | 5 | `HasFactory`, `SoftDeletes`, `HasPolymorphicRelations`, `HasCommonScopes`, `HasUuids` (`Entity.php:31`) |
| خصائص | 3 | `$fillable` (37), `$dates` (39), `$appends` (98) |
| hooks | 3 | `booted()` (41), `saving` (43), `deleting` (62) |
| دوال `Entity` | 10 | `nodes` (74), `children` (82), `getRouteKeyName` (90), `getTypeAttribute` (100), `getFormattedSerialNumberAttribute` (105), `getCoverUrlAttribute` (110), `getFileUrlAttribute` (124), `getCached` (138), `getCachedWithRelations` (150), `getCachedStats` (162) |
| علاقات السمة | 12 | `versions` (27), `authors` (35), `bookers` (43), `activities` (51), `comments` (56), `notes` (61), `deletions` (66), `tags` (74), `categories` (84), `collections` (94), `series` (100), `contents` (255) في `HasPolymorphicRelations.php` |
| دوال مساعدة | 13 | `getSupportedEntityTypes` (111), `getPolymorphicEntities` (124), `getEntitiesFromTags` (158), `getEntitiesFromCollections` (166), `getEntitiesFromSeries` (178), `attachToEntity` (190), `detachFromEntity` (205), `isAttachedTo` (220), `getPivotDataForEntity` (236), `attachTagsByName` (263), `attachCategoriesByName` (285), `copyTagsFrom` (307), `getCommonTagsWith` (321) |
| scopes | 3 | `scopeActive` (7), `scopeRecent` (12), `scopePopular` (17) في `HasCommonScopes.php` |

---

## 2) نسبة التظليل

| المقياس | الحساب | النسبة |
|---|---:|---:|
| وظيفي (196 خلية `Entity`×4) | 6 / 196 | **3.06%** |
| كلي (236 صفاً، مع التوثيق/البنية) | 10 / 236 | **4.24%** |

**التظليلات الست الوظيفية:** `$fillable` في الأربعة (`Book.php:25-36`، `Manuscript.php:28-81`، `Audio.php:29-47`، `Video.php:22-37`)، `HasFactory` في `Book.php:22`، و`versions()` في `Manuscript.php:231-235`.

**التظليل التوثيقي (4):** docblock مستقل في كل ابن: `Book.php:7-19`، `Manuscript.php:5-23`، `Audio.php:6-24`، `Video.php:6-17`.

**تفسير `versions()`:** المحلية `hasMany + where(versionable_type, self::class)` تحجب `morphMany` الموروثة، وتستعلم FQCN بينما الكتابة تستخدم alias `manuscript` (`MediaManagerService.php:131`) → نتيجة فارغة دائماً.

---

## 3) الأدلة (≥3 مستقلة)

### دليل 1 — الأعضاء الفعّالون في `Entity`

`app/Models/Entity.php:31` يعلن السمات الخمس في سطر واحد. الأعضاء الذاتية موزّعة على:
`37` (`$fillable`)، `39` (`$dates`)، `41` (`booted`)، `43-60` (`saving`)، `62-68` (`deleting`)، `74-77` (`nodes`)، `82-85` (`children`)، `90-93` (`getRouteKeyName`)، `98` (`$appends`)، `100-103`، `105-108`، `110-122`، `124-136`، `138-145`، `150-157`، `162-178`.

### دليل 2 — السمة والـscopes

- `app/Traits/HasPolymorphicRelations.php:27,35,43,51,56,61,66,74,84,94,100,255` = 12 علاقة.
- نفس الملف `:111,124,158,166,178,190,205,220,236,263,285,307,321` = 13 دالة مساعدة.
- `app/Traits/HasCommonScopes.php:7,12,17` = 3 scopes.

### دليل 3 — الحالة في الأبناء الأربعة (الكود الحالي)

| النموذج | `$table` | `$fillable` | أعضاء محلية غير موروثة |
|---|---|---|---|
| Book | `Book.php:23` | `:25-36` (10) | `getDisplayNameAttribute` (`:41`)، `topics` (`:49`)، `use HasFactory` (`:22`) |
| Manuscript | `Manuscript.php:26` | `:28-81` (51) | 19 عضواً توافقياً (`:86-225`)، `versions` (`:231`) |
| Audio | `Audio.php:27` | `:29-47` (17 مدخلاً/15 مفتاحاً) | 6 دوال (`:58-95`) |
| Video | `Video.php:20` | `:22-37` (14) | `getDuration`/`setDuration` (`:42-50`) |

**تحقق آلي:** `grep -n 'function nodes\|function children\|function getRouteKeyName\|function getCached'` على الأربعة = **0**؛ أي أن هذه الأعضاء موروثة فعلاً لا لفظاً.

### دليل 4 — الكشوف الأربعة (`inherited.md`)

- `docs/كشف-Audio/inherited.md:16-21`: 11 دالة موروثة، 2 خصائص، 28 عضواً عبر السمات، 46 إجمالي موروث.
- `docs/كشف-Book/inherited.md:52-78`: 21 عضواً موروثاً + إثبات `Book extends Entity` 9/9.
- `docs/كشف-Manuscript/inherited.md:17-30`: 49 عضواً تطبيقياً موروثاً، 0 سمات محلية.
- `docs/كشف-Video/inherited.md:12-21`: 46 موروثاً، 10/10 `Video extends Entity`.
- **مطابقة العدّ:** 49 عضواً هنا = 16 عضواً في `Entity` + 5 سمات + 25 من السمة + 3 scopes، وهو نفس تفكيك `Manuscript/inherited.md §0`.

### دليل 5 — فحص الملفات المثالية (3/4+)

عدّ آلي لكتل `$fillable` والدوال في الملفات الخمسة:
- مفاتيح 4/4: `title`, `slug`, `status`, `description`, `cover_path`, `file_path`, `created_at`, `updated_at`.
- مفاتيح 3/4: `code` (Manuscript + Audio + Video؛ غائب عن Book).
- دوال 2/4: `getDurationAttribute`, `setDurationAttribute` (Audio + Video).
- **0 دوال في 3/4 أو أكثر.**

التفصيل في `الحد-الفاصل.md §1`.

---

## 4) الحدّ الفاصل — 0 مرشحين

| التصنيف | العدد | أمثلة |
|---|---:|---|
| يبقى في الابن | 10 مجموعات | `$table`، إعلان `$fillable`، `getDisplayNameAttribute`، `topics`، 19 عضواً توافقياً، دوال المدة، docblocks، `namespace` |
| ينتقل إلى `Entity` | **0** | لا شيء |
| يجب ألا ينتقل | 9 مجموعات | `$table`، `$fillable` كخاصية، `code` (3/4)، `duration_ms`/`format` (2/4)، دوال المدة، docblocks، `created_at`/`updated_at` |

**سبب الصفر:** كل مشترك عند عتبة 3/4 هو إمّا قيمة مختلفة (`$table`)، أو خاصية مُظلَّلة (`$fillable`)، أو مفتاح لا يعمل بعد التظليل. نقل المفاتيح `status`/`description`/`cover_path`/`file_path` بلا `mergeFillable` في كل ابن = صفر أثر. الشرط المستقبلي موثّق في `الحد-الفاصل.md §2-ب` ولا يُنفَّذ في هذه المهمة.

---

## 5) الملفات والتحقق

| الملف | الحجم/العدد |
|---|---|
| `docs/المصفوفة-العائلية/inheritance.csv` | 236 صفاً + رأس = 237 سطراً |
| `docs/المصفوفة-العائلية/الحد-الفاصل.md` | هذا التحليل |
| `docs/المصفوفة-العائلية/agents/F1/report.md` | هذا التقرير |

**تحقق آلي منفّذ:**

```text
rows = 236
classification = {موروث: 190, مظلَّل: 10, خاص: 36}
empty_cells = 0
model_counts = {Book:54, Manuscript:70, Audio:58, Video:54}
```

**صيانة:** لم يُنفَّذ أي `rm` أو حذف؛ كُتبت الملفات الثلاثة فقط. `members-index.csv` والكشوف والكود بقيت بايتاً ببايت دون تغيير.

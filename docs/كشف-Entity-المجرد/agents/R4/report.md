# R4 — تقرير الوكيل: سمات `App\Models\Entity` المجرّد

**التاريخ:** 2026-12-01 · **النطاق:** 5 سمات فقط · **القيود:** بلا فتح أي وارث، بلا تعديل أي مستودع.

## 1) ما نُفّذ

1. جرد تاريخي كامل لملفي السمتين المحليتين عبر `zaidd.git` و`hassan.git` و`postgre.git` (كل المراجع، بلا rename).
2. إزالة التكرار بالـblob hash: **18 صفًا (repo×blob) → 10 blobs فريدة**.
3. استخراج الدوال **النشطة** بـ`token_get_all` (لا يُحتسب ما داخل `/* */`)، ومقارنة النسخ بـ`diff -u`.
4. قراءة `vendor` المثبّت وتحديد Laravel `v12.74.0` من `composer.lock:1527-1528`.
5. ربط كل سمة بما يعتمده `Entity`: `nodes()`، الكاش، الحذف الناعم، UUID.
6. إعادة التحقق من مخرجات R4 السابقة في `/tmp/opencode/entity-scope/agents/R4/` من المصدر مباشرة.

## 2) الأعداد النهائية

| السمة | عدد النسخ الفريدة (blobs) | التوزيع | الحالة |
|---|---|---|---|
| `App\Traits\HasPolymorphicRelations` | **9** | zaidd 5 · hassan 6 · postgre 4 | نشطة (25 دالة) |
| `App\Traits\HasCommonScopes` | **1** | blob واحد في الثلاثة | شبه خاملة (3 scopes) |
| `HasFactory` (Laravel 12.74.0) | — (تبعية) | vendor مثبّت | موروثة |
| `SoftDeletes` (Laravel 12.74.0) | — | vendor مثبّت | نشطة |
| `HasUuids` (Laravel 12.74.0) | — | vendor مثبّت | نشطة |

- إجمالي blobs الفريدة: **10**؛ إجمالي الصفوف التاريخية: **18**.
- نسخ `Entity.php` المفحوصة: **11/11**، وكلها تحمل السمات الخمس نفسها منذ أول كوميت → **لا سمة تاريخية سادسة**.
- النسخة المثبّتة في مشروع العمل = `8621b566…` (V09، 2026-11-30، postgre `651b24e291`) و`0e28b1d9…` للـscopes.

## 3) أهم 3 تغييرات

1. **V02 — 2025-12-28 (`4b9a8873`):** نقل `versions/authors/bookers` إلى السمة (+3 علاقات +3 استيرادات). أول توسّع حقيقي في مسؤولياتها.
2. **V04 → V08 — 2026-01-12 (`6d387f5d`) ثم 2026-10-13 (`8659439f`):** تعطيل `reviews/favourites/searchTerms/views` بالتعليق ثم حذفها نهائيًا مع استيراد `Review`. النتيجة: `Entity` ما زال يستدعي `reviews()` في `getCachedWithRelations()` و`getCachedStats()` → **عطل كامن مؤكد** (لا استدعاءات حالية لهذين المسارين في `app/`).
3. **V06 — 2026-09-30 (`f495c3fd`):** تحويل `contents()` من `hasMany(EntityContent)` (MongoDB) إلى `nodes()` (PostgreSQL ContentNode). ربط معماري مباشر بين السمة و`Entity::nodes()`، ولم تُدمج `assignments()` (بقيت على فرع IndexedDB).

**تغيير رابع جدير بالذكر:** V09 (2026-11-30) استبدل `withTimestamps()` بـ`withPivot('created_at')` في `tags()/categories()` — يغيّر سلوك `attach()`.

## 4) الاعتمادات غير المحققة

| # | الاعتماد | الأثر | الدليل |
|---|---|---|---|
| 1 | `reviews()` غير معرّفة | `BadMethodCallException` في مساري الكاش (كامن: لا استدعاءات حالية في `app/`) | `Entity.php:155,171` |
| 2 | مفاتيح كاش Entity لا تطابق مفاتيح `EntityCacheObserver` | كاش قديم لا يُبطَل: `static::class`/`getMorphClass()` مقابل `class_basename` | `Entity.php:140,152,164` vs `EntityCacheObserver.php:144-146` |
| 3 | `$dates = ['deleted_at']` | خاصية مهملة في Laravel 12 (لا تحويل ولا ضرر) | `Entity.php:39` + `HasAttributes::getDates()` |
| 4 | `scopePopular` no-op و`scopeActive` مكرّر لـSoftDeletingScope | لا استدعاءات في `app/` | `HasCommonScopes.php:7-21` |
| 5 | `getSupportedEntityTypes()` ثابت على 4 أنواع | كيانات جديدة خارج accessors الوسوم | `HasPolymorphicRelations.php:111-119` |
| 6 | `contents()` → `Entity::nodes()` | اعتماد عكسي (السمة على النموذج) | السمة:255-258 |
| 7 | `Favourite/SearchTerm/View` بلا استيراد في النسخ القديمة | خطأ كامن تاريخي فقط | V01–V03 |

## 5) التحقق من مخرجات R4 السابقة

- الصفوف 18/18، blobs 10/10، توزيع (5/6/4) و(1)، Laravel 12.74.0، و25 دالة نشطة: **كلها مطابقة**.
- أُضيف: فصل «أول ظهور عالمي» عن «أول ظهور داخل المستودع» (يصحّح قراءة V06)، إثبات السمات بـReflection، وتوثيق عدم تطابق الكاش، وإثبات أن `$dates` مهملة.
- لا تعارضات جوهرية؛ الإضافات تدقيقية.

## 6) الملفات

- `docs/كشف-Entity-المجرد/traits.md`
- `docs/كشف-Entity-المجرد/traits-evolution.csv` (18 صفًا)
- `docs/كشف-Entity-المجرد/agents/R4/report.md`

## 7) الأدلة (≥3)

1. `git log --all --follow --raw --no-renames -- app/Traits/HasPolymorphicRelations.php app/Traits/HasCommonScopes.php` في المستودعات الثلاثة (E1–E2).
2. `git cat-file -p <blob> | sha256sum` و`git cat-file -s` لكل النسخ + `diff -u` بينها (E3–E5).
3. `git for-each-ref --contains <commit>` لتحديد المراجع، ومنها إثبات أن V05 على `IndexedDB` فقط (E6).
4. `php -r 'ReflectionClass(...)->getTraits()'` = الخمسة حصرًا (E7).
5. `composer.lock:1527-1528` + `sha256sum vendor/.../{HasFactory,SoftDeletes,HasUuids}.php` (E9–E10).
6. مخططات `books`/`content_nodes` تثبت `uuid` و`deleted_at` و`entity_id` (E11).

**ملاحظة امتثال:** المستودعات المرجعية الثلاثة bare؛ لم يُنفَّذ فيها سوى أوامر قراءة، ولم يُعدَّل أي ملف في مشروع العمل خارج `docs/`.

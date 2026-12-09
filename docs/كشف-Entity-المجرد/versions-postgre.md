# النسخ التاريخية للنموذج المجرد `app/Models/Entity.php` — EntityPostgre

**الوكيل:** R3
**تاريخ التحقق:** 2026-12-01
**المستودع:** `/home/z/Documents/0-project/.git-refs/entity/postgre.git` (bare)
**المسار:** `app/Models/Entity.php` فقط
**النطاق:** المراجع السبعة داخل هذا المستودع؛ لم يُفتح أي وارث (Book / Manuscript / Audio / Video) ولم يُعدَّل أي مستودع.

> كل الأرقام أدناه أُعيد استخراجها من Git مباشرة في هذه الجلسة، ولم تُنقل من أي تقرير سابق.

---

## 1. حصر المراجع وحضور الملف

```bash
git -C <repo> for-each-ref --format='%(refname:short)|%(objectname)|%(committerdate:iso-strict)' refs/heads
git -C <repo> ls-tree <ref> -- app/Models/Entity.php
```

| # | المرجع | commit الطرف | تاريخ الطرف | الملف موجود؟ | blob الطرف |
|---|---|---|---|---|---|
| 1 | `EntityAISDK` | `2f40a1df4e8cb2eb592329fd3d09112acad7af68` | 2026-11-27 18:31:00 +03:00 | نعم | `4c1d893d4911e6110c17a5d25dc8d58956d30c1a` |
| 2 | `EntityAdapter` | `1d8e483c772abe9762e934b19bcba6f491ce1625` | 2026-11-30 15:55:59 +03:00 | نعم | `0ad16f6200d89b4ccbc8568e76e48fc9e90103de` |
| 3 | `EntityAuth` | `84f20b7372dbfdb4ac8a0cb70afdd08492c4eefd` | 2026-10-06 20:11:57 +03:00 | نعم | `4c1d893d4911e6110c17a5d25dc8d58956d30c1a` |
| 4 | `EntityFront` | `7e5639e31f760ff9bb2dacc32f6ebf2d5b3797ec` | 2026-10-13 19:37:02 +03:00 | نعم | `4c1d893d4911e6110c17a5d25dc8d58956d30c1a` |
| 5 | `EntityRefactor` | `82d03e8cf79a53bc0e2c43225c90cc4598e68360` | 2026-10-17 16:30:12 +03:00 | نعم | `4c1d893d4911e6110c17a5d25dc8d58956d30c1a` |
| 6 | `entity-storage` | `f15fd8885157c6df7afda1614d20d5afeee247eb` | 2026-10-04 19:46:16 +03:00 | نعم | `4c1d893d4911e6110c17a5d25dc8d58956d30c1a` |
| 7 | `main` | `7e5639e31f760ff9bb2dacc32f6ebf2d5b3797ec` | 2026-10-13 19:37:02 +03:00 | نعم | `4c1d893d4911e6110c17a5d25dc8d58956d30c1a` |

**النتيجة:** 7 مراجع، و7/7 تحتوي الملف. لا يوجد أي مرجع بلا الملف.
ستة مراجع تشير إلى `4c1d893…`، ومرجع واحد (`EntityAdapter`) يشير إلى `0ad16f6…`.

### تأكيد EntityAdapter

```text
refs/heads/EntityAdapter = 1d8e483c772abe9762e934b19bcba6f491ce1625   ✓ مطابق للمطلوب
1d8e483:app/Models/Entity.php = 0ad16f6200d89b4ccbc8568e76e48fc9e90103de
651b24e (مصدر v3) سلف مباشر لـ1d8e483 ✓
HEAD في /home/z/Documents/0-project/EntityAdapter = 1d8e483c772abe9762e934b19bcba6f491ce1625
git hash-object app/Models/Entity.php = 0ad16f6200d89b4ccbc8568e76e48fc9e90103de
sha256 ملف العمل = 450f0960f55f82513e6c2c07caa034e9179987e26e549e8ff80dc3cb128a9d77
```

---

## 2. تعداد الـblobs وإزالة التكرار

```bash
git rev-list --all --objects | grep -E 'app/Models/Entity\.php$' | sort
git rev-list --all --objects | grep -E 'app/Models/Entity\.php$' | awk '{print $1}' | sort -u
```

مخرج التعداد الكامل (3 كائنات فقط، بلا تكرار أصلاً):

```text
0ad16f6200d89b4ccbc8568e76e48fc9e90103de app/Models/Entity.php
1f191704e3359f39e8df319bea22c0a574d54296 app/Models/Entity.php
4c1d893d4911e6110c17a5d25dc8d58956d30c1a app/Models/Entity.php
```

كل الكائنات من النوع `blob`؛ لا كائنات شجرة أو commit تحمل المسار نفسه. **عدد النسخ الفريدة = 3.**

---

## 3. جدول النسخ

| النسخة | blob | LOC | bytes | sha256 | أول ظهور (commit) | التاريخ | نوع التغيير | diff عن السابق |
|---|---|---:|---:|---|---|---|---|---|
| v1 | `1f191704e3359f39e8df319bea22c0a574d54296` | 138 | 4222 | `65bb16d16f2c3b85ba83918b424239903d8910e6257918bc25d145be9014beed` | `5563536aef9c83bf8725cd298f7867776f52e5c1` | 2026-10-04 00:18:50 +03:00 | create | — (أول إدخال) |
| v2 | `4c1d893d4911e6110c17a5d25dc8d58956d30c1a` | 166 | 4979 | `bd55fd959014078c7bf02c46962daaf035b165ba598d0843882f8464777e3a02` | `f15fd8885157c6df7afda1614d20d5afeee247eb` | 2026-10-04 19:46:16 +03:00 | modify | `+29/−1` (LOC 138→166، bytes 4222→4979) |
| v3 | `0ad16f6200d89b4ccbc8568e76e48fc9e90103de` | 179 | 5545 | `450f0960f55f82513e6c2c07caa034e9179987e26e549e8ff80dc3cb128a9d77` | `651b24e291274e0cf07ebb4aef2a527e25776812` | 2026-11-30 00:28:39 +03:00 | modify | `+15/−2` (LOC 166→179، bytes 4979→5545) |

**أقدم نسخة:** v1 — `1f19170`، 138 سطراً، أول ظهور `5563536` بتاريخ 2026-10-04.
**أحدث نسخة:** v3 — `0ad16f6`، 179 سطراً، أول ظهور `651b24e` بتاريخ 2026-11-30.

### المراجع الحاوية لكل نسخة

| النسخة | موجودة في تاريخ | موجودة عند الطرف |
|---|---|---|
| v1 `1f19170` | EntityAISDK، EntityAdapter، EntityAuth، EntityFront، EntityRefactor، entity-storage، main | — (لا فرع ينتهي عندها) |
| v2 `4c1d893` | EntityAISDK، EntityAdapter، EntityAuth، EntityFront، EntityRefactor، entity-storage، main | EntityAISDK، EntityAuth، EntityFront، EntityRefactor، entity-storage، main |
| v3 `0ad16f6` | EntityAdapter | EntityAdapter |

الطريقة: `git log <ref> --find-object=<blob> -- app/Models/Entity.php` و`git rev-parse <ref>:app/Models/Entity.php`.

---

## 4. تفصيل كل نسخة

### v1 — `1f19170` (138 سطراً / 4222 بايت)

commit الإنشاء: `5563536aef9c83bf8725cd298f7867776f52e5c1`
الرسالة: «نسخة عند آخر تعديل في entity-postgres ك أساس جديد»
المؤلف: Hassan-Razhei — 2026-10-04 00:18:50 +03:00

المحتوى:

- `abstract class Entity extends Model` في `namespace App\Models`.
- السمات: `HasFactory`, `SoftDeletes`, `HasPolymorphicRelations`, `HasCommonScopes`, `HasUuids`.
- `$fillable = ['title', 'slug']` و`$dates = ['deleted_at']`.
- `booted()`:
  - `saving`: توليد `slug` فقط عند الفراغ عبر `SlugHelper::generate($title)` مع بديل `Str::uuid()`.
  - `deleting`: حذف `nodes()` تسلسلياً؛ `forceDelete` عند الحذف النهائي وإلا `delete`.
- العلاقات: `nodes()` = `morphMany(ContentNode::class, 'entity')->orderBy('order')`، و`children()` alias لها.
- `getRouteKeyName()` = `slug`.
- `$appends = ['type', 'formatted_serial_number']` مع accessors: نوع الصنف و`#00000` للرقم التسلسلي.
- كاش: `getCached` (ساعة)، `getCachedWithRelations` (ساعة، يحمّل tags/categories/activities/comments/reviews)، `getCachedStats` (30 دقيقة).
- Docblock يوثّق `id,title,slug,serial_number,created_at,updated_at,deleted_at,file_path,duration,type,formatted_serial_number`.

**diff عن السابق:** لا يوجد؛ هذا أول إدخال للمسار في المستودع (حدث `A` وحيد وفق `--diff-filter=A`).

### v2 — `4c1d893` (166 سطراً / 4979 بايت)

commit: `f15fd8885157c6df7afda1614d20d5afeee247eb`
الرسالة: «تكامل منظومة الوسائط: مواءمة واجهات العرض والروابط التلقائية وحزمة الاختبارات الشاملة»
المؤلف: Hassan-Razhei — 2026-10-04 19:46:16 +03:00
الأب: `30d8412ba2a8cc7c1fa3fd58decfa275c3240fff` (ملفه هو v1 نفسه، لذا لا يضيف نسخة).

**diff:** `+29/−1`.

- تعديل `$appends` إلى `['type', 'formatted_serial_number', 'cover_url', 'file_url']`.
- إضافة `getCoverUrlAttribute(): ?string`: يقرأ `cover_path`؛ يعيد `null` عند الفراغ، والمسار كما هو إن بدأ بـ`http://`/`https://`، وإلا `Storage::disk('media')->url($path)`.
- إضافة `getFileUrlAttribute(): ?string`: نفس المنطق على `file_path`.

لا تغيير في السمات أو العلاقات أو الـhooks أو دوال الكاش.

### v3 — `0ad16f6` (179 سطراً / 5545 بايت)

commit: `651b24e291274e0cf07ebb4aef2a527e25776812`
الرسالة: «مواءمة المصانع والنماذج مع المخطط الجديد وإصلاح البحث والنسخ»
المؤلف: ZaiddCloud — 2026-11-30 00:28:39 +03:00
الأب: `67e69f1a53c1b6a2a7ee821f565a3fc97c5bad11`

**diff:** `+15/−2`.

- شرط الـ`saving` أصبح `empty($entity->slug) || $entity->isDirty('title')`.
- توليد `$base` ثم `$slug`، وحلقة تفرّد تُلحق `-2` ثم `-3`… عند التصادم.
- استثناء السجل الحالي عند التحديث عبر `when($entity->exists, fn ($q) => $q->whereKeyNot($entity->getKey()))`.
- إضافة تعليق توضيحي عربي فوق المنطق.

لا تغيير في الحقول أو السمات أو العلاقات أو الـaccessors أو الكاش.

---

## 5. سلاسل التحقق (أدلة)

| # | الدعوى | الأمر | النتيجة |
|---|---|---|---|
| E1 | 7 مراجع وكلها تحتوي الملف | `git ls-tree <ref> -- app/Models/Entity.php` | 7/7 موجود |
| E2 | 3 blobs فريدة | `rev-list --all --objects` + `sort -u` | 3 |
| E3 | EntityAdapter = `1d8e483…` | `git rev-parse refs/heads/EntityAdapter` | مطابق |
| E4 | الأحجام والبصمات | `cat-file -s/-p` + `wc -l` + `sha256sum` | الجدول أعلاه |
| E5 | أول ظهور/الإزالة | `git log --all --find-object=<blob>` | v1@5563536، v2@f15fd88، v3@651b24e |
| E6 | لا rename/copy | `git log --all --follow --diff-filter=RC --summary` | مخرج فارغ |
| E7 | تطابق ملف العمل | `git hash-object` + `sha256sum` في EntityAdapter | `0ad16f6` / `450f096` |

---

## 6. ملاحظات وحدود

- التحليل محصور في `postgre.git` والمسارات السبعة؛ لم تُستخدم أي شبكة ولم يُقرأ أي مستودع آخر كدليل.
- `30d8412` ليس طرف فرع محلي، لكنه سلف `f15fd88` وملفه v1؛ لا يغيّر عدد النسخ.
- `EntityFront` و`main` متطابقان (`7e5639e`).
- العلاقات `tags/categories/activities/comments/reviews` مُستدعاة في الكاش لكنها غير معلنة في هذا الملف؛ تعريفها في `HasCommonScopes`/`HasPolymorphicRelations` خارج نطاق هذه الدراسة.
- `cover_path` غير مذكور في docblock رغم استخدامه في v2/v3.
- لم يُعدَّل أي ملف أو مرجع داخل أي مستودع؛ جميع المخرجات ملفات توثيق جديدة فقط.

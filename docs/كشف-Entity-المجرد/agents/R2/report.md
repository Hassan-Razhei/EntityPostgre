# تقرير الوكيل R2 — كشف `app/Models/Entity.php` المجرّد

- **المستودع:** `Hassan-Razhei/Entity`
- **المصدر المحلي:** `/home/z/Documents/0-project/.git-refs/entity/hassan.git` (bare، 14 مرجعاً)
- **المسار المدروس:** `app/Models/Entity.php` فقط
- **الوضع:** قراءة فقط. لا شبكة، لا تعديل على أي مستودع، ولا فتح لأي وارث (Book / Manuscript / Audio / Video).
- **الحالة:** مكتمل — أُعيد اشتقاق النتائج من الصفر ولم تُعتمد مخرجات سابقة.

## 1. النتائج

| المقياس | القيمة |
|---|---|
| المراجع الكلية | **14** (9 فروع + 5 وسوم) |
| مراجع تحتوي الملف عند طرفها | **14/14** |
| commits لمست المسار | **9** |
| blobs فريدة للملف | **9** (لا تكرار) |
| أقدم نسخة | `V1` = `597eb2993a31cb02c2634ae731a11576d81b3fc6` — 2025-12-26 — `4434edff5abdf9225e409dcb59f201699fb7f884` |
| أحدث نسخة | `V9` = `1f191704e3359f39e8df319bea22c0a574d54296` — 2026-09-30 — `ddf0011267482f68a8d81c7326939c00fa554008` |
| نطاق الحجم | 2740–4222 بايت، 92–138 سطراً |
| الملف الوحيد خارج master | V9، حصرياً على `EntityPostgre` |

### تسلسل النسخ

| # | blob | LOC | bytes | أول ظهور | الفرع/الوسم عند الطرف |
|---|---|---|---|---|---|
| V1 | `597eb299` | 92 | 2796 | 2025-12-26 | v1.0.0–v1.0.3 |
| V2 | `a5678fe0` | 94 | 2765 | 2025-12-27 | — |
| V3 | `a669731c` | 92 | 2740 | 2025-12-27 | — |
| V4 | `e45a828b` | 99 | 2954 | 2025-12-28 | editor, Basics |
| V5 | `622f0d36` | 110 | 3332 | 2026-01-12 | — |
| V6 | `475ee364` | 112 | 3425 | 2026-01-12 | — |
| V7 | `730ca9bf` | 114 | 3493 | 2026-01-12 | BookContents, BookEditor, technologies |
| V8 | `f39cd9d9` | 114 | 3517 | 2026-01-26 | master, TechEnhance, IndexedDB, Reader |
| V9 | `1f191704` | 138 | 4222 | 2026-09-30 | EntityPostgre |

### تطور السلوك

1. **V1:** الـslug مولّد بكود مُعلَّق داخل `boot()`؛ لا توليد فعلي.
2. **V2:** تفعيل `saving` لتوليد الـslug عند الإنشاء أو تغيير العنوان، وإضافة `getRouteKeyName() = 'slug'`.
3. **V3:** `boot()` → `booted()`، توليد فقط عند الفراغ مع fallback إلى UUID.
4. **V4:** إضافة `$appends` و`formatted_serial_number` (`#00001`).
5. **V5–V7:** PHPDoc (`@property`, `@mixin`) وتعطيل إحصاءات views/favourites/avg rating؛ لا تغيير جوهري في المنطق.
6. **V8:** استبدال `Str::slug` بـ`SlugHelper::generate` (دعم cross-db).
7. **V9 (EntityPostgre):** `nodes()` morphMany إلى `ContentNode` مرتبة بـ`order` + `children()` alias + `deleting` hook يحذف العقد (force عند الحذف النهائي).

## 2. الأدلة (أعيد تنفيذها جميعاً)

### دليل 1 — حصر المراجع وفحص وجود الملف

```console
$ git --git-dir=... for-each-ref --format='%(refname)|%(objecttype)|%(objectname)'
refs/heads/BookContents|commit|5693b5ca2f794089d006ef4e18a9058b66e2274a
refs/heads/BookEditor|commit|5693b5ca2f794089d006ef4e18a9058b66e2274a
refs/heads/EntityPostgre|commit|0506ca55532f8bc6af55787897f932b9670df06f
refs/heads/IndexedDB|commit|2a497df1e2007b4496d224f9e782b367a64a3e65
refs/heads/Reader|commit|4ef1968d08144bcc4a08025e352313292f99ba7b
refs/heads/TechEnhance|commit|609edf73ce5e1ab1a903124406c38d66d834163b
refs/heads/editor|commit|d5429c4a501b3a944ddfba8d981f81888d05ea9c
refs/heads/master|commit|609edf73ce5e1ab1a903124406c38d66d834163b
refs/heads/technologies|commit|13317d67612bebcac393c821f9d27b7d6d046e70
refs/tags/Basics|commit|686e7cae1cd9f6ed96cccc8a874d7be457b7e36b
refs/tags/v1.0.0|tag|9c8e02ce3a1bafddb966ed8d113e8a793446b70e
refs/tags/v1.0.1|commit|73fd6461daa0c6b69e31e6d1fa2c7b8f65cca9f3
refs/tags/v1.0.2|commit|99f74244e73a8ae0222bbe56767a2cefafdeb24a
refs/tags/v1.0.3|commit|fa85dec71301a00c01f71adf395eccd39a166f1f

# فحص كل مرجع (مفكوكاً للوسم):
refs/heads/BookContents HAS 730ca9bf268815027139e5b783606481d9a232ef
refs/heads/BookEditor   HAS 730ca9bf268815027139e5b783606481d9a232ef
refs/heads/EntityPostgre HAS 1f191704e3359f39e8df319bea22c0a574d54296
refs/heads/IndexedDB    HAS f39cd9d9d0426cc6f18970507dfbe0f898823980
refs/heads/Reader       HAS f39cd9d9d0426cc6f18970507dfbe0f898823980
refs/heads/TechEnhance  HAS f39cd9d9d0426cc6f18970507dfbe0f898823980
refs/heads/editor       HAS e45a828b145b0589c009c590a8a05b3cec946f80
refs/heads/master       HAS f39cd9d9d0426cc6f18970507dfbe0f898823980
refs/heads/technologies HAS 730ca9bf268815027139e5b783606481d9a232ef
refs/tags/Basics        HAS e45a828b145b0589c009c590a8a05b3cec946f80
refs/tags/v1.0.0        HAS 597eb2993a31cb02c2634ae731a11576d81b3fc6
refs/tags/v1.0.1        HAS 597eb2993a31cb02c2634ae731a11576d81b3fc6
refs/tags/v1.0.2        HAS 597eb2993a31cb02c2634ae731a11576d81b3fc6
refs/tags/v1.0.3        HAS 597eb2993a31cb02c2634ae731a11576d81b3fc6
```

### دليل 2 — تعداد الـblobs وعزلها

```console
$ git rev-list --all --objects -- app/Models/Entity.php | wc -l
46                      # commits + trees + blobs، وليس 46 نسخة
$ git log --all --format='%H' -- app/Models/Entity.php | wc -l
9                       # كل commit لم يلمس الملف إلا مرة بblob جديد
$ # rev-parse <commit>:<path> لكل commit من الـ9 → 9 معرفات فريدة
597eb299...  a5678fe0...  a669731c...  e45a828b...  622f0d36...
475ee364...  730ca9bf...  f39cd9d9...  1f191704...
```

```console
blob         size  lines  sha256
597eb299...  2796   92    525c663cc444afac6a8e61a9e7fe96ad75d193cbf2fb72c72f2071a5a19cebb3
a5678fe0...  2765   94    b67ff2aee28e0bb45f83244e82c63133011292877c21ce1e40c2bd192fdfa171
a669731c...  2740   92    8f311c2d9b30121c92829929d75848e173d54977a2452f7ad91ee9e85608a965
e45a828b...  2954   99    573e16cede1edaef0cbdf6436a04bc9bf40012e9059c9b8a3568aacecd306045
622f0d36...  3332  110    1c8595bc14cebe6b605f8ed74b520b2714a18c605daa8e1bfac0f6918d1327a0
475ee364...  3425  112    516abed14ef20106cbac5bd2a8f19c06bec3c736e8613e4b36cc9c7b08712d38
730ca9bf...  3493  114    05bd838da8218aaf0b0d69752334d91ecff0bc5a74a48992be5ef409ba263451
f39cd9d9...  3517  114    fb63d5641a23957bf59c23cd8c53d0e730c3580863e7177c1a0d6f7c0cb77895
1f191704...  4222  138    65bb16d16f2c3b85ba83918b424239903d8910e6257918bc25d145be9014beed
```

### دليل 3 — `EntityPostgre` هو حامل V9 وحده

```console
$ git merge-base --is-ancestor ddf0011... refs/heads/EntityPostgre; echo $?
0
$ git for-each-ref --contains ddf0011... --format='%(refname)'
refs/heads/EntityPostgre

$ # diff V8 → V9 (24 إضافة، 0 حذف، hunk واحد)
+ static::deleting(function ($entity) { ... nodes()->forceDelete()/delete() ... });
+ public function nodes() { return $this->morphMany(ContentNode::class, 'entity')->orderBy('order'); }
+ public function children() { return $this->nodes(); }
```

### دليل 4 — لا rename/delete

```console
$ git log --all --follow --diff-filter=AR --summary -- app/Models/Entity.php
4434edff... Initial commit
 create mode 100644 app/Models/Entity.php
# لا سطور rename أو delete بعدها
```

## 3. التحقق من المخرجات السابقة

وُجدت مخرجات R2 سابقة في `/tmp/opencode/entity-scope/agents/R2/` (JSON + MD + 9 ملفات `.php` + `all.diff`). لم تُعتمد، وأُعيد الحساب من الـbare repo. النتيجة:

- تطابق تام في: عدد المراجع (14)، عدد الـblobs (9)، LOC، bytes، sha256، commit الظهور، وتاريخه.
- المخرجات السابقة كانت تشير إلى bare clone في مسار آخر (`/tmp/opencode/entity-scope/hassan.git`) وكانت تتحدث عن `git fetch`؛ هذا التقرير لا يعتمد على ذلك ولا على أي شبكة.
- أُضيف هنا: المراجع الحاوية تاريخياً لكل نسخة، وrefs التي طرفها على كل نسخة، وdiff stats وpatches كاملة، وتدقيق `EntityPostgre` وV9.

## 4. القيود

- النطاق هو المراجع المشار إليها (14). لا فحص لـreflog أو dangling objects لأن المطلوب تاريخ المراجع.
- لم يُقرأ أي ملف آخر غير `app/Models/Entity.php` من كائنات git.
- LOC = عدد أسطر الملف؛ كل النسخ UTF-8/LF بلا CRLF.

## 5. الملفات المكتوبة

- `docs/كشف-Entity-المجرد/blobs-hassan.json` — 9 نسخ + 14 مرجعاً + patches.
- `docs/كشف-Entity-المجرد/versions-hassan.md` — التقرير التفصيلي العربي.
- `docs/كشف-Entity-المجرد/agents/R2/report.md` — هذا الملف.

# تقرير R1 — كشف `app/Models/Entity.php` المجرد (ZaiddCloud/Entity)

## الخلاصة التنفيذية

| البند | القيمة |
|---|---|
| عدد المراجع | **13** (8 فروع + 5 وسوم) |
| مراجع يحتوي الملف | **13/13** |
| عدد blobs الفريدة تاريخياً | **8** |
| أقدم إصدار | `597eb2993a31` — `4434edff5abd` — 2025-12-26 (Initial commit) |
| أحدث إصدار | `f39cd9d9d042` — `1a0aefa0b8d1` — 2026-01-26 |
| مدى LOC | 92 → 114 |
| مدى الحجم | 2796 → 3517 bytes |

- الملف `abstract class Entity extends Model` في كل الإصدارات الثمانية، بلا استثناء.
- الـ traits ثابتة عبر التاريخ: `HasFactory, SoftDeletes, HasPolymorphicRelations, HasCommonScopes, HasUuids`.
- **لم يُفتح أي وارث** (Book / Manuscript / Audio / Video)، ولم يُعدّل أي مستودع. كل القراءة من `Entity.php` داخل المستودع المرجعي فقط.

## التحقق من العمل السابق (غير موثوق افتراضاً)

وُجدت مخرجات سابقة في `/tmp/opencode/entity-scope/agents/R1/`:
- `blobs-zaidd.json` و`versions-zaidd.md`.
- قيمها: `refs_total=13`, `unique_blobs=8`, LOC 92–114، ونفس الأحجام الثمانية.

أعدتُ توليد كل شيء من الصفر من المصدر `.git-refs/entity/zaidd.git`. **النتائج متطابقة** في العدد والأحجام، لكن العمل السابق كان يشير إلى `local_path=/tmp/opencode/entity-scope/zaidd.git` (مسار مختلف)، كما أن استدعاء `--contains` كان مضلّلاً في تحقيقي الأول؛ لذلك بُنيت مصفوفة «refs الحاوية» نهائياً عبر `git rev-list <ref> -- app/Models/Entity.php` لكل مرجع، لا عبر `--contains`.

## الأدلة (5 أدلة)

### دليل 1 — حصر المراجع: 13 مرجعاً

```console
$ git for-each-ref --format='%(refname)|%(objecttype)|%(objectname)'
refs/heads/BookContents|commit|5693b5ca2f794089d006ef4e18a9058b66e2274a
refs/heads/BookEditor|commit|5693b5ca2f794089d006ef4e18a9058b66e2274a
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
```

### دليل 2 — وجود الملف في كل مرجع: 13/13

```console
$ for r in $(git for-each-ref --format='%(refname)'); do
    c=$(git rev-parse "$r^{commit}")
    git cat-file -e "$c:app/Models/Entity.php" && echo "OK $r"
  done | wc -l
13
```

نموذج التحقق من الـ blobs عند الـ tips:

```console
refs/heads/BookContents|5693b5ca…|3493|730ca9bf268815027139e5b783606481d9a232ef
refs/heads/IndexedDB   |2a497df1…|3517|f39cd9d9d0426cc6f18970507dfbe0f898823980
refs/heads/TechEnhance |609edf73…|3517|f39cd9d9d0426cc6f18970507dfbe0f898823980
refs/heads/editor      |d5429c4a…|2954|e45a828b145b0589c009c590a8a05b3cec946f80
refs/tags/v1.0.0      |99296e9a…|2796|597eb2993a31cb02c2634ae731a11576d81b3fc6
```

### دليل 3 — عزل blobs المسار وعدّها: 8

```console
$ git rev-list --all --objects | awk '$2=="app/Models/Entity.php"'
f39cd9d9d0426cc6f18970507dfbe0f898823980 app/Models/Entity.php
730ca9bf268815027139e5b783606481d9a232ef app/Models/Entity.php
475ee36438ea3a795ea48d45fa5cf39188cc73cb app/Models/Entity.php
622f0d369324acaab636afaac0717a739baddec6 app/Models/Entity.php
e45a828b145b0589c009c590a8a05b3cec946f80 app/Models/Entity.php
a669731ce7f825538bd18d0e78da290f806cf1f4 app/Models/Entity.php
a5678fe0ab911ed666dd041094e2181c537cc98f app/Models/Entity.php
597eb2993a31cb02c2634ae731a11576d81b3fc6 app/Models/Entity.php
$ … | wc -l
8
```

> ملاحظة: `app/Models/EntityContent.php` مسار مختلف، واستُبعد تماماً. الاستعلام أعلاه يطابق العمود `$2` حرفياً.

### دليل 4 — القياسات والبصمات لكل blob

```console
$ for b in <blobs>; do git cat-file blob $b | wc -c; git cat-file blob $b | wc -l; git cat-file blob $b | sha256sum; done
597eb299…|2796 bytes|92 lines|525c663cc444afac6a8e61a9e7fe96ad75d193cbf2fb72c72f2071a5a19cebb3
a5678fe0…|2765 bytes|94 lines|b67ff2aee28e0bb45f83244e82c63133011292877c21ce1e40c2bd192fdfa171
a669731c…|2740 bytes|92 lines|8f311c2d9b30121c92829929d75848e173d54977a2452f7ad91ee9e85608a965
e45a828b…|2954 bytes|99 lines|573e16cede1edaef0cbdf6436a04bc9bf40012e9059c9b8a3568aacecd306045
622f0d36…|3332 bytes|110 lines|1c8595bc14cebe6b605f8ed74b520b2714a18c605daa8e1bfac0f6918d1327a0
475ee364…|3425 bytes|112 lines|516abed14ef20106cbac5bd2a8f19c06bec3c736e8613e4b36cc9c7b08712d38
730ca9bf…|3493 bytes|114 lines|05bd838da8218aaf0b0d69752334d91ecff0bc5a74a48992be5ef409ba263451
f39cd9d9…|3517 bytes|114 lines|fb63d5641a23957bf59c23cd8c53d0e730c3580863e7177c1a0d6f7c0cb77895
```

### دليل 5 — التاريخ خطّي و8 commits ↔ 8 blobs

```console
$ git log --reverse --format='%H|%ad|%s' --date=short -- app/Models/Entity.php
4434edff…|2025-12-26|Initial commit
fa2dd04d…|2025-12-27|Implement slug-based routing for all entities …
3f5feb2b…|2025-12-27|Consolidate migrations, update admin credentials, …
912a6928…|2025-12-28|Implement auto-incrementing serial numbers for all entities
6d387f5d…|2026-01-12|Refactor: Core Services Standardization and Model Cleanup
c2ed907a…|2026-01-12|refactor: PHPStan improvements - reduce errors from 233 to 167
1603267b…|2026-01-12|refactor: Standardize controller types and reduce PHPStan errors to 101
1a0aefa0…|2026-01-26|refactor: replace magic strings with EntityType and ContentNodeType enums, …
```

تحقق السلسلة:

```console
$ git merge-base --is-ancestor <prev> <next>   # لكل زوج متتالٍ
4434edf -> fa2dd04 YES
fa2dd04 -> 3f5feb2 YES
3f5feb2 -> 912a692 YES
912a692 -> 6d387f5 YES
6d387f5 -> c2ed907 YES
c2ed907 -> 1603267 YES
1603267 -> 1a0aefa YES
1a0aefa -> 609edf7 YES
```

## مصفوفة refs الحاوية (مبنية من `rev-list` لكل مرجع)

| blob | عدد refs | المراجع |
|---|---|---|
| `597eb299` | 13 | كل المراجع (8 فروع + Basics + v1.0.0–v1.0.3) |
| `a5678fe0` | 9 | 8 فروع + Basics |
| `a669731c` | 9 | 8 فروع + Basics |
| `e45a828b` | 9 | 8 فروع + Basics |
| `622f0d36` | 7 | كل الفروع عدا `editor` |
| `475ee364` | 7 | كل الفروع عدا `editor` |
| `730ca9bf` | 7 | كل الفروع عدا `editor` |
| `f39cd9d9` | 4 | IndexedDB, Reader, TechEnhance, master |

## خلاصة الفروق

1→2: تفعيل hook الـ slug + `getRouteKeyName=slug`.
2→3: `boot()`→`booted()`، slug عند الفراغ فقط + UUID fallback، حذف route key.
3→4: `$appends` + `formatted_serial_number` (`#00001`).
4→5: PHPDoc خصائص + تعليق عدّادات الإحصاءات (views/favourites/rating).
5→6: `@mixin Builder` ×2.
6→7: `@property file_path` و`duration` في PHPDoc فقط.
7→8: `Str::slug` → `App\Helpers\SlugHelper::generate`.

## الملفات المُنتَجة

- `docs/كشف-Entity-المجرد/blobs-zaidd.json` — البيانات الكاملة الآلية (المراجع، الـ blobs، sha256، refs الحاوية، الفروق).
- `docs/كشف-Entity-المجرد/versions-zaidd.md` — الجدول الزمني والسرد العربي.
- `docs/كشف-Entity-المجرد/agents/R1/report.md` — هذا التقرير.

## القيود الملتزم بها

- لا شبكة؛ العمل على `zaidd.git` المحلي فقط.
- لم يُفتح أي وارث (Book/Manuscript/Audio/Video) ولم يُقرأ أي ملف غير `app/Models/Entity.php` من شجرة المستودع.
- لم يُعدّل أي مستودع مرجعي؛ الكتابة فقط داخل `EntityAdapter/docs/`.

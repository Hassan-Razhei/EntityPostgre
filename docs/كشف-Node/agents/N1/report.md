# تقرير الوكيل N1 — كشف `app/Models/ContentNode.php`

> النطاق: تحديد الهدف تاريخياً واستخراج كل النسخ (blobs) عبر المستودعات المرجعية الثلاثة.
> لم يُعدَّل أي مستودع git، ولم يُفتح أي نموذج شقيق (Book/Manuscript/Audio/Video/MatnNode/QuranAyah) ككشف.
> المخرجات: `versions.json` · `evolution.csv` · `النسخ/<blob>.php` (8 ملفات) · هذا التقرير.

---

## 1. تحديد الهدف والمراجع

- **الهدف = `app/Models/ContentNode.php`**، ولا يوجد `app/Models/Node.php` في أيٍّ من المستودعات الثلاثة.
- الدليل: `git rev-list --all --objects | grep -iE 'Models/(Node|ContentNode|MatnNode)\.php'` لم يُرجع إلا `app/Models/ContentNode.php` (و`MatnNode.php` في postgre، وهو خارج النطاق).

### توزيع المراجع (34 مرجعاً)

| المستودع | عدد المراجع | وجود الملف عند الطرف | مراجع تحتوي الملف تاريخياً |
|---|---|---:|---:|
| `zaidd.git` | 13 (8 فروع + 5 وسوم) | **0** | 0 |
| `hassan.git` | 14 (9 فروع + 5 وسوم) | **1** (`refs/heads/EntityPostgre`) | 1 |
| `postgre.git` | 7 (7 فروع) | **7** | 7 |
| **المجموع** | **34** | **8** | **8** |

- **zaidd لا يحتوي الملف إطلاقاً** — لا في الطرف ولا في أي commit في تاريخه (`rev-list --all --objects` بلا أي نتيجة لـ ContentNode).
- **hassan (EntityPostgre)** يحتوي الملف في فرع `EntityPostgre` فقط، عبر 5 commits (2026-09-30 → 2026-10-02).
- **postgre** يحتوي الملف في كل الفروع السبعة، عبر 4 commits (2026-10-04 → 2026-11-30).

> إجمالي 8 refs تحمل الملف عند طرفها؛ 26 refs لا تحمله (كل zaidd + 13 من hassan).

---

## 2. حصر الـ blobs (8 فريدة — مؤكَّد)

```
hassan : 5 blobs   (84569b36, 3efc8249, 6ae17e0d, e043b46d, 90c4d209)
postgre: 4 blobs   (90c4d209, 461139fb, 356bb039, 46f2c275)
zaidd  : 0
الاتحاد = 5 + 4 − 1 (90c4d209 مشترك) = 8
```

`90c4d209` هو الجسر: طرف `hassan/EntityPostgre` (`0506ca5`) ثم أُعيد بذره كأساس مستقل في postgre (`5563536`, 2026-10-04). لهذا يظهر في 5 refs عند الطرف.

### جدول النسخ

| # | blob | LOC | bytes | sha256 (مختصر) | أول ظهور | commit | refs@tip |
|---:|---|---:|---:|---|---|---|---:|
| 1 | `84569b36715d` | 152 | 4,124 | `83a3b267…` | 2026-09-30 00:47:54 | `071fc196` (hassan) | 0 |
| 2 | `3efc824947ae` | 411 | 11,063 | `05b09c0f…` | 2026-09-30 02:28:11 | `f495c3fd` (hassan) | 0 |
| 3 | `6ae17e0d2d62` | 450 | 12,055 | `b3fe4b0f…` | 2026-10-02 00:03:00 | `0385499a` (hassan) | 0 |
| 4 | `e043b46da80b` | 450 | 12,084 | `120f4e8b…` | 2026-10-02 02:24:47 | `e5965a3b` (hassan) | 0 |
| 5 | `90c4d209ed5e` | 460 | 12,338 | `7e562b5e…` | 2026-10-02 20:18:18 | `a1929763` (hassan) | **5** |
| 6 | `461139fbf0ac` | 479 | 12,639 | `40b0cd22…` | 2026-10-13 22:11:15 | `85f84fe7` (postgre) | 0 |
| 7 | `356bb0392202` | 302 | 8,052 | `28c949d0…` | 2026-10-13 22:44:00 | `d8fd4aee` (postgre) | 2 |
| 8 | `46f2c2758689` | 345 | 10,135 | `1c80bd97…` | 2026-11-30 00:28:39 | `651b24e2` (postgre) | 1 |

- **أقدم:** `84569b36715d331a6d8789251e261aa278ac2548` — 2026-09-30، إنشاء جدول `content_nodes` الموحّد.
- **أحدث:** `46f2c27586893bb56ce5d9b6a2ed326d6e49653d` — 2026-11-30، وهو **مطابق للملف في شجرة العمل الحالية** (`sha256 = 1c80bd97…`, `HEAD:app/Models/ContentNode.php`).

---

## 3. الأجوبة المباشرة

| السؤال | الجواب | الدليل |
|---|---|---|
| `extends Model` أم `Entity`؟ | **`extends Model`** في كل النسخ الثماني، لا استثناء. | `grep -n "class ContentNode"` على الملفات الثمانية → `class ContentNode extends Model` (سطر 32 في كلٍّ منها) |
| اسم الجدول | **`content_nodes`** في كل النسخ الثماني. | `protected $table = 'content_nodes';` سطر 36 في كل نسخة |
| هل `implements INodeContract`؟ | **لا.** لا `implements` إطلاقاً في أي نسخة، ولا يوجد ملف عقد `INodeContract`/`UnifiedNodeContract` في أي من المستودعين. | `grep -nE "implements|Contract"` على النسخ الثماني → لا نتائج؛ و`rev-list --all --objects \| grep -iE 'Contracts?/.*Node\|NodeContract'` → لا نتائج |
| `$connection` صريح؟ | لا. لا تعريف `$connection` في أي نسخة (الاعتماد على الاتصال الافتراضي). | `grep -n connection` → لا نتائج |
| SoftDeletes/UUID | موجودان في كل النسخ (`HasFactory, HasUuids, SoftDeletes`). | سطر `use` داخل الصنف |
| جداول أخرى | `node_revisions` تُكتب/تُقرأ فقط في أحدث نسخة (`createVersion`/`getVersionsAttribute`). | `46f2c275:213,236` |

---

## 4. الخط الزمني للـ accessors والعقود

| النسخة | عدد `get*Attribute`/`set*Attribute` | التغيّر |
|---|---:|---|
| `84569b36` | 4 | أربعة accessors قراءة فقط من `metadata`: `start_time` · `end_time` · `folio_number` · `image_url` |
| `3efc8249` | 38 | **انفجار توافقي**: +34 accessor/mutator (content، html، blocks، json، last_editor، last_updated، description، resource_url، transcription_status، page_number، book/audio/video/manuscript_id …) |
| `6ae17e0d` | 41 | إضافة `getIdAttribute` (بجانب `get_IdAttribute`)، و`setAttribute()`/`getAttribute()` overrides، و`duration` |
| `e043b46d` | 41 | لا تغيير في الدوال؛ فقط `$appends` من 3 إلى 5 (`image_url`, `folio_number`) — +1/−1 |
| `90c4d209` | 43 | إضافة `getHtmlContentAttribute`/`setHtmlContentAttribute` وتوسيع `$appends` إلى 7 خصائص |
| `461139fb` | 43 | نقل accessors المفاتيح الأجنبية بجوار علاقات `book/audio/video/manuscript` الجديدة (إعادة ترتيب، لا إضافة صافية) |
| `356bb039` | 19 | **اختفاء 24 accessor/mutator** من الصنف ونقلها إلى `App\Traits\HasNodeMetadata` (‏−179/+2 سطراً) |
| `46f2c275` | 21 | +`setEntityTypeAttribute` و+`getVersionsAttribute` |

- **العقود:** لم تظهر أي عقوبة/عقد (`INodeContract`) في أي نسخة — لا ظهور ولا اختفاء، لأنها لم توجد أصلاً.
- **السمات:** `HasNodeMetadata` تظهر لأول مرة في `356bb039` (2026-10-13) وتبقى في `46f2c275`.
- **`$appends`:** يظهر أولاً في `6ae17e0d` بـ 3 خصائص، يتوسّع في `e043b46d` إلى 5، ثم في `90c4d209` إلى 7، ويثبت بعدها.
- **`versions`:** حقل JSON في `fillable`/`casts` من البداية حتى `356bb039`، ثم **يُحذف** في `46f2c275` لصالح جدول `node_revisions`.

---

## 5. أهم 5 تغييرات

1. **`3efc8249` — التوسّع التأسيسي (2026-09-30):** fillable من 12 → 30 حقلاً، و+260 سطراً، و34 accessor/mutator. هنا وُلد نموذج "العقدة الشاملة" الذي يخدم book/manuscript/audio/video معاً.
2. **`6ae17e0d` — توافق الهوية والسمات (2026-10-02):** إضافة `getIdAttribute` مع `get_IdAttribute`، وتجاوز `getAttribute/setAttribute` لتمرير المفاتيح القديمة، وإضافة `duration`. هذا أول تدخّل على مستوى Eloquent نفسه.
3. **`461139fb` — علاقات مباشرة (2026-10-13):** إضافة `book()` · `audio()` · `video()` · `manuscript()` كـ `belongsTo(..., 'entity_id')` بجانب `morphTo()`، مع accessors المفاتيح الأجنبية (+66/−47).
4. **`356bb039` — استخراج السمات (2026-10-13):** نقل 24 accessor/mutator إلى `HasNodeMetadata`، فانخفض الملف من 479 إلى 302 سطراً (−179/+2). أكبر انخفاض في تاريخ الملف.
5. **`46f2c275` — الإصدارات والمخطط الجديد (2026-11-30):** حذف `versions` من fillable/casts، وتحويل `createVersion` إلى `INSERT` في `node_revisions` مع `getVersionsAttribute` للقراءة، وإضافة `setEntityTypeAttribute` لتطبيع alias عبر `Relation::morphMap()` توافقاً مع قيد `chk_entity_type`.

---

## 6. الأدلة (≥3)

**د1 — حصر الـ blobs تاريخياً**
```
git -C .git-refs/entity/hassan.git  rev-list --all --objects | grep ContentNode.php  → 5 blobs
git -C .git-refs/entity/postgre.git rev-list --all --objects | grep ContentNode.php  → 4 blobs
git -C .git-refs/entity/zaidd.git   rev-list --all --objects | grep ContentNode.php  → 0
الاتحاد = 8 (90c4d209 مشترك)
```

**د2 — المراجع ووجود الملف عند الطرف**
```
hassan/refs/heads/EntityPostgre 0506ca5 → 90c4d209
postgre/main 7e5639e → 90c4d209 · EntityAuth 84f20b7 → 90c4d209 · EntityFront 7e5639e → 90c4d209
postgre/entity-storage f15fd88 → 90c4d209 · EntityRefactor 82d03e8 → 356bb039
postgre/EntityAISDK 2f40a1d → 356bb039 · EntityAdapter 1d8e483 → 46f2c275
(بقية 26 مرجعاً: لا ملف)
```

**د3 — المحتوى والهوية**
```
grep -n "class ContentNode" النسخ/*.php      → 8/8: class ContentNode extends Model
grep -n "protected \$table" النسخ/*.php      → 8/8: content_nodes
grep -nE "implements|Contract" النسخ/*.php   → 0 نتائج
```

**د4 — البصمات والأحجام**
```
wc -c / wc -l / sha256sum لكل blob (الجدول في §2، والقيم الكاملة في versions.json)
```

**د5 — مطابقة الحالة الحالية**
```
sha256(app/Models/ContentNode.php) = 1c80bd976c2356cd5707321046e0c71ba1c75c110145d5f436f8854ca853d2ab
git rev-parse HEAD:app/Models/ContentNode.php = 46f2c27586893bb56ce5d9b6a2ed326d6e49653d
```

---

## 7. مسارات المخرجات

- `docs/كشف-Node/versions.json` — 8 نسخ + summary + facts + diff_from_parent.
- `docs/كشف-Node/evolution.csv` — صف لكل نسخة (fillable/relations/appends/accessors/added/removed).
- `docs/كشف-Node/النسخ/84569b36715d331a6d8789251e261aa278ac2548.php`
- `docs/كشف-Node/النسخ/3efc824947aee925df210f7398aa899c20c71fdc.php`
- `docs/كشف-Node/النسخ/6ae17e0d2d62b7607b317b3cf242a695f3d5564e.php`
- `docs/كشف-Node/النسخ/e043b46da80b52129224bd0cce094d9f314f38e8.php`
- `docs/كشف-Node/النسخ/90c4d209ed5e30d749928aad18f215b1ca657df5.php`
- `docs/كشف-Node/النسخ/461139fbf0acf2193b4b88eec1cc3c15296c88f8.php`
- `docs/كشف-Node/النسخ/356bb039220258fb3f3f3264b473722a72364990.php`
- `docs/كشف-Node/النسخ/46f2c27586893bb56ce5d9b6a2ed326d6e49653d.php`
- `docs/كشف-Node/agents/N1/report.md` (هذا الملف)

---

## 8. ملاحظات للوكلاء اللاحقين

- لا يوجد `implements INodeContract` — أي ادّعاء بعقد يجب أن يُبنى على ملفات خارج هذه المستودعات أو يُصنَّف كفجوة، لا كواقع.
- `get_IdAttribute` (بشرطة سفلية) بقي في النسخ من `3efc8249` حتى `46f2c275` رغم إضافة `getIdAttribute`؛ ليس خطأً بل توافق مقصود.
- `$appends` هو ما يجعل `_id/start_time/end_time/...` تظهر في JSON؛ حذفه من نسخة "مثالية" يغيّر عقد الـ API.
- جدول `node_revisions` لا يظهر في `$table` بل في `createVersion`/`getVersionsAttribute` فقط — لا يُخلط بينه وبين `content_nodes`.

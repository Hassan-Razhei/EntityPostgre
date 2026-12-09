# تقرير الوكيل X1 — العائلة الخماسية (`Entity` + 5)

> **التاريخ:** 2026-12-01 · **النطاق:** `Entity`, `Book`, `Manuscript`, `Audio`, `Video`, `ContentNode` + `ContentChunk` كمستند ملكية فقط.
> **القيد:** لم يُحذف ملف، ولم يُعدَّل كود أو كشف أو مستودع. كل المخرجات في `docs/العائلة-الخماسية/` و`agents/X1/`.

---

## 1) المخرجات

| الملف | الحالة | الحجم |
|---|---|---:|
| `docs/العائلة-الخماسية/inheritance.csv` | مُنشأ | 372 صفاً × 7 أعمدة |
| `docs/العائلة-الخماسية/ownership.csv` | مُنشأ | 156 صفاً × 11 عموداً (يشمل `content_chunks`) |
| `docs/العائلة-الخماسية/الحد-الفاصل.md` | مُنشأ | 6 أقسام |
| `agents/X1/report.md` | هذا الملف | — |

---

## 2) أهم خمس نتائج

1. **`ContentNode` خارج شجرة `Entity`:** `class ContentNode extends Model` (`app/Models/ContentNode.php:32`)، و`class_parents()` تعيد `Model` فقط. لذلك **0 من 51 عضواً** في `Entity` موروث في `ContentNode`. لا تظليل فيه (0/51).
2. **الوراثة الفعلية لأربعة فقط:** `Book`, `Manuscript`, `Audio`, `Video` ترث `Entity`؛ `ContentNode` لا. أي عقد عائلي شامل يجب أن يكون **سمة** لا `Entity`.
3. **التظليل 10 خلايا:** أربعة `$fillable` + `HasFactory`/Book + `versions()`/Manuscript + أربعة docblocks. السلوكي منها **6/204 = 2.94%**، والإجمالي **10/204 = 4.90%** بين الأبناء الأربعة. إضافة `ContentNode` تخفضها إلى **6/255 = 2.35%** و**10/255 = 3.92%**.
4. **مرشحو 3+ مثاليّات:** مفاتيح `$fillable` هي `title`,`slug` (5/5، موجودان أصلاً)، `status`,`description`,`cover_path`,`file_path`,`created_at`,`updated_at` (4/5)، `code` (3/5). الخصائص: `$fillable` 6/6، `$casts` 5/6، `$table` 5/6، `$appends` 3/6. **لا دالة في 3+** (الأقصى 2/6). الانتقال الآمن الجديد = **0**.
5. **`content_chunks` مضافة للملكية:** 11 عموداً؛ 16 حقلاً معلناً في `content_chunks` (7 مشتركة مع جداول أخرى + 9 حصرية). `ContentChunk extends Model` أيضاً (`app/Models/ContentChunk.php:30`).

---

## 3) الأدلة (أكثر من ثلاثة)

### الدليل 1 — أبوة `Entity` وسماته

- `app/Models/Entity.php:29`: `abstract class Entity extends Model`.
- `app/Models/Entity.php:31`: `use HasFactory, SoftDeletes, HasPolymorphicRelations, HasCommonScopes, HasUuids;`.
- `app/Models/Entity.php:37,39,41,62,74,82,90,98,100-178`: الأعضاء المباشرة.
- `app/Traits/HasPolymorphicRelations.php:27-328` + `app/Traits/HasCommonScopes.php:7-21`: الأعضاء السماتية.
- النتيجة: **51 عضواً** موزعة في `inheritance.csv` (51 صف `Entity` + 204 صفاً للأبناء الأربعة).

### الدليل 2 — `ContentNode` لا يرث `Entity`

- `app/Models/ContentNode.php:32`: `class ContentNode extends Model`.
- `app/Models/ContentNode.php:34`: `use HasFactory, HasUuids, SoftDeletes, \App\Traits\HasNodeMetadata;`.
- `app/Models/Entity.php:31`: `HasNodeMetadata` **غير موجودة** في `Entity`.
- `docs/كشف-Node/inherited.md` §0: انعكاس PHP يؤكد `is_subclass_of(ContentNode, Entity) = false` و**0 موروث من `Entity`**.
- النتيجة في CSV: كل صفوف `ContentNode` (85) إما `غائب` (45) أو `خاص` (40)؛ **لا صف `موروث` واحد**.

### الدليل 3 — تشابه الأسماء ليس وراثة

- `$fillable`: `Entity.php:37` = `['title','slug']`، و`ContentNode.php:38-69` = 30 مدخلاً.
- `$appends`: `Entity.php:98` = 4، و`ContentNode.php:77` = 7.
- `booted()`: `Entity.php:41` (saving/deleting) مقابل `ContentNode.php:90` (creating) — تعريفان مستقلان.
- `children()`: `Entity.php:82` alias لـ`nodes()` مقابل `ContentNode.php:192` علاقة `hasMany` ذاتية — دلالتان مختلفتان.
- التصنيف: `خاص` وليس `مظلَّل`، لأن التظليل يستلزم وراثة غير موجودة.

### الدليل 4 — `ContentChunk` وجدول `content_chunks`

- `app/Models/ContentChunk.php:30`: `class ContentChunk extends Model`.
- `app/Models/ContentChunk.php:34`: `protected $table = 'content_chunks';`.
- `database/migrations/2026_11_26_220215_create_content_chunks_table.php:16-34`: 16 عموداً (id, content_node_id, entity_type, entity_id, chunk_index, hierarchy_path, content, normalized_content, search_vector, embedding, estimated_tokens, embedding_model, content_hash, metadata, created_at, updated_at).
- `app/Ai/Adapters/LegacyChunkStore.php:206-207`: قائمة أعمدة القراءة الفعلية.
- النتيجة: `ownership.csv` يضم 9 صفوف حصرية + عمود `content_chunks` لكل الصفوف الـ147 القديمة.

### الدليل 5 — عدّ صفوف الوراثة

- `docs/المصفوفة-العائلية/inheritance.csv`: 236 صفاً = **204** صفاً لأعضاء `Entity` (51×4) + **32** صفاً خاصاً بالأبناء.
- الملف الجديد: 236 + 51 (`Entity`) + 51 (`ContentNode`) + 34 (خاص بـ`ContentNode`) = **372**.
- أوامر التحقق: `python3 -c "import csv;..."` (عدّ الصفوف والخلايا الفارغة)؛ النتيجة: **0 خلية فارغة**.

### الدليل 6 — عتبة 3+ في الملفات المثالية

| الملف المثالي | عدد مفاتيح `$fillable` | السطر |
|---|---:|---|
| `docs/كشف-Entity-المجرد/Entity-المثالي.php` | 2 | 37 |
| `docs/كشف-Book/Book-المثالي.php` | 10 | 25-36 |
| `docs/كشف-Manuscript/Manuscript-المثالي.php` | 44 | 28-81 |
| `docs/كشف-Audio/Audio-المثالي.php` | 13 | 29-47 |
| `docs/كشف-Video/Video-المثالي.php` | 13 | 22-37 |
| `docs/كشف-Node/Node-المثالي.php` | 16 | 38-56 |

- تقاطع 5 أبناء: `title`,`slug` (5/5)، ثم 6 مفاتيح (4/5)، ثم `code` (3/5).
- الخصائص 3+: `$fillable` (6/6)، `$casts` (5/6)، `$table` (5/6)، `$appends` (3/6).
- الدوال 3+: **لا شيء**؛ الأقصى `getDuration`/`setDuration` (Audio+Video) و`booted`/`children` (Entity+ContentNode) = 2/6.

### الدليل 7 — آلية التظليل

- `vendor/laravel/framework/src/Illuminate/Database/Eloquent/Concerns/GuardsAttributes.php:42-45`: إعادة إعلان `$fillable` تستبدل قائمة الأب ولا تدمجها.
- `app/Models/Book.php:22` (`use HasFactory` محلي) + `app/Models/Manuscript.php:231-235` (`versions()` محلية).
- النتيجة: النقل إلى `Entity` بلا `mergeFillable` = صفر أثر على الأبناء الأربعة، وصفر مطلق على `ContentNode`.

---

## 4) الإحصاءات النهائية

| المؤشر | القيمة |
|---|---:|
| صفوف `inheritance.csv` | 372 |
| صفوف `ownership.csv` | 156 |
| أعضاء `Entity` | 51 |
| موروث من `Entity` في `ContentNode` | **0/51** |
| خلايا مظلَّلة | 10 (6 سلوكية + 4 توثيقية) |
| نسبة التظليل (4 أبناء) | 4.90% إجمالاً · 2.94% وظيفياً |
| نسبة التظليل (5 أبناء) | 3.92% إجمالاً · 2.35% وظيفياً |
| حقول `content_chunks` المعلنة | 16 (7 مشتركة + 9 حصرية) |
| مرشحو الانتقال الآمن | **0** |

---

## 5) تعارضات موثّقة لم تُحسم بالترجيح

1. **عدّ صفوف الوراثة:** الحد-الفاصل السابق يذكر `236 = 49×4 + 40`، والعدّ الفعلي `51×4 + 32`. الفرق في تصنيف `docblock`/`namespace`. عُرض الرقمان، واعتُمد العدّ الفعلي في الملف الجديد مع توثيق التعارض.
2. **`HasFactory`:** توجيه المشرف ذكر «HasFactory/Manuscript»، والكشف الحالي يسجّل `HasFactory` مظلَّلة في `Book` فقط؛ `Manuscript.php` لا يعيد `use HasFactory`. لم يُرجَّح طرف؛ يلزم فحص blob تاريخي.
3. **`children()`:** دلالة `Entity` (alias لـ`nodes()`) تخالف دلالة `ContentNode` (hasMany ذاتية). لا وراثة بينهما، فلم يُحكم على أيّهما «الصحيح».

---

## 6) ملفات التسليم

- `docs/العائلة-الخماسية/inheritance.csv`
- `docs/العائلة-الخماسية/ownership.csv`
- `docs/العائلة-الخماسية/الحد-الفاصل.md`
- `agents/X1/report.md`

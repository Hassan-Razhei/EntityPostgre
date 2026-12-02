# التظليل في العائلة الخماسية — تقرير المشرف

> **النطاق:** `Entity` + `Book` · `Manuscript` · `Audio` · `Video` + `ContentNode`.
> **القاعدة:** التظليل = عضو في الابن يحمل اسم عضو في الأب (أو يحجب عموداً حقيقياً)، فيمنع/يغيّر وصول الوصول إلى الأصل. لا يُعدّ مجرد تشابه أسماء وراثة.

---

## 0. الحكم المختصر

| المقياس | القيمة | الدليل |
|---|---:|---|
| خلايا التظليل الفريدة في `inheritance.csv` | **10** | 3 `Book` + 3 `Manuscript` + 2 `Audio` + 2 `Video` |
| منها سلوكية (تغيّر نتيجة) | **6** | 4 `$fillable` + `HasFactory`/Book + `versions()`/Manuscript |
| منها توثيقية (`docblock`) | **4** | `docblock` في الأبناء الأربعة |
| `ContentNode` | **0/51** | لا يرث `Entity` (`ContentNode.php:32`) |
| نسبة التظليل بين الأبناء الأربعة | **10/204 = 4.90%** (وظيفياً 2.94%) | 51 عضواً × 4 |
| نسبة التظليل بين الأبناء الخمسة | **10/255 = 3.92%** (وظيفياً 2.35%) | 51 × 5 |
| تظليل أعمدة حقيقية في `ContentNode` | **5 مباشر + 2 دلالي** | `docs/كشف-Node/shadowing.md` |

> **ملاحظة عدّ:** `family-matrix.csv` يعرض **12** خلية `مظلَّل` لأن الفهرس يحوي ثلاث صيغ لـ`HasFactory` (`HasFactory`, `use HasFactory`, `use HasFactory (+ import`)؛ بعد توحيدها يصبح العدد **10**، وهو المعتمد في `inheritance.csv`.

---

## 1. تظليل `$fillable` — الأثر السلوكي الأكبر

`$fillable` في الابن **يستبدل** قائمة الأب ولا يدمجها (`GuardsAttributes::fillable`). لذلك:

| الابن | `$fillable` المحلي | ماذا يحجب من `Entity` | الأثر |
|---|---|---|---|
| `Book` | 10 مفاتيح (`Book.php:25-36`) | `title`, `slug` فقط | لا يفقد شيئاً؛ لكن أي إضافة مستقبلية إلى `Entity::$fillable` لن تصل |
| `Manuscript` | 51 مفتاحاً (`:28-80`) | نفسها | 44 عموداً + 7 مفاتيح افتراضية |
| `Audio` | 15 مفتاحاً فريداً (`:28-45`) | نفسها | منها مفتاحان بلا عمود |
| `Video` | 13 مفتاحاً فريداً (`:24-39`) | نفسها | `audio_id` خارج القائمة |

**قرار:** يبقى `$fillable` محلياً في الأبناء الأربعة. نقله إلى `Entity` بلا `mergeFillable` = **صفر أثر** وظيفي، ويزيد خطر كشف حقول غير مقصودة.

---

## 2. `HasFactory` في `Book` — تظليل بلا أثر اليوم

- `Entity.php:31` يعلن `HasFactory`؛ `Book.php:22` يعيدها محلياً.
- `Manuscript`/`Audio`/`Video` لا تعيدها → **موروثة**.
- **تعارض موثّق:** تقرير X1 الأول ذكر أن `Manuscript` تعيد `HasFactory`، والكود يثبت أن `Book` وحدها تفعل (`Book.php:22`). اعتمدنا الكود.
- الأثر: لا تغيير سلوكي الآن؛ يمنع فقط تخصيص `newFactory()` مستقبلي في `Entity`.

## 3. `versions()` في `Manuscript` — تظليل علاقة بـFQCN

- `HasPolymorphicRelations::versions()` تستخدم `morphMany` مع `morphMap` alias.
- `Manuscript.php:231-235` تعلن `hasMany(Version::class, 'versionable_id')->where('versionable_type', self::class)`.
- النتيجة: تكتب `App\Models\Manuscript` لا `manuscript`، فتتعارض مع `morphMap` (`AppServiceProvider:170`) وأي كتابة عبر alias.
- **قرار:** توثيق فقط؛ لا تعديل كود.

## 4. تظليل أعمدة `content_nodes` — `HasNodeMetadata`

خمسة accessors في `app/Traits/HasNodeMetadata.php:101-202` تحجب خمسة أعمدة حقيقية:

| العمود الحقيقي | ما تكتبه السمة | القيد المعزول |
|---|---|---|
| `folio_number` (integer) | `metadata.folio_number` (نص) | `chk_folio_number > 0` + فهرس جزئي |
| `page_number` (integer) | `metadata.page_number` | `chk_page_number > 0` |
| `transcription_status` (varchar 30) | `metadata.transcription_status` | CHECK بخمس قيم |
| `is_manually_edited` (boolean) | `metadata.is_manually_edited` | — |
| `last_editor_id` (uuid) | `metadata.last_editor_id` (نص) | FK → `users.id` |

**أثر موثّق:** 9 مستهلكين يقرأون/يكتبون عبر الأسماء، فيبقى العمود `NULL`/`false`؛ والقيود والفهارس لا ترى القيمة. القياس الحيوي الأصلي: `count(folio_number)=0`, `count(last_editor_id)=0`, `page_number` في `metadata` لـ5 صفوف.

**تظليل دلالي إضافي:** `start_time`/`end_time` (ثوان) في السمة مقابل `start_ms`/`end_ms` (مللي) في المخطط — اسمان مختلفان لمعنيين مختلفين، لا مجرد alias.

## 5. لماذا لا يُصلَح الآن

1. إزالة `HasNodeMetadata` تكسر 9 مستهلكين + 4 مفاتيح `$appends`.
2. إعادة كتابة accessors لتكتب الأعمدة تغيّر سلوك 9 مستهلكين وقد ترفض قيم metadata الحرة (`'12b'`) على CHECK.
3. حذف الأعمدة يخالف الوثيقة الحاكمة §3.6.
4. **المعتمد:** إبقاء السمة وتوثيق التظليل؛ الإصلاح يحتاج جولة مخطط + هجرة بيانات، خارج نطاق هذه المراجعة.

## 6. الأدلة

`app/Models/Entity.php:31,37` · `app/Models/Book.php:22,25-36` · `app/Models/Manuscript.php:231-235` · `app/Models/Audio.php:28-45` · `app/Models/Video.php:24-39` · `app/Traits/HasNodeMetadata.php:101-202` · `docs/كشف-Node/shadowing.md §1-4` · `inheritance.csv` (10 صفوف `مظلَّل`) · `family-matrix.csv` (12 خلية خام).

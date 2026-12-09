# تقرير الوكيل X2 — البوليمورفي والعلاقات والشجرة

> **النطاق:** `Book` · `Manuscript` · `Audio` · `Video` · `ContentNode`.
> **القاعدة:** لا حذف، لا تعديل كود، لا كشف أصل كامل. كل ادعاء بـ`path:line` أو إحالة كشف.

---

## 1. المخرجات

| الملف | المحتوى | الحالة |
|---|---|---|
| `docs/العائلة-الخماسية/polymorphic.csv` | 21 قيمة morph + 4 جداول تابعة لـ`ContentNode` | ✅ |
| `docs/العائلة-الخماسية/relation-graph.md` | 30 علاقة، كل صف مكتمل الأركان الثلاثة | ✅ |
| `docs/العائلة-الخماسية/tree.md` | شجرتان: الأصول + المحتوى، ووصلة واحدة | ✅ |
| `docs/العائلة-الخماسية/agents/X2/report.md` | هذا التقرير | ✅ |

---

## 2. النتائج الحاكمة

### 2.1 قيم morph

- **الإجمالي المعلن في `Relation::morphMap` = 21** (`AppServiceProvider.php:166-191`).
- **المستخدمة فعلياً = 6**: `book`, `manuscript`, `audio`, `video`, `content_node`, `matn_node`.
- **غير المستخدمة = 15**: `tag`, `category`, `activity`, `comment`, `note`, `deletion`, `collection`, `series`, `author`, `booker`, `publisher`, `topic`, `shelf`, `version`, `quran_ayah`.
- `quran_ayah` **مسموح** في `knowledge_links` (`000046:52-53`) لكن **لا كاتب كود** له (`KnowledgeLinkFactory:16` لا تضمّه، ولا Seeder يكتبه).

### 2.2 قيود `ContentNode.entity_type`

`[حقيقة]` القيد يقبل **4 قيم فقط**: `book, manuscript, audio, video` (`000030:89`). لا يقبل `content_node` نفسه ولا `matn_node`/`quran_ayah`؛ فشجرة العقد داخل العقد تمر عبر `parent_id` فقط.

### 2.3 العلاقات

- **30 علاقة**: 11 مباشرة بين الأصول/الوصفية (FK بلا Eloquent)، 7 على محور `ContentNode`، 12 أفقية موروثة/محورية.
- **Book→Manuscript**: `manuscripts.book_id → books.id`، `SET NULL`، **لا علاقة Eloquent في أي اتجاه**، و0 صف يضبطه.
- **Audio→Video**: `videos.audio_id → audios.id`، `SET NULL`، **لا علاقة Eloquent**، و0/100 صف غير `NULL`.
- **ContentNode→Asset**: `morphTo` على `entity_type/entity_id` + 4 اختصارات `belongsTo` بلا فلتر نوع؛ **بلا FK**، والحذف تطبيقي عبر `Entity::deleting`.

### 2.4 الشجرة

- **ليست شجرة واحدة**: شجرة/غابة أصول (FK) + غابة محتوى (شجرة لكل أصل).
- **الوصلة الوحيدة**: `content_nodes.entity_type + entity_id` بوليمورفية، **بلا FK**.
- **الحكم**: الأصل يحكم المحتوى (tenant)، ولا يحكمه المحتوى.
- `path LTREE` و`move_content_node()` **معطّلان**: 0/51 مسار، وصفر استدعاء من PHP (`tree.md` في كشف Node).
- **الحذف بدليل مزدوج**: Hook تطبيقي يحذف العقد (ناعم/صلب) + FK يصفّر أبناء الأصول عند الصلب فقط؛ لا مسار موحّد.

---

## 3. الأدلة (≥3)

1. **`app/Providers/AppServiceProvider.php:166-191`** — `Relation::morphMap([...])` بـ21 قيمة؛ مواضع الأصول: `book:167`, `video:168`, `audio:169`, `manuscript:170`, `content_node:187`, `matn_node:189`, `quran_ayah:190`.
2. **`database/migrations/2026_01_01_000030_create_content_nodes_table.php:28-30,80-84,89`** — `entity_type`/`entity_id` بلا FK، `parent_id` FK ذاتي `NO ACTION DEFERRABLE INITIALLY DEFERRED`، و`chk_entity_type` بأربع قيم.
3. **`database/migrations/2026_01_01_000021_create_manuscripts_table.php:28,93`** + **`app/Models/Manuscript.php:35,231-235`** — `book_id` FK `SET NULL` وفهرس `(book_id,status)`؛ `book_id` في `$fillable` لكن لا `book()`؛ و`versions()` يتجاوز trait بـ`self::class` (FQCN).
4. **`database/migrations/2026_01_01_000023_create_videos_table.php:65,87`** + **`app/Models/Video.php:22-37`** — `audio_id` FK `SET NULL` وفهرس؛ **ليس** في `$fillable`، ولا `audio()` في `Video` ولا `videos()` في `Audio`.
5. **`app/Models/Entity.php:31,62-68,74-85`** — `SoftDeletes`، و`deleting` hook: `nodes()->forceDelete()` عند القسري و`nodes()->delete()` عند الناعم، و`nodes()`/`children()` morphMany.
6. **`app/Models/ContentNode.php:111-134,184-203`** — `entity()` morphTo + 4 اختصارات `belongsTo` على `entity_id` بلا فلتر `entity_type`؛ `parent()`/`children()`/`recursiveChildren()`.
7. **`database/migrations/2026_01_01_000048_create_node_utility_functions.php:37-116,117-193`** — `move_content_node()` تفرض `same entity_id` وتحدّث `path`، ومحفّز الحذف الناعم يشترط `path IS NOT NULL` (خامل مع 0/51).
8. **`app/Services/BookContentService.php:76-86`** + **`app/Http/Controllers/Api/BookContentOrderController.php:33`** — إعادة الترتيب تكتب `parent_id`/`order` مباشرة بلا `move_content_node()` وبلا `path`/`depth`/فحص دورة.
9. **`database/factories/KnowledgeLinkFactory.php:16,22-23`** — `TYPES = ['book','manuscript','audio','video','content_node','matn_node']` (ست قيم مستخدمة)؛ و**`database/seeders/KnowledgeLinkSeeder.php:57-59`** يكتب `getMorphClass()` لأصل/متن.
10. **`database/migrations/2026_01_01_000046_create_knowledge_links_table.php:52-53`** — قيدا `source_type`/`target_type` بسبع قيم، منها `content_node` و`matn_node` و`quran_ayah`.

---

## 4. التحقق المنفّذ

```bash
# عدد قيم morphMap
grep -c "=>" app/Providers/AppServiceProvider.php   # ضمن الكتلة = 21

# عدد صفوف polymorphic.csv
tail -n +2 docs/العائلة-الخماسية/polymorphic.csv | wc -l   # 25 = 21 + 4 جداول

# تأكيد القيد الرباعي
grep -n "chk_entity_type" database/migrations/2026_01_01_000030_create_content_nodes_table.php

# تأكيد غياب علاقات الأصول
grep -n "function book\|function audio\|function videos\|function manuscripts" app/Models/Book.php app/Models/Manuscript.php app/Models/Audio.php app/Models/Video.php
```

---

## 5. تحفّظات

- بيانات `content_nodes` (51 عقدة، 44 لها أب، 0 path) مأخوذة من `docs/كشف-Node/tree.md` قبل تحذير `README.md` بأن N6 نفّذ `RefreshDatabase` ففرّغ الجدول (51 → 0). الأرقام **تاريخية موثّقة**، لا قياس حيّ بعد التفريغ.
- لم يُعدَّل أي ملف كود أو ترحيل، ولم يُحذف أي ملف.
- `relation-graph.md` يعدّ **30 علاقة**؛ إذا طُلب عدّ العلاقات «بين الأصول فقط» فهي **4** (Book→Manuscript, Audio→Video, Book→Audio, Book→Video) + **2** self-FK للمخطوطة.

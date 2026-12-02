# N4 — علاقات `ContentNode`

**الهدف:** `app/Models/ContentNode.php` (345 سطراً، blob `46f2c2758689`).
**التفصيل الكامل:** `docs/كشف-Node/relations.csv` (31 صفاً) و`docs/كشف-Node/agents/N4/report.md`.

## الحصيلة

- معلنة حالياً: **8** — `entity`, `book`, `audio`, `video`, `manuscript`, `parent`, `children`, `recursiveChildren`.
- ORM متميزة: **7** — `recursiveChildren` غلاف على `children()`.
- موروثة/عكسية: `Entity::nodes`, `Entity::children`, `ContentChunk::node`, `ContentChunk::entity`, `NodeRevision::node`, `NodeRedirect::node`.
- غائبة: **11** — `chunks`, `revisions`, `redirects`, `tags`, `categories`, `comments`, `activities`, `authors`, `topics`, `collections`, `reviews`.

## العلاقات

| العلاقة | النوع | المفتاح | ملاحظة |
|---|---|---|---|
| `entity()` | `morphTo` | `entity_type + entity_id` | المالك الحقيقي؛ 4 قيم مسموحة في PostgreSQL |
| `book()` | `belongsTo` | `entity_id` | **بلا قيد `entity_type`** — اختصار لا بديل morphTo |
| `audio()` | `belongsTo` | `entity_id` | بلا قيد نوع |
| `video()` | `belongsTo` | `entity_id` | بلا قيد نوع |
| `manuscript()` | `belongsTo` | `entity_id` | بلا قيد نوع |
| `parent()` | `belongsTo` | `parent_id → content_nodes.id` | FK `NO ACTION DEFERRABLE` |
| `children()` | `hasMany` | `parent_id` + `ORDER BY order` | بلا كسر تعادل؛ لا قيد أصل |
| `recursiveChildren()` | `hasMany` + `with()` | نفس `parent_id/order` | ليست traversal جديدة؛ N+1 |

`entity_type` في `content_nodes`: `book|manuscript|audio|video` فقط (4). `morphMap` يضم **21 alias**، أي 17 alias مرفوضة في الجدول (منها `content_node`). SQLite لا يفرض القيد.

## `chunks()` — غائبة

لم تُعلن في أي من النسخ الثمانية (`0/8`). العكس موجود فقط:

```php
ContentChunk::node(): belongsTo(ContentNode::class, 'content_node_id')
```

التوليد: `ContentChunkSeeder`, و`ContentNodeObserver` → `IndexContentNodeJob` → `ArchiveIndexingService` → `LegacyChunkStore` (بشرط `ai.rag.auto_index=true`، والافتراضي `false`). الحذف: FK `CASCADE` + Observer.

## `versions` — accessor لا علاقة

`getVersionsAttribute` يقرأ جدول `node_revisions` مباشرةً (`ContentNode.php:234-256`)، ولا يوجد `hasMany`/`morphMany`. العكس `NodeRevision::node()` هو `morphTo('node','node_type','node_id')`. `revisions()` و`redirects()` غائبتان كذلك؛ `NodeRedirect::node()` عكسية فقط.

## أهم 5

1. `entity()` هو المالك؛ `book()/audio()/video()/manuscript()` اختصارات على `entity_id` بلا قيد نوع.
2. تعارض 4 قيم schema مقابل 21 alias في `morphMap`.
3. `children()` شجرة `parent_id/order` فقط؛ `path/depth` غير مُدارين، و`recursiveChildren()` eager-load تكراري.
4. `chunks()` غائبة تاريخياً؛ العكس والتوليد والحذف خارج النموذج.
5. `Entity::children` (جذور الأصل) ≠ `ContentNode::children` (أبناء الشجرة).

## الأدلة

1. `app/Models/ContentNode.php:111-134` — `entity()` morphTo + أربع `belongsTo` على `entity_id`.
2. `app/Models/ContentNode.php:184-203` — `parent/children/recursiveChildren`، و`orderBy('order')`.
3. `app/Providers/AppServiceProvider.php:166-191` — 21 alias في `morphMap`.
4. `database/migrations/2026_01_01_000030_create_content_nodes_table.php:28-30,81-89` — لا FK على `entity_id`، `parent_id` بـ `NO ACTION`، و`chk_entity_type` بأربع قيم.
5. `app/Models/ContentChunk.php:58-66` — `node()` belongsTo و`entity()` morphTo، ولا `chunks()` في `ContentNode`.
6. `database/migrations/2026_11_26_220215_create_content_chunks_table.php:18-19` — FK `CASCADE` و`uuidMorphs('entity')`.
7. `app/Models/ContentNode.php:234-256` + `app/Models/NodeRevision.php:54-56` — `versions` accessor و`node()` morphTo.
8. `database/migrations/2026_01_01_000048_create_node_utility_functions.php:37-116,118-190` — `move_content_node` كاتب `path` الوحيد، وtrigger الحذف مشروط بـ `path IS NOT NULL`.

## الملفات

- `docs/كشف-Node/relations.csv`
- `agents/N4/report.md`
- `docs/كشف-Node/agents/N4/report.md` (نسخة موسعة)

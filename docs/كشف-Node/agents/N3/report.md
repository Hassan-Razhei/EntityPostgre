# تقرير الوكيل N3 — كشف `ContentNode` (المخطط والشجرة)

- **الهدف:** `app/Models/ContentNode.php` وجداول `content_nodes` / `content_chunks` وتوابعها.
- **مشروع العمل:** `/home/z/Documents/0-project/EntityAdapter` @ `1d8e483`.
- **المصادر:** `postgre` (كل المراجع + تاريخ الملف)، `hassan` (نموذج فقط)، `zaidd` (لا وجود)، قاعدة `entity_adapter` الحيّة.
- **حدود:** لا كشف لأصل/شقيق. **لم يُعدَّل أي كود أو ترحيل** — فقط ثلاثة ملفات توثيق جديدة.

---

## 1. الإجابات المباشرة

| # | السؤال | الجواب |
|---|---|---|
| 1 | عدد أعمدة `content_nodes` | **31** (منها `path` مضاف بـ`ALTER` فيأتي آخراً) |
| 2 | `content_chunks` | 16 عموداً، FK `CASCADE` إلى `content_nodes`، مملوك لمسار RAG؛ عملياً 45 صفاً |
| 3 | `entity_type` | CHECK بأربع قيم `book/manuscript/audio/video` = مجموعة فرعية من morphMap ذي 20 اسماً |
| 4 | `parent_id` | **`DEFERRABLE INITIALLY DEFERRED`**، مؤكَّد من الكود والقاعدة |
| 5 | `path`/ltree | عمود `LTREE` + GiST؛ **لا كاتب PHP**؛ 0/51 مملوء |
| 6 | `move_content_node()` | معرّفة SQL؛ **غير مستدعاة من PHP إطلاقاً** |
| 7 | المحفّزات | `trg_sync_content_node_soft_delete` (خامل)، `trg_auto_version_node_revisions` (يعمل)، محفّزا `block_lineage` (جاهزان بلا بيانات) |
| 8 | `content_json` | `jsonb` بلا CHECK؛ عملياً **مصفوفة كتل** TipTap (74 paragraph، 1 verse) |
| 9 | الجداول التابعة | `node_revisions` كاتب بلا بيانات؛ `knowledge_links` بذور فقط؛ `node_redirects`/`block_lineage` مصانع فقط؛ `studio_locks` بلا نموذج/كاتب؛ `pending_tree_operations` بلا مُنتِج فعلي ولا مستدعٍ |
| 10 | الملفات | `docs/كشف-Node/schema.md` · `docs/كشف-Node/tree.md` · `docs/كشف-Node/agents/N3/report.md` |

---

## 2. أهم 5 نتائج

1. **`path`/ltree معطّل بالكامل.** العمود موجود بنوع `LTREE` وفهرس GiST، لكن `move_content_node()` لا تُستدعى من أي PHP، و`BookContentService::updateOrder()` يكتب `parent_id` مباشرة. النتيجة: **0 من 51** صفاً له `path`. (دليل: `git grep "move_content_node"` = نتائج وثائق/ترحيل فقط؛ `count(path)=0`.)

2. **`parent_id` هو الشجرة الفعلية، وهو `DEFERRABLE INITIALLY DEFERRED`.** 44/51 عقدة لها أب، لكن FK مؤجّل لا يمنع الحلقات. القيد الحيّ: `FOREIGN KEY (parent_id) REFERENCES content_nodes(id) DEFERRABLE INITIALLY DEFERRED`. تاريخياً كان `ON DELETE CASCADE` في `5563536` وتغيّر في `310b7de`.

3. **`move_content_node()` كاملة لكنها يتيمة.** منطقها سليم (قفل استشاري، منع دوران `<@`، `subpath`/`nlevel`، نفس `entity_id`، تخطي التحديث الكاذب) في `000048:37-116`، لكن `git grep` لا يجد أي استدعاء في `app/routes/tests/database`. البديل الفعلي يكسر العقد ويثبّت `path=NULL`.

4. **ثلاثة أعمدة/جداول «بلا كاتب» تتراكم:** `depth` و`is_leaf` صفر/خطأ في كل الصفوف رغم وجود الفهارس؛ `pending_tree_operations` لا يُكتب (شرط `path IS NOT NULL` غير متحقق) ولا يُقرأ (دالة المعالجة بلا مستدعٍ PHP)؛ `studio_locks` بلا نموذج ولا كاتب أصلاً.

5. **تظليل `HasNodeMetadata` للأعمدة الحقيقية.** `folio_number`/`page_number`/`transcription_status`/`is_manually_edited`/`last_editor_id` تُقرأ وتُكتب عبر accessors إلى `metadata`، لا إلى الأعمدة. دليل حيّ: `page_number` العمود = 0 بينما `metadata ? 'page_number'` = 5. أي أن مخطط SQL والسلوك الفعلي يفترقان.

---

## 3. الأدلة (أكثر من 3)

| # | الدليل | النتيجة |
|---|---|---|
| 1 | `psql ... information_schema.columns where table_name='content_nodes'` | 31 عموداً؛ `path` نوع `USER-DEFINED` |
| 2 | `psql ... pg_constraint where conrelid='content_nodes'::regclass` | 12 قيداً منها `DEFERRABLE INITIALLY DEFERRED` |
| 3 | `psql ... select count(*), count(path), count(parent_id), max(depth)` | `51 \| 0 \| 44 \| 0` |
| 4 | `git grep -n "move_content_node" -- app routes tests database config` | لا استدعاء PHP |
| 5 | `psql ... pg_trigger where tgrelid='content_nodes'::regclass` | محفّز واحد فقط: `trg_sync_content_node_soft_delete` |
| 6 | `git --git-dir=postgre.git diff 5563536 13a379e -- ...000030...` | تطوّر 16 → 31 عموداً وحذف `versions` |
| 7 | `psql ... select entity_type,count(*)` | `book \| 51`؛ مطابقة للقيد |
| 8 | `psql ... pg_indexes where tablename='content_nodes'` | 13 فهرسة بما فيها GiST/GIN |
| 9 | `git grep -n "KnowledgeLink\|BlockLineage\|NodeRedirect\|studio_lock\|pending_tree"` | الكتابة البذرية/الاختبارية فقط |
| 10 | `psql ... content_chunks` | 16 عموداً، 45 صفاً، FK `CASCADE` |

---

## 4. الملفات المنتَجة

| الملف | المحتوى |
|---|---|
| `docs/كشف-Node/schema.md` | 31 عموداً بجدول كامل (نوع/null/default/قيود/فهارس/أول ظهور/سطر)، القيود والفهارس، `entity_type` مقابل morphMap، `content_json`، `content_chunks`، والجداول الست التابعة، والتظليل |
| `docs/كشف-Node/tree.md` | `parent_id` وDEFERRABLE، `path`/ltree ومن يكتبه، تعريف `move_content_node()` الكامل وغياب استدعائه، البديل الفعلي، `depth`/`is_leaf`، المحفّزات، Outbox |
| `docs/كشف-Node/agents/N3/report.md` | هذا التقرير |

**ملفات المصدر المرجعية (لم تُعدَّل):**

- `database/migrations/2026_01_01_000030_create_content_nodes_table.php`
- `database/migrations/2026_01_01_000048_create_node_utility_functions.php`
- `database/migrations/2026_01_01_000049_create_pending_tree_outbox_worker.php`
- `database/migrations/2026_11_26_220215_create_content_chunks_table.php`
- `database/migrations/2026_01_01_000022_create_node_revisions_table.php`
- `database/migrations/2026_01_01_000044..000047` (locks/redirects/links/lineage)
- `app/Models/ContentNode.php` · `app/Models/ContentChunk.php` · `app/Traits/HasNodeMetadata.php`
- `app/Services/BookContentService.php` · `app/Services/EntityContentService.php`
- `app/Ai/Adapters/LegacyChunkStore.php` · `app/Services/Ai/Rag/ArchiveIndexingService.php`
- `app/Providers/AppServiceProvider.php` (morphMap)

---

## 5. البوابات

| البوابة | الحالة | الملاحظة |
|---|---|---|
| G1 الهدف محدد | ✅ | `ContentNode` فقط، لا `Node.php` |
| G3 المخطط | ✅ | 31 عموداً موثّقة سطراً بسطر |
| G3 الشجرة | ✅ | parent/path/ltree/move موثّقة بأدلة حيّة |
| G4 العلاقات | ✅ | chunks/revisions/redirects/links/lineage/locks/outbox |
| G5 المستهلكون | ✅ | RAG، Observer، BookContentService، الاختبارات |
| G6 التظليل | ✅ | تعارض `HasNodeMetadata` موثّق |
| G9 لا كشف شقيق | ✅ | لم يُحلَّل أي أصل ككشف مستقل |
| لا تعديل كود | ✅ | ثلاثة ملفات توثيق فقط، بلا حذف |

**قيود معروفة:** `zaidd` لا يحتوي `ContentNode`؛ `hassan` يحتوي النموذج فقط بلا ترحيل؛ التاريخ الفعلي كله من `postgre`. لا توجد نسخة سابقة من `content_chunks` قبل `2026_11_26` في أي مرجع.

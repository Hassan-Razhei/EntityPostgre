# delta الكشف إلى اللقطة `7c5155b`

> **الهدف:** `app/Models/ContentNode.php` — `class ContentNode extends Model` (السطر 43 في `a38b275`).
> **هذا الملف جديد في تحديث v3.4، ويكمل الكشف الأصلي ولا يستبدله.**
> كل قراءة كود هنا من `7c5155b` أو من `git show`، لا من مجلد العمل.

---

## 1. اللقطات الثلاث

| البند | القيمة | الدليل |
|---|---|---|
| لقطة الكود الأساس | `1d8e483` — 2026-11-30 | طرف `postgre/EntityAdapter` قبل النطاق |
| كوميت الكشف الأساس | `ad3b54e` — 2026-12-03 | آخر كوميت على `docs/كشف-Node` قبل التحديث |
| لقطة الكود الجديدة | `7c5155b` — 2026-12-08 | `git rev-parse --short HEAD` |
| blob الأساس | `46f2c27586893bb56ce5d9b6a2ed326d6e49653d` | `git rev-parse ad3b54e:app/Models/ContentNode.php` |
| blob الجديد | `a38b2756a8214c801ba9e9a6c9fd452bb7caf31c` | `git rev-parse 7c5155b:app/Models/ContentNode.php` |
| النطاق | `1d8e483..7c5155b` — **20 كوميتاً** | `git rev-list --count 1d8e483..7c5155b` |
| كوميت الملف | `650a58f` — 2026-12-07 — **+44/−38** | `git log --find-object=a38b275` |
| النسخ | **9 blobs** = 8 + `a38b275` | `versions.json` |
| `implements` | **0/9** في المجلد · **0/5** في تاريخ postgre | فحص كل نسخة |

---

## 2. خريطة الـ20 كوميتاً

| # | الكوميت | التاريخ | ما يمسّه |
|---:|---|---|---|
| 1 | `ad3b54e` | 2026-12-03 | توثيق الكشف الأساس (557 ملفاً، منها هذا المجلد) |
| 2 | `a4a3f0a` | 2026-12-03 | إزالة MongoDB واعتماد Laravel Boost |
| 3 | `7b15979` | 2026-12-03 | توحيد الأنواع + `chk_content_node_type` + `chk_matn_node_type` |
| 4 | `2895ab3` | 2026-12-03 | إصلاح ارتدادات أنواع المحتوى (خدمة/اختبار/بذرة) |
| 5 | `320a0b9` | 2026-12-03 | محفزات الشجرة + `path/depth/is_leaf` + `move_content_node` |
| 6 | `b0aec0d` | 2026-12-03 | أقفال الاستوديو والتزامن اللحظي |
| 7 | **`650a58f`** | **2026-12-07** | **`ContentNode` +44/−38 + الحفظ الآمن والمراجعات** |
| 8 | `cd5884f` | 2026-12-07 | تجميد عقود الأنواع والأقفال والحفظ (توثيق) |
| 9 | `1941385` | 2026-12-07 | توحيد أنواع الواجهة + `visual_map` (Reader/Studio/Store/types) |
| 10 | `1eb0f81` | 2026-12-07 | ربط أقفال التحرير بالواجهة |
| 11 | `0b3ec27` | 2026-12-07 | ربط الحفظ بالقفل والمراجعة |
| 12 | `c97fa38` | 2026-12-07 | استخدام `depth/is_leaf/path` في عرض الشجرة (Reader/Common/Studio/types) |
| 13 | `232bbf0` | 2026-12-07 | التفعيل النهائي وإلزام `lock_token` وتحديث الوثيقة |
| 14 | `7d9174e` | 2026-12-07 | إلزام `lock_token` في استرجاع النسخ |
| 15 | `63baaa4` | 2026-12-07 | طبقة قراءة سجل النسخ والاسترجاع المستقر |
| 16 | `3a45146` | 2026-12-08 | سجل النسخ في الواجهة وجلب الملخصات عند الطلب |
| 17 | `3c8644f` | 2026-12-08 | تفعيل الحفظ التلقائي في الاستوديو |
| 18 | `50aa260` | 2026-12-08 | مواءمة اختبار استرجاع book-children مع إلزام القفل (اختبار) |
| 19 | `30943da` | 2026-12-08 | مواءمة `StudioContentStructureTest` مع عقد الأنواع (اختبار) |
| 20 | `7c5155b` | 2026-12-08 | تحديث ملف تسليم الجلسة (توثيق) |

> بقية الـ14 بعد الكوميتات الستة المحورية (3، 5، 9، 12، 7، 4) هي توثيق/اختبارات/جلسة/أقفال؛ لا تغيير جديد في بنية `ContentNode` نفسها بعد `650a58f`.

---

## 3. `650a58f` — التفصيل

| الملف | التغيير | الدليل |
|---|---|---|
| `app/Models/ContentNode.php` | **+44/−38** | `--numstat` |
| `app/Traits/HasNodeMetadata.php` | **−26** (حذف 4 دوال) | `get/setIsManuallyEditedAttribute` و`get/setLastEditorIdAttribute` |
| `app/Http/Controllers/BookContentController.php` | 112 سطر تغيير (**+89/−23**) | ربط الحفظ والاسترجاع |
| `app/Http/Controllers/UnifiedEditorController.php` | 329 سطر تغيير (**+234/−95**) | حفظ/نسخ/استرجاع |
| `app/Services/Studio/NodeSaveService.php` | **جديد +252** | حفظ آمن داخل معاملة |
| `app/Services/Studio/NodeRevisionService.php` | **جديد +108** | مراجعات موقعة وفق ADR-005 |
| `2026_12_03_134103_add_node_revisions_hash_unique.php` | **جديد +57** | فهرس فريد للبصمة |
| `2026_12_07_135759_align_node_revisions_hash_index_with_adr005.php` | **جديد +62** | استبدال الفريد بفهرس عادي |
| اختبارات | **3 جديدة +1232** | `NodeSaveServiceTest` (+402)، `StudioSaveIntegrationTest` (+657)، `NodeRevisionServiceTest` (+173) |
| اختبارات معدّلة | **2** | `SeedRealisticEnhancementsTest` (+3/−3)، `BookEditorControllerTest` (+6/−4) |
| **الإجمالي** | **13 ملفاً — +2087/−189** | `git show --stat 650a58f` |

### 3.1 ما تغيّر في `ContentNode`

- **صفر تغيير** في الدوال/التوقيعات/العلاقات. التغيير الوظيفي في جسم `createVersion` فقط.
- `$fillable` **+4**: `word_count` · `char_count` · `reading_time_minutes` · `content_hash` (أعمدة موجودة سابقاً).
- `$casts` **+4**: الثلاثة + `is_manually_edited => boolean`.
- `createVersion` → `NodeRevisionService::createMilestone`، مع `save()` إن كان النموذج dirty.
- `$appends` يضم `folio_number`؛ و`toArray()` يطبّق accessor على العمود الخام أيضاً.
- `setContentBlocksAttribute` يكتب JSON string في `attributes['content_json']` مباشرة.
- `getVersionsAttribute` يستعلم `node_revisions` في كل نداء — خطر N+1.
- `last_updated`: setter **no-op** (يبقى موثّقاً).

### 3.2 ما أُزيل من السمة

حُذفت أربع دوال كانت تظلّل عمودين حقيقيين:

```text
getIsManuallyEditedAttribute()  setLastEditorIdAttribute()
setIsManuallyEditedAttribute()  getLastEditorIdAttribute()
```

بعد الحذف أصبح العمودان `is_manually_edited` و`last_editor_id` يُقرآن ويُكتبان مباشرة، بلا تظليل. أما `folio_number` و`page_number` و`transcription_status` فبقيت مظلَّلة عبر `metadata`.

---

## 4. أثر التحديث على الكشف

| البند | قبل (`ad3b54e`) | بعد (`7c5155b`) |
|---|---|---|
| النسخ | 8 | **9** |
| `implements` | 0/8 | **0/9** (0/8 → 0/9) |
| `implements` في postgre | 0/5 | **0/5** (بلا تغيير) |
| الشجرة | `path`/`depth`/`is_leaf` معطّلة، و`move_content_node` بلا مستدعٍ | مفعّلة ومملوءة، والمستدعي الإنتاجي الوحيد `BookContentService::updateOrder` (98–124) |
| الكتابة | `updateOrder` يكتب `parent_id` مباشرة | `updateOrder` يستدعي `move_content_node`؛ و`NodeSaveService` يكتب عبر query builder |
| المراجعات | `createVersion` يُدرج مباشرة | `NodeRevisionService::createMilestone` مع منع تكرار البصمة |
| التظليل | 5 حقول خطرة | **3 حقول خطرة** + `id` + الزوجان المُزالان |

> **تحذير D13:** `content_nodes` كانت 51 صفاً ثم أصبحت 0 بعد `RefreshDatabase` في جولة سابقة، ولم يُعَد البذر في تلك الجولة. التحقق الحي بتاريخ 2026-12-09 يظهر **32 صفاً** أُعيد بذرها قبل هذه المهمة؛ لم نُعِد البذر في هذه المهمة، ولا نُشغّل أي اختبار أو مايجريشن. القياسات التاريخية تبقى 51، والقياسات الحية الحالية 32. هذا التحذير محفوظ في `README.md` و§10 من `الكشف-الشامل.md`.

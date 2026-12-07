# ملف تسليم الجلسة — EntityAdapter

> **الغرض:** يحمل السياق الكامل للعمل على فرع `EntityAdapter` بحيث يستطيع أي مساعد (أو جلسة جديدة) المتابعة دون فقدان تفصيل.
> **طريقة الاستخدام:** أرفق الملف في بداية الجلسة وقل: «اقرأ ملف التسليم وواصل من حيث توقفنا».
> **آخر تحديث:** 2026-12-08 — بعد إكمال B1–B5 وF1–F4 وE، وإضافة سجل النسخ والحفظ التلقائي وإصلاحات الاختبارات.

---

## 1. هوية المشروع والمسارات

| العنصر | القيمة |
|---|---|
| جذر العمل | `/home/z/Documents/0-project/EntityAdapter` |
| المستودع | `https://github.com/Hassan-Razhei/EntityPostgre.git` |
| الفرع | `EntityAdapter` — متزامن مع `origin/EntityAdapter` |
| لغة التوثيق والكوميتات | العربية (إلزامية) |

### المرجع الحاكم داخل المشروع

```text
.agent/database/entity_database_content_blueprint.md                     (1561 سطراً — الدستور v3.4، لم يُرقَّ بعد)
.agent/database/entity_database_content_blueprint_corrections.md         (2742 سطراً — المرجع المحدّث + 16 ADR)
.agent/database/entity_database_content_blueprint_corrections_draft.md   (2599 سطراً — المسودة التنفيذية)
```

**قاعدة الترجيح:** `الاستدراك > الأصل`، وداخل الاستدراك: `ADR > DDL > مثال الكود > المعجم/التعليق`.

> ملف الاستدراكات هو المرجع المحدّث فعلياً (مصفوفة الأنواع، حالات ADR، وتصحيح 4.5). الدستور الأصلي v3.4 لم يُرقَّ بعد إلى نسخة جديدة.

---

## 2. البيئة (محدَّثة)

| العنصر | القيمة |
|---|---|
| PHP | 8.4.28 · Composer 2.8.8 |
| Laravel | 12.74.0 · `laravel/ai` 1.4.2 · `hassan-razhei/entity-ai` v1.0.0 |
| PostgreSQL | 17.12 · القاعدة `entity_adapter` (مستخدم/كلمة مرور بنفس الاسم) |
| الإضافات | `vector` · `ltree` · `pg_trgm` — منشأة بصلاحية superuser يدوياً |
| Node | v24.23.0 · npm 11.21.3 |
| المتصفح (Dusk) | ChromeDriver 156.0.8078.114 + Chromium 156 |
| إضافات PHP | `ext-gd` مثبّتة · `ext-mongodb` **ناقصة** |

### أوامر التثبيت المطلوبة

```bash
composer install --ignore-platform-req=ext-mongodb
npm install && npm run build      # build يولّد Ziggy تلقائياً ثم Vite
```

### قاعدة Dusk (منفصلة)

```text
entity_dusk_db  — منشأة ومُرحّلة، وتحتوي vector/ltree/pg_trgm
.env.dusk.local + .env.dusk  — DB_DATABASE=entity_dusk_db و SESSION_DRIVER=database
```

> **مهم:** قاعدة Dusk **غير مبذورة** حالياً: 0 كتب، 1 مستخدم، 0 لغات. اختبارات Dusk التي تلمس البيانات ستفشل حتى تُبذر.
> `.env.dusk*` مُضافة إلى `.gitignore`.

---

## 3. حالة git

آخر الكوميتات (الأحدث أولاً):

```text
30943da test(dusk): مواءمة StudioContentStructureTest مع عقد الأنواع الحالي
50aa260 test(books): مواءمة اختبار استرجاع book-children مع إلزام القفل
3c8644f feat(studio): تفعيل الحفظ التلقائي في الاستوديو
3a45146 feat(studio): إضافة سجل النسخ في الواجهة وجلب الملخصات عند الطلب
63baaa4 feat(studio): بناء طبقة قراءة سجل النسخ والاسترجاع المستقر
7d9174e fix(studio): إلزام lock_token في استرجاع النسخ
232bbf0 feat(studio): التفعيل النهائي وإلزام lock_token وتحديث الوثيقة
c97fa38 feat(tree): استخدام depth/is_leaf/path في عرض الشجرة
0b3ec27 feat(studio): ربط الحفظ بالقفل والمراجعة
1eb0f81 feat(studio): ربط أقفال التحرير بالواجهة
1941385 feat(ui): توحيد أنواع العقد واعتماد visual_map في الواجهة
cd5884f docs(contracts): تجميد عقود أنواع العقد والأقفال والحفظ
650a58f feat(studio): تنفيذ حفظ آمن ومراجعات موقعة للعقد
b0aec0d feat(studio): تنفيذ أقفال الاستوديو والتزامن اللحظي
320a0b9 feat(tree): تحصين الشجرة الهرمية وتثبيت path/depth/is_leaf
2895ab3 fix(content): إصلاح ارتدادات أنواع العقد في الخدمة والاختبار والبذرة
7b15979 feat(database): توحيد أنواع العقد وفرض قيود الأنواع
```

**شجرة العمل:**
- لا تعديلات متتبعة غير ملتزمة سوى تحديث هذا الملف.
- `package-lock.json` نظيف.
- `database/schema/` **غير موجود** (نُقل إلى `/tmp/opencode/entity-schema-backup-20261207-220152/`) لمنع `schema:load` من تجاوز المايجريشنات.
- توجد مجلدات `docs/كشف-*` و`docs/التصنيف-والتنظيم` و`docs/العقد-والمراجع` غير متتبعة، وهي سابقة وليست من العمل الحالي؛ لا تُدرج في الكوميتات.

---

## 4. قاعدة البيانات: الحالة الفعلية

| المقياس | القيمة |
|---|---|
| ملفات المايجريشن | **54** |
| جداول `public` | **51** |
| المصانع | **31** |
| البذور | **26** ملفاً |
| المعلّق | صفر (`Nothing to migrate`) |

### محتوى قاعدة التطوير بعد `migrate:fresh --seed`

```text
427 كتاباً · 100 مخطوط · 100 صوتي · 100 مرئي
114 سورة (مجموع آياتها 6236؛ جدول quran_ayahs فارغ لأن النصوص لم تُبذر)
31 عقدة محتوى: part 10 · sub-book 7 · chapter 14
5 متون تأسيسية
15 لغة · 423 مستخدماً (12 حساب دور فعلي + 411 guest)
100 وسم · 100 تصنيف · 100 مجموعة · 100 سلسلة
326 ارتباط وسم · 246 ارتباط تصنيف · 56 ارتباط مجموعة · 34 ارتباط سلسلة
280 رابط معرفي · 45 مقطع RAG · 60 موضع قراءة
30 محادثة + 150 رسالة · 199 سجل استهلاك
0 مراجعة (node_revisions) · 0 قفل · 0 عملية شجرة معلّقة
```

### الحسابات الجاهزة

| الحساب | كلمة المرور | الدور |
|---|---|---|
| `admin@admin.com` | `password` | `super_admin` |
| `super_admin@archive.org` | `password123` | `super_admin` |
| `editor@archive.org` … | `password123` | بقية الأدوار العشرة |

> الـ 411 `guest` هم مستخدمون أنشأتها المصانع/البذور، وليسوا حسابات أدوار تشغيلية.

---

## 5. الاختبارات: خط الأساس الحالي

| الطبقة | الأمر | النتيجة |
|---|---|---|
| PHP (Pest/PHPUnit) | `php artisan test --compact` | **915 ناجح · 0 فاشل · 1 incomplete** (5244 assertions) |
| JavaScript (Vitest) | `npm run test:run` | **212 ناجح · 0 فاشل** |
| Dusk — اختبار محدد | `php artisan dusk --filter=StudioContentStructureTest` | **8 ناجح · 42 assertions** |
| Dusk — الحزمة الكاملة | `php artisan dusk` | خط الأساس 36 فشلاً؛ أُصلح واحد، والباقي يحتاج إعادة قياس |

**الـ incomplete القائم:** `tests/Feature/Editor/EditorRoutingTest.php` — «Media entities logic not yet defined».

**تنبيه:** اختبارات PHP الكاملة تستخدم `RefreshDatabase` على قاعدة التطوير نفسها، فتُمسح البيانات. بعدها:

```bash
AI_AUTO_INDEX=false php artisan migrate:fresh --seed --force
```

---

## 6. المراحل المنفذة

| المرحلة | الكوميت | أبرز الناتج |
|---|---|---|
| **B1** | `7b15979` | `ContentNodeType` + `MatnNodeType` + `EditorNodeType` + Parser + Factory + قيود الأنواع |
| **B1.5** | `2895ab3` | تحقق الأنواع في `BookContentService` + إصلاح `BookChildTest` + تنقية `SeedRealisticData` |
| **B2** | `320a0b9` | triggers `path/depth/is_leaf` + Guard `parent_id` + `move_content_node` + `content:repair-tree` + `path NOT NULL` + outbox >500 |
| **B3** | `b0aec0d` | `StudioLock` + `StudioLockService` + Controller/Routes + cleanup + TTL 45s/heartbeat 30s |
| **B4** | `650a58f` | `NodeSaveService` داخل معاملة + `lockForUpdate` + stats/hash + `NodeRevisionService` |
| **B5** | `cd5884f` | `studioContracts.ts` + `docs/studio-contracts.md` + اختبارات العقد `1.0.0` |
| **F1** | `1941385` | `visual_map` من الباكند + إزالة الأنواع غير المسموحة |
| **F2** | `1eb0f81` | `useStudioLock` + heartbeat + release + 423 + حالة القفل |
| **F3** | `0b3ec27` | ربط الحفظ بالقفل والمراجعة + `save_mode` + 423 |
| **F4** | `c97fa38` | `depth/is_leaf/path` في الشجرة + `treeDisplay` بلا حساب محلي |
| **E** | `232bbf0` | إلزام `lock_token` للحفظ المفرد + `VALIDATE CONSTRAINT` + P0 + `migrate:fresh --seed` + تحديث الوثيقة |
| **إصلاح الاسترجاع** | `7d9174e` | `restoreVersion` يتطلب `lock_token` |
| **سجل النسخ — باكند** | `63baaa4` | `NodeVersionService` + `studio.versions.index/show/restore` |
| **سجل النسخ — واجهة** | `3a45146` | لوحة سجل + معاينة آمنة + استرجاع بالقفل + جلب الملخصات عند الطلب |
| **الحفظ التلقائي** | `3c8644f` | `useEditorSave({ autoStart: true })` من `StudioLayout` فقط |
| **إصلاح اختبارات** | `50aa260` + `30943da` | استرجاع `book-children` + `StudioContentStructureTest` |

---

## 7. القرارات المعمارية المثبتة

### 7.1 مصفوفة الأنواع

| الأصل | أنواع صفوف `content_nodes` | النوع الافتراضي |
|---|---|---|
| `book` | `sub-book`, `volume`, `part`, `bab`, `chapter` | `chapter` |
| `manuscript` | `folio`, `page` | `page` |
| `audio` | `segment` | `segment` |
| `video` | `segment`, `scene` | `scene` |
| `matn_nodes` | `sub-book`, `bab`, `fasl`, `matn_sentence`, `matn_bayt` | — |

ما دون العتبة (`section`, `qism`, `masalah`, `paragraph`, `page_break_anchor`, `quranic_verse`, `hadith`, `athar`, `heritage_poetry`, `scientific_footnote`, `blockquote`, `isnad_chain`, `segment_link`, `cross_entity_link`, `matn`, `sharh`, `hashiyah`, `taqrir`) يعيش في `content_json` ويمثله `EditorNodeType`.

### 7.2 الشجرة

- `path` و`depth` و`is_leaf` تُحسب بـ triggers.
- `path NOT NULL` + `CHECK (depth = nlevel(path) - 1)`.
- يُحظر تعديل `parent_id` مباشرة؛ النقل عبر `move_content_node()`.
- `content:repair-tree` للإصلاح مع `--dry-run`.
- الحذف/الاسترجاع المتسلسل عبر trigger + `pending_tree_operations` عند >500 عقدة.

### 7.3 الأقفال

- PostgreSQL حصراً عبر `studio_locks` من نوع `UNLOGGED`؛ لا Redis في التنفيذ الحالي.
- لا `node_type` ولا `pgsql::write`؛ الاتصال الافتراضي.
- TTL 45 ثانية، heartbeat 30 ثانية، `lockForUpdate`، و`cleanup_orphaned_locks()` كل دقيقة.
- `423` بالشكل `{ message, code: 'lock_conflict', locked_by, expires_at }`.

### 7.4 المراجعات

- `milestone` ينشئ مراجعة، و`autosave` لا ينشئها.
- dedupe مقابل **آخر مراجعة فقط** وفق ADR-005.
- `idx_node_revisions_hash` غير فريد على `(node_type, node_id, content_hash)`.
- `uq_node_version` فريد على `(node_id, version_number)`.

### 7.5 التفعيل النهائي E

- `lock_token` إلزامي لحفظ العقدة المفردة (`studio.save` و`api.book-children.save`) ولاسترجاع النسخ.
- **استثناء موثق:** حفظ العرض الكامل `/studio/{type}/{slug}/full/save` مسموح بلا `lock_token` حتى يتوفر قفل مستند كامل.
- أي حفظ مفرد بلا رمز أو برمز غير مطابق => `423`.

### 7.6 سجل النسخ

- `contentVersions` و`contentVersionsCount` في props الاستوديو (آخر 50، بلا محتوى كامل).
- `GET /studio/{type}/{slug}/{childId}/versions` — ملخصات عند الطلب.
- `GET /studio/{type}/{slug}/{childId}/versions/{versionNumber}` — معاينة كاملة.
- `POST /studio/{type}/{slug}/{childId}/versions/{versionNumber}/restore` — استرجاع مستقر.
- `version_number` هو المعرّف؛ لا تعتمد على index المصفوفة.
- المسار القديم `restore/{versionIndex}` يعمل وموسوم Deprecated.
- الواجهة تجلب الملخصات عند فتح اللوحة لتفادي props القديمة بعد التنقل الداخلي.

### 7.7 الحفظ التلقائي

- `useEditorSave({ autoStart: true })` من `StudioLayout` فقط.
- كل 30 ثانية، صامت، ولا يعمل أثناء حفظ جارٍ أو قبل تحميل المستند.
- يمر بحارس القفل في `EditorStore.save`؛ لا يحفظ عقدة مفردة بلا قفل مطابق.

---

## 8. قواعد العمل الملزمة

1. الكوميتات والتوثيق بالعربية دائماً.
2. **لا commit ولا push إلا بأمر صريح.**
3. لا تنفيذ من تلقاء النفس؛ المستخدم يملي الخطوات.
4. TDD: اكتب الاختبار الفاشل أولاً حيث ينطبق.
5. لا قاعدة اختبار منفصلة، ولا تعديل `phpunit.xml`، ولا helpers جديدة (قرار صريح).
6. كل اختبار يجهّز بياناته بنفسه.
7. شغّل الاختبارات المستهدفة فقط، ولا الحزمة كاملة دون إذن.
8. لا `migrate:fresh` أو `db:wipe` دون إذن؛ بيئة التطوير قابلة لإعادة البذر.
9. لا تعديل على migrations المنفذة أو Enums بعد اعتمادها.
10. لا تعديل على `resources/js/types/studioContracts.ts` أو `docs/studio-contracts.md` بعد B5 إلا بإذن صريح.
11. لا `git add -A`؛ استبعد `database/schema/` ومجلدات `docs/` غير المتتبعة.
12. بعد أي تعديل PHP: `vendor/bin/pint --dirty --format agent`.
13. لا مساس بـ `entity-ai/src` ولا بالكلون الأصلي.
14. النقد المجرد واجب، والوثيقة الحاكمة هي المرجع.

---

## 9. المتبقي والدين التقني

| # | البند | الحالة |
|---|---|---|
| 1 | **Dusk — 35 فشلاً نظرياً** | خط الأساس 36؛ أُصلح `StudioContentStructureTest`. الأسباب: 22 حالة نماذج محذوفة (`BookChild/AudioSegment/VideoSegment`) + 13 `TimeoutException` لمحدِّدات DOM قديمة. قاعدة Dusk غير مبذورة أيضاً. |
| 2 | **تطبيع `content_json`** | يُخزَّن أحياناً كمصفوفة عُقَد مجرّدة بينما Tiptap يتوقع `{type:'doc',content:[...]}`؛ القارئ يعتمد `content_html` فلا خلل ظاهر. القرار مؤجّل. |
| 3 | **شاشة المساعد الذكي** | `useAiStream.js` موجود لكن لا مكوّن Vue يستخدمه؛ الـAI متاح كواجهات API فقط. |
| 4 | **نصوص الآيات** | `quran_ayahs` فارغ؛ ينتظر `database/data/quran_ayahs.json` من مصدر موثوق. |
| 5 | **`ext-mongodb`** | ناقص على النظام؛ يُتجاوز بـ `--ignore-platform-req`. |
| 6 | **`database/schema`** | غير موجود في المشروع؛ النسخة في `/tmp/opencode/entity-schema-backup-20261207-220152/`. لا تُعده إلى المشروع. |
| 7 | **مجلدات `docs/` غير المتتبعة** | `docs/كشف-*` و`docs/التصنيف-والتنظيم` و`docs/العقد-والمراجع` سابقة، وليست من العمل الحالي. |
| 8 | **قاعدة Dusk** | تحتاج بذراً قبل اختبارات Dusk التي تلمس البيانات. |

---

## 10. مصائد مثبتة بالتجربة

1. **FK قبل PK على Postgres:** أخرج المفتاح إلى `Schema::table` أو إلى مايجريشن الجدول الهدف.
2. **`ltree`:** يُضاف بـ `ALTER TABLE ... ADD COLUMN path LTREE` عبر `DB::statement`.
3. **`vector`:** `ensureVectorExtensionExists()` يتطلب superuser؛ أنشئ الإضافة يدوياً لكل قاعدة.
4. **CTE التكراري:** أعلن أسماء أعمدة الـ CTE صراحةً وإلا فشل `42703`.
5. **`php artisan test` يُفرغ قاعدة التطوير:** `RefreshDatabase` يعمل على `entity_adapter` نفسها → أعد البذر بعده.
6. **`random_int` لا يتأثر بـ `mt_srand`:** للتكرارية استخدم `mt_rand` و`shuffle`.
7. **الأعمدة المولَّدة:** `quran_ayahs.canonical_urn` و`uuid` مولَّدة في القاعدة — لا تُكتب من Eloquent.
8. **مفاتيح غير تلقائية:** نماذج الباكيج (`Conversation`) تحتاج `id` صريحاً.
9. **`morphMap`:** أي نوع جديد في `knowledge_links.entity_type` يجب تسجيله في `AppServiceProvider::registerMorphMap()`.
10. **`Ziggy`:** خريطة الراوتات مولَّدة؛ `ziggy:generate` يسبق `build` و`dev` تلقائياً.
11. **الحذف الناعم:** لا تُضف `deleted_at` لجدول لا ينص عليه الدستور.
12. **`config/ai.php`** افتراضي `openai` بينما `.env.example` يضبط `gemini` — اضبط `.env` صراحةً.
13. **`database/schema/pgsql-schema.sql`:** وجوده يجعل `migrate` يحمّل dump قديم ويتجاوز المايجريشنات؛ أبقِه خارج المشروع.
14. **`lock_token`:** إلزامي للحفظ المفرد والاسترجاع؛ العرض الكامل استثناء موثق.
15. **`version_number`:** استخدمه في الاسترجاع، لا index المصفوفة.
16. **`contentVersions`:** قد تكون قديمة بعد التنقل الداخلي؛ اجلبها من `studio.versions.index` عند فتح اللوحة.
17. **`studio_locks`:** بلا `node_type` وبلا `pgsql::write`؛ PostgreSQL فقط.
18. **dedupe المراجعات:** مقابل آخر مراجعة فقط، والفهرس `idx_node_revisions_hash` غير فريد.
19. **`visual_map`:** من الباكند؛ لا تعرض `section/page/masalah` كأنواع صفوف للكتاب.
20. **Dusk القديم:** بعض اختبارات Dusk ما زالت تتوقع أنواعاً/محدِّدات قديمة؛ أصلحها عند لمسها.
21. **`startAutoSave`:** يبدأ من `StudioLayout` فقط، وليس من Sandbox أو EditorTest.
22. **`restoreVersion`:** يتطلب قفلاً؛ لا تستدعِه بلا `lock_token`.
23. **`node_revisions` بعد البذر:** 0 حتى أول حفظ `milestone`؛ سجل النسخ سيكون فارغاً في البداية.

---

## 11. أوامر جاهزة

```bash
cd /home/z/Documents/0-project/EntityAdapter

composer install --ignore-platform-req=ext-mongodb
npm install && npm run build

git log --oneline -5 && git status -sb
php artisan migrate:status | grep -v Ran        # يجب ألا يظهر معلّق

# إعادة البذر الكامل (تمسح قاعدة التطوير)
AI_AUTO_INDEX=false php artisan migrate:fresh --seed --force

# P0
php artisan test --compact
npm run test:run

# اختبارات مستهدفة
php artisan test --compact tests/Feature/Studio/VersionHistoryBackendTest.php
npx vitest run resources/js/Technologies/Studio/Composables/__tests__/useVersionSummaries.test.js

# Dusk
php artisan serve --port=8000
php artisan dusk --filter=StudioContentStructureTest

# إصلاح الشجرة
php artisan content:repair-tree --dry-run
php artisan content:repair-tree

# التنسيق
vendor/bin/pint --dirty --format agent
```

---

## 12. ملخص تنفيذي

اكتملت المراحل **B1–B5** و**F1–F4** و**E**، وأُضيف بعدها **سجل النسخ** (باكند + واجهة) و**الحفظ التلقائي**، وأُغلقت ثغرة `restoreVersion`، وأُصلحت اختبارات `book-children` وDusk القديم.

- P0 الحالية: **915 PHP** ناجح، 1 incomplete، 0 فاشل؛ **212 JS** ناجح.
- قاعدة التطوير: 54 مايجريشن، 51 جدولاً، 427 كتاباً، 31 عقدة محتوى، 423 مستخدماً.
- Dusk: اختبار الأنواع 8/8، والحزمة الكاملة تحتاج إعادة قياس بعد إصلاح واحد (خط الأساس 36).
- الدستور الأصلي v3.4 لم يُرقَّ بعد؛ المرجع المحدّث هو `entity_database_content_blueprint_corrections.md`.
- المتبقي الأكبر: **Dusk** (35 نظرياً) ثم تطبيع `content_json` وشاشة المساعد ونصوص الآيات و`ext-mongodb`.

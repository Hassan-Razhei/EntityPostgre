# ملف تسليم الجلسة — EntityAdapter

> **الغرض:** يحمل السياق الكامل للعمل على فرع `EntityAdapter` بحيث يستطيع أي مساعد (أو جلسة جديدة) المتابعة دون فقدان تفصيل.
> **طريقة الاستخدام:** أرفق الملف في بداية الجلسة وقل: «اقرأ ملف التسليم وواصل من حيث توقفنا».
> **آخر تحديث:** 2026-11-30 — بعد إكمال المصانع والبذور والاختبارات.

---

## 1. هوية المشروع والمسارات

| العنصر | القيمة |
|---|---|
| جذر العمل | `/home/z/Documents/0-project/EntityAdapter` |
| المستودع | `https://github.com/Hassan-Razhei/EntityPostgre.git` (الرئيسي) |
| الفرع | `EntityAdapter` — يتتبع `origin/EntityAdapter` |
| لغة التوثيق والكوميتات | العربية (إلزامية) |

### المرجع الحاكم داخل المشروع

```
.agent/database/entity_database_content_blueprint.md                     (1561 سطراً — الدستور v3.4)
.agent/database/entity_database_content_blueprint_corrections.md         (2731 سطراً — الحاكم + 16 ADR)
.agent/database/entity_database_content_blueprint_corrections_draft.md   (2599 سطراً — المسودة التنفيذية)
```

**قاعدة الترجيح:** `الاستدراك > الأصل`، وداخل الاستدراك: `ADR > DDL > مثال الكود > المعجم/التعليق`.

نسخ مطابقة في `/home/z/Documents/datacorrections/`. وسجلات الجلسات الأصلية في `/home/z/Documents/adapter/`.

---

## 2. البيئة (محدَّثة)

| العنصر | القيمة |
|---|---|
| PHP | 8.4.28 · Composer 2.8.8 |
| Laravel | 12.74.0 · `laravel/ai` 1.4.2 · `hassan-razhei/entity-ai` v1.0.0 |
| PostgreSQL | 17.12 · القاعدة `entity_adapter` (مستخدم/كلمة مرور بنفس الاسم) |
| الإضافات | `vector` · `ltree` · `pg_trgm` — منشأة بصلاحية superuser يدوياً |
| Node | v20.19.2 · npm 9.2.0 |
| المتصفح (Dusk) | chromium 156 + chromedriver 156 (مثبّتان على النظام) |
| إضافات PHP | `ext-gd` **مثبّتة الآن** · `ext-mongodb` **ما زالت ناقصة** |

### أوامر التثبيت المطلوبة

```bash
# التبعيات (mongodb ناقص على النظام)
composer install --ignore-platform-req=ext-mongodb

# الواجهة
npm install && npm run build      # build يولّد Ziggy تلقائياً ثم Vite
```

### قاعدة Dusk (منفصلة)

```
entity_dusk_db  — منشأة، ومُرحّلة، وتحتوي vector/ltree/pg_trgm
.env.dusk.local + .env.dusk  — على قاعدة entity_dusk_db و SESSION_DRIVER=database
```

> `.env.dusk*` مُضافة إلى `.gitignore` (تحمل مفاتيح حقيقية).

---

## 3. حالة git

آخر الكوميتات (الأحدث أولاً):

```text
59de18f إزالة مخالفة الدستور: حذف الحذف الناعم من جدول الخزائن
5719447 إصلاح دور حساب الإدارة المبذور (كان guest فيُحجب بـ403)
f8d8d59 ترحيل اختبارات المصانع المؤقتة إلى اختبار دائم
ceaa8b1 بذر الأنواع الخاصة من العُقَد داخل الفصول
735c7d3 توسيع مصنع عقد المحتوى بحالات كل أنواع العُقَد
075eb80 إثراء نصوص عقد المحتوى لتغذية فهرس RAG
db725c0 إضافة نماذج ومصانع سجلات التشغيل
13b58c1 بذر محادثات المساعد الذكي ورسائلها
5c8467f بذر فهرس RAG (content_chunks)
0507338 إضافة شبكة المعرفة (KnowledgeLink)
e9bcf6b بذر مواضع القراءة
0389a1b تثبيت البذرة العشوائية
727b89b بذر سجلات استهلاك المساعد
c6aa3c1 ربط الجسور البوليمورفية
682ce80 إضافة سجل المتون التأسيسية
19a206d إضافة السجل المعياري للقرآن + اللغات
5c78a8d توسيع محتوى الاستوديو + استدعاء باذر المستخدمين
abfac2f إصلاح بذر قاعدة البيانات
651b24e مواءمة المصانع والنماذج مع المخطط
206f165 توليد Ziggy تلقائياً + تحصين بيئات Dusk
```

الفرع مدفوع بالكامل، وشجرة العمل نظيفة إلا `package-lock.json`.

---

## 4. قاعدة البيانات: الحالة الفعلية

| المقياس | القيمة |
|---|---|
| ملفات المايجريشن | **48** |
| جداول `public` | **51** |
| المصانع | **31** |
| البذور | **27** ملفاً (بينها `DatabaseSeeder` و`SeedRealisticData`) |
| المعلّق | صفر (`Nothing to migrate`) |

### محتوى قاعدة التطوير بعد `migrate:fresh --seed`

```
427 كتاباً · 100 مخطوط · 100 صوتي · 100 مرئي
114 سورة (6236 آية إجمالاً — بلا نصوص آيات)
5 كتب بمحتوى استوديو (51 عقدة، 7 أنواع)
5 متون تأسيسية (الآجرومية + مثال منظوم)
15 لغة · 12 حساب دور + admin@admin.com
326 وسم-ارتباط · 246 تصنيف-ارتباط · 56 مجموعة · 34 سلسلة
280 رابط معرفي · 45 مقطع RAG · 60 موضع قراءة
30 محادثة + 150 رسالة · 199 سجل استهلاك
```

### الحسابات الجاهزة

| الحساب | كلمة المرور | الدور |
|---|---|---|
| `admin@admin.com` | `password` | `super_admin` |
| `super_admin@archive.org` | `password123` | `super_admin` |
| `editor@archive.org` … | `password123` | بقية الأدوار الاثني عشر |

---

## 5. الاختبارات: خط الأساس الحالي

| الطبقة | الأمر | النتيجة |
|---|---|---|
| PHP (Pest/PHPUnit) | `php artisan test` | **676 ناجح · 0 فاشل · 1 incomplete** |
| JavaScript (Vitest) | `npm run test:run` | **138 ناجح · 0 فاشل** |
| Dusk (متصفح) | `php artisan dusk` | 30 ناجح · **36 فاشل** |

### اختبار المصانع الدائم

`tests/Feature/Factories/FactorySmokeTest.php` — 22 اختباراً و103 تأكيدات، يغطي:
slug التلقائي وتحديثه · توافقيات `duration/pages/name/manuscript_century/location/data` ·
أنواع عقد المحتوى الثمانية · دورة النسخ عبر `node_revisions` · تفرد المقاطع وpgvector ·
تسلسل المراجعات بالمحفز · URN الروابط · محادثات/استهلاك/مواضع قراءة.

---

## 6. المصانع والبذور: التغطية

| الفئة | العدد |
|---|---|
| جداول لها مصنع + بيانات | 46 |
| بلا مصنع/باذر بوعي (سجلات وقت تشغيل) | `studio_locks` · `pending_tree_operations` |

### نماذج أُضيفت في هذه المرحلة

`QuranSurah` · `QuranAyah` · `MatnNode` · `KnowledgeLink` · `NodeRevision` · `NodeRedirect` · `BlockLineage`

### بذور أُضيفت/أُصلحت

`LanguageSeeder` · `QuranSeeder` · `MatnNodeSeeder` · `EntityRelationsSeeder` · `AiUsageLogSeeder` · `ReadingPositionSeeder` · `KnowledgeLinkSeeder` · `ContentChunkSeeder` · `AgentConversationSeeder` + إصلاح `DatabaseSeeder` و`BookEcosystemSeeder` و`UserSeeder` و`BookContentSeeder`.

**البذر حتمي:** `mt_srand(20261130)` واختيار بالفهرس — تشغيلان متتاليان يعطيان أرقاماً متطابقة.

---

## 7. قواعد العمل الملزمة

1. الكوميتات بالعربية دائماً.
2. لا `push` إلا بأمر صريح.
3. لا تنفيذ من تلقاء النفس؛ المستخدم يملي الخطوات.
4. منهجية التحقق: `php -l` ← `migrate --force` ← استعلام تحقق فعلي ← اختبار سلبي عند الحاجة.
5. لا `migrate:fresh` بلا إذن (يمسح البيانات).
6. **النقد المجرد واجب** ولا يُقبل التمليق.
7. الوثيقة الحاكمة هي المرجع؛ أي تصحيح يُطبَّق في الوثيقة والكود معاً.
8. لا مساس بـ `entity-ai/src` ولا بالكلون الأصلي.

---

## 8. المتبقي والدين التقني

| # | البند | التفصيل |
|---|---|---|
| 1 | **Dusk — 36 فشلاً** | 22 حالة `Class "App\Models\BookChild/AudioSegment/VideoSegment" not found` (نماذج حُذفت في Cycle 4) + 13 `TimeoutException` (محدِّدات DOM قديمة مثل `#name`) |
| 2 | **تطبيع `content_json`** | يُخزَّن كمصفوفة عُقَد مجرّدة بينما Tiptap يتوقع `{type:'doc',content:[...]}`؛ القارئ يعتمد `content_html` فلا خلل ظاهر. القرار مؤجّل بطلب المستخدم |
| 3 | **شاشة المساعد الذكي** | `resources/js/Composables/useAiStream.js` موجود لكن **لا مكوّن Vue يستخدمه**؛ الـAI متاح كواجهات API فقط |
| 4 | **نصوص الآيات** | `QuranSeeder` ينتظر `database/data/quran_ayahs.json` من مصدر موثوق (لا يُختلق نص قرآني) |
| 5 | **`ext-mongodb`** | ناقص على النظام؛ يُتجاوز بـ `--ignore-platform-req` |
| 6 | **`package-lock.json`** | تغيّر من `npm install` ولم يُدرج في الكوميتات |
| 7 | **`MEDIA_DISK_PATH`** | أصبح نسبياً في `.env.example` و`.env` — تم |

---

## 9. مصائد مثبتة بالتجربة (وفّرت أخطاء متكررة)

1. **FK قبل PK على Postgres:** أي مفتاح ذاتي أو يشير لجدول أحدث رتبة يفشل على قاعدة جديدة → أخرجه إلى `Schema::table` أو إلى مايجريشن الجدول الهدف.
2. **`ltree`:** يُضاف بـ `ALTER TABLE ... ADD COLUMN path LTREE` عبر `DB::statement` بعد الإنشاء.
3. **`vector`:** `ensureVectorExtensionExists()` يتطلب superuser؛ أنشئ الإضافة يدوياً مرة لكل قاعدة.
4. **CTE التكراري:** أعلن أسماء أعمدة الـ CTE صراحةً (`WITH RECURSIVE x(col1,…) AS`) وإلا فشل `42703`.
5. **`php artisan test` يُفرغ قاعدة التطوير:** `RefreshDatabase` يعمل على نفس `entity_adapter` → أعد البذر بعده.
6. **`random_int` لا يتأثر بـ `mt_srand`:** للتكرارية استخدم `mt_rand` و`shuffle` (‏Mt19937) أو اختياراً بالفهرس.
7. **الأعمدة المولَّدة:** `quran_ayahs.canonical_urn` و`uuid` مولَّدة في القاعدة — لا تُكتب من Eloquent.
8. **مفاتيح غير تلقائية:** نماذج الباكيج (`Conversation`) تحتاج `id` صريحاً.
9. **`morphMap`:** أي نوع جديد في `knowledge_links.entity_type` يجب تسجيله في `AppServiceProvider::registerMorphMap()` وإلا خُرق قيد `CHECK`.
10. **`Ziggy`:** خريطة الراوتات ملف مولَّد؛ صار `ziggy:generate` يسبق `build` و`dev` تلقائياً.
11. **الحذف الناعم:** لا تُضف `deleted_at` لجدول لا ينص عليه الدستور (حدث مع `shelves` وأُزيل).
12. **`config/ai.php`** افتراضي `openai` بينما `.env.example` يضبط `gemini` — اضبط `.env` صراحةً.

---

## 10. أوامر جاهزة

```bash
cd /home/z/Documents/0-project/EntityAdapter

composer install --ignore-platform-req=ext-mongodb
npm install && npm run build

git log --oneline -5 && git status -sb
php artisan migrate:status | grep -v Ran        # يجب ألا يظهر معلّق

AI_AUTO_INDEX=false php artisan migrate:fresh --seed --force
php artisan test
npm run test:run

# تشغيل التطبيق
php artisan serve

# Dusk (يحتاج خادماً يعمل على 8000 + قاعدة entity_dusk_db)
php artisan serve --env=dusk --port=8000 &
php artisan dusk
```

---

## 11. ملخص تنفيذي

الوثيقة الحاكمة مكتملة والبنود السبعة منفّذة، والمايجريشنات 48 مطابقة للدستور، والمصانع والبذور تغطي كل الجداول الوظيفية ببذر حتمي، واختبارات PHP وJS خضراء بالكامل (‏676/138). المتبقي الأكبر هو **اختبارات Dusk** (‏36 فشلاً) وأصلها نماذج أُزيلت في Cycle 4 ومحدِّدات DOM قديمة، ثم تطبيع شكل `content_json` وبناء شاشة المساعد.

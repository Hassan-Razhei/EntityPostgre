# اصطلاحات المايجريشن (Migrations Conventions)

> **النطاق:** كل ملف يُضاف أو يُعدّل تحت `database/migrations/`.
>
> **البيئة المرجعية:** Laravel 12 + PostgreSQL، مع امتدادات `ltree` و`pg_trgm` و`vector`.
>
> **الهدف:** الحفاظ على ترتيب قابل للتتبع، وقابلية تراجع موثوقة، ومنع الانحراف بين مخطط قاعدة البيانات و`app/Enums` والاختبارات.

هذا المستند عملي: يصف ما يجب كتابته فعلاً في الملفات الجديدة، وما يجب رفضه في مراجعة الـ PR.

---

## 0. القواعد الذهبية

1. **مايجريشن واحد = مسؤولية واحدة**: جدول واحد، أو مجموعة دوال/محفّزات مترابطة، أو امتدادات domain واحد.
2. **البادئة فريدة دائماً**: لا تُعد رقم مايجريشن قائم لتُدخل ملفاً في المنتصف. أضف بعد آخر مايجريشن.
3. **كل ما يستطيعه `Schema Builder` يُكتب في `Blueprint`**: لا SQL خام إلا للاستثناءات المذكورة في القسم 4.
4. **`down()` جزء من التعريف، لا لاحقة اختيارية**: كل `up()` له `down()` يعكسه.
5. **بعد الإصدار لا تُعدّل التاريخ**: أي تغيير بعد release يُضاف كـ migration جديد.
6. **قبل release يجوز الطي**: في مرحلة التطوير، عدّل مايجريشن الإنشاء الأساسي بدلاً من إضافة `add_*`.
7. **`config/database.php` خارج نطاق مهام المايجريشن**: لا تغيّره لتسهيل migration. إن احتجت اتصالاً غير افتراضي، استخدم `Schema::connection()` و`DB::connection()` صراحةً.

---

## 1. التسمية (Naming)

### 1.1 جدول الإنشاء

النمط:

```text
YYYY_MM_DD_HHMMSS_create_<table>_table.php
```

أمثلة:

| الغرض | اسم الملف |
| --- | --- |
| جدول أعمال | `2026_02_01_090000_create_book_notes_table.php` |
| جدول محوري | `2026_02_01_091500_create_book_noteables_table.php` |
| دوال domain | `2026_02_01_093000_create_node_functions.php` |
| امتدادات domain | `2026_02_01_094500_create_analytics_extensions.php` |
| دالة worker | `2026_02_01_100000_create_pending_tree_outbox_worker_function.php` |
| جدول إعدادات | `2026_02_01_101500_create_reading_preferences_table.php` |

> الأسماء أعلاه توضيحية للبادئة والنمط، وليست أرقاماً محجوزة. احسب البادئة الفعلية من آخر مايجريشن موجود وقت التنفيذ.
>
> **تنظيف لمرة واحدة:** أُعيد ترقيم دفعة `2026_01_01_*` مرة واحدة أثناء التطوير إلى `000001..000040` لإزالة البادئات المكررة. بعد هذا التنظيف، أسماء المايجريشن **append-only**: لا تُعِد ترقيم أو تُغيّر اسم أي مايجريشن قائم مرة أخرى. المايجريشن الجديد يُلحق بعد آخر بادئة.
>
> دالة worker للصندوق الصادر أصبحت الآن `2026_01_01_000040_create_pending_tree_outbox_worker_function.php`. الملفات الوحيدة خارج دفعة `2026_01_01_*` هي `0001_01_01_*` و`2026_11_26_*`، وتُترك كما هي.
>
> **تحذير للقواعد القائمة:** إعادة التسمية تغيّر أسماء المايجريشن المخزّنة في جدول `migrations`. أي قاعدة تطوير/اختبار/Dusk شغّلت الأسماء القديمة يجب أن تُعاد بناؤها بـ `migrate:fresh` على قاعدة معزولة ومعتمدة، أو يراجع مسؤول قاعدة البيانات صفوف `migrations` ويحدّثها يدوياً. لا تُشغّل `php artisan migrate` عادياً على قاعدة قديمة بعد إعادة الترقيم؛ سيعتبر الأسماء الجديدة غير منفذة ويحاول إنشاء جداول قائمة.
>
> **ملاحظة تاريخية:** ملفات التحليل التاريخية تحت `docs/` (مثل `docs/كشف-*`) تُبقي أسماء المايجريشن القديمة عمداً كأدلة تاريخية، ولا يحدّثها هذا التنظيف.

### 1.2 قواعد البادئة (Prefix)

- البادئة = `YYYY_MM_DD_HHMMSS` (أو صيغة المجموعة المعتمدة في المشروع `YYYY_MM_DD_0000NN`)، ويجب أن تكون **فريدة**.
- **لا تُعِد استخدام بادئة موجودة**، ولا تُدخل ملفاً بين ملفين قائمين.
- **أضف دائماً بعد آخر مايجريشن**، ما لم يكن الملف من نوع يجب أن يسبق الجداول التي تعتمد عليه (مثل الامتدادات؛ انظر 2.4).
- بادئات `0001_01_01_*` محجوزة للبنية الأساسية (ملفات إطار Laravel وامتدادات PostgreSQL الأساسية مثل `create_postgres_extensions`). لا تُضف إليها ملفات domain جديدة.
- الترتيب في الاسم هو عقد تشغيلي: `migrate` يشغّل الملفات أبجدياً حسب الاسم. اسم جميل ببادئة خاطئة = ترتيب خاطئ.

### 1.3 أسماء الدوال والملفات المرافقة

| النوع | النمط | مثال |
| --- | --- | --- |
| جداول | `..._create_<table>_table.php` | `..._create_book_notes_table.php` |
| دوال | `..._create_<domain>_functions.php` | `..._create_node_functions.php` |
| امتدادات | `..._create_<domain>_extensions.php` | `..._create_analytics_extensions.php` |
| دالة worker | `..._create_<domain>_worker_function.php` | `..._create_pending_tree_outbox_worker_function.php` |

- `<domain>` اسم قصير بالإنجليزية بنمط `snake_case` (`node`، `analytics`، `pending_tree_outbox`).
- لا تُنشئ ملف «دوال عامة» واسع النطاق بلا domain واضح. الدوال تُجمَّع حسب المجال الذي تخدمه جداوله.
- دوال المحفّزات (trigger functions) تُسمّى `fn_<purpose>`، ويُسمّى المحفّز نفسه `trg_<table>_<purpose>` (انظر القسم 6).

---

## 2. الترتيب (Ordering)

### 2.1 الأب قبل الابن

أنشئ الجدول المرجعي (parent) قبل الجدول الذي يشير إليه (child) كلما أمكن:

```text
..._create_publishers_table.php
..._create_books_table.php
..._create_book_notes_table.php
```

إذا كان الجدول الأب سيُنشأ لاحقاً، فلا تضع `constrained()` في `Schema::create`؛ لأن PostgreSQL سيرفض الإشارة إلى جدول غير موجود. أنشئ الجدول أولاً بلا FK، ثم أضف القيد في مايجريشن الأب عبر `Schema::table` (انظر 2.3).

### 2.2 المفاتيح الدائرية (Circular FKs)

عند وجود اعتماد متبادل بين جدولين:

1. أنشئ الجدولين بلا أحد القيدين المتقابلين.
2. أضف القيد المتأخر في `Schema::table` بعد اكتمال الجدولين.
3. في `down()`، احذف القيد المتأخر **قبل** حذف الجدول المرجعي.

هذا ينطبق أيضاً على الجدول ذاتي المرجعية (self-referencing): أنشئ `PRIMARY KEY` داخل `create`، ثم أضف `FOREIGN KEY` في `Schema::table` بعد اكتمال الجدول، كما في `categories.parent_id`.

### 2.3 الجداول المحورية التي تسبق جدولها المرجعي

الوضع المسموح والمستخدم في المشروع: تُنشأ جداول pivot قبل الجدول المرجعي (مثل `authorables` قبل `authors`)، ثم يُضاف FK في مايجريشن الأب:

```php
Schema::table('authorables', function (Blueprint $table) {
    $table->foreign('author_id')
        ->references('id')
        ->on('authors')
        ->cascadeOnDelete();
});
```

هذا يجعل ترتيب `down()` إلزامياً: احذف FK أولاً، ثم الجدول الأب.

### 2.4 الامتدادات (Extensions) قبل أول جدول يستخدمها

`CREATE EXTENSION` يجب أن يسبق أي جدول أو فهرس يستخدم النوع الذي يقدمه (`ltree`، `vector`، `pg_trgm`). لذلك:

- مايجريشن الامتدادات يأخذ بادئة **أسبق** من جداول الميزة، مع بقاء البادئة فريدة.
- لا تُضمّن `CREATE EXTENSION` داخل `up()` الخاص بالجدول إلا إذا كان الامتداد خاصاً بهذا الجدول فقط ولا يستخدمه غيره؛ والأفضل ملف extensions مستقل.
- الامتدادات المشتركة لا تُحذف في `down()` (انظر 5.4).

### 2.5 الطي في التطوير مقابل الإضافة بعد الإصدار

| المرحلة | القاعدة |
| --- | --- |
| **قبل release** | عدّل مايجريشن الإنشاء الأساسي مباشرة (fold). لا تُنشئ `add_*` جديدة. أعد ترقيم/دمج الملفات عند الحاجة ضمن chore مستقل. |
| **بعد release** | لا تعدّل مايجريشن مُشغَّل في بيئة مشتركة. أضف مايجريشن جديداً (Forward-only). |
| **بيانات production** | أي migration بعد release يجب أن يفترض وجود بيانات، ويكون قابلاً للتراجع أو موثّقاً بوضوح إن كان الهدم مقصوداً. |

أمثلة على الطي المسموح قبل release:

- إضافة عمود إلى جدول موجود → ضعه داخل `Schema::create` الأصلي.
- تغيير نوع عمود → عدّل تعريفه الأصلي، مع الحفاظ على كل خصائصه (nullable/default/comment/index).
- إضافة CHECK جديد → أضفه إلى نفس `up()` الذي أنشأ الجدول.
- إعادة تسمية index → عدّل اسمه في `Blueprint`.

ممنوع قبل release أيضاً: إنشاء سلسلة `add_status_to_books_table` ثم `add_index_to_books_table` ثم `drop_index...`. النتيجة مخطط غير قابل للقراءة.

---

## 3. فحص المشغّل (Driver Checks)

### 3.1 النمط المعتمد

استخدم دائماً:

```php
if (Schema::getConnection()->getDriverName() !== 'pgsql') {
    return;
}
```

أو عند تكرار الفحص:

```php
$isPgsql = Schema::getConnection()->getDriverName() === 'pgsql';
```

### 3.2 قواعد إلزامية

- **لا تستخدم `DB::getDriverName()` في مايجريشن جديد.** النمط القديم موجود في ملفات سابقة وسيُنظَّف تدريجياً، لكنه ليس القدوة.
- افحص **driver** لا اسم قاعدة البيانات، ولا البيئة (`APP_ENV`)، ولا وجود امتداد بشكل ضمني.
- ضع الفحص في بداية `up()` و`down()` قبل أي SQL خاص بـ PostgreSQL.
- إذا كان الملف كله PostgreSQL-only، فالفحص كافٍ. لا تُضف فروع SQLite/MySQL إلا إذا كان الملف مشتركاً فعلاً ومطلوباً دعمهما.
- لا تفترض أن `Schema::getConnection()` يعيد الاتصال الافتراضي إن كنت تعمل على اتصال آخر؛ استخدم `Schema::connection($name)` كما في 3.3.

### 3.3 اتصال غير افتراضي

إن كان المخطط موجوداً على اتصال مسمّى (مثلاً اتصال تقارير منفصل):

```php
$connection = 'reporting';
$isPgsql = Schema::connection($connection)
    ->getConnection()
    ->getDriverName() === 'pgsql';

if (! $isPgsql) {
    return;
}

Schema::connection($connection)->create('daily_stats', function (Blueprint $table) {
    // ...
});

DB::connection($connection)->statement('CREATE INDEX IF NOT EXISTS ...');
```

- لا تخلط `Schema::create()` على الاتصال الافتراضي مع `DB::connection($name)->statement()`.
- `config/database.php` **خارج النطاق**: لا تُضف اتصالاً جديداً أو تغيّر الإعدادات كجزء من مايجريشن. إن كان الاتصال غير موجود، فهذه مهمة منفصلة تتطلب موافقة.

---

## 4. SQL الخام (Raw SQL)

### 4.1 متى يُسمح؟

فقط عندما لا يستطيع `Schema Builder` التعبير عن الميزة. القائمة المغلقة عملياً:

- فهارس `GIN` و`HNSW` و`GiST` وأنواع الفهارس المتقدمة.
- أعمدة/فهارس `ltree`.
- قيود `CHECK` (خاصة `ANY (ARRAY[...])` و`IN (...)` المركبة).
- الدوال والمحفّزات (`FUNCTION` / `TRIGGER`).
- الفهارس الجزئية (partial) وفهارس التعبيرات (expression indexes).
- جداول/إعدادات `UNLOGGED`.
- `CREATE EXTENSION` وإعداداته.
- تعليقات SQL على أعمدة أُضيفت بـ SQL خام (`COMMENT ON COLUMN`) عندما لا تتوفر عبر `->comment()`.

كل ما عدا ذلك يُكتب في `Blueprint`: الأعمدة، المفاتيح، الفهارس العادية، القيود الفريدة، `timestampsTz`، إلخ.

### 4.2 صياغة الملف

- الدوال متعددة الأسطر داخل **nowdoc** `<<<'SQL'` وليس heredoc قابل للتوسيع.
- مجموعة العبارات في مصفوفة ثم `foreach` واحد؛ لا تكرر `DB::statement` يدوياً لعشرات العبارات.
- استخدم `CREATE OR REPLACE FUNCTION` بدل `CREATE FUNCTION` عند التعريفات القابلة للإعادة.
- استخدم `IF NOT EXISTS` حيث يدعمها PostgreSQL فعلاً:
  - مدعوم: `CREATE EXTENSION IF NOT EXISTS`، `CREATE INDEX IF NOT EXISTS`، `ALTER TABLE ... ADD COLUMN IF NOT EXISTS`.
  - غير مدعوم: `CREATE FUNCTION IF NOT EXISTS`، `ALTER TABLE ... ADD CONSTRAINT IF NOT EXISTS`. لا تختلق حلاً بـ dynamic SQL إلا لضرورة موثّقة.
- المحفّزات: `DROP TRIGGER IF EXISTS ... ON ...;` ثم `CREATE TRIGGER ...` (لأن `CREATE TRIGGER` لا يقبل `IF NOT EXISTS` في النمط المعتمد).
- **لا تُدرج أي مدخل مستخدم في نص SQL.** لا `request()`، لا `config()`، لا متغيرات بيئة. أسماء الجداول/الأعمدة ثوابت مكتوبة في الملف. إن احتجت قيمة بيانات، استخدم bindings: `DB::statement($sql, [$value])`.

### 4.3 `search_path` إلزامي لكل دالة

كل دالة جديدة — سواء `plpgsql` أو `SQL` — يجب أن تنتهي بـ:

```sql
SET search_path = pg_catalog, public, pg_temp
```

بدون هذا السطر، يمكن أن تتأثر الدالة بـ `search_path` الخاص بالجلسة، وهذا خطر أمني وسلوكي.

### 4.4 مثال كامل: دالة + محفّز

```php
public function up(): void
{
    if (Schema::getConnection()->getDriverName() !== 'pgsql') {
        return;
    }

    $statements = [
        <<<'SQL'
        CREATE OR REPLACE FUNCTION fn_books_search_vector()
        RETURNS trigger AS $$
        BEGIN
            NEW.search_vector :=
                pg_catalog.to_tsvector('simple', COALESCE(NEW.title, ''));

            RETURN NEW;
        END;
        $$ LANGUAGE plpgsql
        SET search_path = pg_catalog, public, pg_temp
        SQL,
        'DROP TRIGGER IF EXISTS trg_books_search_vector ON books;',
        <<<'SQL'
        CREATE TRIGGER trg_books_search_vector
        BEFORE INSERT OR UPDATE OF title ON books
        FOR EACH ROW
        EXECUTE FUNCTION fn_books_search_vector()
        SQL,
    ];

    foreach ($statements as $statement) {
        DB::statement($statement);
    }
}
```

> المثال توضيحي؛ لا تفترض وجود عمود `search_vector` في `books` قبل إضافته في نفس التغيير.

---

## 5. `down()`

### 5.1 القواعد

1. **يعكس `up()` بالترتيب المعاكس.**
2. **احذف المحفّزات قبل الدوال**: `DROP TRIGGER IF EXISTS ... ON ...;` ثم `DROP FUNCTION IF EXISTS name(argtypes);`.
3. **احذف الدوال قبل الجداول التابعة**: الجدول لا يحذف الدوال تلقائياً.
4. **احذف FKs المضافة إلى جداول سابقة قبل حذف الجدول المرجعي**: هذا هو الخطأ الأكثر شيوعاً عند وجود جداول pivot أُنشئت قبل جدولها الأب.
5. **استخدم `dropIfExists`** للجداول، و`DROP ... IF EXISTS` للدوال والمحفّزات.
6. **لا تحذف الامتدادات المشتركة** (`ltree`، `pg_trgm`، `vector`). `down()` لملف الامتدادات يبقى فارغاً مع تعليق يوضّح السبب.
7. ** signature الدالة جزء من اسمها عند الحذف**: `DROP FUNCTION IF EXISTS fn_x(uuid, integer);` وليس `DROP FUNCTION IF EXISTS fn_x;` عند وجود overloads.
8. **لا تحذف بيانات أعمال** في `down()`؛ الهدم مخططي فقط. إن كان الهدم يفقد بيانات بطبيعته، وثّق ذلك في تعليق واضح.
9. **افحص driver في `down()` أيضاً** بنفس نمط `up()`.

### 5.2 مثال `down()` مع `dropForeign`

هذا المثال يطابق نمط `authors` مع الجداول المحورية التي أُنشئت قبله (`authorables` و`series`):

```php
public function down(): void
{
    // 1) احذف FKs المضافة إلى جداول سابقة قبل حذف authors.
    Schema::table('authorables', function (Blueprint $table) {
        $table->dropForeign(['author_id']);
    });

    Schema::table('series', function (Blueprint $table) {
        $table->dropForeign(['author_id']);
    });

    // 2) أخيراً الجدول نفسه.
    Schema::dropIfExists('authors');
}
```

> هذا المثال يطابق `authors` الفعلي: لا توجد فيه محفّزات أو دوال. إن كان `up()` ينشئ محفّزات/دوالاً، فاحذف المحفّزات ثم الدوال قبل حذف الجدول.

ملاحظات على المثال:

- `dropForeign(['author_id'])` يبني الاسم الافتراضي `authorables_author_id_foreign`. إن سمّيت القيد صراحةً عند الإضافة، مرّر الاسم الصريح نفسه هنا.
- لا تحتاج إلى `dropIndex` قبل `dropIfExists` للجدول؛ حذف الجدول يحذف فهارسه وقيوده. تحتاجها فقط إذا كان الفهرس/القيد على جدول **سيبقى** بعد هذا المايجريشن.
- إذا أضاف `up()` قيد `CHECK` إلى جدول قائم، فاحذفه في `down()` بـ `ALTER TABLE ... DROP CONSTRAINT IF EXISTS chk_...;`.

### 5.3 التحقق من التراجع

على قاعدة الاختبار المخصصة فقط:

```bash
# 1) تأكد من اسم القاعدة الفعلي قبل أي أمر هدم
php artisan tinker --execute 'echo DB::connection()->getDatabaseName(), PHP_EOL;'

# 2) تراجع كل المايجريشنات ثم أعد تشغيلها
php artisan migrate:rollback
php artisan migrate
```

استخدم `migrate:rollback` كاملاً، لا `--step=1`: الإصلاح قد يكون في مايجريشن قديم مثل `authors` أو `bookers`، ولا يصل إليه التراجع بخطوة واحدة.

بعد التراجع تحقق يدوياً (في `psql` أو عبر اختبار) من:

- اختفاء الدوال: `\df fn_*`
- اختفاء المحفّزات: `SELECT tgname FROM pg_trigger WHERE tgrelid = 'authors'::regclass;`
- اختفاء FK من الجدول السابق: `\d authorables`
- عدم بقاء جداول/أعمدة يتيمة.

### 5.4 استثناء الامتدادات

```php
public function down(): void
{
    // لا نحذف الامتدادات المشتركة؛ قد تعتمد عليها مخططات أخرى.
}
```

هذا هو النمط المتبع في `create_postgres_extensions`، ويجب الالتزام به.

---

## 6. تسمية الفهارس والقيود

| النوع | النمط | مثال |
| --- | --- | --- |
| فهرس | `idx_<table>_<purpose>` | `idx_books_status_featured` |
| قيد فريد | `uq_<table>_<purpose>` | `uq_books_canonical_urn` |
| قيد تحقق | `chk_<table>_<purpose>` | `chk_books_status` |
| محفّز | `trg_<table>_<purpose>` | `trg_books_search_vector` |
| دالة | `fn_<purpose>` | `fn_books_search_vector` |

قواعد:

- استخدم **`uq_` فقط**، وليس `uniq_` أو `unique_`.
- `<purpose>` بالإنجليزية و`snake_case`، ويصف الغرض لا الآلية: `status_featured` أفضل من `index_1`.
- مرّر الاسم صراحةً للفهارس المهمة:
  ```php
  $table->index(['status', 'is_featured'], 'idx_books_status_featured');
  ```
- **لا تعتمد على أسماء Laravel الافتراضية** للفهارس المهمة (`books_slug_unique`، `books_status_index`)، لأنها صعبة التتبع عند الحذف/إعادة التسمية، وقد تتعارض مع أسماء PostgreSQL التلقائية.
- أسماء `PRIMARY KEY` الافتراضية (`<table>_pkey`) مقبولة. أسماء FK الافتراضية مقبولة أيضاً **إلا** إذا كان القيد سيُحذف من مايجريشن لاحق/مختلف؛ حينها سمّه صراحةً باسم مستقر (مثل `fk_authorables_author_id`) واستخدمه في `down()`.
- احترم حد PostgreSQL لطول المعرف (63 بايت). لا تُطِل الاسم بأسماء مكررة أو تواريخ.
- لا تُعيد تسمية فهرس قائم بعد release داخل نفس مايجريشن الإنشاء؛ استخدم مايجريشن جديداً.

---

## 7. الطوابع الزمنية (Timestamps)

كل الأعمدة الزمنية في المخطط الجديد تُخزَّن بالتوقيت العالمي UTC، وتُعرض بالتوقيت المحلي في طبقة العرض فقط.

| الحالة | الاستخدام |
| --- | --- |
| الزوج القياسي بلا تعليقات | `$table->timestampsTz(6);` |
| زوج قياسي مع تعليقات/`useCurrent` | `timestampTz('created_at', 6)` و`timestampTz('updated_at', 6)` منفصلين |
| حذف ناعم | `softDeletesTz('deleted_at', 6)` أو `timestampTz(...)->nullable()` مع تعليق |
| طابع حدثي | `timestampTz('<event>_at', 6)->nullable()->comment('...')` |

مثال التعليقات و`useCurrent` (النمط السائد في جداول domain):

```php
$table->timestampTz('created_at', 6)->useCurrent()->comment('تاريخ الإنشاء');
$table->timestampTz('updated_at', 6)->useCurrent()->comment('تاريخ التحديث');
$table->timestampTz('deleted_at', 6)->nullable()->comment('ختم الحذف');
```

قواعد:

- **لا تستخدم `timestamp()` أو `timestamps()` بلا `Tz`** في مايجريشن جديد.
- الدقة `6` (microseconds) هي المعيار للزوج القياسي وأعمدة الأحداث المهمة.
- لا تكتب `CURRENT_TIMESTAMP` يدوياً في SQL عندما يكفي `useCurrent()` في `Blueprint`.
- لا تُخزّن توقيتاً محلياً أو نصاً بدل `timestamptz`.
- إن استخدمت `timestampsTz(6)` ثم احتجت تعليقاً على أحد العمودين، افصلهما؛ لا تُضف تعليقاً على الزوج المدمج.

---

## 8. الـ Enums وقيود `CHECK`

### 8.1 المصدر الوحيد للحقيقة

- `app/Enums/*.php` هو المرجع الدلالي لقيم الحالة/النوع.
- قيود `CHECK` في قاعدة البيانات هي انعكاس لتلك القيم، وليست مصدراً بديلاً.
- لا تُنشئ PostgreSQL native enum (`CREATE TYPE ... AS ENUM`) لهذه الأعمدة؛ المشروع يعتمد `varchar` + `chk_...`.
- اكتب قيم القيد **حرفياً** في SQL للحفاظ على ثبات تاريخ المايجريشن، واعتبر enum المرجع الذي تُطابق معه القيم. تغيير enum مستقبلاً لا يجب أن يُغيّر سلوك مايجريشن قديم.

### 8.2 تغيير enum

عند إضافة/حذف/إعادة تسمية قيمة في PHP enum:

1. عدّل القيد المقابل في **نفس تغيير التطوير** (fold في مايجريشن الإنشاء قبل release).
2. أضف/حدّث اختبار يثبت أن القيد يقبل القيم الجديدة ويرفض غيرها.
3. تحقق من توافق البيانات الموجودة قبل تشديد القيد.

مثال:

```php
DB::statement(
    "ALTER TABLE books ADD CONSTRAINT chk_books_status
     CHECK (status IN ('draft', 'transcribed', 'verified', 'revised', 'curriculum', 'scholarly', 'published'));"
);
```

### 8.3 `CheckConstraintEnumTest`

- كل قيد enum جديد بصيغة `ANY (ARRAY[...])` أو `IN (...)` يجب أن يُضاف إلى `CheckConstraintEnumTest`.
- إن كان القيد **يجب ألا** يشمله الاختبار (مثلاً قيد على جدول legacy أو قيد غير مرتبط بـ enum)، فأضفه إلى **قائمة الاستثناءات الصريحة** في الاختبار مع **سبب مكتوب**. لا تتركه غير مصنّف.
- في سبب الاستثناء، استخدم صياغة **«قائمة نصية بلا تعداد تطبيقي»** للعمود الذي يحمل قائمة قيم مغلقة في قاعدة البيانات لكن لا يقابله PHP enum. لا تصفه بـ«نص حر»، لأن القيد نفسه يمنع القيم الحرة. تنطبق الصياغة على `audios.chk_audios_transcription`، `videos.chk_videos_transcription`، `comments.chk_comments_status`، `bookables.chk_bookables_role`، `bookers.chk_bookers_type`، وما شابهها من القوائم الثابتة.
- إضافة القيد دون تحديث الاختبار/الاستثناءات تعني مراجعة غير مكتملة، حتى لو نجح `migrate`.

---

## 9. التعليقات (Comments)

### 9.1 جداول domain

أول سطر داخل `Schema::create` هو تعليق الجدول:

```php
Schema::create('books', function (Blueprint $table) {
    $table->comment('المصنفات');

    $table->uuid('id')->primary()->comment('المعرّف');
    // ...
});
```

- استخدم اسماً عربياً موجزاً للمجال، لا وصفاً تقنياً.
- لا تضع نقطة نهاية عادةً، التزاماً بنمط الجداول القائمة.

### 9.2 الأعمدة المهمة

- كل عمود domain مهم يحصل على `->comment('...')` عربية قصيرة.
- اشرح **المعنى** لا النوع: `'معرف الأصل'`، `'ختم الحذف'`، `'حالة التفريغ'`.
- لا تكرر اسم العمود حرفياً بلا فائدة (`'العنوان'` للعمود `title` مقبول؛ `'حقل نصي'` غير مفيد).
- للأعمدة المضافة بـ SQL خام (مثل `path LTREE`):
  ```php
  "COMMENT ON COLUMN content_nodes.path IS 'المسار الهرمي';"
  ```

### 9.3 ما لا يحتاج تعليقاً

- أعمدة `id`/`created_at`/`updated_at` القياسية إن كانت واضحة، إلا إذا كان نمط الجدول يعلّق عليها.
- الفهارس لا تحتاج تعليقات SQL.
- لا تضع تعليقات PHP طويلة داخل `up()` تشرح تاريخ القرار؛ استخدم PHPDoc قصيراً أعلى الميثود أو أشر إلى الـ ADR.

---

## 10. الاختبار والتحقق قبل الدمج

### 10.1 قاعدة البيانات المستهدفة

> **تحذير صريح:** لا تُنفّذ `migrate:fresh` أو `migrate:rollback` أو أي أمر هدم على `entity_adapter` أو `entity_Storage_db` أو production.

- استخدم قاعدة اختبار مخصصة ومعزولة، وقاعدة Dusk منفصلة.
- حارس `DuskTestCase` يرفض أي قاعدة لا ينتهي اسمها بـ `_dusk`. لا تُعطّل هذا الحارس.
- قبل تنفيذ أي أمر، اطبع اسم القاعدة الفعلي وتأكد منه:
  ```bash
  php artisan tinker --execute 'echo DB::connection()->getDatabaseName(), PHP_EOL;'
  ```
- إن كان اتصال الاختبار غير مضبوط، **توقف** واطلب موافقة/إعداداً؛ لا تُشغّل الأمر على قاعدة التطوير.

### 10.2 تسلسل التحقق

نفّذ على قاعدة الاختبار المخصصة:

```bash
# 1) بناء كامل من الصفر
php artisan migrate:fresh

# 2) تراجع كل المايجريشنات ثم أعد تشغيلها
php artisan migrate:rollback
php artisan migrate
```

نفّذ نفس `migrate:fresh` على قاعدة Dusk (بعد التأكد من اسم قاعدة `*_dusk`).

ثم:

```bash
# الاختبارات الكاملة (تهيئة الاختبار المعزولة)
./vendor/bin/pest -c phpunit.p0.xml

# اختبارات المتصفح (Dusk)
php artisan dusk

# التنسيق
vendor/bin/pint --format agent

# فحص المسافات/علامات التعارض
git diff --check
```

> استخدم `./vendor/bin/pest -c phpunit.p0.xml` فقط. تشغيل `vendor/bin/pest` وحدها يقرأ `phpunit.xml` الذي يستهدف قاعدة `entity_adapter`، ويجب عدم استخدامه.

### 10.3 ماذا نتحقق منه بعد `migrate:fresh`؟

- وجود الجداول والفهارس والقيود المتوقعة.
- وجود الدوال والمحفّزات (`\df`، `pg_trigger`).
- عدم وجود أخطاء `search_path` أو أخطاء دالة مفقودة عند إدخال/تحديث سجل.
- نجاح `migrate` بعد `rollback` دون بقايا دوال/محفّزات/FKs.
- نجاح اختبارات الـ enum/CHECK.
- نجاح اختبارات Dusk الأساسية (على قاعدة `*_dusk`).

### 10.4 حدوث فشل

- **`migrate:rollback` فشل:** لا تُصلحه بـ `migrate:fresh` على قاعدة محمية. أصلح `down()` في نفس الـ PR وأعد الاختبار.
- **`migrate:fresh` فشل بسبب FK:** راجع ترتيب الأب/الابن أو القيد المتأخر، لا تُعطّل الفحص.
- **فشل `search_path`:** كل دالة يجب أن تحمل السطر؛ لا تستخدم `SET search_path` على مستوى الجلسة كبديل.
- **فشل Dusk بسبب اسم القاعدة:** هذا دليل على استهداف قاعدة خاطئة؛ صحّح الإعداد ولا تُضعف الحارس.

---

## 11. قائمة مراجعة الـ PR

- [ ] اسم الملف يتبع النمط الصحيح، وبادئته فريدة وتأتي بعد آخر مايجريشن.
- [ ] الجدول الأب قبل الابن، والدورات عبر `Schema::table` لاحقاً.
- [ ] لا توجد `add_*` جديدة قبل release؛ التغيير مطوي في `up()` الأساسي.
- [ ] `Schema::getConnection()->getDriverName() === 'pgsql'` مستخدم، ولا يوجد `DB::getDriverName()` جديد.
- [ ] SQL الخام محصور في القائمة المسموحة، ومكتوب في nowdoc/مصفوفة.
- [ ] كل دالة تحمل `SET search_path = pg_catalog, public, pg_temp`.
- [ ] `down()` يعكس `up()`: محفّزات ← دوال ← FKs متأخرة ← جداول.
- [ ] `dropIfExists` / `IF EXISTS` مستخدمة، والامتدادات المشتركة غير محذوفة.
- [ ] أسماء `idx_`/`uq_`/`chk_`/`trg_`/`fn_` صحيحة وواضحة، بلا `uniq_`.
- [ ] `timestampsTz(6)` أو `timestampTz(6)`، وكل الأزمنة UTC.
- [ ] تغييرات enum منعكسة في CHECK وفي `CheckConstraintEnumTest` أو قائمة استثنائه.
- [ ] تعليقات الجدول والأعمدة المهمة موجودة بالعربية.
- [ ] `migrate:fresh` نجح على قاعدة الاختبار وقاعدة Dusk.
- [ ] `migrate:rollback` (كامل) ثم `migrate` نجحا على قاعدة الاختبار.
- [ ] `./vendor/bin/pest -c phpunit.p0.xml` و`php artisan dusk` و`vendor/bin/pint --format agent` و`git diff --check` نظيفة. لا تستخدم `vendor/bin/pest` وحدها: تقرأ `phpunit.xml` المستهدف `entity_adapter`.
- [ ] لم تُلمس `config/database.php` ولا بيانات `entity_adapter`/`entity_Storage_db`/production.

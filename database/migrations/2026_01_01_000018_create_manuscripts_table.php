<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * تشغيل المايجريشن لجدول المخطوطات (manuscripts) - CORR:336-411.
     */
    public function up(): void
    {
        Schema::create('manuscripts', function (Blueprint $table) {
            $table->comment('النسخ الخطية');

            // البيانات الأساسية
            $table->uuid('id')->primary()->comment('المعرّف');
            $table->bigInteger('serial_number')->autoIncrement()->unique()->comment('الرقم التسلسلي');
            $table->string('canonical_urn', 255)->nullable()->unique()->comment('المعرف الكوني');
            $table->string('title', 500)->comment('العنوان');
            $table->string('original_title', 500)->nullable()->comment('العنوان الأصلي');
            $table->string('slug', 255)->unique()->comment('المعرف النصي');
            $table->string('status', 30)->default('draft')->comment('حالة النسخة');
            $table->boolean('is_restricted')->default(false)->comment('الكيان مقيد ويحتاج صلاحية استعراض خاصة');
            $table->string('work_code', 50)->nullable()->comment('رمز المصنف');
            $table->string('copy_symbol', 20)->nullable()->comment('رمز النسخة');
            $table->string('catalog_number', 100)->nullable()->comment('رقم الفهرس');
            $table->string('parts', 255)->nullable()->comment('أجزاء النسخة');
            $table->foreignUuid('book_id')->nullable()->constrained('books')->nullOnDelete()->comment('المصنف الأصل');
            $table->uuid('base_manuscript_id')->nullable()->comment('النسخة الأصل');
            $table->boolean('is_composite')->default(false)->comment('جزء المجموع');
            $table->integer('composite_order')->nullable()->comment('ترتيب الرسالة');
            $table->uuid('composite_parent_id')->nullable()->comment('المخطوط الأم');
            $table->boolean('is_autograph')->default(false)->comment('نسخة المؤلف');
            $table->string('completeness_status', 50)->default('complete')->comment('حالة اكتمال');
            $table->string('scribe', 255)->nullable()->comment('كاش نصي');
            $table->string('copy_date', 255)->nullable()->comment('تاريخ النسخ');
            $table->integer('copy_hijri_year')->nullable()->comment('سنة النسخ');
            $table->integer('copy_gregorian_year')->nullable()->comment('سنة النسخ');
            $table->integer('century')->nullable()->comment('القرن');
            $table->string('script_type', 100)->nullable()->comment('نوع الخط');
            $table->string('material_type', 100)->nullable()->comment('مادة الورق');
            $table->integer('folios_count')->nullable()->comment('عدد الأوراق');
            $table->integer('pages_count')->default(0)->comment('عدد الصفحات');
            $table->integer('quires_count')->nullable()->comment('عدد الكراريس');
            $table->integer('lines_per_page')->nullable()->comment('عدد الأسطر');
            $table->decimal('width_cm', 5, 2)->nullable()->comment('العرض');
            $table->decimal('height_cm', 5, 2)->nullable()->comment('الارتفاع');
            $table->string('binding_type', 100)->nullable()->comment('نوع التجليد');
            $table->string('physical_condition', 255)->nullable()->comment('الحالة الفيزيائية');
            $table->boolean('has_tashkeel')->default(false)->comment('النسخة مشكّلة');
            $table->boolean('has_gold_illumination')->default(false)->comment('النسخة مذهّبة');
            $table->boolean('has_marginalia')->default(false)->comment('حواشي النسخة');
            $table->text('incipit')->nullable()->comment('البداية');
            $table->text('explicit')->nullable()->comment('النهاية');
            $table->text('colophon')->nullable()->comment('خاتمة النساخ');

            // الوصف والمحتوى
            $table->text('inscriptions')->nullable()->comment('القيود');
            $table->string('repository', 255)->nullable()->comment('الخزانة');
            $table->string('shelf_mark', 100)->nullable()->comment('علامة الرف');
            $table->string('collection_name', 255)->nullable()->comment('اسم المجموعة');
            $table->string('country', 100)->nullable()->comment('الدولة');
            $table->string('city', 100)->nullable()->comment('المدينة');

            // الملفات
            $table->string('iiif_manifest_url', 1000)->nullable()->comment('رابط البيان');
            $table->string('cover_path', 1000)->nullable()->comment('مسار الغلاف');
            $table->string('file_path', 1000)->nullable()->comment('مسار الملف');
            $table->integer('images_count')->default(0)->comment('عدد الصور');
            $table->jsonb('codicological_records')->default('{}')->comment('السجلات الكوديكولوجية');

            // الميتاداتا
            $table->jsonb('metadata')->default('{}')->comment('البيانات الوصفية');
            $table->foreignUuid('language_id')->nullable()->constrained('languages')->nullOnDelete()->comment('اللغة');
            $table->text('description')->nullable()->comment('الوصف');
            $table->text('notes')->nullable()->comment('الملاحظات');
            $table->foreignUuid('created_by')->nullable()->constrained('users')->nullOnDelete()->comment('المنشئ');
            $table->foreignUuid('collated_by')->nullable()->constrained('users')->nullOnDelete()->comment('المقابل');
            $table->boolean('is_verified')->default(false)->comment('النسخة معتمدة');
            $table->integer('views_count')->default(0)->comment('عدد المشاهدات');

            // التواريخ
            $table->timestampTz('created_at', 6)->useCurrent()->comment('تاريخ الإنشاء');
            $table->timestampTz('updated_at', 6)->useCurrent()->comment('تاريخ التحديث');
            $table->timestampTz('deleted_at', 6)->nullable()->comment('ختم الحذف');

            // الفهارس
            $table->index(['repository', 'shelf_mark'], 'idx_manuscripts_repo_shelf');
            $table->index('catalog_number', 'idx_manuscripts_catalog');
            $table->index(['composite_parent_id', 'composite_order'], 'idx_manuscripts_composite');
            $table->index(['century', 'script_type'], 'idx_manuscripts_century_script');
            $table->index(['copy_hijri_year', 'status'], 'idx_manuscripts_year_status');
            $table->index(['book_id', 'status'], 'idx_manuscripts_book_status');
            $table->index('canonical_urn', 'idx_manuscripts_canonical_urn');
        });

        Schema::table('manuscripts', function (Blueprint $table) {
            // قيود ذاتية بعد اكتمال PRIMARY KEY (Postgres يرفض FK قبل PK داخل نفس create)
            $table->foreign('base_manuscript_id')->references('id')->on('manuscripts')->nullOnDelete();
            $table->foreign('composite_parent_id')->references('id')->on('manuscripts')->nullOnDelete();
        });

        if (Schema::getConnection()->getDriverName() === 'pgsql') {
            $statements = [
                "ALTER TABLE manuscripts ADD CONSTRAINT chk_manuscripts_status CHECK (status IN ('draft', 'typeset', 'collated', 'edited', 'published'));",
                "ALTER TABLE manuscripts ADD CONSTRAINT chk_manuscripts_completeness CHECK (completeness_status IN ('complete', 'fragment', 'incomplete_beginning', 'incomplete_end', 'mutilated'));",
                'CREATE INDEX IF NOT EXISTS idx_manuscripts_codicological_gin ON manuscripts USING GIN (codicological_records);',
                'CREATE INDEX IF NOT EXISTS idx_manuscripts_metadata_gin ON manuscripts USING GIN (metadata);',
                'CREATE INDEX IF NOT EXISTS idx_manuscripts_is_restricted ON manuscripts (status, id) WHERE is_restricted = true;',
                'CREATE UNIQUE INDEX uq_manuscripts_work_copy_symbol ON manuscripts (work_code, copy_symbol);',
            ];
            foreach ($statements as $statement) {
                DB::statement($statement);
            }
        }
    }

    /**
     * التراجع عن المايجريشن لجدول manuscripts.
     */
    public function down(): void
    {
        Schema::dropIfExists('manuscripts');
    }
};

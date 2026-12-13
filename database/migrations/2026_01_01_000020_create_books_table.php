<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * تشغيل المايجريشن لجدول الكتب والمصنفات (books) - CORR:291-333.
     */
    public function up(): void
    {
        Schema::create('books', function (Blueprint $table) {
            $table->comment('المصنفات');

            // البيانات الأساسية
            $table->uuid('id')->primary()->comment('المعرّف');
            $table->bigInteger('serial_number')->autoIncrement()->unique()->comment('الرقم التسلسلي');
            $table->string('canonical_urn', 255)->nullable()->unique()->comment('المعرف الكوني');
            $table->string('title', 500)->comment('العنوان');
            $table->string('subtitle', 500)->nullable()->comment('العنوان الفرعي');
            $table->string('original_title', 500)->nullable()->comment('العنوان الأصلي');
            $table->string('slug', 255)->unique()->comment('المعرف النصي');
            $table->string('isbn', 20)->nullable()->unique()->comment('الرقم الدولي');
            $table->string('author', 255)->nullable()->comment('كاش نصي');
            $table->integer('author_death_hijri_year')->nullable()->comment('سنة الوفاة');
            $table->integer('volumes_count')->default(1)->comment('عدد المجلدات');
            $table->integer('pages_count')->default(0)->comment('عدد الصفحات');
            $table->string('status', 30)->default('draft')->comment('حالة المصنف');
            $table->boolean('is_restricted')->default(false)->comment('الكيان مقيد ويحتاج صلاحية استعراض خاصة');
            $table->foreignUuid('original_language_id')->nullable()->constrained('languages')->nullOnDelete()->comment('اللغة الأصلية');
            $table->foreignUuid('translation_language_id')->nullable()->constrained('languages')->nullOnDelete()->comment('لغة الترجمة');
            $table->string('ddc_number', 50)->nullable()->comment('رقم تصنيف');
            $table->string('lc_classification', 50)->nullable()->comment('تصنيف مكتبة');

            // الوصف والمحتوى
            $table->text('abstract')->nullable()->comment('المستخلص العلمي');
            $table->text('description')->nullable()->comment('الوصف');

            // الملفات
            $table->string('cover_path', 1000)->nullable()->comment('مسار الغلاف');
            $table->string('file_path', 1000)->nullable()->comment('مسار الملف');
            $table->string('license_type', 50)->default('public_domain')->comment('نوع الترخيص');
            $table->string('copyright_status', 50)->default('unknown')->comment('حالة حقوق');

            // الميتاداتا
            $table->jsonb('metadata')->default('{}')->comment('البيانات الوصفية');
            $table->foreignUuid('created_by')->nullable()->constrained('users')->nullOnDelete()->comment('المنشئ');
            $table->foreignUuid('reviewed_by')->nullable()->constrained('users')->nullOnDelete()->comment('المراجع المعتمد');

            // التواريخ
            $table->timestampTz('reviewed_at', 6)->nullable()->comment('تاريخ المراجعة');
            $table->boolean('is_featured')->default(false)->comment('المصنف مميز');
            $table->integer('views_count')->default(0)->comment('عدد المشاهدات');
            $table->integer('citations_count')->default(0)->comment('عدد الاستشهادات');
            $table->timestampTz('created_at', 6)->useCurrent()->comment('تاريخ الإنشاء');
            $table->timestampTz('updated_at', 6)->useCurrent()->comment('تاريخ التحديث');
            $table->timestampTz('deleted_at', 6)->nullable()->comment('ختم الحذف');

            // الفهارس
            $table->index(['status', 'is_featured'], 'idx_books_status_featured');
            $table->index(['original_language_id', 'status'], 'idx_books_language_status');
            $table->index('author_death_hijri_year', 'idx_books_author_death_year');
            $table->index('canonical_urn', 'idx_books_canonical_urn');
            $table->index('created_at', 'idx_books_created_at');
        });

        if (Schema::getConnection()->getDriverName() === 'pgsql') {
            $statements = [
                "ALTER TABLE books ADD CONSTRAINT chk_books_status CHECK (status IN ('draft', 'transcribed', 'verified', 'revised', 'curriculum', 'scholarly', 'published'));",
                'CREATE INDEX IF NOT EXISTS idx_books_metadata_gin ON books USING GIN (metadata);',
                'CREATE INDEX IF NOT EXISTS idx_books_is_restricted ON books (status, id) WHERE is_restricted = true;',
            ];
            foreach ($statements as $statement) {
                DB::statement($statement);
            }
        }
    }

    /**
     * التراجع عن المايجريشن لجدول books.
     */
    public function down(): void
    {
        Schema::dropIfExists('books');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * تشغيل المايجريشن لجدول الطبعات والنسخ المادية (versions) - CORR:596-633.
     */
    public function up(): void
    {
        Schema::create('versions', function (Blueprint $table) {
            $table->comment('الطبعات');

            // البيانات الأساسية
            $table->uuid('id')->primary()->comment('المعرّف');
            $table->string('canonical_urn', 255)->nullable()->unique()->comment('المعرف الكوني');
            $table->string('versionable_type', 50)->comment('نوع الأصل');
            $table->uuid('versionable_id')->comment('معرف الأصل');
            $table->string('title', 500)->nullable()->comment('عنوان الطبعة');
            $table->integer('edition_number')->default(1)->comment('رقم الطبعة');
            $table->integer('edition_hijri_year')->nullable()->comment('سنة الطبعة');
            $table->integer('edition_gregorian_year')->nullable()->comment('سنة الطبعة');
            $table->boolean('is_default')->default(false)->comment('الطبعة المعتمدة');
            $table->foreignUuid('publisher_id')->nullable()->constrained('publishers')->nullOnDelete()->comment('دار النشر');
            $table->foreignUuid('language_id')->nullable()->constrained('languages')->nullOnDelete()->comment('اللغة');
            $table->foreignUuid('shelf_id')->nullable()->constrained('shelves')->nullOnDelete()->comment('الخزانة الحاضنة');
            $table->string('investigator_name', 255)->nullable()->comment('كاش سريع');
            $table->string('barcode', 100)->nullable();
            $table->string('call_number', 100)->nullable();
            $table->integer('copies_count')->default(1);
            $table->uuid('created_by')->nullable();
            $table->string('edition_type', 50)->default('critical');
            $table->string('publication_place', 255)->nullable();
            $table->text('notes')->nullable();

            // الملفات
            $table->string('file_path', 1000)->nullable()->comment('مسار الملف');
            $table->string('cover_path', 1000)->nullable()->comment('مسار الغلاف');
            $table->string('format', 20)->default('pdf')->comment('صيغة الملف');
            $table->bigInteger('file_size_bytes')->default(0)->comment('حجم الملف');
            $table->char('checksum_sha256', 64)->nullable()->comment('بصمة المحتوى');
            $table->string('isbn', 20)->nullable()->comment('الرقم الدولي');
            $table->integer('pages_count')->nullable()->comment('عدد الصفحات');
            $table->integer('volumes_count')->default(1)->comment('عدد المجلدات');
            $table->string('ocr_status', 30)->default('none')->comment('حالة التعرف');

            // الميتاداتا
            $table->jsonb('metadata')->default('{}')->comment('البيانات الوصفية');

            // التواريخ
            $table->timestampTz('created_at', 6)->useCurrent()->comment('تاريخ الإنشاء');
            $table->timestampTz('updated_at', 6)->useCurrent()->comment('تاريخ التحديث');
            $table->timestampTz('deleted_at', 6)->nullable()->comment('ختم الحذف');

            // الفهارس
            $table->index(['versionable_type', 'versionable_id'], 'idx_versions_entity');
            $table->index('publisher_id', 'idx_versions_publisher');
            $table->unique('barcode', 'versions_barcode_key');
            $table->foreign('created_by', 'versions_created_by_fkey')->references('id')->on('users')->nullOnDelete();
        });

        if (Schema::getConnection()->getDriverName() === 'pgsql') {
            $statements = [
                "ALTER TABLE versions ADD CONSTRAINT chk_versions_type CHECK (versionable_type IN ('book', 'manuscript', 'audio', 'video'));",
                "ALTER TABLE versions ADD CONSTRAINT chk_versions_ocr CHECK (ocr_status IN ('none', 'in_progress', 'completed', 'verified'));",
                'CREATE INDEX IF NOT EXISTS idx_versions_default ON versions(versionable_id, is_default) WHERE is_default IS TRUE;',
                'CREATE UNIQUE INDEX IF NOT EXISTS uniq_versions_default ON versions(versionable_type, versionable_id) WHERE is_default IS TRUE;',
                'CREATE INDEX IF NOT EXISTS idx_versions_isbn ON versions(isbn) WHERE isbn IS NOT NULL;',
            ];
            foreach ($statements as $statement) {
                DB::statement($statement);
            }
        }
    }

    /**
     * التراجع عن المايجريشن لجدول versions.
     */
    public function down(): void
    {
        Schema::dropIfExists('versions');
    }
};

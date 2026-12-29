<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * تشغيل المايجريشن لجدول السلاسل العلمية (series) - CORR:1418-1434.
     */
    public function up(): void
    {
        Schema::create('series', function (Blueprint $table) {
            $table->comment('السلاسل');

            // البيانات الأساسية
            $table->uuid('id')->primary()->comment('المعرّف');
            $table->bigInteger('serial_number')->autoIncrement()->unique()->comment('الرقم التسلسلي');
            $table->string('title', 255)->comment('عنوان السلسلة');
            $table->string('slug', 255)->nullable()->unique()->comment('المعرف النصي');
            $table->string('canonical_urn', 255)->nullable();
            $table->uuid('created_by')->nullable();
            $table->uuid('parent_id')->nullable();

            // الوصف والمحتوى
            $table->text('description')->nullable()->comment('الوصف');
            $table->string('kind', 50)->nullable();
            $table->jsonb('metadata')->default('{}');
            $table->uuid('author_id')->nullable()->comment('عالم السلسلة');
            $table->integer('items_count')->default(0)->comment('عدد الأجزاء');
            $table->integer('order_column')->default(0)->comment('ترتيب السلسلة');

            // التواريخ
            $table->timestampTz('created_at', 6)->useCurrent()->comment('تاريخ الإنشاء');
            $table->timestampTz('updated_at', 6)->useCurrent()->comment('تاريخ التحديث');
            $table->timestampTz('deleted_at', 6)->nullable()->comment('ختم الحذف');

            // الفهارس
            $table->index('author_id', 'idx_series_author');
            $table->index('slug', 'idx_series_slug');
            $table->index('parent_id', 'idx_series_parent');
            $table->unique('canonical_urn', 'series_canonical_urn_key');
            $table->foreign('created_by', 'series_created_by_fkey')->references('id')->on('users')->nullOnDelete();
        });

        Schema::table('series', function (Blueprint $table) {
            $table->foreign('parent_id', 'series_parent_id_foreign')->references('id')->on('series')->cascadeOnDelete();
        });

        if (Schema::getConnection()->getDriverName() === 'pgsql') {
            $statements = [
                'ALTER TABLE series ADD CONSTRAINT series_no_self_parent CHECK ((parent_id IS NULL) OR (parent_id <> id));',
                'CREATE INDEX IF NOT EXISTS idx_series_metadata_gin ON series USING GIN (metadata);',
            ];
            foreach ($statements as $statement) {
                DB::statement($statement);
            }
        }
    }

    /**
     * التراجع عن المايجريشن لجدول series.
     */
    public function down(): void
    {
        Schema::dropIfExists('series');
    }
};

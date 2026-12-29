<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * تشغيل المايجريشن لجدول الموضوعات (topics) - CORR:1402-1416.
     */
    public function up(): void
    {
        $isPgsql = Schema::getConnection()->getDriverName() === 'pgsql';

        Schema::create('topics', function (Blueprint $table) use ($isPgsql) {
            $table->comment('الموضوعات والفنون');

            // البيانات الأساسية
            $table->uuid('id')->primary()->comment('المعرّف');
            $table->bigInteger('serial_number')->autoIncrement()->unique()->comment('الرقم التسلسلي');
            $table->string('name', 255)->comment('الاسم');
            $table->string('slug', 255)->unique()->comment('المعرف النصي');
            $table->string('canonical_urn', 255)->nullable();

            // الوصف والمحتوى
            $table->text('description')->nullable()->comment('الوصف');
            $table->uuid('created_by')->nullable();
            $table->jsonb('metadata')->default('{}');
            $table->uuid('parent_id')->nullable()->comment('الموضوع الأب');
            if (! $isPgsql) {
                $table->text('path')->nullable()->comment('المسار الهرمي');
            }

            // التواريخ
            $table->timestampTz('created_at', 6)->useCurrent()->comment('تاريخ الإنشاء');
            $table->timestampTz('updated_at', 6)->useCurrent()->comment('تاريخ التحديث');
            $table->timestampTz('deleted_at', 6)->nullable()->comment('ختم الحذف');

            // الفهارس
            $table->index('parent_id', 'idx_topics_parent');
            $table->unique('canonical_urn', 'topics_canonical_urn_key');
            $table->foreign('created_by', 'topics_created_by_fkey')->references('id')->on('users')->nullOnDelete();
        });

        Schema::table('topics', function (Blueprint $table) {
            // قيد ذاتي بعد اكتمال PRIMARY KEY (Postgres يرفض FK قبل PK داخل نفس create)
            $table->foreign('parent_id')->references('id')->on('topics')->cascadeOnDelete();
        });

        if ($isPgsql) {
            DB::statement('ALTER TABLE topics ADD COLUMN path LTREE;');
            DB::statement("COMMENT ON COLUMN topics.path IS 'المسار الهرمي';");
            DB::statement('CREATE INDEX IF NOT EXISTS idx_topics_path_gist ON topics USING GIST (path);');
            DB::statement('CREATE INDEX IF NOT EXISTS idx_topics_metadata_gin ON topics USING GIN (metadata);');
        }
    }

    /**
     * التراجع عن المايجريشن لجدول topics.
     */
    public function down(): void
    {
        Schema::dropIfExists('topics');
    }
};

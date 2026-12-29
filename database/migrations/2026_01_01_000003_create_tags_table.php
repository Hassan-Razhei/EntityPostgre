<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * تشغيل المايجريشن لجدول الوسوم الدلالية (tags) - CORR:1455-1465.
     */
    public function up(): void
    {
        Schema::create('tags', function (Blueprint $table) {
            $table->comment('الوسوم الحرة');

            // البيانات الأساسية
            $table->uuid('id')->primary()->comment('المعرّف');
            $table->bigInteger('serial_number')->autoIncrement()->unique()->comment('الرقم التسلسلي');
            $table->string('name', 255)->comment('الاسم');
            $table->string('slug', 255)->unique()->comment('المعرف النصي');
            $table->string('type', 100)->default('general')->comment('نمط الوسم');
            $table->uuid('created_by')->nullable();
            $table->jsonb('metadata')->default('{}');

            // التواريخ
            $table->timestampTz('created_at', 6)->useCurrent()->comment('تاريخ الإنشاء');
            $table->timestampTz('updated_at', 6)->useCurrent()->comment('تاريخ التحديث');

            // الفهارس
            $table->index('type', 'idx_tags_type');
            $table->foreign('created_by', 'tags_created_by_fkey')->references('id')->on('users')->nullOnDelete();
        });

        if (Schema::getConnection()->getDriverName() === 'pgsql') {
            DB::statement('CREATE INDEX IF NOT EXISTS idx_tags_metadata_gin ON tags USING GIN (metadata);');
        }
    }

    /**
     * التراجع عن المايجريشن لجدول tags.
     */
    public function down(): void
    {
        Schema::dropIfExists('tags');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    /**
     * تشغيل المايجريشن لجدول الأنشطة (activities) - CORR:1594-1611.
     */
    public function up(): void
    {
        Schema::create('activities', function (Blueprint $table) {
            $table->comment('النشاطات');

            // البيانات الأساسية
            $table->uuid('id')->primary()->comment('المعرّف');
            $table->foreignUuid('user_id')->nullable()->constrained('users')->nullOnDelete()->comment('المستخدم');
            $table->string('entity_type', 50)->comment('نوع الكيان');
            $table->uuid('entity_id')->comment('معرف الكيان');
            $table->string('activity_type', 100)->comment('نوع النشاط');
            $table->uuid('batch_uuid')->nullable()->comment('معرّف الحزمة');

            // الوصف والمحتوى
            $table->text('description')->nullable()->comment('الوصف');
            $table->jsonb('changes')->nullable()->comment('لقطة الفوارق');
            $table->ipAddress('ip_address')->nullable()->comment('عنوان IP');
            $table->text('user_agent')->nullable()->comment('بيئة المتصفح');

            // التواريخ
            $table->timestampTz('created_at', 6)->useCurrent()->comment('تاريخ الإنشاء');

            // الفهارس
            $table->index(['entity_type', 'entity_id'], 'idx_activities_entity');
            $table->index('activity_type', 'idx_activities_type');
            $table->index(['user_id', 'created_at'], 'idx_activities_user');
        });

        if (Schema::getConnection()->getDriverName() === 'pgsql') {
            DB::statement('CREATE INDEX IF NOT EXISTS idx_activities_batch ON activities(batch_uuid) WHERE batch_uuid IS NOT NULL;');
        }
    }

    /**
     * التراجع عن المايجريشن لجدول activities.
     */
    public function down(): void
    {
        Schema::dropIfExists('activities');
    }
};

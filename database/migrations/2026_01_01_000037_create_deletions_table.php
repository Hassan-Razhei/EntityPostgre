<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    /**
     * تشغيل المايجريشن لجدول الحذف الأرشيفي (deletions) - CORR:1614-1626.
     */
    public function up(): void
    {
        Schema::create('deletions', function (Blueprint $table) {
            $table->comment('الحذف');

            // البيانات الأساسية
            $table->uuid('id')->primary()->comment('المعرّف');
            $table->string('entity_type', 50)->comment('نوع الكيان');
            $table->uuid('entity_id')->comment('معرف الكيان');
            $table->foreignUuid('user_id')->nullable()->constrained('users')->nullOnDelete()->comment('الحاذف');
            $table->text('reason')->nullable()->comment('مسوغ الحذف');
            $table->jsonb('snapshot_data')->comment('وثيقة الكيان');

            // التواريخ
            $table->timestampTz('deleted_at', 6)->useCurrent()->comment('تاريخ الحذف');

            // الفهارس
            $table->index(['entity_type', 'entity_id'], 'idx_deletions_entity');
            $table->index('user_id', 'idx_deletions_user');
            $table->index('deleted_at', 'idx_deletions_date');
        });
    }

    /**
     * التراجع عن المايجريشن لجدول deletions.
     */
    public function down(): void
    {
        Schema::dropIfExists('deletions');
    }
};

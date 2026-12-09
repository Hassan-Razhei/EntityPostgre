<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    /**
     * تشغيل المايجريشن لجسر ربط الوسوم (taggables) - CORR:1480-1487.
     */
    public function up(): void
    {
        Schema::create('taggables', function (Blueprint $table) {
            $table->comment('جسر ربط');

            // البيانات الأساسية
            $table->foreignUuid('tag_id')->constrained('tags')->cascadeOnDelete()->comment('الوسم');
            $table->string('entity_type', 50)->comment('نوع الكيان');
            $table->uuid('entity_id')->comment('معرف الكيان');

            // التواريخ
            $table->timestampTz('created_at', 6)->useCurrent()->comment('تاريخ الإنشاء');

            // الفهارس
            $table->primary(['tag_id', 'entity_type', 'entity_id']);
            $table->index(['entity_type', 'entity_id'], 'idx_taggables_entity');
        });
    }

    /**
     * التراجع عن المايجريشن لجدول taggables.
     */
    public function down(): void
    {
        Schema::dropIfExists('taggables');
    }
};

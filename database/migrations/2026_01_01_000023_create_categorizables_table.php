<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * تشغيل المايجريشن لجسر ربط التصنيفات (categorizables) - CORR:1470-1477.
     */
    public function up(): void
    {
        Schema::create('categorizables', function (Blueprint $table) {
            $table->comment('جسر ربط');

            // البيانات الأساسية
            $table->foreignUuid('category_id')->constrained('categories')->cascadeOnDelete()->comment('التصنيف');
            $table->string('entity_type', 50)->comment('نوع الكيان');
            $table->uuid('entity_id')->comment('معرف الكيان');
            $table->boolean('is_primary')->default(false);

            // التواريخ
            $table->timestampTz('created_at', 6)->useCurrent()->comment('تاريخ الإنشاء');

            // الفهارس
            $table->primary(['category_id', 'entity_type', 'entity_id']);
            $table->index(['entity_type', 'entity_id'], 'idx_categorizables_entity');
        });
    }

    /**
     * التراجع عن المايجريشن لجدول categorizables.
     */
    public function down(): void
    {
        Schema::dropIfExists('categorizables');
    }
};

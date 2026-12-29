<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * تشغيل المايجريشن لجسر ربط المجموعات (collectables) - CORR:1490-1498.
     */
    public function up(): void
    {
        Schema::create('collectables', function (Blueprint $table) {
            $table->comment('جسر ربط');

            // البيانات الأساسية
            $table->foreignUuid('collection_id')->constrained('collections')->cascadeOnDelete()->comment('المجموعة');
            $table->string('entity_type', 50)->comment('نوع الكيان');
            $table->uuid('entity_id')->comment('معرف الكيان');
            $table->integer('order_column')->default(0)->comment('ترتيب الكيان');
            $table->text('notes')->nullable();

            // التواريخ
            $table->timestampTz('added_at', 6)->useCurrent()->comment('تاريخ الإضافة');

            // الفهارس
            $table->primary(['collection_id', 'entity_type', 'entity_id']);
            $table->index(['entity_type', 'entity_id'], 'idx_collectables_entity');
        });
    }

    /**
     * التراجع عن المايجريشن لجدول collectables.
     */
    public function down(): void
    {
        Schema::dropIfExists('collectables');
    }
};

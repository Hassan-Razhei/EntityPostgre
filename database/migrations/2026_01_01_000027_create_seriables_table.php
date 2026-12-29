<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * تشغيل المايجريشن لجسر ربط السلاسل (seriables) - CORR:1501-1508.
     */
    public function up(): void
    {
        Schema::create('seriables', function (Blueprint $table) {
            $table->comment('جسر ربط');

            // البيانات الأساسية
            $table->foreignUuid('series_id')->constrained('series')->cascadeOnDelete()->comment('السلسلة');
            $table->string('entity_type', 50)->comment('نوع الكيان');
            $table->uuid('entity_id')->comment('معرف الكيان');
            $table->integer('position')->nullable()->comment('ترتيب الجزء');
            $table->timestampTz('created_at', 6)->default(DB::raw('now()'));

            // الفهارس
            $table->primary(['series_id', 'entity_type', 'entity_id']);
            $table->index(['entity_type', 'entity_id'], 'idx_seriables_entity');
        });
    }

    /**
     * التراجع عن المايجريشن لجدول seriables.
     */
    public function down(): void
    {
        Schema::dropIfExists('seriables');
    }
};

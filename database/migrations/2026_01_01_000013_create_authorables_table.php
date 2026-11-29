<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    /**
     * تشغيل المايجريشن لجسر ربط الأصول بالمؤلفين (authorables) - CORR:707-716.
     */
    public function up(): void
    {
        Schema::create('authorables', function (Blueprint $table) {
            $table->comment('جسر ربط');

            // البيانات الأساسية
            $table->foreignUuid('author_id')->constrained('authors')->cascadeOnDelete()->comment('المؤلف');
            $table->string('authorable_type', 50)->comment('نوع الأصل');
            $table->uuid('authorable_id')->comment('معرف الأصل');
            $table->boolean('is_primary')->default(true)->comment('المؤلف الرئيسي');

            // التواريخ
            $table->timestampTz('created_at', 6)->useCurrent()->comment('تاريخ الإنشاء');

            // الفهارس
            $table->primary(['author_id', 'authorable_type', 'authorable_id']);
            $table->index(['authorable_type', 'authorable_id'], 'idx_authorables_entity');
        });
    }

    /**
     * التراجع عن المايجريشن لجدول authorables.
     */
    public function down(): void
    {
        Schema::dropIfExists('authorables');
    }
};

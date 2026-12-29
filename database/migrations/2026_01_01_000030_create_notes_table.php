<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * تشغيل المايجريشن لجدول الحواشي والملاحظات (notes) - CORR:1574-1591.
     */
    public function up(): void
    {
        Schema::create('notes', function (Blueprint $table) {
            $table->comment('الحواشي');

            // البيانات الأساسية
            $table->uuid('id')->primary()->comment('المعرّف');
            $table->foreignUuid('user_id')->constrained('users')->cascadeOnDelete()->comment('الباحث');
            $table->string('entity_type', 50)->comment('نوع الكيان');
            $table->uuid('entity_id')->comment('معرف الكيان');
            $table->foreignUuid('node_id')->nullable()->constrained('content_nodes')->nullOnDelete()->comment('العقدة المستهدفة');
            $table->string('anchor_id', 100)->nullable()->comment('الموضع الذري');
            $table->string('title', 500)->nullable();

            // الوصف والمحتوى
            $table->text('highlight_text')->nullable()->comment('النص المقتبس');
            $table->string('highlight_color', 30)->default('yellow')->comment('لون التظليل');
            $table->text('content')->comment('تعليق الباحث');
            $table->boolean('is_private')->default(true)->comment('خصوصية الملاحظة');
            $table->jsonb('metadata')->default('{}');

            // التواريخ
            $table->timestampTz('created_at', 6)->useCurrent()->comment('تاريخ الإنشاء');
            $table->timestampTz('updated_at', 6)->useCurrent()->comment('تاريخ التحديث');
            $table->timestampTz('deleted_at', 6)->nullable()->comment('ختم الحذف');

            // الفهارس
            $table->index(['user_id', 'entity_type', 'entity_id'], 'idx_notes_user_entity');
            $table->index(['node_id', 'anchor_id'], 'idx_notes_node_anchor');
        });

        if (Schema::getConnection()->getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE notes ADD CONSTRAINT chk_notes_highlight_color CHECK (highlight_color IN ('yellow', 'green', 'blue', 'pink', 'orange', 'purple'));");
        }
    }

    /**
     * التراجع عن المايجريشن لجدول notes.
     */
    public function down(): void
    {
        Schema::dropIfExists('notes');
    }
};

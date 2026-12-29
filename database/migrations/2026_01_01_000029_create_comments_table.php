<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * تشغيل المايجريشن لجدول التعليقات (comments) - CORR:1553-1571.
     */
    public function up(): void
    {
        Schema::create('comments', function (Blueprint $table) {
            $table->comment('التعليقات');

            // البيانات الأساسية
            $table->uuid('id')->primary()->comment('المعرّف');
            $table->string('entity_type', 50)->comment('نوع الكيان');
            $table->uuid('entity_id')->comment('معرف الكيان');
            $table->string('anchor_id', 100)->nullable()->comment('المعرف الذري');
            $table->foreignUuid('user_id')->constrained('users')->cascadeOnDelete()->comment('المعلّق');
            $table->uuid('parent_id')->nullable()->comment('التعليق الأب');

            // الوصف والمحتوى
            $table->text('content')->comment('نص التعليق');
            $table->string('status', 20)->default('approved')->comment('حالة التعليق');
            $table->boolean('is_internal')->default(false)->comment('ملاحظة داخلية');
            $table->integer('likes_count')->default(0);
            $table->jsonb('metadata')->default('{}');

            // التواريخ
            $table->timestampTz('created_at', 6)->useCurrent()->comment('تاريخ الإنشاء');
            $table->timestampTz('updated_at', 6)->useCurrent()->comment('تاريخ التحديث');
            $table->timestampTz('deleted_at', 6)->nullable()->comment('ختم الحذف');

            // الفهارس
            $table->index(['entity_type', 'entity_id', 'anchor_id'], 'idx_comments_entity_anchor');
            $table->index('parent_id', 'idx_comments_parent');
            $table->index('user_id', 'idx_comments_user');
            $table->index(['status', 'is_internal'], 'idx_comments_status');
        });

        Schema::table('comments', function (Blueprint $table) {
            // قيد ذاتي بعد اكتمال PRIMARY KEY (Postgres يرفض FK قبل PK داخل نفس create)
            $table->foreign('parent_id')->references('id')->on('comments')->cascadeOnDelete();
        });

        if (Schema::getConnection()->getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE comments ADD CONSTRAINT chk_comments_status CHECK (status IN ('pending', 'approved', 'rejected', 'flagged'));");
        }
    }

    /**
     * التراجع عن المايجريشن لجدول comments.
     */
    public function down(): void
    {
        Schema::dropIfExists('comments');
    }
};

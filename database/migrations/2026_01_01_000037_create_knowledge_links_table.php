<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * تشغيل المايجريشن لجدول شبكة المعرفة والربط المتصالب (knowledge_links) - الوثيقة الحاكمة (ADR-003).
     * التثبيت: تسمية anchor_id للعنونة الذرية + قيد التفرد الجزئي السباعي؛ ولا تُستخدم للشروح (ADR-016).
     */
    public function up(): void
    {
        Schema::create('knowledge_links', function (Blueprint $table) {
            $table->comment('الروابط');

            // البيانات الأساسية
            $table->uuid('id')->primary()->comment('المعرّف');
            $table->string('source_urn', 255)->comment('URN المصدر');
            $table->string('target_urn', 255)->comment('URN الهدف');
            $table->string('source_type', 50)->comment('نوع المصدر');
            $table->string('source_id', 100)->comment('معرف المصدر');
            $table->string('source_anchor_id', 100)->nullable()->comment('المعرف الذري');
            $table->string('target_type', 50)->comment('نوع الهدف');
            $table->string('target_id', 100)->comment('معرف الهدف');
            $table->string('target_anchor_id', 100)->nullable()->comment('المعرف الذري');
            $table->string('relation_type', 50)->comment('نوع الرابط');
            $table->string('anchor_text', 500)->nullable();
            $table->boolean('is_bidirectional')->default(false)->comment('رابط ثنائي');
            $table->decimal('weight', 3, 2)->default(1.00)->comment('وزن الرابط');
            $table->decimal('confidence', 3, 2)->default(1.00)->comment('موثوقية الرابط');

            // الميتاداتا
            $table->jsonb('metadata')->default('{}')->comment('البيانات الوصفية');
            $table->text('notes')->nullable();
            $table->string('status', 30)->default('active');
            $table->foreignUuid('created_by')->nullable()->constrained('users')->nullOnDelete()->comment('المنشئ');
            $table->foreignUuid('verified_by')->nullable()->constrained('users')->nullOnDelete()->comment('المحقق المعتمد');

            // التواريخ
            $table->timestampTz('verified_at', 6)->nullable()->comment('تاريخ الاعتماد');
            $table->timestampTz('created_at', 6)->useCurrent()->comment('تاريخ الإنشاء');
            $table->timestampTz('updated_at', 6)->default(DB::raw('now()'));
            $table->timestampTz('deleted_at', 6)->nullable()->comment('ختم الحذف');

            // الفهارس
            $table->index('source_urn', 'idx_klinks_source_urn');
            $table->index('target_urn', 'idx_klinks_target_urn');
            $table->index(['source_type', 'source_id', 'source_anchor_id'], 'idx_klinks_source');
            $table->index(['target_type', 'target_id', 'target_anchor_id'], 'idx_klinks_target');
            $table->index('relation_type', 'idx_klinks_relation');
        });

        if (Schema::getConnection()->getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE knowledge_links ADD CONSTRAINT chk_klinks_source_type CHECK (source_type IN ('book', 'manuscript', 'audio', 'video', 'content_node', 'quran_ayah', 'matn_node'));");
            DB::statement("ALTER TABLE knowledge_links ADD CONSTRAINT chk_klinks_target_type CHECK (target_type IN ('book', 'manuscript', 'audio', 'video', 'content_node', 'quran_ayah', 'matn_node'));");
            DB::statement(<<<'SQL'
            CREATE UNIQUE INDEX uq_knowledge_link_active ON knowledge_links (
                source_type, source_id, source_anchor_id,
                target_type, target_id, target_anchor_id,
                relation_type
            ) NULLS NOT DISTINCT
            WHERE deleted_at IS NULL
            SQL);
        }
    }

    /**
     * التراجع عن المايجريشن لجدول knowledge_links.
     */
    public function down(): void
    {
        Schema::dropIfExists('knowledge_links');
    }
};

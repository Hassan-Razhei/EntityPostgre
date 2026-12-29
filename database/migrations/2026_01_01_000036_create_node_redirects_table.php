<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * تشغيل المايجريشن لجدول مسارات إعادة التوجيه للعقد (node_redirects) - الوثيقة الحاكمة (ADR-014).
     * التثبيت: قيد التفرد الرباعي (scheme, entity_type, entity_id, old_identifier) مع إبقاء node_id هدفاً.
     */
    public function up(): void
    {
        Schema::create('node_redirects', function (Blueprint $table) {
            $table->comment('إعادة التوجيه');

            // البيانات الأساسية
            $table->uuid('id')->primary()->comment('المعرّف');
            $table->string('scheme', 50)->default('slug')->comment('مخطط المعرف');
            $table->string('entity_type', 50)->comment('نوع الأصل');
            $table->uuid('entity_id')->comment('معرف الأصل');
            $table->string('old_identifier', 255)->comment('المعرف القديم');
            $table->uuid('node_id')->comment('معرف العقدة');
            $table->foreign('node_id')->references('id')->on('content_nodes')->cascadeOnDelete();
            $table->smallInteger('http_status')->default(301)->comment('رمز التوجيه');
            $table->jsonb('metadata')->default('{}');

            // التواريخ
            $table->timestampTz('created_at', 6)->useCurrent()->comment('تاريخ الإنشاء');

            // الفهارس
            $table->unique(['scheme', 'entity_type', 'entity_id', 'old_identifier'], 'uq_node_redirects_identifier');
            $table->index('node_id', 'idx_node_redirects_target');
        });

        if (Schema::getConnection()->getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE node_redirects ADD CONSTRAINT chk_node_redirects_http_status CHECK (http_status IN (301, 302, 308));');
        }
    }

    /**
     * التراجع عن المايجريشن لجدول node_redirects.
     */
    public function down(): void
    {
        Schema::dropIfExists('node_redirects');
    }
};

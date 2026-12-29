<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * تشغيل المايجريشن لجدول سجل المراجعات والإصدارات التاريخية (node_revisions).
     */
    public function up(): void
    {
        Schema::create('node_revisions', function (Blueprint $table) {
            $table->comment('المراجعات');

            // البيانات الأساسية
            $table->uuid('id')->primary()->comment('المعرّف');
            $table->string('node_type', 50)->default('content_node')->comment('نوع العقدة');
            $table->uuid('node_id')->comment('معرف العقدة');
            $table->integer('version_number')->comment('رقم الإصدار');
            $table->string('change_type', 50)->default('edit');
            $table->boolean('is_approved')->default(true);
            $table->boolean('is_minor')->default(false);

            // الوصف والمحتوى
            $table->char('content_hash', 64)->comment('بصمة المحتوى');
            $table->string('title', 500)->comment('عنوان النسخة');
            $table->text('content_html')->nullable()->comment('لقطة النص');
            $table->jsonb('content_json')->nullable()->comment('لقطة المحرر');
            $table->jsonb('patch_diff')->nullable();
            $table->text('plain_text')->nullable()->comment('لقطة النص');
            $table->integer('word_count')->default(0)->comment('عدد الكلمات');
            $table->integer('char_count')->default(0)->comment('عدد الحروف');
            $table->text('change_summary')->nullable()->comment('ملخص التغييرات');
            $table->string('reason', 255)->nullable()->comment('سبب التعديل');
            $table->foreignUuid('created_by')->nullable()->constrained('users')->nullOnDelete()->comment('صاحب التعديل');

            // التواريخ
            $table->timestampTz('created_at', 6)->useCurrent()->comment('تاريخ المراجعة');

            // الفهارس
            $table->unique(['node_id', 'version_number'], 'uq_node_version');
            $table->index('created_by', 'idx_revisions_author');
            $table->index(['node_id', 'content_hash'], 'idx_revisions_hash');
            $table->index(['node_type', 'node_id', 'content_hash'], 'idx_node_revisions_hash');
        });

        if (Schema::getConnection()->getDriverName() === 'pgsql') {
            $statements = [
                'CREATE INDEX IF NOT EXISTS idx_revisions_node ON node_revisions(node_id, version_number DESC);',
                <<<'SQL'
                CREATE OR REPLACE FUNCTION trg_assign_node_revision_version()
                RETURNS TRIGGER AS $$
                BEGIN
                    IF NEW.version_number IS NULL OR NEW.version_number <= 0 THEN
                        SELECT COALESCE(MAX(version_number), 0) + 1 INTO NEW.version_number
                        FROM node_revisions
                        WHERE node_id = NEW.node_id;
                    END IF;
                    RETURN NEW;
                END;
                $$ LANGUAGE plpgsql
                SET search_path = pg_catalog, public, pg_temp
                SQL,
                <<<'SQL'
                CREATE TRIGGER trg_auto_version_node_revisions
                BEFORE INSERT ON node_revisions
                FOR EACH ROW
                EXECUTE FUNCTION trg_assign_node_revision_version()
                SQL,
            ];
            foreach ($statements as $statement) {
                DB::statement($statement);
            }
        }
    }

    /**
     * التراجع عن المايجريشن لجدول node_revisions.
     */
    public function down(): void
    {
        if (Schema::getConnection()->getDriverName() === 'pgsql') {
            DB::statement('DROP TRIGGER IF EXISTS trg_auto_version_node_revisions ON node_revisions;');
            DB::statement('DROP FUNCTION IF EXISTS trg_assign_node_revision_version();');
        }
        Schema::dropIfExists('node_revisions');
    }
};

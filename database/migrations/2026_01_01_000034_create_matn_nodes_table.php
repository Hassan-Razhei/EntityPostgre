<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * تشغيل المايجريشن لجدول عقد المتون التأسيسية (matn_nodes) - الوثيقة الحاكمة (3.4 والميثاق).
     * التثبيت: ارتباط بوليمورفي matn_entity_type/id حصراً ولا عمود book_id، والشروح في commentaries JSONB (ADR-016).
     */
    public function up(): void
    {
        $isPgsql = Schema::getConnection()->getDriverName() === 'pgsql';

        Schema::create('matn_nodes', function (Blueprint $table) use ($isPgsql) {
            $table->comment('المتون');

            // البيانات الأساسية
            $table->uuid('id')->primary()->comment('المعرّف');
            $table->string('canonical_urn', 255)->nullable()->unique()->comment('المعرف الكوني');
            $table->string('matn_entity_type', 50)->comment('نوع الأصل');
            $table->uuid('matn_entity_id')->comment('معرف الأصل');
            $table->foreignUuid('author_id')->nullable()->constrained('authors')->nullOnDelete()->comment('الناظم');
            $table->uuid('created_by')->nullable();
            $table->uuid('updated_by')->nullable();
            $table->uuid('parent_id')->nullable()->comment('العقدة الأب');
            if (! $isPgsql) {
                $table->text('path')->nullable()->comment('المسار الهرمي');
            }
            $table->string('type', 50)->comment('نوع العقدة');
            $table->string('matn_style', 20)->default('prose')->comment('نمط المتن');
            $table->integer('bayt_number')->nullable()->comment('الترقيم التسلسلي');
            $table->string('meter', 100)->nullable()->comment('بحر النظم');
            $table->string('rhyme', 50)->nullable()->comment('حرف الروي');
            $table->string('title', 500)->nullable()->comment('العنوان');
            $table->integer('order_index')->default(0)->comment('الترتيب');

            // الوصف والمحتوى
            $table->jsonb('content_json')->comment('وثيقة المحرر');
            $table->text('plain_text')->comment('النص المجرد');
            $table->jsonb('commentaries')->default('[]')->comment('الشروح');

            // الميتاداتا
            $table->jsonb('metadata')->default('{}')->comment('البيانات العروضية');

            // التواريخ
            $table->timestampTz('created_at', 6)->useCurrent()->comment('تاريخ الإنشاء');
            $table->timestampTz('updated_at', 6)->useCurrent()->comment('تاريخ التحديث');
            $table->timestampTz('deleted_at', 6)->nullable()->comment('ختم الحذف');

            // الفهارس
            $table->index(['matn_entity_type', 'matn_entity_id'], 'idx_matn_nodes_entity');
            $table->index('author_id', 'idx_matn_nodes_author');
            $table->index('bayt_number', 'idx_matn_nodes_bayt');
            $table->index(['parent_id', 'order_index'], 'idx_matn_nodes_parent_order');
            $table->index(['type', 'matn_style'], 'idx_matn_nodes_type_style');
            $table->index('canonical_urn', 'idx_matn_nodes_canonical_urn');
            $table->foreign('created_by', 'matn_nodes_created_by_fkey')->references('id')->on('users')->nullOnDelete();
            $table->foreign('updated_by', 'matn_nodes_updated_by_fkey')->references('id')->on('users')->nullOnDelete();
        });

        if ($isPgsql) {
            $statements = [
                'ALTER TABLE matn_nodes ADD COLUMN path LTREE;',
                "COMMENT ON COLUMN matn_nodes.path IS 'المسار الهرمي';",
                <<<'SQL'
                ALTER TABLE matn_nodes
                    ADD CONSTRAINT matn_nodes_parent_id_fkey
                    FOREIGN KEY (parent_id) REFERENCES matn_nodes(id)
                    ON DELETE NO ACTION DEFERRABLE INITIALLY DEFERRED
                SQL,
                "ALTER TABLE matn_nodes ADD CONSTRAINT chk_matn_entity_type CHECK (matn_entity_type IN ('book', 'manuscript'));",
                "ALTER TABLE matn_nodes ADD CONSTRAINT chk_matn_node_type CHECK (type IN ('sub-book', 'bab', 'fasl', 'matn_sentence', 'matn_bayt'));",
                "ALTER TABLE matn_nodes ADD CONSTRAINT chk_matn_style CHECK (matn_style IN ('prose', 'verse'));",
                'CREATE INDEX IF NOT EXISTS idx_matn_nodes_path_gist ON matn_nodes USING GIST (path);',
                'CREATE INDEX IF NOT EXISTS idx_matn_nodes_commentaries_gin ON matn_nodes USING GIN (commentaries);',
            ];
            foreach ($statements as $statement) {
                DB::statement($statement);
            }
        }
    }

    /**
     * التراجع عن المايجريشن لجدول matn_nodes.
     */
    public function down(): void
    {
        Schema::dropIfExists('matn_nodes');
    }
};

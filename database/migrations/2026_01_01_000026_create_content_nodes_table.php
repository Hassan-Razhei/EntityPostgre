<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * تشغيل المايجريشن لجدول عقد المحتوى العام (content_nodes).
     */
    public function up(): void
    {
        /*
         * تثبيت (البنود المعلقة) وفق الوثيقة الحاكمة:
         * (1) ميثاق العقد الموحد هو INodeContract حصراً (ADR-015) — التزام طبقة التطبيق، لا أثر على الأعمدة.
         * (7) الصفحة: page_break_anchor داخل content_json للكتب، وpage سطر للمخطوط فقط (قيد chk_book_no_page_row).
         * (8) section/qism داخل content_json حصراً لجميع الأصول (قيد chk_no_section_row).
         */
        $isPgsql = Schema::getConnection()->getDriverName() === 'pgsql';

        Schema::create('content_nodes', function (Blueprint $table) use ($isPgsql) {
            $table->comment('العقد');

            // البيانات الأساسية
            $table->uuid('id')->primary()->comment('المعرّف');
            $table->string('canonical_urn', 255)->nullable()->unique()->comment('المعرف الكوني');
            $table->string('entity_type', 50)->comment('نوع الأصل');
            $table->uuid('entity_id')->comment('معرف الأصل');
            $table->uuid('parent_id')->nullable()->comment('العقدة الأب');
            if (! $isPgsql) {
                $table->text('path')->nullable()->comment('المسار الهرمي');
            }
            $table->integer('depth')->default(0)->comment('عمق العقدة');
            $table->boolean('is_leaf')->default(false)->comment('عقدة ورقة');
            $table->string('type', 50)->comment('نوع العقدة');
            $table->string('title', 500)->comment('العنوان');
            $table->string('slug', 255)->comment('المعرف النصي');
            $table->integer('order')->default(0)->comment('ترتيب العقدة');
            $table->integer('folio_number')->nullable()->comment('رقم اللوحة');
            $table->string('folio_side', 5)->nullable()->comment('وجه اللوحة');
            $table->integer('page_number')->nullable()->comment('ترقيم الصفحة');
            $table->bigInteger('start_ms')->nullable()->comment('بداية الفترة');
            $table->bigInteger('end_ms')->nullable()->comment('نهاية الفترة');
            $table->integer('word_count')->default(0)->comment('عدد الكلمات');
            $table->integer('char_count')->default(0)->comment('عدد الحروف');
            $table->decimal('reading_time_minutes', 5, 1)->default(0)->comment('زمن القراءة');
            $table->decimal('confidence_score', 3, 2)->nullable();

            // الوصف والمحتوى
            $table->char('content_hash', 64)->nullable()->comment('بصمة المحتوى');
            $table->text('content_html')->nullable()->comment('المتن الجاهز');
            $table->text('plain_text')->nullable()->comment('النص المجرد');
            $table->jsonb('content_json')->nullable()->comment('شجرة المحرر');

            // الميتاداتا
            $table->jsonb('metadata')->default('{}')->comment('البيانات الوصفية');
            $table->string('transcription_status', 30)->default('draft')->comment('حالة التفريغ');
            $table->boolean('is_manually_edited')->default(false)->comment('تحرير يدوي');
            $table->foreignUuid('last_editor_id')->nullable()->constrained('users')->nullOnDelete()->comment('آخر محقق');

            // التواريخ
            $table->timestampTz('created_at', 6)->useCurrent()->comment('تاريخ الإنشاء');
            $table->timestampTz('updated_at', 6)->useCurrent()->comment('تاريخ التحديث');
            $table->timestampTz('deleted_at', 6)->nullable()->comment('ختم الحذف');

            // الفهارس
            $table->index(['entity_type', 'entity_id'], 'idx_content_nodes_entity');
            $table->index(['parent_id', 'order'], 'idx_content_nodes_parent');
            $table->index('depth', 'idx_content_nodes_depth');
            $table->index('content_hash', 'idx_content_nodes_hash');
            $table->index('canonical_urn', 'idx_content_nodes_canonical_urn');
            $table->index(['entity_type', 'type'], 'idx_content_nodes_type');
        });

        if ($isPgsql) {
            $statements = [
                'ALTER TABLE content_nodes ADD COLUMN path LTREE;',
                "COMMENT ON COLUMN content_nodes.path IS 'المسار الهرمي';",
                <<<'SQL'
                ALTER TABLE content_nodes
                    ADD CONSTRAINT content_nodes_parent_id_fkey
                    FOREIGN KEY (parent_id) REFERENCES content_nodes(id)
                    ON DELETE NO ACTION DEFERRABLE INITIALLY DEFERRED
                SQL,
                'ALTER TABLE content_nodes ADD CONSTRAINT chk_folio_number CHECK (folio_number IS NULL OR folio_number > 0);',
                'ALTER TABLE content_nodes ADD CONSTRAINT chk_page_number CHECK (page_number IS NULL OR page_number > 0);',
                "ALTER TABLE content_nodes ADD CONSTRAINT chk_folio_side CHECK (folio_side IS NULL OR folio_side IN ('a', 'b', 'recto', 'verso'));",
                'ALTER TABLE content_nodes ADD CONSTRAINT chk_time_range CHECK (start_ms IS NULL OR end_ms IS NULL OR start_ms <= end_ms);',
                "ALTER TABLE content_nodes ADD CONSTRAINT chk_entity_type CHECK (entity_type IN ('book', 'manuscript', 'audio', 'video'));",
                <<<'SQL'
                ALTER TABLE content_nodes
                    ADD CONSTRAINT chk_content_node_type CHECK (
                        (entity_type = 'book' AND type IN ('sub-book', 'volume', 'part', 'bab', 'chapter'))
                        OR (entity_type = 'manuscript' AND type IN ('folio', 'page'))
                        OR (entity_type = 'audio' AND type = 'segment')
                        OR (entity_type = 'video' AND type IN ('segment', 'scene'))
                    )
                SQL,
                "ALTER TABLE content_nodes ADD CONSTRAINT chk_book_no_page_row CHECK (NOT (entity_type = 'book' AND type = 'page'));",
                "ALTER TABLE content_nodes ADD CONSTRAINT chk_no_section_row CHECK (type NOT IN ('section', 'qism'));",
                "ALTER TABLE content_nodes ADD CONSTRAINT chk_transcription_status CHECK (transcription_status IN ('draft', 'in_progress', 'transcribed', 'verified', 'published'));",
                'ALTER TABLE content_nodes ALTER COLUMN path SET NOT NULL;',
                'ALTER TABLE content_nodes ADD CONSTRAINT chk_content_nodes_path_depth CHECK (depth = nlevel(path) - 1);',
                'ALTER TABLE content_nodes ADD CONSTRAINT chk_content_nodes_depth_non_negative CHECK (depth >= 0);',
                'CREATE INDEX IF NOT EXISTS idx_content_nodes_path_gist ON content_nodes USING GIST (path);',
                'CREATE INDEX IF NOT EXISTS idx_content_nodes_time ON content_nodes(entity_id, start_ms) WHERE start_ms IS NOT NULL;',
                'CREATE INDEX IF NOT EXISTS idx_content_nodes_folio ON content_nodes(entity_id, folio_number, folio_side) WHERE folio_number IS NOT NULL;',
                'CREATE INDEX IF NOT EXISTS idx_content_nodes_json_gin ON content_nodes USING GIN (content_json);',
                'CREATE INDEX IF NOT EXISTS idx_content_nodes_metadata_gin ON content_nodes USING GIN (metadata);',
            ];
            foreach ($statements as $statement) {
                DB::statement($statement);
            }
        }
    }

    /**
     * التراجع عن المايجريشن لجدول content_nodes.
     */
    public function down(): void
    {
        Schema::dropIfExists('content_nodes');
    }
};

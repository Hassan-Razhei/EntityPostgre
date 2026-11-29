<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    /**
     * تشغيل المايجريشن لجدول عقد المحتوى العام (content_nodes).
     */
    public function up(): void
    {
        /*
         * ⚠️ تعارض (1) INFO/conflict - لم يُحسم بعد:
         * CORR:842-855 يعرّف UnifiedNodeContract (origin_table, entity_type, entity_id, node_type,
         * path, content_json, plain_text, order_index...) بينما CORR:2549-2560 (ADR-015) يعرّف
         * INodeContract (urn, entityType, entityId, nodeType, treePath, bodyContent, ...).
         * لم أختر أياً منهما؛ أضفت أعمدة content_nodes وفق DDL في CORR:864-921 فقط.
         * السؤال للمستخدم/الوكيل الرئيسي: أي ميثاق عقد برمجي موحد نعتمد لتسمية حقول العقد؟
         *
         * ⚠️ تعارض (7) INFO/conflict - لم يُحسم بعد:
         * CORR:168-169 يستبعد page من شجرة الكتاب ويجعله page_break_anchor داخل content_json،
         * بينما CORR:882 وCORR:1890 يعيدان page كنوع عقدة هيكلية في content_nodes/structureMarker.
         * لم أضع قيد CHECK يمنع أو يجيز page صراحةً؛ السؤال: هل page سطر في content_nodes أم علامة داخل content_json فقط؟
         *
         * ⚠️ تعارض (8) INFO/conflict - لم يُحسم بعد:
         * CORR:164 يجعل section/qism عقدة DB، بينما CORR:163 يجعل chapter هو الحد الأقصى لعتبة التفكيك.
         * حُذف الافتراض 'section' عملاً بـ CORR:882 (لا افتراض للعمود type)، ولم يُضف قيد يمنع section.
         * السؤال: هل نسمح بـ section/qism كأسطر DB أم نوقف عند chapter فقط؟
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
            if (!$isPgsql) {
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
                "ALTER TABLE content_nodes ADD CONSTRAINT chk_transcription_status CHECK (transcription_status IN ('draft', 'in_progress', 'transcribed', 'verified', 'published'));",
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

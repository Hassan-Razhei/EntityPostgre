<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * تشغيل المايجريشن لجدول أنساب الذرات ومحفّزاته (ADR-012) - الوثيقة الحاكمة (3.9.1).
     * التثبيت: تسمية anchor الموحدة + الفهرس العكسي الجزئي + منع الحلقات + مواءمة الروابط.
     */
    public function up(): void
    {
        Schema::create('block_lineage', function (Blueprint $table) {
            $table->comment('أنساب الذرات');

            // البيانات الأساسية
            $table->uuid('id')->primary()->comment('المعرّف');
            $table->string('entity_type', 50)->comment('نوع الكيان');
            $table->string('entity_id', 100)->comment('معرف الكيان');
            $table->string('old_anchor_id', 100)->comment('معرف الذرة');
            $table->string('new_anchor_id', 100)->nullable()->comment('معرف الذرة');
            $table->string('action', 30)->comment('نوع العملية');

            // التواريخ
            $table->timestampTz('created_at', 6)->useCurrent()->comment('تاريخ النسب');

            // الفهارس
            $table->unique(['entity_type', 'entity_id', 'old_anchor_id', 'new_anchor_id', 'action'], 'uq_block_lineage_forward');
            $table->index(['entity_type', 'entity_id'], 'idx_block_lineage_entity');
        });

        if (Schema::getConnection()->getDriverName() === 'pgsql') {
            $statements = [
                <<<'SQL'
                CREATE INDEX IF NOT EXISTS idx_block_lineage_reverse
                    ON block_lineage(entity_type, entity_id, new_anchor_id)
                    WHERE new_anchor_id IS NOT NULL
                SQL,
                <<<'SQL'
                CREATE OR REPLACE FUNCTION get_block_provenance(p_entity_type VARCHAR, p_entity_id VARCHAR, p_anchor_id VARCHAR)
                RETURNS TABLE (ancestor_anchor_id VARCHAR, action VARCHAR, created_at TIMESTAMP WITH TIME ZONE, depth INTEGER) AS $$
                WITH RECURSIVE provenance_tree(ancestor_anchor_id, action, created_at, depth) AS (
                    SELECT old_anchor_id, action, created_at, 1
                    FROM block_lineage
                    WHERE entity_type = p_entity_type AND entity_id = p_entity_id AND new_anchor_id = p_anchor_id
                    UNION ALL
                    SELECT bl.old_anchor_id, bl.action, bl.created_at, pt.depth + 1
                    FROM block_lineage bl
                    JOIN provenance_tree pt ON bl.new_anchor_id = pt.ancestor_anchor_id
                    WHERE bl.entity_type = p_entity_type AND bl.entity_id = p_entity_id AND pt.depth < 10
                )
                SELECT * FROM provenance_tree ORDER BY depth ASC;
                $$ LANGUAGE sql STABLE
                SET search_path = pg_catalog, public, pg_temp
                SQL,
                <<<'SQL'
                CREATE OR REPLACE FUNCTION trg_prevent_cyclic_block_lineage()
                RETURNS TRIGGER AS $$
                DECLARE
                    v_cycle BOOLEAN := FALSE;
                BEGIN
                    IF NEW.old_anchor_id = NEW.new_anchor_id THEN
                        RAISE EXCEPTION 'لا يمكن تسجيل نسب ذاتي لذرة واحدة' USING ERRCODE = 'check_violation';
                    END IF;

                    WITH RECURSIVE ancestry(ancestor_id, descendant_id) AS (
                        SELECT old_anchor_id, new_anchor_id
                        FROM block_lineage
                        WHERE entity_type = NEW.entity_type AND entity_id = NEW.entity_id
                        UNION ALL
                        SELECT a.ancestor_id, l.new_anchor_id
                        FROM block_lineage l
                        JOIN ancestry a ON l.old_anchor_id = a.descendant_id
                        WHERE l.entity_type = NEW.entity_type AND l.entity_id = NEW.entity_id
                    )
                    SELECT EXISTS (
                        SELECT 1 FROM ancestry
                        WHERE ancestor_id = NEW.new_anchor_id AND descendant_id = NEW.old_anchor_id
                    ) INTO v_cycle;

                    IF v_cycle THEN
                        RAISE EXCEPTION 'رصدت علاقة نسب دائرية؛ يمنع غرسها حسب ADR-012'
                            USING ERRCODE = 'check_violation';
                    END IF;
                    RETURN NEW;
                END;
                $$ LANGUAGE plpgsql
                SET search_path = pg_catalog, public, pg_temp
                SQL,
                <<<'SQL'
                CREATE OR REPLACE FUNCTION trg_auto_reconcile_knowledge_links()
                RETURNS TRIGGER AS $$
                BEGIN
                    UPDATE knowledge_links SET source_anchor_id = NEW.new_anchor_id
                    WHERE source_type = NEW.entity_type AND source_id = NEW.entity_id
                      AND source_anchor_id = NEW.old_anchor_id AND deleted_at IS NULL;

                    UPDATE knowledge_links SET target_anchor_id = NEW.new_anchor_id
                    WHERE target_type = NEW.entity_type AND target_id = NEW.entity_id
                      AND target_anchor_id = NEW.old_anchor_id AND deleted_at IS NULL;

                    RETURN NEW;
                END;
                $$ LANGUAGE plpgsql
                SET search_path = pg_catalog, public, pg_temp
                SQL,
                <<<'SQL'
                CREATE TRIGGER trg_prevent_cyclic_block_lineage
                BEFORE INSERT OR UPDATE ON block_lineage
                FOR EACH ROW
                EXECUTE FUNCTION trg_prevent_cyclic_block_lineage()
                SQL,
                <<<'SQL'
                CREATE TRIGGER trg_auto_reconcile_knowledge_links
                AFTER INSERT ON block_lineage
                FOR EACH ROW
                EXECUTE FUNCTION trg_auto_reconcile_knowledge_links()
                SQL,
            ];
            foreach ($statements as $statement) {
                DB::statement($statement);
            }
        }
    }

    /**
     * التراجع عن المايجريشن لجدول block_lineage ومحفّزاته.
     */
    public function down(): void
    {
        if (Schema::getConnection()->getDriverName() === 'pgsql') {
            DB::statement('DROP TRIGGER IF EXISTS trg_auto_reconcile_knowledge_links ON block_lineage;');
            DB::statement('DROP TRIGGER IF EXISTS trg_prevent_cyclic_block_lineage ON block_lineage;');
            DB::statement('DROP FUNCTION IF EXISTS trg_auto_reconcile_knowledge_links();');
            DB::statement('DROP FUNCTION IF EXISTS trg_prevent_cyclic_block_lineage();');
            DB::statement('DROP FUNCTION IF EXISTS get_block_provenance(VARCHAR, VARCHAR, VARCHAR);');
        }
        Schema::dropIfExists('block_lineage');
    }
};

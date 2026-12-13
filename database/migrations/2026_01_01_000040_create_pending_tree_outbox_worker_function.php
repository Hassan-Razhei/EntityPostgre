<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * تشغيل المايجريشن لدالة معالج الصندوق الصادر بدفعات CTE محمية بـ FOR UPDATE SKIP LOCKED (ADR-014).
     * بلا تعارض: تُنقل كما هي.
     */
    public function up(): void
    {
        if (Schema::getConnection()->getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement(<<<'SQL'
            CREATE OR REPLACE FUNCTION fn_process_pending_tree_operations_batch(p_limit INTEGER DEFAULT 10)
            RETURNS INTEGER AS $$
            DECLARE
                v_op RECORD;
                v_affected INTEGER;
                v_processed INTEGER := 0;
            BEGIN
                FOR v_op IN
                    SELECT id, entity_type, entity_id, root_path, operation, deleted_at
                    FROM pending_tree_operations
                    WHERE status = 'pending'
                    ORDER BY created_at ASC
                    LIMIT p_limit
                    FOR UPDATE SKIP LOCKED
                LOOP
                    UPDATE pending_tree_operations
                    SET status = 'processing'
                    WHERE id = v_op.id;

                    BEGIN
                        IF v_op.operation IN ('soft_delete', 'restore') THEN
                            WITH batch AS (
                                SELECT id
                                FROM content_nodes
                                WHERE entity_type = v_op.entity_type
                                  AND entity_id = v_op.entity_id
                                  AND path <@ v_op.root_path
                                  AND deleted_at IS DISTINCT FROM
                                      (CASE WHEN v_op.operation = 'soft_delete' THEN NULL ELSE v_op.deleted_at END)
                                LIMIT 5000
                                FOR UPDATE SKIP LOCKED
                            )
                            UPDATE content_nodes
                            SET deleted_at = CASE WHEN v_op.operation = 'soft_delete' THEN v_op.deleted_at ELSE NULL END
                            WHERE id IN (SELECT id FROM batch);

                            GET DIAGNOSTICS v_affected = ROW_COUNT;
                        ELSIF v_op.operation = 'hard_delete' THEN
                            v_affected := 0;
                        ELSE
                            v_affected := 0;
                        END IF;

                        UPDATE pending_tree_operations
                        SET status = 'completed', processed_at = NOW()
                        WHERE id = v_op.id;

                        v_processed := v_processed + 1;
                    EXCEPTION WHEN OTHERS THEN
                        UPDATE pending_tree_operations
                        SET status = 'failed', last_error = SQLERRM
                        WHERE id = v_op.id;
                    END;
                END LOOP;

                RETURN v_processed;
            END;
            $$ LANGUAGE plpgsql
            SET search_path = pg_catalog, public, pg_temp
        SQL);
    }

    /**
     * التراجع عن دالة معالج الصندوق الصادر.
     */
    public function down(): void
    {
        if (Schema::getConnection()->getDriverName() === 'pgsql') {
            DB::statement('DROP FUNCTION IF EXISTS fn_process_pending_tree_operations_batch(integer);');
        }
    }
};

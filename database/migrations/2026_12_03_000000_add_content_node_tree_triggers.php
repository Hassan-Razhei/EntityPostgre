<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * تشغيل المايجريشن لمحفّزات الشجرة الهرمية لعقد المحتوى (ADR-002 وADR-011).
     *
     * المسار بصيغة ltree: جذر = label(id)، ابن = parent.path || label(id).
     * لا يُسمح بتعديل parent_id مباشرة إلا عبر move_content_node مع علم النقل.
     */
    public function up(): void
    {
        if (Schema::getConnection()->getDriverName() !== 'pgsql') {
            return;
        }

        $statements = [
            <<<'SQL'
            CREATE OR REPLACE FUNCTION fn_content_node_before_write()
            RETURNS TRIGGER AS $$
            DECLARE
                v_parent_path LTREE;
                v_parent_depth INTEGER;
                v_node_label LTREE;
            BEGIN
                v_node_label := replace(NEW.id::text, '-', '_')::ltree;

                IF NEW.parent_id IS NULL THEN
                    NEW.path := v_node_label;
                    NEW.depth := 0;
                ELSE
                    SELECT path, depth INTO v_parent_path, v_parent_depth
                    FROM content_nodes
                    WHERE id = NEW.parent_id;

                    IF NOT FOUND THEN
                        RAISE EXCEPTION 'العقدة الأب غير موجودة: %', NEW.parent_id
                            USING ERRCODE = 'foreign_key_violation';
                    END IF;

                    IF v_parent_path IS NULL THEN
                        RAISE EXCEPTION 'مسار العقدة الأب % فارغ (NULL)؛ لا يمكن احتساب مسار العقدة %. عبّئ مسارات الشجرة أولاً.', NEW.parent_id, NEW.id
                            USING ERRCODE = 'check_violation';
                    END IF;

                    NEW.path := v_parent_path || v_node_label;
                    NEW.depth := v_parent_depth + 1;
                END IF;

                NEW.is_leaf := TRUE;

                RETURN NEW;
            END;
            $$ LANGUAGE plpgsql
            SQL,
            <<<'SQL'
            DROP TRIGGER IF EXISTS trg_content_node_before_write ON content_nodes
            SQL,
            <<<'SQL'
            CREATE TRIGGER trg_content_node_before_write
            BEFORE INSERT ON content_nodes
            FOR EACH ROW
            EXECUTE FUNCTION fn_content_node_before_write()
            SQL,
            <<<'SQL'
            CREATE OR REPLACE FUNCTION fn_content_node_mark_parent_non_leaf()
            RETURNS TRIGGER AS $$
            BEGIN
                IF NEW.parent_id IS NOT NULL THEN
                    UPDATE content_nodes
                    SET is_leaf = FALSE
                    WHERE id = NEW.parent_id
                      AND is_leaf IS DISTINCT FROM FALSE;
                END IF;

                RETURN NULL;
            END;
            $$ LANGUAGE plpgsql
            SQL,
            <<<'SQL'
            DROP TRIGGER IF EXISTS trg_content_node_mark_parent_non_leaf ON content_nodes
            SQL,
            <<<'SQL'
            CREATE TRIGGER trg_content_node_mark_parent_non_leaf
            AFTER INSERT ON content_nodes
            FOR EACH ROW
            EXECUTE FUNCTION fn_content_node_mark_parent_non_leaf()
            SQL,
            <<<'SQL'
            CREATE OR REPLACE FUNCTION fn_content_node_refresh_parent_leaf()
            RETURNS TRIGGER AS $$
            BEGIN
                IF OLD.parent_id IS NOT NULL THEN
                    UPDATE content_nodes AS parent
                    SET is_leaf = NOT EXISTS (
                        SELECT 1
                        FROM content_nodes AS child
                        WHERE child.parent_id = parent.id
                    )
                    WHERE parent.id = OLD.parent_id;
                END IF;

                RETURN NULL;
            END;
            $$ LANGUAGE plpgsql
            SQL,
            <<<'SQL'
            DROP TRIGGER IF EXISTS trg_content_node_refresh_parent_leaf ON content_nodes
            SQL,
            <<<'SQL'
            CREATE TRIGGER trg_content_node_refresh_parent_leaf
            AFTER DELETE ON content_nodes
            FOR EACH ROW
            EXECUTE FUNCTION fn_content_node_refresh_parent_leaf()
            SQL,
            <<<'SQL'
            CREATE OR REPLACE FUNCTION fn_content_node_parent_id_guard()
            RETURNS TRIGGER AS $$
            BEGIN
                IF OLD.parent_id IS DISTINCT FROM NEW.parent_id
                   AND COALESCE(current_setting('entity.tree_move_in_progress', true), 'off') <> 'on' THEN
                    RAISE EXCEPTION 'يُحظر تعديل parent_id مباشرة؛ استخدم move_content_node() مع تفعيل entity.tree_move_in_progress=on.'
                        USING ERRCODE = 'check_violation';
                END IF;

                RETURN NEW;
            END;
            $$ LANGUAGE plpgsql
            SQL,
            <<<'SQL'
            DROP TRIGGER IF EXISTS trg_content_node_parent_id_guard ON content_nodes
            SQL,
            <<<'SQL'
            CREATE TRIGGER trg_content_node_parent_id_guard
            BEFORE UPDATE OF parent_id ON content_nodes
            FOR EACH ROW
            EXECUTE FUNCTION fn_content_node_parent_id_guard()
            SQL,
        ];

        foreach ($statements as $statement) {
            DB::statement($statement);
        }
    }

    /**
     * التراجع عن محفّزات الشجرة الهرمية.
     */
    public function down(): void
    {
        if (Schema::getConnection()->getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement('DROP TRIGGER IF EXISTS trg_content_node_parent_id_guard ON content_nodes;');
        DB::statement('DROP TRIGGER IF EXISTS trg_content_node_refresh_parent_leaf ON content_nodes;');
        DB::statement('DROP TRIGGER IF EXISTS trg_content_node_mark_parent_non_leaf ON content_nodes;');
        DB::statement('DROP TRIGGER IF EXISTS trg_content_node_before_write ON content_nodes;');
        DB::statement('DROP FUNCTION IF EXISTS fn_content_node_parent_id_guard();');
        DB::statement('DROP FUNCTION IF EXISTS fn_content_node_refresh_parent_leaf();');
        DB::statement('DROP FUNCTION IF EXISTS fn_content_node_mark_parent_non_leaf();');
        DB::statement('DROP FUNCTION IF EXISTS fn_content_node_before_write();');
    }
};

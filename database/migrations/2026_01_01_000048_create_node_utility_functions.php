<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    /**
     * تشغيل المايجريشن لدوال العقد والمحفّزات (الوثيقة الحاكمة: ADR-011 وADR-013).
     * التثبيت: fn_generate_entity_lock_key بصيغة hashtextextended حصراً (لا متغير md5 ولا موزّع).
     */
    public function up(): void
    {
        if (Schema::getConnection()->getDriverName() !== 'pgsql') {
            return;
        }

        $statements = [
            <<<'SQL'
            CREATE OR REPLACE FUNCTION fn_generate_entity_lock_key(p_namespace text, p_entity_id uuid)
            RETURNS bigint AS $$
            BEGIN
                RETURN pg_catalog.hashtextextended(p_namespace || ':' || p_entity_id::text, 0::bigint);
            END;
            $$ LANGUAGE plpgsql IMMUTABLE PARALLEL SAFE
            SQL,
            <<<'SQL'
            CREATE OR REPLACE FUNCTION normalize_arabic_text(input_text TEXT) RETURNS TEXT AS $$
            SELECT regexp_replace(
                       regexp_replace(
                           regexp_replace(COALESCE($1, ''), '[ًٌٍَُِّْـ]', '', 'g'),
                           '[إأآا]', 'ا', 'g'),
                       '[ىي]', 'ي', 'g');
            $$ LANGUAGE SQL IMMUTABLE PARALLEL SAFE
            SQL,
            <<<'SQL'
            CREATE OR REPLACE FUNCTION move_content_node(
                p_node_id UUID,
                p_new_parent_id UUID,
                p_new_order INTEGER DEFAULT NULL
            )
            RETURNS VOID AS $$
            DECLARE
                v_entity_id UUID;
                v_new_parent_entity_id UUID;
                v_old_path LTREE;
                v_new_parent_path LTREE;
                v_new_path LTREE;
                v_lock_key BIGINT;
                v_final_order INTEGER;
            BEGIN
                SELECT entity_id, path INTO v_entity_id, v_old_path
                FROM content_nodes
                WHERE id = p_node_id
                FOR UPDATE;

                IF NOT FOUND THEN
                    RAISE EXCEPTION 'العقدة المراد نقلها غير موجودة: %', p_node_id USING ERRCODE = 'P0002';
                END IF;

                v_lock_key := fn_generate_entity_lock_key('content_node_tree', v_entity_id);
                PERFORM pg_advisory_xact_lock(v_lock_key);

                IF p_new_parent_id IS NOT NULL THEN
                    SELECT entity_id, path INTO v_new_parent_entity_id, v_new_parent_path
                    FROM content_nodes
                    WHERE id = p_new_parent_id;

                    IF NOT FOUND THEN
                        RAISE EXCEPTION 'العقدة الأب المحددة غير موجودة: %', p_new_parent_id USING ERRCODE = 'P0002';
                    END IF;

                    IF v_entity_id <> v_new_parent_entity_id THEN
                        RAISE EXCEPTION 'لا يمكن نقل العقدة إلى أصل مختلف' USING ERRCODE = 'check_violation';
                    END IF;

                    IF v_old_path IS NOT NULL AND v_new_parent_path <@ v_old_path THEN
                        RAISE EXCEPTION 'لا يمكن نقل العقدة لتكون ابناً لأحد فروعها التابعة (دورة مفرغة)' USING ERRCODE = 'check_violation';
                    END IF;

                    v_new_path := v_new_parent_path || replace(p_node_id::text, '-', '_')::ltree;
                ELSE
                    v_new_path := replace(p_node_id::text, '-', '_')::ltree;
                END IF;

                IF v_old_path IS NOT NULL AND v_new_path = v_old_path THEN
                    RETURN;
                END IF;

                IF p_new_order IS NULL THEN
                    SELECT COALESCE(MAX("order"), -1) + 1 INTO v_final_order
                    FROM content_nodes
                    WHERE entity_id = v_entity_id
                      AND ((p_new_parent_id IS NULL AND parent_id IS NULL) OR parent_id = p_new_parent_id);
                ELSE
                    v_final_order := p_new_order;
                END IF;

                UPDATE content_nodes
                SET parent_id = p_new_parent_id,
                    path = v_new_path,
                    "order" = v_final_order,
                    updated_at = NOW()
                WHERE id = p_node_id;

                IF v_old_path IS NOT NULL THEN
                    UPDATE content_nodes
                    SET path = v_new_path || subpath(path, nlevel(v_old_path)),
                        updated_at = NOW()
                    WHERE entity_id = v_entity_id
                      AND path <@ v_old_path
                      AND id <> p_node_id;
                END IF;
            END;
            $$ LANGUAGE plpgsql
            SQL,
            <<<'SQL'
            CREATE OR REPLACE FUNCTION fn_sync_content_node_soft_delete()
            RETURNS TRIGGER AS $$
            DECLARE
                v_descendants_count INT;
            BEGIN
                IF COALESCE(current_setting('entity.cascade_in_progress', true), 'off') = 'on' THEN
                    RETURN NEW;
                END IF;

                IF (OLD.deleted_at IS NULL AND NEW.deleted_at IS NOT NULL) THEN
                    IF NEW.path IS NOT NULL THEN
                        SELECT COUNT(*) INTO v_descendants_count
                        FROM content_nodes
                        WHERE entity_id = NEW.entity_id
                          AND path <@ NEW.path
                          AND id <> NEW.id
                          AND deleted_at IS NULL;

                        PERFORM set_config('entity.cascade_in_progress', 'on', true);
                        IF v_descendants_count <= 500 THEN
                            UPDATE content_nodes
                            SET deleted_at = NEW.deleted_at
                            WHERE entity_id = NEW.entity_id
                              AND path <@ NEW.path
                              AND id <> NEW.id
                              AND deleted_at IS NULL;
                        ELSE
                            INSERT INTO pending_tree_operations (
                                entity_type, entity_id, root_path, operation, deleted_at, status
                            ) VALUES (
                                NEW.entity_type, NEW.entity_id, NEW.path, 'soft_delete', NEW.deleted_at, 'pending'
                            );
                        END IF;
                        PERFORM set_config('entity.cascade_in_progress', 'off', true);
                    END IF;
                ELSIF (OLD.deleted_at IS NOT NULL AND NEW.deleted_at IS NULL) THEN
                    IF NEW.path IS NOT NULL THEN
                        SELECT COUNT(*) INTO v_descendants_count
                        FROM content_nodes
                        WHERE entity_id = NEW.entity_id
                          AND path <@ NEW.path
                          AND id <> NEW.id
                          AND deleted_at = OLD.deleted_at;

                        PERFORM set_config('entity.cascade_in_progress', 'on', true);
                        IF v_descendants_count <= 500 THEN
                            UPDATE content_nodes
                            SET deleted_at = NULL
                            WHERE entity_id = NEW.entity_id
                              AND path <@ NEW.path
                              AND id <> NEW.id
                              AND deleted_at = OLD.deleted_at;
                        ELSE
                            INSERT INTO pending_tree_operations (
                                entity_type, entity_id, root_path, operation, deleted_at, status
                            ) VALUES (
                                NEW.entity_type, NEW.entity_id, NEW.path, 'restore', OLD.deleted_at, 'pending'
                            );
                        END IF;
                        PERFORM set_config('entity.cascade_in_progress', 'off', true);
                    END IF;
                END IF;
                RETURN NEW;
            END;
            $$ LANGUAGE plpgsql
            SQL,
            <<<'SQL'
            DROP TRIGGER IF EXISTS trg_sync_content_node_soft_delete ON content_nodes
            SQL,
            <<<'SQL'
            CREATE TRIGGER trg_sync_content_node_soft_delete
            AFTER UPDATE OF deleted_at ON content_nodes
            FOR EACH ROW
            WHEN (OLD.deleted_at IS DISTINCT FROM NEW.deleted_at)
            EXECUTE FUNCTION fn_sync_content_node_soft_delete()
            SQL,
        ];

        foreach ($statements as $statement) {
            DB::statement($statement);
        }
    }

    /**
     * التراجع عن دوال العقد والمحفّزات.
     */
    public function down(): void
    {
        if (Schema::getConnection()->getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement('DROP TRIGGER IF EXISTS trg_sync_content_node_soft_delete ON content_nodes;');
        DB::statement('DROP FUNCTION IF EXISTS fn_sync_content_node_soft_delete();');
        DB::statement('DROP FUNCTION IF EXISTS move_content_node(uuid, uuid, integer);');
        DB::statement('DROP FUNCTION IF EXISTS normalize_arabic_text(text);');
        DB::statement('DROP FUNCTION IF EXISTS fn_generate_entity_lock_key(text, uuid);');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * إعادة تعريف النقل الذري لعقد المحتوى لدعم path/depth/is_leaf (ADR-002 وADR-011).
     *
     * الدالة تقفل العقدة والأب الجديد، وتفعّل علم النقل لعبور حارس parent_id،
     * ثم تعيد كتابة مسارات الشجرة الفرعية وأعماقها وتعيد ضبط is_leaf للطرفين.
     */
    public function up(): void
    {
        if (Schema::getConnection()->getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement(<<<'SQL'
            CREATE OR REPLACE FUNCTION move_content_node(
                p_node_id UUID,
                p_new_parent_id UUID,
                p_new_order INTEGER DEFAULT NULL
            )
            RETURNS VOID AS $$
            DECLARE
                v_entity_id UUID;
                v_old_parent_id UUID;
                v_old_path LTREE;
                v_new_parent_entity_id UUID;
                v_new_parent_path LTREE;
                v_new_path LTREE;
                v_new_depth INTEGER;
                v_depth_delta INTEGER;
                v_lock_key BIGINT;
                v_final_order INTEGER;
            BEGIN
                PERFORM set_config('entity.tree_move_in_progress', 'on', true);

                BEGIN
                    SELECT entity_id, parent_id, path
                      INTO v_entity_id, v_old_parent_id, v_old_path
                      FROM content_nodes
                     WHERE id = p_node_id
                       FOR UPDATE;

                    IF NOT FOUND THEN
                        RAISE EXCEPTION 'العقدة المراد نقلها غير موجودة: %', p_node_id USING ERRCODE = 'P0002';
                    END IF;

                    -- قفل شجرة الأصل لمنع تضارب تعديل المسارات المتزامن.
                    v_lock_key := fn_generate_entity_lock_key('content_node_tree', v_entity_id);
                    PERFORM pg_advisory_xact_lock(v_lock_key);

                    IF p_new_parent_id IS NOT NULL THEN
                        SELECT entity_id, path
                          INTO v_new_parent_entity_id, v_new_parent_path
                          FROM content_nodes
                         WHERE id = p_new_parent_id
                           FOR UPDATE;

                        IF NOT FOUND THEN
                            RAISE EXCEPTION 'العقدة الأب المحددة غير موجودة: %', p_new_parent_id USING ERRCODE = 'P0002';
                        END IF;

                        IF v_entity_id <> v_new_parent_entity_id THEN
                            RAISE EXCEPTION 'لا يمكن نقل العقدة إلى أصل مختلف' USING ERRCODE = 'check_violation';
                        END IF;

                        IF v_new_parent_path IS NULL THEN
                            RAISE EXCEPTION 'مسار العقدة الأب % فارغ (NULL)؛ لا يمكن احتساب مسار العقدة المنقولة.', p_new_parent_id USING ERRCODE = 'check_violation';
                        END IF;

                        IF v_old_path IS NOT NULL AND v_new_parent_path <@ v_old_path THEN
                            RAISE EXCEPTION 'لا يمكن نقل العقدة لتكون ابناً لأحد فروعها التابعة (دورة مفرغة)' USING ERRCODE = 'check_violation';
                        END IF;

                        v_new_path := v_new_parent_path || replace(p_node_id::text, '-', '_')::ltree;
                    ELSE
                        v_new_path := replace(p_node_id::text, '-', '_')::ltree;
                    END IF;

                    v_new_depth := nlevel(v_new_path) - 1;

                    IF p_new_order IS NULL THEN
                        SELECT COALESCE(MAX("order"), -1) + 1
                          INTO v_final_order
                          FROM content_nodes
                         WHERE entity_id = v_entity_id
                           AND ((p_new_parent_id IS NULL AND parent_id IS NULL) OR parent_id = p_new_parent_id);
                    ELSE
                        v_final_order := p_new_order;
                    END IF;

                    -- إعادة الترتيب دون تغيير الأب: يتغير الترتيب فقط دون مساس بالمسار والعمق.
                    IF v_old_parent_id IS NOT DISTINCT FROM p_new_parent_id THEN
                        UPDATE content_nodes
                           SET parent_id = p_new_parent_id,
                               "order" = v_final_order,
                               updated_at = NOW()
                         WHERE id = p_node_id;

                        PERFORM set_config('entity.tree_move_in_progress', 'off', true);
                        RETURN;
                    END IF;

                    UPDATE content_nodes
                       SET parent_id = p_new_parent_id,
                           path = v_new_path,
                           depth = v_new_depth,
                           "order" = v_final_order,
                           updated_at = NOW()
                     WHERE id = p_node_id;

                    -- إعادة كتابة مسارات الشجرة الفرعية وأعماقها ذرياً.
                    IF v_old_path IS NOT NULL THEN
                        v_depth_delta := v_new_depth - (nlevel(v_old_path) - 1);

                        UPDATE content_nodes
                           SET path = v_new_path || subpath(path, nlevel(v_old_path)),
                               depth = depth + v_depth_delta,
                               updated_at = NOW()
                         WHERE entity_id = v_entity_id
                           AND path <@ v_old_path
                           AND id <> p_node_id;
                    END IF;

                    -- الأب القديم ورقة فقط إذا لم يبق له أي أبناء فيزيائيين (بمن فيهم المحذوفون ناعماً).
                    IF v_old_parent_id IS NOT NULL THEN
                        UPDATE content_nodes AS parent
                           SET is_leaf = NOT EXISTS (
                               SELECT 1
                                 FROM content_nodes AS child
                                WHERE child.parent_id = parent.id
                           )
                         WHERE parent.id = v_old_parent_id;
                    END IF;

                    IF p_new_parent_id IS NOT NULL THEN
                        UPDATE content_nodes
                           SET is_leaf = FALSE
                         WHERE id = p_new_parent_id
                           AND is_leaf IS DISTINCT FROM FALSE;
                    END IF;

                    PERFORM set_config('entity.tree_move_in_progress', 'off', true);
                EXCEPTION
                    WHEN OTHERS THEN
                        PERFORM set_config('entity.tree_move_in_progress', 'off', true);
                        RAISE;
                END;
            END;
            $$ LANGUAGE plpgsql
            SQL);
    }

    /**
     * التراجع إلى التعريف السابق للدالة (قبل دعم depth/is_leaf).
     */
    public function down(): void
    {
        if (Schema::getConnection()->getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement(<<<'SQL'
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
            SQL);
    }
};

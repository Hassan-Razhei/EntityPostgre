<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * بذر شجرة المحتوى القديمة وتثبيت المسار الإلزامي وقيود العمق (ADR-002 وADR-011).
     */
    public function up(): void
    {
        if (Schema::getConnection()->getDriverName() !== 'pgsql') {
            return;
        }

        $orphans = (int) DB::selectOne(<<<'SQL'
            SELECT COUNT(*) AS aggregate
            FROM content_nodes AS child
            WHERE child.parent_id IS NOT NULL
              AND NOT EXISTS (
                  SELECT 1
                  FROM content_nodes AS parent
                  WHERE parent.id = child.parent_id
              )
            SQL)->aggregate;

        if ($orphans > 0) {
            throw new RuntimeException(sprintf(
                'تعذر تثبيت content_nodes.path: وُجد %d صفاً يتيماً (parent_id يشير إلى عقدة غير موجودة). أصلح الشجرة يدوياً ثم أعد تشغيل الترحيل.',
                $orphans,
            ));
        }

        // بذر path وdepth لجميع العقد القابلة للوصول من الجذور.
        DB::statement(<<<'SQL'
            WITH RECURSIVE tree AS (
                SELECT nodes.id,
                       replace(nodes.id::text, '-', '_')::ltree AS expected_path
                FROM content_nodes AS nodes
                WHERE nodes.parent_id IS NULL

                UNION ALL

                SELECT child.id,
                       tree.expected_path || replace(child.id::text, '-', '_')::ltree
                FROM content_nodes AS child
                INNER JOIN tree ON child.parent_id = tree.id
            )
            UPDATE content_nodes AS node
            SET path = tree.expected_path,
                depth = nlevel(tree.expected_path) - 1
            FROM tree
            WHERE node.id = tree.id
              AND (
                  node.path IS DISTINCT FROM tree.expected_path
                  OR node.depth IS DISTINCT FROM nlevel(tree.expected_path) - 1
              )
            SQL);

        $total = (int) DB::table('content_nodes')->count();
        $reachable = (int) DB::selectOne(<<<'SQL'
            WITH RECURSIVE reachable AS (
                SELECT nodes.id
                FROM content_nodes AS nodes
                WHERE nodes.parent_id IS NULL

                UNION ALL

                SELECT child.id
                FROM content_nodes AS child
                INNER JOIN reachable ON child.parent_id = reachable.id
            )
            SELECT COUNT(*) AS aggregate
            FROM reachable
            SQL)->aggregate;

        if ($reachable < $total) {
            throw new RuntimeException(sprintf(
                'تعذر تثبيت content_nodes.path: بقيت %d عقدة غير قابلة للوصول من الجذور، وهو ما يعني وجود دورات في parent_id. أصلح الدورات يدوياً ثم أعد تشغيل الترحيل.',
                $total - $reachable,
            ));
        }

        $nullPaths = (int) DB::selectOne('SELECT COUNT(*) AS aggregate FROM content_nodes WHERE path IS NULL')->aggregate;

        if ($nullPaths > 0) {
            throw new RuntimeException(sprintf(
                'تعذر تثبيت content_nodes.path: بقيت %d عقدة بلا مسار بعد البذر. أصلح الشجرة يدوياً ثم أعد تشغيل الترحيل.',
                $nullPaths,
            ));
        }

        // is_leaf تعني عدم وجود أي أبناء فيزيائيين، بما فيهم المحذوفون ناعماً.
        DB::statement(<<<'SQL'
            UPDATE content_nodes AS parent
            SET is_leaf = NOT EXISTS (
                SELECT 1
                FROM content_nodes AS child
                WHERE child.parent_id = parent.id
            )
            SQL);

        DB::statement('ALTER TABLE content_nodes ALTER COLUMN path SET NOT NULL');
        DB::statement('ALTER TABLE content_nodes ADD CONSTRAINT chk_content_nodes_path_depth CHECK (depth = nlevel(path) - 1)');
        DB::statement('ALTER TABLE content_nodes ADD CONSTRAINT chk_content_nodes_depth_non_negative CHECK (depth >= 0)');
    }

    /**
     * إزالة القيود وإعادة المسار قابلاً للقيمة الفارغة دون المساس بالبيانات.
     */
    public function down(): void
    {
        if (Schema::getConnection()->getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement('ALTER TABLE content_nodes DROP CONSTRAINT IF EXISTS chk_content_nodes_path_depth');
        DB::statement('ALTER TABLE content_nodes DROP CONSTRAINT IF EXISTS chk_content_nodes_depth_non_negative');
        DB::statement('ALTER TABLE content_nodes ALTER COLUMN path DROP NOT NULL');
    }
};

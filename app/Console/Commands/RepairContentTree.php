<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class RepairContentTree extends Command
{
    /**
     * اسم الأمر وخياراته.
     *
     * @var string
     */
    protected $signature = 'content:repair-tree
                            {--dry-run : فحص الشجرة وطباعة التقرير دون كتابة أي تغييرات}';

    /**
     * وصف الأمر.
     *
     * @var string
     */
    protected $description = 'إصلاح path وdepth وis_leaf لعقد المحتوى، والإبلاغ عن الأيتام والدورات دون حذف أي صف';

    /**
     * تنفيذ إصلاح شجرة content_nodes.
     */
    public function handle(): int
    {
        if (Schema::getConnection()->getDriverName() !== 'pgsql') {
            $this->error('يتطلب هذا الأمر اتصال PostgreSQL لدعم نوع ltree.');

            return self::FAILURE;
        }

        $isDryRun = (bool) $this->option('dry-run');
        $total = (int) DB::table('content_nodes')->count();

        $this->line($isDryRun
            ? 'وضع الفحص فقط (dry-run): لن تُكتب أي تغييرات.'
            : 'وضع الإصلاح: سيتم تحديث المسارات والعمق وحالة الورقة.');

        if ($total === 0) {
            $this->printSummary(0, 0, 0, 0, 0, $isDryRun);

            return self::SUCCESS;
        }

        $reachable = $this->countReachable();
        $cycles = $this->countCycleAffected();
        $orphans = max(0, $total - $reachable - $cycles);
        $repairable = $this->countMismatches();

        $repaired = $isDryRun ? $repairable : $this->repairMismatches();
        $skipped = max(0, $reachable - $repaired);

        $this->printSummary($total, $repaired, $skipped, $orphans, $cycles, $isDryRun);

        if ($orphans > 0 || $cycles > 0) {
            $this->warn('لم يُحذف أي صف. عالج الأيتام والدورات يدوياً ثم أعد تشغيل الأمر.');

            return self::FAILURE;
        }

        return self::SUCCESS;
    }

    /**
     * عدّ العقد القابلة للوصول من الجذور (parent_id IS NULL).
     */
    private function countReachable(): int
    {
        $result = DB::selectOne(<<<'SQL'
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
            SQL);

        return (int) $result->aggregate;
    }

    /**
     * عدّ العقد المتأثرة بدورة في سلسلة parent_id (بما في ذلك فروعها).
     */
    private function countCycleAffected(): int
    {
        $result = DB::selectOne(<<<'SQL'
            WITH RECURSIVE ancestry(node_id, ancestor_id) AS (
                SELECT nodes.id, nodes.parent_id
                FROM content_nodes AS nodes

                UNION ALL

                SELECT ancestry.node_id, parent.parent_id
                FROM ancestry
                INNER JOIN content_nodes AS parent ON parent.id = ancestry.ancestor_id
            )
            CYCLE ancestor_id SET is_cycle USING ancestry_path
            SELECT COUNT(DISTINCT node_id) AS aggregate
            FROM ancestry
            WHERE is_cycle
            SQL);

        return (int) $result->aggregate;
    }

    /**
     * عدّ الصفوف القابلة للوصول التي تحتاج إلى تصحيح.
     */
    private function countMismatches(): int
    {
        $result = DB::selectOne($this->mismatchCte().<<<'SQL'
            SELECT COUNT(*) AS aggregate
            FROM computed
            INNER JOIN content_nodes AS node ON node.id = computed.id
            WHERE node.path IS DISTINCT FROM computed.expected_path
               OR node.depth IS DISTINCT FROM computed.expected_depth
               OR node.is_leaf IS DISTINCT FROM computed.expected_is_leaf
            SQL);

        return (int) $result->aggregate;
    }

    /**
     * تصحيح path وdepth وis_leaf للصفوف القابلة للوصول.
     *
     * @return int عدد الصفوف المتأثرة
     */
    private function repairMismatches(): int
    {
        return DB::update($this->mismatchCte().<<<'SQL'
            UPDATE content_nodes AS node
            SET path = computed.expected_path,
                depth = computed.expected_depth,
                is_leaf = computed.expected_is_leaf,
                updated_at = NOW()
            FROM computed
            WHERE node.id = computed.id
              AND (
                  node.path IS DISTINCT FROM computed.expected_path
                  OR node.depth IS DISTINCT FROM computed.expected_depth
                  OR node.is_leaf IS DISTINCT FROM computed.expected_is_leaf
              )
            SQL);
    }

    /**
     * تعبير CTE مشترك يحسب المسار والعمق وحالة الورقة المتوقعة لكل عقدة قابلة للوصول.
     */
    private function mismatchCte(): string
    {
        return <<<'SQL'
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
            ),
            computed AS (
                SELECT tree.id,
                       tree.expected_path,
                       nlevel(tree.expected_path) - 1 AS expected_depth,
                       NOT EXISTS (
                           SELECT 1
                           FROM content_nodes AS child
                           WHERE child.parent_id = tree.id
                       ) AS expected_is_leaf
                FROM tree
            )
            SQL;
    }

    /**
     * طباعة ملخص التقرير.
     */
    private function printSummary(
        int $total,
        int $repaired,
        int $skipped,
        int $orphans,
        int $cycles,
        bool $isDryRun,
    ): void {
        $this->newLine();
        $this->line("إجمالي الصفوف: {$total}");
        $this->line("الصفوف المصححة: {$repaired}");
        $this->line("الصفوف المتخطاة: {$skipped}");
        $this->line("الأيتام: {$orphans}");
        $this->line("الدورات: {$cycles}");

        if ($isDryRun) {
            $this->info('اكتمل الفحص دون كتابة أي تغييرات.');
        }
    }
}

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * مواءمة فهرس بصمة المراجعات مع ADR-005: منع التكرار مقابل آخر مراجعة فقط،
     * لا عبر كامل تاريخ العقدة، مع إبقاء الفهرس للاستعلامات غير الفريدة (3.8).
     */
    public function up(): void
    {
        if (Schema::getConnection()->getDriverName() === 'pgsql') {
            DB::statement('DROP INDEX IF EXISTS uq_node_revisions_hash;');
            DB::statement('CREATE INDEX IF NOT EXISTS idx_node_revisions_hash ON node_revisions (node_type, node_id, content_hash);');

            return;
        }

        Schema::table('node_revisions', function (Blueprint $table): void {
            $table->dropUnique('uq_node_revisions_hash');
            $table->index(['node_type', 'node_id', 'content_hash'], 'idx_node_revisions_hash');
        });
    }

    /**
     * إعادة الفهرس الفريد إن لم توجد بصمات مكررة تمنع إنشاءه.
     */
    public function down(): void
    {
        $duplicate = DB::table('node_revisions')
            ->select('node_type', 'node_id', 'content_hash', DB::raw('COUNT(*) AS duplicate_count'))
            ->groupBy('node_type', 'node_id', 'content_hash')
            ->havingRaw('COUNT(*) > 1')
            ->first();

        if ($duplicate !== null) {
            throw new RuntimeException(sprintf(
                'تعذر استعادة الفهرس الفريد uq_node_revisions_hash: وُجدت بصمات مكررة (node_type=%s, node_id=%s, content_hash=%s, count=%d). لم يُحذف أي سجل؛ عالج التكرار يدوياً ثم أعد التراجع.',
                $duplicate->node_type,
                $duplicate->node_id,
                $duplicate->content_hash,
                $duplicate->duplicate_count,
            ));
        }

        if (Schema::getConnection()->getDriverName() === 'pgsql') {
            DB::statement('DROP INDEX IF EXISTS idx_node_revisions_hash;');
            DB::statement('CREATE UNIQUE INDEX IF NOT EXISTS uq_node_revisions_hash ON node_revisions (node_type, node_id, content_hash);');

            return;
        }

        Schema::table('node_revisions', function (Blueprint $table): void {
            $table->dropIndex('idx_node_revisions_hash');
            $table->unique(['node_type', 'node_id', 'content_hash'], 'uq_node_revisions_hash');
        });
    }
};

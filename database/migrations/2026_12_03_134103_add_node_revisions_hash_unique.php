<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * فرض عدم تكرار مراجعة العقدة بنفس بصمة المحتوى (ADR-005 و3.8).
     */
    public function up(): void
    {
        $duplicate = DB::table('node_revisions')
            ->select('node_type', 'node_id', 'content_hash', DB::raw('COUNT(*) AS duplicate_count'))
            ->groupBy('node_type', 'node_id', 'content_hash')
            ->havingRaw('COUNT(*) > 1')
            ->first();

        if ($duplicate !== null) {
            throw new RuntimeException(sprintf(
                'تعذر إنشاء الفهرس الفريد node_revisions(node_type, node_id, content_hash): وُجدت بيانات مكررة (node_type=%s, node_id=%s, content_hash=%s, count=%d). لم يُحذف أي سجل؛ عالج التكرار يدوياً ثم أعد تشغيل الترحيل.',
                $duplicate->node_type,
                $duplicate->node_id,
                $duplicate->content_hash,
                $duplicate->duplicate_count,
            ));
        }

        if (Schema::getConnection()->getDriverName() === 'pgsql') {
            DB::statement('CREATE UNIQUE INDEX IF NOT EXISTS uq_node_revisions_hash ON node_revisions (node_type, node_id, content_hash);');

            return;
        }

        Schema::table('node_revisions', function (Blueprint $table): void {
            $table->unique(['node_type', 'node_id', 'content_hash'], 'uq_node_revisions_hash');
        });
    }

    /**
     * إزالة الفهرس الفريد دون المساس بأي مراجعة.
     */
    public function down(): void
    {
        if (Schema::getConnection()->getDriverName() === 'pgsql') {
            DB::statement('DROP INDEX IF EXISTS uq_node_revisions_hash;');

            return;
        }

        Schema::table('node_revisions', function (Blueprint $table): void {
            $table->dropUnique('uq_node_revisions_hash');
        });
    }
};

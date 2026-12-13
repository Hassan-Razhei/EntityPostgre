<?php

namespace Tests\Feature\Database;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PostgresSchemaConsolidationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        if (DB::getDriverName() !== 'pgsql') {
            $this->markTestSkipped('PostgreSQL schema checks only run on pgsql.');
        }
    }

    public function test_document_locks_and_restricted_columns_are_consolidated(): void
    {
        $this->assertTrue(Schema::hasTable('document_locks'));

        foreach (['books', 'manuscripts', 'audios', 'videos'] as $table) {
            $this->assertTrue(
                Schema::hasColumn($table, 'is_restricted'),
                "Missing is_restricted on {$table}",
            );
        }

        $persistence = DB::selectOne(
            'select relpersistence from pg_class where relname = ?',
            ['document_locks'],
        );

        $this->assertSame('u', $persistence?->relpersistence);
    }

    public function test_partial_and_special_indexes_exist(): void
    {
        $partialIndexes = DB::table('pg_indexes')
            ->whereIn('indexname', [
                'idx_books_is_restricted',
                'idx_manuscripts_is_restricted',
                'idx_audios_is_restricted',
                'idx_videos_is_restricted',
            ])
            ->get();

        $this->assertCount(4, $partialIndexes);
        $this->assertTrue($partialIndexes->every(
            fn ($index): bool => str_contains($index->indexdef, 'WHERE'),
        ));

        $defaultIndex = DB::table('pg_indexes')
            ->where('indexname', 'uniq_versions_default')
            ->first();

        $this->assertNotNull($defaultIndex);
        $this->assertStringContainsString('UNIQUE', $defaultIndex->indexdef);
        $this->assertStringContainsString('WHERE', $defaultIndex->indexdef);

        $hnsw = DB::table('pg_indexes')
            ->where('indexname', 'content_chunks_embedding_hnsw_idx')
            ->first();

        $this->assertNotNull($hnsw);
        $this->assertStringContainsString('hnsw', $hnsw->indexdef);
    }

    public function test_migration_functions_have_a_safe_search_path(): void
    {
        $functions = [
            'cleanup_orphaned_locks',
            'trg_sync_category_path',
            'trg_assign_node_revision_version',
            'get_block_provenance',
            'trg_prevent_cyclic_block_lineage',
            'trg_auto_reconcile_knowledge_links',
            'fn_generate_entity_lock_key',
            'normalize_arabic_text',
            'move_content_node',
            'fn_content_node_before_write',
            'fn_content_node_mark_parent_non_leaf',
            'fn_content_node_refresh_parent_leaf',
            'fn_content_node_parent_id_guard',
            'fn_sync_content_node_soft_delete',
            'fn_process_pending_tree_operations_batch',
        ];

        $missing = DB::table('pg_proc as p')
            ->join('pg_namespace as n', 'n.oid', '=', 'p.pronamespace')
            ->where('n.nspname', 'public')
            ->whereIn('p.proname', $functions)
            ->where(function ($query): void {
                $query->whereNull('p.proconfig')
                    ->orWhereRaw("NOT EXISTS (SELECT 1 FROM unnest(p.proconfig) AS config WHERE config LIKE 'search_path=%')");
            })
            ->pluck('p.proname')
            ->all();

        $this->assertSame([], $missing, 'Functions without a safe search_path: '.implode(', ', $missing));
    }
}

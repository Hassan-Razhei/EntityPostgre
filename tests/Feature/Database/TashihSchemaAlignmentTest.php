<?php

namespace Tests\Feature\Database;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * حارس مواءمة مخطط EntityRev مع مرجع entity_tashih:
 * الأعمدة المضافة/المعاد تسميتها، والفهارس الجديدة، والقيود الجديدة، والإجماليات.
 */
class TashihSchemaAlignmentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        if (DB::getDriverName() !== 'pgsql') {
            $this->markTestSkipped('فحوص مواءمة مخطط Tashih متاحة على PostgreSQL فقط.');
        }
    }

    public function test_manuscripts_have_work_code_and_copy_symbol_columns(): void
    {
        $this->assertTablesMatch([
            'manuscripts' => [
                'work_code' => [
                    'type' => 'character varying',
                    'length' => 50,
                    'nullable' => true,
                    'default' => null,
                    'comment' => 'رمز المصنف',
                ],
                'copy_symbol' => [
                    'type' => 'character varying',
                    'length' => 20,
                    'nullable' => true,
                    'default' => null,
                    'comment' => 'رمز النسخة',
                ],
            ],
        ]);
    }

    public function test_audios_have_event_code_copy_symbol_and_media_columns(): void
    {
        $this->assertTablesMatch([
            'audios' => [
                'base_audio_id' => [
                    'type' => 'uuid',
                    'nullable' => true,
                    'default' => null,
                ],
                'copy_symbol' => [
                    'type' => 'character varying',
                    'length' => 20,
                    'nullable' => true,
                    'default' => null,
                    'comment' => 'رمز التسجيل',
                ],
                'event_code' => [
                    'type' => 'character varying',
                    'length' => 50,
                    'nullable' => true,
                    'default' => null,
                    'comment' => 'رمز الحدث',
                ],
                'file_last_modified_at' => [
                    'type' => 'timestamp with time zone',
                    'nullable' => true,
                    'default' => null,
                    'datetime_precision' => 6,
                ],
                'folder' => [
                    'type' => 'character varying',
                    'length' => 1000,
                    'nullable' => true,
                    'default' => null,
                ],
                'keep_priority' => [
                    'type' => 'smallint',
                    'nullable' => false,
                    'default' => '1',
                ],
            ],
        ]);
    }

    public function test_videos_have_event_code_copy_symbol_and_media_columns(): void
    {
        $this->assertTablesMatch([
            'videos' => [
                'animated_preview_path' => [
                    'type' => 'character varying',
                    'length' => 1000,
                    'nullable' => true,
                    'default' => null,
                ],
                'base_video_id' => [
                    'type' => 'uuid',
                    'nullable' => true,
                    'default' => null,
                ],
                'copy_symbol' => [
                    'type' => 'character varying',
                    'length' => 20,
                    'nullable' => true,
                    'default' => null,
                    'comment' => 'رمز التسجيل',
                ],
                'event_code' => [
                    'type' => 'character varying',
                    'length' => 50,
                    'nullable' => true,
                    'default' => null,
                    'comment' => 'رمز الحدث',
                ],
                'file_last_modified_at' => [
                    'type' => 'timestamp with time zone',
                    'nullable' => true,
                    'default' => null,
                    'datetime_precision' => 6,
                ],
                'folder' => [
                    'type' => 'character varying',
                    'length' => 1000,
                    'nullable' => true,
                    'default' => null,
                ],
                'keep_priority' => [
                    'type' => 'smallint',
                    'nullable' => false,
                    'default' => '1',
                ],
            ],
        ]);
    }

    public function test_series_collections_topics_and_categories_have_taxonomy_columns(): void
    {
        $this->assertTablesMatch([
            'series' => [
                'canonical_urn' => [
                    'type' => 'character varying',
                    'length' => 255,
                    'nullable' => true,
                    'default' => null,
                ],
                'created_by' => [
                    'type' => 'uuid',
                    'nullable' => true,
                    'default' => null,
                ],
                'kind' => [
                    'type' => 'character varying',
                    'length' => 50,
                    'nullable' => true,
                    'default' => null,
                ],
                'metadata' => [
                    'type' => 'jsonb',
                    'nullable' => false,
                    'default' => "'{}'::jsonb",
                ],
                'parent_id' => [
                    'type' => 'uuid',
                    'nullable' => true,
                    'default' => null,
                ],
            ],
            'collections' => [
                'canonical_urn' => [
                    'type' => 'character varying',
                    'length' => 255,
                    'nullable' => true,
                    'default' => null,
                ],
                'cover_path' => [
                    'type' => 'character varying',
                    'length' => 1000,
                    'nullable' => true,
                    'default' => null,
                ],
                'created_by' => [
                    'type' => 'uuid',
                    'nullable' => true,
                    'default' => null,
                ],
                'metadata' => [
                    'type' => 'jsonb',
                    'nullable' => false,
                    'default' => "'{}'::jsonb",
                ],
                'parent_id' => [
                    'type' => 'uuid',
                    'nullable' => true,
                    'default' => null,
                ],
            ],
            'topics' => [
                'canonical_urn' => [
                    'type' => 'character varying',
                    'length' => 255,
                    'nullable' => true,
                    'default' => null,
                ],
                'created_by' => [
                    'type' => 'uuid',
                    'nullable' => true,
                    'default' => null,
                ],
                'metadata' => [
                    'type' => 'jsonb',
                    'nullable' => false,
                    'default' => "'{}'::jsonb",
                ],
            ],
            'categories' => [
                'canonical_urn' => [
                    'type' => 'character varying',
                    'length' => 255,
                    'nullable' => true,
                    'default' => null,
                ],
                'created_by' => [
                    'type' => 'uuid',
                    'nullable' => true,
                    'default' => null,
                ],
                'is_active' => [
                    'type' => 'boolean',
                    'nullable' => false,
                    'default' => 'true',
                ],
                'metadata' => [
                    'type' => 'jsonb',
                    'nullable' => false,
                    'default' => "'{}'::jsonb",
                ],
            ],
        ]);
    }

    public function test_shelves_versions_and_publishers_have_library_columns(): void
    {
        $this->assertTablesMatch([
            'shelves' => [
                'capacity' => [
                    'type' => 'integer',
                    'nullable' => true,
                    'default' => null,
                ],
                'created_by' => [
                    'type' => 'uuid',
                    'nullable' => true,
                    'default' => null,
                ],
                'deleted_at' => [
                    'type' => 'timestamp with time zone',
                    'nullable' => true,
                    'default' => null,
                    'datetime_precision' => 6,
                ],
                'metadata' => [
                    'type' => 'jsonb',
                    'nullable' => false,
                    'default' => "'{}'::jsonb",
                ],
            ],
            'versions' => [
                'barcode' => [
                    'type' => 'character varying',
                    'length' => 100,
                    'nullable' => true,
                    'default' => null,
                ],
                'call_number' => [
                    'type' => 'character varying',
                    'length' => 100,
                    'nullable' => true,
                    'default' => null,
                ],
                'copies_count' => [
                    'type' => 'integer',
                    'nullable' => false,
                    'default' => '1',
                ],
                'created_by' => [
                    'type' => 'uuid',
                    'nullable' => true,
                    'default' => null,
                ],
                'edition_type' => [
                    'type' => 'character varying',
                    'length' => 50,
                    'nullable' => false,
                    'default' => "'critical'::character varying",
                ],
                'notes' => [
                    'type' => 'text',
                    'nullable' => true,
                    'default' => null,
                ],
                'publication_place' => [
                    'type' => 'character varying',
                    'length' => 255,
                    'nullable' => true,
                    'default' => null,
                ],
            ],
            'publishers' => [
                'address' => [
                    'type' => 'text',
                    'nullable' => true,
                    'default' => null,
                ],
                'created_by' => [
                    'type' => 'uuid',
                    'nullable' => true,
                    'default' => null,
                ],
                'email' => [
                    'type' => 'character varying',
                    'length' => 255,
                    'nullable' => true,
                    'default' => null,
                ],
                'phone' => [
                    'type' => 'character varying',
                    'length' => 50,
                    'nullable' => true,
                    'default' => null,
                ],
            ],
        ]);
    }

    public function test_authors_bookers_and_contributor_tables_have_reference_columns(): void
    {
        $this->assertTablesMatch([
            'authors' => [
                'created_by' => [
                    'type' => 'uuid',
                    'nullable' => true,
                    'default' => null,
                ],
                'is_classical' => [
                    'type' => 'boolean',
                    'nullable' => false,
                    'default' => 'true',
                ],
                'views_count' => [
                    'type' => 'integer',
                    'nullable' => false,
                    'default' => '0',
                ],
            ],
            'authorables' => [
                'order_index' => [
                    'type' => 'integer',
                    'nullable' => false,
                    'default' => '0',
                ],
            ],
            'bookers' => [
                'city' => [
                    'type' => 'character varying',
                    'length' => 100,
                    'nullable' => true,
                    'default' => null,
                ],
                'created_by' => [
                    'type' => 'uuid',
                    'nullable' => true,
                    'default' => null,
                ],
                'era' => [
                    'type' => 'character varying',
                    'length' => 100,
                    'nullable' => true,
                    'default' => null,
                ],
            ],
            'bookables' => [
                'notes' => [
                    'type' => 'text',
                    'nullable' => true,
                    'default' => null,
                ],
            ],
            'collectables' => [
                'notes' => [
                    'type' => 'text',
                    'nullable' => true,
                    'default' => null,
                ],
            ],
            'categorizables' => [
                'is_primary' => [
                    'type' => 'boolean',
                    'nullable' => false,
                    'default' => 'false',
                ],
            ],
            'book_topic' => [
                'created_at' => [
                    'type' => 'timestamp with time zone',
                    'nullable' => false,
                    'default' => 'now()',
                    'datetime_precision' => 6,
                ],
            ],
        ]);
    }

    public function test_content_tables_have_reference_columns(): void
    {
        $this->assertTablesMatch([
            'comments' => [
                'likes_count' => [
                    'type' => 'integer',
                    'nullable' => false,
                    'default' => '0',
                ],
                'metadata' => [
                    'type' => 'jsonb',
                    'nullable' => false,
                    'default' => "'{}'::jsonb",
                ],
            ],
            'content_nodes' => [
                'confidence_score' => [
                    'type' => 'numeric',
                    'numeric_precision' => 3,
                    'numeric_scale' => 2,
                    'nullable' => true,
                    'default' => null,
                ],
            ],
            'knowledge_links' => [
                'anchor_text' => [
                    'type' => 'character varying',
                    'length' => 500,
                    'nullable' => true,
                    'default' => null,
                ],
                'notes' => [
                    'type' => 'text',
                    'nullable' => true,
                    'default' => null,
                ],
                'status' => [
                    'type' => 'character varying',
                    'length' => 30,
                    'nullable' => false,
                    'default' => "'active'::character varying",
                ],
                'updated_at' => [
                    'type' => 'timestamp with time zone',
                    'nullable' => false,
                    'default' => 'now()',
                    'datetime_precision' => 6,
                ],
            ],
            'languages' => [
                'name_en' => [
                    'type' => 'character varying',
                    'length' => 100,
                    'nullable' => true,
                    'default' => null,
                ],
                'updated_at' => [
                    'type' => 'timestamp with time zone',
                    'nullable' => false,
                    'default' => 'now()',
                    'datetime_precision' => 6,
                ],
            ],
            'matn_nodes' => [
                'created_by' => [
                    'type' => 'uuid',
                    'nullable' => true,
                    'default' => null,
                ],
                'updated_by' => [
                    'type' => 'uuid',
                    'nullable' => true,
                    'default' => null,
                ],
            ],
            'node_redirects' => [
                'metadata' => [
                    'type' => 'jsonb',
                    'nullable' => false,
                    'default' => "'{}'::jsonb",
                ],
            ],
            'node_revisions' => [
                'change_type' => [
                    'type' => 'character varying',
                    'length' => 50,
                    'nullable' => false,
                    'default' => "'edit'::character varying",
                ],
                'is_approved' => [
                    'type' => 'boolean',
                    'nullable' => false,
                    'default' => 'true',
                ],
                'is_minor' => [
                    'type' => 'boolean',
                    'nullable' => false,
                    'default' => 'false',
                ],
                'patch_diff' => [
                    'type' => 'jsonb',
                    'nullable' => true,
                    'default' => null,
                ],
            ],
            'notes' => [
                'metadata' => [
                    'type' => 'jsonb',
                    'nullable' => false,
                    'default' => "'{}'::jsonb",
                ],
                'title' => [
                    'type' => 'character varying',
                    'length' => 500,
                    'nullable' => true,
                    'default' => null,
                ],
            ],
            'pending_tree_operations' => [
                'created_by' => [
                    'type' => 'uuid',
                    'nullable' => true,
                    'default' => null,
                ],
                'payload' => [
                    'type' => 'jsonb',
                    'nullable' => true,
                    'default' => null,
                ],
            ],
            'reading_positions' => [
                'device_info' => [
                    'type' => 'character varying',
                    'length' => 255,
                    'nullable' => true,
                    'default' => null,
                ],
                'folio_number' => [
                    'type' => 'integer',
                    'nullable' => true,
                    'default' => null,
                ],
                'folio_side' => [
                    'type' => 'character varying',
                    'length' => 2,
                    'nullable' => true,
                    'default' => null,
                ],
                'playback_position_ms' => [
                    'type' => 'bigint',
                    'nullable' => true,
                    'default' => null,
                ],
            ],
            'seriables' => [
                'created_at' => [
                    'type' => 'timestamp with time zone',
                    'nullable' => false,
                    'default' => 'now()',
                    'datetime_precision' => 6,
                ],
            ],
            'tags' => [
                'created_by' => [
                    'type' => 'uuid',
                    'nullable' => true,
                    'default' => null,
                ],
                'metadata' => [
                    'type' => 'jsonb',
                    'nullable' => false,
                    'default' => "'{}'::jsonb",
                ],
            ],
            'users' => [
                'deleted_at' => [
                    'type' => 'timestamp with time zone',
                    'nullable' => true,
                    'default' => null,
                    'datetime_precision' => 6,
                ],
            ],
        ]);
    }

    public function test_seriables_position_is_nullable_without_default(): void
    {
        $column = DB::table('information_schema.columns')
            ->where('table_schema', 'public')
            ->where('table_name', 'seriables')
            ->where('column_name', 'position')
            ->first();

        $this->assertNotNull($column, 'seriables.position: missing column.');

        $this->assertSame('integer', $column->data_type, 'seriables.position: expected integer type.');
        $this->assertSame('YES', $column->is_nullable, 'seriables.position: expected nullable YES.');
        $this->assertNull($column->column_default, 'seriables.position: expected no default value.');
    }

    public function test_code_column_is_absent_from_manuscripts_audios_and_videos(): void
    {
        $tablesWithCode = DB::table('information_schema.columns')
            ->where('table_schema', 'public')
            ->whereIn('table_name', ['manuscripts', 'audios', 'videos'])
            ->where('column_name', 'code')
            ->orderBy('table_name')
            ->pluck('table_name')
            ->all();

        $this->assertSame(
            [],
            $tablesWithCode,
            'Legacy code column must be removed from: '.implode(', ', $tablesWithCode),
        );
    }

    public function test_new_indexes_from_reference_exist(): void
    {
        $expectedIndexes = [
            'idx_audios_base_audio_id' => 'CREATE INDEX idx_audios_base_audio_id ON public.audios USING btree (base_audio_id)',
            'idx_audios_keep_priority' => 'CREATE INDEX idx_audios_keep_priority ON public.audios USING btree (keep_priority)',
            'uq_audios_event_copy_symbol' => 'CREATE UNIQUE INDEX uq_audios_event_copy_symbol ON public.audios USING btree (event_code, copy_symbol)',
            'categories_canonical_urn_key' => 'CREATE UNIQUE INDEX categories_canonical_urn_key ON public.categories USING btree (canonical_urn)',
            'idx_categories_metadata_gin' => 'CREATE INDEX idx_categories_metadata_gin ON public.categories USING gin (metadata)',
            'collections_canonical_urn_key' => 'CREATE UNIQUE INDEX collections_canonical_urn_key ON public.collections USING btree (canonical_urn)',
            'idx_collections_created_by' => 'CREATE INDEX idx_collections_created_by ON public.collections USING btree (created_by)',
            'idx_collections_metadata_gin' => 'CREATE INDEX idx_collections_metadata_gin ON public.collections USING gin (metadata)',
            'idx_collections_parent_id' => 'CREATE INDEX idx_collections_parent_id ON public.collections USING btree (parent_id)',
            'uq_manuscripts_work_copy_symbol' => 'CREATE UNIQUE INDEX uq_manuscripts_work_copy_symbol ON public.manuscripts USING btree (work_code, copy_symbol)',
            'idx_series_metadata_gin' => 'CREATE INDEX idx_series_metadata_gin ON public.series USING gin (metadata)',
            'idx_series_parent' => 'CREATE INDEX idx_series_parent ON public.series USING btree (parent_id)',
            'series_canonical_urn_key' => 'CREATE UNIQUE INDEX series_canonical_urn_key ON public.series USING btree (canonical_urn)',
            'idx_shelves_metadata_gin' => 'CREATE INDEX idx_shelves_metadata_gin ON public.shelves USING gin (metadata)',
            'idx_tags_metadata_gin' => 'CREATE INDEX idx_tags_metadata_gin ON public.tags USING gin (metadata)',
            'idx_topics_metadata_gin' => 'CREATE INDEX idx_topics_metadata_gin ON public.topics USING gin (metadata)',
            'topics_canonical_urn_key' => 'CREATE UNIQUE INDEX topics_canonical_urn_key ON public.topics USING btree (canonical_urn)',
            'versions_barcode_key' => 'CREATE UNIQUE INDEX versions_barcode_key ON public.versions USING btree (barcode)',
            'idx_videos_base_video_id' => 'CREATE INDEX idx_videos_base_video_id ON public.videos USING btree (base_video_id)',
            'idx_videos_keep_priority' => 'CREATE INDEX idx_videos_keep_priority ON public.videos USING btree (keep_priority)',
            'uq_videos_event_copy_symbol' => 'CREATE UNIQUE INDEX uq_videos_event_copy_symbol ON public.videos USING btree (event_code, copy_symbol)',
        ];

        $actualIndexes = DB::table('pg_indexes')
            ->where('schemaname', 'public')
            ->whereIn('indexname', array_keys($expectedIndexes))
            ->pluck('indexdef', 'indexname')
            ->all();

        $issues = [];
        $missing = array_values(array_diff(array_keys($expectedIndexes), array_keys($actualIndexes)));

        if ($missing !== []) {
            $issues[] = 'Missing indexes ['.implode(', ', $missing).']';
        }

        foreach ($expectedIndexes as $name => $definition) {
            if (! array_key_exists($name, $actualIndexes)) {
                continue;
            }

            if ($actualIndexes[$name] !== $definition) {
                $issues[] = "{$name}: expected [{$definition}], got [{$actualIndexes[$name]}]";
            }
        }

        $this->assertSame([], $issues, "Index differences:\n- ".implode("\n- ", $issues));
    }

    public function test_new_constraints_from_reference_exist(): void
    {
        $expectedConstraints = [
            'audios_base_audio_id_fkey' => [
                'table' => 'audios',
                'type' => 'f',
                'definition' => 'FOREIGN KEY (base_audio_id) REFERENCES audios(id) ON DELETE SET NULL',
            ],
            'authors_created_by_fkey' => [
                'table' => 'authors',
                'type' => 'f',
                'definition' => 'FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL',
            ],
            'bookers_created_by_fkey' => [
                'table' => 'bookers',
                'type' => 'f',
                'definition' => 'FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL',
            ],
            'categories_canonical_urn_key' => [
                'table' => 'categories',
                'type' => 'u',
                'definition' => 'UNIQUE (canonical_urn)',
            ],
            'categories_created_by_fkey' => [
                'table' => 'categories',
                'type' => 'f',
                'definition' => 'FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL',
            ],
            'collections_canonical_urn_key' => [
                'table' => 'collections',
                'type' => 'u',
                'definition' => 'UNIQUE (canonical_urn)',
            ],
            'collections_created_by_fkey' => [
                'table' => 'collections',
                'type' => 'f',
                'definition' => 'FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL',
            ],
            'collections_parent_id_fkey' => [
                'table' => 'collections',
                'type' => 'f',
                'definition' => 'FOREIGN KEY (parent_id) REFERENCES collections(id) ON DELETE SET NULL',
            ],
            'matn_nodes_created_by_fkey' => [
                'table' => 'matn_nodes',
                'type' => 'f',
                'definition' => 'FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL',
            ],
            'matn_nodes_updated_by_fkey' => [
                'table' => 'matn_nodes',
                'type' => 'f',
                'definition' => 'FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE SET NULL',
            ],
            'pending_tree_operations_created_by_fkey' => [
                'table' => 'pending_tree_operations',
                'type' => 'f',
                'definition' => 'FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL',
            ],
            'publishers_created_by_fkey' => [
                'table' => 'publishers',
                'type' => 'f',
                'definition' => 'FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL',
            ],
            'series_canonical_urn_key' => [
                'table' => 'series',
                'type' => 'u',
                'definition' => 'UNIQUE (canonical_urn)',
            ],
            'series_created_by_fkey' => [
                'table' => 'series',
                'type' => 'f',
                'definition' => 'FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL',
            ],
            'series_no_self_parent' => [
                'table' => 'series',
                'type' => 'c',
                'definition' => 'CHECK (((parent_id IS NULL) OR (parent_id <> id)))',
            ],
            'series_parent_id_foreign' => [
                'table' => 'series',
                'type' => 'f',
                'definition' => 'FOREIGN KEY (parent_id) REFERENCES series(id) ON DELETE CASCADE',
            ],
            'shelves_created_by_fkey' => [
                'table' => 'shelves',
                'type' => 'f',
                'definition' => 'FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL',
            ],
            'tags_created_by_fkey' => [
                'table' => 'tags',
                'type' => 'f',
                'definition' => 'FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL',
            ],
            'topics_canonical_urn_key' => [
                'table' => 'topics',
                'type' => 'u',
                'definition' => 'UNIQUE (canonical_urn)',
            ],
            'topics_created_by_fkey' => [
                'table' => 'topics',
                'type' => 'f',
                'definition' => 'FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL',
            ],
            'versions_barcode_key' => [
                'table' => 'versions',
                'type' => 'u',
                'definition' => 'UNIQUE (barcode)',
            ],
            'versions_created_by_fkey' => [
                'table' => 'versions',
                'type' => 'f',
                'definition' => 'FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL',
            ],
            'videos_base_video_id_fkey' => [
                'table' => 'videos',
                'type' => 'f',
                'definition' => 'FOREIGN KEY (base_video_id) REFERENCES videos(id) ON DELETE SET NULL',
            ],
        ];

        $actualConstraints = DB::table('pg_constraint as c')
            ->join('pg_class as rel', 'rel.oid', '=', 'c.conrelid')
            ->join('pg_namespace as n', 'n.oid', '=', 'rel.relnamespace')
            ->where('n.nspname', 'public')
            ->whereIn('c.conname', array_keys($expectedConstraints))
            ->select('c.conname', 'c.contype', 'rel.relname as table_name')
            ->selectRaw('pg_get_constraintdef(c.oid) as definition')
            ->get()
            ->keyBy('conname');

        $issues = [];
        $missing = array_values(array_diff(array_keys($expectedConstraints), $actualConstraints->keys()->all()));

        if ($missing !== []) {
            $issues[] = 'Missing constraints ['.implode(', ', $missing).']';
        }

        foreach ($expectedConstraints as $name => $expected) {
            $actual = $actualConstraints->get($name);

            if ($actual === null) {
                continue;
            }

            if ($actual->table_name !== $expected['table']) {
                $issues[] = "{$name}: expected table {$expected['table']}, got {$actual->table_name}";
            }

            if ($actual->contype !== $expected['type']) {
                $issues[] = "{$name}: expected contype {$expected['type']}, got {$actual->contype}";
            }

            if ($actual->definition !== $expected['definition']) {
                $issues[] = "{$name}: expected [{$expected['definition']}], got [{$actual->definition}]";
            }
        }

        $this->assertSame([], $issues, "Constraint differences:\n- ".implode("\n- ", $issues));
    }

    public function test_schema_has_52_public_tables(): void
    {
        $actual = DB::table('information_schema.tables')
            ->where('table_schema', 'public')
            ->where('table_type', 'BASE TABLE')
            ->count();

        $this->assertSame(52, $actual, "Expected 52 public tables, got {$actual}.");
    }

    public function test_schema_has_793_public_columns(): void
    {
        $actual = DB::table('information_schema.columns')
            ->where('table_schema', 'public')
            ->count();

        $this->assertSame(793, $actual, "Expected 793 public columns, got {$actual}.");
    }

    public function test_schema_has_274_public_indexes(): void
    {
        $actual = DB::table('pg_indexes')
            ->where('schemaname', 'public')
            ->count();

        $this->assertSame(274, $actual, "Expected 274 public indexes, got {$actual}.");
    }

    public function test_schema_has_219_public_constraints(): void
    {
        $actual = DB::table('pg_constraint as c')
            ->join('pg_namespace as n', 'n.oid', '=', 'c.connamespace')
            ->where('n.nspname', 'public')
            ->count();

        $this->assertSame(219, $actual, "Expected 219 public constraints, got {$actual}.");
    }

    /**
     * @param  array<string, array<string, array{type: string, length?: int|null, nullable: bool, default: string|null, comment?: string|null, numeric_precision?: int|null, numeric_scale?: int|null, datetime_precision?: int|null}>>  $tables
     */
    private function assertTablesMatch(array $tables): void
    {
        $issues = [];

        foreach ($tables as $table => $expectedColumns) {
            $issues = array_merge($issues, $this->columnIssues($table, $expectedColumns));
        }

        $this->assertSame([], $issues, "Schema column differences:\n- ".implode("\n- ", $issues));
    }

    /**
     * @param  array<string, array{type: string, length?: int|null, nullable: bool, default: string|null, comment?: string|null, numeric_precision?: int|null, numeric_scale?: int|null, datetime_precision?: int|null}>  $expectedColumns
     * @return list<string>
     */
    private function columnIssues(string $table, array $expectedColumns): array
    {
        $actualColumns = DB::table('information_schema.columns')
            ->where('table_schema', 'public')
            ->where('table_name', $table)
            ->get()
            ->keyBy('column_name');

        $comments = $this->columnComments($table);
        $issues = [];
        $missing = [];

        foreach ($expectedColumns as $column => $spec) {
            $actual = $actualColumns->get($column);

            if ($actual === null) {
                $missing[] = $column;

                continue;
            }

            if ($actual->data_type !== $spec['type']) {
                $issues[] = "{$table}.{$column}: expected type {$spec['type']}, got {$actual->data_type}";
            }

            $expectedLength = $spec['length'] ?? null;
            $actualLength = $actual->character_maximum_length !== null
                ? (int) $actual->character_maximum_length
                : null;

            if ($actualLength !== $expectedLength) {
                $issues[] = "{$table}.{$column}: expected length {$this->describe($expectedLength)}, got {$this->describe($actualLength)}";
            }

            $actualNullable = $actual->is_nullable === 'YES';

            if ($actualNullable !== $spec['nullable']) {
                $issues[] = sprintf(
                    '%s.%s: expected nullable %s, got %s',
                    $table,
                    $column,
                    $spec['nullable'] ? 'YES' : 'NO',
                    $actualNullable ? 'YES' : 'NO',
                );
            }

            if ($actual->column_default !== $spec['default']) {
                $issues[] = sprintf(
                    '%s.%s: expected default %s, got %s',
                    $table,
                    $column,
                    $this->describe($spec['default']),
                    $this->describe($actual->column_default),
                );
            }

            foreach (['numeric_precision', 'numeric_scale', 'datetime_precision'] as $property) {
                if (! array_key_exists($property, $spec)) {
                    continue;
                }

                $actualValue = $actual->{$property} !== null ? (int) $actual->{$property} : null;
                $expectedValue = $spec[$property];

                if ($actualValue !== $expectedValue) {
                    $label = str_replace('_', ' ', $property);
                    $issues[] = sprintf(
                        '%s.%s: expected %s %s, got %s',
                        $table,
                        $column,
                        $label,
                        $this->describe($expectedValue),
                        $this->describe($actualValue),
                    );
                }
            }

            $expectedComment = $spec['comment'] ?? null;
            $actualComment = $comments[$column] ?? null;

            if ($expectedComment === null) {
                if ($actualComment !== null && $actualComment !== '') {
                    $issues[] = "{$table}.{$column}: expected empty comment, got {$this->describe($actualComment)}";
                }
            } elseif ($actualComment !== $expectedComment) {
                $issues[] = "{$table}.{$column}: expected comment {$this->describe($expectedComment)}, got {$this->describe($actualComment)}";
            }
        }

        if ($missing !== []) {
            array_unshift($issues, "{$table}: missing columns [".implode(', ', $missing).']');
        }

        return $issues;
    }

    /**
     * @return array<string, string|null>
     */
    private function columnComments(string $table): array
    {
        return DB::table('pg_attribute as a')
            ->join('pg_class as c', 'c.oid', '=', 'a.attrelid')
            ->join('pg_namespace as n', 'n.oid', '=', 'c.relnamespace')
            ->where('n.nspname', 'public')
            ->where('c.relname', $table)
            ->where('a.attnum', '>', 0)
            ->whereRaw('NOT a.attisdropped')
            ->select('a.attname')
            ->selectRaw('col_description(a.attrelid, a.attnum) as comment')
            ->pluck('comment', 'attname')
            ->all();
    }

    private function describe(mixed $value): string
    {
        if ($value === null) {
            return 'NULL';
        }

        return "'".(string) $value."'";
    }
}

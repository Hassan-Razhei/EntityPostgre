<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // امتداد vector يُنشأ في 0001_01_01_000003_create_postgres_extensions.php.

        Schema::create('content_chunks', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('content_node_id')->constrained('content_nodes')->cascadeOnDelete();
            $table->uuidMorphs('entity');
            $table->unsignedInteger('chunk_index');
            $table->text('hierarchy_path')->nullable();
            $table->text('content');
            $table->text('normalized_content');
            $table->tsvector('search_vector')->nullable();
            $table->vector('embedding', 1536)->nullable();
            $table->unsignedInteger('estimated_tokens')->default(0);
            $table->string('embedding_model', 100)->nullable();
            $table->string('content_hash', 64)->index();
            $table->jsonb('metadata')->nullable();
            $table->timestampsTz(6);

            $table->unique(['content_node_id', 'chunk_index'], 'content_chunks_node_chunk_unique');
            $table->index('search_vector', 'content_chunks_search_vector_gin', 'gin');
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('CREATE INDEX IF NOT EXISTS content_chunks_embedding_hnsw_idx ON content_chunks USING hnsw (embedding vector_cosine_ops)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('content_chunks');
    }
};

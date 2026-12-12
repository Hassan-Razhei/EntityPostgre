<?php

declare(strict_types=1);

namespace App\Ai\Adapters;

use EntityAi\Contracts\ChunkStore;
use EntityAi\Rag\DocumentChunk;
use EntityAi\Rag\SearchHit;
use EntityAi\Support\Text\ArabicTextNormalizer;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Chunk persistence for EntityPostgre's existing content_chunks table.
 * Document identities are ContentNode UUIDs, exposed to the package as
 * opaque document IDs.
 */
class LegacyChunkStore implements ChunkStore
{
    protected const FILTER_COLUMNS = ['document_id', 'content_node_id', 'entity_type', 'entity_id'];

    public function upsertMany(iterable $chunks): int
    {
        $groups = [];

        foreach ($chunks as $chunk) {
            $groups[$chunk->documentId][] = $chunk;
        }

        $count = 0;

        foreach ($groups as $documentId => $documentChunks) {
            $this->deleteDocument($documentId);

            $rows = [];
            foreach ($documentChunks as $chunk) {
                $metadata = $chunk->metadata;
                $rows[] = [
                    'id' => $chunk->id !== '' ? $chunk->id : (string) Str::uuid7(),
                    'content_node_id' => $documentId,
                    'entity_type' => $chunk->entityType,
                    'entity_id' => $chunk->entityId,
                    'chunk_index' => $chunk->position,
                    'hierarchy_path' => $metadata['hierarchy_path'] ?? null,
                    'content' => $chunk->content,
                    'normalized_content' => $metadata['normalized_content'] ?? $chunk->content,
                    'embedding' => $chunk->embedding === [] ? null : $this->vectorLiteral($chunk->embedding),
                    'estimated_tokens' => (int) ($metadata['estimated_tokens'] ?? 0),
                    'embedding_model' => $metadata['embedding_model'] ?? null,
                    'content_hash' => $metadata['document_hash'] ?? hash('sha256', $chunk->content),
                    'metadata' => json_encode($metadata, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }

            if ($rows !== []) {
                DB::table($this->table())->insert($rows);
                $count += count($rows);

                if ($this->isPgsql()) {
                    DB::statement(
                        "UPDATE {$this->table()} SET search_vector = to_tsvector('simple', normalized_content) WHERE content_node_id = ?",
                        [$documentId],
                    );
                }
            }
        }

        return $count;
    }

    public function deleteDocument(string $documentId): void
    {
        DB::table($this->table())->where('content_node_id', $documentId)->delete();
    }

    public function deleteEntity(string $entityType, string $entityId): void
    {
        DB::table($this->table())
            ->where('entity_type', $entityType)
            ->where('entity_id', $entityId)
            ->delete();
    }

    public function find(string $id): ?DocumentChunk
    {
        $row = DB::table($this->table())->where('id', $id)->first();

        return $row ? $this->toChunk($row) : null;
    }

    public function documentHashExists(string $documentId, string $hash): bool
    {
        return DB::table($this->table())
            ->where('content_node_id', $documentId)
            ->where('content_hash', $hash)
            ->exists();
    }

    public function searchByVector(array $embedding, int $limit = 10, array $filters = []): array
    {
        if ($embedding === []) {
            return [];
        }

        $query = $this->filteredQuery($filters)->whereNotNull('embedding');
        $minSimilarity = isset($filters['min_similarity'])
            ? (float) $filters['min_similarity']
            : (float) config('entity-ai.rag.min_similarity', 0.45);
        $vector = $this->vectorLiteral($embedding);

        if ($this->isPgsql()) {
            $rows = $query
                ->select($this->columns())
                ->selectRaw('1 - (embedding <=> ?::vector) as score', [$vector])
                ->whereRaw('1 - (embedding <=> ?::vector) >= ?', [$vector, $minSimilarity])
                ->orderByRaw('embedding <=> ?::vector asc', [$vector])
                ->limit($limit)
                ->get();

            return $rows->map(fn ($row) => new SearchHit(
                $this->toChunk($row),
                round((float) $row->score, 6),
                'vector',
            ))->all();
        }

        $scored = [];
        foreach ($query->select($this->columns())->get() as $row) {
            $stored = json_decode((string) $row->embedding, true);
            if (! is_array($stored)) {
                continue;
            }

            $score = $this->cosineSimilarity($embedding, array_values($stored));
            if ($score >= $minSimilarity) {
                $scored[] = ['row' => $row, 'score' => $score];
            }
        }

        usort($scored, fn ($a, $b) => $b['score'] <=> $a['score']);

        return array_map(
            fn (array $entry) => new SearchHit($this->toChunk($entry['row']), $entry['score'], 'vector'),
            array_slice($scored, 0, $limit),
        );
    }

    public function searchLexical(string $query, int $limit = 10, array $filters = []): array
    {
        $normalized = (new ArabicTextNormalizer)->normalizeForSearch($query);
        $terms = preg_split('/\s+/u', trim($normalized), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        if ($terms === []) {
            return [];
        }

        $builder = $this->filteredQuery($filters)->select($this->columns());

        if ($this->isPgsql()) {
            $tsQuery = $this->buildOrTsQuery($normalized);

            if ($tsQuery === null) {
                return [];
            }

            $rows = $builder
                ->where(function ($q) use ($tsQuery, $normalized) {
                    $q->whereRaw("search_vector @@ to_tsquery('simple', ?)", [$tsQuery])
                        ->orWhere('normalized_content', 'ilike', "%{$normalized}%");
                })
                ->selectRaw("ts_rank_cd(COALESCE(search_vector, ''::tsvector), to_tsquery('simple', ?)) as score", [$tsQuery])
                ->orderByDesc('score')
                ->limit($limit)
                ->get();

            return $rows->map(fn ($row, $index) => new SearchHit(
                $this->toChunk($row),
                isset($row->score) ? round((float) $row->score, 6) : 1.0 / (60 + $index + 1),
                'lexical',
            ))->all();
        }

        $rows = $builder
            ->where(function ($q) use ($terms) {
                foreach (array_slice($terms, 0, 8) as $term) {
                    $q->orWhere('normalized_content', 'like', "%{$term}%");
                }
            })
            ->limit($limit)
            ->get();

        return $rows->map(fn ($row, $index) => new SearchHit(
            $this->toChunk($row),
            1.0 / (60 + $index + 1),
            'lexical',
        ))->all();
    }

    /** @return list<string> */
    protected function columns(): array
    {
        return [
            'id', 'content_node_id', 'entity_type', 'entity_id', 'chunk_index', 'hierarchy_path',
            'content', 'normalized_content', 'embedding', 'estimated_tokens', 'embedding_model', 'metadata',
        ];
    }

    /** @param  array<string, mixed>  $filters */
    protected function filteredQuery(array $filters): Builder
    {
        $query = DB::table($this->table());

        foreach ($filters as $column => $value) {
            if (! in_array($column, self::FILTER_COLUMNS, true) || $value === null) {
                continue;
            }

            $query->where(
                $column === 'document_id' ? 'content_node_id' : $column,
                $value,
            );
        }

        return $query;
    }

    protected function toChunk(object $row): DocumentChunk
    {
        $metadata = json_decode((string) ($row->metadata ?? '{}'), true);
        $embedding = json_decode((string) ($row->embedding ?? '[]'), true);
        $metadata = is_array($metadata) ? $metadata : [];

        return new DocumentChunk(
            id: (string) $row->id,
            documentId: (string) $row->content_node_id,
            content: (string) $row->content,
            position: (int) $row->chunk_index,
            embedding: is_array($embedding) ? array_values($embedding) : [],
            metadata: $metadata,
            entityType: $row->entity_type === null ? null : (string) $row->entity_type,
            entityId: $row->entity_id === null ? null : (string) $row->entity_id,
            title: isset($metadata['node_title']) ? (string) $metadata['node_title'] : null,
        );
    }

    protected function buildOrTsQuery(string $normalizedQuery): ?string
    {
        $clean = preg_replace('/[^\p{Arabic}\p{L}\p{N}\s]+/u', ' ', $normalizedQuery) ?? '';
        $tokens = preg_split('/\s+/u', trim($clean), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $stopWords = (array) config('entity-ai.rag.stop_words', []);
        $terms = [];

        foreach ($tokens as $token) {
            if (mb_strlen($token, 'UTF-8') < 2 || in_array($token, $stopWords, true)) {
                continue;
            }

            $terms[] = $token.':*';

            if (str_starts_with($token, 'و') && mb_strlen($token, 'UTF-8') >= 4) {
                $withoutWaw = mb_substr($token, 1, null, 'UTF-8');
                if (! in_array($withoutWaw, $stopWords, true)) {
                    $terms[] = $withoutWaw.':*';
                }
            }
        }

        $terms = array_slice(array_values(array_unique($terms)), 0, 12);

        return $terms === [] ? null : implode(' | ', $terms);
    }

    /** @param  list<float>  $embedding */
    protected function vectorLiteral(array $embedding): string
    {
        return '['.implode(',', array_map(fn ($value) => (string) (float) $value, $embedding)).']';
    }

    /** @param  list<float>  $a  @param  list<float>  $b */
    protected function cosineSimilarity(array $a, array $b): float
    {
        $dot = 0.0;
        $normA = 0.0;
        $normB = 0.0;

        foreach ($a as $i => $value) {
            $other = $b[$i] ?? 0.0;
            $dot += $value * $other;
            $normA += $value ** 2;
            $normB += $other ** 2;
        }

        if ($normA === 0.0 || $normB === 0.0) {
            return 0.0;
        }

        return $dot / (sqrt($normA) * sqrt($normB));
    }

    protected function table(): string
    {
        return (string) config('entity-ai.tables.chunks', 'content_chunks');
    }

    protected function isPgsql(): bool
    {
        return DB::getDriverName() === 'pgsql';
    }
}

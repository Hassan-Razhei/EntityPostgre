<?php

namespace App\Services\Ai\Rag;

use App\Models\ContentChunk;
use App\Models\User;
use App\Services\Ai\Text\ArabicTextNormalizer;
use App\Services\AiAccessService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Laravel\Ai\Embeddings;

class HybridRagSearchService
{
    protected const RRF_K = 60;

    public function __construct(
        protected AiAccessService $access = new AiAccessService(),
        protected ArabicTextNormalizer $normalizer = new ArabicTextNormalizer(),
    ) {}

    public function dimensions(): int
    {
        return (int) env('AI_EMBEDDINGS_DIMENSIONS', ArchiveIndexingService::DEFAULT_DIMENSIONS);
    }

    public function search(
        string $query,
        ?User $user = null,
        ?Model $scopeEntity = null,
        int $limit = 6,
        float $minSimilarity = 0.45,
    ): Collection {
        $limit = max(1, min($limit, 20));
        $cleanQuery = $this->normalizer->cleanForDisplayOrEmbedding($query);
        $normalizedQuery = $this->normalizer->normalizeForSearch($query);

        if ($cleanQuery === '' || ! $this->access->isActiveActor($user)) {
            return collect();
        }

        if ($scopeEntity !== null && ! $this->access->canViewEntity($user, $scopeEntity)) {
            return collect();
        }

        /** @var Builder<ContentChunk> $baseQuery */
        $baseQuery = ContentChunk::query()
            ->whereHas('node', fn (Builder $q) => $this->access->scopeVisibleNodes($q, $user))
            ->select([
                'id',
                'content_node_id',
                'entity_type',
                'entity_id',
                'chunk_index',
                'hierarchy_path',
                'content',
                'normalized_content',
                'estimated_tokens',
                'metadata',
            ]);

        if ($scopeEntity !== null) {
            $baseQuery->where('entity_type', $scopeEntity->getMorphClass())
                ->where('entity_id', $scopeEntity->getKey());
        }

        $candidateLimit = $limit * 3;

        $queryVector = Embeddings::for([$cleanQuery])
            ->dimensions($this->dimensions())
            ->generate()
            ->first();

        $vectorResults = (clone $baseQuery)
            ->whereNotNull('embedding')
            ->whereVectorSimilarTo('embedding', $queryVector, $minSimilarity, order: true)
            ->limit($candidateLimit)
            ->get();

        $lexicalResults = collect();
        $tsQuery = $this->buildOrTsQuery($normalizedQuery);

        if ($tsQuery !== null && DB::getDriverName() === 'pgsql') {
            $lexicalResults = (clone $baseQuery)
                ->where(function (Builder $q) use ($tsQuery, $normalizedQuery) {
                    $q->whereRaw("search_vector @@ to_tsquery('simple', ?)", [$tsQuery])
                        ->orWhere('normalized_content', 'ilike', "%{$normalizedQuery}%");
                })
                ->orderByRaw("ts_rank_cd(COALESCE(search_vector, ''::tsvector), to_tsquery('simple', ?)) DESC", [$tsQuery])
                ->limit($candidateLimit)
                ->get();
        }

        $merged = [];

        /** @var ContentChunk $chunk */
        foreach ($vectorResults as $rank => $chunk) {
            $merged[$chunk->id] = [
                'chunk' => $chunk,
                'score' => 1.0 / (self::RRF_K + $rank + 1),
                'matched_by' => ['vector'],
            ];
        }

        /** @var ContentChunk $chunk */
        foreach ($lexicalResults as $rank => $chunk) {
            $rrf = 1.0 / (self::RRF_K + $rank + 1);
            if (isset($merged[$chunk->id])) {
                $merged[$chunk->id]['score'] += $rrf;
                $merged[$chunk->id]['matched_by'][] = 'lexical';
            } else {
                $merged[$chunk->id] = [
                    'chunk' => $chunk,
                    'score' => $rrf,
                    'matched_by' => ['lexical'],
                ];
            }
        }

        return collect($merged)
            ->sortByDesc('score')
            ->take($limit)
            ->values()
            ->map(function (array $entry): array {
                /** @var ContentChunk $chunk */
                $chunk = $entry['chunk'];
                $meta = $chunk->metadata ?? [];

                return [
                    'chunk_id' => $chunk->id,
                    'content_node_id' => $chunk->content_node_id,
                    'entity_type' => $chunk->entity_type,
                    'entity_id' => $chunk->entity_id,
                    'entity_title' => $meta['entity_title'] ?? null,
                    'entity_slug' => $meta['entity_slug'] ?? null,
                    'node_title' => $meta['node_title'] ?? null,
                    'node_slug' => $meta['node_slug'] ?? null,
                    'hierarchy_path' => $chunk->hierarchy_path,
                    'folio_number' => $meta['folio_number'] ?? null,
                    'start_time' => $meta['start_time'] ?? null,
                    'end_time' => $meta['end_time'] ?? null,
                    'matched_by' => $entry['matched_by'],
                    'score' => round((float) $entry['score'], 6),
                    'excerpt' => $chunk->content,
                ];
            });
    }

    protected function buildOrTsQuery(string $normalizedQuery): ?string
    {
        $stopWords = [
            'ما', 'من', 'في', 'علي', 'عن', 'الي', 'هل', 'كيف', 'متي', 'اين',
            'او', 'ثم', 'ان', 'لا', 'لم', 'لن', 'قد', 'مع', 'هذا', 'هذه',
            'ذلك', 'تلك', 'الذي', 'التي', 'كان', 'يكون', 'كل', 'اي',
        ];

        $clean = preg_replace('/[^\p{Arabic}\p{L}\p{N}\s]+/u', ' ', $normalizedQuery) ?? '';
        $tokens = preg_split('/\s+/u', trim($clean), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        $terms = [];
        foreach ($tokens as $token) {
            if (mb_strlen($token, 'UTF-8') < 2 || in_array($token, $stopWords, true)) {
                continue;
            }

            $terms[] = $token . ':*';

            if (str_starts_with($token, 'و') && mb_strlen($token, 'UTF-8') >= 4) {
                $withoutWaw = mb_substr($token, 1, null, 'UTF-8');
                if (! in_array($withoutWaw, $stopWords, true)) {
                    $terms[] = $withoutWaw . ':*';
                }
            }
        }

        $terms = array_slice(array_values(array_unique($terms)), 0, 12);

        return $terms === [] ? null : implode(' | ', $terms);
    }
}

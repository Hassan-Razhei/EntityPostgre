<?php

namespace App\Services\Ai\Rag;

use App\Models\ContentNode;
use App\Models\User;
use App\Services\AiAccessService;
use EntityAi\Contracts\EmbeddingProvider;
use EntityAi\Rag\HybridSearchService as PackageHybridSearch;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/**
 * EntityPostgre adapter around the package hybrid retriever.
 *
 * The package owns embedding, vector/lexical fusion and RRF. This adapter
 * restores the archive-shaped payload and the legacy per-node visibility
 * filter that the host tools and tests rely on.
 */
class HybridRagSearchService
{
    public function __construct(
        protected ?PackageHybridSearch $search = null,
        protected ?AiAccessService $access = null,
    ) {}

    public function dimensions(): int
    {
        return app(EmbeddingProvider::class)->dimensions();
    }

    public function search(
        string $query,
        ?User $user = null,
        ?Model $scopeEntity = null,
        int $limit = 6,
        float $minSimilarity = 0.45,
    ): Collection {
        $limit = max(1, min($limit, 20));

        $hits = $this->searchService()->search(
            $query,
            $user,
            $scopeEntity,
            $limit * 3,
            $minSimilarity,
        );

        $visible = [];

        foreach ($hits as $hit) {
            $node = ContentNode::query()->find($hit['document_id'] ?? null);

            if ($node === null || ! $this->accessService()->canViewNode($user, $node)) {
                continue;
            }

            $metadata = $hit['metadata'] ?? [];
            $visible[] = [
                'chunk_id' => $hit['chunk_id'],
                'content_node_id' => $hit['document_id'],
                'entity_type' => $hit['entity_type'] ?? null,
                'entity_id' => $hit['entity_id'] ?? null,
                'entity_title' => $metadata['entity_title'] ?? null,
                'entity_slug' => $metadata['entity_slug'] ?? null,
                'node_title' => $metadata['node_title'] ?? null,
                'node_slug' => $metadata['node_slug'] ?? null,
                'hierarchy_path' => $hit['hierarchy_path'] ?? null,
                'folio_number' => $metadata['folio_number'] ?? null,
                'start_time' => $metadata['start_time'] ?? null,
                'end_time' => $metadata['end_time'] ?? null,
                'matched_by' => $hit['matched_by'],
                'score' => $hit['score'],
                'excerpt' => $hit['excerpt'],
            ];

            if (count($visible) >= $limit) {
                break;
            }
        }

        return collect($visible);
    }

    protected function searchService(): PackageHybridSearch
    {
        return $this->search ??= app(PackageHybridSearch::class);
    }

    protected function accessService(): AiAccessService
    {
        return $this->access ??= app(AiAccessService::class);
    }
}

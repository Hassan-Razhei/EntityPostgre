<?php

namespace App\Services\Ai\Rag;

use App\Ai\Adapters\EntityContentProvider;
use App\Ai\Adapters\LegacyChunkStore;
use App\Models\ContentChunk;
use App\Models\ContentNode;
use EntityAi\Rag\IndexingService;
use Illuminate\Database\Eloquent\Model;

/**
 * EntityPostgre adapter around the package indexing pipeline.
 *
 * Domain extraction lives in EntityContentProvider; chunk persistence lives
 * in LegacyChunkStore. This class only preserves the legacy host API.
 */
class ArchiveIndexingService
{
    public const DEFAULT_DIMENSIONS = 1536;

    public function __construct(
        protected ?IndexingService $indexing = null,
        protected ?EntityContentProvider $content = null,
        protected ?LegacyChunkStore $chunks = null,
    ) {}

    public function dimensions(): int
    {
        return $this->indexing()->dimensions();
    }

    public function indexNode(ContentNode $node, bool $force = false, int $maxChars = 1200, int $overlapChars = 180): int
    {
        $document = $this->content()->documentForNode($node);

        if ($document === null) {
            $this->removeNodeChunks($node);

            return 0;
        }

        return $this->indexing()->indexDocument($document, $force, $maxChars, $overlapChars);
    }

    public function indexEntity(Model $entity, bool $force = false): int
    {
        return $this->indexing()->indexEntity($entity, $force);
    }

    public function removeNodeChunks(ContentNode $node): int
    {
        $removed = ContentChunk::query()->where('content_node_id', $node->getKey())->count();

        $this->chunks()->deleteDocument((string) $node->getKey());

        return $removed;
    }

    protected function indexing(): IndexingService
    {
        return $this->indexing ??= app(IndexingService::class);
    }

    protected function content(): EntityContentProvider
    {
        return $this->content ??= app(EntityContentProvider::class);
    }

    protected function chunks(): LegacyChunkStore
    {
        return $this->chunks ??= app(LegacyChunkStore::class);
    }
}

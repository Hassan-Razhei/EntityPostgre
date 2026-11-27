<?php

namespace App\Services\Ai\Rag;

use App\Models\ContentChunk;
use App\Models\ContentNode;
use App\Services\Ai\Text\ArabicTextChunker;
use App\Services\Ai\Text\ContentNodeTextExtractor;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Ai\Embeddings;
use RuntimeException;

class ArchiveIndexingService
{
    public const DEFAULT_DIMENSIONS = 1536;

    public function __construct(
        protected ContentNodeTextExtractor $extractor = new ContentNodeTextExtractor(),
        protected ArabicTextChunker $chunker = new ArabicTextChunker(),
    ) {}

    public function dimensions(): int
    {
        return (int) env('AI_EMBEDDINGS_DIMENSIONS', self::DEFAULT_DIMENSIONS);
    }

    public function indexNode(ContentNode $node, bool $force = false, int $maxChars = 1200, int $overlapChars = 180): int
    {
        $node->loadMissing(['entity', 'parent']);

        $rawText = $this->extractor->extract($node);
        if ($rawText === '') {
            $this->removeNodeChunks($node);
            return 0;
        }

        $hierarchyPath = $this->extractor->buildHierarchyPath($node);
        $contentHash = hash('sha256', $hierarchyPath . "\n" . $rawText);

        if (! $force && ContentChunk::query()->where('content_node_id', $node->getKey())->where('content_hash', $contentHash)->exists()) {
            return 0;
        }

        $chunks = $this->chunker->chunk($rawText, $maxChars, $overlapChars);
        if ($chunks === []) {
            $this->removeNodeChunks($node);
            return 0;
        }

        $inputs = array_map(
            fn (array $chunk): string => $hierarchyPath !== ''
                ? "[{$hierarchyPath}]\n{$chunk['content']}"
                : $chunk['content'],
            $chunks
        );

        $response = Embeddings::for($inputs)
            ->dimensions($this->dimensions())
            ->generate();

        if (count($response->embeddings) !== count($chunks)) {
            throw new RuntimeException('Embeddings count mismatch while indexing ContentNode.');
        }

        $embeddingModel = $response->meta->model ?? null;
        /** @var Model|null $entity */
        $entity = $node->entity;
        $entityTitle = $entity instanceof Model ? $entity->getAttribute('title') : null;
        $entitySlug = $entity instanceof Model ? $entity->getAttribute('slug') : null;

        $baseMetadata = array_filter([
            'entity_title' => $entityTitle,
            'entity_slug' => $entitySlug,
            'node_title' => $node->title,
            'node_slug' => $node->slug,
            'node_type' => $node->type,
            'folio_number' => $node->getAttribute('folio_number'),
            'page_number' => $node->getAttribute('page_number'),
            'start_time' => $node->getAttribute('start_time'),
            'end_time' => $node->getAttribute('end_time'),
        ], fn ($v) => $v !== null);

        DB::transaction(function () use ($node, $chunks, $response, $hierarchyPath, $contentHash, $embeddingModel, $baseMetadata) {
            ContentChunk::query()->where('content_node_id', $node->getKey())->delete();

            $now = now();
            $rows = [];

            foreach ($chunks as $i => $chunk) {
                $rows[] = [
                    'id' => (string) Str::uuid7(),
                    'content_node_id' => $node->getKey(),
                    'entity_type' => $node->entity_type,
                    'entity_id' => $node->entity_id,
                    'chunk_index' => $chunk['index'],
                    'hierarchy_path' => $hierarchyPath,
                    'content' => $chunk['content'],
                    'normalized_content' => $chunk['normalized_content'],
                    'embedding' => json_encode($response->embeddings[$i], JSON_THROW_ON_ERROR),
                    'estimated_tokens' => $chunk['estimated_tokens'],
                    'embedding_model' => $embeddingModel,
                    'content_hash' => $contentHash,
                    'metadata' => json_encode($baseMetadata, JSON_THROW_ON_ERROR),
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            DB::table('content_chunks')->insert($rows);

            if (DB::getDriverName() === 'pgsql') {
                DB::update(
                    "UPDATE content_chunks SET search_vector = to_tsvector('simple', normalized_content) WHERE content_node_id = ?",
                    [$node->getKey()]
                );
            }
        });

        return count($chunks);
    }

    public function indexEntity(Model $entity, bool $force = false): int
    {
        $totalChunks = 0;

        ContentNode::query()
            ->where('entity_type', $entity->getMorphClass())
            ->where('entity_id', $entity->getKey())
            ->orderBy('order')
            ->chunk(50, function ($nodes) use (&$totalChunks, $force) {
                /** @var ContentNode $node */
                foreach ($nodes as $node) {
                    $totalChunks += $this->indexNode($node, $force);
                }
            });

        return $totalChunks;
    }

    public function removeNodeChunks(ContentNode $node): int
    {
        return ContentChunk::query()->where('content_node_id', $node->getKey())->delete();
    }
}

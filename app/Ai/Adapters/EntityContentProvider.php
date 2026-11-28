<?php

declare(strict_types=1);

namespace App\Ai\Adapters;

use App\Models\ContentNode;
use App\Services\Ai\Text\ContentNodeTextExtractor;
use EntityAi\Contracts\ProvidesIndexableContent;
use EntityAi\Rag\IndexableDocument;
use Illuminate\Database\Eloquent\Model;

/**
 * Exposes EntityPostgre content nodes to the package as generic documents.
 */
class EntityContentProvider implements ProvidesIndexableContent
{
    public function __construct(protected ContentNodeTextExtractor $extractor) {}

    public function documentsFor(object $entity): iterable
    {
        if ($entity instanceof ContentNode) {
            $document = $this->documentForNode($entity);

            return $document === null ? [] : [$document];
        }

        if (! $entity instanceof Model || ! method_exists($entity, 'nodes')) {
            return [];
        }

        $nodes = $entity->relationLoaded('nodes')
            ? $entity->getRelation('nodes')
            : $entity->nodes()->orderBy('order')->get();

        foreach ($nodes as $node) {
            if (! $node instanceof ContentNode) {
                continue;
            }

            $document = $this->documentForNode($node);
            if ($document !== null) {
                yield $document;
            }
        }
    }

    public function documentForNode(ContentNode $node): ?IndexableDocument
    {
        $node->loadMissing(['entity', 'parent']);

        $content = $this->extractor->extract($node);

        if ($content === '') {
            return null;
        }

        /** @var Model|null $owner */
        $owner = $node->entity;
        $hierarchyPath = $this->extractor->buildHierarchyPath($node);

        return new IndexableDocument(
            id: (string) $node->getKey(),
            content: $content,
            title: $node->title,
            entityType: (string) $node->entity_type,
            entityId: (string) $node->entity_id,
            metadata: array_filter([
                'hierarchy_path' => $hierarchyPath,
                'entity_title' => $owner?->getAttribute('title'),
                'entity_slug' => $owner?->getAttribute('slug'),
                'node_title' => $node->title,
                'node_slug' => $node->slug,
                'node_type' => $node->type,
                'folio_number' => $node->getAttribute('folio_number'),
                'page_number' => $node->getAttribute('page_number'),
                'start_time' => $node->getAttribute('start_time'),
                'end_time' => $node->getAttribute('end_time'),
            ], fn ($value) => $value !== null),
            language: 'ar',
        );
    }
}

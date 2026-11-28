<?php

declare(strict_types=1);

namespace App\Ai\Adapters;

use EntityAi\Contracts\ResolvesAiEntity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Str;

/**
 * Translates the package's opaque entity identifiers into EntityPostgre
 * models. All domain knowledge stays in this host adapter.
 */
class EntityResolver implements ResolvesAiEntity
{
    /** @var array<string, class-string<Model>> */
    protected const ALIASES = [
        'book' => \App\Models\Book::class,
        'manuscript' => \App\Models\Manuscript::class,
        'audio' => \App\Models\Audio::class,
        'video' => \App\Models\Video::class,
        'content_node' => \App\Models\ContentNode::class,
    ];

    public function resolve(?string $type, ?string $identifier): ?object
    {
        if ($type === null || $identifier === null || $identifier === '') {
            return null;
        }

        $class = $this->classFor($type);

        if ($class === null || ! class_exists($class)) {
            return null;
        }

        $query = $class::query()->where('slug', $identifier);

        // EntityPostgre IDs are UUIDs. Comparing a slug to a uuid column
        // raises a Postgres 22P02, so only add the id branch for safe values.
        if (Str::isUuid($identifier) || is_numeric($identifier)) {
            $query->orWhere('id', $identifier);
        }

        return $query->first();
    }

    public function type(object $entity): string
    {
        return $entity instanceof Model ? $entity->getMorphClass() : class_basename($entity);
    }

    public function identifier(object $entity): string
    {
        return $entity instanceof Model ? (string) $entity->getKey() : '';
    }

    public function title(object $entity): ?string
    {
        if (! $entity instanceof Model) {
            return null;
        }

        $title = $entity->getAttribute('title');

        return $title === null ? null : (string) $title;
    }

    public function supports(string $type): bool
    {
        return $this->classFor($type) !== null;
    }

    /** @return class-string<Model>|null */
    protected function classFor(string $type): ?string
    {
        if (isset(self::ALIASES[$type])) {
            return self::ALIASES[$type];
        }

        $morphed = Relation::getMorphedModel($type);

        if (is_string($morphed) && is_subclass_of($morphed, Model::class)) {
            return $morphed;
        }

        if (class_exists($type) && is_subclass_of($type, Model::class)) {
            return $type;
        }

        return null;
    }
}

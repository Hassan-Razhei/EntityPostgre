<?php

namespace App\Services;

use App\Models\Audio;
use App\Models\Video;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Gate;

class EventRecordingService
{
    /**
     * Attach sibling audio/video recordings that share the same event_code.
     *
     * Children and versions are eager loaded so the player can switch between
     * recordings in place without an additional request.
     */
    public function attachSiblings(Audio|Video $entity): Audio|Video
    {
        $entity->setRelation('siblings', $this->siblingsFor($entity));

        return $entity;
    }

    public function siblingsFor(Audio|Video $entity): Collection
    {
        $eventCode = trim((string) $entity->event_code);

        if ($eventCode === '') {
            return $entity->newCollection();
        }

        return $entity->newQuery()
            ->where('event_code', $eventCode)
            ->whereKeyNot($entity->getKey())
            ->with(['children', 'versions'])
            ->orderBy('copy_symbol')
            ->orderBy('id')
            ->get()
            ->filter(fn (Audio|Video $sibling): bool => Gate::allows('view', $sibling))
            ->values();
    }
}

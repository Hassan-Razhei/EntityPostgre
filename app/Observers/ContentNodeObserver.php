<?php

namespace App\Observers;

use App\Jobs\Ai\IndexContentNodeJob;
use App\Models\ContentChunk;
use App\Models\ContentNode;

class ContentNodeObserver
{
    public function saved(ContentNode $node): void
    {
        if (! config('ai.rag.auto_index', false)) {
            return;
        }

        $relevantChange = $node->wasRecentlyCreated
            || $node->wasChanged(['title', 'content_html', 'plain_text', 'content_json']);

        if (! $relevantChange) {
            return;
        }

        $delay = max(0, (int) config('ai.rag.index_delay_seconds', 45));
        $pending = IndexContentNodeJob::dispatch((string) $node->getKey());

        if ($delay > 0) {
            $pending->delay(now()->addSeconds($delay));
        }
    }

    public function deleted(ContentNode $node): void
    {
        ContentChunk::query()->where('content_node_id', $node->getKey())->delete();
    }

    public function forceDeleted(ContentNode $node): void
    {
        ContentChunk::query()->where('content_node_id', $node->getKey())->delete();
    }
}

<?php

namespace App\Jobs\Ai;

use App\Models\ContentNode;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class IndexEntityArchiveJob implements ShouldBeUnique, ShouldQueue, ShouldQueueAfterCommit
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 2;

    public int $timeout = 120;

    public function __construct(
        public string $entityType,
        public string $entityId,
        public bool $force = false,
    ) {
        $this->onQueue((string) config('ai.rag.queue', 'ai'));
    }

    public function uniqueId(): string
    {
        return 'ai-index-entity-' . $this->entityType . '-' . $this->entityId;
    }

    public function handle(): void
    {
        ContentNode::query()
            ->where('entity_type', $this->entityType)
            ->where('entity_id', $this->entityId)
            ->orderBy('order')
            ->select('id')
            ->chunk(100, function ($nodes) {
                foreach ($nodes as $node) {
                    IndexContentNodeJob::dispatch($node->id, $this->force);
                }
            });
    }
}

<?php

namespace App\Jobs\Ai;

use App\Models\ContentNode;
use App\Services\Ai\Rag\ArchiveIndexingService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Throwable;

class IndexContentNodeJob implements ShouldBeUnique, ShouldQueue, ShouldQueueAfterCommit
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public int $timeout = 120;

    public int $uniqueFor = 60;

    public function __construct(
        public string $nodeId,
        public bool $force = false,
    ) {
        $this->onQueue((string) config('ai.rag.queue', 'ai'));
    }

    /**
     * @return list<int>
     */
    public function backoff(): array
    {
        return [10, 60, 180];
    }

    public function uniqueId(): string
    {
        return 'ai-index-node-' . $this->nodeId;
    }

    public function handle(ArchiveIndexingService $indexingService): void
    {
        /** @var ContentNode|null $node */
        $node = ContentNode::query()->find($this->nodeId);

        if ($node === null) {
            return;
        }

        $indexingService->indexNode($node, $this->force);
    }

    public function failed(Throwable $exception): void
    {
        Log::error('Failed indexing ContentNode in AI queue.', [
            'node_id' => $this->nodeId,
            'error' => $exception->getMessage(),
        ]);
    }
}

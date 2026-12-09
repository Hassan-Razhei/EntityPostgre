<?php

namespace App\Listeners;

use App\Models\AiUsageLog;
use App\Models\User;
use App\Services\Ai\AiCostService;
use Illuminate\Support\Facades\Auth;
use Laravel\Ai\Contracts\RemembersConversations;
use Laravel\Ai\Events\AgentPrompted;
use Laravel\Ai\Events\AgentStreamed;
use Laravel\Ai\Events\EmbeddingsGenerated;

class RecordAiUsageListener
{
    public function __construct(
        protected AiCostService $costService,
    ) {}

    public function handleAgent(AgentPrompted|AgentStreamed $event): void
    {
        $operation = $event instanceof AgentStreamed ? 'agent_stream' : 'agent_prompt';

        if (AiUsageLog::query()->where('invocation_id', $event->invocationId)->where('operation', $operation)->exists()) {
            return;
        }

        $agent = $event->prompt->agent;
        $response = $event->response;
        $usage = $response->usage;

        $participant = $agent instanceof RemembersConversations
            ? $agent->conversationParticipant()
            : null;

        $userId = match (true) {
            $participant instanceof User => $participant->id,
            Auth::user() instanceof User => Auth::user()->id,
            default => null,
        };

        $this->costService->recordUsage(
            operation: $operation,
            provider: $response->meta->provider,
            model: $response->meta->model,
            inputTokens: $usage->inputTokens,
            outputTokens: $usage->outputTokens,
            cacheReadTokens: $usage->cacheReadInputTokens ?? 0,
            reasoningTokens: $usage->reasoningTokens ?? 0,
            userId: $userId,
            conversationId: $response->conversationId,
            agentClass: $agent::class,
            invocationId: $event->invocationId,
        );
    }

    public function handleEmbeddings(EmbeddingsGenerated $event): void
    {
        if (AiUsageLog::query()->where('invocation_id', $event->invocationId)->where('operation', 'embeddings')->exists()) {
            return;
        }

        $userId = Auth::user() instanceof User ? Auth::user()->id : null;

        $this->costService->recordUsage(
            operation: 'embeddings',
            provider: $event->provider->name(),
            model: $event->model,
            inputTokens: $event->response->usage->inputTokens,
            outputTokens: $event->response->usage->outputTokens,
            userId: $userId,
            invocationId: $event->invocationId,
        );
    }
}

<?php

declare(strict_types=1);

namespace App\Ai\Adapters;

use EntityAi\Contracts\AiUsageRecorder;
use EntityAi\Support\Actors\ActorIdentity;
use EntityAi\Support\Cost\UsageRecord;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Writes package usage events into EntityPostgre's existing ai_usage_logs
 * schema, which uses user_id rather than generic actor columns.
 */
class LegacyUsageRecorder implements AiUsageRecorder
{
    public function record(UsageRecord $usage): void
    {
        DB::table($this->table())->insert([
            'id' => (string) Str::uuid7(),
            'invocation_id' => $usage->metadata['invocation_id'] ?? null,
            'user_id' => $this->userId($usage->actor),
            'conversation_id' => $usage->conversationId,
            'operation' => $usage->operation ?? 'chat',
            'agent_class' => $usage->metadata['agent_class'] ?? null,
            'provider' => $usage->provider ?? 'unknown',
            'model' => $usage->model ?? 'unknown',
            'input_tokens' => $usage->promptTokens,
            'output_tokens' => $usage->completionTokens,
            'cache_read_tokens' => (int) ($usage->metadata['cache_read_tokens'] ?? 0),
            'reasoning_tokens' => (int) ($usage->metadata['reasoning_tokens'] ?? 0),
            'total_tokens' => $usage->totalTokens(),
            'estimated_cost_usd' => $usage->costUsd ?? 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function hasRecord(string $invocationId, string $operation): bool
    {
        return DB::table($this->table())
            ->where('invocation_id', $invocationId)
            ->where('operation', $operation)
            ->exists();
    }

    public function tokensOn(?object $actor, string $date): int
    {
        $userId = $this->userId($actor);

        if ($userId === null) {
            return 0;
        }

        return (int) DB::table($this->table())
            ->where('user_id', $userId)
            ->where('created_at', '>=', now()->parse($date)->startOfDay())
            ->where('created_at', '<', now()->parse($date)->addDay()->startOfDay())
            ->sum('total_tokens');
    }

    protected function table(): string
    {
        return (string) config('entity-ai.tables.usage_logs', 'ai_usage_logs');
    }

    protected function userId(?object $actor): ?string
    {
        $id = ActorIdentity::id($actor);

        return $id === null || $id === '' ? null : $id;
    }
}

<?php

namespace App\Services\Ai;

use App\Models\AiUsageLog;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class AiCostService
{
    public function calculateCostUsd(
        string $model,
        int $inputTokens,
        int $outputTokens,
        int $cacheReadTokens = 0,
        int $reasoningTokens = 0,
    ): float {
        $pricingTable = config('ai.pricing_per_million_usd', []);
        $rates = $pricingTable[$model] ?? $pricingTable['default'] ?? [
            'input' => 0.20,
            'output' => 0.80,
            'cache_read' => 0.05,
        ];

        $billableInput = max(0, $inputTokens - $cacheReadTokens);
        $billableOutput = max(0, $outputTokens);

        $cost = ($billableInput / 1_000_000) * (float) ($rates['input'] ?? 0.20)
            + ($cacheReadTokens / 1_000_000) * (float) ($rates['cache_read'] ?? 0.05)
            + ($billableOutput / 1_000_000) * (float) ($rates['output'] ?? 0.80);

        unset($reasoningTokens);

        return round($cost, 6);
    }

    public function recordUsage(
        string $operation,
        string $provider,
        string $model,
        int $inputTokens,
        int $outputTokens,
        int $cacheReadTokens = 0,
        int $reasoningTokens = 0,
        ?string $userId = null,
        ?string $conversationId = null,
        ?string $agentClass = null,
        ?string $invocationId = null,
    ): AiUsageLog {
        $totalTokens = max(0, $inputTokens + $outputTokens);
        $cost = $this->calculateCostUsd($model, $inputTokens, $outputTokens, $cacheReadTokens, $reasoningTokens);

        /** @var AiUsageLog $log */
        $log = AiUsageLog::query()->create([
            'invocation_id' => $invocationId,
            'user_id' => $userId,
            'conversation_id' => $conversationId,
            'operation' => $operation,
            'agent_class' => $agentClass,
            'provider' => $provider,
            'model' => $model,
            'input_tokens' => $inputTokens,
            'output_tokens' => $outputTokens,
            'cache_read_tokens' => $cacheReadTokens,
            'reasoning_tokens' => $reasoningTokens,
            'total_tokens' => $totalTokens,
            'estimated_cost_usd' => number_format($cost, 6, '.', ''),
        ]);

        return $log;
    }

    public function dailyLimitForUser(User $user): int
    {
        $roleValue = $user->role->value;
        $limits = config('ai.budgets.daily_tokens_by_role', []);

        return (int) ($limits[$roleValue] ?? 50000);
    }

    public function todayTokensForUser(User $user): int
    {
        return (int) AiUsageLog::query()
            ->where('user_id', $user->id)
            ->where('created_at', '>=', now()->startOfDay())
            ->sum('total_tokens');
    }

    public function isWithinDailyBudget(User $user): bool
    {
        if (! config('ai.budgets.enforce_daily_limits', true)) {
            return true;
        }

        $limit = $this->dailyLimitForUser($user);

        if ($limit <= 0) {
            return true;
        }

        return $this->todayTokensForUser($user) < $limit;
    }

    /**
     * @return array<string, mixed>
     */
    public function getDashboardSummary(int $days = 30): array
    {
        $since = now()->subDays(max(1, $days));
        $todayStart = now()->startOfDay();

        $todayTotals = DB::table('ai_usage_logs')
            ->where('created_at', '>=', $todayStart)
            ->selectRaw('COALESCE(SUM(total_tokens), 0) as tokens, COALESCE(SUM(estimated_cost_usd), 0) as cost_usd, COUNT(*) as requests')
            ->first();

        $periodTotals = DB::table('ai_usage_logs')
            ->where('created_at', '>=', $since)
            ->selectRaw('COALESCE(SUM(total_tokens), 0) as tokens, COALESCE(SUM(estimated_cost_usd), 0) as cost_usd, COUNT(*) as requests')
            ->first();

        $byModel = [];
        $modelRows = DB::table('ai_usage_logs')
            ->where('created_at', '>=', $since)
            ->select('provider', 'model')
            ->selectRaw('SUM(total_tokens) as tokens, SUM(estimated_cost_usd) as cost_usd, COUNT(*) as requests')
            ->groupBy('provider', 'model')
            ->orderByDesc('tokens')
            ->get();

        foreach ($modelRows as $row) {
            $byModel[] = [
                'provider' => $row->provider,
                'model' => $row->model,
                'tokens' => (int) $row->tokens,
                'cost_usd' => round((float) $row->cost_usd, 6),
                'requests' => (int) $row->requests,
            ];
        }

        $byOperation = [];
        $opRows = DB::table('ai_usage_logs')
            ->where('created_at', '>=', $since)
            ->select('operation')
            ->selectRaw('SUM(total_tokens) as tokens, SUM(estimated_cost_usd) as cost_usd, COUNT(*) as requests')
            ->groupBy('operation')
            ->get();

        foreach ($opRows as $row) {
            $byOperation[] = [
                'operation' => $row->operation,
                'tokens' => (int) $row->tokens,
                'cost_usd' => round((float) $row->cost_usd, 6),
                'requests' => (int) $row->requests,
            ];
        }

        $topUsers = [];
        $userRows = DB::table('ai_usage_logs')
            ->join('users', 'users.id', '=', 'ai_usage_logs.user_id')
            ->where('ai_usage_logs.created_at', '>=', $since)
            ->groupBy('users.id', 'users.name', 'users.role')
            ->select('users.id', 'users.name', 'users.role')
            ->selectRaw('SUM(ai_usage_logs.total_tokens) as tokens, SUM(ai_usage_logs.estimated_cost_usd) as cost_usd')
            ->orderByDesc('tokens')
            ->limit(5)
            ->get();

        foreach ($userRows as $row) {
            $topUsers[] = [
                'id' => $row->id,
                'name' => $row->name,
                'role' => $row->role,
                'tokens' => (int) $row->tokens,
                'cost_usd' => round((float) $row->cost_usd, 6),
            ];
        }

        return [
            'period_days' => $days,
            'today' => [
                'tokens' => (int) ($todayTotals->tokens ?? 0),
                'cost_usd' => round((float) ($todayTotals->cost_usd ?? 0), 6),
                'requests' => (int) ($todayTotals->requests ?? 0),
            ],
            'period' => [
                'tokens' => (int) ($periodTotals->tokens ?? 0),
                'cost_usd' => round((float) ($periodTotals->cost_usd ?? 0), 6),
                'requests' => (int) ($periodTotals->requests ?? 0),
            ],
            'by_model' => $byModel,
            'by_operation' => $byOperation,
            'top_users' => $topUsers,
        ];
    }
}

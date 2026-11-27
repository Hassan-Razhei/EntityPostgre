<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Ai\AiFailoverService;
use App\Services\DashboardStatsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AiMetricsController extends Controller
{
    public function __invoke(
        Request $request,
        DashboardStatsService $stats,
        AiFailoverService $failover,
    ): JsonResponse {
        $user = $request->user();

        if ($user === null || ! $user->canViewAuditLogs()) {
            abort(403, 'هذا القسم مخصص لمدير النظام ومدقق النظام فقط.');
        }

        $days = max(1, min((int) $request->integer('days', 30), 365));

        return response()->json([
            'ai_metrics' => $stats->getAiUsageStats($days),
            'provider_health' => $failover->getProviderHealth(),
        ]);
    }
}

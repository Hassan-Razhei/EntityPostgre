<?php

namespace App\Services\Ai\Evaluation;

use App\Models\User;
use App\Services\Ai\Rag\HybridRagSearchService;

class RagQualityEvaluator
{
    public function __construct(
        protected HybridRagSearchService $rag = new HybridRagSearchService(),
    ) {}

    /**
     * Evaluate a set of golden cases against HybridRagSearchService.
     *
     * @param  array<int, array{
     *     id: string,
     *     query: string,
     *     expected_node_id?: string|null,
     *     forbidden_node_ids?: list<string>,
     *     k?: int
     * }>  $cases
     * @return array{
     *     total: int,
     *     recall_at_k: float,
     *     mrr: float,
     *     leakage_count: int,
     *     details: list<array<string, mixed>>
     * }
     */
    public function evaluate(array $cases, ?User $user = null, int $defaultK = 3, float $minSimilarity = 0.45): array
    {
        $total = count($cases);
        if ($total === 0) {
            return [
                'total' => 0,
                'recall_at_k' => 0.0,
                'mrr' => 0.0,
                'leakage_count' => 0,
                'details' => [],
            ];
        }

        $hits = 0;
        $reciprocalRankSum = 0.0;
        $leakageCount = 0;
        $details = [];
        $recallEligible = 0;

        foreach ($cases as $case) {
            $k = (int) ($case['k'] ?? $defaultK);
            $results = $this->rag->search(
                query: $case['query'],
                user: $user,
                limit: $k,
                minSimilarity: $minSimilarity,
            );

            $returnedNodeIds = $results->pluck('content_node_id')->values()->all();
            $forbiddenIds = $case['forbidden_node_ids'] ?? [];
            $leakedIds = array_values(array_intersect($returnedNodeIds, $forbiddenIds));
            $leakageCount += count($leakedIds);

            $expectedId = $case['expected_node_id'] ?? null;
            $rank = null;

            if ($expectedId !== null) {
                $recallEligible++;
                $pos = array_search($expectedId, $returnedNodeIds, true);
                if ($pos !== false) {
                    $rank = $pos + 1;
                    $hits++;
                    $reciprocalRankSum += 1.0 / $rank;
                }
            }

            $details[] = [
                'id' => $case['id'],
                'query' => $case['query'],
                'expected_node_id' => $expectedId,
                'rank' => $rank,
                'leaked_ids' => $leakedIds,
                'returned_count' => count($returnedNodeIds),
            ];
        }

        return [
            'total' => $total,
            'recall_at_k' => $recallEligible > 0 ? round($hits / $recallEligible, 4) : 1.0,
            'mrr' => $recallEligible > 0 ? round($reciprocalRankSum / $recallEligible, 4) : 1.0,
            'leakage_count' => $leakageCount,
            'details' => $details,
        ];
    }
}

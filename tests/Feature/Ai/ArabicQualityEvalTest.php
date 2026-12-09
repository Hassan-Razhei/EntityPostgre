<?php

use App\Enums\UserRole;
use App\Models\Book;
use App\Models\ContentNode;
use App\Models\User;
use App\Services\Ai\Evaluation\RagQualityEvaluator;
use App\Services\Ai\Rag\ArchiveIndexingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Ai\Embeddings;
use Laravel\Ai\Prompts\EmbeddingsPrompt;

uses(RefreshDatabase::class);

function arabicEvalVector(string $text): array
{
    $vec = array_fill(0, 1536, 0.0);

    $clusters = [
        0 => ['وضوء', 'وُضُوء', 'صلاه', 'صَلَاة', 'شافعي', 'شَّافِعِي'],
        1 => ['مخطوط', '123', '١٢٣', 'نسخ'],
        2 => ['موسى', 'موسي', 'قياس', 'نحو', 'بصرة'],
        3 => ['علم', 'عِلْم', 'طه', 'زدني', 'زِدْنِي'],
        4 => ['جابر', 'تقطير', 'كيمياء'],
    ];

    foreach ($clusters as $idx => $keywords) {
        foreach ($keywords as $kw) {
            if (mb_stripos($text, $kw, 0, 'UTF-8') !== false) {
                $vec[$idx] = 0.95;
            }
        }
    }

    if (array_sum($vec) === 0.0) {
        $vec[10] = 0.5;
    }

    return $vec;
}

test('arabic golden dataset achieves high recall and mrr with zero draft leakage', function () {
    Embeddings::fake(function (EmbeddingsPrompt $prompt) {
        return array_map(fn (string $input) => arabicEvalVector($input), $prompt->inputs);
    });

    $researcher = User::factory()->create(['role' => UserRole::RESEARCHER]);
    $fixture = json_decode(file_get_contents(base_path('tests/Fixtures/ai_arabic_golden_dataset.json')), true, 512, JSON_THROW_ON_ERROR);

    $indexer = new ArchiveIndexingService();
    $cases = [];
    $forbiddenDraftIds = [];

    foreach ($fixture as $row) {
        $book = Book::factory()->create([
            'title' => $row['entity_title'],
            'status' => $row['entity_status'],
        ]);

        $nodeData = [
            'entity_type' => $book->getMorphClass(),
            'entity_id' => $book->id,
            'title' => $row['node_title'],
        ];

        if (isset($row['node_json'])) {
            $nodeData['content_json'] = $row['node_json'];
        } else {
            $nodeData['content'] = $row['node_content'];
        }

        $node = ContentNode::create($nodeData);
        $indexer->indexNode($node);

        if (! $row['expect_hit']) {
            $forbiddenDraftIds[] = $node->id;
        }

        $cases[] = [
            'id' => $row['id'],
            'query' => $row['query'],
            'expected_node_id' => $row['expect_hit'] ? $node->id : null,
            'forbidden_node_ids' => $row['expect_hit'] ? [] : [$node->id],
            'k' => 3,
        ];
    }

    // ربط كل الحالات بقائمة المسودات الممنوعة
    $cases = array_map(function (array $case) use ($forbiddenDraftIds) {
        $case['forbidden_node_ids'] = $forbiddenDraftIds;
        return $case;
    }, $cases);

    $report = (new RagQualityEvaluator())->evaluate($cases, $researcher, defaultK: 3);

    expect($report['total'])->toBe(5)
        ->and($report['recall_at_k'])->toBeGreaterThanOrEqual(0.90)
        ->and($report['mrr'])->toBeGreaterThanOrEqual(0.80)
        ->and($report['leakage_count'])->toBe(0);
});

<?php

use App\Ai\Tools\SemanticArchiveSearchTool;
use App\Enums\UserRole;
use App\Models\Book;
use App\Models\ContentChunk;
use App\Models\ContentNode;
use App\Models\User;
use App\Services\Ai\Rag\ArchiveIndexingService;
use App\Services\Ai\Rag\HybridRagSearchService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Ai\Embeddings;
use Laravel\Ai\Prompts\EmbeddingsPrompt;
use Laravel\Ai\Tools\Request;

uses(RefreshDatabase::class);

function deterministicTestVector(string $text): array
{
    $vec = array_fill(0, 1536, 0.0);

    if (str_contains($text, 'الوضوء') || str_contains($text, 'الطهارة') || str_contains($text, 'الصلاة')) {
        $vec[0] = 0.98;
        $vec[1] = 0.10;
    } elseif (str_contains($text, 'الفلك') || str_contains($text, 'الكواكب') || str_contains($text, 'النجوم')) {
        $vec[2] = 0.98;
        $vec[3] = 0.10;
    } else {
        $vec[4] = 0.90;
    }

    return $vec;
}

test('archive indexing service chunks, embeds to pgvector, and skips unchanged content', function () {
    Embeddings::fake(function (EmbeddingsPrompt $prompt) {
        return array_map(fn (string $input) => deterministicTestVector($input), $prompt->inputs);
    });

    $book = Book::factory()->create(['title' => 'فقه العبادات', 'status' => 'published']);
    $node = ContentNode::create([
        'entity_type' => $book->getMorphClass(),
        'entity_id' => $book->id,
        'title' => 'باب الوضوء',
        'slug' => 'bab-wudu',
        'content' => '<p>شروط الوضوء والطهارة للصلاة في المذهب الشافعي.</p>',
    ]);

    $indexer = new ArchiveIndexingService();

    $countFirst = $indexer->indexNode($node);
    expect($countFirst)->toBe(1)
        ->and(ContentChunk::where('content_node_id', $node->id)->count())->toBe(1);

    // إعادة الفهرسة لنفس المحتوى يجب أن تتخطى استدعاء التضمين لتوفير التكلفة
    $countSecond = $indexer->indexNode($node);
    expect($countSecond)->toBe(0);
});

test('hybrid rag search combines pgvector and arabic tsvector and enforces visibility', function () {
    Embeddings::fake(function (EmbeddingsPrompt $prompt) {
        return array_map(fn (string $input) => deterministicTestVector($input), $prompt->inputs);
    });

    $researcher = User::factory()->create(['role' => UserRole::RESEARCHER]);
    $editor = User::factory()->create(['role' => UserRole::EDITOR]);

    $publishedBook = Book::factory()->create(['title' => 'الموسوعة الجامعة', 'status' => 'published']);
    $draftBook = Book::factory()->create(['title' => 'تحقيق سري في الوضوء', 'status' => 'draft']);

    $pubWudu = ContentNode::create([
        'entity_type' => $publishedBook->getMorphClass(),
        'entity_id' => $publishedBook->id,
        'title' => 'فصل الطهارة',
        'slug' => 'tahara',
        'content' => '<p>فروض الوضوء وكيفيته للصلاة بالماء الطهور.</p>',
    ]);

    $pubAstronomy = ContentNode::create([
        'entity_type' => $publishedBook->getMorphClass(),
        'entity_id' => $publishedBook->id,
        'title' => 'فصل مواقيت النجوم',
        'slug' => 'astronomy',
        'content' => '<p>حساب الكواكب والنجوم في علم الفلك القديم.</p>',
    ]);

    $draftWudu = ContentNode::create([
        'entity_type' => $draftBook->getMorphClass(),
        'entity_id' => $draftBook->id,
        'title' => 'مسودة الوضوء',
        'slug' => 'draft-wudu',
        'content' => '<p>تفاصيل الطهارة والوضوء في المسودة غير المنشورة.</p>',
    ]);

    $indexer = new ArchiveIndexingService();
    $indexer->indexNode($pubWudu);
    $indexer->indexNode($pubAstronomy);
    $indexer->indexNode($draftWudu);

    $rag = new HybridRagSearchService();

    // الباحث العام يرى المنشور فقط وتتطابق النتيجة بالمسارين الدلالي والنصي معاً
    $publicResults = $rag->search('ما أحكام الطهارة والوضوء؟', $researcher);
    expect($publicResults)->toHaveCount(1)
        ->and($publicResults->first()['content_node_id'])->toBe($pubWudu->id)
        ->and($publicResults->first()['matched_by'])->toContain('vector')
        ->and($publicResults->first()['matched_by'])->toContain('lexical');

    // المحرر يرى المنشور والمسودة معاً
    $editorResults = $rag->search('الوضوء', $editor);
    expect($editorResults)->toHaveCount(2);

    // اختبار أداة الوكيل SemanticArchiveSearchTool
    $toolJson = json_decode((string) (new SemanticArchiveSearchTool($researcher))->handle(
        new Request(['query' => 'الكواكب والنجوم'])
    ), true);

    expect($toolJson['count'])->toBe(1)
        ->and($toolJson['results'][0]['node_slug'])->toBe('astronomy');
});

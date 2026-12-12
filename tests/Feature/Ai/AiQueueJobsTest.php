<?php

use App\Ai\Agents\EntityCatalogingAgent;
use App\Enums\UserRole;
use App\Jobs\Ai\IndexContentNodeJob;
use App\Jobs\Ai\IndexEntityArchiveJob;
use App\Jobs\Ai\RunEntityCatalogingJob;
use App\Models\Activity;
use App\Models\Book;
use App\Models\ContentChunk;
use App\Models\ContentNode;
use App\Models\User;
use App\Services\Ai\Rag\ArchiveIndexingService;
use App\Services\AiAccessService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Laravel\Ai\Embeddings;
use Laravel\Ai\Prompts\EmbeddingsPrompt;

uses(RefreshDatabase::class);

test('index entity archive job fans out per content node to ai queue', function () {
    Queue::fake();

    $book = Book::factory()->create(['status' => 'published']);
    $node1 = ContentNode::create([
        'entity_type' => $book->getMorphClass(),
        'entity_id' => $book->id,
        'title' => 'الباب الأول',
        'content' => '<p>نص الفصل الأول</p>',
    ]);
    $node2 = ContentNode::create([
        'entity_type' => $book->getMorphClass(),
        'entity_id' => $book->id,
        'title' => 'الباب الثاني',
        'content' => '<p>نص الفصل الثاني</p>',
    ]);

    (new IndexEntityArchiveJob($book->getMorphClass(), $book->id))->handle();

    Queue::assertPushedOn('ai', IndexContentNodeJob::class, fn ($job) => $job->nodeId === $node1->id);
    Queue::assertPushedOn('ai', IndexContentNodeJob::class, fn ($job) => $job->nodeId === $node2->id);
});

test('index content node job indexes chunks into postgresql and skips missing nodes', function () {
    Embeddings::fake(function (EmbeddingsPrompt $prompt) {
        return array_map(fn () => Embeddings::fakeEmbedding(1536), $prompt->inputs);
    });

    $book = Book::factory()->create(['status' => 'published']);
    $node = ContentNode::create([
        'entity_type' => $book->getMorphClass(),
        'entity_id' => $book->id,
        'title' => 'فصل في العلم',
        'content' => '<p>طلب العلم فريضة ومنهجه التحقيق والتثبت.</p>',
    ]);

    (new IndexContentNodeJob($node->id))->handle(app(ArchiveIndexingService::class));

    expect(ContentChunk::where('content_node_id', $node->id)->count())->toBe(1);

    // التأكد من عدم فشل المهمة إذا حُذفت العقدة قبل التشغيل
    (new IndexContentNodeJob('00000000-0000-0000-0000-000000000000'))->handle(app(ArchiveIndexingService::class));
});

test('content node observer cleans chunks on delete and dispatches only when auto_index enabled', function () {
    Queue::fake();

    config(['ai.rag.auto_index' => false]);
    $book = Book::factory()->create(['status' => 'published']);
    $node = ContentNode::create([
        'entity_type' => $book->getMorphClass(),
        'entity_id' => $book->id,
        'title' => 'عقدة صامتة',
        'content' => '<p>محتوى أولي</p>',
    ]);

    Queue::assertNothingPushed();

    // تفعيل الفهرسة التلقائية وتعديل النص
    config(['ai.rag.auto_index' => true]);
    $node->update(['content' => '<p>محتوى محدّث يستدعي إعادة الفهرسة</p>']);

    Queue::assertPushedOn('ai', IndexContentNodeJob::class, fn ($job) => $job->nodeId === $node->id);

    // محاكاة وجود مقطع ثم حذف العقدة والتأكد من تنظيف المقاطع تلقائياً
    ContentChunk::create([
        'content_node_id' => $node->id,
        'entity_type' => $book->getMorphClass(),
        'entity_id' => $book->id,
        'chunk_index' => 0,
        'content' => 'نص تجريبي',
        'normalized_content' => 'نص تجريبي',
        'content_hash' => hash('sha256', 'test'),
    ]);

    $node->delete();
    expect(ContentChunk::where('content_node_id', $node->id)->count())->toBe(0);
});

test('run entity cataloging job records structured suggestions in activities and rechecks authorization', function () {
    $cataloger = User::factory()->create(['role' => UserRole::CATALOGER, 'is_active' => true]);
    $frozenCataloger = User::factory()->create(['role' => UserRole::CATALOGER, 'is_active' => false]);
    $book = Book::factory()->create(['title' => 'المقدمة الفقهية', 'status' => 'draft']);

    EntityCatalogingAgent::fake([
        [
            'summary' => 'مقدمة في أصول الفقه ومقاصد الشريعة.',
            'suggested_categories' => ['أصول الفقه'],
            'suggested_topics' => ['المقاصد'],
            'suggested_tags' => ['فقه', 'أصول'],
            'detected_madhab' => 'المالكي',
            'detected_century' => '8 هـ',
            'confidence' => 'high',
        ],
    ]);

    (new RunEntityCatalogingJob($cataloger->id, $book->getMorphClass(), $book->id))
        ->handle(app(AiAccessService::class));

    $activity = Activity::where('entity_id', $book->id)
        ->where('activity_type', 'ai_cataloging_suggestion')
        ->first();

    expect($activity)->not->toBeNull()
        ->and($activity->user_id)->toBe($cataloger->id)
        ->and($activity->changes['detected_madhab'])->toBe('المالكي');

    // إذا تم تجميد المفهرس قبل تشغيل المهمة تُرفض فوراً
    expect(fn () => (new RunEntityCatalogingJob($frozenCataloger->id, $book->getMorphClass(), $book->id))
        ->handle(app(AiAccessService::class)))
        ->toThrow(AuthorizationException::class);
});

test('artisan command schedules archive indexing and persists job in postgresql jobs table', function () {
    $book = Book::factory()->create(['slug' => 'queued-book', 'status' => 'published']);

    // اختبار الجدولة الفعلية على اتصال database (PostgreSQL)
    config(['queue.default' => 'database']);

    $this->artisan('ai:index-archive', ['type' => 'book', '--slug' => 'queued-book'])
        ->assertExitCode(0);

    expect(DB::table('jobs')->where('queue', 'ai')->count())->toBe(1);
});

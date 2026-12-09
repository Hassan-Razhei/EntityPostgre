<?php

use App\Ai\Agents\EntityCatalogingAgent;
use App\Ai\Agents\HeritageTextStructuringAgent;
use App\Enums\UserRole;
use App\Models\Book;
use App\Models\ContentNode;
use App\Models\User;
use App\Services\Ai\Text\ContentNodeTextExtractor;
use App\Services\Ai\Text\TiptapDocumentBuilder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('entity cataloging agent enforces curation role and returns structured metadata', function () {
    $researcher = User::factory()->create(['role' => UserRole::RESEARCHER]);
    $cataloger = User::factory()->create(['role' => UserRole::CATALOGER]);
    $book = Book::factory()->create(['title' => 'المجموع شرح المهذب', 'status' => 'draft']);

    EntityCatalogingAgent::fake([
        [
            'summary' => 'كتاب فقهي جامع في الفقه الشافعي المقارن.',
            'suggested_categories' => ['الفقه الإسلامي'],
            'suggested_topics' => ['الطهارة', 'الصلاة'],
            'suggested_tags' => ['شافعية', 'فقه مقارن'],
            'detected_madhab' => 'الشافعي',
            'detected_century' => '7 هـ',
            'confidence' => 'high',
        ],
    ]);

    expect(fn () => (new EntityCatalogingAgent($researcher, $book))
        ->prompt('فهرس هذا الكتاب'))
        ->toThrow(AuthorizationException::class);

    $response = (new EntityCatalogingAgent($cataloger, $book))
        ->prompt('فهرس هذا الكتاب');

    expect($response['summary'])->toBe('كتاب فقهي جامع في الفقه الشافعي المقارن.')
        ->and($response['suggested_categories'])->toBe(['الفقه الإسلامي'])
        ->and($response['detected_madhab'])->toBe('الشافعي')
        ->and($response['confidence'])->toBe('high');
});

test('heritage text structuring agent enforces studio access and builds valid tiptap document', function () {
    $cataloger = User::factory()->create(['role' => UserRole::CATALOGER]);
    $transcriber = User::factory()->create(['role' => UserRole::TRANSCRIBER]);
    $book = Book::factory()->create(['title' => 'البيان التراثي', 'status' => 'draft']);

    HeritageTextStructuringAgent::fake([
        [
            'blocks' => [
                ['type' => 'heading', 'text' => 'باب طلب العلم', 'level' => 2],
                ['type' => 'paragraph', 'text' => 'العلم أساس العمل الصالح.'],
                ['type' => 'quranicVerse', 'text' => 'قُلْ هَلْ يَسْتَوِي الَّذِينَ يَعْلَمُونَ وَالَّذِينَ لَا يَعْلَمُونَ', 'surah' => 'الزمر', 'ayah' => '9'],
                ['type' => 'heritagePoetry', 'text' => 'تعلم فليس المرء يولد عالماً', 'sadr' => 'تعلم فليس المرء يولد عالماً', 'ajuz' => 'وليس أخو علم كمن هو جاهل', 'poet' => 'حكيم'],
            ],
        ],
    ]);

    expect(fn () => (new HeritageTextStructuringAgent($cataloger, $book))
        ->prompt('نسّق هذا النص'))
        ->toThrow(AuthorizationException::class);

    $response = (new HeritageTextStructuringAgent($transcriber, $book))
        ->prompt('نسّق هذا النص');

    $tiptapDoc = (new TiptapDocumentBuilder())->fromStructuredBlocks($response['blocks']);

    expect($tiptapDoc['type'])->toBe('doc')
        ->and($tiptapDoc['content'])->toHaveCount(4)
        ->and($tiptapDoc['content'][2]['type'])->toBe('quranicVerse')
        ->and($tiptapDoc['content'][3]['type'])->toBe('heritagePoetry');

    // التحقق من تكامل المخرج مع مستخرج النصوص من المرحلة 6
    $node = ContentNode::create([
        'entity_type' => $book->getMorphClass(),
        'entity_id' => $book->id,
        'title' => 'باب طلب العلم',
        'content_json' => $tiptapDoc,
    ]);

    $extracted = (new ContentNodeTextExtractor())->extract($node);
    expect($extracted)->toContain('## باب طلب العلم')
        ->and($extracted)->toContain('﴿قُلْ هَلْ يَسْتَوِي الَّذِينَ يَعْلَمُونَ وَالَّذِينَ لَا يَعْلَمُونَ﴾ [سورة الزمر آية 9]')
        ->and($extracted)->toContain('[شعر (حكيم)]: تعلم فليس المرء يولد عالماً *** وليس أخو علم كمن هو جاهل');
});

test('structured agents validate schema with default fake generator', function () {
    $cataloger = User::factory()->create(['role' => UserRole::CATALOGER]);
    $editor = User::factory()->create(['role' => UserRole::EDITOR]);

    EntityCatalogingAgent::fake();
    $catResponse = (new EntityCatalogingAgent($cataloger))->prompt('فهرسة تلقائية');
    expect($catResponse->structured)->toBeArray()
        ->and($catResponse->structured)->toHaveKeys(['summary', 'suggested_categories', 'confidence']);

    HeritageTextStructuringAgent::fake();
    $textResponse = (new HeritageTextStructuringAgent($editor))->prompt('تنسيق تلقائي');
    expect($textResponse->structured)->toBeArray()
        ->and($textResponse->structured)->toHaveKey('blocks');
});

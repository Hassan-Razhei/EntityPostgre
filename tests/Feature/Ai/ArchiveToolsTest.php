<?php

use App\Ai\Agents\ArchiveResearchAgent;
use App\Ai\Tools\GetEntityDetailsTool;
use App\Ai\Tools\ReadContentNodeTool;
use App\Ai\Tools\SearchArchiveEntitiesTool;
use App\Ai\Tools\SearchArchiveTaxonomyTool;
use App\Enums\UserRole;
use App\Models\Audio;
use App\Models\Author;
use App\Models\Book;
use App\Models\ContentNode;
use App\Models\Manuscript;
use App\Models\User;
use App\Models\Video;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Ai\Tools\Request;

uses(RefreshDatabase::class);

test('search archive entities tool enforces visibility by user role', function () {
    $researcher = User::factory()->create(['role' => UserRole::RESEARCHER]);
    $editor = User::factory()->create(['role' => UserRole::EDITOR]);

    Book::factory()->create(['title' => 'الرسالة في الأصول', 'status' => 'published']);
    Manuscript::factory()->create(['title' => 'مخطوطة الرسالة النادرة', 'status' => 'draft', 'catalog_number' => 'MS-999']);

    $publicResult = json_decode((string) (new SearchArchiveEntitiesTool($researcher))->handle(
        new Request(['query' => 'الرسالة', 'type' => 'all'])
    ), true);

    expect($publicResult['count'])->toBe(1)
        ->and($publicResult['results'][0]['title'])->toBe('الرسالة في الأصول');

    $editorResult = json_decode((string) (new SearchArchiveEntitiesTool($editor))->handle(
        new Request(['query' => 'الرسالة', 'type' => 'all'])
    ), true);

    expect($editorResult['count'])->toBe(2);
});

test('get entity details tool returns metadata and toc while blocking drafts for general users', function () {
    $researcher = User::factory()->create(['role' => UserRole::RESEARCHER]);
    $editor = User::factory()->create(['role' => UserRole::EDITOR]);

    $author = Author::factory()->create(['name' => 'الإمام الشافعي', 'madhab' => 'الشافعي']);
    $manuscript = Manuscript::factory()->create([
        'title' => 'مخطوطة الأم',
        'status' => 'draft',
        'catalog_number' => 'MS-101',
        'scribe' => 'محمد الناسخ',
    ]);
    $manuscript->authors()->attach($author->id);

    ContentNode::create([
        'entity_type' => $manuscript->getMorphClass(),
        'entity_id' => $manuscript->id,
        'title' => 'اللوحة الأولى',
        'slug' => 'folio-1',
        'folio_number' => '1أ',
    ]);

    $denied = json_decode((string) (new GetEntityDetailsTool($researcher))->handle(
        new Request(['type' => 'manuscript', 'identifier' => $manuscript->slug])
    ), true);

    expect($denied)->toHaveKey('error');

    $allowed = json_decode((string) (new GetEntityDetailsTool($editor))->handle(
        new Request(['type' => 'manuscript', 'identifier' => $manuscript->slug])
    ), true);

    expect($allowed['title'])->toBe('مخطوطة الأم')
        ->and($allowed['manuscript_meta']['catalog_number'])->toBe('MS-101')
        ->and($allowed['authors'][0]['name'])->toBe('الإمام الشافعي')
        ->and($allowed['toc'][0]['folio_number'])->toBe('1أ');
});

test('read content node tool scopes access, navigates hierarchy, and truncates safely', function () {
    $researcher = User::factory()->create(['role' => UserRole::RESEARCHER]);
    $editor = User::factory()->create(['role' => UserRole::EDITOR]);

    $draftBook = Book::factory()->create(['title' => 'كتاب قيد التحقيق', 'status' => 'draft']);
    $chapter = ContentNode::create([
        'entity_type' => $draftBook->getMorphClass(),
        'entity_id' => $draftBook->id,
        'title' => 'الباب الأول',
        'slug' => 'bab-1',
        'content' => '<p>'.str_repeat('نص تراثي محقق ', 50).'</p>',
        'is_manually_edited' => true,
    ]);

    $denied = json_decode((string) (new ReadContentNodeTool($researcher))->handle(
        new Request(['node_id' => $chapter->id])
    ), true);

    expect($denied)->toHaveKey('error');

    $allowed = json_decode((string) (new ReadContentNodeTool($editor))->handle(
        new Request([
            'entity_type' => 'book',
            'entity_slug' => $draftBook->slug,
            'node_slug' => 'bab-1',
            'max_chars' => 250,
        ])
    ), true);

    expect($allowed['title'])->toBe('الباب الأول')
        ->and($allowed['is_manually_edited'])->toBeTrue()
        ->and($allowed['truncated'])->toBeTrue()
        ->and(mb_strlen($allowed['text']))->toBeLessThanOrEqual(250);
});

test('search archive taxonomy tool scopes author works by visibility', function () {
    $researcher = User::factory()->create(['role' => UserRole::RESEARCHER]);
    $editor = User::factory()->create(['role' => UserRole::EDITOR]);

    $author = Author::factory()->create(['name' => 'النووي', 'madhab' => 'الشافعي', 'century_lived' => '7 هـ']);
    $published = Book::factory()->create(['title' => 'المجموع المنشور', 'status' => 'published']);
    $draft = Book::factory()->create(['title' => 'تحقيق قيد العمل', 'status' => 'draft']);

    $author->books()->attach([$published->id, $draft->id]);

    $publicResult = json_decode((string) (new SearchArchiveTaxonomyTool($researcher))->handle(
        new Request(['kind' => 'author', 'query' => 'الشافعي'])
    ), true);

    expect($publicResult['count'])->toBe(1)
        ->and($publicResult['results'][0]['visible_works']['books'])->toHaveCount(1)
        ->and($publicResult['results'][0]['visible_works']['books'][0]['title'])->toBe('المجموع المنشور');

    $editorResult = json_decode((string) (new SearchArchiveTaxonomyTool($editor))->handle(
        new Request(['kind' => 'author', 'query' => 'الشافعي'])
    ), true);

    expect($editorResult['results'][0]['visible_works']['books'])->toHaveCount(2);
});

test('archive research agent exposes all four tools and runs with fake', function () {
    $editor = User::factory()->create(['role' => UserRole::EDITOR]);
    $agent = (new ArchiveResearchAgent)->forUser($editor);

    expect(iterator_to_array($agent->tools()))->toHaveCount(5);

    ArchiveResearchAgent::fake(['تم البحث في الأرشيف.']);
    $response = $agent->prompt('ابحث عن كتب الشافعي');

    expect((string) $response)->toBe('تم البحث في الأرشيف.');
});

test('search archive entities tool finds manuscripts by work code and media by event code', function () {
    $editor = User::factory()->create(['role' => UserRole::EDITOR]);

    $manuscript = Manuscript::factory()->create([
        'title' => 'مخطوطة رمز المصنف',
        'work_code' => 'WK-TOOL-001',
        'copy_symbol' => 'CP-TOOL-MS',
        'status' => 'published',
    ]);

    $audio = Audio::factory()->create([
        'title' => 'تسجيل رمز الحدث',
        'event_code' => 'EV-TOOL-AUD',
        'copy_symbol' => 'CP-TOOL-AU',
        'status' => 'published',
    ]);

    $video = Video::factory()->create([
        'title' => 'مرئي رمز الحدث',
        'event_code' => 'EV-TOOL-VID',
        'copy_symbol' => 'CP-TOOL-VD',
        'status' => 'published',
    ]);

    $manuscriptResult = json_decode((string) (new SearchArchiveEntitiesTool($editor))->handle(
        new Request(['query' => 'WK-TOOL-001', 'type' => 'manuscript'])
    ), true);

    expect($manuscriptResult['count'])->toBe(1)
        ->and($manuscriptResult['results'][0]['id'])->toBe($manuscript->id);

    $manuscriptByCopyResult = json_decode((string) (new SearchArchiveEntitiesTool($editor))->handle(
        new Request(['query' => 'CP-TOOL-MS', 'type' => 'manuscript'])
    ), true);

    expect($manuscriptByCopyResult['count'])->toBe(1)
        ->and($manuscriptByCopyResult['results'][0]['id'])->toBe($manuscript->id);

    $audioResult = json_decode((string) (new SearchArchiveEntitiesTool($editor))->handle(
        new Request(['query' => 'EV-TOOL-AUD', 'type' => 'audio'])
    ), true);

    expect($audioResult['count'])->toBe(1)
        ->and($audioResult['results'][0]['id'])->toBe($audio->id);

    $videoResult = json_decode((string) (new SearchArchiveEntitiesTool($editor))->handle(
        new Request(['query' => 'EV-TOOL-VID', 'type' => 'video'])
    ), true);

    expect($videoResult['count'])->toBe(1)
        ->and($videoResult['results'][0]['id'])->toBe($video->id);
});

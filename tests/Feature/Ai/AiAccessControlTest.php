<?php

use App\Ai\Agents\ArchiveResearchAgent;
use App\Enums\UserRole;
use App\Models\Book;
use App\Models\ContentNode;
use App\Models\User;
use App\Services\AiAccessService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('frozen user cannot view entities or prompt agent', function () {
    $frozenEditor = User::factory()->create([
        'role' => UserRole::EDITOR,
        'is_active' => false,
    ]);

    $publishedBook = Book::factory()->create(['status' => 'published']);
    $access = new AiAccessService();

    expect($access->canViewEntity($frozenEditor, $publishedBook))->toBeFalse();
    expect($access->scopeVisibleEntities(Book::query(), $frozenEditor)->count())->toBe(0);

    ArchiveResearchAgent::fake(['لن تصل هذه الاستجابة']);

    expect(fn () => (new ArchiveResearchAgent(entity: $publishedBook))
        ->forUser($frozenEditor)
        ->prompt('لخص الكتاب'))
        ->toThrow(AuthorizationException::class);
});

test('guests and general researchers only see published entities and nodes', function () {
    $researcher = User::factory()->create(['role' => UserRole::RESEARCHER]);
    $draftBook = Book::factory()->create(['status' => 'draft']);
    $publishedBook = Book::factory()->create(['status' => 'published']);

    $draftNode = ContentNode::create([
        'entity_type' => $draftBook->getMorphClass(),
        'entity_id' => $draftBook->id,
        'title' => 'فصل مسودة',
        'content' => '<p>محتوى مسودة غير منشور</p>',
    ]);

    $publishedNode = ContentNode::create([
        'entity_type' => $publishedBook->getMorphClass(),
        'entity_id' => $publishedBook->id,
        'title' => 'فصل منشور',
        'content' => '<p>محتوى منشور للعامة</p>',
    ]);

    $access = new AiAccessService();

    // التحقق من نطاق الكيانات والعقد للباحث العام والزائر
    expect($access->canViewEntity(null, $draftBook))->toBeFalse();
    expect($access->canViewEntity(null, $publishedBook))->toBeTrue();
    expect($access->canViewEntity($researcher, $draftBook))->toBeFalse();
    expect($access->canViewEntity($researcher, $publishedBook))->toBeTrue();

    expect($access->scopeVisibleEntities(Book::query(), $researcher)->pluck('id')->all())
        ->toBe([$publishedBook->id]);

    expect($access->scopeVisibleNodes(ContentNode::query(), $researcher)->pluck('id')->all())
        ->toBe([$publishedNode->id]);

    expect($access->canViewNode($researcher, $draftNode))->toBeFalse();
    expect($access->canViewNode($researcher, $publishedNode))->toBeTrue();

    // منع الباحث العام من استخدام الوكيل على كتاب مسودة أو بوضع الاستوديو
    ArchiveResearchAgent::fake(['استجابة افتراضية']);

    expect(fn () => (new ArchiveResearchAgent(entity: $draftBook))
        ->forUser($researcher)
        ->prompt('اشرح هذا الكتاب'))
        ->toThrow(AuthorizationException::class);

    expect(fn () => (new ArchiveResearchAgent(entity: $publishedBook, requiresStudio: true))
        ->forUser($researcher)
        ->prompt('حرر هذا الفصل'))
        ->toThrow(AuthorizationException::class);
});

test('studio roles and verified researchers can access draft entities and nodes with proper edit and publish boundaries', function () {
    $verifiedResearcher = User::factory()->create(['role' => UserRole::VERIFIED_RESEARCHER]);
    $editor = User::factory()->create(['role' => UserRole::EDITOR]);
    $chiefEditor = User::factory()->create(['role' => UserRole::CHIEF_EDITOR]);

    $draftBook = Book::factory()->create(['status' => 'draft']);
    $manualNode = ContentNode::create([
        'entity_type' => $draftBook->getMorphClass(),
        'entity_id' => $draftBook->id,
        'title' => 'فصل محقق يدوياً',
        'content' => '<p>نص محقق</p>',
        'is_manually_edited' => true,
    ]);

    $access = new AiAccessService();

    // القراءة في النطاق المقيد
    expect($access->canViewEntity($verifiedResearcher, $draftBook))->toBeTrue();
    expect($access->scopeVisibleNodes(ContentNode::query(), $verifiedResearcher)->pluck('id')->all())
        ->toBe([$manualNode->id]);

    // حدود التعديل والنشر
    expect($access->canEditEntity($verifiedResearcher, $draftBook))->toBeFalse();
    expect($access->canEditEntity($editor, $draftBook))->toBeTrue();
    expect($access->canPublishEntity($editor, $draftBook))->toBeFalse();
    expect($access->canPublishEntity($chiefEditor, $draftBook))->toBeTrue();

    // رصد حماية التعديل اليدوي للمرحلة 11
    expect($access->requiresApprovalForNode($manualNode))->toBeTrue();

    // الوكيل بوضع الاستوديو مسموح للمحرر
    ArchiveResearchAgent::fake(['تم فحص المسودة بنجاح.']);

    $response = (new ArchiveResearchAgent(entity: $draftBook, requiresStudio: true))
        ->forUser($editor)
        ->prompt('راجع هذه المسودة');

    expect((string) $response)->toBe('تم فحص المسودة بنجاح.');
});

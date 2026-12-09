<?php

use App\Ai\Agents\ArchiveResearchAgent;
use App\Models\Book;
use App\Models\User;
use App\Services\AiConversationService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('conversation memory persists real rows in postgresql, loads history, and scopes by user and entity', function () {
    $owner = User::factory()->create();
    $otherUser = User::factory()->create();
    $book = Book::factory()->create();

    ArchiveResearchAgent::fake([
        'يتناول الباب الأول مقدمة الكتاب.',
        'نعم، وفيه تعريف المصطلحات.',
    ]);

    $first = (new ArchiveResearchAgent())
        ->forUser($owner)
        ->prompt('ما موضوع الباب الأول؟');

    expect($first->conversationId)->not->toBeNull();
    $conversationId = $first->conversationId;

    $service = new AiConversationService();

    // ربط المحادثة بسياق الكتاب والعقدة
    expect($service->attachEntityContext($conversationId, $owner, $book, 'chapter-1'))->toBeTrue();

    // تحميل الذاكرة مباشرة عبر الوكيل من PostgreSQL
    $agent = (new ArchiveResearchAgent())->continue($conversationId, as: $owner);
    expect($agent->messages())->toHaveCount(2);

    // متابعة آخر محادثة للمستخدم تلقائياً
    $resumed = (new ArchiveResearchAgent())->continueLastConversation($owner);
    expect($resumed->currentConversation())->toBe($conversationId);

    $second = $resumed->prompt('هل يحتوي على تعريف المصطلحات؟');
    expect((string) $second)->toBe('نعم، وفيه تعريف المصطلحات.');
    expect((new ArchiveResearchAgent())->continue($conversationId, as: $owner)->messages())->toHaveCount(4);

    // جلب محادثات الكتاب للمالك
    $ownedList = $service->listForUser($owner, $book);
    expect($ownedList)->toHaveCount(1)
        ->and($ownedList->first()->node_slug)->toBe('chapter-1');

    expect($service->messagesForUser($owner, $conversationId))->toHaveCount(4);

    // منع المستخدم الآخر من الوصول للمحادثة أو تعديل سياقها
    expect($service->findOwnedConversation($otherUser, $conversationId))->toBeNull();
    expect($service->messagesForUser($otherUser, $conversationId))->toBeNull();
    expect($service->attachEntityContext($conversationId, $otherUser, $book))->toBeFalse();
});

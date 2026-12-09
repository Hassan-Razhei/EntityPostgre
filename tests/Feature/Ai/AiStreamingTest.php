<?php

use App\Ai\Agents\ArchiveResearchAgent;
use App\Ai\Agents\StudioEditorAgent;
use App\Enums\UserRole;
use App\Models\Book;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

test('guest cannot access ai stream endpoint', function () {
    $this->post('/api/ai/stream', ['prompt' => 'مرحباً'])
        ->assertRedirect('/login');
});

test('frozen user or unauthorized researcher is blocked before opening sse stream', function () {
    $frozenUser = User::factory()->create(['role' => UserRole::EDITOR, 'is_active' => false]);
    $researcher = User::factory()->create(['role' => UserRole::RESEARCHER]);

    $draftBook = Book::factory()->create(['title' => 'مسودة سرية', 'status' => 'draft']);
    $publishedBook = Book::factory()->create(['title' => 'كتاب منشور', 'status' => 'published']);

    $this->actingAs($frozenUser)
        ->postJson('/api/ai/stream', ['prompt' => 'مرحباً'])
        ->assertStatus(403);

    $this->actingAs($researcher)
        ->postJson('/api/ai/stream', [
            'prompt' => 'لخص المسودة',
            'entity_type' => 'book',
            'entity_slug' => $draftBook->slug,
        ])
        ->assertStatus(403);

    $this->actingAs($researcher)
        ->postJson('/api/ai/stream', [
            'prompt' => 'حرر الكتاب',
            'entity_type' => 'book',
            'entity_slug' => $publishedBook->slug,
            'studio_mode' => true,
        ])
        ->assertStatus(403);
});

test('authorized user receives valid sse stream and attaches entity context', function () {
    $editor = User::factory()->create(['role' => UserRole::EDITOR]);
    $otherUser = User::factory()->create(['role' => UserRole::EDITOR]);
    $book = Book::factory()->create(['title' => 'الأم للشافعي', 'status' => 'published']);

    StudioEditorAgent::fake([
        'هذا ملخص مبدئي بالبث المباشر.',
    ]);

    $response = $this->actingAs($editor)
        ->post('/api/ai/stream', [
            'prompt' => 'لخص الباب الأول',
            'entity_type' => 'book',
            'entity_slug' => $book->slug,
            'node_slug' => 'bab-1',
            'studio_mode' => true,
        ]);

    $response->assertStatus(200);
    expect($response->headers->get('Content-Type'))->toContain('text/event-stream');
    expect($response->headers->get('X-Accel-Buffering'))->toBe('no');

    $body = $response->streamedContent();

    expect($body)->toContain('"type":"stream_start"')
        ->and($body)->toContain('"type":"text_delta"')
        ->and($body)->toContain('"type":"stream_end"')
        ->and($body)->toContain('"type":"conversation_meta"')
        ->and($body)->toContain('data: [DONE]');

    $conversation = DB::table('agent_conversations')
        ->where('participant_id', $editor->id)
        ->first();

    expect($conversation)->not->toBeNull()
        ->and($conversation->entity_id)->toBe($book->id)
        ->and($conversation->node_slug)->toBe('bab-1');

    // منع مستخدم آخر من متابعة المحادثة أو قراءة رسائلها
    $this->actingAs($otherUser)
        ->postJson('/api/ai/stream', [
            'prompt' => 'متابعة غير مصرح بها',
            'conversation_id' => $conversation->id,
        ])
        ->assertStatus(403);

    $this->actingAs($otherUser)
        ->getJson("/api/ai/conversations/{$conversation->id}/messages")
        ->assertStatus(403);

    // المالك يستطيع استعراض محادثات الكتاب ورسائلها
    $this->actingAs($editor)
        ->getJson("/api/ai/conversations?entity_type=book&entity_slug={$book->slug}")
        ->assertStatus(200)
        ->assertJsonCount(1, 'conversations');

    $this->actingAs($editor)
        ->getJson("/api/ai/conversations/{$conversation->id}/messages")
        ->assertStatus(200)
        ->assertJsonCount(2, 'messages');
});

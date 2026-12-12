<?php

namespace Tests\Feature\Studio;

use App\Exceptions\StudioLockConflictException;
use App\Models\Book;
use App\Models\ContentNode;
use App\Models\User;
use App\Services\Studio\DocumentLockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Tests\TestCase;

class DocumentLockTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_document_lock_can_be_acquired_and_extended_by_the_same_user(): void
    {
        $user = User::factory()->editor()->create();
        $book = Book::factory()->create();
        $service = app(DocumentLockService::class);

        $first = $service->acquire('book', $book->id, $user->id);
        $second = $service->acquire('book', $book->id, $user->id);

        $this->assertSame($first['lock_token'], $second['lock_token']);
        $this->assertSame('document', $second['scope']);
        $this->assertDatabaseHas('document_locks', [
            'entity_type' => 'book',
            'entity_id' => $book->id,
            'user_id' => $user->id,
        ]);
    }

    public function test_another_user_cannot_acquire_a_held_document_lock(): void
    {
        $owner = User::factory()->editor()->create();
        $other = User::factory()->editor()->create();
        $book = Book::factory()->create();
        $service = app(DocumentLockService::class);

        $service->acquire('book', $book->id, $owner->id);

        try {
            $service->acquire('book', $book->id, $other->id);
            $this->fail('Expected a document lock conflict.');
        } catch (StudioLockConflictException $exception) {
            $this->assertSame(423, $exception->getCode());
            $this->assertSame($owner->id, $exception->lockedBy);
        }
    }

    public function test_heartbeat_and_release_require_the_matching_token(): void
    {
        $user = User::factory()->editor()->create();
        $book = Book::factory()->create();
        $service = app(DocumentLockService::class);
        $lock = $service->acquire('book', $book->id, $user->id);

        $this->expectException(StudioLockConflictException::class);
        $service->heartbeat('book', $book->id, $user->id, 'wrong-token');
    }

    public function test_release_removes_the_lock_and_expired_locks_are_cleaned(): void
    {
        $user = User::factory()->editor()->create();
        $book = Book::factory()->create();
        $service = app(DocumentLockService::class);
        $lock = $service->acquire('book', $book->id, $user->id);

        $service->release('book', $book->id, $user->id, $lock['lock_token']);
        $this->assertDatabaseMissing('document_locks', ['entity_id' => $book->id]);

        $service->acquire('book', $book->id, $user->id);
        DB::table('document_locks')->where('entity_id', $book->id)->update([
            'expires_at' => now()->subMinute(),
        ]);

        $this->assertSame(1, $service->cleanup());
        $this->assertDatabaseMissing('document_locks', ['entity_id' => $book->id]);
    }

    public function test_an_expired_document_lock_is_replaced_by_a_new_token(): void
    {
        $user = User::factory()->editor()->create();
        $book = Book::factory()->create();
        $service = app(DocumentLockService::class);

        $first = $service->acquire('book', $book->id, $user->id);

        DB::table('document_locks')
            ->where('entity_type', 'book')
            ->where('entity_id', $book->id)
            ->update(['expires_at' => now()->subMinute()]);

        $second = $service->acquire('book', $book->id, $user->id);

        $this->assertNotSame($first['lock_token'], $second['lock_token']);
        $this->assertSame('document', $second['scope']);
    }

    public function test_document_lock_api_acquires_and_rejects_a_second_user(): void
    {
        $owner = User::factory()->editor()->create();
        $other = User::factory()->editor()->create();
        $book = Book::factory()->create();

        $this->actingAs($owner)->postJson('/api/document-locks', [
            'entity_type' => 'book',
            'entity_id' => $book->id,
        ])->assertOk()->assertJsonStructure(['lock_token', 'expires_at', 'heartbeat_interval', 'scope']);

        $this->actingAs($other)->postJson('/api/document-locks', [
            'entity_type' => 'book',
            'entity_id' => $book->id,
        ])->assertStatus(423)->assertJsonPath('code', 'lock_conflict');
    }

    public function test_document_lock_api_heartbeats_and_releases_with_the_owned_token(): void
    {
        $user = User::factory()->editor()->create();
        $book = Book::factory()->create();

        $acquired = $this->actingAs($user)->postJson('/api/document-locks', [
            'entity_type' => 'book',
            'entity_id' => $book->id,
        ])->assertOk();

        $token = $acquired->json('lock_token');

        $this->actingAs($user)->postJson("/api/document-locks/book/{$book->id}/heartbeat", [
            'lock_token' => $token,
        ])->assertOk()->assertJsonPath('scope', 'document');

        $this->actingAs($user)->deleteJson("/api/document-locks/book/{$book->id}", [
            'lock_token' => $token,
        ])->assertNoContent();

        $this->actingAs($user)->postJson("/api/document-locks/book/{$book->id}/heartbeat", [
            'lock_token' => $token,
        ])->assertStatus(423)->assertJsonPath('code', 'lock_conflict');
    }

    public function test_document_lock_api_rejects_an_unknown_entity(): void
    {
        $user = User::factory()->editor()->create();

        $this->actingAs($user)->postJson('/api/document-locks', [
            'entity_type' => 'book',
            'entity_id' => (string) Str::uuid(),
        ])->assertNotFound();

        $this->assertDatabaseCount('document_locks', 0);
    }

    public function test_document_lock_api_enforces_the_update_gate(): void
    {
        $user = User::factory()->editor()->create();
        $book = Book::factory()->create();

        Gate::before(fn (): bool => false);

        $this->actingAs($user)->postJson('/api/document-locks', [
            'entity_type' => 'book',
            'entity_id' => $book->id,
        ])->assertForbidden();

        $this->assertDatabaseCount('document_locks', 0);
    }

    public function test_document_lock_heartbeat_requires_the_gate_but_release_stays_token_scoped(): void
    {
        $user = User::factory()->editor()->create();
        $book = Book::factory()->create();

        $token = $this->actingAs($user)->postJson('/api/document-locks', [
            'entity_type' => 'book',
            'entity_id' => $book->id,
        ])->assertOk()->json('lock_token');

        Gate::before(fn (): bool => false);

        $this->actingAs($user)->postJson("/api/document-locks/book/{$book->id}/heartbeat", [
            'lock_token' => $token,
        ])->assertForbidden();

        $this->actingAs($user)->deleteJson("/api/document-locks/book/{$book->id}", [
            'lock_token' => $token,
        ])->assertNoContent();

        $this->assertDatabaseCount('document_locks', 0);
    }

    public function test_full_view_save_rejects_a_wrong_document_lock_token(): void
    {
        $user = User::factory()->editor()->create();
        $book = Book::factory()->published()->create();
        $node = ContentNode::factory()->create([
            'entity_type' => 'book',
            'entity_id' => $book->id,
            'type' => 'chapter',
            'title' => 'فصل',
            'content_html' => '<p>old</p>',
        ]);
        $html = '<h2 class="structure-marker" data-id="'.$node->id.'">فصل</h2><p>new</p>';

        $this->acquireDocumentLock('book', $book->id, $user);

        $this->actingAs($user)->postJson("/studio/book/{$book->slug}/full/save", [
            'child_id' => 'full',
            'content' => $html,
            'html_content' => $html,
            'document_lock_token' => 'wrong-token',
        ])->assertStatus(423)->assertJsonPath('code', 'lock_conflict');

        $this->assertSame('<p>old</p>', $node->fresh()->content_html);
    }

    public function test_full_view_save_requires_a_document_lock(): void
    {
        $user = User::factory()->editor()->create();
        $book = Book::factory()->published()->create();
        $node = ContentNode::factory()->create([
            'entity_type' => 'book',
            'entity_id' => $book->id,
            'type' => 'chapter',
            'title' => 'فصل',
            'content_html' => '<p>old</p>',
        ]);
        $html = '<h2 class="structure-marker" data-id="'.$node->id.'">فصل</h2><p>new</p>';

        $this->actingAs($user)->postJson("/studio/book/{$book->slug}/full/save", [
            'child_id' => 'full',
            'content' => $html,
            'html_content' => $html,
        ])->assertStatus(423)->assertJsonPath('code', 'lock_conflict');

        $token = $this->acquireDocumentLock('book', $book->id, $user);

        $this->actingAs($user)->postJson("/studio/book/{$book->slug}/full/save", [
            'child_id' => 'full',
            'content' => $html,
            'html_content' => $html,
            'document_lock_token' => $token,
        ])->assertOk();
    }
}

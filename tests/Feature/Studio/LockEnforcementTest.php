<?php

namespace Tests\Feature\Studio;

use App\Models\Book;
use App\Models\ContentNode;
use App\Models\User;
use App\Services\Studio\StudioLockService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class LockEnforcementTest extends TestCase
{
    use DatabaseTransactions;

    #[Test]
    public function it_rejects_a_single_node_save_without_a_lock_token(): void
    {
        $user = User::factory()->editor()->create();
        $book = Book::factory()->create();
        $node = ContentNode::factory()->create([
            'entity_type' => 'book',
            'entity_id' => $book->id,
            'title' => 'فصل بلا قفل',
            'content_html' => '<p>المحتوى الأصلي</p>',
            'plain_text' => 'المحتوى الأصلي',
            'content_json' => ['type' => 'doc', 'content' => []],
        ]);

        $response = $this->actingAs($user)->postJson(
            "/studio/book/{$book->slug}/{$node->id}/save",
            [
                'child_id' => $node->id,
                'content' => '<p>محتوى مرفوض</p>',
                'html_content' => '<p>محتوى مرفوض</p>',
                'plain_text' => 'محتوى مرفوض',
            ]
        );

        $response->assertStatus(423)->assertJsonPath('code', 'lock_conflict');
    }

    #[Test]
    public function it_accepts_a_single_node_save_with_a_valid_lock_token(): void
    {
        $user = User::factory()->editor()->create();
        $book = Book::factory()->create();
        $node = ContentNode::factory()->create([
            'entity_type' => 'book',
            'entity_id' => $book->id,
            'title' => 'فصل بقفل',
            'content_html' => '<p>المحتوى الأصلي</p>',
            'plain_text' => 'المحتوى الأصلي',
            'content_json' => ['type' => 'doc', 'content' => []],
        ]);

        $lock = (new StudioLockService)->acquire($node->id, $user->id);

        $response = $this->actingAs($user)->postJson(
            "/studio/book/{$book->slug}/{$node->id}/save",
            [
                'child_id' => $node->id,
                'content' => '<p>محتوى مقبول</p>',
                'html_content' => '<p>محتوى مقبول</p>',
                'plain_text' => 'محتوى مقبول',
                'lock_token' => $lock['lock_token'],
            ]
        );

        $response->assertOk();
    }

    #[Test]
    public function it_rejects_a_book_child_save_without_a_lock_token(): void
    {
        $user = User::factory()->editor()->create();
        $book = Book::factory()->create();
        $node = ContentNode::factory()->create([
            'entity_type' => 'book',
            'entity_id' => $book->id,
            'title' => 'فصل واجهة الكتاب',
            'content_html' => '<p>المحتوى الأصلي</p>',
            'plain_text' => 'المحتوى الأصلي',
            'content_json' => ['type' => 'doc', 'content' => []],
        ]);

        $response = $this->actingAs($user)->postJson(
            route('api.book-children.save', $node->id),
            [
                'content_blocks' => [
                    ['type' => 'paragraph', 'content' => 'محتوى مرفوض'],
                ],
            ]
        );

        $response->assertStatus(423)->assertJsonPath('code', 'lock_conflict');
    }

    #[Test]
    public function it_keeps_full_view_saves_available_with_a_document_lock(): void
    {
        $user = User::factory()->editor()->create();
        $book = Book::factory()->create();
        $node = ContentNode::factory()->create([
            'entity_type' => 'book',
            'entity_id' => $book->id,
            'title' => 'فصل العرض الكامل',
            'content_html' => '<p>المحتوى الأصلي</p>',
            'plain_text' => 'المحتوى الأصلي',
            'content_json' => ['type' => 'doc', 'content' => []],
        ]);

        $html = '<h2 class="structure-marker" data-id="'.$node->id.'">فصل العرض الكامل</h2><p>محتوى جديد</p>';
        $documentLockToken = $this->acquireDocumentLock('book', $book->id, $user);

        $response = $this->actingAs($user)->postJson(
            "/studio/book/{$book->slug}/full/save",
            [
                'child_id' => 'full',
                'content' => $html,
                'html_content' => $html,
                'document_lock_token' => $documentLockToken,
            ]
        );

        $response->assertOk();
    }
}

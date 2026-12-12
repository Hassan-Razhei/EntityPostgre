<?php

namespace Tests\Feature\Studio;

use App\Models\Book;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ParagraphMarkerSplitTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_paragraph_marker_is_split_into_its_node(): void
    {
        $user = User::factory()->superAdmin()->create();
        $book = Book::factory()->published()->create(['slug' => 'p1a-paragraph-book']);
        $node = $book->nodes()->create([
            'slug' => 'p1a-paragraph-node',
            'type' => 'chapter',
            'title' => 'فقرة هيكلية',
            'order' => 1,
            'content_html' => '<p>old</p>',
        ]);

        $html = '<p class="structure-marker-text" data-id="'.$node->id.'">'.$node->title.'</p><p>new</p>';
        $documentLockToken = $this->acquireDocumentLock('book', $book->id, $user);

        $this->actingAs($user)
            ->post("/studio/book/{$book->slug}/full/save", [
                'content' => $html,
                'html_content' => $html,
                'save_mode' => 'milestone',
                'document_lock_token' => $documentLockToken,
            ])
            ->assertOk()
            ->assertJsonPath('updated_count', 1);

        $this->assertSame('<p>new</p>', $node->fresh()->content_html);
    }
}

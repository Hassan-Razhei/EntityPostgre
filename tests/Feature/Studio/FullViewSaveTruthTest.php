<?php

namespace Tests\Feature\Studio;

use App\Models\Audio;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FullViewSaveTruthTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_multi_child_save_without_markers_is_rejected(): void
    {
        $user = User::factory()->superAdmin()->create();
        $audio = Audio::factory()->create(['slug' => 'p1a-truth-audio']);
        $first = $audio->nodes()->create([
            'slug' => 'p1a-truth-one',
            'type' => 'segment',
            'title' => 'الأول',
            'order' => 1,
            'content_html' => '<p>first</p>',
        ]);
        $second = $audio->nodes()->create([
            'slug' => 'p1a-truth-two',
            'type' => 'segment',
            'title' => 'الثاني',
            'order' => 2,
            'content_html' => '<p>second</p>',
        ]);

        $documentLockToken = $this->acquireDocumentLock('audio', $audio->id, $user);

        $this->actingAs($user)
            ->post("/studio/audio/{$audio->slug}/full/save", [
                'content' => '<p>no markers</p>',
                'html_content' => '<p>no markers</p>',
                'save_mode' => 'milestone',
                'document_lock_token' => $documentLockToken,
            ])
            ->assertStatus(422)
            ->assertJsonPath('code', 'no_segments');

        $this->assertSame('<p>first</p>', $first->fresh()->content_html);
        $this->assertSame('<p>second</p>', $second->fresh()->content_html);
    }

    public function test_updated_count_reflects_actual_content_writes(): void
    {
        $user = User::factory()->superAdmin()->create();
        $audio = Audio::factory()->create(['slug' => 'p1a-count-audio']);
        $first = $audio->nodes()->create([
            'slug' => 'p1a-count-one',
            'type' => 'segment',
            'title' => 'الأول',
            'order' => 1,
            'content_html' => '<p>first</p>',
        ]);
        $second = $audio->nodes()->create([
            'slug' => 'p1a-count-two',
            'type' => 'segment',
            'title' => 'الثاني',
            'order' => 2,
            'content_html' => '<p>second</p>',
        ]);

        $html = '<h4 class="structure-marker" data-id="'.$first->id.'" data-segment-link="true">'.$first->title.'</h4><p>first updated</p>';
        $documentLockToken = $this->acquireDocumentLock('audio', $audio->id, $user);

        $this->actingAs($user)
            ->post("/studio/audio/{$audio->slug}/full/save", [
                'content' => $html,
                'html_content' => $html,
                'save_mode' => 'milestone',
                'document_lock_token' => $documentLockToken,
            ])
            ->assertOk()
            ->assertJsonPath('updated_count', 1);

        $this->assertSame('<p>first updated</p>', $first->fresh()->content_html);
        $this->assertSame('<p>second</p>', $second->fresh()->content_html);
    }
}

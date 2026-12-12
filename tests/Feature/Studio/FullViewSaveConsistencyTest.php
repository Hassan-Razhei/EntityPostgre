<?php

namespace Tests\Feature\Studio;

use App\Models\Audio;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FullViewSaveConsistencyTest extends TestCase
{
    use RefreshDatabase;

    public function test_matching_base_hashes_allows_a_full_view_save(): void
    {
        $user = User::factory()->superAdmin()->create();
        $audio = Audio::factory()->create(['slug' => 'p0-consistent-audio']);
        $node = $audio->nodes()->create([
            'slug' => 'p0-consistent-segment',
            'type' => 'segment',
            'title' => 'المقطع الأول',
            'order' => 1,
            'content_html' => '<p>old</p>',
            'content_hash' => hash('sha256', 'old'),
        ]);

        $html = '<h4 class="structure-marker" data-id="'.$node->id.'" data-content-hash="'.$node->content_hash.'">'.$node->title.'</h4><p>new</p>';
        $documentLockToken = $this->acquireDocumentLock('audio', $audio->id, $user);

        $this->actingAs($user)
            ->post("/studio/audio/{$audio->slug}/full/save", [
                'content' => $html,
                'html_content' => $html,
                'save_mode' => 'milestone',
                'base_content_hashes' => [(string) $node->id => $node->content_hash],
                'document_lock_token' => $documentLockToken,
            ])
            ->assertOk()
            ->assertJsonPath('updated_count', 1);

        $this->assertSame('<p>new</p>', $node->fresh()->content_html);
    }

    public function test_a_stale_base_hash_rejects_the_full_view_save_before_writing(): void
    {
        $user = User::factory()->superAdmin()->create();
        $audio = Audio::factory()->create(['slug' => 'p0-stale-audio']);
        $node = $audio->nodes()->create([
            'slug' => 'p0-stale-segment',
            'type' => 'segment',
            'title' => 'المقطع الأول',
            'order' => 1,
            'content_html' => '<p>current</p>',
            'content_hash' => hash('sha256', 'current'),
        ]);

        $staleHash = hash('sha256', 'older');
        $html = '<h4 class="structure-marker" data-id="'.$node->id.'" data-content-hash="'.$node->content_hash.'">'.$node->title.'</h4><p>overwrite</p>';
        $documentLockToken = $this->acquireDocumentLock('audio', $audio->id, $user);

        $this->actingAs($user)
            ->post("/studio/audio/{$audio->slug}/full/save", [
                'content' => $html,
                'html_content' => $html,
                'save_mode' => 'milestone',
                'base_content_hashes' => [(string) $node->id => $staleHash],
                'document_lock_token' => $documentLockToken,
            ])
            ->assertStatus(409)
            ->assertJsonPath('code', 'stale_content')
            ->assertJsonPath('stale_nodes.0', (string) $node->id);

        $this->assertSame('<p>current</p>', $node->fresh()->content_html);
    }
}

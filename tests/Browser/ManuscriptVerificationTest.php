<?php

namespace Tests\Browser;

use App\Models\Manuscript;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class ManuscriptVerificationTest extends DuskTestCase
{
    use DatabaseTruncation;

    public function test_manuscript_reader_and_studio_are_reachable(): void
    {
        $user = User::factory()->editor()->create();

        $manuscript = Manuscript::factory()->create([
            'title' => 'Browser Verification Manuscript',
            'slug' => 'browser-verification-manuscript',
        ]);

        $manuscript->nodes()->create([
            'title' => 'Verification Page',
            'slug' => 'browser-verification-page',
            'type' => 'page',
            'order' => 1,
            'content_html' => '<p>Verification Page</p>',
            'plain_text' => 'Verification Page',
            'content_json' => ['type' => 'doc', 'content' => []],
        ]);

        $this->browse(function (Browser $browser) use ($user, $manuscript) {
            $browser->loginAs($user)
                ->visit(route('manuscripts.show', $manuscript->slug))
                ->waitForText($manuscript->title, 20)
                ->assertSee($manuscript->title)
                ->visit(route('dev.manuscripter', $manuscript->slug))
                ->waitFor('main', 20)
                ->assertPresent('main')
                ->assertSee($manuscript->title)
                ->visit(route('studio.show', [
                    'type' => 'manuscript',
                    'slug' => $manuscript->slug,
                ]))
                ->waitFor('.tiptap-editor', 20)
                ->assertPresent('.tiptap-editor')
                ->assertPresent('#studio-save-btn');
        });
    }
}

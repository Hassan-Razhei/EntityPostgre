<?php

namespace Tests\Browser;

use App\Models\Manuscript;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class ManuscriptInspectionTest extends DuskTestCase
{
    use DatabaseTruncation;

    public function test_manuscript_surfaces_load_in_chrome(): void
    {
        $user = User::factory()->editor()->create();

        $manuscript = Manuscript::factory()->create([
            'title' => 'Browser Inspection Manuscript',
            'slug' => 'browser-inspection-manuscript',
        ]);

        $manuscript->nodes()->create([
            'title' => 'Inspection Page',
            'slug' => 'browser-inspection-page',
            'type' => 'page',
            'order' => 1,
            'content_html' => '<p>Inspection Page</p>',
            'plain_text' => 'Inspection Page',
            'content_json' => ['type' => 'doc', 'content' => []],
        ]);

        $this->browse(function (Browser $browser) use ($user, $manuscript) {
            $browser->loginAs($user)
                ->visit(route('manuscripts.show', $manuscript->slug))
                ->waitForText($manuscript->title, 20)
                ->assertSee($manuscript->title)
                ->visit(route('dev.manuscripter', $manuscript->slug))
                ->waitFor('main', 20)
                ->assertSee($manuscript->title)
                ->visit(route('studio.show', [
                    'type' => 'manuscript',
                    'slug' => $manuscript->slug,
                ]))
                ->waitFor('.tiptap-editor', 20)
                ->assertPresent('.tiptap-editor');
        });
    }
}

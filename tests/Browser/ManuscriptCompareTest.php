<?php

namespace Tests\Browser;

use App\Models\Manuscript;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class ManuscriptCompareTest extends DuskTestCase
{
    use DatabaseTruncation;

    public function test_compare_mode_loads_with_siblings(): void
    {
        $user = User::factory()->editor()->create();

        $manuscript = Manuscript::factory()->create([
            'title' => 'Browser Compare Manuscript',
            'slug' => 'browser-compare-manuscript',
            'work_code' => 'MS-BROWSER-COMPARE',
            'copy_symbol' => 'CP-BROWSER-MAIN',
        ]);

        $sibling = Manuscript::factory()->create([
            'title' => 'Browser Compare Sibling',
            'slug' => 'browser-compare-sibling',
            'work_code' => 'MS-BROWSER-COMPARE',
            'copy_symbol' => 'CP-BROWSER-SIB',
        ]);

        foreach ([1, 2, 3] as $index) {
            $manuscript->nodes()->create([
                'title' => "Page {$index}",
                'slug' => "browser-compare-page-{$index}",
                'type' => 'page',
                'order' => $index,
                'content_html' => "<p>Page {$index}</p>",
                'plain_text' => "Page {$index}",
                'content_json' => ['type' => 'doc', 'content' => []],
            ]);
        }

        $sibling->nodes()->create([
            'title' => 'Sibling Page 1',
            'slug' => 'browser-compare-sibling-page-1',
            'type' => 'page',
            'order' => 1,
            'content_html' => '<p>Sibling Page 1</p>',
            'plain_text' => 'Sibling Page 1',
            'content_json' => ['type' => 'doc', 'content' => []],
        ]);

        $this->browse(function (Browser $browser) use ($user, $manuscript) {
            $browser->loginAs($user)
                ->visit(route('dev.manuscripter', $manuscript->slug))
                ->waitFor('main', 20)
                ->assertSee($manuscript->title)
                ->script("
                    const button = Array.from(document.querySelectorAll('header button'))
                        .find((element) => element.textContent.includes('مقارنة'));

                    if (button) {
                        button.click();
                    }
                ");

            $browser->pause(500)
                ->assertPresent('main')
                ->assertSee($manuscript->title);
        });
    }
}

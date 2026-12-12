<?php

namespace Tests\Browser;

use App\Models\Audio;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class ChromeRealisticVerificationTest extends DuskTestCase
{
    use DatabaseTruncation;

    public function test_audio_studio_loads_in_chrome(): void
    {
        $user = User::factory()->editor()->create();
        $audio = Audio::factory()->create([
            'title' => 'Browser Audio Studio',
            'slug' => 'browser-audio-studio',
        ]);

        $this->browse(function (Browser $browser) use ($user, $audio) {
            $browser->loginAs($user)
                ->visit('/dashboard')
                ->assertPathIs('/dashboard')
                ->visit(route('studio.show', [
                    'type' => 'audio',
                    'slug' => $audio->slug,
                ]))
                ->waitFor('.tiptap-editor', 20)
                ->assertPresent('.tiptap-editor')
                ->assertSee($audio->title)
                ->assertPresent('#studio-save-btn');
        });
    }
}

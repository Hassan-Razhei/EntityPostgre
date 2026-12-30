<?php

namespace Tests\Feature\Entities\Media;

use App\Models\Audio;
use App\Models\User;
use App\Models\Version;
use App\Models\Video;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class EventRecordingSiblingsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    #[Test]
    public function reader_audio_exposes_same_event_siblings_for_in_place_switching(): void
    {
        $main = Audio::factory()->published()->create([
            'title' => 'Reader Main Audio',
            'slug' => 'reader-main-audio',
            'event_code' => 'EV-READER-1',
            'copy_symbol' => 'A1',
            'subtitle' => 'Main Subtitle',
            'format' => 'mp3',
            'file_path' => 'audio/reader-main.mp3',
        ]);

        $sibling = Audio::factory()->published()->create([
            'title' => 'Reader Sibling Audio',
            'slug' => 'reader-sibling-audio',
            'event_code' => 'EV-READER-1',
            'copy_symbol' => 'A2',
            'subtitle' => 'Sibling Subtitle',
            'format' => 'wav',
            'file_path' => 'audio/reader-sibling.wav',
        ]);

        Audio::factory()->published()->create([
            'title' => 'Reader Other Event Audio',
            'slug' => 'reader-other-audio',
            'event_code' => 'EV-READER-OTHER',
            'copy_symbol' => 'B1',
            'file_path' => 'audio/reader-other.mp3',
        ]);

        $child = $sibling->nodes()->create([
            'title' => 'Sibling Segment',
            'slug' => 'sibling-segment',
            'type' => 'segment',
            'order' => 1,
            'content_html' => '<p>Segment</p>',
        ]);

        $version = Version::factory()->create([
            'versionable_type' => 'audio',
            'versionable_id' => $sibling->id,
            'file_path' => 'audio/reader-sibling-version.wav',
            'format' => 'wav',
        ]);

        $this->get(route('reader.show', ['type' => 'audio', 'slug' => $main->slug]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Technologies/Reader/ReaderClient', false)
                ->where('entity.id', $main->id)
                ->where('entity.event_code', 'EV-READER-1')
                ->has('entity.siblings', 1)
                ->where('entity.siblings.0.id', $sibling->id)
                ->where('entity.siblings.0.title', 'Reader Sibling Audio')
                ->where('entity.siblings.0.subtitle', 'Sibling Subtitle')
                ->where('entity.siblings.0.copy_symbol', 'A2')
                ->where('entity.siblings.0.format', 'wav')
                ->where('entity.siblings.0.file_path', 'audio/reader-sibling.wav')
                ->has('entity.siblings.0.children', 1)
                ->where('entity.siblings.0.children.0.id', $child->id)
                ->has('entity.siblings.0.versions', 1)
                ->where('entity.siblings.0.versions.0.id', $version->id)
                ->where('entity.siblings.0.versions.0.file_path', 'audio/reader-sibling-version.wav')
            );
    }

    #[Test]
    public function reader_hides_restricted_siblings_from_guests(): void
    {
        $main = Audio::factory()->published()->create([
            'title' => 'Public Main Audio',
            'slug' => 'public-main-audio',
            'event_code' => 'EV-READER-2',
            'copy_symbol' => 'P1',
            'file_path' => 'audio/public-main.mp3',
        ]);

        $sibling = Audio::factory()->published()->restricted()->create([
            'title' => 'Restricted Sibling Audio',
            'slug' => 'restricted-sibling-audio',
            'event_code' => 'EV-READER-2',
            'copy_symbol' => 'P2',
            'file_path' => 'audio/restricted-sibling.mp3',
        ]);

        $this->get(route('reader.show', ['type' => 'audio', 'slug' => $main->slug]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Technologies/Reader/ReaderClient', false)
                ->has('entity.siblings', 0)
            );

        $this->assertNotNull($sibling);
    }

    #[Test]
    public function studio_audio_exposes_same_event_siblings(): void
    {
        $user = User::factory()->editor()->create();

        $main = Audio::factory()->create([
            'title' => 'Studio Main Audio',
            'slug' => 'studio-main-audio',
            'event_code' => 'EV-STUDIO-1',
            'copy_symbol' => 'S1',
            'file_path' => 'audio/studio-main.mp3',
        ]);

        $sibling = Audio::factory()->create([
            'title' => 'Studio Sibling Audio',
            'slug' => 'studio-sibling-audio',
            'event_code' => 'EV-STUDIO-1',
            'copy_symbol' => 'S2',
            'subtitle' => 'Studio Sibling Subtitle',
            'format' => 'mp3',
            'file_path' => 'audio/studio-sibling.mp3',
        ]);

        Audio::factory()->create([
            'title' => 'Studio Other Audio',
            'slug' => 'studio-other-audio',
            'event_code' => 'EV-STUDIO-OTHER',
            'copy_symbol' => 'S9',
            'file_path' => 'audio/studio-other.mp3',
        ]);

        $this->actingAs($user)
            ->get(route('studio.show', ['type' => 'audio', 'slug' => $main->slug]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Technologies/Studio/StudioLayout', false)
                ->where('entity.id', $main->id)
                ->has('entity.siblings', 1)
                ->where('entity.siblings.0.id', $sibling->id)
                ->where('entity.siblings.0.copy_symbol', 'S2')
                ->where('entity.siblings.0.subtitle', 'Studio Sibling Subtitle')
                ->where('entity.siblings.0.file_path', 'audio/studio-sibling.mp3')
            );
    }

    #[Test]
    public function dev_player_video_exposes_same_event_siblings(): void
    {
        $user = User::factory()->editor()->create();

        $main = Video::factory()->published()->create([
            'title' => 'Sandbox Main Video',
            'slug' => 'sandbox-main-video',
            'event_code' => 'EV-SANDBOX-1',
            'copy_symbol' => 'V1',
            'file_path' => 'videos/sandbox-main.mp4',
        ]);

        $sibling = Video::factory()->published()->create([
            'title' => 'Sandbox Sibling Video',
            'slug' => 'sandbox-sibling-video',
            'event_code' => 'EV-SANDBOX-1',
            'copy_symbol' => 'V2',
            'format' => 'mp4',
            'file_path' => 'videos/sandbox-sibling.mp4',
        ]);

        Video::factory()->published()->create([
            'title' => 'Sandbox Other Video',
            'slug' => 'sandbox-other-video',
            'event_code' => 'EV-SANDBOX-OTHER',
            'copy_symbol' => 'V9',
            'file_path' => 'videos/sandbox-other.mp4',
        ]);

        $this->actingAs($user)
            ->get(route('dev.player', ['type' => 'video', 'slug' => $main->slug]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Technologies/Player/Sandbox', false)
                ->where('media.id', $main->id)
                ->has('media.siblings', 1)
                ->where('media.siblings.0.id', $sibling->id)
                ->where('media.siblings.0.copy_symbol', 'V2')
                ->where('media.siblings.0.file_path', 'videos/sandbox-sibling.mp4')
            );
    }
}

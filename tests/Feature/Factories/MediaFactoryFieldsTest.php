<?php

namespace Tests\Feature\Factories;

use App\Models\Audio;
use App\Models\Manuscript;
use App\Models\Video;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class MediaFactoryFieldsTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function manuscript_factory_persists_work_code_and_copy_symbol_through_fillable(): void
    {
        $manuscript = Manuscript::factory()->create([
            'work_code' => 'WK-FACTORY-01',
            'copy_symbol' => 'CP-FACTORY-MS',
        ]);

        $this->assertSame('WK-FACTORY-01', $manuscript->work_code);
        $this->assertSame('CP-FACTORY-MS', $manuscript->copy_symbol);
        $this->assertDatabaseHas('manuscripts', [
            'id' => $manuscript->id,
            'work_code' => 'WK-FACTORY-01',
            'copy_symbol' => 'CP-FACTORY-MS',
        ]);
    }

    #[Test]
    public function manuscript_model_fillable_persists_work_code_and_copy_symbol(): void
    {
        $manuscript = Manuscript::create([
            'title' => 'Fillable Manuscript',
            'work_code' => 'WK-FILLABLE-01',
            'copy_symbol' => 'CP-FILLABLE-MS',
        ]);

        $this->assertSame('WK-FILLABLE-01', $manuscript->work_code);
        $this->assertSame('CP-FILLABLE-MS', $manuscript->copy_symbol);
        $this->assertDatabaseHas('manuscripts', [
            'id' => $manuscript->id,
            'work_code' => 'WK-FILLABLE-01',
            'copy_symbol' => 'CP-FILLABLE-MS',
        ]);
    }

    #[Test]
    public function audio_model_fillable_persists_event_code_copy_symbol_and_base_audio_id(): void
    {
        $base = Audio::factory()->create([
            'event_code' => 'EV-FILLABLE-BASE',
            'copy_symbol' => 'CP-FILLABLE-BASE',
        ]);

        $audio = Audio::create([
            'title' => 'Fillable Audio',
            'event_code' => 'EV-FILLABLE-AU',
            'copy_symbol' => 'CP-FILLABLE-AU',
            'base_audio_id' => $base->id,
        ]);

        $this->assertSame('EV-FILLABLE-AU', $audio->event_code);
        $this->assertSame('CP-FILLABLE-AU', $audio->copy_symbol);
        $this->assertSame($base->id, $audio->base_audio_id);
        $this->assertDatabaseHas('audios', [
            'id' => $audio->id,
            'event_code' => 'EV-FILLABLE-AU',
            'copy_symbol' => 'CP-FILLABLE-AU',
            'base_audio_id' => $base->id,
        ]);
    }

    #[Test]
    public function video_model_fillable_persists_event_code_copy_symbol_and_base_video_id(): void
    {
        $base = Video::factory()->create([
            'event_code' => 'EV-FILLABLE-BASEVD',
            'copy_symbol' => 'CP-FILLABLE-BASEVD',
        ]);

        $video = Video::create([
            'title' => 'Fillable Video',
            'event_code' => 'EV-FILLABLE-VD',
            'copy_symbol' => 'CP-FILLABLE-VD',
            'base_video_id' => $base->id,
        ]);

        $this->assertSame('EV-FILLABLE-VD', $video->event_code);
        $this->assertSame('CP-FILLABLE-VD', $video->copy_symbol);
        $this->assertSame($base->id, $video->base_video_id);
        $this->assertDatabaseHas('videos', [
            'id' => $video->id,
            'event_code' => 'EV-FILLABLE-VD',
            'copy_symbol' => 'CP-FILLABLE-VD',
            'base_video_id' => $base->id,
        ]);
    }

    #[Test]
    public function audio_factory_persists_event_code_copy_symbol_and_base_audio_id(): void
    {
        $base = Audio::factory()->create([
            'event_code' => 'EV-FACTORY-BASE',
            'copy_symbol' => 'CP-FACTORY-BASEAU',
        ]);

        $copy = Audio::factory()->create([
            'event_code' => 'EV-FACTORY-AU',
            'copy_symbol' => 'CP-FACTORY-AU',
            'base_audio_id' => $base->id,
        ]);

        $this->assertSame('EV-FACTORY-AU', $copy->event_code);
        $this->assertSame('CP-FACTORY-AU', $copy->copy_symbol);
        $this->assertSame($base->id, $copy->base_audio_id);
        $this->assertDatabaseHas('audios', [
            'id' => $copy->id,
            'event_code' => 'EV-FACTORY-AU',
            'copy_symbol' => 'CP-FACTORY-AU',
            'base_audio_id' => $base->id,
        ]);
    }

    #[Test]
    public function video_factory_persists_event_code_copy_symbol_and_base_video_id(): void
    {
        $base = Video::factory()->create([
            'event_code' => 'EV-FACTORY-BASEVD',
            'copy_symbol' => 'CP-FACTORY-BASEVD',
        ]);

        $copy = Video::factory()->create([
            'event_code' => 'EV-FACTORY-VD',
            'copy_symbol' => 'CP-FACTORY-VD',
            'base_video_id' => $base->id,
        ]);

        $this->assertSame('EV-FACTORY-VD', $copy->event_code);
        $this->assertSame('CP-FACTORY-VD', $copy->copy_symbol);
        $this->assertSame($base->id, $copy->base_video_id);
        $this->assertDatabaseHas('videos', [
            'id' => $copy->id,
            'event_code' => 'EV-FACTORY-VD',
            'copy_symbol' => 'CP-FACTORY-VD',
            'base_video_id' => $base->id,
        ]);
    }
}

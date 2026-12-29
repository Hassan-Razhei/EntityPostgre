<?php

namespace Database\Factories;

use App\Models\Video;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Video>
 */
class VideoFactory extends Factory
{
    protected $model = Video::class;

    public function definition(): array
    {
        $title = $this->faker->unique()->realText(24);
        $durationMs = $this->faker->numberBetween(60_000, 7_200_000);

        return [
            'title' => $title,
            'event_code' => $this->faker->optional(0.4)->bothify('VD-####'),
            'copy_symbol' => $this->faker->unique()->bothify('VD-CP-####-??'),
            'status' => 'draft',
            'content_type' => $this->faker->randomElement(['lecture', 'lesson', 'interview', 'documentary']),
            'speaker' => $this->faker->optional(0.8)->name(),
            'season_number' => $this->faker->optional(0.3)->numberBetween(1, 10),
            'episode_number' => $this->faker->optional(0.4)->numberBetween(1, 100),
            'recording_date' => $this->faker->optional(0.6)->date(),
            'duration_ms' => $durationMs,
            'resolution' => $this->faker->randomElement(['720p', '1080p', '4K']),
            'width_pixels' => $this->faker->randomElement([1280, 1920, 3840]),
            'height_pixels' => $this->faker->randomElement([720, 1080, 2160]),
            'frame_rate' => $this->faker->randomElement([24, 25, 30, 60]),
            'format' => $this->faker->randomElement(['mp4', 'mkv', 'webm']),
            'video_codec' => $this->faker->randomElement(['h264', 'h265', 'vp9']),
            'audio_codec' => $this->faker->randomElement(['aac', 'opus', 'mp3']),
            'bitrate' => $this->faker->randomElement([1500, 3000, 6000]),
            'file_size_bytes' => $durationMs * 500,
            'transcription_status' => 'not_started',
            'scenes_count' => 0,
            'segments_count' => 0,
            'metadata' => json_encode([]),
            'is_featured' => false,
        ];
    }

    /** مرئي منشور. */
    public function published(): static
    {
        return $this->state(fn () => ['status' => 'published']);
    }

    /** مرئي مفرَّغ. */
    public function transcribed(): static
    {
        return $this->state(fn () => [
            'status' => 'transcribed',
            'transcription_status' => 'final',
            'transcription_completed_at' => now(),
        ]);
    }

    /** مرئي مقيّد الوصول. */
    public function restricted(): static
    {
        return $this->state(fn () => ['is_restricted' => true]);
    }
}

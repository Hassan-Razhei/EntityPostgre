<?php

namespace Database\Factories;

use App\Models\Audio;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Audio>
 */
class AudioFactory extends Factory
{
    protected $model = Audio::class;

    public function definition(): array
    {
        $title = $this->faker->unique()->realText(24);
        $durationMs = $this->faker->numberBetween(180_000, 3_600_000);

        return [
            'title' => $title,
            'event_code' => $this->faker->optional(0.4)->bothify('AU-####'),
            'copy_symbol' => $this->faker->unique()->bothify('AU-CP-####-??'),
            'status' => 'draft',
            'content_type' => $this->faker->randomElement(['lecture', 'sermon', 'interview', 'recitation']),
            'speaker' => $this->faker->optional(0.8)->name(),
            'episode_number' => $this->faker->optional(0.4)->numberBetween(1, 100),
            'recording_date' => $this->faker->optional(0.6)->date(),
            'recording_hijri_year' => $this->faker->optional(0.5)->numberBetween(1400, 1446),
            'recording_city' => $this->faker->optional(0.5)->city(),
            'recording_country' => $this->faker->optional(0.5)->country(),
            'duration_ms' => $durationMs,
            'format' => $this->faker->randomElement(['mp3', 'wav', 'aac']),
            'bitrate' => $this->faker->randomElement([128, 192, 320]),
            'sample_rate' => $this->faker->randomElement([44100, 48000]),
            'channels' => $this->faker->randomElement(['mono', 'stereo']),
            'file_size_bytes' => $durationMs * 16,
            'transcription_status' => 'not_started',
            'segments_count' => 0,
            'metadata' => json_encode([]),
            'is_featured' => false,
        ];
    }

    /** صوتي منشور. */
    public function published(): static
    {
        return $this->state(fn () => ['status' => 'published']);
    }

    /** صوتي مفرَّغ ومكتمل النص. */
    public function transcribed(): static
    {
        return $this->state(fn () => [
            'status' => 'transcribed',
            'transcription_status' => 'final',
            'transcription_completed_at' => now(),
        ]);
    }

    /** صوتي مقيّد الوصول. */
    public function restricted(): static
    {
        return $this->state(fn () => ['is_restricted' => true]);
    }
}

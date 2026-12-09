<?php

namespace Database\Factories;

use App\Models\Book;
use App\Models\Publisher;
use App\Models\Version;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Version>
 */
class VersionFactory extends Factory
{
    protected $model = Version::class;

    public function definition(): array
    {
        return [
            'versionable_type' => 'book',
            'versionable_id' => Book::factory(),
            'publisher_id' => Publisher::factory(),
            'title' => $this->faker->optional(0.6)->sentence(4),
            'file_path' => 'books/'.$this->faker->slug().'.pdf',
            'format' => 'pdf',
            'file_size_bytes' => $this->faker->numberBetween(1_024_000, 52_428_800),
            'isbn' => $this->faker->optional(0.7)->isbn13(),
            'pages_count' => $this->faker->numberBetween(100, 1000),
            'edition_gregorian_year' => $this->faker->numberBetween(1950, 2024),
            'edition_number' => $this->faker->numberBetween(1, 5),
            'is_default' => false,
            'ocr_status' => 'none',
            'metadata' => json_encode([]),
        ];
    }

    /** النسخة المعتمدة الافتراضية للكتاب. */
    public function default(): static
    {
        return $this->state(fn () => ['is_default' => true]);
    }
}

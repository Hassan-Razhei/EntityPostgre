<?php

namespace Database\Factories;

use App\Models\Book;
use Illuminate\Database\Eloquent\Factories\Factory;

class BookFactory extends Factory
{
    protected $model = Book::class;

    public function definition(): array
    {
        $title = $this->faker->unique()->realText(24);

        return [
            'title' => $title,
            'subtitle' => $this->faker->optional(0.4)->realText(30),
            'original_title' => $this->faker->optional(0.3)->realText(24),
            'isbn' => $this->faker->optional(0.6)->isbn13(),
            'author' => $this->faker->optional(0.8)->name(),
            'author_death_hijri_year' => $this->faker->optional(0.5)->numberBetween(100, 1450),
            'volumes_count' => $this->faker->numberBetween(1, 12),
            'pages_count' => $this->faker->numberBetween(20, 2000),
            'status' => 'draft',
            'ddc_number' => $this->faker->optional(0.3)->numerify('###.##'),
            'lc_classification' => $this->faker->optional(0.3)->bothify('??####'),
            'abstract' => $this->faker->optional(0.5)->realText(150),
            'description' => $this->faker->optional(0.6)->realText(250),
            'metadata' => json_encode([]),
            'is_featured' => false,
        ];
    }

    /** كتاب منشور. */
    public function published(): static
    {
        return $this->state(fn () => ['status' => 'published']);
    }

    /** كتاب محقَّق. */
    public function verified(): static
    {
        return $this->state(fn () => ['status' => 'verified', 'reviewed_at' => now()]);
    }

    /** كتاب مميز في الواجهة. */
    public function featured(): static
    {
        return $this->state(fn () => ['is_featured' => true]);
    }

    /** كتاب مقيّد الوصول. */
    public function restricted(): static
    {
        return $this->state(fn () => ['is_restricted' => true]);
    }
}

<?php

namespace Database\Factories;

use App\Models\Author;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Author>
 */
class AuthorFactory extends Factory
{
    protected $model = Author::class;

    public function definition(): array
    {
        $full = $this->faker->unique()->name();
        $famous = $this->faker->optional(0.7)->lastName() ?? $full;

        return [
            'full_name' => $full,
            'famous_name' => $famous,
            'slug' => Str::slug($full).'-'.$this->faker->unique()->numberBetween(1, 999999),
            'kunya' => $this->faker->optional(0.3)->firstName(),
            'laqab' => $this->faker->optional(0.3)->word(),
            'nisba' => $this->faker->optional(0.4)->word(),
            'bio' => $this->faker->optional(0.7)->realText(120),
            'birth_hijri_year' => $this->faker->optional(0.5)->numberBetween(100, 1400),
            'death_hijri_year' => $this->faker->optional(0.7)->numberBetween(150, 1446),
            'birth_gregorian_year' => $this->faker->optional(0.3)->numberBetween(700, 1990),
            'death_gregorian_year' => $this->faker->optional(0.5)->numberBetween(800, 2024),
            'century_hijri' => $this->faker->optional(0.7)->numberBetween(1, 15),
            'madhab' => $this->faker->optional(0.6)->randomElement(['شافعي', 'مالكي', 'حنفي', 'حنبلي', 'معتزلي']),
            'original_region' => $this->faker->optional(0.6)->country(),
            'is_verified' => $this->faker->boolean(30),
            'metadata' => json_encode([]),
        ];
    }

    /** علم مُحقَّق مضبوط استنادياً. */
    public function verified(): static
    {
        return $this->state(fn () => ['is_verified' => true]);
    }
}

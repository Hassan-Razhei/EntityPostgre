<?php

namespace Database\Factories;

use App\Models\Activity;
use App\Models\Book;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Activity>
 */
class ActivityFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'entity_id' => Book::factory(),
            'entity_type' => 'book', // Morph map alias
            'activity_type' => $this->faker->word(),
            'description' => $this->faker->sentence(),
            'user_id' => User::factory(),
            'created_at' => now(),
        ];
    }
}

<?php

namespace Database\Factories;

use App\Models\Book;
use App\Models\Deletion;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Deletion>
 */
class DeletionFactory extends Factory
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
            'entity_type' => 'book',
            'reason' => $this->faker->sentence(),
            'user_id' => User::factory(),
            'snapshot_data' => json_encode([
                'title' => $this->faker->sentence(3),
                'deleted_by' => 'factory',
            ]),
            'deleted_at' => now(),
        ];
    }
}

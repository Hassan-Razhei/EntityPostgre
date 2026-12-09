<?php

namespace Database\Factories;

use App\Models\Book;
use App\Models\ReadingPosition;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\ReadingPosition>
 */
class ReadingPositionFactory extends Factory
{
    protected $model = ReadingPosition::class;

    public function definition(): array
    {
        $progress = $this->faker->numberBetween(0, 10000) / 100; // 0.00 — 100.00

        return [
            'user_id' => User::factory(),
            'entity_type' => 'book',
            'entity_id' => Book::factory(),
            'node_id' => null,
            'node_slug' => 'chapter-'.$this->faker->numberBetween(1, 20),
            'anchor_id' => null,
            'page_number' => $this->faker->numberBetween(1, 400),
            'scroll_offset' => $this->faker->numberBetween(0, 5000),
            'timestamp' => $this->faker->numberBetween(0, 7200),
            'progress_percentage' => $progress,
            'last_read_at' => now(),
        ];
    }

    /** ربط الموضع بأصل قائم (كتاب/مخطوط/وسيط). */
    public function forEntity(\Illuminate\Database\Eloquent\Model $entity): static
    {
        return $this->state(fn () => [
            'entity_type' => $entity->getMorphClass(),
            'entity_id' => $entity->getKey(),
        ]);
    }

    public function forUser(User $user): static
    {
        return $this->state(fn () => ['user_id' => $user->getKey()]);
    }

    /** موضع مكتمل تقريباً. */
    public function almostDone(): static
    {
        return $this->state(fn () => ['progress_percentage' => 95.00]);
    }
}

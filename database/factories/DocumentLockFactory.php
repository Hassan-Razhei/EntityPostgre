<?php

namespace Database\Factories;

use App\Models\DocumentLock;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<DocumentLock>
 */
class DocumentLockFactory extends Factory
{
    protected $model = DocumentLock::class;

    public function definition(): array
    {
        return [
            'entity_type' => $this->faker->randomElement(['book', 'manuscript', 'audio', 'video']),
            'entity_id' => (string) Str::uuid(),
            'user_id' => User::factory(),
            'lock_token' => Str::random(64),
            'locked_at' => now(),
            'expires_at' => now()->addMinutes(10),
        ];
    }

    /** قفل منتهي الصلاحية. */
    public function expired(): static
    {
        return $this->state(fn (): array => [
            'locked_at' => now()->subMinutes(20),
            'expires_at' => now()->subMinutes(10),
        ]);
    }
}

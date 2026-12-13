<?php

namespace Database\Factories;

use App\Models\StudioLock;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<StudioLock>
 */
class StudioLockFactory extends Factory
{
    protected $model = StudioLock::class;

    public function definition(): array
    {
        return [
            'node_id' => (string) Str::uuid(),
            'user_id' => User::factory(),
            'lock_token' => Str::random(64),
            'locked_at' => now(),
            'expires_at' => now()->addSeconds(45),
        ];
    }

    /** قفل منتهي الصلاحية. */
    public function expired(): static
    {
        return $this->state(fn (): array => [
            'locked_at' => now()->subMinutes(2),
            'expires_at' => now()->subMinute(),
        ]);
    }
}

<?php

namespace Database\Factories;

use App\Models\BlockLineage;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\BlockLineage>
 */
class BlockLineageFactory extends Factory
{
    protected $model = BlockLineage::class;

    public function definition(): array
    {
        $old = 'blk-'.Str::lower(Str::random(10));

        return [
            'entity_type' => 'book',
            'entity_id' => (string) Str::uuid(),
            'old_anchor_id' => $old,
            'new_anchor_id' => 'blk-'.Str::lower(Str::random(10)),
            'action' => $this->faker->randomElement(['split', 'merge', 'move', 'delete']),
            'created_at' => now(),
        ];
    }

    /** انشطار ذرة إلى ذرتين. */
    public function split(): static
    {
        return $this->state(fn () => ['action' => 'split']);
    }

    /** دمج ذرتين. */
    public function merge(): static
    {
        return $this->state(fn () => ['action' => 'merge']);
    }

    /** حذف ذرة (بلا خلف). */
    public function deleted(): static
    {
        return $this->state(fn () => ['action' => 'delete', 'new_anchor_id' => null]);
    }
}

<?php

namespace Database\Factories;

use App\Models\ContentNode;
use App\Models\NodeRedirect;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\NodeRedirect>
 */
class NodeRedirectFactory extends Factory
{
    protected $model = NodeRedirect::class;

    public function definition(): array
    {
        return [
            'scheme' => 'slug',
            'entity_type' => 'book',
            'entity_id' => (string) Str::uuid(),
            'old_identifier' => $this->faker->unique()->slug(3),
            'node_id' => ContentNode::factory(),
            'http_status' => 301,
            'created_at' => now(),
        ];
    }

    /** تحويل بطريقة عنونة أخرى (urn/doi). */
    public function scheme(string $scheme): static
    {
        return $this->state(fn () => ['scheme' => $scheme]);
    }

    /** تحويل مؤقت 302. */
    public function temporary(): static
    {
        return $this->state(fn () => ['http_status' => 302]);
    }
}

<?php

namespace Database\Factories;

use App\Ai\Agents\ArchiveResearchAgent;
use App\Ai\Agents\EntityCatalogingAgent;
use App\Ai\Agents\StudioEditorAgent;
use App\Models\AiUsageLog;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AiUsageLog>
 */
class AiUsageLogFactory extends Factory
{
    protected $model = AiUsageLog::class;

    private const PRICING = [
        'gemini-2.5-pro' => ['provider' => 'gemini', 'in' => 1.25, 'out' => 10.00],
        'gemini-2.5-flash' => ['provider' => 'gemini', 'in' => 0.30, 'out' => 2.50],
        'gpt-4.1' => ['provider' => 'openai', 'in' => 2.00, 'out' => 8.00],
        'gpt-4.1-mini' => ['provider' => 'openai', 'in' => 0.40, 'out' => 1.60],
    ];

    public function definition(): array
    {
        $model = $this->faker->randomElement(array_keys(self::PRICING));
        $meta = self::PRICING[$model];

        $input = $this->faker->numberBetween(200, 12000);
        $output = $this->faker->numberBetween(50, 4000);
        $cache = $this->faker->numberBetween(0, $input);
        $reasoning = $this->faker->numberBetween(0, 1500);

        $cost = ($input / 1_000_000) * $meta['in'] + ($output / 1_000_000) * $meta['out'];

        return [
            'invocation_id' => $this->faker->uuid(),
            'user_id' => null,
            'conversation_id' => $this->faker->optional(0.5)->uuid(),
            'operation' => $this->faker->randomElement(['chat', 'stream', 'embedding']),
            'agent_class' => $this->faker->optional(0.4)->randomElement([
                ArchiveResearchAgent::class,
                StudioEditorAgent::class,
                EntityCatalogingAgent::class,
            ]),
            'provider' => $meta['provider'],
            'model' => $model,
            'input_tokens' => $input,
            'output_tokens' => $output,
            'cache_read_tokens' => $cache,
            'reasoning_tokens' => $reasoning,
            'total_tokens' => $input + $output + $reasoning,
            'estimated_cost_usd' => round($cost, 6),
        ];
    }

    /** تثبيت المشغّل (مثل التضمين الذي لا يفشل بين المزوّدين). */
    public function embedding(): static
    {
        return $this->state(fn () => [
            'operation' => 'embedding',
            'model' => 'gemini-embedding-001',
            'provider' => 'gemini',
            'output_tokens' => 0,
            'reasoning_tokens' => 0,
        ]);
    }

    /** تثبيت التاريخ لتوزيع الاستهلاك على أيام. */
    public function on(\DateTimeInterface|string $date): static
    {
        return $this->state(fn () => [
            'created_at' => $date,
            'updated_at' => $date,
        ]);
    }
}

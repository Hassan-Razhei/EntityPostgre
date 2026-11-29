<?php

namespace Database\Factories;

use App\Models\KnowledgeLink;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\KnowledgeLink>
 */
class KnowledgeLinkFactory extends Factory
{
    protected $model = KnowledgeLink::class;

    private const TYPES = ['book', 'manuscript', 'audio', 'video', 'content_node', 'matn_node'];

    private const RELATIONS = ['cites', 'explains', 'parallels', 'transcribes', 'refutes', 'tafsir'];

    public function definition(): array
    {
        $sourceType = $this->faker->randomElement(self::TYPES);
        $targetType = $this->faker->randomElement(self::TYPES);
        $sourceId = (string) Str::uuid();
        $targetId = (string) Str::uuid();

        return [
            'source_urn' => KnowledgeLink::urnFor($sourceType, $sourceId),
            'target_urn' => KnowledgeLink::urnFor($targetType, $targetId),
            'source_type' => $sourceType,
            'source_id' => $sourceId,
            'source_anchor_id' => null,
            'target_type' => $targetType,
            'target_id' => $targetId,
            'target_anchor_id' => null,
            'relation_type' => $this->faker->randomElement(self::RELATIONS),
            'is_bidirectional' => $this->faker->boolean(30),
            'weight' => $this->faker->randomFloat(2, 0.1, 1),
            'confidence' => $this->faker->randomFloat(2, 0.5, 1),
            'metadata' => [],
        ];
    }

    /**
     * ربط كيانين قائمين مع بناء URN تلقائياً.
     */
    public function between(\Illuminate\Database\Eloquent\Model $source, \Illuminate\Database\Eloquent\Model $target, string $relation = 'cites'): static
    {
        return $this->state(fn () => [
            'source_type' => $source->getMorphClass(),
            'source_id' => (string) $source->getKey(),
            'source_urn' => KnowledgeLink::urnFor($source->getMorphClass(), (string) $source->getKey()),
            'target_type' => $target->getMorphClass(),
            'target_id' => (string) $target->getKey(),
            'target_urn' => KnowledgeLink::urnFor($target->getMorphClass(), (string) $target->getKey()),
            'relation_type' => $relation,
        ]);
    }

    /** ربط ميكروي بمعرّف ذرة (anchor). */
    public function withAnchors(string $sourceAnchor, string $targetAnchor): static
    {
        return $this->state(fn () => [
            'source_anchor_id' => $sourceAnchor,
            'target_anchor_id' => $targetAnchor,
        ]);
    }
}

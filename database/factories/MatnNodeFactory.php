<?php

namespace Database\Factories;

use App\Models\MatnNode;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\MatnNode>
 */
class MatnNodeFactory extends Factory
{
    protected $model = MatnNode::class;

    public function definition(): array
    {
        $text = $this->faker->realText(120);

        return [
            'canonical_urn' => null,
            'matn_entity_type' => 'book',
            'matn_entity_id' => (string) Str::uuid(),
            'author_id' => null,
            'parent_id' => null,
            'type' => 'matn_sentence',
            'matn_style' => 'prose',
            'bayt_number' => null,
            'meter' => null,
            'rhyme' => null,
            'title' => null,
            'order_index' => 0,
            'content_json' => [
                'type' => 'doc',
                'content' => [
                    ['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => $text]]],
                ],
            ],
            'plain_text' => $text,
            'commentaries' => [],
            'metadata' => [],
        ];
    }

    /**
     * ربط المتن بأصل قائم (كتاب أو مخطوط).
     */
    public function forEntity(Model $entity): static
    {
        return $this->state(fn () => [
            'matn_entity_type' => $entity->getMorphClass(),
            'matn_entity_id' => $entity->getKey(),
        ]);
    }

    /**
     * بيت شعري (متن منظوم) ببحر وقافية.
     */
    public function verse(int $baytNumber = 1): static
    {
        return $this->state(fn () => [
            'matn_style' => 'verse',
            'type' => 'matn_bayt',
            'bayt_number' => $baytNumber,
            'meter' => 'الرجز',
            'rhyme' => 'اللام',
        ]);
    }

    /**
     * إضافة شروح مقارنة إلى الجملة/البيت.
     */
    public function withCommentaries(int $count = 2): static
    {
        return $this->state(function () use ($count) {
            $items = [];
            for ($i = 1; $i <= $count; $i++) {
                $items[] = [
                    'author' => 'شارح '.$i,
                    'work' => 'حاشية تجريبية '.$i,
                    'content' => 'شرح تجريبي للجملة، يوضح معناها ويذكر ما يتصل بها من مسائل.',
                ];
            }

            return ['commentaries' => $items];
        });
    }
}

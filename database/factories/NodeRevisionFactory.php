<?php

namespace Database\Factories;

use App\Models\ContentNode;
use App\Models\NodeRevision;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\NodeRevision>
 */
class NodeRevisionFactory extends Factory
{
    protected $model = NodeRevision::class;

    public function definition(): array
    {
        $plain = $this->faker->realText(200);

        return [
            'node_type' => 'content_node',
            'node_id' => ContentNode::factory(),
            // المحفز trg_auto_version_node_revisions يضبط الرقم عند <= 0
            'version_number' => 0,
            'content_hash' => hash('sha256', $plain),
            'title' => $this->faker->sentence(4),
            'content_html' => '<p>'.e($plain).'</p>',
            'content_json' => ['type' => 'doc', 'content' => []],
            'plain_text' => $plain,
            'word_count' => str_word_count($plain),
            'char_count' => mb_strlen($plain),
            'change_summary' => 'مراجعة تجريبية',
            'reason' => null,
            'created_at' => now(),
        ];
    }

    /** مراجعة لعقدة قائمة. */
    public function forNode(ContentNode $node, int $version = 0): static
    {
        return $this->state(fn () => [
            'node_type' => 'content_node',
            'node_id' => $node->getKey(),
            'version_number' => $version,
        ]);
    }
}

<?php

namespace Database\Factories;

use App\Models\ContentChunk;
use App\Models\ContentNode;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\ContentChunk>
 */
class ContentChunkFactory extends Factory
{
    protected $model = ContentChunk::class;

    /**
     * الحالة الافتراضية: مقطع من عقدة محتوى مُنشأة تلقائياً، مع تطابق
     * (entity_type, entity_id) مع العقدة الأم لسلامة الاستعلامات.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $content = $this->faker->realText(400);

        return [
            'content_node_id' => null,   // يُحلّ في configure() أو عبر forNode()
            'entity_type' => null,
            'entity_id' => null,
            'chunk_index' => 0,
            'hierarchy_path' => 'chapter',
            'content' => $content,
            'normalized_content' => $content,
            'search_vector' => null,
            'embedding' => null,
            'estimated_tokens' => max(1, (int) ceil(mb_strlen($content) / 4)),
            'embedding_model' => null,
            'content_hash' => hash('sha256', $content),
            'metadata' => [],
        ];
    }

    /**
     * ربط المقطع بعقدة موجودة مع وراثة حقول الأصل.
     */
    public function forNode(ContentNode $node): static
    {
        return $this->state(fn () => [
            'content_node_id' => $node->getKey(),
            'entity_type' => $node->entity_type,
            'entity_id' => $node->entity_id,
        ]);
    }

    /**
     * فهرس المقطع داخل العقدة (القيد الفريد: content_node_id + chunk_index).
     */
    public function withIndex(int $index): static
    {
        return $this->state(fn () => ['chunk_index' => $index]);
    }

    /**
     * تعيين نموذج التضمين دون توليد متجه فعلي.
     */
    public function withEmbeddingModel(string $model = 'gemini-embedding-001'): static
    {
        return $this->state(fn () => ['embedding_model' => $model]);
    }

    /**
     * ملء المتجه بقيمة ثابتة عبر تحديث خام متوافق مع pgvector
     * (محمي من cast 'array' الذي كان يُفسد التعبير إلى {}).
     */
    public function withEmbedding(?int $dimensions = null): static
    {
        $dimensions ??= (int) config('ai.embeddings.dimensions', 1536);
        $vector = '['.implode(',', array_fill(0, $dimensions, '0.01')).']';

        return $this->afterCreating(function (ContentChunk $chunk) use ($vector) {
            \Illuminate\Support\Facades\DB::statement(
                'UPDATE content_chunks SET embedding = ?::vector WHERE id = ?',
                [$vector, $chunk->getKey()]
            );
        });
    }

    /**
     * حلّ العقدة الأم وحقوق الأصل قبل الحفظ.
     */
    public function configure(): static
    {
        return $this->afterMaking(function (ContentChunk $chunk) {
            if (blank($chunk->content_node_id)) {
                $node = ContentNode::factory()->create();
                $chunk->content_node_id = $node->getKey();
                $chunk->entity_type = $node->entity_type;
                $chunk->entity_id = $node->entity_id;
            }
        });
    }
}

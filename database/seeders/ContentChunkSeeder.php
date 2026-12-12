<?php

namespace Database\Seeders;

use App\Models\ContentChunk;
use App\Models\ContentNode;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * بذر فهرس RAG (content_chunks) من نصوص عقد المحتوى المبذورة.
 * - لا يولّد متجهات (embedding) لأن ذلك يتطلب مزوّد تضمين حياً.
 * - يضبط search_vector عبر to_tsvector لتفعيل البحث المعجمي فوراً.
 * - حتمي وبلا تراكم: updateOrCreate على (content_node_id, chunk_index).
 */
class ContentChunkSeeder extends Seeder
{
    private const CHUNK_SIZE = 600;

    private const OVERLAP = 60;

    public function run(): void
    {
        $nodes = ContentNode::query()
            ->whereNotNull('plain_text')
            ->where('plain_text', '<>', '')
            ->orderBy('id')
            ->get();

        if ($nodes->isEmpty()) {
            $this->command?->warn('تعذّر بذر الفهارس: لا نصوص في content_nodes.');

            return;
        }

        $chunks = 0;

        foreach ($nodes as $node) {
            foreach ($this->split((string) $node->plain_text) as $index => $text) {
                $chunk = ContentChunk::updateOrCreate(
                    [
                        'content_node_id' => $node->getKey(),
                        'chunk_index' => $index,
                    ],
                    [
                        'entity_type' => $node->entity_type,
                        'entity_id' => $node->entity_id,
                        'hierarchy_path' => $node->type,
                        'content' => $text,
                        'normalized_content' => $text,
                        'estimated_tokens' => max(1, (int) ceil(mb_strlen($text) / 4)),
                        'embedding_model' => null,
                        'content_hash' => hash('sha256', $text),
                        'metadata' => [],
                    ]
                );

                // البحث المعجمي: tsvector بسيط بلا تجذير عربي
                DB::statement(
                    "UPDATE content_chunks SET search_vector = to_tsvector('simple', ?) WHERE id = ?",
                    [$text, $chunk->getKey()]
                );

                $chunks++;
            }
        }

        $this->command?->info("Seeded {$chunks} content chunks for {$nodes->count()} nodes (no embeddings).");
    }

    /**
     * تقسيم النص إلى مقاطع متداخلة.
     *
     * @return array<int, string>
     */
    private function split(string $text): array
    {
        $text = trim($text);
        $length = mb_strlen($text);

        if ($length <= self::CHUNK_SIZE) {
            return [$text];
        }

        $parts = [];
        $offset = 0;

        while ($offset < $length) {
            $parts[] = mb_substr($text, $offset, self::CHUNK_SIZE);
            $offset += self::CHUNK_SIZE - self::OVERLAP;
        }

        return $parts;
    }
}

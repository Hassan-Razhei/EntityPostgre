<?php

namespace Database\Seeders;

use App\Models\Book;
use App\Models\KnowledgeLink;
use App\Models\MatnNode;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;

/**
 * بذر شبكة المعرفة: روابط دلالية كبرى بين الأصول والمتون (ADR-003).
 * اختيار حتمي بالفهرس + updateOrCreate بمفتاح القيد الفريد السباعي فلا تراكم.
 * لا تُسجَّل شروح المتون هنا (ADR-016).
 */
class KnowledgeLinkSeeder extends Seeder
{
    public function run(): void
    {
        $books = Book::query()->orderBy('id')->limit(120)->get();
        $matns = MatnNode::query()->orderBy('id')->get();

        if ($books->count() < 2) {
            $this->command?->warn('تعذّر بذر شبكة المعرفة: كتب غير كافية.');

            return;
        }

        $created = 0;
        $bookCount = $books->count();

        foreach ($books as $index => $book) {
            // 1) شرح: كتاب ← متن تأسيسي (دورياً)
            if ($matns->isNotEmpty()) {
                $matn = $matns[$index % $matns->count()];

                $created += $this->link($book, $matn, 'explains', 'كتاب يشرح هذا المتن', $index);
            }

            // 2) موازاة: كتاب ← كتاب آخر
            $other = $books[($index + 37) % $bookCount];
            if ($other->getKey() !== $book->getKey()) {
                $created += $this->link($book, $other, 'parallels', 'طبعة موازية أو عمل متقارب', $index);
            }

            // 3) إحالة: كل ثالث كتاب يُحيل إلى متن
            if ($matns->isNotEmpty() && $index % 3 === 0) {
                $matn = $matns[($index + 2) % $matns->count()];
                $created += $this->link($book, $matn, 'cites', 'إحالة علمية إلى المتن', $index);
            }
        }

        $this->command?->info("Seeded {$created} knowledge links (created/updated).");
    }

    private function link(Book $book, Model $target, string $relation, string $note, int $index): int
    {
        $sourceType = $book->getMorphClass();
        $sourceId = (string) $book->getKey();
        $targetType = $target->getMorphClass();
        $targetId = (string) $target->getKey();

        KnowledgeLink::updateOrCreate(
            [
                'source_type' => $sourceType,
                'source_id' => $sourceId,
                'source_anchor_id' => null,
                'target_type' => $targetType,
                'target_id' => $targetId,
                'target_anchor_id' => null,
                'relation_type' => $relation,
            ],
            [
                'source_urn' => KnowledgeLink::urnFor($sourceType, $sourceId),
                'target_urn' => KnowledgeLink::urnFor($targetType, $targetId),
                'is_bidirectional' => $relation === 'parallels',
                'weight' => 1.00,
                'confidence' => 0.90,
                'metadata' => ['note' => $note],
            ]
        );

        return 1;
    }
}

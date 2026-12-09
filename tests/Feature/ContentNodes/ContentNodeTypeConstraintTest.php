<?php

namespace Tests\Feature\ContentNodes;

use App\Enums\ContentNodeType;
use App\Enums\EditorNodeType;
use App\Enums\EntityType;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class ContentNodeTypeConstraintTest extends TestCase
{
    use DatabaseTransactions;

    /**
     * المصفوفة المعتمدة: نوع الأصل => أنواع العقد المسموحة كأسطر في content_nodes.
     *
     * @var array<string, list<string>>
     */
    private const VALID_COMBINATIONS = [
        'book' => ['sub-book', 'volume', 'part', 'bab', 'chapter'],
        'manuscript' => ['folio', 'page'],
        'audio' => ['segment'],
        'video' => ['segment', 'scene'],
    ];

    /**
     * كل تركيبة صحيحة في المصفوفة يجب أن تُقبل، والمصفوفة يجب أن تطابق التعداد حرفياً.
     */
    public function test_accepts_every_valid_entity_type_and_node_type_combination(): void
    {
        foreach (EntityType::cases() as $entityType) {
            $this->assertSame(
                self::VALID_COMBINATIONS[$entityType->value],
                ContentNodeType::allowedValuesFor($entityType),
                "مصفوفة ContentNodeType لا تطابق القيد للأصل {$entityType->value}."
            );
        }

        $insertedIds = [];

        foreach (self::VALID_COMBINATIONS as $entityType => $nodeTypes) {
            foreach ($nodeTypes as $nodeType) {
                $id = (string) Str::uuid();

                DB::table('content_nodes')->insert([
                    'id' => $id,
                    'entity_type' => $entityType,
                    'entity_id' => (string) Str::uuid(),
                    'type' => $nodeType,
                    'title' => "عقدة {$nodeType} للأصل {$entityType}",
                    'slug' => "valid-{$entityType}-{$nodeType}",
                ]);

                $insertedIds[] = $id;
            }
        }

        $this->assertSame(10, count($insertedIds));
        $this->assertSame(
            count($insertedIds),
            DB::table('content_nodes')->whereIn('id', $insertedIds)->count()
        );
    }

    /**
     * كل تركيبة خارج المصفوفة يجب أن يرفضها قيد chk_content_node_type.
     *
     * يُستخدم Savepoint عبر DB::transaction المتداخل كي لا تُفسد المعاملة عند رفض CHECK.
     */
    public function test_rejects_every_invalid_entity_type_and_node_type_combination(): void
    {
        $invalidNodeTypes = array_values(array_unique(array_merge(
            array_map(fn (ContentNodeType $type) => $type->value, ContentNodeType::cases()),
            array_map(fn (EditorNodeType $type) => $type->value, EditorNodeType::cases()),
            ['ayah', 'hadith', 'verse'],
        )));

        $attemptedIds = [];

        foreach (array_keys(self::VALID_COMBINATIONS) as $entityType) {
            $invalidForEntity = array_values(array_diff(
                $invalidNodeTypes,
                self::VALID_COMBINATIONS[$entityType],
            ));

            foreach ($invalidForEntity as $nodeType) {
                $attemptedId = (string) Str::uuid();
                $attemptedIds[] = $attemptedId;

                try {
                    DB::transaction(function () use ($attemptedId, $entityType, $nodeType): void {
                        DB::table('content_nodes')->insert([
                            'id' => $attemptedId,
                            'entity_type' => $entityType,
                            'entity_id' => (string) Str::uuid(),
                            'type' => $nodeType,
                            'title' => "عقدة مرفوضة {$nodeType} للأصل {$entityType}",
                            'slug' => "invalid-{$entityType}-{$nodeType}",
                        ]);
                    });
                } catch (QueryException $exception) {
                    $this->assertSame(
                        '23514',
                        (string) $exception->getCode(),
                        "نوع الرفض غير متوقع للتركيبة {$entityType}/{$nodeType}: {$exception->getMessage()}"
                    );

                    $expectedConstraints = match (true) {
                        $entityType === 'book' && $nodeType === 'page' => ['chk_content_node_type', 'chk_book_no_page_row'],
                        in_array($nodeType, ['section', 'qism'], true) => ['chk_content_node_type', 'chk_no_section_row'],
                        default => ['chk_content_node_type'],
                    };

                    $matchedConstraint = array_filter(
                        $expectedConstraints,
                        fn (string $constraint) => str_contains($exception->getMessage(), $constraint),
                    );

                    $this->assertNotEmpty(
                        $matchedConstraint,
                        "لم يُرفض التركيب {$entityType}/{$nodeType} بقيد CHECK متوقع: {$exception->getMessage()}"
                    );

                    continue;
                }

                $this->fail("قُبل التركيب غير الصحيح {$entityType}/{$nodeType} في content_nodes.");
            }
        }

        $this->assertSame(0, DB::table('content_nodes')->whereIn('id', $attemptedIds)->count());
    }
}

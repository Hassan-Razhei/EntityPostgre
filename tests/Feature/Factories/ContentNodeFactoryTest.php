<?php

namespace Tests\Feature\Factories;

use App\Enums\ContentNodeType;
use App\Enums\EditorNodeType;
use App\Enums\EntityType;
use App\Models\ContentNode;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ContentNodeFactoryTest extends TestCase
{
    use DatabaseTransactions;

    /**
     * @return array<string, array{string, string, string}>
     */
    public static function approvedStateProvider(): array
    {
        return [
            'forBook' => ['forBook', 'book', 'chapter'],
            'forManuscript' => ['forManuscript', 'manuscript', 'folio'],
            'forAudio' => ['forAudio', 'audio', 'segment'],
            'forVideo' => ['forVideo', 'video', 'scene'],
            'subBook' => ['subBook', 'book', 'sub-book'],
            'volume' => ['volume', 'book', 'volume'],
            'part' => ['part', 'book', 'part'],
            'bab' => ['bab', 'book', 'bab'],
            'chapter' => ['chapter', 'book', 'chapter'],
            'folio' => ['folio', 'manuscript', 'folio'],
            'page' => ['page', 'manuscript', 'page'],
            'segment' => ['segment', 'audio', 'segment'],
            'scene' => ['scene', 'video', 'scene'],
        ];
    }

    /**
     * @return array<string, array{string}>
     */
    public static function belowThresholdTypeProvider(): array
    {
        $cases = [];

        foreach (EditorNodeType::cases() as $editorNodeType) {
            $cases[$editorNodeType->value] = [$editorNodeType->value];
        }

        return $cases;
    }

    #[Test]
    #[DataProvider('approvedStateProvider')]
    public function it_creates_only_types_approved_for_the_entity(string $state, string $entityType, string $type): void
    {
        $node = ContentNode::factory()->{$state}()->create();

        $this->assertSame($entityType, $node->entity_type);
        $this->assertSame($type, $node->type);
        $this->assertTrue(
            ContentNodeType::from($node->type)->isValidFor(EntityType::from($node->entity_type)),
            "The {$state} state produced {$node->entity_type}/{$node->type} outside the approved matrix."
        );
        $this->assertModelExists($node);
    }

    #[Test]
    public function it_creates_folio_with_folio_number_and_without_page_number(): void
    {
        $node = ContentNode::factory()->folio()->create();

        $this->assertSame('folio', $node->type);
        $this->assertNotNull($node->folio_number);
        $this->assertNull($node->page_number);
    }

    #[Test]
    public function it_creates_page_with_page_number_and_without_folio_number(): void
    {
        $node = ContentNode::factory()->page()->create();

        $this->assertSame('page', $node->type);
        $this->assertNotNull($node->page_number);
        $this->assertNull($node->folio_number);
        $this->assertNull($node->folio_side);
    }

    #[Test]
    public function it_creates_timed_rows_with_valid_start_and_end_ranges(): void
    {
        $audio = ContentNode::factory()->segment()->create();
        $scene = ContentNode::factory()->scene()->create();
        $videoSegment = ContentNode::factory()->forVideo()->ofType('segment')->create();

        foreach ([$audio, $scene, $videoSegment] as $node) {
            $this->assertNotNull($node->start_ms);
            $this->assertNotNull($node->end_ms);
            $this->assertTrue($node->start_ms <= $node->end_ms);
        }

        $this->assertSame('audio', $audio->entity_type);
        $this->assertSame('segment', $audio->type);
        $this->assertSame('video', $videoSegment->entity_type);
        $this->assertSame('segment', $videoSegment->type);
    }

    #[Test]
    #[DataProvider('belowThresholdTypeProvider')]
    public function it_rejects_below_threshold_types_in_explicit_type_state(string $type): void
    {
        $this->expectException(\InvalidArgumentException::class);

        ContentNode::factory()->ofType($type)->make();
    }

    #[Test]
    public function it_does_not_expose_states_that_produce_below_threshold_types(): void
    {
        $factory = ContentNode::factory();

        foreach (['pageBreakAnchor', 'ayahQuote', 'hadithQuote', 'quote'] as $state) {
            $this->assertFalse(
                method_exists($factory, $state),
                "The {$state} state must not exist because its type lives below the decomposition threshold."
            );
        }
    }
}

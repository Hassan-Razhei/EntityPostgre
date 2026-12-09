<?php

namespace Tests\Unit\Services;

use App\Enums\ContentNodeType;
use App\Enums\EntityType;
use App\Models\Book;
use App\Models\ContentNode;
use App\Services\EntityContentService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ContentNodeTypeServiceTest extends TestCase
{
    use DatabaseTransactions;

    private EntityContentService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = new EntityContentService;
    }

    /**
     * @return array<string, array{EntityType, string}>
     */
    public static function allowedTypeProvider(): array
    {
        $cases = [];

        foreach (EntityType::cases() as $entityType) {
            foreach (ContentNodeType::allowedValuesFor($entityType) as $type) {
                $cases["{$entityType->value}: {$type}"] = [$entityType, $type];
            }
        }

        return $cases;
    }

    /**
     * @return array<string, array{EntityType, string}>
     */
    public static function rejectedTypeProvider(): array
    {
        return [
            'book rejects section' => [EntityType::BOOK, 'section'],
            'book rejects qism' => [EntityType::BOOK, 'qism'],
            'book rejects masalah' => [EntityType::BOOK, 'masalah'],
            'book rejects paragraph' => [EntityType::BOOK, 'paragraph'],
            'book rejects page' => [EntityType::BOOK, 'page'],
            'book rejects page break anchor' => [EntityType::BOOK, 'page_break_anchor'],
            'manuscript rejects section' => [EntityType::MANUSCRIPT, 'section'],
            'manuscript rejects paragraph' => [EntityType::MANUSCRIPT, 'paragraph'],
            'audio rejects scene' => [EntityType::AUDIO, 'scene'],
            'audio rejects track' => [EntityType::AUDIO, 'track'],
            'audio rejects marker' => [EntityType::AUDIO, 'marker'],
            'video rejects shot' => [EntityType::VIDEO, 'shot'],
            'video rejects folio' => [EntityType::VIDEO, 'folio'],
        ];
    }

    #[Test]
    #[DataProvider('allowedTypeProvider')]
    public function it_accepts_every_matrix_approved_type_for_its_entity(EntityType $entityType, string $type): void
    {
        $entity = $entityType->modelClass()::factory()->create();

        $node = $this->service->createNode($entity, [
            'type' => $type,
            'title' => "Valid {$type}",
        ]);

        $this->assertInstanceOf(ContentNode::class, $node);
        $this->assertSame($entityType->value, $node->entity_type);
        $this->assertSame($type, $node->type);
        $this->assertModelExists($node);
    }

    #[Test]
    #[DataProvider('rejectedTypeProvider')]
    public function it_rejects_types_outside_the_matrix_before_touching_the_database(EntityType $entityType, string $type): void
    {
        $entity = $entityType->modelClass()::factory()->create();
        $title = "Rejected {$entityType->value} {$type}";

        DB::flushQueryLog();
        DB::enableQueryLog();

        $caught = null;

        try {
            $this->service->createNode($entity, [
                'type' => $type,
                'title' => $title,
            ]);
        } catch (ValidationException $exception) {
            $caught = $exception;
        } finally {
            DB::disableQueryLog();
        }

        $this->assertInstanceOf(ValidationException::class, $caught);
        $this->assertArrayHasKey('type', $caught->errors());
        $this->assertSame([], DB::getQueryLog());
        $this->assertDatabaseMissing('content_nodes', ['title' => $title]);
    }

    #[Test]
    public function it_validates_add_node_types_before_querying_the_database(): void
    {
        $book = Book::factory()->create();

        DB::flushQueryLog();
        DB::enableQueryLog();

        $caught = null;

        try {
            $this->service->addNode($book, 'masalah', 'Rejected Masalah');
        } catch (ValidationException $exception) {
            $caught = $exception;
        } finally {
            DB::disableQueryLog();
        }

        $this->assertInstanceOf(ValidationException::class, $caught);
        $this->assertSame([], DB::getQueryLog());
        $this->assertDatabaseMissing('content_nodes', ['title' => 'Rejected Masalah']);
    }

    #[Test]
    public function it_requires_a_content_type(): void
    {
        $book = Book::factory()->create();

        $this->expectException(ValidationException::class);

        $this->service->createNode($book, [
            'title' => 'Missing Type',
        ]);
    }
}

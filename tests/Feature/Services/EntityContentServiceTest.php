<?php

namespace Tests\Feature\Services;

use App\Models\Book;
use App\Services\EntityContentService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class EntityContentServiceTest extends TestCase
{
    use DatabaseTransactions;

    /**
     * @return array<string, array{string}>
     */
    public static function allowedTypeProvider(): array
    {
        return [
            'sub-book' => ['sub-book'],
            'volume' => ['volume'],
            'part' => ['part'],
            'bab' => ['bab'],
            'chapter' => ['chapter'],
        ];
    }

    /**
     * @return array<string, array{string}>
     */
    public static function rejectedTypeProvider(): array
    {
        return [
            'masalah' => ['masalah'],
            'section' => ['section'],
            'qism' => ['qism'],
            'paragraph' => ['paragraph'],
            'page' => ['page'],
            'folio from another entity matrix' => ['folio'],
        ];
    }

    #[Test]
    #[DataProvider('allowedTypeProvider')]
    public function it_creates_a_book_child_with_an_allowed_type(string $type): void
    {
        $book = Book::factory()->create();
        $service = new EntityContentService;

        $node = $service->createNode($book, [
            'type' => $type,
            'title' => "Allowed {$type}",
        ]);

        $this->assertSame($type, $node->type);
        $this->assertSame($book->id, $node->entity_id);
        $this->assertSame('book', $node->entity_type);
        $this->assertDatabaseHas('content_nodes', [
            'id' => $node->id,
            'entity_type' => 'book',
            'entity_id' => $book->id,
            'type' => $type,
        ]);
    }

    #[Test]
    #[DataProvider('rejectedTypeProvider')]
    public function it_rejects_a_disallowed_type_before_any_database_query(string $type): void
    {
        $book = Book::factory()->create();
        $service = new EntityContentService;

        DB::flushQueryLog();
        DB::enableQueryLog();

        try {
            $service->createNode($book, [
                'type' => $type,
                'title' => "Rejected {$type}",
            ]);

            $this->fail("Expected a ValidationException for the content type [{$type}].");
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('type', $exception->errors());
        } finally {
            $queryLog = DB::getQueryLog();
            DB::disableQueryLog();
        }

        $this->assertCount(0, $queryLog, "The rejected type [{$type}] reached the database before validation.");
        $this->assertDatabaseMissing('content_nodes', [
            'entity_id' => $book->id,
            'title' => "Rejected {$type}",
        ]);
    }

    #[Test]
    public function it_requires_a_type_instead_of_defaulting_to_chapter(): void
    {
        $book = Book::factory()->create();
        $service = new EntityContentService;

        $exception = null;

        try {
            $service->createNode($book, [
                'title' => 'Default child',
            ]);
        } catch (ValidationException $caught) {
            $exception = $caught;
        }

        $this->assertNotNull($exception);
        $this->assertArrayHasKey('type', $exception->errors());

        $this->assertSame(0, $book->nodes()->count());
        $this->assertDatabaseMissing('content_nodes', [
            'entity_id' => $book->id,
            'title' => 'Default child',
        ]);
    }

    #[Test]
    public function it_persists_parent_id_and_explicit_order_for_allowed_types(): void
    {
        $book = Book::factory()->create();
        $service = new EntityContentService;

        $volume = $service->createNode($book, [
            'type' => 'volume',
            'title' => 'Volume One',
        ]);

        $chapter = $service->createNode($book, [
            'parent_id' => $volume->id,
            'type' => 'chapter',
            'title' => 'Chapter One',
            'order' => 7,
        ]);

        $this->assertSame($volume->id, $chapter->parent_id);
        $this->assertSame(7, $chapter->order);
        $this->assertDatabaseHas('content_nodes', [
            'id' => $chapter->id,
            'parent_id' => $volume->id,
            'type' => 'chapter',
            'order' => 7,
        ]);
    }
}

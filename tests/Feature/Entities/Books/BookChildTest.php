<?php

namespace Tests\Feature\Entities\Books;

use App\Enums\EditorNodeType;
use App\Models\Audio;
use App\Models\Book;
use App\Models\ContentNode;
use App\Models\Video;
use App\Services\EntityContentService;
use Database\Seeders\BookContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class BookChildTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function it_can_create_a_book_child_node_in_postgresql(): void
    {
        // 1. Create a Book in PostgreSQL
        $book = Book::factory()->create([
            'title' => 'Test Book for ContentNode',
        ]);

        // 2. Create ContentNode in PostgreSQL
        $content = $book->nodes()->create([
            'type' => 'chapter',
            'title' => 'Chapter 1: The Beginning',
            'order' => 1,
            'content_json' => [
                [
                    'type' => 'heading',
                    'attrs' => ['level' => 1],
                    'content' => [
                        ['type' => 'text', 'text' => 'Chapter 1: The Beginning'],
                    ],
                ],
                [
                    'type' => 'paragraph',
                    'content' => [
                        ['type' => 'text', 'text' => 'Hello from PostgreSQL!'],
                    ],
                ],
            ],
        ]);

        // 3. Assertions
        $this->assertNotNull($content->id);
        $this->assertEquals($book->id, $content->entity_id);
        $this->assertEquals('book', $content->entity_type);

        // Find it back from PostgreSQL
        $retrieved = ContentNode::find($content->id);
        $this->assertEquals('Chapter 1: The Beginning', $retrieved->content_json[0]['content'][0]['text']);
        $this->assertEquals('Hello from PostgreSQL!', $retrieved->content_json[1]['content'][0]['text']);
    }

    #[Test]
    public function it_can_update_nested_content_blocks(): void
    {
        $book = Book::factory()->create();

        $content = $book->nodes()->create([
            'type' => 'chapter',
            'title' => 'Chapter Test',
            'content_json' => [['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'Old Title']]]],
        ]);

        $content->update([
            'content_json' => [['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'New Title']]]],
        ]);

        $this->assertEquals('New Title', ContentNode::find($content->id)->content_json[0]['content'][0]['text']);
    }

    #[Test]
    public function a_book_can_access_its_children_nodes(): void
    {
        $book = Book::factory()->create();

        $book->nodes()->create([
            'type' => 'chapter',
            'title' => 'Chapter 1',
        ]);

        $this->assertCount(1, $book->children);
        $this->assertEquals('Chapter 1', $book->children->first()->title);
    }

    #[Test]
    public function entity_content_service_can_manage_hierarchy(): void
    {
        $service = new EntityContentService;
        $book = Book::factory()->create();

        $part = $service->createNode($book, [
            'type' => 'part',
            'title' => 'Part One',
            'order' => 1,
        ]);

        $chapter = $service->createNode($book, [
            'parent_id' => $part->id,
            'type' => 'chapter',
            'title' => 'Chapter One',
            'order' => 1,
        ]);

        $hierarchy = $service->getHierarchyForTree($book);
        $chapterPayload = $hierarchy->firstWhere('title', 'Chapter One');

        $this->assertCount(2, $hierarchy);
        $this->assertNotNull($chapterPayload);
        $this->assertEquals($chapter->id, $chapterPayload->id);
        $this->assertEquals('chapter', $chapterPayload->type);
        $this->assertEquals($part->id, $chapterPayload->parent_id);
    }

    #[Test]
    public function book_content_seeder_preserves_hierarchy_and_chapter_blocks(): void
    {
        // This is the db:seed path for demo book content.
        (new BookContentSeeder)->run();

        $book = Book::query()
            ->where('slug', 'fath-al-bari')
            ->orWhere('title', 'فتح الباري شرح صحيح البخاري')
            ->firstOrFail();

        $subBook = $book->nodes()
            ->where('type', 'sub-book')
            ->whereNull('parent_id')
            ->orderBy('order')
            ->firstOrFail();

        $this->assertSame(1, (int) $subBook->order);
        $this->assertNull($subBook->parent_id);

        $subBookBlocks = $subBook->content_json;
        $this->assertCount(1, $subBookBlocks);
        $this->assertSame(EditorNodeType::PARAGRAPH->value, $subBookBlocks[0]['type']);

        $expectedSubBookBody = 'كتاب «كتاب العلم» من «فتح الباري شرح صحيح البخاري»: مدخل عام يبيّن موضوع الكتاب وأبوابه ومكانته بين أبواب المصنف.';
        $this->assertSame($expectedSubBookBody, $subBookBlocks[0]['content'][0]['text']);
        $this->assertStringStartsWith('<p>', $subBook->content_html);
        $this->assertSame($expectedSubBookBody, $subBook->plain_text);

        $part = $book->nodes()
            ->where('parent_id', $subBook->id)
            ->where('type', 'part')
            ->orderBy('order')
            ->firstOrFail();

        $this->assertSame(1, (int) $part->order);

        $chapter = $book->nodes()
            ->where('parent_id', $part->id)
            ->where('type', 'chapter')
            ->orderBy('order')
            ->firstOrFail();

        $this->assertSame(1, (int) $chapter->order);

        $blocks = $chapter->content_json;

        $this->assertCount(9, $blocks);

        $types = array_column($blocks, 'type');
        foreach ([
            EditorNodeType::PARAGRAPH->value,
            'verse',
            EditorNodeType::QURANIC_VERSE->value,
            EditorNodeType::HADITH->value,
            EditorNodeType::BLOCKQUOTE->value,
            EditorNodeType::PAGE_BREAK_ANCHOR->value,
        ] as $expectedType) {
            $this->assertContains($expectedType, $types);
        }

        // The helper appends `body`-based blocks as plain paragraphs (legacy behavior),
        // so the sibling `annotations` stay on the raw verse block only.
        $firstParagraph = $blocks[0];
        $this->assertSame(EditorNodeType::PARAGRAPH->value, $firstParagraph['type']);
        $this->assertStringContainsString('[1]', $firstParagraph['content'][0]['text']);
        $this->assertStringContainsString('[2]', $firstParagraph['content'][0]['text']);

        $verse = collect($blocks)->firstWhere('type', 'verse');
        $this->assertNotNull($verse);
        $this->assertCount(1, $verse['annotations']);

        $this->assertSame(4, substr_count($chapter->content_html, '<p>'));
        $this->assertStringNotContainsString($verse['first_part'], $chapter->plain_text);
    }

    #[Test]
    public function deleting_a_book_deletes_its_content_nodes(): void
    {
        $book = Book::factory()->create();

        $node = $book->nodes()->create([
            'type' => 'chapter',
            'title' => 'Chapter to be deleted',
        ]);

        $this->assertDatabaseHas('content_nodes', ['id' => $node->id, 'deleted_at' => null]);

        // Soft delete book -> nodes are soft deleted
        $book->delete();
        $this->assertSoftDeleted('content_nodes', ['id' => $node->id]);

        // Force delete book -> nodes are completely removed
        $book->forceDelete();
        $this->assertDatabaseMissing('content_nodes', ['id' => $node->id]);
    }

    #[Test]
    public function content_nodes_support_parent_foreign_keys_and_relations(): void
    {
        $book = Book::factory()->create();
        $bookChild = ContentNode::create([
            'book_id' => $book->id,
            'title' => 'Adapter Chapter',
            'slug' => 'adapter-chapter-'.uniqid(),
            'order' => 1,
            'content_blocks' => [['type' => 'paragraph', 'text' => 'Hello']],
        ]);

        $this->assertEquals($book->id, $bookChild->book_id);
        $this->assertEquals('book', $bookChild->entity_type);
        $this->assertEquals($book->id, $bookChild->book->id);

        $audio = Audio::factory()->create();
        $segment = ContentNode::create([
            'audio_id' => $audio->id,
            'title' => 'Adapter Audio Segment',
            'slug' => 'adapter-audio-seg-'.uniqid(),
            'order' => 1,
            'start_time' => 10.5,
            'end_time' => 20.5,
        ]);
        $this->assertEquals($audio->id, $segment->audio_id);
        $this->assertEquals('audio', $segment->entity_type);
        $this->assertEquals(10.5, $segment->start_time);
        $this->assertEquals($audio->id, $segment->audio->id);

        $video = Video::factory()->create();
        $vSegment = ContentNode::create([
            'video_id' => $video->id,
            'title' => 'Adapter Video Segment',
            'slug' => 'adapter-video-seg-'.uniqid(),
            'order' => 1,
            'description' => 'A test scene',
        ]);
        $this->assertEquals($video->id, $vSegment->video_id);
        $this->assertEquals('video', $vSegment->entity_type);
        $this->assertEquals('A test scene', $vSegment->description);
        $this->assertEquals($video->id, $vSegment->video->id);
    }
}

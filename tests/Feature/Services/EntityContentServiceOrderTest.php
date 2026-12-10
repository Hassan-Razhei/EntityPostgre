<?php

namespace Tests\Feature\Services;

use App\Models\Book;
use App\Models\ContentNode;
use App\Services\EntityContentService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class EntityContentServiceOrderTest extends TestCase
{
    use DatabaseTransactions;

    #[Test]
    public function it_reorders_siblings_without_touching_their_paths_or_depths(): void
    {
        $book = Book::factory()->create();

        $volume = ContentNode::factory()->forEntity($book)->create([
            'type' => 'volume',
            'title' => 'مجلد الترتيب',
            'slug' => 'order-reorder-volume',
        ]);

        $parent = ContentNode::factory()->childOf($volume)->create([
            'type' => 'part',
            'title' => 'الجزء الجامع',
            'slug' => 'order-reorder-parent',
        ]);

        $first = ContentNode::factory()->childOf($parent)->create([
            'type' => 'chapter',
            'title' => 'الفصل الأول',
            'slug' => 'order-reorder-first',
            'order' => 0,
        ]);

        $second = ContentNode::factory()->childOf($parent)->create([
            'type' => 'chapter',
            'title' => 'الفصل الثاني',
            'slug' => 'order-reorder-second',
            'order' => 1,
        ]);

        $firstBefore = DB::table('content_nodes')->where('id', $first->id)->first();
        $secondBefore = DB::table('content_nodes')->where('id', $second->id)->first();

        (new EntityContentService)->updateOrder($book, [
            ['id' => $first->id, 'parent_id' => $parent->id, 'order' => 5],
            ['id' => $second->id, 'parent_id' => $parent->id, 'order' => 0],
        ]);

        $firstAfter = DB::table('content_nodes')->where('id', $first->id)->first();
        $secondAfter = DB::table('content_nodes')->where('id', $second->id)->first();

        $this->assertSame(5, (int) $firstAfter->order);
        $this->assertSame(0, (int) $secondAfter->order);

        $this->assertSame($parent->id, $firstAfter->parent_id);
        $this->assertSame($firstBefore->path, $firstAfter->path);
        $this->assertSame((int) $firstBefore->depth, (int) $firstAfter->depth);

        $this->assertSame($parent->id, $secondAfter->parent_id);
        $this->assertSame($secondBefore->path, $secondAfter->path);
        $this->assertSame((int) $secondBefore->depth, (int) $secondAfter->depth);
    }

    #[Test]
    public function it_moves_a_node_to_a_new_parent_updating_paths_and_depths(): void
    {
        $book = Book::factory()->create();

        $source = ContentNode::factory()->forEntity($book)->create([
            'type' => 'volume',
            'title' => 'المجلد المصدر',
            'slug' => 'order-move-source-volume',
        ]);

        $target = ContentNode::factory()->forEntity($book)->create([
            'type' => 'volume',
            'title' => 'المجلد الهدف',
            'slug' => 'order-move-target-volume',
        ]);

        $node = ContentNode::factory()->childOf($source)->create([
            'type' => 'part',
            'title' => 'الجزء المنقول',
            'slug' => 'order-move-part',
            'order' => 0,
        ]);

        $descendant = ContentNode::factory()->childOf($node)->create([
            'type' => 'chapter',
            'title' => 'الفصل التابع',
            'slug' => 'order-move-descendant',
        ]);

        (new EntityContentService)->updateOrder($book, [
            ['id' => $node->id, 'parent_id' => $target->id, 'order' => 4],
        ]);

        $sourceRow = DB::table('content_nodes')->where('id', $source->id)->first();
        $targetRow = DB::table('content_nodes')->where('id', $target->id)->first();
        $nodeRow = DB::table('content_nodes')->where('id', $node->id)->first();
        $descendantRow = DB::table('content_nodes')->where('id', $descendant->id)->first();

        $targetLabel = str_replace('-', '_', $target->id);
        $nodeLabel = str_replace('-', '_', $node->id);
        $descendantLabel = str_replace('-', '_', $descendant->id);

        $this->assertSame($target->id, $nodeRow->parent_id);
        $this->assertSame($targetLabel.'.'.$nodeLabel, $nodeRow->path);
        $this->assertSame(1, (int) $nodeRow->depth);
        $this->assertSame(4, (int) $nodeRow->order);

        $this->assertSame($targetLabel.'.'.$nodeLabel.'.'.$descendantLabel, $descendantRow->path);
        $this->assertSame(2, (int) $descendantRow->depth);

        $this->assertTrue((bool) $sourceRow->is_leaf);
        $this->assertFalse((bool) $targetRow->is_leaf);
    }

    #[Test]
    public function it_rolls_back_the_batch_when_a_move_targets_a_descendant(): void
    {
        $book = Book::factory()->create();

        $root = ContentNode::factory()->forEntity($book)->create([
            'type' => 'volume',
            'title' => 'المجلد الأول',
            'slug' => 'order-rollback-volume',
        ]);

        $part = ContentNode::factory()->childOf($root)->create([
            'type' => 'part',
            'title' => 'الجزء الأول',
            'slug' => 'order-rollback-part',
            'order' => 0,
        ]);

        $chapter = ContentNode::factory()->childOf($part)->create([
            'type' => 'chapter',
            'title' => 'الفصل الأول',
            'slug' => 'order-rollback-chapter',
            'order' => 0,
        ]);

        $grandchild = ContentNode::factory()->childOf($chapter)->create([
            'type' => 'chapter',
            'title' => 'الفصل الفرعي',
            'slug' => 'order-rollback-grandchild',
        ]);

        $chapterBefore = DB::table('content_nodes')->where('id', $chapter->id)->first();
        $partBefore = DB::table('content_nodes')->where('id', $part->id)->first();

        $exception = null;

        try {
            (new EntityContentService)->updateOrder($book, [
                ['id' => $chapter->id, 'parent_id' => $part->id, 'order' => 7],
                ['id' => $part->id, 'parent_id' => $grandchild->id, 'order' => 0],
            ]);
        } catch (QueryException $caught) {
            $exception = $caught;
        }

        $this->assertNotNull($exception);
        $this->assertSame('23514', (string) $exception->getCode());
        $this->assertStringContainsString('تابعة', $exception->getMessage());

        $chapterAfter = DB::table('content_nodes')->where('id', $chapter->id)->first();
        $partAfter = DB::table('content_nodes')->where('id', $part->id)->first();

        $this->assertSame((int) $chapterBefore->order, (int) $chapterAfter->order);
        $this->assertSame($chapterBefore->path, $chapterAfter->path);
        $this->assertSame($root->id, $partAfter->parent_id);
        $this->assertSame($partBefore->path, $partAfter->path);
    }

    #[Test]
    public function it_keeps_the_current_parent_when_parent_id_is_absent(): void
    {
        $book = Book::factory()->create();

        $parent = ContentNode::factory()->forEntity($book)->create([
            'type' => 'volume',
            'title' => 'المجلد الحالي',
            'slug' => 'order-absent-parent-volume',
        ]);

        ContentNode::factory()->forEntity($book)->create([
            'type' => 'volume',
            'title' => 'مجلد آخر',
            'slug' => 'order-absent-parent-other',
        ]);

        $node = ContentNode::factory()->childOf($parent)->create([
            'type' => 'part',
            'title' => 'الجزء الثابت',
            'slug' => 'order-absent-parent-part',
            'order' => 2,
        ]);

        $before = DB::table('content_nodes')->where('id', $node->id)->first();

        (new EntityContentService)->updateOrder($book, [
            ['id' => $node->id, 'order' => 9],
        ]);

        $after = DB::table('content_nodes')->where('id', $node->id)->first();

        $this->assertSame($parent->id, $after->parent_id);
        $this->assertSame($before->path, $after->path);
        $this->assertSame(9, (int) $after->order);
    }

    #[Test]
    public function it_keeps_the_current_order_when_order_is_absent(): void
    {
        $book = Book::factory()->create();

        $parent = ContentNode::factory()->forEntity($book)->create([
            'type' => 'volume',
            'title' => 'مجلد الترتيب الحالي',
            'slug' => 'order-absent-order-volume',
        ]);

        $node = ContentNode::factory()->childOf($parent)->create([
            'type' => 'part',
            'title' => 'الجزء الثابت ترتيباً',
            'slug' => 'order-absent-order-part',
            'order' => 4,
        ]);

        $before = DB::table('content_nodes')->where('id', $node->id)->first();

        (new EntityContentService)->updateOrder($book, [
            ['id' => $node->id, 'parent_id' => $parent->id],
        ]);

        $after = DB::table('content_nodes')->where('id', $node->id)->first();

        $this->assertSame(4, (int) $after->order);
        $this->assertSame($parent->id, $after->parent_id);
        $this->assertSame($before->path, $after->path);
    }

    #[Test]
    public function it_delegates_writes_to_move_content_node_without_direct_updates(): void
    {
        $book = Book::factory()->create();

        $source = ContentNode::factory()->forEntity($book)->create([
            'type' => 'volume',
            'title' => 'المجلد المصدر',
            'slug' => 'order-delegation-source',
        ]);

        $target = ContentNode::factory()->forEntity($book)->create([
            'type' => 'volume',
            'title' => 'المجلد الهدف',
            'slug' => 'order-delegation-target',
        ]);

        $node = ContentNode::factory()->childOf($source)->create([
            'type' => 'part',
            'title' => 'الجزء المنقول',
            'slug' => 'order-delegation-part',
            'order' => 1,
        ]);

        DB::flushQueryLog();
        DB::enableQueryLog();

        try {
            (new EntityContentService)->updateOrder($book, [
                ['id' => $node->id, 'parent_id' => $target->id, 'order' => 3],
            ]);
        } finally {
            $queries = DB::getQueryLog();
            DB::disableQueryLog();
        }

        $moveCalls = collect($queries)->filter(
            fn (array $entry): bool => str_contains($entry['query'], 'move_content_node'),
        );

        $directUpdates = collect($queries)->filter(
            fn (array $entry): bool => preg_match('/^\s*update\s+/i', $entry['query']) === 1,
        );

        $this->assertCount(1, $moveCalls);
        $this->assertCount(0, $directUpdates, 'updateOrder must not issue direct UPDATE statements.');
    }
}

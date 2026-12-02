<?php

namespace Tests\Feature\ContentNodes;

use App\Models\Book;
use App\Models\ContentNode;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ContentNodeMoveTest extends TestCase
{
    use DatabaseTransactions;

    /**
     * نقل فصل إلى الجذر يعيد كتابة مسار العقدة وشجرتها، ويضبط العمق والورقة للأب القديم.
     */
    public function test_moving_chapter_to_root_updates_subtree_paths_depths_and_leaf_flags(): void
    {
        $book = Book::factory()->create();

        $root = ContentNode::factory()->forEntity($book)->create([
            'type' => 'volume',
            'title' => 'المجلد الأول',
            'slug' => 'move-root-volume',
        ]);

        $part = ContentNode::factory()->childOf($root)->create([
            'type' => 'part',
            'title' => 'الجزء الأول',
            'slug' => 'move-root-part',
        ]);

        $chapter = ContentNode::factory()->childOf($part)->create([
            'type' => 'chapter',
            'title' => 'الفصل الأول',
            'slug' => 'move-root-chapter',
        ]);

        $child = ContentNode::factory()->childOf($chapter)->create([
            'type' => 'chapter',
            'title' => 'الفصل الفرعي',
            'slug' => 'move-root-subchapter',
        ]);

        DB::select('SELECT move_content_node(?::uuid, ?::uuid, ?::integer)', [$chapter->id, null, 4]);

        $chapterRow = DB::table('content_nodes')->where('id', $chapter->id)->first();
        $childRow = DB::table('content_nodes')->where('id', $child->id)->first();
        $partRow = DB::table('content_nodes')->where('id', $part->id)->first();
        $rootRow = DB::table('content_nodes')->where('id', $root->id)->first();

        $chapterLabel = str_replace('-', '_', $chapter->id);
        $childLabel = str_replace('-', '_', $child->id);

        $this->assertNull($chapterRow->parent_id);
        $this->assertSame($chapterLabel, $chapterRow->path);
        $this->assertSame(0, (int) $chapterRow->depth);
        $this->assertSame(4, (int) $chapterRow->order);
        $this->assertFalse((bool) $chapterRow->is_leaf);

        $this->assertSame($chapterLabel.'.'.$childLabel, $childRow->path);
        $this->assertSame(1, (int) $childRow->depth);
        $this->assertTrue((bool) $childRow->is_leaf);

        $this->assertTrue((bool) $partRow->is_leaf);
        $this->assertFalse((bool) $rootRow->is_leaf);

        foreach ([$chapterRow, $childRow] as $row) {
            $derivedDepth = DB::selectOne('SELECT nlevel(?::ltree) - 1 AS depth', [$row->path])->depth;

            $this->assertSame((int) $row->depth, (int) $derivedDepth);
        }
    }

    /**
     * نقل جزء إلى أب آخر يعيد كتابة مسارات كل الأبناء والأحفاد وأعماقهم.
     */
    public function test_moving_part_to_another_parent_updates_all_descendant_paths_and_depths(): void
    {
        $book = Book::factory()->create();

        $sourceRoot = ContentNode::factory()->forEntity($book)->create([
            'type' => 'volume',
            'title' => 'المجلد المصدر',
            'slug' => 'move-source-volume',
        ]);

        $targetRoot = ContentNode::factory()->forEntity($book)->create([
            'type' => 'volume',
            'title' => 'المجلد الهدف',
            'slug' => 'move-target-volume',
        ]);

        $part = ContentNode::factory()->childOf($sourceRoot)->create([
            'type' => 'part',
            'title' => 'الجزء المنقول',
            'slug' => 'move-transferred-part',
        ]);

        $chapter = ContentNode::factory()->childOf($part)->create([
            'type' => 'chapter',
            'title' => 'الفصل التابع',
            'slug' => 'move-transfer-chapter',
        ]);

        $child = ContentNode::factory()->childOf($chapter)->create([
            'type' => 'chapter',
            'title' => 'الفصل الفرعي',
            'slug' => 'move-transfer-subchapter',
        ]);

        DB::select('SELECT move_content_node(?::uuid, ?::uuid, ?::integer)', [$part->id, $targetRoot->id, 2]);

        $sourceLabel = str_replace('-', '_', $sourceRoot->id);
        $targetLabel = str_replace('-', '_', $targetRoot->id);
        $partLabel = str_replace('-', '_', $part->id);
        $chapterLabel = str_replace('-', '_', $chapter->id);
        $childLabel = str_replace('-', '_', $child->id);

        $partRow = DB::table('content_nodes')->where('id', $part->id)->first();
        $chapterRow = DB::table('content_nodes')->where('id', $chapter->id)->first();
        $childRow = DB::table('content_nodes')->where('id', $child->id)->first();
        $sourceRow = DB::table('content_nodes')->where('id', $sourceRoot->id)->first();
        $targetRow = DB::table('content_nodes')->where('id', $targetRoot->id)->first();

        $this->assertSame($targetRoot->id, $partRow->parent_id);
        $this->assertSame($targetLabel.'.'.$partLabel, $partRow->path);
        $this->assertSame(1, (int) $partRow->depth);
        $this->assertSame(2, (int) $partRow->order);
        $this->assertFalse((bool) $partRow->is_leaf);

        $this->assertSame($targetLabel.'.'.$partLabel.'.'.$chapterLabel, $chapterRow->path);
        $this->assertSame(2, (int) $chapterRow->depth);

        $this->assertSame($targetLabel.'.'.$partLabel.'.'.$chapterLabel.'.'.$childLabel, $childRow->path);
        $this->assertSame(3, (int) $childRow->depth);

        $this->assertTrue((bool) $sourceRow->is_leaf);
        $this->assertFalse((bool) $targetRow->is_leaf);

        $this->assertSame($sourceLabel, $sourceRow->path);

        foreach ([$partRow, $chapterRow, $childRow] as $row) {
            $derivedDepth = DB::selectOne('SELECT nlevel(?::ltree) - 1 AS depth', [$row->path])->depth;

            $this->assertSame((int) $row->depth, (int) $derivedDepth);
        }
    }

    /**
     * النقل إلى عقدة تابعة مرفوض بوصفه دورة مفرغة، ولا يمس العقدة.
     */
    public function test_moving_node_into_its_descendant_is_rejected(): void
    {
        $book = Book::factory()->create();

        $root = ContentNode::factory()->forEntity($book)->create([
            'type' => 'volume',
            'title' => 'المجلد الأول',
            'slug' => 'move-cycle-volume',
        ]);

        $part = ContentNode::factory()->childOf($root)->create([
            'type' => 'part',
            'title' => 'الجزء الأول',
            'slug' => 'move-cycle-part',
        ]);

        $chapter = ContentNode::factory()->childOf($part)->create([
            'type' => 'chapter',
            'title' => 'الفصل الأول',
            'slug' => 'move-cycle-chapter',
        ]);

        $originalPath = DB::table('content_nodes')->where('id', $part->id)->value('path');
        $descendantPath = DB::table('content_nodes')->where('id', $chapter->id)->value('path');

        $exception = null;

        try {
            DB::transaction(function () use ($part, $chapter): void {
                DB::select('SELECT move_content_node(?::uuid, ?::uuid, ?::integer)', [$part->id, $chapter->id, 0]);
            });
        } catch (QueryException $caught) {
            $exception = $caught;
        }

        $this->assertNotNull($exception);
        $this->assertSame('23514', (string) $exception->getCode());
        $this->assertStringContainsString('تابعة', $exception->getMessage());

        $partRow = DB::table('content_nodes')->where('id', $part->id)->first();

        $this->assertSame($root->id, $partRow->parent_id);
        $this->assertSame($originalPath, $partRow->path);
        $this->assertSame($descendantPath, DB::table('content_nodes')->where('id', $chapter->id)->value('path'));
    }

    /**
     * النقل إلى أب ينتمي لأصل (entity_id) مختلف مرفوض.
     */
    public function test_moving_node_to_parent_of_another_entity_is_rejected(): void
    {
        $sourceBook = Book::factory()->create();
        $otherBook = Book::factory()->create();

        $node = ContentNode::factory()->forEntity($sourceBook)->create([
            'type' => 'chapter',
            'title' => 'فصل الكتاب الأول',
            'slug' => 'move-entity-chapter',
        ]);

        $foreignParent = ContentNode::factory()->forEntity($otherBook)->create([
            'type' => 'volume',
            'title' => 'مجلد كتاب آخر',
            'slug' => 'move-entity-foreign-volume',
        ]);

        $originalPath = DB::table('content_nodes')->where('id', $node->id)->value('path');

        $exception = null;

        try {
            DB::transaction(function () use ($node, $foreignParent): void {
                DB::select('SELECT move_content_node(?::uuid, ?::uuid, ?::integer)', [$node->id, $foreignParent->id, 0]);
            });
        } catch (QueryException $caught) {
            $exception = $caught;
        }

        $this->assertNotNull($exception);
        $this->assertSame('23514', (string) $exception->getCode());
        $this->assertStringContainsString('أصل مختلف', $exception->getMessage());

        $nodeRow = DB::table('content_nodes')->where('id', $node->id)->first();

        $this->assertNull($nodeRow->parent_id);
        $this->assertSame($originalPath, $nodeRow->path);
    }

    /**
     * إعادة الترتيب داخل الأب نفسه تغير order فقط، ولا تمس المسار أو العمق.
     */
    public function test_reordering_within_same_parent_changes_order_without_touching_paths_or_depths(): void
    {
        $book = Book::factory()->create();

        $root = ContentNode::factory()->forEntity($book)->create([
            'type' => 'volume',
            'title' => 'المجلد الأول',
            'slug' => 'move-reorder-volume',
        ]);

        $parent = ContentNode::factory()->childOf($root)->create([
            'type' => 'part',
            'title' => 'الجزء الأول',
            'slug' => 'move-reorder-part',
        ]);

        $first = ContentNode::factory()->childOf($parent)->create([
            'type' => 'chapter',
            'title' => 'الفصل الأول',
            'slug' => 'move-reorder-first',
            'order' => 0,
        ]);

        $second = ContentNode::factory()->childOf($parent)->create([
            'type' => 'chapter',
            'title' => 'الفصل الثاني',
            'slug' => 'move-reorder-second',
            'order' => 1,
        ]);

        $firstChild = ContentNode::factory()->childOf($first)->create([
            'type' => 'chapter',
            'title' => 'الفصل الفرعي',
            'slug' => 'move-reorder-subchapter',
        ]);

        $firstPathBefore = DB::table('content_nodes')->where('id', $first->id)->value('path');
        $firstChildPathBefore = DB::table('content_nodes')->where('id', $firstChild->id)->value('path');

        DB::select('SELECT move_content_node(?::uuid, ?::uuid, ?::integer)', [$first->id, $parent->id, 9]);

        $firstRow = DB::table('content_nodes')->where('id', $first->id)->first();
        $firstChildRow = DB::table('content_nodes')->where('id', $firstChild->id)->first();
        $secondRow = DB::table('content_nodes')->where('id', $second->id)->first();
        $parentRow = DB::table('content_nodes')->where('id', $parent->id)->first();

        $this->assertSame($parent->id, $firstRow->parent_id);
        $this->assertSame(9, (int) $firstRow->order);
        $this->assertSame($firstPathBefore, $firstRow->path);
        $this->assertSame(2, (int) $firstRow->depth);

        $this->assertSame($firstChildPathBefore, $firstChildRow->path);
        $this->assertSame(3, (int) $firstChildRow->depth);

        $this->assertSame(1, (int) $secondRow->order);
        $this->assertFalse((bool) $parentRow->is_leaf);
    }

    /**
     * is_leaf يعتمد على الأبناء الفيزيائيين، ويشمل المحذوفين ناعماً عند إعادة الضبط.
     */
    public function test_is_leaf_recalculation_counts_soft_deleted_children_as_physical(): void
    {
        $book = Book::factory()->create();

        $root = ContentNode::factory()->forEntity($book)->create([
            'type' => 'volume',
            'title' => 'المجلد الأول',
            'slug' => 'move-leaf-volume',
        ]);

        $oldParent = ContentNode::factory()->childOf($root)->create([
            'type' => 'part',
            'title' => 'الجزء القديم',
            'slug' => 'move-leaf-old-part',
        ]);

        $newParent = ContentNode::factory()->childOf($root)->create([
            'type' => 'part',
            'title' => 'الجزء الجديد',
            'slug' => 'move-leaf-new-part',
        ]);

        $movedChild = ContentNode::factory()->childOf($oldParent)->create([
            'type' => 'chapter',
            'title' => 'الفصل المنقول',
            'slug' => 'move-leaf-moved-chapter',
        ]);

        $trashedChild = ContentNode::factory()->childOf($oldParent)->create([
            'type' => 'chapter',
            'title' => 'الفصل المحذوف ناعماً',
            'slug' => 'move-leaf-trashed-chapter',
        ]);

        $existingChild = ContentNode::factory()->childOf($newParent)->create([
            'type' => 'chapter',
            'title' => 'الفصل القائم',
            'slug' => 'move-leaf-existing-chapter',
        ]);

        $trashedChild->delete();

        $this->assertFalse((bool) DB::table('content_nodes')->where('id', $oldParent->id)->value('is_leaf'));
        $this->assertFalse((bool) DB::table('content_nodes')->where('id', $newParent->id)->value('is_leaf'));

        DB::select('SELECT move_content_node(?::uuid, ?::uuid, ?::integer)', [$movedChild->id, $newParent->id, 1]);

        $this->assertFalse((bool) DB::table('content_nodes')->where('id', $oldParent->id)->value('is_leaf'));
        $this->assertFalse((bool) DB::table('content_nodes')->where('id', $newParent->id)->value('is_leaf'));

        DB::select('SELECT move_content_node(?::uuid, ?::uuid, ?::integer)', [$trashedChild->id, $newParent->id, 2]);

        $this->assertTrue((bool) DB::table('content_nodes')->where('id', $oldParent->id)->value('is_leaf'));
        $this->assertFalse((bool) DB::table('content_nodes')->where('id', $newParent->id)->value('is_leaf'));

        $this->assertSame(
            $newParent->id,
            DB::table('content_nodes')->where('id', $trashedChild->id)->value('parent_id'),
        );
        $this->assertSame(
            $newParent->id,
            DB::table('content_nodes')->where('id', $existingChild->id)->value('parent_id'),
        );
    }

    /**
     * المخطط يفرض path غير فارغ ويحفظ ثبات depth = nlevel(path) - 1.
     */
    public function test_schema_enforces_non_null_path_and_path_depth_invariant(): void
    {
        $book = Book::factory()->create();

        $root = ContentNode::factory()->forEntity($book)->create([
            'type' => 'volume',
            'title' => 'المجلد الأول',
            'slug' => 'move-schema-volume',
        ]);

        $child = ContentNode::factory()->childOf($root)->create([
            'type' => 'chapter',
            'title' => 'الفصل الأول',
            'slug' => 'move-schema-chapter',
        ]);

        $pathColumn = collect(Schema::getColumns('content_nodes'))->firstWhere('name', 'path');

        $this->assertNotNull($pathColumn);
        $this->assertFalse($pathColumn['nullable']);

        foreach ([$root, $child] as $node) {
            $row = DB::table('content_nodes')->where('id', $node->id)->first();
            $derivedDepth = DB::selectOne('SELECT nlevel(?::ltree) - 1 AS depth', [$row->path])->depth;

            $this->assertSame((int) $row->depth, (int) $derivedDepth);
        }

        $nullPathException = null;

        try {
            DB::transaction(function () use ($root): void {
                DB::table('content_nodes')->where('id', $root->id)->update(['path' => null]);
            });
        } catch (QueryException $caught) {
            $nullPathException = $caught;
        }

        $this->assertNotNull($nullPathException);
        $this->assertSame('23502', (string) $nullPathException->getCode());

        $wrongDepthException = null;

        try {
            DB::transaction(function () use ($root): void {
                DB::table('content_nodes')->where('id', $root->id)->update(['depth' => 5]);
            });
        } catch (QueryException $caught) {
            $wrongDepthException = $caught;
        }

        $this->assertNotNull($wrongDepthException);
        $this->assertSame('23514', (string) $wrongDepthException->getCode());
        $this->assertStringContainsString('chk_content_nodes_path_depth', $wrongDepthException->getMessage());
    }
}

<?php

namespace Tests\Feature\ContentNodes;

use App\Models\Book;
use App\Models\ContentNode;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class ContentNodeTreeTest extends TestCase
{
    use DatabaseTransactions;

    /**
     * الجذر والابن: يُشتق المسار والعمق من parent_id، ويُضبط is_leaf تلقائياً.
     */
    public function test_insert_derives_ltree_path_depth_and_leaf_flags_for_root_and_child(): void
    {
        $book = Book::factory()->create();

        $root = ContentNode::factory()->forEntity($book)->create([
            'type' => 'volume',
            'title' => 'المجلد الأول',
            'slug' => 'tree-volume-one',
        ]);

        $rootRow = DB::table('content_nodes')->where('id', $root->id)->first();
        $rootLabel = str_replace('-', '_', $root->id);

        $this->assertSame($rootLabel, $rootRow->path);
        $this->assertSame(0, (int) $rootRow->depth);
        $this->assertTrue((bool) $rootRow->is_leaf);

        $child = ContentNode::factory()->childOf($root)->create([
            'type' => 'chapter',
            'title' => 'الفصل الأول',
            'slug' => 'tree-chapter-one',
        ]);

        $childRow = DB::table('content_nodes')->where('id', $child->id)->first();
        $childLabel = str_replace('-', '_', $child->id);

        $this->assertSame($rootLabel.'.'.$childLabel, $childRow->path);
        $this->assertSame(1, (int) $childRow->depth);
        $this->assertTrue((bool) $childRow->is_leaf);
        $this->assertFalse((bool) DB::table('content_nodes')->where('id', $root->id)->value('is_leaf'));
    }

    /**
     * الابن المحذوف ناعماً يبقى ابناً فيزيائياً، فلا يصبح الأب ورقة إلا بالحذف النهائي.
     */
    public function test_soft_deleted_child_keeps_parent_non_leaf_until_hard_deleted(): void
    {
        $book = Book::factory()->create();

        $root = ContentNode::factory()->forEntity($book)->create([
            'type' => 'volume',
            'title' => 'المجلد الأول',
            'slug' => 'tree-leaf-volume',
        ]);

        $child = ContentNode::factory()->childOf($root)->create([
            'type' => 'chapter',
            'title' => 'الفصل الأول',
            'slug' => 'tree-leaf-chapter',
        ]);

        $child->delete();

        $this->assertSoftDeleted('content_nodes', ['id' => $child->id]);
        $this->assertFalse((bool) DB::table('content_nodes')->where('id', $root->id)->value('is_leaf'));

        DB::table('content_nodes')->where('id', $child->id)->delete();

        $this->assertDatabaseMissing('content_nodes', ['id' => $child->id]);
        $this->assertTrue((bool) DB::table('content_nodes')->where('id', $root->id)->value('is_leaf'));
    }

    /**
     * الحذف الناعم والاسترجاع المتسلسلان يعتمدان على مسار ltree المملوء.
     */
    public function test_soft_delete_and_restore_cascade_over_populated_subtree(): void
    {
        $book = Book::factory()->create();

        $root = ContentNode::factory()->forEntity($book)->create([
            'type' => 'volume',
            'title' => 'المجلد الأول',
            'slug' => 'tree-cascade-volume',
        ]);

        $child = ContentNode::factory()->childOf($root)->create([
            'type' => 'bab',
            'title' => 'الباب الأول',
            'slug' => 'tree-cascade-bab',
        ]);

        $grandchild = ContentNode::factory()->childOf($child)->create([
            'type' => 'chapter',
            'title' => 'الفصل الأول',
            'slug' => 'tree-cascade-chapter',
        ]);

        $expectedPath = implode('.', array_map(
            fn (string $id) => str_replace('-', '_', $id),
            [$root->id, $child->id, $grandchild->id],
        ));

        $this->assertSame(
            $expectedPath,
            DB::table('content_nodes')->where('id', $grandchild->id)->value('path'),
        );
        $this->assertSame(2, (int) DB::table('content_nodes')->where('id', $grandchild->id)->value('depth'));
        $this->assertFalse((bool) DB::table('content_nodes')->where('id', $child->id)->value('is_leaf'));

        $root->delete();

        foreach ([$root->id, $child->id, $grandchild->id] as $nodeId) {
            $this->assertSoftDeleted('content_nodes', ['id' => $nodeId]);
        }

        ContentNode::withTrashed()->findOrFail($root->id)->restore();

        foreach ([$root->id, $child->id, $grandchild->id] as $nodeId) {
            $this->assertDatabaseHas('content_nodes', [
                'id' => $nodeId,
                'deleted_at' => null,
            ]);
        }
    }

    /**
     * تجاوز عتبة 500 عقدة يوجّه الحذف الناعم إلى الصندوق الصادر بدل التنفيذ الذري.
     */
    public function test_soft_deleting_tree_above_threshold_enqueues_outbox_operation(): void
    {
        $book = Book::factory()->create();

        $root = ContentNode::factory()->forEntity($book)->create([
            'type' => 'volume',
            'title' => 'مجلد كبير',
            'slug' => 'tree-outbox-volume',
        ]);

        $children = [];

        for ($index = 1; $index <= 501; $index++) {
            $children[] = [
                'id' => (string) Str::uuid(),
                'entity_type' => 'book',
                'entity_id' => $book->id,
                'parent_id' => $root->id,
                'type' => 'chapter',
                'title' => "الفصل {$index}",
                'slug' => "tree-outbox-chapter-{$index}",
                'order' => $index,
            ];
        }

        DB::table('content_nodes')->insert($children);

        $this->assertSame(
            501,
            DB::table('content_nodes')->where('parent_id', $root->id)->count(),
        );

        DB::table('content_nodes')->where('id', $root->id)->update(['deleted_at' => now()]);

        $operation = DB::table('pending_tree_operations')
            ->where('entity_type', 'book')
            ->where('entity_id', $book->id)
            ->where('operation', 'soft_delete')
            ->first();

        $this->assertNotNull($operation);
        $this->assertSame(str_replace('-', '_', $root->id), $operation->root_path);
        $this->assertSame('pending', $operation->status);
        $this->assertSame(
            0,
            DB::table('content_nodes')
                ->where('parent_id', $root->id)
                ->whereNotNull('deleted_at')
                ->count(),
        );
    }

    /**
     * الأب ذو المسار NULL يمنع حساب مسار الابن برسالة واضحة بدل مسار مبتور.
     *
     * قيد NOT NULL يفرضه migration التعبئة؛ نزيله مؤقتاً داخل معاملة الاختبار
     * لاختبار فرع الحارس، ثم يعيده rollback المعاملة تلقائياً.
     */
    public function test_child_insert_is_rejected_when_parent_path_is_null(): void
    {
        $this->assertSame(
            'NO',
            DB::table('information_schema.columns')
                ->where('table_schema', 'public')
                ->where('table_name', 'content_nodes')
                ->where('column_name', 'path')
                ->value('is_nullable'),
        );

        DB::statement('ALTER TABLE content_nodes ALTER COLUMN path DROP NOT NULL');

        $book = Book::factory()->create();

        $root = ContentNode::factory()->forEntity($book)->create([
            'type' => 'volume',
            'title' => 'مجلد بلا مسار',
            'slug' => 'tree-null-path-volume',
        ]);

        DB::table('content_nodes')->where('id', $root->id)->update(['path' => null]);

        $exception = null;

        try {
            DB::transaction(function () use ($root): void {
                ContentNode::factory()->childOf($root)->create([
                    'type' => 'chapter',
                    'title' => 'فصل يتيم',
                    'slug' => 'tree-null-path-chapter',
                ]);
            });
        } catch (QueryException $caught) {
            $exception = $caught;
        }

        $this->assertNotNull($exception);
        $this->assertSame('23514', (string) $exception->getCode());
        $this->assertStringContainsString('فارغ', $exception->getMessage());
    }
}

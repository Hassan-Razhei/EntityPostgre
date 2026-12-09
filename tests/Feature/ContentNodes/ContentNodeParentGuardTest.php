<?php

namespace Tests\Feature\ContentNodes;

use App\Models\Book;
use App\Models\ContentNode;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ContentNodeParentGuardTest extends TestCase
{
    use DatabaseTransactions;

    /**
     * تعديل parent_id مباشرة مرفوض ما لم يكن علم النقل مفعلاً (ADR-002).
     */
    public function test_direct_parent_id_update_is_rejected_without_tree_move_flag(): void
    {
        $book = Book::factory()->create();

        $originalParent = ContentNode::factory()->forEntity($book)->create([
            'type' => 'volume',
            'title' => 'المجلد الأول',
            'slug' => 'guard-volume-one',
        ]);

        $newParent = ContentNode::factory()->forEntity($book)->create([
            'type' => 'volume',
            'title' => 'المجلد الثاني',
            'slug' => 'guard-volume-two',
        ]);

        $child = ContentNode::factory()->childOf($originalParent)->create([
            'type' => 'chapter',
            'title' => 'الفصل الأول',
            'slug' => 'guard-chapter-one',
        ]);

        $exception = null;

        try {
            DB::transaction(function () use ($child, $newParent): void {
                DB::table('content_nodes')
                    ->where('id', $child->id)
                    ->update(['parent_id' => $newParent->id]);
            });
        } catch (QueryException $caught) {
            $exception = $caught;
        }

        $this->assertNotNull($exception);
        $this->assertSame('23514', (string) $exception->getCode());
        $this->assertStringContainsString('move_content_node', $exception->getMessage());
        $this->assertSame(
            $originalParent->id,
            DB::table('content_nodes')->where('id', $child->id)->value('parent_id'),
        );
    }

    /**
     * نفس التحديث يمر بعد تفعيل علم النقل — إثبات لمسار move_content_node فقط.
     */
    public function test_direct_parent_id_update_succeeds_when_tree_move_flag_is_on(): void
    {
        $book = Book::factory()->create();

        $originalParent = ContentNode::factory()->forEntity($book)->create([
            'type' => 'volume',
            'title' => 'المجلد الأول',
            'slug' => 'guard-volume-one',
        ]);

        $newParent = ContentNode::factory()->forEntity($book)->create([
            'type' => 'volume',
            'title' => 'المجلد الثاني',
            'slug' => 'guard-volume-two',
        ]);

        $child = ContentNode::factory()->childOf($originalParent)->create([
            'type' => 'chapter',
            'title' => 'الفصل الأول',
            'slug' => 'guard-chapter-one',
        ]);

        DB::select("SELECT set_config('entity.tree_move_in_progress', 'on', true)");

        $updated = DB::table('content_nodes')
            ->where('id', $child->id)
            ->update(['parent_id' => $newParent->id]);

        $this->assertSame(1, $updated);
        $this->assertSame(
            $newParent->id,
            DB::table('content_nodes')->where('id', $child->id)->value('parent_id'),
        );
    }
}

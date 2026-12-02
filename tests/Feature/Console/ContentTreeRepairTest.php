<?php

namespace Tests\Feature\Console;

use App\Models\Book;
use App\Models\ContentNode;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ContentTreeRepairTest extends TestCase
{
    use DatabaseTransactions;

    #[Test]
    public function dry_run_reports_the_tree_without_writing_any_changes(): void
    {
        $book = Book::factory()->create();
        [$root, $child] = $this->createLegacyTreeWithoutPaths($book);

        $this->artisan('content:repair-tree', ['--dry-run' => true])
            ->expectsOutputToContain('وضع الفحص فقط (dry-run)')
            ->expectsOutputToContain('الصفوف المصححة: 2')
            ->expectsOutputToContain('الصفوف المتخطاة: 0')
            ->expectsOutputToContain('الأيتام: 0')
            ->expectsOutputToContain('الدورات: 0')
            ->assertExitCode(0);

        $this->assertNull(DB::table('content_nodes')->where('id', $root->id)->value('path'));
        $this->assertNull(DB::table('content_nodes')->where('id', $child->id)->value('path'));
    }

    #[Test]
    public function legacy_tree_without_paths_is_repaired_recursively_and_idempotently(): void
    {
        $book = Book::factory()->create();
        [$root, $child] = $this->createLegacyTreeWithoutPaths($book);

        $this->artisan('content:repair-tree')
            ->expectsOutputToContain('الصفوف المصححة: 2')
            ->assertExitCode(0);

        $rootRow = DB::table('content_nodes')->where('id', $root->id)->first();
        $childRow = DB::table('content_nodes')->where('id', $child->id)->first();

        $rootLabel = str_replace('-', '_', $root->id);
        $childLabel = str_replace('-', '_', $child->id);

        $this->assertSame($rootLabel, $rootRow->path);
        $this->assertSame($rootLabel.'.'.$childLabel, $childRow->path);
        $this->assertSame(0, (int) $rootRow->depth);
        $this->assertSame(1, (int) $childRow->depth);
        $this->assertFalse((bool) $rootRow->is_leaf);
        $this->assertTrue((bool) $childRow->is_leaf);

        $this->artisan('content:repair-tree')
            ->expectsOutputToContain('الصفوف المصححة: 0')
            ->expectsOutputToContain('الصفوف المتخطاة: 2')
            ->assertExitCode(0);
    }

    #[Test]
    public function path_column_rejects_null_after_the_migration(): void
    {
        $book = Book::factory()->create();

        $root = ContentNode::factory()->forEntity($book)->create([
            'type' => 'volume',
            'title' => 'مجلد محمي',
            'slug' => 'protected-path-volume',
        ]);

        $exception = $this->attemptUpdateThatShouldFail($root->id, ['path' => null]);

        $this->assertNotNull($exception);
        $this->assertSame('23502', (string) $exception->getCode());
        $this->assertNotNull(DB::table('content_nodes')->where('id', $root->id)->value('path'));
    }

    #[Test]
    public function depth_equals_nlevel_minus_one_and_check_constraints_are_enforced(): void
    {
        $book = Book::factory()->create();

        $root = ContentNode::factory()->forEntity($book)->create([
            'type' => 'volume',
            'title' => 'مجلد العمق',
            'slug' => 'depth-volume',
        ]);

        ContentNode::factory()->childOf($root)->create([
            'type' => 'chapter',
            'title' => 'فصل العمق',
            'slug' => 'depth-chapter',
        ]);

        $this->assertTrue((bool) DB::selectOne(
            'SELECT bool_and(depth = nlevel(path) - 1) AS valid FROM content_nodes'
        )->valid);

        $constraintNames = collect(DB::select(
            'SELECT conname FROM pg_constraint WHERE conname IN (?, ?)',
            ['chk_content_nodes_path_depth', 'chk_content_nodes_depth_non_negative'],
        ))->pluck('conname')->all();

        $this->assertEqualsCanonicalizing(
            ['chk_content_nodes_path_depth', 'chk_content_nodes_depth_non_negative'],
            $constraintNames,
        );

        $exception = $this->attemptUpdateThatShouldFail($root->id, ['depth' => 5]);

        $this->assertNotNull($exception);
        $this->assertSame('23514', (string) $exception->getCode());
        $this->assertStringContainsString('chk_content_nodes_path_depth', $exception->getMessage());
        $this->assertSame(0, (int) DB::table('content_nodes')->where('id', $root->id)->value('depth'));
    }

    #[Test]
    public function orphaned_node_is_reported_and_not_deleted(): void
    {
        $book = Book::factory()->create();
        $orphanId = $this->createOrphanNode($book);

        $this->artisan('content:repair-tree')
            ->expectsOutputToContain('الأيتام: 1')
            ->expectsOutputToContain('الدورات: 0')
            ->assertExitCode(1);

        $this->assertDatabaseHas('content_nodes', ['id' => $orphanId]);
        $this->assertNull(DB::table('content_nodes')->where('id', $orphanId)->value('path'));
    }

    #[Test]
    public function cycle_is_reported_and_its_nodes_are_not_deleted(): void
    {
        $book = Book::factory()->create();
        [$first, $second] = $this->createCyclicPair($book);

        $this->artisan('content:repair-tree')
            ->expectsOutputToContain('الدورات: 2')
            ->expectsOutputToContain('الأيتام: 0')
            ->assertExitCode(1);

        $this->assertDatabaseCount('content_nodes', 2);
        $this->assertDatabaseHas('content_nodes', ['id' => $first->id, 'parent_id' => $second->id]);
        $this->assertDatabaseHas('content_nodes', ['id' => $second->id, 'parent_id' => $first->id]);
    }

    /**
     * إنشاء جذر وابن بلا مسارات، مع تخفيض قيد path NOT NULL داخل معاملة الاختبار فقط.
     *
     * @return array{0: ContentNode, 1: ContentNode}
     */
    private function createLegacyTreeWithoutPaths(Book $book): array
    {
        $this->dropPathNotNullConstraint();

        $root = ContentNode::factory()->forEntity($book)->create([
            'type' => 'volume',
            'title' => 'مجلد قديم',
            'slug' => 'legacy-volume',
        ]);

        $child = ContentNode::factory()->childOf($root)->create([
            'type' => 'chapter',
            'title' => 'فصل قديم',
            'slug' => 'legacy-chapter',
        ]);

        DB::table('content_nodes')
            ->whereIn('id', [$root->id, $child->id])
            ->update([
                'path' => null,
                'depth' => 0,
                'is_leaf' => false,
            ]);

        return [$root, $child];
    }

    /**
     * إنشاء عقدة يتيمة عبر تعطيل المفتاح الأجنبي والمحفّز داخل معاملة الاختبار فقط.
     */
    private function createOrphanNode(Book $book): string
    {
        $this->dropPathNotNullConstraint();

        DB::statement('ALTER TABLE content_nodes DROP CONSTRAINT content_nodes_parent_id_fkey');
        DB::statement('ALTER TABLE content_nodes DISABLE TRIGGER trg_content_node_before_write');

        $orphanId = (string) Str::uuid();

        DB::table('content_nodes')->insert([
            'id' => $orphanId,
            'entity_type' => 'book',
            'entity_id' => $book->id,
            'parent_id' => (string) Str::uuid(),
            'path' => null,
            'depth' => 0,
            'is_leaf' => true,
            'type' => 'chapter',
            'title' => 'عقدة يتيمة',
            'slug' => 'orphan-node',
            'order' => 0,
        ]);

        DB::statement('ALTER TABLE content_nodes ENABLE TRIGGER trg_content_node_before_write');

        return $orphanId;
    }

    /**
     * إنشاء عقدتين تشكلان دورة parent_id عبر علم النقل المؤقت.
     *
     * @return array{0: ContentNode, 1: ContentNode}
     */
    private function createCyclicPair(Book $book): array
    {
        $first = ContentNode::factory()->forEntity($book)->create([
            'type' => 'volume',
            'title' => 'عقدة الدورة الأولى',
            'slug' => 'cycle-first',
        ]);

        $second = ContentNode::factory()->forEntity($book)->create([
            'type' => 'volume',
            'title' => 'عقدة الدورة الثانية',
            'slug' => 'cycle-second',
        ]);

        DB::statement("SET LOCAL entity.tree_move_in_progress = 'on'");

        DB::table('content_nodes')->where('id', $first->id)->update(['parent_id' => $second->id]);
        DB::table('content_nodes')->where('id', $second->id)->update(['parent_id' => $first->id]);

        DB::statement("SET LOCAL entity.tree_move_in_progress = 'off'");

        return [$first, $second];
    }

    /**
     * تنفيذ تحديث متوقع فشله داخل معاملة متداخلة (savepoint) كي تبقى معاملة الاختبار صالحة.
     *
     * @param  array<string, mixed>  $values
     */
    private function attemptUpdateThatShouldFail(string $nodeId, array $values): ?QueryException
    {
        try {
            DB::transaction(function () use ($nodeId, $values): void {
                DB::table('content_nodes')->where('id', $nodeId)->update($values);
            });
        } catch (QueryException $caught) {
            return $caught;
        }

        return null;
    }

    /**
     * إسقاط NOT NULL داخل معاملة الاختبار؛ يعيده rollback تلقائياً.
     */
    private function dropPathNotNullConstraint(): void
    {
        DB::statement('ALTER TABLE content_nodes ALTER COLUMN path DROP NOT NULL');
    }
}

<?php

namespace Tests\Feature\Api;

use App\Models\Book;
use App\Models\ContentNode;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class BookContentOrderTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function an_authorized_editor_reorders_siblings(): void
    {
        $editor = User::factory()->editor()->create();
        $book = Book::factory()->create();

        $parent = ContentNode::factory()->forEntity($book)->create([
            'type' => 'volume',
            'title' => 'مجلد الترتيب',
            'slug' => 'api-order-reorder-volume',
        ]);

        $first = ContentNode::factory()->childOf($parent)->create([
            'type' => 'chapter',
            'title' => 'الفصل الأول',
            'slug' => 'api-order-reorder-first',
            'order' => 0,
        ]);

        $second = ContentNode::factory()->childOf($parent)->create([
            'type' => 'chapter',
            'title' => 'الفصل الثاني',
            'slug' => 'api-order-reorder-second',
            'order' => 1,
        ]);

        $response = $this->actingAs($editor)->postJson(
            route('api.books.contents.reorder', $book),
            [
                'items' => [
                    ['id' => $first->id, 'parent_id' => $parent->id, 'order' => 5],
                    ['id' => $second->id, 'parent_id' => $parent->id, 'order' => 0],
                ],
            ],
        );

        $response->assertOk()->assertJson([
            'message' => 'Order updated successfully',
        ]);

        $firstAfter = DB::table('content_nodes')->where('id', $first->id)->first();
        $secondAfter = DB::table('content_nodes')->where('id', $second->id)->first();

        $this->assertSame(5, (int) $firstAfter->order);
        $this->assertSame(0, (int) $secondAfter->order);
        $this->assertSame($parent->id, $firstAfter->parent_id);
        $this->assertSame($parent->id, $secondAfter->parent_id);
    }

    #[Test]
    public function an_authorized_editor_reparents_a_node_updating_its_path_and_depth(): void
    {
        $editor = User::factory()->editor()->create();
        $book = Book::factory()->create();

        $source = ContentNode::factory()->forEntity($book)->create([
            'type' => 'volume',
            'title' => 'المجلد المصدر',
            'slug' => 'api-order-reparent-source',
        ]);

        $targetVolume = ContentNode::factory()->forEntity($book)->create([
            'type' => 'volume',
            'title' => 'المجلد الهدف',
            'slug' => 'api-order-reparent-target-volume',
        ]);

        $targetParent = ContentNode::factory()->childOf($targetVolume)->create([
            'type' => 'part',
            'title' => 'الجزء الهدف',
            'slug' => 'api-order-reparent-target-part',
        ]);

        $node = ContentNode::factory()->childOf($source)->create([
            'type' => 'part',
            'title' => 'الجزء المنقول',
            'slug' => 'api-order-reparent-node',
            'order' => 0,
        ]);

        $response = $this->actingAs($editor)->postJson(
            route('api.books.contents.reorder', $book),
            [
                'items' => [
                    ['id' => $node->id, 'parent_id' => $targetParent->id, 'order' => 2],
                ],
            ],
        );

        $response->assertOk()->assertJson([
            'message' => 'Order updated successfully',
        ]);

        $nodeAfter = DB::table('content_nodes')->where('id', $node->id)->first();

        $expectedPath = str_replace('-', '_', $targetVolume->id)
            .'.'.str_replace('-', '_', $targetParent->id)
            .'.'.str_replace('-', '_', $node->id);

        $this->assertSame($targetParent->id, $nodeAfter->parent_id);
        $this->assertSame($expectedPath, $nodeAfter->path);
        $this->assertSame(2, (int) $nodeAfter->depth);
        $this->assertSame(2, (int) $nodeAfter->order);
    }

    #[Test]
    public function a_node_belonging_to_another_book_is_rejected_without_changing_the_database(): void
    {
        $editor = User::factory()->editor()->create();
        $book = Book::factory()->create();
        $otherBook = Book::factory()->create();

        $foreignNode = ContentNode::factory()->forEntity($otherBook)->create([
            'type' => 'volume',
            'title' => 'مجلد كتاب آخر',
            'slug' => 'api-order-foreign-node',
            'order' => 3,
        ]);

        $before = DB::table('content_nodes')->where('id', $foreignNode->id)->first();

        $response = $this->actingAs($editor)->postJson(
            route('api.books.contents.reorder', $book),
            [
                'items' => [
                    ['id' => $foreignNode->id, 'order' => 9],
                ],
            ],
        );

        $response->assertStatus(422)->assertJsonValidationErrors('items.0.id');

        $after = DB::table('content_nodes')->where('id', $foreignNode->id)->first();

        $this->assertSame((int) $before->order, (int) $after->order);
        $this->assertSame($before->parent_id, $after->parent_id);
        $this->assertSame($before->path, $after->path);
    }

    #[Test]
    public function a_malformed_node_uuid_fails_validation(): void
    {
        $editor = User::factory()->editor()->create();
        $book = Book::factory()->create();

        $response = $this->actingAs($editor)->postJson(
            route('api.books.contents.reorder', $book),
            [
                'items' => [
                    ['id' => 'not-a-uuid', 'order' => 1],
                ],
            ],
        );

        $response->assertStatus(422)->assertJsonValidationErrors('items.0.id');
    }

    #[Test]
    public function a_cycle_is_rejected_and_the_whole_batch_is_rolled_back(): void
    {
        $editor = User::factory()->editor()->create();
        $book = Book::factory()->create();

        $root = ContentNode::factory()->forEntity($book)->create([
            'type' => 'volume',
            'title' => 'المجلد الأول',
            'slug' => 'api-order-cycle-volume',
        ]);

        $part = ContentNode::factory()->childOf($root)->create([
            'type' => 'part',
            'title' => 'الجزء الأول',
            'slug' => 'api-order-cycle-part',
            'order' => 0,
        ]);

        $chapter = ContentNode::factory()->childOf($part)->create([
            'type' => 'chapter',
            'title' => 'الفصل الأول',
            'slug' => 'api-order-cycle-chapter',
            'order' => 0,
        ]);

        $grandchild = ContentNode::factory()->childOf($chapter)->create([
            'type' => 'chapter',
            'title' => 'الفصل الفرعي',
            'slug' => 'api-order-cycle-grandchild',
        ]);

        $chapterBefore = DB::table('content_nodes')->where('id', $chapter->id)->first();
        $partBefore = DB::table('content_nodes')->where('id', $part->id)->first();

        $response = $this->actingAs($editor)->postJson(
            route('api.books.contents.reorder', $book),
            [
                'items' => [
                    ['id' => $chapter->id, 'parent_id' => $part->id, 'order' => 7],
                    ['id' => $part->id, 'parent_id' => $grandchild->id, 'order' => 0],
                ],
            ],
        );

        $response->assertStatus(409);

        $chapterAfter = DB::table('content_nodes')->where('id', $chapter->id)->first();
        $partAfter = DB::table('content_nodes')->where('id', $part->id)->first();

        $this->assertSame((int) $chapterBefore->order, (int) $chapterAfter->order);
        $this->assertSame($chapterBefore->path, $chapterAfter->path);
        $this->assertSame($root->id, $partAfter->parent_id);
        $this->assertSame($partBefore->path, $partAfter->path);
    }

    #[Test]
    public function a_parent_from_another_entity_is_rejected_with_conflict(): void
    {
        $editor = User::factory()->editor()->create();
        $book = Book::factory()->create();
        $otherBook = Book::factory()->create();

        $node = ContentNode::factory()->forEntity($book)->create([
            'type' => 'volume',
            'title' => 'مجلد الكتاب الحالي',
            'slug' => 'api-order-cross-entity-node',
            'order' => 1,
        ]);

        $foreignParent = ContentNode::factory()->forEntity($otherBook)->create([
            'type' => 'volume',
            'title' => 'مجلد كتاب آخر',
            'slug' => 'api-order-cross-entity-parent',
        ]);

        $before = DB::table('content_nodes')->where('id', $node->id)->first();

        $response = $this->actingAs($editor)->postJson(
            route('api.books.contents.reorder', $book),
            [
                'items' => [
                    ['id' => $node->id, 'parent_id' => $foreignParent->id, 'order' => 2],
                ],
            ],
        );

        $response->assertStatus(409);

        $after = DB::table('content_nodes')->where('id', $node->id)->first();

        $this->assertNull($after->parent_id);
        $this->assertSame((int) $before->order, (int) $after->order);
        $this->assertSame($before->path, $after->path);
    }

    #[Test]
    public function an_authenticated_guest_role_user_is_forbidden(): void
    {
        $guest = User::factory()->create();
        $book = Book::factory()->create();

        $node = ContentNode::factory()->forEntity($book)->create([
            'type' => 'volume',
            'title' => 'مجلد محمي',
            'slug' => 'api-order-guest-forbidden',
            'order' => 1,
        ]);

        $before = DB::table('content_nodes')->where('id', $node->id)->first();

        $response = $this->actingAs($guest)->postJson(
            route('api.books.contents.reorder', $book),
            [
                'items' => [
                    ['id' => $node->id, 'order' => 8],
                ],
            ],
        );

        $response->assertForbidden();

        $after = DB::table('content_nodes')->where('id', $node->id)->first();

        $this->assertSame((int) $before->order, (int) $after->order);
        $this->assertSame($before->path, $after->path);
    }
}

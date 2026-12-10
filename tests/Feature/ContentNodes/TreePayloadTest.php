<?php

namespace Tests\Feature\ContentNodes;

use App\Models\Book;
use App\Models\ContentNode;
use App\Models\User;
use App\Services\EntityContentService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class TreePayloadTest extends TestCase
{
    use DatabaseTransactions;

    /**
     * الهيكل الأولي لعارض الكتاب يحمل عمق العقدة وورقيتها ومسارها.
     */
    public function test_book_reader_initial_hierarchy_includes_depth_is_leaf_and_path(): void
    {
        $user = User::factory()->superAdmin()->create();
        $book = Book::factory()->create();

        $root = ContentNode::factory()->forEntity($book)->create([
            'type' => 'volume',
            'title' => 'المجلد الأول',
            'slug' => 'payload-reader-volume',
            'order' => 1,
        ]);

        $child = ContentNode::factory()->childOf($root)->create([
            'type' => 'chapter',
            'title' => 'الفصل الأول',
            'slug' => 'payload-reader-chapter',
            'order' => 2,
        ]);

        $rootPath = str_replace('-', '_', $root->id);
        $childPath = $rootPath.'.'.str_replace('-', '_', $child->id);

        $response = $this->actingAs($user)->get(route('books.reader', $book));

        $response->assertOk()->assertInertia(function (Assert $page) use ($root, $child, $rootPath, $childPath): void {
            $page->component('Books/Reader/Index');

            $hierarchy = collect($page->toArray()['props']['initialHierarchy'])->keyBy('id');
            $rootPayload = $hierarchy->get($root->id);
            $childPayload = $hierarchy->get($child->id);

            $this->assertNotNull($rootPayload);
            $this->assertNotNull($childPayload);

            $this->assertIsInt($rootPayload['depth']);
            $this->assertSame(0, $rootPayload['depth']);

            $this->assertIsBool($rootPayload['is_leaf']);
            $this->assertFalse($rootPayload['is_leaf']);

            $this->assertIsString($rootPayload['path']);
            $this->assertSame($rootPath, $rootPayload['path']);

            $this->assertIsInt($childPayload['depth']);
            $this->assertSame(1, $childPayload['depth']);

            $this->assertIsBool($childPayload['is_leaf']);
            $this->assertTrue($childPayload['is_leaf']);

            $this->assertIsString($childPayload['path']);
            $this->assertSame($childPath, $childPayload['path']);
        });
    }

    /**
     * هيكل خدمة المحتوى الموحدة يحمل الحقول نفسها التي يعتمدها المحرر.
     */
    public function test_entity_content_hierarchy_includes_depth_is_leaf_and_path(): void
    {
        $book = Book::factory()->create();

        $root = ContentNode::factory()->forEntity($book)->create([
            'type' => 'volume',
            'title' => 'المجلد الأول',
            'slug' => 'payload-service-volume',
            'order' => 1,
        ]);

        $child = ContentNode::factory()->childOf($root)->create([
            'type' => 'chapter',
            'title' => 'الفصل الأول',
            'slug' => 'payload-service-chapter',
            'order' => 2,
        ]);

        $rootPath = str_replace('-', '_', $root->id);
        $childPath = $rootPath.'.'.str_replace('-', '_', $child->id);

        $hierarchy = (new EntityContentService)->getHierarchy($book);
        $rootPayload = $hierarchy->firstWhere('id', $root->id);
        $childPayload = $hierarchy->firstWhere('id', $child->id);

        $this->assertNotNull($rootPayload);
        $this->assertNotNull($childPayload);

        $this->assertIsInt($rootPayload->depth);
        $this->assertSame(0, $rootPayload->depth);

        $this->assertIsBool($rootPayload->is_leaf);
        $this->assertFalse($rootPayload->is_leaf);

        $this->assertIsString($rootPayload->path);
        $this->assertSame($rootPath, $rootPayload->path);

        $this->assertIsInt($childPayload->depth);
        $this->assertSame(1, $childPayload->depth);

        $this->assertIsBool($childPayload->is_leaf);
        $this->assertTrue($childPayload->is_leaf);

        $this->assertIsString($childPayload->path);
        $this->assertSame($childPath, $childPayload->path);
    }

    /**
     * إسقاط الشجرة لا يجلب الأعمدة الثقيلة ويحصر السمات الثمانية الخفيفة.
     */
    public function test_entity_content_hierarchy_for_tree_uses_light_projection(): void
    {
        $book = Book::factory()->create();

        $volume = ContentNode::factory()->forEntity($book)->create([
            'type' => 'volume',
            'title' => 'المجلد الأول',
            'slug' => 'payload-light-volume',
            'order' => 1,
        ]);

        ContentNode::factory()->childOf($volume)->create([
            'type' => 'chapter',
            'title' => 'الفصل الأول',
            'slug' => 'payload-light-chapter',
            'order' => 2,
        ]);

        $queries = [];

        DB::flushQueryLog();
        DB::enableQueryLog();

        try {
            $hierarchy = (new EntityContentService)->getHierarchyForTree($book);
        } finally {
            $queries = DB::getQueryLog();
            DB::disableQueryLog();
        }

        $contentNodeSelect = collect($queries)->first(
            fn (array $entry): bool => str_contains($entry['query'], 'from "content_nodes"'),
        );

        $this->assertNotNull($contentNodeSelect, 'Expected a content_nodes SELECT to be logged.');
        $this->assertStringNotContainsString('content_html', $contentNodeSelect['query']);
        $this->assertStringNotContainsString('metadata', $contentNodeSelect['query']);

        $this->assertCount(2, $hierarchy);
        $this->assertSame(
            ['id', 'parent_id', 'type', 'title', 'order', 'depth', 'is_leaf', 'path'],
            array_keys($hierarchy->first()->getAttributes()),
        );
    }
}

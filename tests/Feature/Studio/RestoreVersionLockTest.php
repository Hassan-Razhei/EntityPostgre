<?php

namespace Tests\Feature\Studio;

use App\Models\Book;
use App\Models\ContentNode;
use App\Models\User;
use App\Services\Studio\NodeSaveService;
use App\Services\Studio\StudioLockService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class RestoreVersionLockTest extends TestCase
{
    use DatabaseTransactions;

    #[Test]
    public function it_rejects_a_studio_restore_without_a_lock_token(): void
    {
        $user = User::factory()->editor()->create([
            'email' => 'restore-lock-'.Str::uuid().'@example.test',
        ]);
        $book = Book::factory()->create();
        $node = ContentNode::factory()->create([
            'entity_type' => 'book',
            'entity_id' => $book->id,
            'content_html' => '<p>النسخة القابلة للاسترجاع</p>',
            'plain_text' => 'النسخة القابلة للاسترجاع',
            'content_json' => [
                'type' => 'doc',
                'content' => [
                    ['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'النسخة القابلة للاسترجاع']]],
                ],
            ],
        ]);

        $node->createVersion('نسخة قابلة للاسترجاع');

        app(NodeSaveService::class)->save(
            $node->fresh(),
            [
                'content_html' => '<p>المحتوى الحالي</p>',
                'plain_text' => 'المحتوى الحالي',
                'content_json' => [
                    'type' => 'doc',
                    'content' => [
                        ['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'المحتوى الحالي']]],
                    ],
                ],
            ],
            null,
            NodeSaveService::SAVE_MODE_AUTOSAVE,
            $user->id,
        );

        (new StudioLockService)->acquire($node->id, $user->id);

        $response = $this->actingAs($user)->postJson(
            route('studio.restore', [
                'type' => 'book',
                'slug' => $book->slug,
                'childId' => $node->id,
                'versionIndex' => 0,
            ])
        );

        $response->assertStatus(423)
            ->assertJsonPath('code', 'lock_conflict');

        $saved = DB::table('content_nodes')->where('id', $node->id)->first();

        $this->assertSame('<p>المحتوى الحالي</p>', $saved->content_html);
        $this->assertSame('المحتوى الحالي', $saved->plain_text);
    }

    #[Test]
    public function it_restores_a_studio_version_with_a_valid_lock_token(): void
    {
        $user = User::factory()->editor()->create([
            'email' => 'restore-lock-'.Str::uuid().'@example.test',
        ]);
        $book = Book::factory()->create();
        $node = ContentNode::factory()->create([
            'entity_type' => 'book',
            'entity_id' => $book->id,
            'content_html' => '<p>النسخة القابلة للاسترجاع</p>',
            'plain_text' => 'النسخة القابلة للاسترجاع',
            'content_json' => [
                'type' => 'doc',
                'content' => [
                    ['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'النسخة القابلة للاسترجاع']]],
                ],
            ],
        ]);

        $node->createVersion('نسخة قابلة للاسترجاع');

        app(NodeSaveService::class)->save(
            $node->fresh(),
            [
                'content_html' => '<p>المحتوى الحالي</p>',
                'plain_text' => 'المحتوى الحالي',
                'content_json' => [
                    'type' => 'doc',
                    'content' => [
                        ['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'المحتوى الحالي']]],
                    ],
                ],
            ],
            null,
            NodeSaveService::SAVE_MODE_AUTOSAVE,
            $user->id,
        );

        $lock = (new StudioLockService)->acquire($node->id, $user->id);

        $response = $this->actingAs($user)->postJson(
            route('studio.restore', [
                'type' => 'book',
                'slug' => $book->slug,
                'childId' => $node->id,
                'versionIndex' => 0,
            ]),
            ['lock_token' => $lock['lock_token']]
        );

        $response->assertOk()
            ->assertJson(['message' => 'تم استرجاع النسخة بنجاح']);

        $saved = DB::table('content_nodes')->where('id', $node->id)->first();

        $this->assertSame('<p>النسخة القابلة للاسترجاع</p>', $saved->content_html);
        $this->assertSame('النسخة القابلة للاسترجاع', $saved->plain_text);
    }

    #[Test]
    public function it_rejects_a_studio_restore_with_a_lock_token_for_another_node(): void
    {
        $user = User::factory()->editor()->create([
            'email' => 'restore-lock-'.Str::uuid().'@example.test',
        ]);
        $book = Book::factory()->create();
        $node = ContentNode::factory()->create([
            'entity_type' => 'book',
            'entity_id' => $book->id,
            'content_html' => '<p>النسخة القابلة للاسترجاع</p>',
            'plain_text' => 'النسخة القابلة للاسترجاع',
            'content_json' => [
                'type' => 'doc',
                'content' => [
                    ['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'النسخة القابلة للاسترجاع']]],
                ],
            ],
        ]);
        $otherNode = ContentNode::factory()->create([
            'entity_type' => 'book',
            'entity_id' => $book->id,
            'content_html' => '<p>عقدة أخرى</p>',
            'plain_text' => 'عقدة أخرى',
            'content_json' => ['type' => 'doc', 'content' => []],
        ]);

        $node->createVersion('نسخة قابلة للاسترجاع');

        app(NodeSaveService::class)->save(
            $node->fresh(),
            [
                'content_html' => '<p>المحتوى الحالي</p>',
                'plain_text' => 'المحتوى الحالي',
                'content_json' => [
                    'type' => 'doc',
                    'content' => [
                        ['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'المحتوى الحالي']]],
                    ],
                ],
            ],
            null,
            NodeSaveService::SAVE_MODE_AUTOSAVE,
            $user->id,
        );

        $otherLock = (new StudioLockService)->acquire($otherNode->id, $user->id);

        $response = $this->actingAs($user)->postJson(
            route('studio.restore', [
                'type' => 'book',
                'slug' => $book->slug,
                'childId' => $node->id,
                'versionIndex' => 0,
            ]),
            ['lock_token' => $otherLock['lock_token']]
        );

        $response->assertStatus(423)
            ->assertJsonPath('code', 'lock_conflict');

        $saved = DB::table('content_nodes')->where('id', $node->id)->first();

        $this->assertSame('<p>المحتوى الحالي</p>', $saved->content_html);
        $this->assertSame('المحتوى الحالي', $saved->plain_text);
    }

    #[Test]
    public function it_rejects_a_book_child_restore_without_a_lock_token(): void
    {
        $user = User::factory()->editor()->create([
            'email' => 'restore-lock-'.Str::uuid().'@example.test',
        ]);
        $book = Book::factory()->create();
        $node = ContentNode::factory()->create([
            'entity_type' => 'book',
            'entity_id' => $book->id,
            'content_html' => '<p>الكتلة الأصلية</p>',
            'plain_text' => 'الكتلة الأصلية',
            'content_json' => [['type' => 'paragraph', 'content' => 'الكتلة الأصلية']],
        ]);

        $node->createVersion('نسخة قابلة للاسترجاع');

        app(NodeSaveService::class)->save(
            $node->fresh(),
            ['content_json' => [['type' => 'paragraph', 'content' => 'الكتلة الحالية']]],
            null,
            NodeSaveService::SAVE_MODE_AUTOSAVE,
            $user->id,
        );

        (new StudioLockService)->acquire($node->id, $user->id);

        $response = $this->actingAs($user)->postJson(
            route('api.book-children.restore', [$node->id, 0])
        );

        $response->assertStatus(423)
            ->assertJsonPath('code', 'lock_conflict');

        $saved = DB::table('content_nodes')->where('id', $node->id)->first();

        $this->assertEquals(
            [['type' => 'paragraph', 'content' => 'الكتلة الحالية']],
            json_decode($saved->content_json, true)
        );
    }

    #[Test]
    public function it_restores_a_book_child_version_with_a_valid_lock_token(): void
    {
        $user = User::factory()->editor()->create([
            'email' => 'restore-lock-'.Str::uuid().'@example.test',
        ]);
        $book = Book::factory()->create();
        $node = ContentNode::factory()->create([
            'entity_type' => 'book',
            'entity_id' => $book->id,
            'content_html' => '<p>الكتلة الأصلية</p>',
            'plain_text' => 'الكتلة الأصلية',
            'content_json' => [['type' => 'paragraph', 'content' => 'الكتلة الأصلية']],
        ]);

        $node->createVersion('نسخة قابلة للاسترجاع');

        app(NodeSaveService::class)->save(
            $node->fresh(),
            ['content_json' => [['type' => 'paragraph', 'content' => 'الكتلة الحالية']]],
            null,
            NodeSaveService::SAVE_MODE_AUTOSAVE,
            $user->id,
        );

        $lock = (new StudioLockService)->acquire($node->id, $user->id);

        $response = $this->actingAs($user)->postJson(
            route('api.book-children.restore', [$node->id, 0]),
            ['lock_token' => $lock['lock_token']]
        );

        $response->assertOk()
            ->assertJson(['message' => 'Restored']);

        $saved = DB::table('content_nodes')->where('id', $node->id)->first();

        $this->assertEquals(
            [['type' => 'paragraph', 'content' => 'الكتلة الأصلية']],
            json_decode($saved->content_json, true)
        );
        $this->assertSame('الكتلة الأصلية', $saved->plain_text);
    }
}

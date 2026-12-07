<?php

namespace Tests\Feature\Studio;

use App\Models\Book;
use App\Models\ContentNode;
use App\Models\User;
use App\Services\Studio\NodeSaveService;
use App\Services\Studio\NodeVersionService;
use App\Services\Studio\StudioLockService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * اختبارات طبقة قراءة سجل النسخ: الملخص الخفيف، المعاينة عند الطلب،
 * والاسترجاع برقم الإصدار المستقر (B1–B3).
 */
class VersionHistoryBackendTest extends TestCase
{
    use DatabaseTransactions;

    #[Test]
    public function it_exposes_lightweight_version_summaries_on_the_studio_page(): void
    {
        $user = User::factory()->editor()->create([
            'email' => 'version-history-'.Str::uuid().'@example.test',
        ]);
        $book = Book::factory()->create();
        $node = ContentNode::factory()->create([
            'entity_type' => 'book',
            'entity_id' => $book->id,
            'title' => 'فصل سجل النسخ',
            'content_html' => '<p>المحتوى الأولي</p>',
            'plain_text' => 'المحتوى الأولي',
            'content_json' => ['type' => 'doc', 'content' => []],
        ]);

        $saveService = app(NodeSaveService::class);

        $saveService->save($node, [
            'content_html' => '<p>النسخة الأولى</p>',
            'plain_text' => 'النسخة الأولى',
            'content_json' => ['type' => 'doc', 'content' => []],
            'summary' => 'أول نقطة حفظ',
        ], null, NodeSaveService::SAVE_MODE_MILESTONE, $user->id);

        $saveService->save($node->fresh(), [
            'content_html' => '<p>النسخة الثانية</p>',
            'plain_text' => 'النسخة الثانية',
            'content_json' => ['type' => 'doc', 'content' => []],
            'summary' => 'ثاني نقطة حفظ',
        ], null, NodeSaveService::SAVE_MODE_MILESTONE, $user->id);

        $response = $this->actingAs($user)->get(route('studio.show', [
            'type' => 'book',
            'slug' => $book->slug,
            'childId' => $node->id,
        ]));

        $response->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Technologies/Studio/StudioLayout', false)
            ->where('contentVersionsCount', 2)
            ->has('contentVersions', 2)
            ->where('contentVersions.0.version_number', 2)
            ->where('contentVersions.1.version_number', 1)
            ->where('contentVersions.0.change_summary', 'ثاني نقطة حفظ')
            ->where('contentVersions.1.change_summary', 'أول نقطة حفظ')
            ->where('contentVersions.0.title', 'فصل سجل النسخ')
            ->where('contentVersions.0.word_count', 2)
            ->where('contentVersions.0.char_count', mb_strlen('النسخة الثانية'))
            ->where('contentVersions.0.content_hash', hash('sha256', 'النسخة الثانية'))
            ->missing('contentVersions.0.content_html')
            ->missing('contentVersions.0.content_json')
            ->missing('contentVersions.0.plain_text')
            ->missing('contentVersions.1.content_html')
            ->missing('contentVersions.1.content_json')
            ->missing('contentVersions.1.plain_text')
        );
    }

    #[Test]
    public function it_limits_version_summaries_and_reports_the_total_count(): void
    {
        $user = User::factory()->editor()->create([
            'email' => 'version-history-'.Str::uuid().'@example.test',
        ]);
        $book = Book::factory()->create();
        $node = ContentNode::factory()->create([
            'entity_type' => 'book',
            'entity_id' => $book->id,
            'content_html' => '<p>المحتوى الأولي</p>',
            'plain_text' => 'المحتوى الأولي',
            'content_json' => ['type' => 'doc', 'content' => []],
        ]);

        $saveService = app(NodeSaveService::class);

        foreach (['النسخة الأولى', 'النسخة الثانية', 'النسخة الثالثة'] as $plainText) {
            $saveService->save($node->fresh(), [
                'content_html' => '<p>'.$plainText.'</p>',
                'plain_text' => $plainText,
                'content_json' => ['type' => 'doc', 'content' => []],
            ], null, NodeSaveService::SAVE_MODE_MILESTONE, $user->id);
        }

        $versionService = app(NodeVersionService::class);
        $node->refresh();

        $this->assertSame(3, $versionService->count($node));

        $summaries = $versionService->summaries($node, 2);

        $this->assertCount(2, $summaries);
        $this->assertSame([3, 2], array_column($summaries, 'version_number'));
    }

    #[Test]
    public function it_previews_a_version_with_its_full_content(): void
    {
        $user = User::factory()->editor()->create([
            'email' => 'version-history-'.Str::uuid().'@example.test',
        ]);
        $book = Book::factory()->create();
        $node = ContentNode::factory()->create([
            'entity_type' => 'book',
            'entity_id' => $book->id,
            'title' => 'فصل المعاينة',
            'content_html' => '<p>المحتوى الأولي</p>',
            'plain_text' => 'المحتوى الأولي',
            'content_json' => ['type' => 'doc', 'content' => []],
        ]);

        $versionJson = [
            'type' => 'doc',
            'content' => [
                ['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'النسخة الأولى']]],
            ],
        ];

        $saveService = app(NodeSaveService::class);

        $saveService->save($node, [
            'content_html' => '<p>النسخة الأولى</p>',
            'plain_text' => 'النسخة الأولى',
            'content_json' => $versionJson,
            'summary' => 'نسخة المعاينة',
        ], null, NodeSaveService::SAVE_MODE_MILESTONE, $user->id);

        $saveService->save($node->fresh(), [
            'content_html' => '<p>المحتوى الحالي</p>',
            'plain_text' => 'المحتوى الحالي',
            'content_json' => ['type' => 'doc', 'content' => []],
        ], null, NodeSaveService::SAVE_MODE_AUTOSAVE, $user->id);

        $response = $this->actingAs($user)->getJson(route('studio.versions.show', [
            'type' => 'book',
            'slug' => $book->slug,
            'childId' => $node->id,
            'versionNumber' => 1,
        ]));

        $response->assertOk()
            ->assertJsonPath('version_number', 1)
            ->assertJsonPath('title', 'فصل المعاينة')
            ->assertJsonPath('change_summary', 'نسخة المعاينة')
            ->assertJsonPath('content_html', '<p>النسخة الأولى</p>')
            ->assertJsonPath('plain_text', 'النسخة الأولى')
            ->assertJsonPath('word_count', 2)
            ->assertJsonPath('char_count', mb_strlen('النسخة الأولى'))
            ->assertJsonPath('content_hash', hash('sha256', 'النسخة الأولى'));

        $this->assertEquals($versionJson, $response->json('content_json'));

        $keys = array_keys($response->json());
        sort($keys);

        $this->assertSame([
            'change_summary',
            'char_count',
            'content_hash',
            'content_html',
            'content_json',
            'created_at',
            'plain_text',
            'title',
            'version_number',
            'word_count',
        ], $keys);
    }

    #[Test]
    public function it_returns_404_for_an_unknown_version_number(): void
    {
        $user = User::factory()->editor()->create([
            'email' => 'version-history-'.Str::uuid().'@example.test',
        ]);
        $book = Book::factory()->create();
        $node = ContentNode::factory()->create([
            'entity_type' => 'book',
            'entity_id' => $book->id,
            'content_html' => '<p>المحتوى الأولي</p>',
            'plain_text' => 'المحتوى الأولي',
            'content_json' => ['type' => 'doc', 'content' => []],
        ]);

        $response = $this->actingAs($user)->getJson(route('studio.versions.show', [
            'type' => 'book',
            'slug' => $book->slug,
            'childId' => $node->id,
            'versionNumber' => 999,
        ]));

        $response->assertStatus(404);
    }

    #[Test]
    public function it_forbids_version_preview_for_a_user_without_update_permission(): void
    {
        $user = User::factory()->researcher()->create([
            'email' => 'version-history-'.Str::uuid().'@example.test',
        ]);
        $book = Book::factory()->create();
        $node = ContentNode::factory()->create([
            'entity_type' => 'book',
            'entity_id' => $book->id,
            'content_html' => '<p>المحتوى الأولي</p>',
            'plain_text' => 'المحتوى الأولي',
            'content_json' => ['type' => 'doc', 'content' => []],
        ]);

        $response = $this->actingAs($user)->getJson(route('studio.versions.show', [
            'type' => 'book',
            'slug' => $book->slug,
            'childId' => $node->id,
            'versionNumber' => 1,
        ]));

        $response->assertForbidden();
    }

    #[Test]
    public function it_restores_a_version_by_number_with_a_valid_lock_token(): void
    {
        $user = User::factory()->editor()->create([
            'email' => 'version-history-'.Str::uuid().'@example.test',
        ]);
        $book = Book::factory()->create();
        $node = ContentNode::factory()->create([
            'entity_type' => 'book',
            'entity_id' => $book->id,
            'title' => 'فصل الاسترجاع المستقر',
            'content_html' => '<p>المحتوى الأولي</p>',
            'plain_text' => 'المحتوى الأولي',
            'content_json' => ['type' => 'doc', 'content' => []],
        ]);

        $versionJson = [
            'type' => 'doc',
            'content' => [
                ['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'النسخة الأولى']]],
            ],
        ];

        $saveService = app(NodeSaveService::class);

        $saveService->save($node, [
            'content_html' => '<p>النسخة الأولى</p>',
            'plain_text' => 'النسخة الأولى',
            'content_json' => $versionJson,
            'summary' => 'نسخة قابلة للاسترجاع',
        ], null, NodeSaveService::SAVE_MODE_MILESTONE, $user->id);

        $saveService->save($node->fresh(), [
            'content_html' => '<p>المحتوى الحالي</p>',
            'plain_text' => 'المحتوى الحالي',
            'content_json' => ['type' => 'doc', 'content' => []],
        ], null, NodeSaveService::SAVE_MODE_AUTOSAVE, $user->id);

        $lock = (new StudioLockService)->acquire($node->id, $user->id);

        $response = $this->actingAs($user)->postJson(
            route('studio.versions.restore', [
                'type' => 'book',
                'slug' => $book->slug,
                'childId' => $node->id,
                'versionNumber' => 1,
            ]),
            ['lock_token' => $lock['lock_token']]
        );

        $response->assertOk()
            ->assertJsonPath('message', 'تم استرجاع النسخة بنجاح')
            ->assertJsonPath('restored_content', '<p>النسخة الأولى</p>')
            ->assertJsonPath('version_number', 1);

        $saved = DB::table('content_nodes')->where('id', $node->id)->first();

        $this->assertSame('<p>النسخة الأولى</p>', $saved->content_html);
        $this->assertSame('النسخة الأولى', $saved->plain_text);
        $this->assertEquals($versionJson, json_decode($saved->content_json, true));
        $this->assertSame(hash('sha256', 'النسخة الأولى'), $saved->content_hash);
        $this->assertSame(2, $saved->word_count);
        $this->assertSame(mb_strlen('النسخة الأولى'), $saved->char_count);
    }

    #[Test]
    public function it_rejects_a_version_restore_without_a_lock_token_and_keeps_the_content(): void
    {
        $user = User::factory()->editor()->create([
            'email' => 'version-history-'.Str::uuid().'@example.test',
        ]);
        $book = Book::factory()->create();
        $node = ContentNode::factory()->create([
            'entity_type' => 'book',
            'entity_id' => $book->id,
            'content_html' => '<p>المحتوى الأولي</p>',
            'plain_text' => 'المحتوى الأولي',
            'content_json' => ['type' => 'doc', 'content' => []],
        ]);

        $saveService = app(NodeSaveService::class);

        $saveService->save($node, [
            'content_html' => '<p>النسخة الأولى</p>',
            'plain_text' => 'النسخة الأولى',
            'content_json' => ['type' => 'doc', 'content' => []],
        ], null, NodeSaveService::SAVE_MODE_MILESTONE, $user->id);

        $saveService->save($node->fresh(), [
            'content_html' => '<p>المحتوى الحالي</p>',
            'plain_text' => 'المحتوى الحالي',
            'content_json' => ['type' => 'doc', 'content' => []],
        ], null, NodeSaveService::SAVE_MODE_AUTOSAVE, $user->id);

        (new StudioLockService)->acquire($node->id, $user->id);

        $response = $this->actingAs($user)->postJson(route('studio.versions.restore', [
            'type' => 'book',
            'slug' => $book->slug,
            'childId' => $node->id,
            'versionNumber' => 1,
        ]));

        $response->assertStatus(423)
            ->assertJsonPath('code', 'lock_conflict');

        $saved = DB::table('content_nodes')->where('id', $node->id)->first();

        $this->assertSame('<p>المحتوى الحالي</p>', $saved->content_html);
        $this->assertSame('المحتوى الحالي', $saved->plain_text);
    }

    #[Test]
    public function it_rejects_a_version_restore_with_a_lock_token_for_another_node(): void
    {
        $user = User::factory()->editor()->create([
            'email' => 'version-history-'.Str::uuid().'@example.test',
        ]);
        $book = Book::factory()->create();
        $node = ContentNode::factory()->create([
            'entity_type' => 'book',
            'entity_id' => $book->id,
            'content_html' => '<p>المحتوى الأولي</p>',
            'plain_text' => 'المحتوى الأولي',
            'content_json' => ['type' => 'doc', 'content' => []],
        ]);
        $otherNode = ContentNode::factory()->create([
            'entity_type' => 'book',
            'entity_id' => $book->id,
            'content_html' => '<p>عقدة أخرى</p>',
            'plain_text' => 'عقدة أخرى',
            'content_json' => ['type' => 'doc', 'content' => []],
        ]);

        $saveService = app(NodeSaveService::class);

        $saveService->save($node, [
            'content_html' => '<p>النسخة الأولى</p>',
            'plain_text' => 'النسخة الأولى',
            'content_json' => ['type' => 'doc', 'content' => []],
        ], null, NodeSaveService::SAVE_MODE_MILESTONE, $user->id);

        $saveService->save($node->fresh(), [
            'content_html' => '<p>المحتوى الحالي</p>',
            'plain_text' => 'المحتوى الحالي',
            'content_json' => ['type' => 'doc', 'content' => []],
        ], null, NodeSaveService::SAVE_MODE_AUTOSAVE, $user->id);

        $otherLock = (new StudioLockService)->acquire($otherNode->id, $user->id);

        $response = $this->actingAs($user)->postJson(
            route('studio.versions.restore', [
                'type' => 'book',
                'slug' => $book->slug,
                'childId' => $node->id,
                'versionNumber' => 1,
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
    public function it_keeps_the_legacy_index_restore_endpoint_working_with_a_lock_token(): void
    {
        $user = User::factory()->editor()->create([
            'email' => 'version-history-'.Str::uuid().'@example.test',
        ]);
        $book = Book::factory()->create();
        $node = ContentNode::factory()->create([
            'entity_type' => 'book',
            'entity_id' => $book->id,
            'content_html' => '<p>المحتوى الأولي</p>',
            'plain_text' => 'المحتوى الأولي',
            'content_json' => ['type' => 'doc', 'content' => []],
        ]);

        $saveService = app(NodeSaveService::class);

        $saveService->save($node, [
            'content_html' => '<p>النسخة الأولى</p>',
            'plain_text' => 'النسخة الأولى',
            'content_json' => ['type' => 'doc', 'content' => []],
        ], null, NodeSaveService::SAVE_MODE_MILESTONE, $user->id);

        $saveService->save($node->fresh(), [
            'content_html' => '<p>المحتوى الحالي</p>',
            'plain_text' => 'المحتوى الحالي',
            'content_json' => ['type' => 'doc', 'content' => []],
        ], null, NodeSaveService::SAVE_MODE_AUTOSAVE, $user->id);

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
            ->assertJsonPath('message', 'تم استرجاع النسخة بنجاح')
            ->assertJsonPath('restored_content', '<p>النسخة الأولى</p>');

        $this->assertSame(['message', 'restored_content'], array_keys($response->json()));

        $saved = DB::table('content_nodes')->where('id', $node->id)->first();

        $this->assertSame('<p>النسخة الأولى</p>', $saved->content_html);
        $this->assertSame('النسخة الأولى', $saved->plain_text);
    }

    #[Test]
    public function it_returns_lightweight_version_summaries_from_the_dedicated_endpoint(): void
    {
        $user = User::factory()->editor()->create([
            'email' => 'version-history-'.Str::uuid().'@example.test',
        ]);
        $book = Book::factory()->create();
        $node = ContentNode::factory()->create([
            'entity_type' => 'book',
            'entity_id' => $book->id,
            'title' => 'فصل ملخصات الطلب',
            'content_html' => '<p>المحتوى الأولي</p>',
            'plain_text' => 'المحتوى الأولي',
            'content_json' => ['type' => 'doc', 'content' => []],
        ]);

        $saveService = app(NodeSaveService::class);

        $saveService->save($node, [
            'content_html' => '<p>النسخة الأولى</p>',
            'plain_text' => 'النسخة الأولى',
            'content_json' => ['type' => 'doc', 'content' => []],
            'summary' => 'أول نقطة حفظ',
        ], null, NodeSaveService::SAVE_MODE_MILESTONE, $user->id);

        $saveService->save($node->fresh(), [
            'content_html' => '<p>النسخة الثانية</p>',
            'plain_text' => 'النسخة الثانية',
            'content_json' => ['type' => 'doc', 'content' => []],
            'summary' => 'ثاني نقطة حفظ',
        ], null, NodeSaveService::SAVE_MODE_MILESTONE, $user->id);

        $response = $this->actingAs($user)->getJson(route('studio.versions.index', [
            'type' => 'book',
            'slug' => $book->slug,
            'childId' => $node->id,
        ]));

        $response->assertOk()
            ->assertJsonPath('contentVersionsCount', 2)
            ->assertJsonCount(2, 'contentVersions')
            ->assertJsonPath('contentVersions.0.version_number', 2)
            ->assertJsonPath('contentVersions.1.version_number', 1)
            ->assertJsonPath('contentVersions.0.change_summary', 'ثاني نقطة حفظ')
            ->assertJsonPath('contentVersions.1.change_summary', 'أول نقطة حفظ')
            ->assertJsonPath('contentVersions.0.title', 'فصل ملخصات الطلب')
            ->assertJsonPath('contentVersions.0.word_count', 2)
            ->assertJsonPath('contentVersions.0.char_count', mb_strlen('النسخة الثانية'))
            ->assertJsonPath('contentVersions.0.content_hash', hash('sha256', 'النسخة الثانية'));

        $firstSummary = $response->json('contentVersions.0');

        $this->assertArrayNotHasKey('content_html', $firstSummary);
        $this->assertArrayNotHasKey('content_json', $firstSummary);
        $this->assertArrayNotHasKey('plain_text', $firstSummary);
    }

    #[Test]
    public function it_forbids_the_version_summaries_endpoint_for_a_user_without_update_permission(): void
    {
        $user = User::factory()->researcher()->create([
            'email' => 'version-history-'.Str::uuid().'@example.test',
        ]);
        $book = Book::factory()->create();
        $node = ContentNode::factory()->create([
            'entity_type' => 'book',
            'entity_id' => $book->id,
            'content_html' => '<p>المحتوى الأولي</p>',
            'plain_text' => 'المحتوى الأولي',
            'content_json' => ['type' => 'doc', 'content' => []],
        ]);

        $response = $this->actingAs($user)->getJson(route('studio.versions.index', [
            'type' => 'book',
            'slug' => $book->slug,
            'childId' => $node->id,
        ]));

        $response->assertForbidden();
    }

    #[Test]
    public function it_returns_404_for_the_version_summaries_endpoint_when_the_node_is_missing(): void
    {
        $user = User::factory()->editor()->create([
            'email' => 'version-history-'.Str::uuid().'@example.test',
        ]);
        $book = Book::factory()->create();

        $response = $this->actingAs($user)->getJson(route('studio.versions.index', [
            'type' => 'book',
            'slug' => $book->slug,
            'childId' => Str::uuid(),
        ]));

        $response->assertNotFound();
    }
}

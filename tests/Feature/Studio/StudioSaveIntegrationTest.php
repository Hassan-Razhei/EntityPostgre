<?php

namespace Tests\Feature\Studio;

use App\Models\Book;
use App\Models\ContentNode;
use App\Models\User;
use App\Services\Studio\NodeSaveService;
use App\Services\Studio\StudioLockService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class StudioSaveIntegrationTest extends TestCase
{
    use DatabaseTransactions;

    #[Test]
    public function it_rejects_a_single_node_save_without_a_lock_token(): void
    {
        $user = User::factory()->editor()->create();
        $book = Book::factory()->create();
        $node = ContentNode::factory()->create([
            'entity_type' => 'book',
            'entity_id' => $book->id,
            'title' => 'فصل الحفظ المحمي',
            'content_html' => '<p>المحتوى الأصلي</p>',
            'plain_text' => 'المحتوى الأصلي',
            'content_json' => ['type' => 'doc', 'content' => []],
        ]);

        $response = $this->actingAs($user)->postJson(
            "/studio/book/{$book->slug}/{$node->id}/save",
            [
                'child_id' => $node->id,
                'title' => 'محاولة حفظ بلا قفل',
                'content' => '<p>محتوى غير مسموح</p>',
                'html_content' => '<p>محتوى غير مسموح</p>',
                'plain_text' => 'محتوى غير مسموح',
            ]
        );

        $response->assertStatus(423)
            ->assertJsonPath('code', 'lock_conflict');

        $saved = DB::table('content_nodes')->where('id', $node->id)->first();

        $this->assertSame('<p>المحتوى الأصلي</p>', $saved->content_html);
        $this->assertSame('المحتوى الأصلي', $saved->plain_text);
        $this->assertDatabaseMissing('node_revisions', ['node_id' => $node->id]);
    }

    #[Test]
    public function it_updates_updated_at_and_derives_stats_from_html_when_plain_text_is_absent(): void
    {
        $user = User::factory()->editor()->create();
        $book = Book::factory()->create();
        $node = ContentNode::factory()->create([
            'entity_type' => 'book',
            'entity_id' => $book->id,
            'title' => 'فصل الختم الزمني',
            'content_html' => '<p>المحتوى الأصلي</p>',
            'plain_text' => 'المحتوى الأصلي',
            'content_json' => ['type' => 'doc', 'content' => []],
        ]);

        $previousUpdatedAt = now()->subDay()->startOfSecond();
        DB::table('content_nodes')->where('id', $node->id)->update(['updated_at' => $previousUpdatedAt]);

        $lock = (new StudioLockService)->acquire($node->id, $user->id);

        $plainText = 'نص يثبت تحديث الختم الزمني';
        $contentHtml = '<p>'.$plainText.'</p>';

        $response = $this->actingAs($user)->postJson(
            "/studio/book/{$book->slug}/{$node->id}/save",
            [
                'child_id' => $node->id,
                'content' => $contentHtml,
                'html_content' => $contentHtml,
                'lock_token' => $lock['lock_token'],
            ]
        );

        $response->assertOk();

        $saved = DB::table('content_nodes')->where('id', $node->id)->first();

        $this->assertTrue(Carbon::parse($saved->updated_at)->greaterThan($previousUpdatedAt));
        $this->assertSame($plainText, $saved->plain_text);
        $this->assertSame(hash('sha256', $plainText), $saved->content_hash);
        $this->assertSame(5, $saved->word_count);
    }

    #[Test]
    public function it_creates_a_revision_for_a_milestone_save_with_a_valid_lock_token(): void
    {
        $user = User::factory()->editor()->create();
        $book = Book::factory()->create();
        $node = ContentNode::factory()->create([
            'entity_type' => 'book',
            'entity_id' => $book->id,
            'title' => 'فصل نقطة الحفظ',
            'content_html' => '<p>المحتوى الأصلي</p>',
            'plain_text' => 'المحتوى الأصلي',
            'content_json' => ['type' => 'doc', 'content' => []],
        ]);

        $lock = (new StudioLockService)->acquire($node->id, $user->id);

        $plainText = 'نص نقطة الحفظ الكبرى';
        $contentHtml = '<p>'.$plainText.'</p>';

        $response = $this->actingAs($user)->postJson(
            "/studio/book/{$book->slug}/{$node->id}/save",
            [
                'child_id' => $node->id,
                'content' => $contentHtml,
                'html_content' => $contentHtml,
                'plain_text' => $plainText,
                'lock_token' => $lock['lock_token'],
                'save_mode' => 'milestone',
                'summary' => 'نقطة الحفظ الأولى',
            ]
        );

        $response->assertOk()
            ->assertJsonPath('revision.node_id', $node->id)
            ->assertJsonPath('revision.version_number', 1)
            ->assertJsonPath('revision.content_hash', hash('sha256', $plainText))
            ->assertJsonPath('revision.change_summary', 'نقطة الحفظ الأولى');

        $this->assertDatabaseHas('node_revisions', [
            'node_id' => $node->id,
            'version_number' => 1,
            'content_hash' => hash('sha256', $plainText),
        ]);

        $saved = DB::table('content_nodes')->where('id', $node->id)->first();

        $this->assertSame($plainText, $saved->plain_text);
        $this->assertSame(hash('sha256', $plainText), $saved->content_hash);
        $this->assertSame(4, $saved->word_count);
    }

    #[Test]
    public function it_returns_423_for_a_wrong_lock_token_and_keeps_the_content(): void
    {
        $user = User::factory()->editor()->create();
        $book = Book::factory()->create();
        $node = ContentNode::factory()->create([
            'entity_type' => 'book',
            'entity_id' => $book->id,
            'title' => 'فصل رمز خاطئ',
            'content_html' => '<p>المحتوى المحمي</p>',
            'plain_text' => 'المحتوى المحمي',
            'content_json' => ['type' => 'doc', 'content' => []],
        ]);

        (new StudioLockService)->acquire($node->id, $user->id);

        $response = $this->actingAs($user)->postJson(
            "/studio/book/{$book->slug}/{$node->id}/save",
            [
                'child_id' => $node->id,
                'content' => '<p>محاولة كتابة غير مصرح بها</p>',
                'html_content' => '<p>محاولة كتابة غير مصرح بها</p>',
                'plain_text' => 'محاولة كتابة غير مصرح بها',
                'lock_token' => 'wrong-lock-token',
                'save_mode' => 'autosave',
            ]
        );

        $response->assertStatus(423)
            ->assertJsonPath('code', 'lock_conflict')
            ->assertJsonPath('locked_by', $user->id);

        $this->assertNotNull($response->json('expires_at'));

        $saved = DB::table('content_nodes')->where('id', $node->id)->first();

        $this->assertSame('<p>المحتوى المحمي</p>', $saved->content_html);
        $this->assertSame('المحتوى المحمي', $saved->plain_text);
        $this->assertDatabaseMissing('node_revisions', ['node_id' => $node->id]);
    }

    #[Test]
    public function it_returns_423_for_an_expired_lock_token_and_keeps_the_content(): void
    {
        $user = User::factory()->editor()->create();
        $book = Book::factory()->create();
        $node = ContentNode::factory()->create([
            'entity_type' => 'book',
            'entity_id' => $book->id,
            'title' => 'فصل قفل منتهٍ',
            'content_html' => '<p>المحتوى قبل الانتهاء</p>',
            'plain_text' => 'المحتوى قبل الانتهاء',
            'content_json' => ['type' => 'doc', 'content' => []],
        ]);

        $lock = (new StudioLockService)->acquire($node->id, $user->id);

        DB::table('studio_locks')
            ->where('node_id', $node->id)
            ->update(['expires_at' => now()->subMinute()]);

        $response = $this->actingAs($user)->postJson(
            "/studio/book/{$book->slug}/{$node->id}/save",
            [
                'child_id' => $node->id,
                'content' => '<p>محاولة حفظ بعد الانتهاء</p>',
                'html_content' => '<p>محاولة حفظ بعد الانتهاء</p>',
                'plain_text' => 'محاولة حفظ بعد الانتهاء',
                'lock_token' => $lock['lock_token'],
            ]
        );

        $response->assertStatus(423)->assertJsonPath('code', 'lock_conflict');

        $saved = DB::table('content_nodes')->where('id', $node->id)->first();

        $this->assertSame('<p>المحتوى قبل الانتهاء</p>', $saved->content_html);
        $this->assertSame('المحتوى قبل الانتهاء', $saved->plain_text);
    }

    #[Test]
    public function it_does_not_create_a_revision_for_autosave_even_with_a_valid_lock_token(): void
    {
        $user = User::factory()->editor()->create();
        $book = Book::factory()->create();
        $node = ContentNode::factory()->create([
            'entity_type' => 'book',
            'entity_id' => $book->id,
            'title' => 'فصل الحفظ التلقائي',
            'content_html' => '<p>المحتوى الأصلي</p>',
            'plain_text' => 'المحتوى الأصلي',
            'content_json' => ['type' => 'doc', 'content' => []],
        ]);

        $lock = (new StudioLockService)->acquire($node->id, $user->id);

        $response = $this->actingAs($user)->postJson(
            "/studio/book/{$book->slug}/{$node->id}/save",
            [
                'child_id' => $node->id,
                'content' => '<p>نص الحفظ التلقائي</p>',
                'html_content' => '<p>نص الحفظ التلقائي</p>',
                'plain_text' => 'نص الحفظ التلقائي',
                'lock_token' => $lock['lock_token'],
                'save_mode' => 'autosave',
            ]
        );

        $response->assertOk();
        $this->assertArrayNotHasKey('revision', $response->json());
        $this->assertDatabaseMissing('node_revisions', ['node_id' => $node->id]);
        $this->assertSame(
            'نص الحفظ التلقائي',
            DB::table('content_nodes')->where('id', $node->id)->value('plain_text')
        );
    }

    #[Test]
    public function it_validates_the_lock_token_and_save_mode(): void
    {
        $user = User::factory()->editor()->create();
        $book = Book::factory()->create();
        $node = ContentNode::factory()->create([
            'entity_type' => 'book',
            'entity_id' => $book->id,
            'title' => 'فصل التحقق',
        ]);

        $url = "/studio/book/{$book->slug}/{$node->id}/save";

        $this->actingAs($user)->postJson($url, [
            'content' => '<p>نص</p>',
            'lock_token' => str_repeat('a', 101),
            'save_mode' => 'autosave',
        ])->assertStatus(422)->assertJsonValidationErrors('lock_token');

        $this->actingAs($user)->postJson($url, [
            'content' => '<p>نص</p>',
            'save_mode' => 'draft',
        ])->assertStatus(422)->assertJsonValidationErrors('save_mode');
    }

    #[Test]
    public function it_rolls_back_a_full_view_save_when_the_locked_node_conflicts(): void
    {
        $user = User::factory()->editor()->create();
        $book = Book::factory()->create();

        $first = ContentNode::factory()->create([
            'entity_type' => 'book',
            'entity_id' => $book->id,
            'title' => 'الفصل الأول',
            'order' => 1,
            'content_html' => '<p>الأول القديم</p>',
            'plain_text' => 'الأول القديم',
            'content_json' => ['type' => 'doc', 'content' => []],
        ]);

        $second = ContentNode::factory()->create([
            'entity_type' => 'book',
            'entity_id' => $book->id,
            'title' => 'الفصل الثاني',
            'order' => 2,
            'content_html' => '<p>الثاني القديم</p>',
            'plain_text' => 'الثاني القديم',
            'content_json' => ['type' => 'doc', 'content' => []],
        ]);

        (new StudioLockService)->acquire($second->id, $user->id);

        $aggregatedHtml =
            "<h2 class=\"structure-marker\" data-id=\"{$first->id}\">الفصل الأول</h2>\n".
            "<p>الأول الجديد</p>\n".
            "<h2 class=\"structure-marker\" data-id=\"{$second->id}\">الفصل الثاني</h2>\n".
            '<p>الثاني الجديد</p>';
        $documentLockToken = $this->acquireDocumentLock('book', $book->id, $user);

        $response = $this->actingAs($user)->postJson(
            "/studio/book/{$book->slug}/full/save",
            [
                'child_id' => 'full',
                'content' => $aggregatedHtml,
                'html_content' => $aggregatedHtml,
                'lock_token' => 'wrong-lock-token',
                'lock_node_id' => $second->id,
                'document_lock_token' => $documentLockToken,
            ]
        );

        $response->assertStatus(423)->assertJsonPath('code', 'lock_conflict');

        $firstSaved = DB::table('content_nodes')->where('id', $first->id)->first();
        $secondSaved = DB::table('content_nodes')->where('id', $second->id)->first();

        $this->assertSame('<p>الأول القديم</p>', $firstSaved->content_html);
        $this->assertSame('الأول القديم', $firstSaved->plain_text);
        $this->assertSame('<p>الثاني القديم</p>', $secondSaved->content_html);
        $this->assertSame('الثاني القديم', $secondSaved->plain_text);
        $this->assertDatabaseMissing('node_revisions', ['node_id' => $first->id]);
        $this->assertDatabaseMissing('node_revisions', ['node_id' => $second->id]);
    }

    #[Test]
    public function it_restores_a_version_through_node_save_service_and_updates_stats_and_hash(): void
    {
        $user = User::factory()->editor()->create([
            'email' => 'restore-version-'.Str::uuid().'@example.test',
        ]);
        $book = Book::factory()->create();
        $node = ContentNode::factory()->create([
            'entity_type' => 'book',
            'entity_id' => $book->id,
            'title' => 'فصل استرجاع النسخة',
            'content_html' => '<p>المحتوى الأصلي</p>',
            'plain_text' => 'المحتوى الأصلي',
            'content_json' => ['type' => 'doc', 'content' => []],
        ]);

        $restoredHtml = '<p>النسخة الأولى</p>';
        $restoredJson = [
            'type' => 'doc',
            'content' => [
                ['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'النسخة الأولى']]],
            ],
        ];

        $service = app(NodeSaveService::class);

        $service->save(
            $node,
            [
                'content_html' => $restoredHtml,
                'content_json' => $restoredJson,
                'plain_text' => 'النسخة الأولى',
                'summary' => 'نسخة قابلة للاسترجاع',
            ],
            null,
            NodeSaveService::SAVE_MODE_MILESTONE,
            $user->id,
        );

        $service->save(
            $node->fresh(),
            [
                'content_html' => '<p>النسخة الحالية</p>',
                'content_json' => [
                    'type' => 'doc',
                    'content' => [
                        ['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'النسخة الحالية']]],
                    ],
                ],
                'plain_text' => 'النسخة الحالية',
            ],
            null,
            NodeSaveService::SAVE_MODE_AUTOSAVE,
            $user->id,
        );

        $previousUpdatedAt = now()->subDay()->startOfSecond();
        DB::table('content_nodes')->where('id', $node->id)->update(['updated_at' => $previousUpdatedAt]);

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

        $response->assertOk()->assertJson(['message' => 'تم استرجاع النسخة بنجاح']);

        $saved = DB::table('content_nodes')->where('id', $node->id)->first();

        $this->assertSame($restoredHtml, $saved->content_html);
        $this->assertSame('النسخة الأولى', $saved->plain_text);
        $this->assertEquals($restoredJson, json_decode($saved->content_json, true));
        $this->assertSame(2, $saved->word_count);
        $this->assertSame(mb_strlen('النسخة الأولى'), $saved->char_count);
        $this->assertSame(hash('sha256', 'النسخة الأولى'), $saved->content_hash);
        $this->assertTrue(Carbon::parse($saved->updated_at)->greaterThan($previousUpdatedAt));
    }

    #[Test]
    public function it_restores_a_book_child_version_through_node_save_service_and_updates_stats(): void
    {
        $user = User::factory()->editor()->create([
            'email' => 'restore-book-child-'.Str::uuid().'@example.test',
        ]);
        $book = Book::factory()->create();
        $node = ContentNode::factory()->create([
            'entity_type' => 'book',
            'entity_id' => $book->id,
            'title' => 'فصل استرجاع واجهة الكتاب',
            'content_html' => '<p>المحتوى القديم</p>',
            'plain_text' => 'المحتوى القديم',
            'content_json' => [['type' => 'paragraph', 'content' => 'المحتوى القديم']],
        ]);

        $restoredBlocks = [['type' => 'paragraph', 'content' => 'الكتلة المسترجعة']];
        $service = app(NodeSaveService::class);

        $service->save(
            $node,
            [
                'content_json' => $restoredBlocks,
                'summary' => 'نسخة قابلة للاسترجاع من واجهة الكتاب',
            ],
            null,
            NodeSaveService::SAVE_MODE_MILESTONE,
            $user->id,
        );

        $service->save(
            $node->fresh(),
            ['content_json' => [['type' => 'paragraph', 'content' => 'الكتلة الحالية']]],
            null,
            NodeSaveService::SAVE_MODE_AUTOSAVE,
            $user->id,
        );

        $previousUpdatedAt = now()->subDay()->startOfSecond();
        DB::table('content_nodes')->where('id', $node->id)->update(['updated_at' => $previousUpdatedAt]);

        $lock = (new StudioLockService)->acquire($node->id, $user->id);

        $response = $this->actingAs($user)->postJson(
            route('api.book-children.restore', [$node->id, 0]),
            ['lock_token' => $lock['lock_token']]
        );

        $response->assertOk()->assertJson(['message' => 'Restored']);

        $saved = DB::table('content_nodes')->where('id', $node->id)->first();

        $this->assertEquals($restoredBlocks, json_decode($saved->content_json, true));
        $this->assertSame('الكتلة المسترجعة', $saved->plain_text);
        $this->assertSame(2, $saved->word_count);
        $this->assertSame(mb_strlen('الكتلة المسترجعة'), $saved->char_count);
        $this->assertSame(hash('sha256', 'الكتلة المسترجعة'), $saved->content_hash);
        $this->assertTrue(Carbon::parse($saved->updated_at)->greaterThan($previousUpdatedAt));
    }

    #[Test]
    public function it_rejects_a_full_view_save_with_a_lock_token_but_no_lock_node_id(): void
    {
        $user = User::factory()->editor()->create();
        $book = Book::factory()->create();
        $node = ContentNode::factory()->create([
            'entity_type' => 'book',
            'entity_id' => $book->id,
            'title' => 'فصل التوكن بلا عقدة',
            'content_html' => '<p>المحتوى الأصلي</p>',
            'plain_text' => 'المحتوى الأصلي',
            'content_json' => ['type' => 'doc', 'content' => []],
        ]);

        $lock = (new StudioLockService)->acquire($node->id, $user->id);

        $newHtml =
            "<h2 class=\"structure-marker\" data-id=\"{$node->id}\">فصل التوكن بلا عقدة</h2>\n".
            '<p>المحتوى الجديد</p>';
        $documentLockToken = $this->acquireDocumentLock('book', $book->id, $user);

        $response = $this->actingAs($user)->postJson(
            "/studio/book/{$book->slug}/full/save",
            [
                'child_id' => 'full',
                'content' => $newHtml,
                'html_content' => $newHtml,
                'lock_token' => $lock['lock_token'],
                'document_lock_token' => $documentLockToken,
            ]
        );

        $response->assertStatus(422)->assertJsonPath('code', 'lock_node_required');

        $saved = DB::table('content_nodes')->where('id', $node->id)->first();

        $this->assertSame('<p>المحتوى الأصلي</p>', $saved->content_html);
        $this->assertSame('المحتوى الأصلي', $saved->plain_text);
    }

    #[Test]
    public function it_rejects_a_full_view_save_when_the_lock_node_does_not_belong_to_the_entity(): void
    {
        $user = User::factory()->editor()->create();
        $book = Book::factory()->create();
        $node = ContentNode::factory()->create([
            'entity_type' => 'book',
            'entity_id' => $book->id,
            'title' => 'فصل العقدة المطابقة',
            'content_html' => '<p>المحتوى الأصلي</p>',
            'plain_text' => 'المحتوى الأصلي',
            'content_json' => ['type' => 'doc', 'content' => []],
        ]);

        $foreignBook = Book::factory()->create();
        $foreignNode = ContentNode::factory()->create([
            'entity_type' => 'book',
            'entity_id' => $foreignBook->id,
            'title' => 'فصل من كتاب آخر',
        ]);

        $lock = (new StudioLockService)->acquire($foreignNode->id, $user->id);

        $newHtml =
            "<h2 class=\"structure-marker\" data-id=\"{$node->id}\">فصل العقدة المطابقة</h2>\n".
            '<p>المحتوى الجديد</p>';
        $documentLockToken = $this->acquireDocumentLock('book', $book->id, $user);

        $response = $this->actingAs($user)->postJson(
            "/studio/book/{$book->slug}/full/save",
            [
                'child_id' => 'full',
                'content' => $newHtml,
                'html_content' => $newHtml,
                'lock_token' => $lock['lock_token'],
                'lock_node_id' => $foreignNode->id,
                'document_lock_token' => $documentLockToken,
            ]
        );

        $response->assertStatus(422)->assertJsonPath('code', 'lock_node_mismatch');

        $saved = DB::table('content_nodes')->where('id', $node->id)->first();

        $this->assertSame('<p>المحتوى الأصلي</p>', $saved->content_html);
        $this->assertSame('المحتوى الأصلي', $saved->plain_text);
    }

    #[Test]
    public function it_saves_a_book_child_through_the_api_with_a_milestone_and_a_valid_lock_token(): void
    {
        $user = User::factory()->editor()->create();
        $book = Book::factory()->create();
        $node = ContentNode::factory()->create([
            'entity_type' => 'book',
            'entity_id' => $book->id,
            'title' => 'فصل واجهة الكتاب',
            'content_html' => '<p>المحتوى القديم</p>',
            'plain_text' => 'المحتوى القديم',
            'content_json' => ['type' => 'doc', 'content' => []],
        ]);

        $lock = (new StudioLockService)->acquire($node->id, $user->id);

        $contentBlocks = [
            ['type' => 'paragraph', 'content' => 'كتلة جديدة'],
        ];

        $response = $this->actingAs($user)->postJson(
            route('api.book-children.save', $node->id),
            [
                'content_blocks' => $contentBlocks,
                'lock_token' => $lock['lock_token'],
                'save_mode' => 'milestone',
                'summary' => 'حفظ من واجهة الكتاب',
            ]
        );

        $response->assertOk()
            ->assertJsonPath('revision.node_id', $node->id)
            ->assertJsonPath('revision.version_number', 1)
            ->assertJsonPath('revision.change_summary', 'حفظ من واجهة الكتاب')
            ->assertJsonPath('revision.content_hash', hash('sha256', 'كتلة جديدة'));

        $saved = DB::table('content_nodes')->where('id', $node->id)->first();

        $this->assertSame($contentBlocks, json_decode($saved->content_json, true));
        $this->assertSame('<p>المحتوى القديم</p>', $saved->content_html);
        $this->assertSame('كتلة جديدة', $saved->plain_text);
        $this->assertSame(hash('sha256', 'كتلة جديدة'), $saved->content_hash);
        $this->assertSame(2, $saved->word_count);
        $this->assertSame(10, $saved->char_count);
        $this->assertSame($user->id, $saved->last_editor_id);
        $this->assertDatabaseHas('node_revisions', [
            'node_id' => $node->id,
            'version_number' => 1,
        ]);
    }

    #[Test]
    public function it_returns_423_for_a_book_child_save_with_a_wrong_lock_token(): void
    {
        $user = User::factory()->editor()->create();
        $book = Book::factory()->create();
        $originalBlocks = [['type' => 'paragraph', 'content' => 'الكتلة الأصلية']];

        $node = ContentNode::factory()->create([
            'entity_type' => 'book',
            'entity_id' => $book->id,
            'title' => 'فصل واجهة الكتاب المحمي',
            'content_html' => '<p>المحتوى المحمي</p>',
            'plain_text' => 'المحتوى المحمي',
            'content_json' => $originalBlocks,
        ]);

        (new StudioLockService)->acquire($node->id, $user->id);

        $response = $this->actingAs($user)->postJson(
            route('api.book-children.save', $node->id),
            [
                'content_blocks' => [['type' => 'paragraph', 'content' => 'كتلة غير مصرح بها']],
                'lock_token' => 'wrong-lock-token',
            ]
        );

        $response->assertStatus(423)->assertJsonPath('code', 'lock_conflict');

        $saved = DB::table('content_nodes')->where('id', $node->id)->first();

        $this->assertSame($originalBlocks, json_decode($saved->content_json, true));
        $this->assertSame('<p>المحتوى المحمي</p>', $saved->content_html);
        $this->assertDatabaseMissing('node_revisions', ['node_id' => $node->id]);
    }

    #[Test]
    public function it_persists_footnote_bodies_in_metadata_without_overwriting_other_keys(): void
    {
        $user = User::factory()->editor()->create();
        $book = Book::factory()->create();
        $node = ContentNode::factory()->create([
            'entity_type' => 'book',
            'entity_id' => $book->id,
            'title' => 'فصل الحواشي',
            'content_html' => '<p>المحتوى الأصلي</p>',
            'plain_text' => 'المحتوى الأصلي',
            'content_json' => ['type' => 'doc', 'content' => []],
            'metadata' => ['existing' => 'keep'],
        ]);

        $lock = (new StudioLockService)->acquire($node->id, $user->id);

        $footnotes = [
            'f1' => [
                'type' => 'sharh',
                'preview' => 'preview',
                'content_json' => ['type' => 'doc', 'content' => []],
            ],
        ];

        $response = $this->actingAs($user)->postJson(
            "/studio/book/{$book->slug}/{$node->id}/save",
            [
                'child_id' => $node->id,
                'html_content' => '<p>نص الحاشية</p>',
                'json_content' => ['type' => 'doc', 'content' => []],
                'plain_text' => 'نص الحاشية',
                'lock_token' => $lock['lock_token'],
                'footnotes' => $footnotes,
            ]
        );

        $response->assertOk();

        $saved = DB::table('content_nodes')->where('id', $node->id)->first();
        $metadata = json_decode($saved->metadata, true);

        $this->assertSame('keep', $metadata['existing']);
        $this->assertSame($footnotes['f1']['content_json'], $metadata['footnotes']['f1']['content_json']);
        $this->assertSame('sharh', $metadata['footnotes']['f1']['type']);
    }
}

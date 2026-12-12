<?php

namespace Tests\Feature\Studio;

use App\Enums\ContentNodeType;
use App\Enums\EditorNodeType;
use App\Enums\MatnNodeType;
use App\Models\Book;
use App\Models\ContentNode;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * اختبارات عقد الباكند المجمد في الإصدار 1.0.0.
 *
 * المرجع: ADR-005، ADR-009، ADR-013، 3.8، 4.5.1، وdocs/studio-contracts.md.
 * تتحقق من أشكال HTTP ومصفوفات الأنواع دون تغيير أي سلوك إنتاجي.
 */
class StudioContractTest extends TestCase
{
    use DatabaseTransactions;

    #[Test]
    public function it_freezes_the_content_node_type_matrix(): void
    {
        $values = array_map(
            static fn (ContentNodeType $type): string => $type->value,
            ContentNodeType::cases()
        );

        $this->assertSame([
            'sub-book',
            'volume',
            'part',
            'bab',
            'chapter',
            'folio',
            'page',
            'segment',
            'scene',
        ], $values);
    }

    #[Test]
    public function it_freezes_the_matn_node_type_matrix(): void
    {
        $values = array_map(
            static fn (MatnNodeType $type): string => $type->value,
            MatnNodeType::cases()
        );

        $this->assertSame([
            'sub-book',
            'bab',
            'fasl',
            'matn_sentence',
            'matn_bayt',
        ], $values);
    }

    #[Test]
    public function it_freezes_the_editor_node_type_matrix(): void
    {
        $values = array_map(
            static fn (EditorNodeType $type): string => $type->value,
            EditorNodeType::cases()
        );

        $this->assertSame([
            'section',
            'qism',
            'masalah',
            'paragraph',
            'page_break_anchor',
            'quranic_verse',
            'hadith',
            'athar',
            'heritage_poetry',
            'scientific_footnote',
            'blockquote',
            'isnad_chain',
            'segment_link',
            'cross_entity_link',
            'matn',
            'sharh',
            'hashiyah',
            'taqrir',
        ], $values);
    }

    #[Test]
    public function it_returns_the_frozen_lock_payload_on_acquire(): void
    {
        $user = User::factory()->editor()->create();
        $nodeId = Str::uuid()->toString();

        $response = $this->actingAs($user)->postJson('/api/studio/locks', [
            'node_id' => $nodeId,
        ]);

        $response->assertOk()
            ->assertJsonStructure(['lock_token', 'expires_at', 'heartbeat_interval'])
            ->assertJsonPath('heartbeat_interval', 30);

        $payload = $response->json();
        $keys = array_keys($payload);
        sort($keys);

        $this->assertSame(['expires_at', 'heartbeat_interval', 'lock_token'], $keys);
        $this->assertSame(64, strlen($payload['lock_token']));
        $this->assertTrue(Carbon::parse($payload['expires_at'])->isFuture());
    }

    #[Test]
    public function it_returns_the_frozen_lock_conflict_payload_for_another_user(): void
    {
        $owner = User::factory()->editor()->create();
        $challenger = User::factory()->editor()->create();
        $nodeId = Str::uuid()->toString();

        $this->actingAs($owner)->postJson('/api/studio/locks', [
            'node_id' => $nodeId,
        ])->assertOk();

        $response = $this->actingAs($challenger)->postJson('/api/studio/locks', [
            'node_id' => $nodeId,
        ]);

        $response->assertStatus(423)
            ->assertJsonStructure(['message', 'code', 'locked_by', 'expires_at'])
            ->assertJsonPath('code', 'lock_conflict')
            ->assertJsonPath('locked_by', $owner->id);

        $payload = $response->json();
        $keys = array_keys($payload);
        sort($keys);

        $this->assertSame(['code', 'expires_at', 'locked_by', 'message'], $keys);
        $this->assertNotNull($payload['expires_at']);
    }

    #[Test]
    public function it_releases_a_lock_with_204_no_content(): void
    {
        $user = User::factory()->editor()->create();
        $nodeId = Str::uuid()->toString();

        $lock = $this->actingAs($user)->postJson('/api/studio/locks', [
            'node_id' => $nodeId,
        ])->assertOk();

        $this->actingAs($user)
            ->deleteJson("/api/studio/locks/{$nodeId}", [
                'lock_token' => $lock->json('lock_token'),
            ])
            ->assertNoContent();

        $this->assertDatabaseMissing('studio_locks', ['node_id' => $nodeId]);
    }

    #[Test]
    public function it_returns_the_frozen_single_save_payload_with_a_milestone_revision(): void
    {
        $user = User::factory()->editor()->create();
        $book = Book::factory()->create();
        $node = ContentNode::factory()->create([
            'entity_type' => 'book',
            'entity_id' => $book->id,
            'title' => 'فصل عقد الحفظ',
            'content_html' => '<p>المحتوى الأصلي</p>',
            'plain_text' => 'المحتوى الأصلي',
            'content_json' => ['type' => 'doc', 'content' => []],
        ]);

        $lock = $this->actingAs($user)->postJson('/api/studio/locks', [
            'node_id' => $node->id,
        ])->assertOk();

        $plainText = 'نص عقد الحفظ الكبرى';
        $contentHtml = '<p>'.$plainText.'</p>';
        $contentJson = [
            'type' => 'doc',
            'content' => [
                ['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => $plainText]]],
            ],
        ];

        $response = $this->actingAs($user)->postJson(
            "/studio/book/{$book->slug}/{$node->id}/save",
            [
                'child_id' => $node->id,
                'content' => [
                    'html' => $contentHtml,
                    'json' => $contentJson,
                    'text' => $plainText,
                ],
                'save_mode' => 'milestone',
                'change_summary' => 'مراجعة عقد الحفظ',
                'lock_token' => $lock->json('lock_token'),
            ]
        );

        $response->assertOk()
            ->assertJsonPath('message', 'تم الحفظ بنجاح')
            ->assertJsonStructure([
                'message',
                'last_saved',
                'revision' => [
                    'id',
                    'node_type',
                    'node_id',
                    'version_number',
                    'content_hash',
                    'title',
                    'content_html',
                    'content_json',
                    'plain_text',
                    'word_count',
                    'char_count',
                    'change_summary',
                    'created_by',
                    'created_at',
                ],
            ]);

        $payload = $response->json();
        $keys = array_keys($payload);
        sort($keys);

        $this->assertSame(['full_content', 'last_saved', 'message', 'revision'], $keys);
        $this->assertInstanceOf(Carbon::class, Carbon::parse($payload['last_saved']));

        $revision = $payload['revision'];

        $this->assertSame('content_node', $revision['node_type']);
        $this->assertSame($node->id, $revision['node_id']);
        $this->assertSame(1, $revision['version_number']);
        $this->assertSame(hash('sha256', $plainText), $revision['content_hash']);
        $this->assertSame('فصل عقد الحفظ', $revision['title']);
        $this->assertSame('مراجعة عقد الحفظ', $revision['change_summary']);
        $this->assertSame($user->id, $revision['created_by']);
        $this->assertSame(4, $revision['word_count']);
        $this->assertSame(mb_strlen($plainText), $revision['char_count']);
        $this->assertInstanceOf(Carbon::class, Carbon::parse($revision['created_at']));
    }

    #[Test]
    public function it_omits_the_revision_for_an_autosave(): void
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

        $lock = $this->actingAs($user)->postJson('/api/studio/locks', [
            'node_id' => $node->id,
        ])->assertOk();

        $response = $this->actingAs($user)->postJson(
            "/studio/book/{$book->slug}/{$node->id}/save",
            [
                'child_id' => $node->id,
                'content' => '<p>نص الحفظ التلقائي</p>',
                'html_content' => '<p>نص الحفظ التلقائي</p>',
                'plain_text' => 'نص الحفظ التلقائي',
                'save_mode' => 'autosave',
                'lock_token' => $lock->json('lock_token'),
            ]
        );

        $response->assertOk()->assertJsonPath('message', 'تم الحفظ بنجاح');

        $payload = $response->json();
        $keys = array_keys($payload);
        sort($keys);

        $this->assertSame(['full_content', 'last_saved', 'message'], $keys);
        $this->assertArrayNotHasKey('revision', $payload);
        $this->assertDatabaseMissing('node_revisions', ['node_id' => $node->id]);
    }

    #[Test]
    public function it_returns_the_frozen_lock_conflict_payload_for_a_wrong_save_lock_token(): void
    {
        $user = User::factory()->editor()->create();
        $book = Book::factory()->create();
        $node = ContentNode::factory()->create([
            'entity_type' => 'book',
            'entity_id' => $book->id,
            'title' => 'فصل رمز القفل الخاطئ',
            'content_html' => '<p>المحتوى المحمي</p>',
            'plain_text' => 'المحتوى المحمي',
            'content_json' => ['type' => 'doc', 'content' => []],
        ]);

        $this->actingAs($user)->postJson('/api/studio/locks', [
            'node_id' => $node->id,
        ])->assertOk();

        $response = $this->actingAs($user)->postJson(
            "/studio/book/{$book->slug}/{$node->id}/save",
            [
                'child_id' => $node->id,
                'content' => '<p>محاولة كتابة برمز خاطئ</p>',
                'html_content' => '<p>محاولة كتابة برمز خاطئ</p>',
                'plain_text' => 'محاولة كتابة برمز خاطئ',
                'lock_token' => 'wrong-lock-token',
            ]
        );

        $response->assertStatus(423)
            ->assertJsonStructure(['message', 'code', 'locked_by', 'expires_at'])
            ->assertJsonPath('code', 'lock_conflict')
            ->assertJsonPath('locked_by', $user->id);

        $payload = $response->json();
        $keys = array_keys($payload);
        sort($keys);

        $this->assertSame(['code', 'expires_at', 'locked_by', 'message'], $keys);
        $this->assertNotNull($payload['expires_at']);
        $this->assertSame('المحتوى المحمي', $node->fresh()->plain_text);
        $this->assertDatabaseMissing('node_revisions', ['node_id' => $node->id]);
    }

    #[Test]
    public function it_returns_lock_node_required_for_a_full_view_save_with_a_lock_token_and_no_lock_node_id(): void
    {
        $user = User::factory()->editor()->create();
        $book = Book::factory()->create();
        $node = ContentNode::factory()->create([
            'entity_type' => 'book',
            'entity_id' => $book->id,
            'title' => 'فصل بلا عقدة قفل',
            'content_html' => '<p>المحتوى الأصلي</p>',
            'plain_text' => 'المحتوى الأصلي',
            'content_json' => ['type' => 'doc', 'content' => []],
        ]);

        $lock = $this->actingAs($user)->postJson('/api/studio/locks', [
            'node_id' => $node->id,
        ])->assertOk();

        $html =
            "<h2 class=\"structure-marker\" data-id=\"{$node->id}\">فصل بلا عقدة قفل</h2>\n".
            '<p>المحتوى الجديد</p>';
        $documentLockToken = $this->acquireDocumentLock('book', $book->id, $user);

        $response = $this->actingAs($user)->postJson(
            "/studio/book/{$book->slug}/full/save",
            [
                'child_id' => 'full',
                'content' => $html,
                'html_content' => $html,
                'lock_token' => $lock->json('lock_token'),
                'document_lock_token' => $documentLockToken,
            ]
        );

        $response->assertStatus(422)
            ->assertJsonStructure(['message', 'code'])
            ->assertJsonPath('code', 'lock_node_required');

        $payload = $response->json();
        $keys = array_keys($payload);
        sort($keys);

        $this->assertSame(['code', 'message'], $keys);
        $this->assertNotSame('', $payload['message']);
        $this->assertSame('المحتوى الأصلي', $node->fresh()->plain_text);
    }

    #[Test]
    public function it_returns_lock_node_mismatch_for_a_full_view_save_with_a_foreign_lock_node_id(): void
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

        $lock = $this->actingAs($user)->postJson('/api/studio/locks', [
            'node_id' => $foreignNode->id,
        ])->assertOk();

        $html =
            "<h2 class=\"structure-marker\" data-id=\"{$node->id}\">فصل العقدة المطابقة</h2>\n".
            '<p>المحتوى الجديد</p>';
        $documentLockToken = $this->acquireDocumentLock('book', $book->id, $user);

        $response = $this->actingAs($user)->postJson(
            "/studio/book/{$book->slug}/full/save",
            [
                'child_id' => 'full',
                'content' => $html,
                'html_content' => $html,
                'lock_token' => $lock->json('lock_token'),
                'lock_node_id' => $foreignNode->id,
                'document_lock_token' => $documentLockToken,
            ]
        );

        $response->assertStatus(422)
            ->assertJsonStructure(['message', 'code'])
            ->assertJsonPath('code', 'lock_node_mismatch');

        $payload = $response->json();
        $keys = array_keys($payload);
        sort($keys);

        $this->assertSame(['code', 'message'], $keys);
        $this->assertNotSame('', $payload['message']);
        $this->assertSame('المحتوى الأصلي', $node->fresh()->plain_text);
    }

    #[Test]
    public function it_returns_the_frozen_full_view_save_payload_with_milestone_revisions(): void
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

        $lock = $this->actingAs($user)->postJson('/api/studio/locks', [
            'node_id' => $first->id,
        ])->assertOk();

        $html =
            "<h2 class=\"structure-marker\" data-id=\"{$first->id}\">الفصل الأول</h2>\n".
            "<p>الأول الجديد</p>\n".
            "<h2 class=\"structure-marker\" data-id=\"{$second->id}\">الفصل الثاني</h2>\n".
            '<p>الثاني الجديد</p>';
        $documentLockToken = $this->acquireDocumentLock('book', $book->id, $user);

        $response = $this->actingAs($user)->postJson(
            "/studio/book/{$book->slug}/full/save",
            [
                'child_id' => 'full',
                'content' => $html,
                'html_content' => $html,
                'save_mode' => 'milestone',
                'lock_token' => $lock->json('lock_token'),
                'lock_node_id' => $first->id,
                'document_lock_token' => $documentLockToken,
            ]
        );

        $response->assertOk()
            ->assertJsonPath('message', 'تم الحفظ بنجاح')
            ->assertJsonPath('updated_count', 2)
            ->assertJsonStructure([
                'message',
                'updated_count',
                'last_saved',
                'revisions' => [
                    [
                        'id',
                        'node_type',
                        'node_id',
                        'version_number',
                        'content_hash',
                        'title',
                        'content_html',
                        'content_json',
                        'plain_text',
                        'word_count',
                        'char_count',
                        'change_summary',
                        'created_by',
                        'created_at',
                    ],
                ],
            ]);

        $payload = $response->json();
        $keys = array_keys($payload);
        sort($keys);

        $this->assertSame(['full_content', 'last_saved', 'message', 'revisions', 'updated_count'], $keys);
        $this->assertInstanceOf(Carbon::class, Carbon::parse($payload['last_saved']));
        $this->assertCount(2, $payload['revisions']);
        $this->assertSame(
            [$first->id, $second->id],
            array_column($payload['revisions'], 'node_id')
        );
        $this->assertSame(
            [hash('sha256', 'الأول الجديد'), hash('sha256', 'الثاني الجديد')],
            array_column($payload['revisions'], 'content_hash')
        );
    }
}

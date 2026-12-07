<?php

namespace Tests\Feature\Studio;

use App\Exceptions\StudioLockConflictException;
use App\Models\Book;
use App\Models\ContentNode;
use App\Models\NodeRevision;
use App\Models\User;
use App\Services\Studio\NodeRevisionService;
use App\Services\Studio\NodeSaveService;
use App\Services\Studio\StudioLockService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;
use RuntimeException;
use Tests\TestCase;

class NodeSaveServiceTest extends TestCase
{
    use DatabaseTransactions;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    #[Test]
    public function it_saves_node_content_without_a_lock_token(): void
    {
        $book = Book::factory()->create();
        $editor = User::factory()->editor()->create();
        $node = ContentNode::factory()->create([
            'entity_type' => 'book',
            'entity_id' => $book->id,
            'title' => 'فصل بلا قفل',
            'plain_text' => 'المحتوى الأصلي',
            'content_html' => '<p>المحتوى الأصلي</p>',
        ]);

        $result = app(NodeSaveService::class)->save(
            $node,
            [
                'content_html' => '<p>محتوى الحفظ الحر</p>',
                'content_json' => ['type' => 'doc', 'content' => []],
                'plain_text' => 'محتوى الحفظ الحر',
            ],
            null,
            'autosave',
            $editor->id,
        );

        $this->assertSame($node->id, $result['node']->id);
        $this->assertNull($result['revision']);
        $this->assertDatabaseHas('content_nodes', [
            'id' => $node->id,
            'content_html' => '<p>محتوى الحفظ الحر</p>',
            'plain_text' => 'محتوى الحفظ الحر',
            'is_manually_edited' => true,
            'last_editor_id' => $editor->id,
        ]);
    }

    #[Test]
    public function it_saves_node_content_when_the_lock_token_is_valid(): void
    {
        $book = Book::factory()->create();
        $editor = User::factory()->editor()->create();
        $node = ContentNode::factory()->create([
            'entity_type' => 'book',
            'entity_id' => $book->id,
            'title' => 'فصل مقفول',
        ]);

        $lock = (new StudioLockService)->acquire($node->id, $editor->id);

        $result = app(NodeSaveService::class)->save(
            $node,
            [
                'content_html' => '<p>حفظ تحت القفل</p>',
                'content_json' => ['type' => 'doc', 'content' => []],
                'plain_text' => 'حفظ تحت القفل',
            ],
            $lock['lock_token'],
            'autosave',
            $editor->id,
        );

        $this->assertSame($node->id, $result['node']->id);
        $this->assertNull($result['revision']);
        $this->assertDatabaseHas('content_nodes', [
            'id' => $node->id,
            'plain_text' => 'حفظ تحت القفل',
        ]);
    }

    #[Test]
    public function it_rejects_a_save_with_a_wrong_lock_token_and_keeps_the_content(): void
    {
        $book = Book::factory()->create();
        $editor = User::factory()->editor()->create();
        $node = ContentNode::factory()->create([
            'entity_type' => 'book',
            'entity_id' => $book->id,
            'title' => 'فصل رمز خاطئ',
            'plain_text' => 'المحتوى المحمي',
            'content_html' => '<p>المحتوى المحمي</p>',
        ]);

        (new StudioLockService)->acquire($node->id, $editor->id);

        try {
            app(NodeSaveService::class)->save(
                $node,
                [
                    'content_html' => '<p>محاولة كتابة غير مصرح بها</p>',
                    'content_json' => ['type' => 'doc', 'content' => []],
                    'plain_text' => 'محاولة كتابة غير مصرح بها',
                ],
                'wrong-lock-token',
                'autosave',
                $editor->id,
            );

            $this->fail('كان يجب رفض الحفظ برمز قفل خاطئ.');
        } catch (StudioLockConflictException $exception) {
            $this->assertSame(423, $exception->getCode());
        }

        $this->assertSame('المحتوى المحمي', DB::table('content_nodes')->where('id', $node->id)->value('plain_text'));
    }

    #[Test]
    public function it_rejects_a_save_with_an_expired_lock_token_and_keeps_the_content(): void
    {
        Carbon::setTestNow(Carbon::now()->startOfSecond());

        $book = Book::factory()->create();
        $editor = User::factory()->editor()->create();
        $node = ContentNode::factory()->create([
            'entity_type' => 'book',
            'entity_id' => $book->id,
            'title' => 'فصل قفل منتهٍ',
            'plain_text' => 'المحتوى قبل الانتهاء',
            'content_html' => '<p>المحتوى قبل الانتهاء</p>',
        ]);

        $lock = (new StudioLockService)->acquire($node->id, $editor->id);

        Carbon::setTestNow(now()->addSeconds(46));

        try {
            app(NodeSaveService::class)->save(
                $node,
                [
                    'content_html' => '<p>محاولة حفظ بعد الانتهاء</p>',
                    'content_json' => ['type' => 'doc', 'content' => []],
                    'plain_text' => 'محاولة حفظ بعد الانتهاء',
                ],
                $lock['lock_token'],
                'autosave',
                $editor->id,
            );

            $this->fail('كان يجب رفض الحفظ برمز قفل منتهٍ.');
        } catch (StudioLockConflictException $exception) {
            $this->assertSame(423, $exception->getCode());
        }

        $this->assertSame('المحتوى قبل الانتهاء', DB::table('content_nodes')->where('id', $node->id)->value('plain_text'));
    }

    #[Test]
    public function it_updates_the_statistics_and_hash_for_arabic_content(): void
    {
        $plainText = 'العربية لغة الضاد';

        $book = Book::factory()->create();
        $editor = User::factory()->editor()->create();
        $node = ContentNode::factory()->create([
            'entity_type' => 'book',
            'entity_id' => $book->id,
            'title' => 'فصل الإحصاءات',
        ]);

        $result = app(NodeSaveService::class)->save(
            $node,
            [
                'content_html' => '<p>'.$plainText.'</p>',
                'content_json' => ['type' => 'doc', 'content' => []],
                'plain_text' => $plainText,
            ],
            null,
            'autosave',
            $editor->id,
        );

        $saved = $result['node'];

        $this->assertSame(3, $saved->word_count);
        $this->assertSame(17, $saved->char_count);
        $this->assertSame(1.0, $saved->reading_time_minutes);
        $this->assertSame('4861b4fc64f9afdd39436c2fecb4dda817a1e7d9fa25bca9b4a80285e5427ac9', $saved->content_hash);
        $this->assertDatabaseHas('content_nodes', [
            'id' => $node->id,
            'word_count' => 3,
            'char_count' => 17,
            'content_hash' => '4861b4fc64f9afdd39436c2fecb4dda817a1e7d9fa25bca9b4a80285e5427ac9',
        ]);
    }

    #[Test]
    public function it_stores_zero_stats_and_the_blank_hash_for_empty_content(): void
    {
        $book = Book::factory()->create();
        $editor = User::factory()->editor()->create();
        $node = ContentNode::factory()->create([
            'entity_type' => 'book',
            'entity_id' => $book->id,
            'title' => 'فصل المحتوى الفارغ',
        ]);

        $result = app(NodeSaveService::class)->save(
            $node,
            [
                'content_html' => '',
                'content_json' => null,
                'plain_text' => '',
            ],
            null,
            'autosave',
            $editor->id,
        );

        $saved = $result['node'];

        $this->assertSame(0, $saved->word_count);
        $this->assertSame(0, $saved->char_count);
        $this->assertSame(0.0, $saved->reading_time_minutes);
        $this->assertSame(hash('sha256', ''), $saved->content_hash);
    }

    #[Test]
    public function it_does_not_create_a_revision_for_autosave(): void
    {
        $book = Book::factory()->create();
        $editor = User::factory()->editor()->create();
        $node = ContentNode::factory()->create([
            'entity_type' => 'book',
            'entity_id' => $book->id,
            'title' => 'فصل الحفظ التلقائي',
        ]);

        $service = app(NodeSaveService::class);

        $first = $service->save(
            $node,
            [
                'content_html' => '<p>الحفظ التلقائي الأول</p>',
                'content_json' => ['type' => 'doc', 'content' => []],
                'plain_text' => 'الحفظ التلقائي الأول',
            ],
            null,
            'autosave',
            $editor->id,
        );

        $second = $service->save(
            $first['node'],
            [
                'content_html' => '<p>الحفظ التلقائي الثاني</p>',
                'content_json' => ['type' => 'doc', 'content' => []],
                'plain_text' => 'الحفظ التلقائي الثاني',
            ],
            null,
            'autosave',
            $editor->id,
        );

        $this->assertNull($second['revision']);
        $this->assertSame('الحفظ التلقائي الثاني', $second['node']->plain_text);
        $this->assertSame(0, NodeRevision::query()->where('node_id', $node->id)->count());
    }

    #[Test]
    public function it_creates_a_revision_for_a_milestone(): void
    {
        $book = Book::factory()->create();
        $editor = User::factory()->editor()->create();
        $node = ContentNode::factory()->create([
            'entity_type' => 'book',
            'entity_id' => $book->id,
            'title' => 'فصل نقطة الحفظ',
        ]);

        $result = app(NodeSaveService::class)->save(
            $node,
            [
                'content_html' => '<p>نص نقطة الحفظ الكبرى</p>',
                'content_json' => ['type' => 'doc', 'content' => []],
                'plain_text' => 'نص نقطة الحفظ الكبرى',
                'summary' => 'نقطة حفظ أولى',
            ],
            null,
            'milestone',
            $editor->id,
        );

        $revision = $result['revision'];

        $this->assertInstanceOf(NodeRevision::class, $revision);
        $this->assertSame($node->id, $revision->node_id);
        $this->assertSame('content_node', $revision->node_type);
        $this->assertSame(1, $revision->version_number);
        $this->assertSame(hash('sha256', 'نص نقطة الحفظ الكبرى'), $revision->content_hash);
        $this->assertSame('نقطة حفظ أولى', $revision->change_summary);
        $this->assertSame($editor->id, $revision->created_by);
    }

    #[Test]
    public function it_does_not_create_a_duplicate_revision_for_the_same_milestone_hash(): void
    {
        $book = Book::factory()->create();
        $editor = User::factory()->editor()->create();
        $node = ContentNode::factory()->create([
            'entity_type' => 'book',
            'entity_id' => $book->id,
            'title' => 'فصل البصمة المكررة',
        ]);

        $service = app(NodeSaveService::class);
        $payload = [
            'content_html' => '<p>نص ثابت لنقطة الحفظ</p>',
            'content_json' => ['type' => 'doc', 'content' => []],
            'plain_text' => 'نص ثابت لنقطة الحفظ',
        ];

        $first = $service->save($node, $payload + ['summary' => 'المراجعة الأولى'], null, 'milestone', $editor->id);
        $second = $service->save($first['node'], $payload + ['summary' => 'المراجعة المكررة'], null, 'milestone', $editor->id);

        $this->assertInstanceOf(NodeRevision::class, $first['revision']);
        $this->assertNull($second['revision']);
        $this->assertSame(1, NodeRevision::query()->where('node_id', $node->id)->count());
    }

    #[Test]
    public function it_rolls_back_the_content_when_the_revision_fails(): void
    {
        $book = Book::factory()->create();
        $editor = User::factory()->editor()->create();
        $node = ContentNode::factory()->create([
            'entity_type' => 'book',
            'entity_id' => $book->id,
            'title' => 'فصل التراجع',
            'plain_text' => 'المحتوى قبل التراجع',
            'content_html' => '<p>المحتوى قبل التراجع</p>',
        ]);

        $original = DB::table('content_nodes')->where('id', $node->id)->first();

        $failingRevisionService = new class extends NodeRevisionService
        {
            public function createMilestone(ContentNode $node, ?string $summary, int|string|null $userId): ?NodeRevision
            {
                throw new RuntimeException('فشل متعمد أثناء إنشاء المراجعة');
            }
        };

        $service = new NodeSaveService($failingRevisionService, app(StudioLockService::class));

        try {
            $service->save(
                $node,
                [
                    'content_html' => '<p>المحتوى الجديد بعد التراجع</p>',
                    'content_json' => ['type' => 'doc', 'content' => []],
                    'plain_text' => 'المحتوى الجديد بعد التراجع',
                    'summary' => 'نقطة حفظ فاشلة',
                ],
                null,
                'milestone',
                $editor->id,
            );

            $this->fail('كان يجب أن يرمي فشل المراجعة استثناءً.');
        } catch (RuntimeException $exception) {
            $this->assertSame('فشل متعمد أثناء إنشاء المراجعة', $exception->getMessage());
        }

        $current = DB::table('content_nodes')->where('id', $node->id)->first();

        $this->assertSame($original->content_html, $current->content_html);
        $this->assertSame($original->plain_text, $current->plain_text);
        $this->assertSame($original->word_count, $current->word_count);
        $this->assertSame($original->char_count, $current->char_count);
        $this->assertSame($original->content_hash, $current->content_hash);
        $this->assertSame(0, NodeRevision::query()->where('node_id', $node->id)->count());
    }
}

<?php

namespace Tests\Unit\Services;

use App\Models\ContentNode;
use App\Models\NodeRevision;
use App\Services\Studio\NodeRevisionService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class NodeRevisionServiceTest extends TestCase
{
    use DatabaseTransactions;

    #[Test]
    public function it_creates_the_first_milestone_with_version_number_one(): void
    {
        $node = ContentNode::factory()->create([
            'title' => 'فصل المراجعة الأولى',
            'plain_text' => 'نص المراجعة الأولى',
            'content_html' => '<p>نص المراجعة الأولى</p>',
        ]);

        $revision = (new NodeRevisionService)->createMilestone($node, 'نقطة حفظ أولى', null);

        $this->assertInstanceOf(NodeRevision::class, $revision);
        $this->assertSame(1, $revision->version_number);
        $this->assertSame('content_node', $revision->node_type);
        $this->assertSame($node->id, $revision->node_id);
        $this->assertSame('نقطة حفظ أولى', $revision->change_summary);
        $this->assertDatabaseHas('node_revisions', [
            'id' => $revision->id,
            'node_id' => $node->id,
            'version_number' => 1,
        ]);
    }

    #[Test]
    public function it_returns_null_and_creates_no_revision_when_the_hash_is_unchanged(): void
    {
        $node = ContentNode::factory()->create([
            'title' => 'فصل بلا تغيير',
            'plain_text' => 'نص لم يتغير',
            'content_html' => '<p>نص لم يتغير</p>',
        ]);

        $service = new NodeRevisionService;
        $first = $service->createMilestone($node, 'المراجعة الأولى', null);

        $this->assertInstanceOf(NodeRevision::class, $first);

        $second = $service->createMilestone($node, 'محاولة تكرار', null);

        $this->assertNull($second);
        $this->assertSame(1, DB::table('node_revisions')->where('node_id', $node->id)->count());
    }

    #[Test]
    public function it_creates_a_second_revision_when_the_hash_changes(): void
    {
        $node = ContentNode::factory()->create([
            'title' => 'فصل متغير',
            'plain_text' => 'النص الأصلي',
            'content_html' => '<p>النص الأصلي</p>',
        ]);

        $service = new NodeRevisionService;
        $first = $service->createMilestone($node, 'المراجعة الأولى', null);

        $this->assertInstanceOf(NodeRevision::class, $first);

        $node->update([
            'plain_text' => 'النص المعدل بعد التحقيق',
            'content_html' => '<p>النص المعدل بعد التحقيق</p>',
        ]);

        $second = $service->createMilestone($node, 'المراجعة الثانية', null);

        $this->assertInstanceOf(NodeRevision::class, $second);
        $this->assertSame(2, $second->version_number);
        $this->assertNotSame($first->content_hash, $second->content_hash);
        $this->assertSame(2, DB::table('node_revisions')->where('node_id', $node->id)->count());
    }

    #[Test]
    public function it_allows_returning_to_a_previous_hash_after_an_intervening_change(): void
    {
        $node = ContentNode::factory()->create([
            'title' => 'فصل الرجوع إلى بصمة سابقة',
            'plain_text' => 'النص أ',
            'content_html' => '<p>النص أ</p>',
        ]);

        $service = new NodeRevisionService;
        $first = $service->createMilestone($node, 'الحالة أ الأولى', null);

        $node->update([
            'plain_text' => 'النص ب',
            'content_html' => '<p>النص ب</p>',
        ]);
        $second = $service->createMilestone($node, 'الحالة ب', null);

        $node->update([
            'plain_text' => 'النص أ',
            'content_html' => '<p>النص أ</p>',
        ]);
        $third = $service->createMilestone($node, 'العودة إلى الحالة أ', null);

        $this->assertInstanceOf(NodeRevision::class, $first);
        $this->assertInstanceOf(NodeRevision::class, $second);
        $this->assertInstanceOf(NodeRevision::class, $third);
        $this->assertSame(1, $first->version_number);
        $this->assertSame(2, $second->version_number);
        $this->assertSame(3, $third->version_number);
        $this->assertSame($first->content_hash, $third->content_hash);
        $this->assertSame(hash('sha256', 'النص أ'), $third->content_hash);
        $this->assertSame(3, DB::table('node_revisions')->where('node_id', $node->id)->count());
    }

    #[Test]
    public function it_creates_versions_through_the_service_without_throwing_on_repeats_or_reverts(): void
    {
        $node = ContentNode::factory()->create([
            'title' => 'فصل إنشاء النسخ',
            'plain_text' => 'النص أ',
            'content_html' => '<p>النص أ</p>',
        ]);

        $node->createVersion('النسخة أ');
        $node->createVersion('تكرار النسخة أ');

        $node->update([
            'plain_text' => 'النص ب',
            'content_html' => '<p>النص ب</p>',
        ]);
        $node->createVersion('النسخة ب');

        $node->update([
            'plain_text' => 'النص أ',
            'content_html' => '<p>النص أ</p>',
        ]);
        $node->createVersion('العودة إلى النسخة أ');

        $versions = DB::table('node_revisions')
            ->where('node_id', $node->id)
            ->orderBy('version_number')
            ->get();

        $this->assertCount(3, $versions);
        $this->assertSame([1, 2, 3], $versions->pluck('version_number')->map(fn ($version): int => (int) $version)->all());
        $this->assertSame($versions[0]->content_hash, $versions[2]->content_hash);
    }

    #[Test]
    public function it_stores_the_sha256_hash_of_the_plain_text(): void
    {
        $plainText = 'نص ثابت للتحقق من بصمة SHA-256';

        $node = ContentNode::factory()->create([
            'title' => 'فصل البصمة',
            'plain_text' => $plainText,
            'content_html' => '<p>'.$plainText.'</p>',
        ]);

        $revision = (new NodeRevisionService)->createMilestone($node, null, null);

        $this->assertInstanceOf(NodeRevision::class, $revision);
        $this->assertSame(hash('sha256', $plainText), $revision->content_hash);
        $this->assertMatchesRegularExpression('/^[a-f0-9]{64}$/', $revision->content_hash);
    }
}

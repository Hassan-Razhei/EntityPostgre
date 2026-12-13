<?php

namespace Tests\Feature\Factories;

use App\Enums\ContentNodeType;
use App\Enums\EntityType;
use App\Helpers\SlugHelper;
use App\Models\AiUsageLog;
use App\Models\Audio;
use App\Models\Author;
use App\Models\BlockLineage;
use App\Models\Book;
use App\Models\ContentChunk;
use App\Models\ContentNode;
use App\Models\Deletion;
use App\Models\DocumentLock;
use App\Models\KnowledgeLink;
use App\Models\Language;
use App\Models\Manuscript;
use App\Models\MatnNode;
use App\Models\NodeRedirect;
use App\Models\NodeRevision;
use App\Models\QuranAyah;
use App\Models\QuranSurah;
use App\Models\ReadingPosition;
use App\Models\Shelf;
use App\Models\StudioLock;
use App\Models\Version;
use App\Models\Video;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * اختبارات دخان للمصانع: تُثبت أن كل مصنع يُنشئ سجلاً صالحاً على المخطط الحالي،
 * وأن التوافقيات القديمة (duration/pages/name/manuscript_century...) ما زالت تعمل.
 *
 * (نُقلت هذه التغطية من سكربتات مؤقتة في /tmp إلى الاختبارات الدائمة.)
 */
class FactorySmokeTest extends TestCase
{
    use RefreshDatabase;

    // ==================== الكيانات الأساسية ====================

    #[Test]
    public function book_factory_creates_valid_book_with_generated_slug(): void
    {
        $book = Book::factory()->create(['title' => 'مختصر خليل']);

        $this->assertNotEmpty($book->slug);
        $this->assertStringContainsString('مختصر', $book->slug);
        $this->assertSame('draft', $book->status);
    }

    #[Test]
    public function slug_is_regenerated_when_title_changes(): void
    {
        $book = Book::factory()->create(['title' => 'Old Title']);
        $this->assertSame('old-title', $book->slug);

        $book->update(['title' => 'New Awesome Title']);
        $this->assertSame('new-awesome-title', $book->slug);
    }

    #[Test]
    public function manuscript_factory_and_legacy_aliases_work(): void
    {
        $manuscript = Manuscript::create([
            'title' => 'مخطوط اختبار',
            'manuscript_century' => '14',
            'pages' => 350,
            'dimensions' => '15x30 سم',
            'location' => 'خزانة القرويين',
            'manuscript_start' => 'بداية',
            'manuscript_end' => 'نهاية',
        ]);

        $this->assertSame(14, $manuscript->century);
        $this->assertSame('14', $manuscript->manuscript_century);
        $this->assertSame(350, $manuscript->pages);
        $this->assertSame('15x30 سم', $manuscript->dimensions);
        $this->assertSame('خزانة القرويين', $manuscript->repository);
        $this->assertSame('بداية', $manuscript->incipit);
        $this->assertStringContainsString('القرن 14', $manuscript->century_display);

        $factory = Manuscript::factory()->composite()->create();
        $this->assertTrue((bool) $factory->is_composite);
    }

    #[Test]
    public function audio_and_video_factories_accept_legacy_duration_in_seconds(): void
    {
        $audio = Audio::factory()->create(['duration' => 3600]);
        $this->assertSame(3600, $audio->duration);
        $this->assertSame(3_600_000, $audio->duration_ms);

        $video = Video::factory()->create(['duration' => 1800]);
        $this->assertSame(1800, $video->duration);
        $this->assertSame(1_800_000, $video->duration_ms);
    }

    #[Test]
    public function author_factory_and_name_aliases_work(): void
    {
        $author = Author::create(['full_name' => 'محمد بن إسماعيل', 'famous_name' => 'البخاري']);
        $this->assertSame('البخاري', $author->name);

        $alias = Author::create(['name' => 'ابن خلدون', 'century_lived' => '8 هـ']);
        $this->assertSame('ابن خلدون', $alias->full_name);
        $this->assertSame('ابن خلدون', $alias->famous_name);
        $this->assertSame(8, $alias->century_hijri);
    }

    #[Test]
    public function version_factory_and_legacy_aliases_work(): void
    {
        $version = Version::factory()->create(['pages' => 777, 'published_year' => 1999, 'file_size' => 123456]);

        $this->assertSame(777, $version->pages);
        $this->assertSame(777, $version->pages_count);
        $this->assertSame(1999, $version->published_year);
        $this->assertSame(1999, $version->edition_gregorian_year);
        $this->assertSame(123456, $version->file_size);
    }

    #[Test]
    public function language_factory_and_name_alias_work(): void
    {
        $language = Language::create(['name' => 'العربية', 'code' => 'ar']);

        $this->assertSame('العربية', $language->name_arabic);
        $this->assertSame('العربية', $language->name_native);
        $this->assertSame('العربية', $language->name);
    }

    #[Test]
    public function shelf_factory_and_location_code_alias_work(): void
    {
        $shelf = Shelf::create(['location_code' => 'A-101', 'capacity' => 50]);

        $this->assertSame('A-101', $shelf->shelf_number);
        $this->assertSame('A-101', $shelf->location_code);
        $this->assertNotEmpty($shelf->name);
        $this->assertNotEmpty($shelf->slug);
        $this->assertNull($shelf->capacity);

        $this->assertNotEmpty(Shelf::factory()->create()->slug);
    }

    #[Test]
    public function deletion_factory_covers_required_snapshot_and_data_alias(): void
    {
        $deletion = Deletion::factory()->create();
        $this->assertIsString($deletion->snapshot_data);

        $viaAlias = Deletion::create([
            'entity_type' => 'book',
            'entity_id' => (string) Str::uuid(),
            'reason' => 'اختبار',
            'data' => ['title' => 'لقطة'],
        ]);

        $this->assertIsArray($viaAlias->data);
        $this->assertSame('لقطة', $viaAlias->data['title']);
    }

    // ==================== عقد المحتوى ====================

    #[Test]
    public function content_node_factory_states_respect_schema_constraints(): void
    {
        foreach ([
            'forBook' => 'book',
            'forManuscript' => 'manuscript',
            'forAudio' => 'audio',
            'forVideo' => 'video',
        ] as $state => $type) {
            $node = ContentNode::factory()->{$state}()->create();
            $this->assertSame($type, $node->entity_type, "الحالة {$state}");
        }

        $audio = ContentNode::factory()->forAudio()->create();
        $this->assertLessThanOrEqual($audio->end_ms, $audio->start_ms + 0); // start <= end
        $this->assertTrue($audio->start_ms <= $audio->end_ms);
    }

    #[Test]
    public function content_node_normalizes_fqcn_entity_type_to_morph_alias(): void
    {
        $book = Book::factory()->create();

        $node = ContentNode::create([
            'entity_type' => Book::class,
            'entity_id' => $book->id,
            'type' => 'chapter',
            'title' => 'فصل',
            'slug' => 'fasl-1',
        ]);

        $this->assertSame('book', $node->entity_type);
    }

    #[Test]
    public function content_node_supports_all_node_types(): void
    {
        $book = Book::factory()->create();

        $expected = [
            'subBook' => ['book', 'sub-book'],
            'volume' => ['book', 'volume'],
            'part' => ['book', 'part'],
            'bab' => ['book', 'bab'],
            'chapter' => ['book', 'chapter'],
            'folio' => ['manuscript', 'folio'],
            'page' => ['manuscript', 'page'],
            'segment' => ['audio', 'segment'],
            'scene' => ['video', 'scene'],
        ];

        foreach ($expected as $state => [$entityType, $type]) {
            $node = ContentNode::factory()->{$state}()->create();
            $this->assertSame($entityType, $node->entity_type, "الحالة {$state}");
            $this->assertSame($type, $node->type, "الحالة {$state}");
            $this->assertTrue(
                ContentNodeType::from($node->type)->isValidFor(EntityType::from($node->entity_type)),
                "الحالة {$state} أنتجت نوعاً خارج المصفوفة المعتمدة"
            );
        }

        $parent = ContentNode::factory()->forEntity($book)->chapter()->create();
        $child = ContentNode::factory()->childOf($parent)->create();
        $this->assertSame($parent->id, $child->parent_id);
        $this->assertSame((int) $parent->depth + 1, (int) $child->depth);
        $this->assertSame($parent->entity_id, $child->entity_id);
    }

    #[Test]
    public function content_node_versions_lifecycle_uses_node_revisions(): void
    {
        $book = Book::factory()->create();
        $node = ContentNode::create([
            'entity_type' => 'book',
            'entity_id' => $book->id,
            'type' => 'chapter',
            'title' => 'ترجمة',
            'content_html' => '<p>النص الأولي</p>',
            'plain_text' => 'النص الأولي',
        ]);

        $this->assertNull($node->fresh()->versions);

        $node->createVersion('المسودة الأولى');
        $node->update(['content_html' => '<p>نص معدّل</p>', 'plain_text' => 'نص معدّل']);
        $node->createVersion('بعد التعديل');

        $versions = $node->fresh()->versions;
        $this->assertCount(2, $versions);
        $this->assertSame('المسودة الأولى', $versions[0]['description']);
        $this->assertSame('<p>النص الأولي</p>', $versions[0]['content_html']);
        $this->assertArrayHasKey('content_blocks', $versions[0]);

        // استرجاع كتل النسخة يعيد المحتوى المنظم (content_json)، لا HTML
        $node->content_blocks = $versions[0]['content_blocks'];
        $node->save();
        $this->assertSame($versions[0]['content_blocks'], $node->fresh()->content_blocks);
    }

    #[Test]
    public function content_chunk_factory_inherits_entity_and_supports_embedding(): void
    {
        $chunk = ContentChunk::factory()->create();
        $this->assertSame($chunk->node->entity_id, $chunk->entity_id);
        $this->assertSame($chunk->node->entity_type, $chunk->entity_type);

        $node = ContentNode::factory()->forManuscript()->create();
        $first = ContentChunk::factory()->forNode($node)->withIndex(0)->create();
        $second = ContentChunk::factory()->forNode($node)->withIndex(1)->withEmbeddingModel()->create();
        $this->assertSame([0, 1], [$first->chunk_index, $second->chunk_index]);

        $withVector = ContentChunk::factory()->forNode($node)->withIndex(2)->withEmbedding()->create();
        $dims = DB::selectOne('SELECT vector_dims(embedding) AS d FROM content_chunks WHERE id = ?', [$withVector->id])->d;
        $this->assertSame(1536, (int) $dims);

        $this->expectException(QueryException::class);
        ContentChunk::factory()->forNode($node)->withIndex(0)->create();
    }

    // ==================== السجلات المعيارية ====================

    #[Test]
    public function quran_factories_create_surah_and_ayah_with_generated_columns(): void
    {
        $surah = QuranSurah::factory()->create();
        $ayah = QuranAyah::factory()->forSurah($surah, 1)->create();
        $ayah->refresh();

        $this->assertSame($surah->id, $ayah->surah_id);
        $this->assertNotEmpty($ayah->uuid);
        $this->assertSame("urn:entity:quran:ayah:{$surah->id}:1", $ayah->canonical_urn);
        $this->assertSame(1, $surah->ayahs()->count());
    }

    #[Test]
    public function matn_node_factory_links_entity_and_stores_commentaries(): void
    {
        $book = Book::factory()->create();
        $root = MatnNode::factory()->forEntity($book)->create(['type' => 'fasl', 'title' => 'باب']);
        $verse = MatnNode::factory()->forEntity($book)->verse(1)->withCommentaries(2)->create([
            'parent_id' => $root->id,
        ]);

        $this->assertSame('verse', $verse->matn_style);
        $this->assertSame(1, $verse->bayt_number);
        $this->assertCount(2, $verse->commentaries);
        $this->assertSame($root->title, $verse->parent->title);
        $this->assertSame(1, $root->children()->count());
        $this->assertSame($book->id, $verse->matnEntity->id);
    }

    // ==================== شبكة المعرفة والسجلات ====================

    #[Test]
    public function knowledge_link_factory_builds_urns_and_anchors(): void
    {
        $source = Book::factory()->create();
        $target = Book::factory()->create();

        $link = KnowledgeLink::factory()
            ->between($source, $target, 'parallels')
            ->withAnchors('blk-1', 'blk-2')
            ->create();

        $this->assertSame('book', $link->source_type);
        $this->assertSame((string) $source->id, $link->source_id);
        $this->assertSame(KnowledgeLink::urnFor('book', (string) $source->id), $link->source_urn);
        $this->assertSame('parallels', $link->relation_type);
        $this->assertSame('blk-1', $link->source_anchor_id);
    }

    #[Test]
    public function node_revision_trigger_assigns_incrementing_versions(): void
    {
        $node = ContentNode::factory()->create();

        $first = NodeRevision::factory()->forNode($node)->create();
        $second = NodeRevision::factory()->forNode($node)->create();

        $this->assertSame(1, $first->refresh()->version_number);
        $this->assertSame(2, $second->refresh()->version_number);
        $this->assertSame($node->id, $first->node->id);
    }

    #[Test]
    public function node_redirect_and_block_lineage_factories_respect_constraints(): void
    {
        $redirect = NodeRedirect::factory()->scheme('urn')->temporary()->create();
        $this->assertSame('urn', $redirect->scheme);
        $this->assertSame(302, $redirect->http_status);
        $this->assertNotNull($redirect->node);

        $merge = BlockLineage::factory()->merge()->create();
        $this->assertSame('merge', $merge->action);
        $this->assertNotNull($merge->new_anchor_id);

        $deleted = BlockLineage::factory()->deleted()->create();
        $this->assertNull($deleted->new_anchor_id);
    }

    #[Test]
    public function reading_position_factory_binds_entity_and_user(): void
    {
        $book = Book::factory()->create();
        $position = ReadingPosition::factory()->forEntity($book)->almostDone()->create();

        $this->assertSame('book', $position->entity_type);
        $this->assertSame($book->id, $position->entity_id);
        $this->assertSame('95.00', (string) $position->progress_percentage);
        $this->assertNotNull($position->user);
    }

    #[Test]
    public function ai_usage_log_factory_computes_cost_and_embedding_state(): void
    {
        $log = AiUsageLog::factory()->create();
        $this->assertGreaterThanOrEqual(0, (float) $log->estimated_cost_usd);
        $this->assertSame(
            $log->input_tokens + $log->output_tokens + $log->reasoning_tokens,
            $log->total_tokens
        );

        $embedding = AiUsageLog::factory()->embedding()->create();
        $this->assertSame('embedding', $embedding->operation);
        $this->assertSame(0, $embedding->output_tokens);
    }

    #[Test]
    public function document_lock_factory_creates_a_lease(): void
    {
        $lock = DocumentLock::factory()->create();

        $this->assertModelExists($lock);
        $this->assertTrue($lock->expires_at->isFuture());

        $expired = DocumentLock::factory()->expired()->create();

        $this->assertTrue($expired->expires_at->isPast());
    }

    #[Test]
    public function studio_lock_factory_creates_a_lease(): void
    {
        $lock = StudioLock::factory()->create();

        $this->assertModelExists($lock);
        $this->assertTrue($lock->expires_at->isFuture());

        $expired = StudioLock::factory()->expired()->create();

        $this->assertTrue($expired->expires_at->isPast());
    }

    // ==================== أدوات مساعدة ====================

    #[Test]
    public function slug_helper_accepts_null_safely(): void
    {
        $this->assertSame('', SlugHelper::generate(null));
        $this->assertSame('برمجة-لارايفل', SlugHelper::generate('برمجة لارايفل'));
    }
}

<?php

namespace Tests\Feature\Dashboard;

use App\Models\Audio;
use App\Models\Author;
use App\Models\Book;
use App\Models\Category;
use App\Models\Collection;
use App\Models\Manuscript;
use App\Models\Publisher;
use App\Models\Series;
use App\Models\Tag;
use App\Models\Topic;
use App\Models\User;
use App\Models\Version;
use App\Models\Video;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * فحص بوابة قمرة قيادة السوبر أدمن (Proof of Concept)
 * المسار: /superadmin/dashboard
 * المكون: AdminDashboard
 */
class SuperAdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    private User $superAdmin;

    private User $editor;

    private User $viewer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();

        $this->superAdmin = User::factory()->superAdmin()->create();
        $this->editor = User::factory()->editor()->create();
        $this->viewer = User::factory()->create();
    }

    #[Test]
    public function it_redirects_unauthenticated_guests_to_login(): void
    {
        $response = $this->get('/superadmin/dashboard');

        $response->assertRedirect('/login');
    }

    #[Test]
    public function it_forbids_non_super_admin_users_from_accessing_dashboard(): void
    {
        // المحرر يُمنع بـ 403
        $this->actingAs($this->editor)
            ->get('/superadmin/dashboard')
            ->assertStatus(403);

        // المستخدم العادي يُمنع بـ 403
        $this->actingAs($this->viewer)
            ->get('/superadmin/dashboard')
            ->assertStatus(403);
    }

    #[Test]
    public function it_allows_super_admin_to_access_and_renders_admin_dashboard_component(): void
    {
        $response = $this->actingAs($this->superAdmin)
            ->get('/superadmin/dashboard');

        $response->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('AdminDashboard/Index')
            );
    }

    #[Test]
    public function it_shares_live_database_statistics_and_recent_activities_to_admin_dashboard(): void
    {
        // تجهيز بيانات اختبارية حقيقية
        Book::factory()->count(5)->create();
        Manuscript::factory()->count(3)->create();
        Audio::factory()->count(4)->create();
        Video::factory()->count(2)->create();
        Author::factory()->count(6)->create();

        $response = $this->actingAs($this->superAdmin)
            ->get('/superadmin/dashboard');

        $response->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('AdminDashboard/Index')
                ->has('stats', fn (Assert $stats) => $stats
                    ->where('books', 5)
                    ->where('manuscripts', 3)
                    ->where('audios', 4)
                    ->where('videos', 2)
                    ->where('authors', 6)
                    ->etc()
                )
                ->has('recentActivities')
            );
    }

    #[Test]
    public function it_shares_recent_users_and_accurate_deletions_count_to_admin_dashboard(): void
    {
        // تجهيز أصول محذوفة ناعماً (Soft Deleted)
        $b1 = Book::factory()->create();
        $b2 = Book::factory()->create();
        $b1->delete();
        $b2->delete();

        $a1 = Author::factory()->create();
        $a1->delete();

        $response = $this->actingAs($this->superAdmin)
            ->get('/superadmin/dashboard');

        $response->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('AdminDashboard/Index')
                ->where('stats.deletions', 3)
                ->has('recentUsers', 3) // المستخدمون الثلاثة المنشأون في setUp
            );
    }

    #[Test]
    public function it_shares_live_books_data_to_admin_dashboard(): void
    {
        $book = Book::factory()->create([
            'title' => 'مقدمة ابن خلدون',
            'slug' => 'muqaddimah-ibn-khaldun',
            'author' => 'ابن خلدون',
        ]);

        $response = $this->actingAs($this->superAdmin)
            ->get('/superadmin/dashboard');

        $response->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('AdminDashboard/Index')
                ->has('books.data', 1)
                ->where('books.data.0.title', 'مقدمة ابن خلدون')
                ->where('books.data.0.slug', 'muqaddimah-ibn-khaldun')
                ->where('books.data.0.author', 'ابن خلدون')
                ->where('books.data.0.reader_url', '/books/muqaddimah-ibn-khaldun/reader')
                ->where('books.data.0.studio_url', '/studio/book/muqaddimah-ibn-khaldun')
            );
    }

    #[Test]
    public function it_shares_all_live_entities_and_deletions_to_admin_dashboard(): void
    {
        $manuscript = Manuscript::factory()->create([
            'title' => 'مخطوط صحيح البخاري',
            'slug' => 'sahih-bukhari-ms',
            'work_code' => 'MS-BKH-01',
            'copy_symbol' => 'CP-BKH-01',
        ]);

        $audio = Audio::factory()->create([
            'title' => 'شرح المقدمة الآجرومية',
            'slug' => 'sharh-ajrumiyyah',
            'event_code' => 'AUD-AJR-01',
            'copy_symbol' => 'CP-AJR-01',
        ]);

        $video = Video::factory()->create([
            'title' => 'مجلس علوم الحديث',
            'slug' => 'majlis-hadith',
            'event_code' => 'VID-HDT-01',
            'copy_symbol' => 'CP-HDT-01',
        ]);

        $author = Author::factory()->create([
            'name' => 'الحافظ ابن حجر',
            'slug' => 'ibn-hajar',
        ]);

        $publisher = Publisher::factory()->create([
            'name' => 'دار الرسالة العالمية',
            'slug' => 'dar-al-risalah',
        ]);

        // كيان محذوف ناعماً
        $deletedBook = Book::factory()->create(['title' => 'كتاب محذوف للتجربة']);
        $deletedBook->delete();

        $response = $this->actingAs($this->superAdmin)
            ->get('/superadmin/dashboard');

        $response->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('AdminDashboard/Index')
                ->has('manuscripts.data', 1)
                ->where('manuscripts.data.0.title', 'مخطوط صحيح البخاري')
                ->where('manuscripts.data.0.work_code', 'MS-BKH-01')
                ->where('manuscripts.data.0.copy_symbol', 'CP-BKH-01')
                ->missing('manuscripts.data.0.code')
                ->has('audios.data', 1)
                ->where('audios.data.0.title', 'شرح المقدمة الآجرومية')
                ->where('audios.data.0.event_code', 'AUD-AJR-01')
                ->where('audios.data.0.copy_symbol', 'CP-AJR-01')
                ->missing('audios.data.0.code')
                ->has('videos.data', 1)
                ->where('videos.data.0.title', 'مجلس علوم الحديث')
                ->where('videos.data.0.event_code', 'VID-HDT-01')
                ->where('videos.data.0.copy_symbol', 'CP-HDT-01')
                ->missing('videos.data.0.code')
                ->has('authors.data', 1)
                ->where('authors.data.0.name', 'الحافظ ابن حجر')
                ->has('publishers.data', 1)
                ->where('publishers.data.0.name', 'دار الرسالة العالمية')
                ->has('deletions', 1)
                ->where('deletions.0.title', 'كتاب محذوف للتجربة')
            );
    }

    #[Test]
    public function it_shares_live_categories_tags_versions_and_studio_data(): void
    {
        $category = Category::factory()->create([
            'name' => 'علوم الحديث النبوي',
            'slug' => 'ulum-al-hadith',
        ]);

        $tag = Tag::factory()->create([
            'name' => 'نادر ونفيس',
            'slug' => 'nader-wa-nafees',
        ]);

        $book = Book::factory()->create([
            'title' => 'فتح الباري بشرح صحيح البخاري',
            'slug' => 'fath-al-bari',
        ]);

        $version = Version::factory()->create([
            'versionable_type' => 'book',
            'versionable_id' => $book->id,
            'title' => 'طبعة بولاق الأولى',
            'edition_number' => 1,
        ]);

        $response = $this->actingAs($this->superAdmin)
            ->get('/superadmin/dashboard');

        $response->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('AdminDashboard/Index')
                ->has('categories')
                ->where('categories.0.name', 'علوم الحديث النبوي')
                ->has('tags')
                ->where('tags.0.name', 'نادر ونفيس')
                ->has('versions')
                ->where('versions.0.title', 'طبعة بولاق الأولى')
                ->has('studioBooks')
                ->where('studioBooks.0.title', 'فتح الباري بشرح صحيح البخاري')
                ->has('stats.studio_books')
                ->has('stats.funnel_drafts')
            );
    }

    #[Test]
    public function it_shares_live_collections_series_and_topics_data(): void
    {
        $collection = Collection::factory()->create([
            'name' => 'خزانة التراث الأندلسي',
            'description' => 'مختارات من نوادر المخطوطات والكتب الأندلسية',
            'is_public' => true,
        ]);

        $series = Series::factory()->create([
            'title' => 'سلسلة أعلام الحديث',
            'description' => 'موسوعة تراجم أئمة الرواية والدراية',
        ]);

        $topic = Topic::factory()->create([
            'name' => 'فقه المعاملات المالية المعاصرة',
            'slug' => 'contemporary-financial-fiqh',
        ]);

        $response = $this->actingAs($this->superAdmin)
            ->get('/superadmin/dashboard');

        $response->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('AdminDashboard/Index')
                ->has('collections')
                ->where('collections.0.name', 'خزانة التراث الأندلسي')
                ->has('series')
                ->where('series.0.title', 'سلسلة أعلام الحديث')
                ->has('topics')
                ->where('topics.0.name', 'فقه المعاملات المالية المعاصرة')
                ->where('stats.collections', 1)
                ->where('stats.series', 1)
                ->where('stats.topics', 1)
            );
    }

    #[Test]
    public function it_searches_manuscripts_by_work_code(): void
    {
        $matching = Manuscript::factory()->create([
            'title' => 'مخطوطة رمز المصنف',
            'work_code' => 'WK-SRCH-001',
            'copy_symbol' => 'CP-WK-001',
        ]);

        Manuscript::factory()->create([
            'title' => 'مخطوطة أخرى',
            'work_code' => 'WK-OTHER-002',
            'copy_symbol' => 'CP-WK-002',
        ]);

        $response = $this->actingAs($this->superAdmin)
            ->get('/superadmin/dashboard?search=WK-SRCH-001');

        $response->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('AdminDashboard/Index')
                ->has('manuscripts.data', 1)
                ->where('manuscripts.data.0.id', $matching->id)
                ->where('manuscripts.data.0.work_code', 'WK-SRCH-001')
            );
    }

    #[Test]
    public function it_searches_manuscripts_by_copy_symbol(): void
    {
        $matching = Manuscript::factory()->create([
            'title' => 'مخطوطة رمز النسخة',
            'work_code' => 'WK-CP-001',
            'copy_symbol' => 'CP-SRCH-MS',
        ]);

        Manuscript::factory()->create([
            'title' => 'مخطوطة نسخة أخرى',
            'work_code' => 'WK-CP-002',
            'copy_symbol' => 'CP-OTHER-MS',
        ]);

        $response = $this->actingAs($this->superAdmin)
            ->get('/superadmin/dashboard?search=CP-SRCH-MS');

        $response->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('AdminDashboard/Index')
                ->has('manuscripts.data', 1)
                ->where('manuscripts.data.0.id', $matching->id)
                ->where('manuscripts.data.0.copy_symbol', 'CP-SRCH-MS')
            );
    }

    #[Test]
    public function it_searches_audios_and_videos_by_event_code(): void
    {
        $audio = Audio::factory()->create([
            'title' => 'صوت رمز الحدث',
            'event_code' => 'EV-SRCH-AUD',
            'copy_symbol' => 'CP-EV-AUD',
        ]);

        Audio::factory()->create([
            'title' => 'صوت حدث آخر',
            'event_code' => 'EV-OTHER-AUD',
            'copy_symbol' => 'CP-EV-AUD2',
        ]);

        $video = Video::factory()->create([
            'title' => 'مرئي رمز الحدث',
            'event_code' => 'EV-SRCH-VID',
            'copy_symbol' => 'CP-EV-VID',
        ]);

        Video::factory()->create([
            'title' => 'مرئي حدث آخر',
            'event_code' => 'EV-OTHER-VID',
            'copy_symbol' => 'CP-EV-VID2',
        ]);

        $audioResponse = $this->actingAs($this->superAdmin)
            ->get('/superadmin/dashboard?search=EV-SRCH-AUD');

        $audioResponse->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('AdminDashboard/Index')
                ->has('audios.data', 1)
                ->where('audios.data.0.id', $audio->id)
                ->where('audios.data.0.event_code', 'EV-SRCH-AUD')
                ->has('videos.data', 0)
            );

        $videoResponse = $this->actingAs($this->superAdmin)
            ->get('/superadmin/dashboard?search=EV-SRCH-VID');

        $videoResponse->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('AdminDashboard/Index')
                ->has('videos.data', 1)
                ->where('videos.data.0.id', $video->id)
                ->where('videos.data.0.event_code', 'EV-SRCH-VID')
                ->has('audios.data', 0)
            );
    }

    #[Test]
    public function it_searches_audios_and_videos_by_copy_symbol(): void
    {
        $audio = Audio::factory()->create([
            'title' => 'صوت رمز التسجيل',
            'event_code' => 'EV-CP-AUD',
            'copy_symbol' => 'CP-AUD-SRCH',
        ]);

        Audio::factory()->create([
            'title' => 'صوت تسجيل آخر',
            'event_code' => 'EV-CP-AUD2',
            'copy_symbol' => 'CP-AUD-OTH',
        ]);

        $video = Video::factory()->create([
            'title' => 'مرئي رمز التسجيل',
            'event_code' => 'EV-CP-VID',
            'copy_symbol' => 'CP-VID-SRCH',
        ]);

        Video::factory()->create([
            'title' => 'مرئي تسجيل آخر',
            'event_code' => 'EV-CP-VID2',
            'copy_symbol' => 'CP-VID-OTH',
        ]);

        $audioResponse = $this->actingAs($this->superAdmin)
            ->get('/superadmin/dashboard?search=CP-AUD-SRCH');

        $audioResponse->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('AdminDashboard/Index')
                ->has('audios.data', 1)
                ->where('audios.data.0.id', $audio->id)
                ->where('audios.data.0.copy_symbol', 'CP-AUD-SRCH')
                ->has('videos.data', 0)
            );

        $videoResponse = $this->actingAs($this->superAdmin)
            ->get('/superadmin/dashboard?search=CP-VID-SRCH');

        $videoResponse->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('AdminDashboard/Index')
                ->has('videos.data', 1)
                ->where('videos.data.0.id', $video->id)
                ->where('videos.data.0.copy_symbol', 'CP-VID-SRCH')
                ->has('audios.data', 0)
            );
    }
}

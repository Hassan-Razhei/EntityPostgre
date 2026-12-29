<?php

namespace Tests\Feature\Entities\Common;

use App\Models\Audio;
use App\Models\Manuscript;
use App\Models\Publisher;
use App\Models\User;
use App\Models\Video;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EntityVersioningTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_store_manuscript_with_detailed_metadata()
    {
        $data = [
            'title' => 'Sahih Bukhari - Test Copy',
            'slug' => 'sahih-bukhari-test-'.uniqid(),
            'original_title' => 'Al-Jami Al-Sahih',
            'work_code' => 'BUKHARI_TEST_001',
            'copy_symbol' => 'CP-TEST-001',
            'scribe' => 'Ibn Al-Waraq',
            'script_type' => 'Naskh',
            'inscriptions' => 'Owned by Sultan Qaitbay',
        ];

        $manuscript = Manuscript::create($data);

        $this->assertDatabaseHas('manuscripts', [
            'id' => $manuscript->id,
            'scribe' => 'Ibn Al-Waraq',
            'work_code' => 'BUKHARI_TEST_001',
            'copy_symbol' => 'CP-TEST-001',
        ]);

        $manuscript->delete();
    }

    public function test_can_group_manuscripts_by_work_code()
    {
        $workCode = 'GROUP_'.uniqid();

        // Create 2 manuscripts with same work_code
        $m1 = Manuscript::create(['title' => 'Copy A', 'slug' => 'copy-a-'.uniqid(), 'work_code' => $workCode, 'copy_symbol' => 'CPA'.uniqid()]);
        $m2 = Manuscript::create(['title' => 'Copy B', 'slug' => 'copy-b-'.uniqid(), 'work_code' => $workCode, 'copy_symbol' => 'CPB'.uniqid()]);
        $m3 = Manuscript::create(['title' => 'Copy C', 'slug' => 'copy-c-'.uniqid(), 'work_code' => 'OTHER_CODE', 'copy_symbol' => 'CPC'.uniqid()]);

        // Fetch cousins using the logic we plan to use in Controller
        $siblingsValid = Manuscript::where('work_code', $workCode)->get();

        $this->assertEquals(2, $siblingsValid->count());
        $this->assertTrue($siblingsValid->contains($m1));
        $this->assertTrue($siblingsValid->contains($m2));
        $this->assertFalse($siblingsValid->contains($m3));

        $m1->delete();
        $m2->delete();
        $m3->delete();
    }

    public function test_audio_versioning()
    {
        $eventCode = 'AUDIO_GRP_'.uniqid();
        $a1 = Audio::create(['title' => 'Recitation A', 'slug' => 'rec-a-'.uniqid(), 'event_code' => $eventCode, 'copy_symbol' => 'AUA'.uniqid()]);
        $a2 = Audio::create(['title' => 'Recitation B', 'slug' => 'rec-b-'.uniqid(), 'event_code' => $eventCode, 'copy_symbol' => 'AUB'.uniqid()]);

        $siblings = Audio::where('event_code', $eventCode)->get();
        $this->assertEquals(2, $siblings->count());
        $this->assertTrue($siblings->contains($a1));
        $this->assertTrue($siblings->contains($a2));
    }

    public function test_video_versioning()
    {
        $eventCode = 'VID_GRP_'.uniqid();
        $v1 = Video::create(['title' => 'Lesson 1 HD', 'slug' => 'vid-1-'.uniqid(), 'event_code' => $eventCode, 'copy_symbol' => 'VDA'.uniqid()]);
        $v2 = Video::create(['title' => 'Lesson 1 SD', 'slug' => 'vid-2-'.uniqid(), 'event_code' => $eventCode, 'copy_symbol' => 'VDB'.uniqid()]);

        $siblings = Video::where('event_code', $eventCode)->get();
        $this->assertEquals(2, $siblings->count());
        $this->assertTrue($siblings->contains($v1));
        $this->assertTrue($siblings->contains($v2));
    }

    public function test_controller_passes_siblings_to_view()
    {
        // 1. Create Data
        $workCode = 'CONTROLLER_TEST_'.uniqid();
        $mMain = Manuscript::create(['title' => 'Main Copy', 'slug' => 'main-'.uniqid(), 'work_code' => $workCode, 'copy_symbol' => 'CPM'.uniqid()]);
        $mSibling = Manuscript::create(['title' => 'Sibling Copy', 'slug' => 'sibling-'.uniqid(), 'work_code' => $workCode, 'copy_symbol' => 'CPS'.uniqid()]);

        // 2. act as user
        $user = User::factory()->superAdmin()->create();

        // 3. Make Request to Show Page
        $response = $this->actingAs($user)->get(route('manuscripts.show', $mMain->slug));

        // 4. Assert response contains 'siblings' prop with the sibling
        $response->assertStatus(200);
        $response->assertInertia(fn ($page) => $page
            ->component('Manuscripts/Show')
            ->has('siblings', 1)
            ->where('siblings.0.id', $mSibling->id)
            ->where('siblings.0.title', 'Sibling Copy')
            ->where('siblings.0.work_code', $workCode)
        );
    }

    public function test_manuscripter_sandbox_groups_siblings_by_work_code()
    {
        $workCode = 'SANDBOX_TEST_'.uniqid();
        $main = Manuscript::create(['title' => 'Sandbox Main Copy', 'slug' => 'sandbox-main-'.uniqid(), 'work_code' => $workCode, 'copy_symbol' => 'CPMD'.uniqid()]);
        $sibling = Manuscript::create(['title' => 'Sandbox Sibling Copy', 'slug' => 'sandbox-sibling-'.uniqid(), 'work_code' => $workCode, 'copy_symbol' => 'CPSD'.uniqid()]);

        $user = User::factory()->editor()->create();

        $response = $this->actingAs($user)->get(route('dev.manuscripter', $main->slug));

        $response->assertStatus(200);
        $response->assertInertia(fn ($page) => $page
            ->component('Technologies/Manuscripter/Sandbox', false)
            ->has('manuscript')
            ->has('siblings', 1)
            ->where('siblings.0.id', $sibling->id)
            ->where('siblings.0.work_code', $workCode)
        );
    }

    public function test_audio_show_page_groups_siblings_by_event_code()
    {
        $eventCode = 'AUDIO_CTRL_'.uniqid();
        $mainCopy = 'AUAM'.uniqid();
        $siblingCopy = 'AUAS'.uniqid();
        $audio = Audio::create(['title' => 'Main Audio', 'slug' => 'audio-main-'.uniqid(), 'event_code' => $eventCode, 'copy_symbol' => $mainCopy]);
        $sibling = Audio::create(['title' => 'Sibling Audio', 'slug' => 'audio-sibling-'.uniqid(), 'event_code' => $eventCode, 'copy_symbol' => $siblingCopy]);

        $user = User::factory()->superAdmin()->create();

        $response = $this->actingAs($user)->get(route('audios.show', $audio->slug));

        $response->assertStatus(200);
        $response->assertInertia(fn ($page) => $page
            ->component('Audios/Show')
            ->has('siblings', 1)
            ->where('siblings.0.id', $sibling->id)
            ->where('siblings.0.event_code', $eventCode)
            ->where('siblings.0.copy_symbol', $siblingCopy)
        );
    }

    public function test_video_show_page_groups_siblings_by_event_code()
    {
        $eventCode = 'VIDEO_CTRL_'.uniqid();
        $mainCopy = 'VDAM'.uniqid();
        $siblingCopy = 'VDAS'.uniqid();
        $publisher = Publisher::factory()->create(['name' => 'دار إصدار الفيديو']);

        $video = Video::create(['title' => 'Main Video', 'slug' => 'video-main-'.uniqid(), 'event_code' => $eventCode, 'copy_symbol' => $mainCopy]);
        $sibling = Video::create(['title' => 'Sibling Video', 'slug' => 'video-sibling-'.uniqid(), 'event_code' => $eventCode, 'copy_symbol' => $siblingCopy]);
        $sibling->versions()->create([
            'title' => 'نسخة الفيديو الأصلية',
            'publisher_id' => $publisher->id,
            'file_path' => 'videos/sibling.mp4',
            'format' => 'mp4',
            'file_size_bytes' => 1024,
        ]);

        $user = User::factory()->superAdmin()->create();

        $response = $this->actingAs($user)->get(route('videos.show', $video->slug));

        $response->assertStatus(200);
        $response->assertInertia(fn ($page) => $page
            ->component('Videos/Show')
            ->has('siblings', 1)
            ->where('siblings.0.id', $sibling->id)
            ->where('siblings.0.event_code', $eventCode)
            ->where('siblings.0.copy_symbol', $siblingCopy)
            ->has('siblings.0.versions', 1)
            ->where('siblings.0.versions.0.publisher.name', 'دار إصدار الفيديو')
        );
    }
}

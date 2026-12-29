<?php

namespace Tests\Feature\Entities\Manuscripts;

use App\Models\Manuscript;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Integration Test: Full Manuscript Creation Flow
 * Tests the complete lifecycle from HTTP Request → Validation → Service → Database → Response
 */
class ManuscriptCreationIntegrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_complete_manuscript_creation_with_all_new_fields()
    {
        $user = User::factory()->superAdmin()->create();

        $manuscriptData = [
            'title' => 'Test Manuscript - Complete Flow',
            'original_title' => 'الجامع الصحيح المسند',
            'work_code' => 'INTEGRATION_TEST_'.uniqid(),
            'copy_symbol' => 'CP-'.uniqid(),
            'catalog_number' => 'MS-1234-AB',
            'scribe' => 'محمد بن أحمد الكاتب',
            'copy_date' => '850 هـ',
            'parts' => '3',
            'script_type' => 'نسخ',
            'dimensions' => '25x18 سم',
            'lines_per_page' => 25,
            'inscriptions' => 'تملك: السلطان قايتباي',
            'notes' => 'نسخة نفيسة بخط جميل',
            'manuscript_century' => '9',
            'manuscript_century_label' => '9 هـ',
            'description' => 'نسخة نادرة من المخطوط',
            'author_ids' => [],
            'categories' => [],
            'tags' => [],
        ];

        // Simulate HTTP POST Request
        $response = $this->actingAs($user)->post(route('manuscripts.store'), $manuscriptData);

        // Debug: Check for validation errors
        if ($response->status() === 302 && $response->headers->get('Location') === 'http://127.0.0.1:8000') {
            $session = $response->getSession();
            if ($session && $session->has('errors')) {
                $errors = $session->get('errors');
                dump('Validation failed for fields:', $errors->keys());
                foreach ($errors->keys() as $key) {
                    dump("Field: $key", $errors->get($key));
                }
            }
        }

        // Assert redirect success
        $response->assertRedirect(route('manuscripts.index'));
        $response->assertSessionHas('message');

        // Verify Database Storage
        $this->assertDatabaseHas('manuscripts', [
            'title' => 'Test Manuscript - Complete Flow',
            'original_title' => 'الجامع الصحيح المسند',
            'work_code' => $manuscriptData['work_code'],
            'copy_symbol' => $manuscriptData['copy_symbol'],
            'catalog_number' => 'MS-1234-AB',
            'scribe' => 'محمد بن أحمد الكاتب',
            'copy_date' => '850 هـ',
            'inscriptions' => 'تملك: السلطان قايتباي',
        ]);

        // Retrieve and Verify
        $manuscript = Manuscript::where('work_code', $manuscriptData['work_code'])->first();
        $this->assertNotNull($manuscript);
        $this->assertEquals('نسخ', $manuscript->script_type);
        $this->assertEquals(25, $manuscript->lines_per_page);
    }

    public function test_siblings_are_returned_in_show_response()
    {
        $user = User::factory()->superAdmin()->create();
        $workCode = 'SIBLING_TEST_'.uniqid();

        // Create Main Manuscript
        $main = Manuscript::create([
            'title' => 'Main Copy',
            'slug' => 'main-'.uniqid(),
            'work_code' => $workCode,
            'copy_symbol' => 'CP-M'.uniqid(),
            'scribe' => 'الناسخ الأول',
        ]);

        // Create Sibling
        $sibling = Manuscript::create([
            'title' => 'Sibling Copy',
            'slug' => 'sibling-'.uniqid(),
            'work_code' => $workCode,
            'copy_symbol' => 'CP-S'.uniqid(),
            'scribe' => 'الناسخ الثاني',
        ]);

        // Request Show Page
        $response = $this->actingAs($user)->get(route('manuscripts.show', $main->slug));

        // Verify Response Structure
        $response->assertStatus(200);
        $response->assertInertia(fn ($page) => $page
            ->component('Manuscripts/Show')
            ->has('manuscript')
            ->has('siblings', 1)
            ->where('siblings.0.title', 'Sibling Copy')
            ->where('siblings.0.work_code', $workCode)
        );
    }

    public function test_audio_and_video_event_code_fields_work()
    {
        $user = User::factory()->superAdmin()->create();

        // Test Audio
        $audioData = [
            'title' => 'Test Audio Recording',
            'event_code' => 'AUDIO_TEST_'.uniqid(),
            'copy_symbol' => 'CP-A'.uniqid(),
            'description' => 'Test description',
        ];

        $audioResponse = $this->actingAs($user)->post(route('audios.store'), $audioData);
        $audioResponse->assertRedirect(route('audios.index'));

        $this->assertDatabaseHas('audios', [
            'title' => 'Test Audio Recording',
            'event_code' => $audioData['event_code'],
            'copy_symbol' => $audioData['copy_symbol'],
        ]);

        // Test Video
        $videoData = [
            'title' => 'Test Video Recording',
            'event_code' => 'VIDEO_TEST_'.uniqid(),
            'copy_symbol' => 'CP-V'.uniqid(),
            'description' => 'Test description',
        ];

        $videoResponse = $this->actingAs($user)->post(route('videos.store'), $videoData);
        $videoResponse->assertRedirect(route('videos.index'));

        $this->assertDatabaseHas('videos', [
            'title' => 'Test Video Recording',
            'event_code' => $videoData['event_code'],
            'copy_symbol' => $videoData['copy_symbol'],
        ]);
    }
}

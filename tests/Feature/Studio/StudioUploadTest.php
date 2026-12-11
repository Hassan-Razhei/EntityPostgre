<?php

namespace Tests\Feature\Studio;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class StudioUploadTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
    }

    public function test_studio_staff_can_upload_an_image(): void
    {
        $user = User::factory()->superAdmin()->create();
        $file = UploadedFile::fake()->image('photo.png')->size(100);

        $response = $this->actingAs($user)
            ->withHeader('Accept', 'application/json')
            ->post('/studio/uploads', ['file' => $file]);

        $response->assertOk()
            ->assertJsonStructure(['url', 'path', 'mime', 'size', 'name'])
            ->assertJsonPath('name', 'photo.png');

        $path = $response->json('path');
        Storage::disk('public')->assertExists($path);
    }

    public function test_guests_cannot_upload(): void
    {
        $this->withHeader('Accept', 'application/json')
            ->post('/studio/uploads', [
                'file' => UploadedFile::fake()->image('photo.png'),
            ])
            ->assertStatus(401);
    }

    public function test_non_studio_roles_cannot_upload(): void
    {
        $user = User::factory()->researcher()->create();

        $this->actingAs($user)
            ->withHeader('Accept', 'application/json')
            ->post('/studio/uploads', [
                'file' => UploadedFile::fake()->image('photo.png'),
            ])
            ->assertForbidden();
    }

    public function test_uploads_reject_disallowed_types(): void
    {
        $user = User::factory()->superAdmin()->create();

        $this->actingAs($user)
            ->withHeader('Accept', 'application/json')
            ->post('/studio/uploads', [
                'file' => UploadedFile::fake()->create('payload.exe', 10, 'application/x-msdownload'),
            ])
            ->assertStatus(422);
    }

    public function test_uploads_reject_files_over_ten_megabytes(): void
    {
        $user = User::factory()->superAdmin()->create();

        $this->actingAs($user)
            ->withHeader('Accept', 'application/json')
            ->post('/studio/uploads', [
                'file' => UploadedFile::fake()->image('huge.png')->size(11000),
            ])
            ->assertStatus(422);
    }
}

<?php

namespace Tests\Feature\Security;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class EditorTestRouteTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get('/editor-test')->assertStatus(302);
    }

    public function test_non_studio_roles_are_forbidden(): void
    {
        $user = User::factory()->researcher()->create();

        $this->actingAs($user)->get('/editor-test')->assertForbidden();
    }

    public function test_studio_staff_can_open_the_editor_page_in_testing(): void
    {
        $user = User::factory()->superAdmin()->create();

        // /editor-test is a development-only entrypoint to the working sandbox.
        // Inertia's testing view finder only scans Pages/ by default; the app
        // resolver also scans Technologies/, so assert both the file and the name.
        $this->assertFileExists(resource_path('js/Technologies/Editor/Sandbox.vue'));

        $this->actingAs($user)
            ->get('/editor-test')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Technologies/Editor/Sandbox', false));
    }

    public function test_editor_test_route_is_not_exposed_outside_local_and_testing(): void
    {
        $user = User::factory()->superAdmin()->create();

        // Override the application environment for this request without touching .env.
        $originalEnvironment = $this->app['env'];
        $this->app->detectEnvironment(fn (): string => 'production');

        try {
            $this->actingAs($user)->get('/editor-test')->assertNotFound();
        } finally {
            $this->app->detectEnvironment(fn (): string => $originalEnvironment);
        }
    }
}

<?php

namespace Tests\Feature\Security;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DevRoutesTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_open_the_editor_sandbox(): void
    {
        $this->get('/dev/editor')->assertStatus(302);
    }

    public function test_non_studio_roles_cannot_open_the_editor_sandbox(): void
    {
        $user = User::factory()->researcher()->create();

        $this->actingAs($user)->get('/dev/editor')->assertForbidden();
    }

    public function test_studio_staff_can_open_the_editor_sandbox(): void
    {
        $user = User::factory()->superAdmin()->create();

        $this->actingAs($user)->get('/dev/editor')->assertOk();
    }
}

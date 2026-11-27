<?php

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('ai doctor command reports healthy infrastructure and json mode', function () {
    $this->artisan('ai:doctor', ['--json' => true])
        ->assertExitCode(0);
});

test('ai health endpoint requires auth and reports pgvector and hnsw ready', function () {
    $this->get('/api/ai/health')->assertRedirect('/login');

    $researcher = User::factory()->create(['role' => UserRole::RESEARCHER]);

    $this->actingAs($researcher)
        ->getJson('/api/ai/health')
        ->assertStatus(200)
        ->assertJson([
            'status' => 'ok',
            'pgvector' => true,
            'hnsw_index' => true,
            'tables_ready' => true,
        ]);
});

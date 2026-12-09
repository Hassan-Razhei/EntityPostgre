<?php

namespace Tests\Feature\Studio;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class StudioLockApiTest extends TestCase
{
    use DatabaseTransactions;

    private User $editor;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::now()->startOfSecond());
        $this->editor = User::factory()->editor()->create();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    #[Test]
    public function it_acquires_a_lock_with_token_expiry_and_heartbeat_interval(): void
    {
        $nodeId = Str::uuid()->toString();

        $response = $this->actingAs($this->editor)->postJson('/api/studio/locks', [
            'node_id' => $nodeId,
        ]);

        $response->assertOk()
            ->assertJsonStructure(['lock_token', 'expires_at', 'heartbeat_interval'])
            ->assertJsonPath('heartbeat_interval', 30);

        $this->assertSame(64, strlen($response->json('lock_token')));
        $this->assertSame(
            now()->addSeconds(45)->timestamp,
            Carbon::parse($response->json('expires_at'))->timestamp
        );
        $this->assertDatabaseHas('studio_locks', [
            'node_id' => $nodeId,
            'user_id' => $this->editor->id,
            'lock_token' => $response->json('lock_token'),
        ]);
    }

    #[Test]
    public function it_renews_the_same_token_when_the_same_user_acquires_again(): void
    {
        $nodeId = Str::uuid()->toString();

        $first = $this->actingAs($this->editor)->postJson('/api/studio/locks', [
            'node_id' => $nodeId,
        ])->assertOk();

        Carbon::setTestNow(now()->addSeconds(10));

        $second = $this->actingAs($this->editor)->postJson('/api/studio/locks', [
            'node_id' => $nodeId,
        ])->assertOk();

        $this->assertSame($first->json('lock_token'), $second->json('lock_token'));
        $this->assertSame(
            now()->addSeconds(45)->timestamp,
            Carbon::parse($second->json('expires_at'))->timestamp
        );
    }

    #[Test]
    public function it_rejects_acquisition_by_another_user_with_a_lock_conflict(): void
    {
        $nodeId = Str::uuid()->toString();
        $challenger = User::factory()->editor()->create();

        $this->actingAs($this->editor)->postJson('/api/studio/locks', [
            'node_id' => $nodeId,
        ])->assertOk();

        $response = $this->actingAs($challenger)->postJson('/api/studio/locks', [
            'node_id' => $nodeId,
        ]);

        $response->assertStatus(423)
            ->assertJsonPath('code', 'lock_conflict')
            ->assertJsonPath('locked_by', $this->editor->id)
            ->assertJsonStructure(['message', 'code', 'locked_by', 'expires_at']);

        $this->assertNotNull($response->json('expires_at'));
    }

    #[Test]
    public function it_rejects_a_heartbeat_with_a_wrong_token(): void
    {
        $nodeId = Str::uuid()->toString();

        $this->actingAs($this->editor)->postJson('/api/studio/locks', [
            'node_id' => $nodeId,
        ])->assertOk();

        $this->actingAs($this->editor)
            ->postJson("/api/studio/locks/{$nodeId}/heartbeat", [
                'lock_token' => 'wrong-token-'.Str::random(52),
            ])
            ->assertStatus(423)
            ->assertJsonPath('code', 'lock_conflict');
    }

    #[Test]
    public function it_rejects_a_heartbeat_for_an_expired_lock(): void
    {
        $nodeId = Str::uuid()->toString();

        $lock = $this->actingAs($this->editor)->postJson('/api/studio/locks', [
            'node_id' => $nodeId,
        ])->assertOk();

        Carbon::setTestNow(now()->addSeconds(46));

        $this->actingAs($this->editor)
            ->postJson("/api/studio/locks/{$nodeId}/heartbeat", [
                'lock_token' => $lock->json('lock_token'),
            ])
            ->assertStatus(423)
            ->assertJsonPath('code', 'lock_conflict');
    }

    #[Test]
    public function it_acquires_a_new_token_after_the_previous_lock_expires(): void
    {
        $nodeId = Str::uuid()->toString();
        $challenger = User::factory()->editor()->create();

        $expired = $this->actingAs($this->editor)->postJson('/api/studio/locks', [
            'node_id' => $nodeId,
        ])->assertOk();

        Carbon::setTestNow(now()->addSeconds(46));

        $replacement = $this->actingAs($challenger)->postJson('/api/studio/locks', [
            'node_id' => $nodeId,
        ])->assertOk();

        $this->assertNotSame($expired->json('lock_token'), $replacement->json('lock_token'));
        $this->assertDatabaseHas('studio_locks', [
            'node_id' => $nodeId,
            'user_id' => $challenger->id,
            'lock_token' => $replacement->json('lock_token'),
        ]);
    }

    #[Test]
    public function it_releases_the_lock_and_allows_reacquisition_with_a_new_token(): void
    {
        $nodeId = Str::uuid()->toString();

        $lock = $this->actingAs($this->editor)->postJson('/api/studio/locks', [
            'node_id' => $nodeId,
        ])->assertOk();

        $this->actingAs($this->editor)
            ->deleteJson("/api/studio/locks/{$nodeId}", [
                'lock_token' => $lock->json('lock_token'),
            ])
            ->assertNoContent();

        $this->assertDatabaseMissing('studio_locks', ['node_id' => $nodeId]);

        $reacquired = $this->actingAs($this->editor)->postJson('/api/studio/locks', [
            'node_id' => $nodeId,
        ])->assertOk();

        $this->assertNotSame($lock->json('lock_token'), $reacquired->json('lock_token'));
        $this->assertDatabaseHas('studio_locks', [
            'node_id' => $nodeId,
            'lock_token' => $reacquired->json('lock_token'),
        ]);
    }

    #[Test]
    public function it_rejects_acquire_without_a_valid_node_id(): void
    {
        $this->actingAs($this->editor)
            ->postJson('/api/studio/locks', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('node_id');

        $this->actingAs($this->editor)
            ->postJson('/api/studio/locks', ['node_id' => 'not-a-uuid'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('node_id');
    }

    #[Test]
    public function it_rejects_heartbeat_and_release_without_a_lock_token(): void
    {
        $nodeId = Str::uuid()->toString();

        $this->actingAs($this->editor)
            ->postJson("/api/studio/locks/{$nodeId}/heartbeat", [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('lock_token');

        $this->actingAs($this->editor)
            ->deleteJson("/api/studio/locks/{$nodeId}", [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('lock_token');
    }
}

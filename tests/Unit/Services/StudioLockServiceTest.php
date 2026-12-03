<?php

namespace Tests\Unit\Services;

use App\Exceptions\StudioLockConflictException;
use App\Models\User;
use App\Services\Studio\StudioLockService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class StudioLockServiceTest extends TestCase
{
    use DatabaseTransactions;

    private StudioLockService $service;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::now()->startOfSecond());
        $this->service = new StudioLockService;
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    #[Test]
    public function it_exposes_the_approved_ttl_and_heartbeat_constants(): void
    {
        $this->assertSame(45, StudioLockService::TTL_SECONDS);
        $this->assertSame(30, StudioLockService::HEARTBEAT_SECONDS);
    }

    #[Test]
    public function it_acquires_a_new_lock_with_a_token_expiry_and_heartbeat_interval(): void
    {
        $user = User::factory()->create();
        $nodeId = Str::uuid()->toString();

        $lock = $this->service->acquire($nodeId, $user->id);

        $this->assertSame(64, strlen($lock['lock_token']));
        $this->assertSame(30, $lock['heartbeat_interval']);
        $this->assertSame(now()->addSeconds(45)->timestamp, Carbon::parse($lock['expires_at'])->timestamp);

        $this->assertDatabaseHas('studio_locks', [
            'node_id' => $nodeId,
            'user_id' => $user->id,
            'lock_token' => $lock['lock_token'],
        ]);
    }

    #[Test]
    public function it_extends_the_lock_and_keeps_the_same_token_for_the_same_user(): void
    {
        $user = User::factory()->create();
        $nodeId = Str::uuid()->toString();

        $first = $this->service->acquire($nodeId, $user->id);
        $firstExpiry = Carbon::parse($first['expires_at']);

        Carbon::setTestNow(now()->addSeconds(10));

        $second = $this->service->acquire($nodeId, $user->id);

        $this->assertSame($first['lock_token'], $second['lock_token']);
        $this->assertSame(now()->addSeconds(45)->timestamp, Carbon::parse($second['expires_at'])->timestamp);
        $this->assertGreaterThan($firstExpiry->timestamp, Carbon::parse($second['expires_at'])->timestamp);
        $this->assertSame(1, DB::table('studio_locks')->where('node_id', $nodeId)->count());
    }

    #[Test]
    public function it_rejects_acquisition_by_another_user_while_the_lock_is_active(): void
    {
        $holder = User::factory()->create();
        $challenger = User::factory()->create();
        $nodeId = Str::uuid()->toString();

        $existing = $this->service->acquire($nodeId, $holder->id);

        try {
            $this->service->acquire($nodeId, $challenger->id);
            $this->fail('Expected a conflict while the lock is still active.');
        } catch (StudioLockConflictException $exception) {
            $this->assertSame(423, $exception->getCode());
            $this->assertSame('القفل محجوز لمستخدم آخر', $exception->getMessage());
            $this->assertSame($holder->id, $exception->lockedBy);
            $this->assertNotNull($exception->expiresAt);
            $this->assertSame(
                Carbon::parse($existing['expires_at'])->timestamp,
                Carbon::parse($exception->expiresAt)->timestamp
            );
        }

        $this->assertDatabaseHas('studio_locks', [
            'node_id' => $nodeId,
            'user_id' => $holder->id,
            'lock_token' => $existing['lock_token'],
        ]);
    }

    #[Test]
    public function it_replaces_an_expired_lock_with_a_new_token(): void
    {
        $holder = User::factory()->create();
        $challenger = User::factory()->create();
        $nodeId = Str::uuid()->toString();

        $expired = $this->service->acquire($nodeId, $holder->id);

        Carbon::setTestNow(now()->addSeconds(46));

        $replacement = $this->service->acquire($nodeId, $challenger->id);

        $this->assertNotSame($expired['lock_token'], $replacement['lock_token']);
        $this->assertSame(now()->addSeconds(45)->timestamp, Carbon::parse($replacement['expires_at'])->timestamp);
        $this->assertSame(1, DB::table('studio_locks')->where('node_id', $nodeId)->count());
        $this->assertDatabaseHas('studio_locks', [
            'node_id' => $nodeId,
            'user_id' => $challenger->id,
            'lock_token' => $replacement['lock_token'],
        ]);
    }

    #[Test]
    public function it_heartbeats_a_valid_lock_and_extends_its_expiry(): void
    {
        $user = User::factory()->create();
        $nodeId = Str::uuid()->toString();

        $lock = $this->service->acquire($nodeId, $user->id);

        Carbon::setTestNow(now()->addSeconds(10));

        $renewed = $this->service->heartbeat($nodeId, $user->id, $lock['lock_token']);

        $this->assertSame($lock['lock_token'], $renewed['lock_token']);
        $this->assertSame(30, $renewed['heartbeat_interval']);
        $this->assertSame(now()->addSeconds(45)->timestamp, Carbon::parse($renewed['expires_at'])->timestamp);

        $stored = DB::table('studio_locks')->where('node_id', $nodeId)->first();

        $this->assertNotNull($stored);
        $this->assertSame(now()->addSeconds(45)->timestamp, Carbon::parse($stored->expires_at)->timestamp);
    }

    #[Test]
    public function it_rejects_a_heartbeat_for_an_expired_lock(): void
    {
        $user = User::factory()->create();
        $nodeId = Str::uuid()->toString();

        $lock = $this->service->acquire($nodeId, $user->id);

        Carbon::setTestNow(now()->addSeconds(46));

        $this->expectException(StudioLockConflictException::class);
        $this->expectExceptionCode(423);

        $this->service->heartbeat($nodeId, $user->id, $lock['lock_token']);
    }

    #[Test]
    public function it_rejects_a_heartbeat_with_a_wrong_token(): void
    {
        $user = User::factory()->create();
        $nodeId = Str::uuid()->toString();

        $this->service->acquire($nodeId, $user->id);

        $this->expectException(StudioLockConflictException::class);
        $this->expectExceptionCode(423);

        $this->service->heartbeat($nodeId, $user->id, 'wrong-token-'.Str::random(52));
    }

    #[Test]
    public function it_rejects_a_heartbeat_from_a_different_user(): void
    {
        $holder = User::factory()->create();
        $intruder = User::factory()->create();
        $nodeId = Str::uuid()->toString();

        $lock = $this->service->acquire($nodeId, $holder->id);

        $this->expectException(StudioLockConflictException::class);
        $this->expectExceptionCode(423);

        $this->service->heartbeat($nodeId, $intruder->id, $lock['lock_token']);
    }

    #[Test]
    public function it_releases_the_lock_for_the_matching_holder(): void
    {
        $user = User::factory()->create();
        $nodeId = Str::uuid()->toString();

        $lock = $this->service->acquire($nodeId, $user->id);

        $released = $this->service->release($nodeId, $user->id, $lock['lock_token']);

        $this->assertTrue($released);
        $this->assertDatabaseMissing('studio_locks', ['node_id' => $nodeId]);
    }

    #[Test]
    public function it_rejects_release_with_a_wrong_token_and_keeps_the_lock(): void
    {
        $user = User::factory()->create();
        $nodeId = Str::uuid()->toString();

        $lock = $this->service->acquire($nodeId, $user->id);

        try {
            $this->service->release($nodeId, $user->id, 'wrong-token-'.Str::random(52));
            $this->fail('Expected a conflict for a wrong release token.');
        } catch (StudioLockConflictException $exception) {
            $this->assertSame(423, $exception->getCode());
        }

        $this->assertDatabaseHas('studio_locks', [
            'node_id' => $nodeId,
            'lock_token' => $lock['lock_token'],
        ]);
    }

    #[Test]
    public function it_rejects_release_from_a_different_user_and_keeps_the_lock(): void
    {
        $holder = User::factory()->create();
        $intruder = User::factory()->create();
        $nodeId = Str::uuid()->toString();

        $lock = $this->service->acquire($nodeId, $holder->id);

        try {
            $this->service->release($nodeId, $intruder->id, $lock['lock_token']);
            $this->fail('Expected a conflict for a different releasing user.');
        } catch (StudioLockConflictException $exception) {
            $this->assertSame(423, $exception->getCode());
        }

        $this->assertDatabaseHas('studio_locks', [
            'node_id' => $nodeId,
            'lock_token' => $lock['lock_token'],
        ]);
    }

    #[Test]
    public function it_asserts_held_for_an_active_matching_lock(): void
    {
        $user = User::factory()->create();
        $nodeId = Str::uuid()->toString();

        $lock = $this->service->acquire($nodeId, $user->id);

        $this->service->assertHeld($nodeId, $user->id, $lock['lock_token']);

        $this->addToAssertionCount(1);
        $this->assertDatabaseHas('studio_locks', [
            'node_id' => $nodeId,
            'lock_token' => $lock['lock_token'],
        ]);
    }

    #[Test]
    public function it_rejects_assert_held_for_an_expired_lock(): void
    {
        $user = User::factory()->create();
        $nodeId = Str::uuid()->toString();

        $lock = $this->service->acquire($nodeId, $user->id);

        Carbon::setTestNow(now()->addSeconds(46));

        $this->expectException(StudioLockConflictException::class);
        $this->expectExceptionCode(423);

        $this->service->assertHeld($nodeId, $user->id, $lock['lock_token']);
    }

    #[Test]
    public function it_rejects_assert_held_with_a_wrong_token(): void
    {
        $user = User::factory()->create();
        $nodeId = Str::uuid()->toString();

        $this->service->acquire($nodeId, $user->id);

        $this->expectException(StudioLockConflictException::class);
        $this->expectExceptionCode(423);

        $this->service->assertHeld($nodeId, $user->id, 'wrong-token-'.Str::random(52));
    }

    #[Test]
    public function it_cleans_up_expired_and_orphaned_locks_and_returns_the_count(): void
    {
        DB::table('studio_locks')->delete();

        $activeUser = User::factory()->create();
        $expiredUser = User::factory()->create();

        $activeNodeId = Str::uuid()->toString();
        $expiredNodeId = Str::uuid()->toString();
        $orphanNodeId = Str::uuid()->toString();

        $this->service->acquire($activeNodeId, $activeUser->id);
        $this->service->acquire($expiredNodeId, $expiredUser->id);

        DB::table('studio_locks')
            ->where('node_id', $expiredNodeId)
            ->update(['expires_at' => now()->subMinute()]);

        DB::table('studio_locks')->insert([
            'node_id' => $orphanNodeId,
            'user_id' => Str::uuid()->toString(),
            'lock_token' => Str::random(64),
            'locked_at' => now(),
            'expires_at' => now()->addMinute(),
        ]);

        $deleted = $this->service->cleanup();

        $this->assertSame(2, $deleted);
        $this->assertDatabaseHas('studio_locks', ['node_id' => $activeNodeId]);
        $this->assertDatabaseMissing('studio_locks', ['node_id' => $expiredNodeId]);
        $this->assertDatabaseMissing('studio_locks', ['node_id' => $orphanNodeId]);
    }
}

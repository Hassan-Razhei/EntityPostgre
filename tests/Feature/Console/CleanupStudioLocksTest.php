<?php

namespace Tests\Feature\Console;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class CleanupStudioLocksTest extends TestCase
{
    use DatabaseTransactions;

    #[Test]
    public function it_deletes_expired_and_orphaned_locks_and_keeps_active_locks(): void
    {
        DB::table('studio_locks')->delete();

        $activeUser = User::factory()->create();
        $expiredUser = User::factory()->create();

        $activeNodeId = (string) Str::uuid();
        $expiredNodeId = (string) Str::uuid();
        $orphanNodeId = (string) Str::uuid();

        DB::table('studio_locks')->insert([
            [
                'node_id' => $activeNodeId,
                'user_id' => $activeUser->id,
                'lock_token' => Str::random(64),
                'locked_at' => DB::raw('NOW()'),
                'expires_at' => DB::raw("NOW() + INTERVAL '5 minutes'"),
            ],
            [
                'node_id' => $expiredNodeId,
                'user_id' => $expiredUser->id,
                'lock_token' => Str::random(64),
                'locked_at' => DB::raw("NOW() - INTERVAL '10 minutes'"),
                'expires_at' => DB::raw("NOW() - INTERVAL '5 minutes'"),
            ],
            [
                'node_id' => $orphanNodeId,
                'user_id' => (string) Str::uuid(),
                'lock_token' => Str::random(64),
                'locked_at' => DB::raw('NOW()'),
                'expires_at' => DB::raw("NOW() + INTERVAL '5 minutes'"),
            ],
        ]);

        $this->artisan('studio:cleanup-locks')
            ->expectsOutputToContain('أقفال العقد المحذوفة: 2')
            ->assertSuccessful();

        $this->assertDatabaseHas('studio_locks', ['node_id' => $activeNodeId]);
        $this->assertDatabaseMissing('studio_locks', ['node_id' => $expiredNodeId]);
        $this->assertDatabaseMissing('studio_locks', ['node_id' => $orphanNodeId]);
        $this->assertDatabaseCount('studio_locks', 1);
    }

    #[Test]
    public function it_deletes_expired_and_orphaned_document_locks_and_keeps_active_locks(): void
    {
        DB::table('document_locks')->delete();

        $activeUser = User::factory()->create();
        $expiredUser = User::factory()->create();
        $activeBookId = (string) Str::uuid();
        $expiredBookId = (string) Str::uuid();
        $orphanBookId = (string) Str::uuid();

        DB::table('document_locks')->insert([
            [
                'entity_type' => 'book',
                'entity_id' => $activeBookId,
                'user_id' => $activeUser->id,
                'lock_token' => Str::random(64),
                'locked_at' => DB::raw('NOW()'),
                'expires_at' => DB::raw("NOW() + INTERVAL '5 minutes'"),
                'created_at' => DB::raw('NOW()'),
                'updated_at' => DB::raw('NOW()'),
            ],
            [
                'entity_type' => 'book',
                'entity_id' => $expiredBookId,
                'user_id' => $expiredUser->id,
                'lock_token' => Str::random(64),
                'locked_at' => DB::raw("NOW() - INTERVAL '10 minutes'"),
                'expires_at' => DB::raw("NOW() - INTERVAL '5 minutes'"),
                'created_at' => DB::raw("NOW() - INTERVAL '10 minutes'"),
                'updated_at' => DB::raw("NOW() - INTERVAL '10 minutes'"),
            ],
            [
                'entity_type' => 'manuscript',
                'entity_id' => $orphanBookId,
                'user_id' => (string) Str::uuid(),
                'lock_token' => Str::random(64),
                'locked_at' => DB::raw('NOW()'),
                'expires_at' => DB::raw("NOW() + INTERVAL '5 minutes'"),
                'created_at' => DB::raw('NOW()'),
                'updated_at' => DB::raw('NOW()'),
            ],
        ]);

        $this->artisan('studio:cleanup-locks')
            ->expectsOutputToContain('أقفال المستندات المحذوفة: 2')
            ->assertSuccessful();

        $this->assertDatabaseHas('document_locks', ['entity_id' => $activeBookId]);
        $this->assertDatabaseMissing('document_locks', ['entity_id' => $expiredBookId]);
        $this->assertDatabaseMissing('document_locks', ['entity_id' => $orphanBookId]);
        $this->assertDatabaseCount('document_locks', 1);
    }
}

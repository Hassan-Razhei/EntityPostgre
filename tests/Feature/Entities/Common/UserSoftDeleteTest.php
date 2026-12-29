<?php

namespace Tests\Feature\Entities\Common;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class UserSoftDeleteTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function deleting_a_user_soft_deletes_it_and_excludes_it_from_default_queries(): void
    {
        $user = User::factory()->create();

        $user->delete();

        $this->assertSoftDeleted('users', ['id' => $user->id]);
        $this->assertNull(User::find($user->id));
        $this->assertNotNull(User::withTrashed()->find($user->id));
    }

    #[Test]
    public function trashed_user_can_be_restored(): void
    {
        $user = User::factory()->create();

        $user->delete();
        $user->restore();

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'deleted_at' => null,
        ]);
        $this->assertNotNull(User::find($user->id));
    }
}

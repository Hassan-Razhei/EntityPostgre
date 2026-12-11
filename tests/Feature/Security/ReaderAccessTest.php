<?php

namespace Tests\Feature\Security;

use App\Models\Book;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReaderAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_public_entity_is_readable_by_guests(): void
    {
        Book::factory()->published()->create([
            'slug' => 'p0-public-book',
            'title' => 'Public Book',
        ]);

        $this->get('/reader/book/p0-public-book')->assertOk();
    }

    public function test_restricted_entity_returns_404_for_guests(): void
    {
        Book::factory()->published()->restricted()->create([
            'slug' => 'p0-restricted-book',
            'title' => 'Restricted Book',
        ]);

        $this->get('/reader/book/p0-restricted-book')->assertNotFound();
    }

    public function test_restricted_entity_stays_readable_for_verified_researchers(): void
    {
        Book::factory()->published()->restricted()->create([
            'slug' => 'p0-allowed-book',
            'title' => 'Allowed Book',
        ]);

        $user = User::factory()->verifiedResearcher()->create();

        $this->actingAs($user)
            ->get('/reader/book/p0-allowed-book')
            ->assertOk();
    }
}

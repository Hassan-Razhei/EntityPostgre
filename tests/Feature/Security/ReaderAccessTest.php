<?php

namespace Tests\Feature\Security;

use App\Models\Book;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class RestrictedBookPolicy
{
    public function view($user, $model): bool
    {
        return false;
    }
}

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
        Book::factory()->published()->create([
            'slug' => 'p0-restricted-book',
            'title' => 'Restricted Book',
        ]);

        Gate::policy(Book::class, RestrictedBookPolicy::class);

        $this->assertTrue(Gate::denies('view', Book::first()));

        $this->get('/reader/book/p0-restricted-book')->assertNotFound();
    }

    public function test_restricted_entity_stays_readable_when_policy_allows(): void
    {
        Book::factory()->published()->create([
            'slug' => 'p0-allowed-book',
            'title' => 'Allowed Book',
        ]);

        Gate::define('view', fn () => true);

        $this->get('/reader/book/p0-allowed-book')->assertOk();
    }
}

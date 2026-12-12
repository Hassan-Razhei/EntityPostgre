<?php

namespace Tests;

use App\Models\User;
use App\Services\Studio\DocumentLockService;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    /**
     * Acquire a full-view document lock for a test request.
     */
    protected function acquireDocumentLock(string $entityType, string $entityId, User $user): string
    {
        return app(DocumentLockService::class)->acquire($entityType, $entityId, (string) $user->id)['lock_token'];
    }
}

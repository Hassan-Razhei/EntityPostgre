<?php

namespace Tests\Unit\Traits;

use App\Models\Entity;
use App\Traits\HasCommonScopes;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class HasCommonScopesTest extends TestCase
{
    #[Test]
    public function trait_exists()
    {
        $this->assertTrue(trait_exists(HasCommonScopes::class));
    }

    #[Test]
    public function trait_adds_scopes_methods()
    {
        // تحقق من وجود methods
        $this->assertTrue(method_exists(Entity::class, 'scopeActive'));
        $this->assertTrue(method_exists(Entity::class, 'scopeRecent'));
        $this->assertTrue(method_exists(Entity::class, 'scopePopular'));
    }
}

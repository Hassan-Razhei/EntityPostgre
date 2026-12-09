<?php

declare(strict_types=1);

namespace App\Ai\Concerns;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Lets the package controller inject request-scoped context into host agents
 * after they are resolved from the container.
 */
trait AcceptsAiContext
{
    public function withActor(?object $actor): static
    {
        if ($actor instanceof User) {
            $this->actor = $actor;
        }

        return $this;
    }

    public function withEntity(?object $entity): static
    {
        if ($entity instanceof Model) {
            $this->entity = $entity;
        }

        return $this;
    }

    public function requiringStudio(bool $requires = true): static
    {
        if (property_exists($this, 'requiresStudio')) {
            $this->requiresStudio = $requires;
        }

        return $this;
    }

    public function requiringCuration(bool $requires = true): static
    {
        if (property_exists($this, 'requiresCuration')) {
            $this->requiresCuration = $requires;
        }

        return $this;
    }
}

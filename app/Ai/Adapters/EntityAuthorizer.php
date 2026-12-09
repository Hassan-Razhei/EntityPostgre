<?php

declare(strict_types=1);

namespace App\Ai\Adapters;

use App\Models\User;
use App\Services\AiAccessService;
use EntityAi\Contracts\AiUsageRecorder;
use EntityAi\Contracts\AuthorizesAi;
use Illuminate\Database\Eloquent\Model;

/**
 * Bridges EntityPostgre roles/gates/policies to the package authorization
 * boundary. The package never imports these host classes itself.
 */
class EntityAuthorizer implements AuthorizesAi
{
    public function __construct(
        protected AiAccessService $access,
        protected AiUsageRecorder $usage,
    ) {}

    public function canChat(?object $actor): bool
    {
        return $actor === null
            || ($actor instanceof User && $this->access->isActiveActor($actor));
    }

    public function canUseStudio(?object $actor): bool
    {
        return $actor instanceof User
            && $this->access->isActiveActor($actor)
            && $actor->canAccessStudio();
    }

    public function canCurate(?object $actor): bool
    {
        return $actor instanceof User
            && $this->access->isActiveActor($actor)
            && $actor->canCurateMetadata();
    }

    public function canViewEntity(?object $actor, object $entity): bool
    {
        if (! $entity instanceof Model || ! $this->canChat($actor)) {
            return false;
        }

        return $this->access->canViewEntity($actor instanceof User ? $actor : null, $entity);
    }

    public function canEditEntity(?object $actor, object $entity): bool
    {
        if (! $entity instanceof Model || ! $actor instanceof User) {
            return false;
        }

        return $this->access->canEditEntity($actor, $entity);
    }

    public function canPublishEntity(?object $actor, object $entity): bool
    {
        if (! $entity instanceof Model || ! $actor instanceof User) {
            return false;
        }

        return $this->access->canPublishEntity($actor, $entity);
    }

    public function isWithinBudget(?object $actor): bool
    {
        if (! $actor instanceof User) {
            return true;
        }

        if (! (bool) config('ai.budgets.enforce_daily_limits', true)) {
            return true;
        }

        $limit = $this->dailyTokenLimit($actor);

        if ($limit <= 0) {
            return true;
        }

        return $this->usage->tokensOn($actor, now()->toDateString()) < $limit;
    }

    public function canViewMetrics(?object $actor): bool
    {
        return $actor instanceof User && $actor->canViewAuditLogs();
    }

    public function dailyTokenLimit(?object $actor): int
    {
        if (! $actor instanceof User || $actor->role === null) {
            return 0;
        }

        $limits = (array) config('ai.budgets.daily_tokens_by_role', []);

        return (int) ($limits[$actor->role->value] ?? config('entity-ai.cost.default_daily_tokens', 50000));
    }

    public function scopeVisibleEntities(?object $actor, iterable $entities): iterable
    {
        foreach ($entities as $entity) {
            if (is_object($entity) && $this->canViewEntity($actor, $entity)) {
                yield $entity;
            }
        }
    }
}

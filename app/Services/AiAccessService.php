<?php

namespace App\Services;

use App\Models\Audio;
use App\Models\Book;
use App\Models\ContentNode;
use App\Models\Manuscript;
use App\Models\User;
use App\Models\Video;
use App\Services\Ai\AiCostService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;

class AiAccessService
{
    public function isActiveActor(?User $user): bool
    {
        return $user === null || (bool) $user->is_active;
    }

    public function canViewUnpublished(?User $user): bool
    {
        if ($user === null || ! $user->is_active) {
            return false;
        }

        return $user->canViewRestricted()
            || $user->canAccessStudio()
            || $user->canCurateMetadata();
    }

    public function canViewEntity(?User $user, Model $entity): bool
    {
        if (! $this->isActiveActor($user)) {
            return false;
        }

        if ($user !== null) {
            if (! Gate::forUser($user)->allows('view', $entity)) {
                return false;
            }
        } elseif (! empty($entity->getAttribute('is_restricted'))) {
            return false;
        }

        $status = $entity->getAttribute('status');

        if ($status !== null && $status !== 'published' && ! $this->canViewUnpublished($user)) {
            return false;
        }

        return true;
    }

    public function canViewNode(?User $user, ContentNode $node): bool
    {
        if (! $this->isActiveActor($user)) {
            return false;
        }

        /** @var Model|null $entity */
        $entity = $node->entity;

        if (! $entity instanceof Model) {
            return false;
        }

        return $this->canViewEntity($user, $entity);
    }

    public function canEditEntity(?User $user, Model $entity): bool
    {
        if ($user === null || ! $user->is_active) {
            return false;
        }

        return Gate::forUser($user)->allows('update', $entity);
    }

    public function canPublishEntity(?User $user, Model $entity): bool
    {
        if ($user === null || ! $user->is_active) {
            return false;
        }

        return Gate::forUser($user)->allows('publish', $entity);
    }

    public function requiresApprovalForNode(ContentNode $node): bool
    {
        return (bool) $node->getAttribute('is_manually_edited');
    }

    public function scopeVisibleEntities(Builder $query, ?User $user): Builder
    {
        if (! $this->isActiveActor($user)) {
            $query->whereRaw('1 = 0');

            return $query;
        }

        $model = $query->getModel();
        $table = $model->getTable();
        $connection = $model->getConnectionName();
        $schema = Schema::connection($connection);

        if (! $this->canViewUnpublished($user)) {
            if ($schema->hasColumn($table, 'status')) {
                $query->where("{$table}.status", 'published');
            }
        }

        if ($user === null || (! $user->canViewRestricted() && ! $user->canAccessStudio())) {
            if ($schema->hasColumn($table, 'is_restricted')) {
                $query->where(function (Builder $q) use ($table) {
                    $q->where("{$table}.is_restricted", false)
                        ->orWhereNull("{$table}.is_restricted");
                });
            }
        }

        return $query;
    }

    public function scopeVisibleNodes(Builder $query, ?User $user): Builder
    {
        if (! $this->isActiveActor($user)) {
            $query->whereRaw('1 = 0');

            return $query;
        }

        $query->whereHasMorph(
            'entity',
            [Book::class, Manuscript::class, Audio::class, Video::class],
            fn (Builder $entityQuery) => $this->scopeVisibleEntities($entityQuery, $user)
        );

        return $query;
    }

    /**
     * @throws AuthorizationException
     */
    public function assertAuthorizedForAgent(
        ?User $user,
        ?Model $entity = null,
        bool $requiresStudio = false,
        bool $requiresCuration = false,
    ): void {
        if ($user !== null && ! $user->is_active) {
            throw new AuthorizationException('تم تجميد هذا الحساب ولا يُسمح له باستخدام المساعد الذكي.');
        }

        if ($requiresStudio && ($user === null || ! $user->canAccessStudio())) {
            throw new AuthorizationException('لا تملك صلاحية استخدام وضع المساعد في الاستوديو.');
        }

        if ($requiresCuration && ($user === null || ! $user->canCurateMetadata())) {
            throw new AuthorizationException('لا تملك صلاحية فهرسة البيانات الوصفية.');
        }

        if ($user !== null && ! app(AiCostService::class)->isWithinDailyBudget($user)) {
            throw new AuthorizationException('تجاوزت الحد اليومي المسموح لاستهلاك المساعد الذكي.');
        }

        if ($entity !== null && ! $this->canViewEntity($user, $entity)) {
            throw new AuthorizationException('لا تملك صلاحية الوصول إلى هذه المادة الأرشيفية.');
        }
    }
}

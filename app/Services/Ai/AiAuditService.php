<?php

namespace App\Services\Ai;

use App\Models\Activity;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class AiAuditService
{
    public function logToolExecution(
        User $user,
        Model $entity,
        string $activityType,
        string $description,
        array $changes = [],
    ): Activity {
        /** @var Activity $activity */
        $activity = Activity::query()->create([
            'activity_type' => $activityType,
            'description' => $description,
            'user_id' => $user->id,
            'entity_type' => $entity->getMorphClass(),
            'entity_id' => $entity->getKey(),
            'changes' => $changes,
        ]);

        return $activity;
    }

    public function logApprovalDecision(
        User $user,
        string $conversationId,
        array $decisions,
        ?Model $entity = null,
    ): Activity {
        $target = $entity ?? $user;

        /** @var Activity $activity */
        $activity = Activity::query()->create([
            'activity_type' => 'ai_approval_decision',
            'description' => 'قرار بشري بشأن إجراءات الوكيل في المحادثة: ' . $conversationId,
            'user_id' => $user->id,
            'entity_type' => $target->getMorphClass(),
            'entity_id' => $target->getKey(),
            'changes' => [
                'conversation_id' => $conversationId,
                'decisions' => $decisions,
            ],
        ]);

        return $activity;
    }
}

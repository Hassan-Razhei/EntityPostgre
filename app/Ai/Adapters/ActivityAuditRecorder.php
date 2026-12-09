<?php

declare(strict_types=1);

namespace App\Ai\Adapters;

use App\Models\Activity;
use App\Models\User;
use App\Services\Ai\AiAuditService;
use EntityAi\Contracts\AiAuditRecorder;
use Illuminate\Database\Eloquent\Model;

/**
 * Maps package audit events to EntityPostgre's Activity stream. Tool writes
 * keep using the legacy AiAuditService so existing assertions remain valid.
 */
class ActivityAuditRecorder implements AiAuditRecorder
{
    public function __construct(protected AiAuditService $audit) {}

    public function recordToolExecution(
        string $tool,
        ?object $actor,
        array $arguments = [],
        array $result = [],
        ?string $conversationId = null,
    ): void {
        $entity = $this->entityFrom($arguments, $result);

        if ($actor instanceof User && $entity instanceof Model) {
            $this->audit->logToolExecution(
                $actor,
                $entity,
                'ai_tool_execution',
                "AI tool executed: {$tool}",
                [
                    'tool' => $tool,
                    'arguments' => $arguments,
                    'result' => $result,
                    'conversation_id' => $conversationId,
                ],
            );

            return;
        }

        $this->writeActivity(
            'ai_tool_execution',
            "AI tool executed: {$tool}",
            $actor,
            $entity ?? ($actor instanceof Model ? $actor : null),
            [
                'tool' => $tool,
                'arguments' => $arguments,
                'result' => $result,
                'conversation_id' => $conversationId,
            ],
        );
    }

    public function recordApprovalDecision(
        string $tool,
        string $decision,
        ?object $actor = null,
        array $context = [],
    ): void {
        $decisions = [
            $tool => [
                'approved' => $decision === 'approve',
                'reason' => $context['result'] ?? null,
            ],
        ];

        if ($actor instanceof User && isset($context['conversation_id'])) {
            $entity = $this->entityFrom($context);

            $this->audit->logApprovalDecision(
                $actor,
                (string) $context['conversation_id'],
                $decisions,
                $entity,
            );

            return;
        }

        $this->writeActivity(
            'ai_approval_decision',
            "AI approval decision for {$tool}: {$decision}",
            $actor,
            $this->entityFrom($context) ?? ($actor instanceof Model ? $actor : null),
            $decisions + $context,
        );
    }

    public function recordEntityMutation(string $action, object $entity, array $context = [], ?object $actor = null): void
    {
        $this->writeActivity(
            'ai_entity_mutation',
            "AI entity mutation: {$action}",
            $actor,
            $entity,
            ['action' => $action] + $context,
        );
    }

    /** @param  array<string, mixed>  $payload */
    protected function entityFrom(array ...$payload): ?Model
    {
        foreach ($payload as $values) {
            $entity = $values['entity'] ?? null;

            if ($entity instanceof Model) {
                return $entity;
            }
        }

        return null;
    }

    /** @param  array<string, mixed>  $changes */
    protected function writeActivity(
        string $activityType,
        string $description,
        ?object $actor,
        ?object $entity,
        array $changes,
    ): void {
        $target = $entity instanceof Model ? $entity : ($actor instanceof Model ? $actor : null);

        if ($target === null) {
            return;
        }

        Activity::query()->create([
            'activity_type' => $activityType,
            'description' => $description,
            'user_id' => $actor instanceof User ? $actor->getKey() : null,
            'entity_type' => $target->getMorphClass(),
            'entity_id' => $target->getKey(),
            'changes' => $changes,
        ]);
    }
}

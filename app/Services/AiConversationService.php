<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class AiConversationService
{
    protected function conversationsTable(): string
    {
        return config('ai.conversations.tables.conversations', 'agent_conversations');
    }

    protected function messagesTable(): string
    {
        return config('ai.conversations.tables.messages', 'agent_conversation_messages');
    }

    public function attachEntityContext(
        string $conversationId,
        User $user,
        ?Model $entity = null,
        ?string $nodeSlug = null
    ): bool {
        if ($entity === null && $nodeSlug === null) {
            return false;
        }

        $updated = DB::table($this->conversationsTable())
            ->where('id', $conversationId)
            ->where('participant_type', $user->getMorphClass())
            ->where('participant_id', $user->getKey())
            ->update([
                'entity_type' => $entity?->getMorphClass(),
                'entity_id' => $entity?->getKey(),
                'node_slug' => $nodeSlug,
                'updated_at' => now(),
            ]);

        return $updated > 0;
    }

    public function findOwnedConversation(User $user, string $conversationId): ?object
    {
        return DB::table($this->conversationsTable())
            ->where('id', $conversationId)
            ->where('participant_type', $user->getMorphClass())
            ->where('participant_id', $user->getKey())
            ->first();
    }

    public function listForUser(User $user, ?Model $entity = null, int $limit = 20): Collection
    {
        return DB::table($this->conversationsTable())
            ->where('participant_type', $user->getMorphClass())
            ->where('participant_id', $user->getKey())
            ->when($entity !== null, function ($query) use ($entity) {
                $query->where('entity_type', $entity->getMorphClass())
                    ->where('entity_id', $entity->getKey());
            })
            ->orderByDesc('updated_at')
            ->limit($limit)
            ->get();
    }

    public function messagesForUser(User $user, string $conversationId): ?Collection
    {
        $conversation = $this->findOwnedConversation($user, $conversationId);

        if ($conversation === null) {
            return null;
        }

        return DB::table($this->messagesTable())
            ->where('conversation_id', $conversationId)
            ->orderBy('id')
            ->get();
    }
}

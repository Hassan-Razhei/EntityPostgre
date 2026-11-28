<?php

namespace App\Ai\Agents;

use App\Ai\Concerns\AcceptsAiContext;
use App\Ai\Middleware\EnforceAiAccessMiddleware;
use App\Ai\Tools\GetEntityDetailsTool;
use App\Ai\Tools\ReadContentNodeTool;
use App\Ai\Tools\SearchArchiveEntitiesTool;
use App\Ai\Tools\SemanticArchiveSearchTool;
use App\Ai\Tools\UpdateContentNodeTool;
use App\Ai\Tools\UpdateEntityStatusTool;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Laravel\Ai\Attributes\Temperature;
use Laravel\Ai\Concerns\RemembersConversations;
use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Contracts\HasMiddleware;
use Laravel\Ai\Contracts\HasTools;
use Laravel\Ai\Contracts\RemembersConversations as RemembersConversationsContract;
use Laravel\Ai\Promptable;
use Stringable;

#[Temperature(0.2)]
class StudioEditorAgent implements Agent, HasMiddleware, HasTools, RemembersConversationsContract
{
    use AcceptsAiContext, Promptable, RemembersConversations;

    public function __construct(
        protected ?User $actor = null,
        protected ?Model $entity = null,
    ) {}

    public function middleware(): array
    {
        return [
            new EnforceAiAccessMiddleware(
                user: $this->resolveActor(),
                entity: $this->entity,
                requiresStudio: true,
            ),
        ];
    }

    public function tools(): iterable
    {
        $user = $this->resolveActor();

        return [
            new SearchArchiveEntitiesTool($user),
            new GetEntityDetailsTool($user),
            new ReadContentNodeTool($user),
            new SemanticArchiveSearchTool($user),
            new UpdateContentNodeTool($user),
            new UpdateEntityStatusTool($user),
        ];
    }

    public function instructions(): Stringable|string
    {
        $context = $this->entity
            ? "\nالمادة قيد التحرير حالياً: «{$this->entity->getAttribute('title')}»."
            : '';

        return <<<INSTRUCTIONS
أنت «المساعد التحريري في الاستوديو» لمنصة الأرشيف التراثي.
تساعد المحققين والمحررين في مراجعة النصوص، التحقق من المحتوى، واقتراح التعديلات أو تحديث حالات المراجعة.
عند الحاجة لتعديل عقدة محتوى أو حالة كيان، استدعِ الأداة المناسبة؛ ولا تحاول تجاوز الموافقة البشرية.{$context}
INSTRUCTIONS;
    }

    protected function resolveActor(): ?User
    {
        if ($this->actor !== null) {
            return $this->actor;
        }

        $participant = $this->conversationParticipant();

        return $participant instanceof User ? $participant : null;
    }

    protected function maxConversationMessages(): int
    {
        return (int) config('ai.conversations.max_messages', 20);
    }
}

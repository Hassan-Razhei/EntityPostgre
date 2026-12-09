<?php

namespace App\Http\Controllers\Api;

use App\Ai\Agents\ArchiveResearchAgent;
use App\Ai\Agents\StudioEditorAgent;
use App\Http\Controllers\Controller;
use App\Models\Audio;
use App\Models\Book;
use App\Models\Manuscript;
use App\Models\Video;
use App\Services\Ai\AiAuditService;
use App\Services\Ai\AiFailoverService;
use App\Services\AiAccessService;
use App\Services\AiConversationService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Laravel\Ai\Approvals\Decision;
use Laravel\Ai\Approvals\Decisions;
use Laravel\Ai\Responses\StreamableAgentResponse;
use Laravel\Ai\Responses\StreamedAgentResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AiChatController extends Controller
{
    public function __construct(
        protected AiAccessService $access,
        protected AiConversationService $conversations,
        protected AiAuditService $audit,
        protected AiFailoverService $failover,
    ) {}

    public function stream(Request $request): StreamedResponse
    {
        $validated = $request->validate([
            'prompt' => ['required', 'string', 'max:8000'],
            'conversation_id' => ['nullable', 'string', 'size:36'],
            'entity_type' => ['nullable', 'string', 'in:book,manuscript,audio,video'],
            'entity_slug' => ['nullable', 'string', 'max:255'],
            'node_slug' => ['nullable', 'string', 'max:255'],
            'studio_mode' => ['nullable', 'boolean'],
            'agent_mode' => ['nullable', 'string', 'in:research,studio'],
        ]);

        $user = $request->user();
        $studioMode = (bool) ($validated['studio_mode'] ?? false)
            || (($validated['agent_mode'] ?? 'research') === 'studio');

        $entity = $this->resolveEntity(
            $validated['entity_type'] ?? null,
            $validated['entity_slug'] ?? null,
        );

        $this->access->assertAuthorizedForAgent(
            user: $user,
            entity: $entity,
            requiresStudio: $studioMode,
        );

        $conversationId = $validated['conversation_id'] ?? null;
        if ($conversationId !== null && $this->conversations->findOwnedConversation($user, $conversationId) === null) {
            abort(403, 'لا تملك صلاحية متابعة هذه المحادثة.');
        }

        $nodeSlug = $validated['node_slug'] ?? null;

        $agent = $studioMode
            ? new StudioEditorAgent(actor: $user, entity: $entity)
            : new ArchiveResearchAgent(actor: $user, entity: $entity, requiresStudio: false);

        $agent->continueOrStart($conversationId, as: $user);

        $streamable = $agent->stream($validated['prompt'], provider: $this->failover->resolveTextProviders())
            ->then(function (StreamedAgentResponse $response) use ($user, $entity, $nodeSlug, $conversationId) {
                if ($conversationId === null && $response->conversationId !== null && ($entity !== null || $nodeSlug !== null)) {
                    $this->conversations->attachEntityContext(
                        conversationId: $response->conversationId,
                        user: $user,
                        entity: $entity,
                        nodeSlug: $nodeSlug,
                    );
                }
            });

        return $this->toSseResponse($streamable);
    }

    public function resumeApprovals(Request $request): StreamedResponse
    {
        $validated = $request->validate([
            'conversation_id' => ['required', 'string', 'size:36'],
            'decisions' => ['required', 'array', 'min:1'],
            'decisions.*.approved' => ['required', 'boolean'],
            'decisions.*.reason' => ['nullable', 'string', 'max:500'],
            'agent_mode' => ['nullable', 'string', 'in:research,studio'],
            'entity_type' => ['nullable', 'string', 'in:book,manuscript,audio,video'],
            'entity_slug' => ['nullable', 'string', 'max:255'],
        ]);

        $user = $request->user();
        $conversationId = $validated['conversation_id'];
        $conversation = $this->conversations->findOwnedConversation($user, $conversationId);

        if ($conversation === null) {
            abort(403, 'لا تملك صلاحية اعتماد إجراءات هذه المحادثة.');
        }

        $studioMode = ($validated['agent_mode'] ?? 'studio') === 'studio';
        $entity = $this->resolveEntity(
            $validated['entity_type'] ?? null,
            $validated['entity_slug'] ?? null,
        ) ?? $this->resolveEntityByTypeAndId($conversation->entity_type, $conversation->entity_id);

        $this->access->assertAuthorizedForAgent(
            user: $user,
            entity: $entity,
            requiresStudio: $studioMode,
        );

        $decisionObjects = [];
        foreach ($validated['decisions'] as $toolCallId => $item) {
            $decisionObjects[(string) $toolCallId] = $item['approved']
                ? Decision::approve()
                : Decision::reject($item['reason'] ?? 'تم رفض الإجراء من قِبل المحقق.');
        }

        $this->audit->logApprovalDecision(
            user: $user,
            conversationId: $conversationId,
            decisions: $validated['decisions'],
            entity: $entity,
        );

        $agent = $studioMode
            ? new StudioEditorAgent(actor: $user, entity: $entity)
            : new ArchiveResearchAgent(actor: $user, entity: $entity, requiresStudio: false);

        $streamable = $agent->continue($conversationId, as: $user)
            ->stream(Decisions::from($decisionObjects), provider: $this->failover->resolveTextProviders());

        return $this->toSseResponse($streamable);
    }

    public function conversations(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'entity_type' => ['nullable', 'string', 'in:book,manuscript,audio,video'],
            'entity_slug' => ['nullable', 'string', 'max:255'],
        ]);

        $user = $request->user();
        $entity = $this->resolveEntity(
            $validated['entity_type'] ?? null,
            $validated['entity_slug'] ?? null,
        );

        if ($entity !== null && ! $this->access->canViewEntity($user, $entity)) {
            abort(403, 'لا تملك صلاحية عرض محادثات هذه المادة.');
        }

        return response()->json([
            'conversations' => $this->conversations->listForUser($user, $entity),
        ]);
    }

    public function messages(Request $request, string $conversationId): JsonResponse
    {
        $messages = $this->conversations->messagesForUser($request->user(), $conversationId);

        if ($messages === null) {
            abort(403, 'المحادثة غير موجودة أو لا تملك صلاحية الوصول إليها.');
        }

        return response()->json([
            'conversation_id' => $conversationId,
            'messages' => $messages,
        ]);
    }

    protected function toSseResponse(StreamableAgentResponse $streamable): StreamedResponse
    {
        return response()->stream(function () use ($streamable) {
            foreach ($streamable as $event) {
                yield 'data: ' . json_encode($event->toArray(), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) . "\n\n";
            }

            if ($streamable->conversationId !== null) {
                $meta = json_encode([
                    'type' => 'conversation_meta',
                    'conversation_id' => $streamable->conversationId,
                ], JSON_UNESCAPED_UNICODE);

                yield 'data: ' . $meta . "\n\n";
            }

            yield "data: [DONE]\n\n";
        }, 200, [
            'Cache-Control' => 'no-cache, no-transform',
            'Content-Type' => 'text/event-stream; charset=UTF-8',
            'X-Accel-Buffering' => 'no',
        ]);
    }

    protected function resolveEntity(?string $type, ?string $slug): ?Model
    {
        if ($type === null || $slug === null || $slug === '') {
            return null;
        }

        $modelClass = match ($type) {
            'book' => Book::class,
            'manuscript' => Manuscript::class,
            'audio' => Audio::class,
            'video' => Video::class,
            default => null,
        };

        if ($modelClass === null) {
            abort(422, 'نوع الكيان غير صالح.');
        }

        return $modelClass::where('slug', $slug)->firstOrFail();
    }

    protected function resolveEntityByTypeAndId(?string $type, ?string $id): ?Model
    {
        if ($type === null || $id === null) {
            return null;
        }

        $modelClass = match ($type) {
            'book', Book::class => Book::class,
            'manuscript', Manuscript::class => Manuscript::class,
            'audio', Audio::class => Audio::class,
            'video', Video::class => Video::class,
            default => null,
        };

        return $modelClass ? $modelClass::find($id) : null;
    }
}

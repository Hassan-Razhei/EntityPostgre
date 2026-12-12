<?php

namespace App\Jobs\Ai;

use App\Ai\Agents\EntityCatalogingAgent;
use App\Models\Activity;
use App\Models\Audio;
use App\Models\Book;
use App\Models\Entity;
use App\Models\Manuscript;
use App\Models\User;
use App\Models\Video;
use App\Services\Ai\AiFailoverService;
use App\Services\AiAccessService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Str;

class RunEntityCatalogingJob implements ShouldQueue, ShouldQueueAfterCommit
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 2;

    public int $timeout = 90;

    public function __construct(
        public string $userId,
        public string $entityType,
        public string $entityId,
    ) {
        $this->onQueue((string) config('ai.rag.queue', 'ai'));
    }

    public function handle(AiAccessService $access): void
    {
        /** @var User|null $user */
        $user = User::query()->find($this->userId);
        $entity = $this->resolveEntity();

        if ($user === null || $entity === null) {
            return;
        }

        $access->assertAuthorizedForAgent(
            user: $user,
            entity: $entity,
            requiresCuration: true,
        );

        $excerpt = $this->buildEntityContextPrompt($entity);

        $response = (new EntityCatalogingAgent($user, $entity))
            ->prompt($excerpt, provider: app(AiFailoverService::class)->resolveTextProviders());

        Activity::query()->create([
            'activity_type' => 'ai_cataloging_suggestion',
            'description' => 'اقتراح فهرسة آلية بالذكاء الاصطناعي للمادة: '.$entity->title,
            'user_id' => $user->id,
            'entity_type' => $entity->getMorphClass(),
            'entity_id' => $entity->getKey(),
            'changes' => $response->structured,
        ]);
    }

    protected function resolveEntity(): ?Entity
    {
        $modelClass = match ($this->entityType) {
            'book', Book::class => Book::class,
            'manuscript', Manuscript::class => Manuscript::class,
            'audio', Audio::class => Audio::class,
            'video', Video::class => Video::class,
            default => null,
        };

        if ($modelClass === null) {
            return null;
        }

        /** @var Entity|null $entity */
        $entity = $modelClass::query()->find($this->entityId);

        return $entity;
    }

    protected function buildEntityContextPrompt(Entity $entity): string
    {
        $title = $entity->title;
        $description = Str::limit(strip_tags((string) ($entity->getAttribute('description') ?? '')), 1500);
        $firstNodeText = (string) ($entity->nodes()->orderBy('order')->value('plain_text') ?? '');
        $firstNodeText = Str::limit($firstNodeText, 2500);

        return "العنوان: {$title}\nالوصف: {$description}\nمقتطف من المتن:\n{$firstNodeText}";
    }
}

<?php

namespace App\Ai\Middleware;

use App\Models\User;
use App\Services\AiAccessService;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Laravel\Ai\PendingStep;

class EnforceAiAccessMiddleware
{
    public function __construct(
        protected ?User $user = null,
        protected ?Model $entity = null,
        protected bool $requiresStudio = false,
        protected bool $requiresCuration = false,
    ) {}

    public function handle(PendingStep $step, Closure $next)
    {
        if ($step->isFirstStep()) {
            app(AiAccessService::class)->assertAuthorizedForAgent(
                user: $this->user,
                entity: $this->entity,
                requiresStudio: $this->requiresStudio,
                requiresCuration: $this->requiresCuration,
            );
        }

        return $next($step);
    }
}

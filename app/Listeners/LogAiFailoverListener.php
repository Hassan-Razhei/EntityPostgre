<?php

namespace App\Listeners;

use App\Services\Ai\AiFailoverService;
use Illuminate\Support\Facades\Log;
use Laravel\Ai\Events\AgentFailedOver;
use Laravel\Ai\Events\ProviderFailedOver;

class LogAiFailoverListener
{
    public function __construct(
        protected AiFailoverService $failover,
    ) {}

    public function handle(AgentFailedOver|ProviderFailedOver $event): void
    {
        $providerName = $event->provider->name();
        $message = $event->exception->getMessage();

        $this->failover->markDegraded($providerName, $message);

        Log::warning('AI provider failed over to fallback provider.', [
            'provider' => $providerName,
            'model' => $event->model,
            'exception' => $event->exception::class,
            'message' => $message,
        ]);
    }
}

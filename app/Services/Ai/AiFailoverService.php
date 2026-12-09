<?php

namespace App\Services\Ai;

use Illuminate\Support\Facades\Cache;

class AiFailoverService
{
    protected const HEALTH_KEY_PREFIX = 'ai.provider_degraded.';

    /**
     * Resolve ordered provider => model chain using only configured providers,
     * pushing temporarily degraded providers to the end (circuit breaker).
     *
     * @return array<string, ?string>|string
     */
    public function resolveTextProviders(): array|string
    {
        $defaultProvider = (string) config('ai.default', 'gemini');

        if (! config('ai.failover.enabled', true)) {
            return $defaultProvider;
        }

        /** @var array<string, string> $configuredChain */
        $configuredChain = config('ai.failover.text_chain', []);
        $orderedNames = array_values(array_unique([$defaultProvider, ...array_keys($configuredChain)]));

        $healthy = [];
        $degraded = [];

        foreach ($orderedNames as $provider) {
            if (! $this->isProviderConfigured($provider)) {
                continue;
            }

            $model = $configuredChain[$provider] ?? null;

            if ($this->isDegraded($provider)) {
                $degraded[$provider] = $model;
            } else {
                $healthy[$provider] = $model;
            }
        }

        $chain = $healthy + $degraded;

        if ($chain === []) {
            return $defaultProvider;
        }

        return $chain;
    }

    /**
     * Embeddings must stay pinned to a single provider/vector space to avoid corrupting pgvector HNSW indexes.
     */
    public function embeddingsProvider(): string
    {
        return (string) config('ai.default_for_embeddings', config('ai.default', 'gemini'));
    }

    public function markDegraded(string $provider, string $reason = ''): void
    {
        $ttl = max(10, (int) config('ai.failover.cooldown_seconds', 60));

        Cache::put(self::HEALTH_KEY_PREFIX . $provider, [
            'degraded' => true,
            'reason' => $reason,
            'marked_at' => now()->toISOString(),
        ], now()->addSeconds($ttl));
    }

    public function clearDegraded(string $provider): void
    {
        Cache::forget(self::HEALTH_KEY_PREFIX . $provider);
    }

    public function isDegraded(string $provider): bool
    {
        return Cache::has(self::HEALTH_KEY_PREFIX . $provider);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getProviderHealth(): array
    {
        /** @var array<string, string> $chain */
        $chain = config('ai.failover.text_chain', []);
        $default = (string) config('ai.default', 'gemini');
        $names = array_values(array_unique([$default, ...array_keys($chain)]));

        $status = [];
        foreach ($names as $name) {
            $degradedInfo = Cache::get(self::HEALTH_KEY_PREFIX . $name);
            $status[] = [
                'provider' => $name,
                'is_default' => $name === $default,
                'configured' => $this->isProviderConfigured($name),
                'healthy' => $degradedInfo === null,
                'degraded_info' => is_array($degradedInfo) ? $degradedInfo : null,
            ];
        }

        return $status;
    }

    protected function isProviderConfigured(string $provider): bool
    {
        $cfg = config("ai.providers.{$provider}");
        if (! is_array($cfg)) {
            return false;
        }

        if ($provider === 'ollama') {
            return filled($cfg['url'] ?? null);
        }

        return filled($cfg['key'] ?? null);
    }
}

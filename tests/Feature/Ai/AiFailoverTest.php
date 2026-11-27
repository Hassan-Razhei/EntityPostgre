<?php

use App\Ai\Agents\ArchiveResearchAgent;
use App\Enums\UserRole;
use App\Models\User;
use App\Services\Ai\AiFailoverService;
use GuzzleHttp\Psr7\Response as Psr7Response;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Response as HttpClientResponse;
use Laravel\Ai\Exceptions\InvalidApiKeyException;
use Laravel\Ai\Exceptions\RateLimitedException;

uses(RefreshDatabase::class);

test('failover service includes only configured providers and prioritizes healthy ones', function () {
    config([
        'ai.default' => 'gemini',
        'ai.providers.gemini.key' => 'test-gemini-key',
        'ai.providers.openrouter.key' => 'test-openrouter-key',
        'ai.providers.anthropic.key' => null,
        'ai.providers.openai.key' => '',
    ]);

    $failover = new AiFailoverService();
    $failover->clearDegraded('gemini');
    $failover->clearDegraded('openrouter');

    $chain = $failover->resolveTextProviders();

    expect($chain)->toBe([
        'gemini' => 'gemini-3.8-flash',
        'openrouter' => 'google/gemini-2.5-flash',
    ]);

    // عند تدهور المزود الأساسي، يرتفع المزود السليم للصدارة مؤقتاً (Circuit Breaker)
    $failover->markDegraded('gemini', '429 rate limit');

    $rerouted = $failover->resolveTextProviders();
    expect(array_keys($rerouted))->toBe(['openrouter', 'gemini']);

    // التحقق من حالة الصحة في لوحة الإدارة
    $auditor = User::factory()->create(['role' => UserRole::SYSTEM_AUDITOR]);
    $this->actingAs($auditor)
        ->getJson('/api/ai/admin/metrics')
        ->assertStatus(200)
        ->assertJsonPath('provider_health.0.provider', 'gemini')
        ->assertJsonPath('provider_health.0.healthy', false)
        ->assertJsonPath('provider_health.1.provider', 'openrouter')
        ->assertJsonPath('provider_health.1.healthy', true);
});

test('agent automatically fails over on rate limit exception and marks provider degraded', function () {
    config([
        'ai.default' => 'gemini',
        'ai.providers.gemini.key' => 'test-gemini-key',
        'ai.providers.openrouter.key' => 'test-openrouter-key',
        'ai.providers.anthropic.key' => null,
        'ai.providers.openai.key' => null,
    ]);

    $failover = new AiFailoverService();
    $failover->clearDegraded('gemini');
    $failover->clearDegraded('openrouter');

    $editor = User::factory()->create(['role' => UserRole::EDITOR]);

    ArchiveResearchAgent::fake(function ($prompt, $attachments, $provider) {
        if ($provider->name() === 'gemini') {
            throw RateLimitedException::forProvider('gemini', 429);
        }

        return 'تمت الإجابة بنجاح عبر المزود الاحتياطي: ' . $provider->name();
    });

    $response = (new ArchiveResearchAgent(actor: $editor))
        ->forUser($editor)
        ->prompt('اختبار التبديل الاحتياطي', provider: $failover->resolveTextProviders());

    expect((string) $response)->toBe('تمت الإجابة بنجاح عبر المزود الاحتياطي: openrouter')
        ->and($failover->isDegraded('gemini'))->toBeTrue();
});

test('non-failoverable invalid api key exception is not swallowed by failover', function () {
    config([
        'ai.default' => 'gemini',
        'ai.providers.gemini.key' => 'bad-key',
        'ai.providers.openrouter.key' => 'test-openrouter-key',
        'ai.providers.anthropic.key' => null,
        'ai.providers.openai.key' => null,
    ]);

    $failover = new AiFailoverService();
    $failover->clearDegraded('gemini');

    $editor = User::factory()->create(['role' => UserRole::EDITOR]);

    ArchiveResearchAgent::fake(function ($prompt, $attachments, $provider) {
        if ($provider->name() === 'gemini') {
            $httpResponse = new HttpClientResponse(new Psr7Response(400, [], 'API key not valid'));
            throw new InvalidApiKeyException('gemini', $httpResponse);
        }

        return 'لا يجب أن يصل إلى هنا';
    });

    expect(fn () => (new ArchiveResearchAgent(actor: $editor))
        ->forUser($editor)
        ->prompt('اختبار مفتاح خاطئ', provider: $failover->resolveTextProviders()))
        ->toThrow(InvalidApiKeyException::class);
});

test('embeddings provider stays pinned and does not mix vector spaces', function () {
    config([
        'ai.default' => 'openrouter',
        'ai.default_for_embeddings' => 'gemini',
    ]);

    $failover = new AiFailoverService();
    expect($failover->embeddingsProvider())->toBe('gemini');
});

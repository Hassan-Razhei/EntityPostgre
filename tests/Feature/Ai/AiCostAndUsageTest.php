<?php

use App\Ai\Agents\ArchiveResearchAgent;
use App\Enums\UserRole;
use App\Models\AiUsageLog;
use App\Models\User;
use App\Services\Ai\AiCostService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Ai\Embeddings;

uses(RefreshDatabase::class);

test('cost service calculates pricing accurately including cached tokens', function () {
    $costService = new AiCostService();

    // 1M input (500k cached + 500k uncached) + 1M output on gemini-3.8-flash
    // (0.5 * 0.15) + (0.5 * 0.0375) + (1.0 * 0.60) = 0.075 + 0.01875 + 0.60 = 0.69375
    $cost = $costService->calculateCostUsd(
        model: 'gemini-3.8-flash',
        inputTokens: 1_000_000,
        outputTokens: 1_000_000,
        cacheReadTokens: 500_000,
    );

    expect($cost)->toBe(0.69375);
});

test('agent prompt, stream, and embeddings automatically log usage in postgresql', function () {
    $editor = User::factory()->create(['role' => UserRole::EDITOR]);

    ArchiveResearchAgent::fake([
        'إجابة أولى.',
        'إجابة بث مباشر.',
    ]);

    Embeddings::fake();

    (new ArchiveResearchAgent(actor: $editor))
        ->forUser($editor)
        ->prompt('سؤال 1');

    expect(AiUsageLog::query()->where('operation', 'agent_prompt')->where('user_id', $editor->id)->count())->toBe(1);

    $this->actingAs($editor)
        ->post('/api/ai/stream', ['prompt' => 'سؤال بث'])
        ->streamedContent();

    expect(AiUsageLog::query()->where('operation', 'agent_stream')->where('user_id', $editor->id)->count())->toBe(1);

    $this->actingAs($editor);
    Embeddings::for(['نص تراثي للاختبار'])->dimensions(1536)->generate();

    expect(AiUsageLog::query()->where('operation', 'embeddings')->where('user_id', $editor->id)->count())->toBe(1);
});

test('daily token budget blocks over-quota researcher before calling llm while super admin stays exempt', function () {
    $researcher = User::factory()->create(['role' => UserRole::RESEARCHER]);
    $superAdmin = User::factory()->create(['role' => UserRole::SUPER_ADMIN]);

    // استهلاك يتجاوز سقف الباحث (50,000)
    AiUsageLog::query()->create([
        'user_id' => $researcher->id,
        'operation' => 'agent_prompt',
        'provider' => 'gemini',
        'model' => 'gemini-3.8-flash',
        'input_tokens' => 45000,
        'output_tokens' => 6000,
        'total_tokens' => 51000,
        'estimated_cost_usd' => '0.010000',
    ]);

    ArchiveResearchAgent::fake(['رد مدير النظام']);

    expect(fn () => (new ArchiveResearchAgent(actor: $researcher))
        ->forUser($researcher)
        ->prompt('سؤال بعد تجاوز الحصة'))
        ->toThrow(AuthorizationException::class);

    // المدير العام غير مقيد بالسقف اليومي (0)
    $ok = (new ArchiveResearchAgent(actor: $superAdmin))
        ->forUser($superAdmin)
        ->prompt('سؤال المدير');

    expect((string) $ok)->toBe('رد مدير النظام');
});

test('admin ai metrics endpoint restricts access to super_admin and system_auditor', function () {
    $editor = User::factory()->create(['role' => UserRole::EDITOR]);
    $auditor = User::factory()->create(['role' => UserRole::SYSTEM_AUDITOR]);

    AiUsageLog::query()->create([
        'user_id' => $editor->id,
        'operation' => 'agent_prompt',
        'provider' => 'gemini',
        'model' => 'gemini-3.8-flash',
        'input_tokens' => 1200,
        'output_tokens' => 400,
        'total_tokens' => 1600,
        'estimated_cost_usd' => '0.000420',
    ]);

    $this->actingAs($editor)->getJson('/api/ai/admin/metrics')->assertStatus(403);

    $this->actingAs($auditor)
        ->getJson('/api/ai/admin/metrics?days=7')
        ->assertStatus(200)
        ->assertJsonPath('ai_metrics.today.tokens', 1600)
        ->assertJsonPath('ai_metrics.by_model.0.model', 'gemini-3.8-flash')
        ->assertJsonPath('ai_metrics.top_users.0.id', $editor->id);
});

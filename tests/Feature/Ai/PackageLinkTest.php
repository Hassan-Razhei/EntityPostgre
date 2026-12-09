<?php

use EntityAi\Contracts\AgentRegistry;
use EntityAi\Contracts\AiAuditRecorder;
use EntityAi\Contracts\AiUsageRecorder;
use EntityAi\Contracts\AuthorizesAi;
use EntityAi\Contracts\ChunkStore;
use EntityAi\Contracts\ConversationStore;
use EntityAi\Contracts\EmbeddingProvider;
use EntityAi\Contracts\ProvidesIndexableContent;
use EntityAi\Contracts\ResolvesAiEntity;
use EntityAi\Contracts\StreamResponder;

it('binds every package contract to an EntityPostgre adapter', function () {
    $expected = [
        AuthorizesAi::class => App\Ai\Adapters\EntityAuthorizer::class,
        ResolvesAiEntity::class => App\Ai\Adapters\EntityResolver::class,
        ProvidesIndexableContent::class => App\Ai\Adapters\EntityContentProvider::class,
        AiAuditRecorder::class => App\Ai\Adapters\ActivityAuditRecorder::class,
        AiUsageRecorder::class => App\Ai\Adapters\LegacyUsageRecorder::class,
        ConversationStore::class => App\Ai\Adapters\LegacyConversationStore::class,
        ChunkStore::class => App\Ai\Adapters\LegacyChunkStore::class,
        EmbeddingProvider::class => EntityAi\Rag\LaravelAiEmbeddingProvider::class,
        StreamResponder::class => EntityAi\Streaming\DefaultStreamResponder::class,
    ];

    foreach ($expected as $contract => $implementation) {
        expect(app($contract))->toBeInstanceOf($implementation);
    }
});

it('registers the domain agents as package modes', function () {
    $registry = app(AgentRegistry::class);

    expect($registry->forMode('research'))->toBeInstanceOf(App\Ai\Agents\ArchiveResearchAgent::class)
        ->and($registry->forMode('studio'))->toBeInstanceOf(App\Ai\Agents\StudioEditorAgent::class)
        ->and($registry->forMode('curate'))->toBeInstanceOf(App\Ai\Agents\EntityCatalogingAgent::class)
        ->and($registry->forMode('structure'))->toBeInstanceOf(App\Ai\Agents\HeritageTextStructuringAgent::class);
});

it('preserves the legacy AI route names while serving package controllers', function () {
    expect(route('api.ai.stream'))->toEndWith('/api/ai/stream')
        ->and(route('api.ai.approvals.resume'))->toEndWith('/api/ai/approvals/resume')
        ->and(route('api.ai.conversations.index'))->toEndWith('/api/ai/conversations')
        ->and(route('api.ai.health'))->toEndWith('/api/ai/health');
});

it('does not register the opt-in package route set', function () {
    expect(config('entity-ai.routes.enabled'))->toBeFalse();
});

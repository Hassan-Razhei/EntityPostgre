<?php

use App\Ai\Adapters\ActivityAuditRecorder;
use App\Ai\Adapters\EntityAuthorizer;
use App\Ai\Adapters\EntityContentProvider;
use App\Ai\Adapters\EntityResolver;
use App\Ai\Adapters\LegacyChunkStore;
use App\Ai\Adapters\LegacyConversationStore;
use App\Ai\Adapters\LegacyUsageRecorder;
use App\Ai\Agents\ArchiveResearchAgent;
use App\Ai\Agents\EntityCatalogingAgent;
use App\Ai\Agents\HeritageTextStructuringAgent;
use App\Ai\Agents\StudioEditorAgent;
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
use EntityAi\Rag\LaravelAiEmbeddingProvider;
use EntityAi\Streaming\DefaultStreamResponder;

it('binds every package contract to an EntityPostgre adapter', function () {
    $expected = [
        AuthorizesAi::class => EntityAuthorizer::class,
        ResolvesAiEntity::class => EntityResolver::class,
        ProvidesIndexableContent::class => EntityContentProvider::class,
        AiAuditRecorder::class => ActivityAuditRecorder::class,
        AiUsageRecorder::class => LegacyUsageRecorder::class,
        ConversationStore::class => LegacyConversationStore::class,
        ChunkStore::class => LegacyChunkStore::class,
        EmbeddingProvider::class => LaravelAiEmbeddingProvider::class,
        StreamResponder::class => DefaultStreamResponder::class,
    ];

    foreach ($expected as $contract => $implementation) {
        expect(app($contract))->toBeInstanceOf($implementation);
    }
});

it('registers the domain agents as package modes', function () {
    $registry = app(AgentRegistry::class);

    expect($registry->forMode('research'))->toBeInstanceOf(ArchiveResearchAgent::class)
        ->and($registry->forMode('studio'))->toBeInstanceOf(StudioEditorAgent::class)
        ->and($registry->forMode('curate'))->toBeInstanceOf(EntityCatalogingAgent::class)
        ->and($registry->forMode('structure'))->toBeInstanceOf(HeritageTextStructuringAgent::class);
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

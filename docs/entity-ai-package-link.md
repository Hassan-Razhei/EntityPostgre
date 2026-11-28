# ADR: Linking `hassan-razhei/entity-ai` into EntityPostgre

Status: implemented on branch `entity-ai-package-link` (worktree based on `2f40a1d`).

## Context

The AI code originally lived directly in `App\*`, coupling generic chat/RAG/text
logic to Entity models, gates, and Postgres schema. The logic is now a standalone
package at `../entity-ai`. This application keeps only the domain layer and thin
adapters.

## Decisions

### 1. Dependency and provider ownership

- `composer.json` requires `hassan-razhei/entity-ai: ^1.0` and `laravel/ai: ^1.4`
  from Packagist, and raises PHP to `^8.3`. The tag `v1.0.0` is installed as a
  normal dist checkout (not a symlink); no custom `repositories` entry is needed.
- `App\Providers\AppServiceProvider` is unchanged: the package provider is
  auto-discovered and reads all boundary implementations from published
  `config/entity-ai.php`. This keeps one place to swap implementations.
- Package routes stay **disabled** (`ENTITY_AI_ROUTES_ENABLED=false`). The host
  keeps its `/api/ai/*` paths, `api.ai.*` names, `auth` + `active` middleware,
  and Ziggy references. Four routes now point at package controllers; health and
  metrics stay host-owned because their payloads and gates are domain-specific.

### 2. Contract adapters

| Package contract | Host implementation | Purpose |
|---|---|---|
| `AuthorizesAi` | `App\Ai\Adapters\EntityAuthorizer` | gates, roles, daily budgets |
| `ResolvesAiEntity` | `App\Ai\Adapters\EntityResolver` | morph aliases + slug/id lookup |
| `ProvidesIndexableContent` | `App\Ai\Adapters\EntityContentProvider` | Tiptap content nodes → generic documents |
| `AiAuditRecorder` | `App\Ai\Adapters\ActivityAuditRecorder` | package events → `Activity` rows |
| `AiUsageRecorder` | `App\Ai\Adapters\LegacyUsageRecorder` | legacy `ai_usage_logs.user_id` schema |
| `ConversationStore` | `App\Ai\Adapters\LegacyConversationStore` | legacy `node_slug` column |
| `ChunkStore` | `App\Ai\Adapters\LegacyChunkStore` | legacy `content_node_id` + pgvector SQL |
| `EmbeddingProvider` | `EntityAi\Rag\LaravelAiEmbeddingProvider` | pinned provider, never failed over |
| `StreamResponder` | `EntityAi\Streaming\DefaultStreamResponder` | unchanged SSE framing |

`AllowAllAuthorizer`, `GenericEntityResolver` and `NullContentProvider` are
package defaults only and are never used in production here.

### 3. Agents, tools, and streaming

- Domain agents remain in `App\Ai\Agents`; they are registered under modes
  `research`, `studio`, `curate`, `structure` in `config/entity-ai.php`.
- `App\Ai\Concerns\AcceptsAiContext` lets the package controller inject the
  request actor/entity after container resolution. The existing
  `EnforceAiAccessMiddleware` is still attached by each agent, so permission
  checks on the first step and on approvable writes are unchanged.
- `AiChatController::stream()` and `resumeApprovals()` now come from the package.
  Payload aliases (`entity_slug`, `node_slug`) and the SSE protocol
  (`data: {...}`, `conversation_meta`, `[DONE]`) are unchanged.
- The legacy `studio_mode=true` flag selects `agents.studio_mode` (`studio`)
  even when `agent_mode` is absent. The package listener takes the usage actor
  from the streamed response, then the agent's `conversationParticipant()`,
  then the auth manager, so direct `prompt()` calls keep their user id.

### 4. RAG delegation

- `ArchiveIndexingService` delegates to `EntityAi\Rag\IndexingService`.
  `EntityContentProvider` extracts node text; `LegacyChunkStore` writes the
  legacy `content_chunks` columns.
- `HybridRagSearchService` delegates embedding + vector/lexical fusion + RRF to
  `EntityAi\Rag\HybridSearchService`, then restores the archive-shaped payload
  and re-applies `AiAccessService::canViewNode()` per hit.
- The document fingerprint changed (package uses id/title/content/metadata).
  One reindex is expected after cutover. Embedding provider and dimensions must
  stay pinned to the existing vector space.

### 5. Configuration translation

Host-owned environment variables remain authoritative; package config mirrors
them with `ENTITY_AI_*` fallbacks: `AI_FAILOVER_*`, `AI_AUTO_INDEX`,
`AI_QUEUE_NAME`, `AI_INDEX_DELAY_SECONDS`, `AI_EMBEDDINGS_*`,
`AI_ENFORCE_DAILY_LIMITS`. Provider keys and `AI_DEFAULT_PROVIDER` remain in
`config/ai.php`. Note the pre-existing mismatch: `config/ai.php` defaults to
`openai` while `.env.example` sets `gemini`; set the `.env` value explicitly.

### 6. Known caveats

- Package listeners are now registered by default, so `ai_usage_logs` rows
  appear for prompt/stream/embedding operations that previously were not logged.
  Disable with `ENTITY_AI_RECORD_USAGE=false` during a cautious cutover.
- `phpunit.xml` sets `AI_AUTO_INDEX=false` because its queue driver is `sync`;
  without it, a copied `.env.example` (`AI_AUTO_INDEX=true`) makes entity
  factories call the live embeddings provider during tests.
- The `vector` extension is installed but requires a superuser to create in a
  new database. Test databases must run
  `CREATE EXTENSION IF NOT EXISTS vector;` as `postgres` once before the suite.
- Approval-resume turns do not fail over in `laravel/ai v1.4.2`.
- Early client aborts may skip usage recording and conversation-context
  attachment because both run in the stream's `then()` callback.
- `ai:doctor --json`, `ai:index-archive`, `ai:eval-rag`, the health and metrics
  controllers, all jobs, the observer, and the 14 AI feature tests stay host-side.

## Verification

- Package: `composer test` → 30 passed, 125 assertions.
- Host link smoke test: `tests/Feature/Ai/PackageLinkTest.php` → 4 passed.
- Full host AI suite on PostgreSQL 17 with `vector` 0.8.0, using the installed
  `v1.0.0` dist from GitHub: `vendor/bin/pest tests/Feature/Ai` → **46 passed,
  217 assertions**.
- PHP lint: all package `src/`+`tests/` files and all modified host files clean.

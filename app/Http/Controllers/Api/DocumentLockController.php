<?php

namespace App\Http\Controllers\Api;

use App\Enums\EntityType;
use App\Exceptions\StudioLockConflictException;
use App\Http\Controllers\Controller;
use App\Services\Studio\DocumentLockService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class DocumentLockController extends Controller
{
    public function __construct(private readonly DocumentLockService $documentLockService) {}

    public function acquire(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'entity_type' => ['required', 'string', 'max:32', Rule::in(EntityType::values())],
            'entity_id' => ['required', 'uuid'],
        ]);

        $this->authorizeEntity($validated['entity_type'], $validated['entity_id']);

        try {
            $lock = $this->documentLockService->acquire(
                $validated['entity_type'],
                $validated['entity_id'],
                (string) $request->user()->id,
            );
        } catch (StudioLockConflictException $exception) {
            return $this->lockConflict($exception);
        }

        return response()->json($lock);
    }

    public function heartbeat(Request $request, string $entityType, string $entityId): JsonResponse
    {
        $this->validateScope($entityType, $entityId);

        $validated = $request->validate([
            'lock_token' => ['required', 'string', 'max:100'],
        ]);

        $this->authorizeEntity($entityType, $entityId);

        try {
            $lock = $this->documentLockService->heartbeat(
                $entityType,
                $entityId,
                (string) $request->user()->id,
                $validated['lock_token'],
            );
        } catch (StudioLockConflictException $exception) {
            return $this->lockConflict($exception);
        }

        return response()->json($lock);
    }

    public function release(Request $request, string $entityType, string $entityId): JsonResponse|Response
    {
        $this->validateScope($entityType, $entityId);

        $validated = $request->validate([
            'lock_token' => ['required', 'string', 'max:100'],
        ]);

        // Release stays token-scoped so the holder can free the lease even if
        // permissions changed or the entity was deleted; the TTL is the fallback.
        try {
            $this->documentLockService->release(
                $entityType,
                $entityId,
                (string) $request->user()->id,
                $validated['lock_token'],
            );
        } catch (StudioLockConflictException $exception) {
            return $this->lockConflict($exception);
        }

        return response()->noContent();
    }

    private function authorizeEntity(string $entityType, string $entityId): void
    {
        $modelClass = EntityType::from($entityType)->modelClass();
        $entity = $modelClass::query()->find($entityId);

        if ($entity === null) {
            abort(404, 'Entity not found');
        }

        Gate::authorize('update', $entity);
    }

    private function validateScope(string $entityType, string $entityId): void
    {
        Validator::make(
            ['entity_type' => $entityType, 'entity_id' => $entityId],
            [
                'entity_type' => ['required', 'string', 'max:32', Rule::in(EntityType::values())],
                'entity_id' => ['required', 'uuid'],
            ],
        )->validate();
    }

    private function lockConflict(StudioLockConflictException $exception): JsonResponse
    {
        return response()->json([
            'message' => $exception->getMessage(),
            'code' => 'lock_conflict',
            'locked_by' => $exception->lockedBy,
            'expires_at' => $exception->expiresAt,
        ], 423);
    }
}

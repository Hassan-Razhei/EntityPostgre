<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\StudioLockConflictException;
use App\Http\Controllers\Controller;
use App\Services\Studio\StudioLockService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * واجهات أقفال تحرير الاستوديو المؤقتة (ADR-009 و ADR-013).
 */
class StudioLockController extends Controller
{
    public function __construct(private readonly StudioLockService $studioLockService) {}

    /**
     * حجز قفل عقدة أو تجديده للمستخدم الحالي.
     */
    public function acquire(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'node_id' => ['required', 'uuid'],
        ]);

        try {
            $lock = $this->studioLockService->acquire($validated['node_id'], (string) auth()->id());
        } catch (StudioLockConflictException $exception) {
            return $this->lockConflict($exception);
        }

        return response()->json($lock);
    }

    /**
     * تجديد قفل نشط يطابق رمز المستخدم الحالي.
     */
    public function heartbeat(Request $request, string $nodeId): JsonResponse
    {
        $validated = $request->validate([
            'lock_token' => ['required', 'string'],
        ]);

        try {
            $lock = $this->studioLockService->heartbeat($nodeId, (string) auth()->id(), $validated['lock_token']);
        } catch (StudioLockConflictException $exception) {
            return $this->lockConflict($exception);
        }

        return response()->json($lock);
    }

    /**
     * تحرير قفل يملكه المستخدم الحالي.
     */
    public function release(Request $request, string $nodeId): JsonResponse|Response
    {
        $validated = $request->validate([
            'lock_token' => ['required', 'string'],
        ]);

        try {
            $this->studioLockService->release($nodeId, (string) auth()->id(), $validated['lock_token']);
        } catch (StudioLockConflictException $exception) {
            return $this->lockConflict($exception);
        }

        return response()->noContent();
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

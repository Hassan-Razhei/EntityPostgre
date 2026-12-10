<?php

namespace App\Http\Controllers;

use App\Exceptions\StudioLockConflictException;
use App\Models\Book;
use App\Models\ContentNode;
use App\Services\EntityContentService;
use App\Services\Studio\NodeSaveService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class BookContentController extends Controller
{
    public function __construct(
        private EntityContentService $contentService,
        private NodeSaveService $nodeSaveService,
    ) {}

    /**
     * عارض الكتاب الرئيسي
     */
    public function show(Book $book, $childId = null): Response
    {
        $initialContent = null;
        if ($childId) {
            $child = $book->nodes()->where('id', $childId)->first();
            if ($child) {
                $initialContent = [
                    'id' => $child->id,
                    'title' => $child->title,
                    'type' => $child->type,
                    'content_blocks' => $child->content_blocks ?? [],
                    'metadata' => $child->metadata ?? [],
                ];
            }
        }

        return Inertia::render('Books/Reader/Index', [
            'book' => $book->only(['id', 'title', 'slug', 'author']),
            'initialHierarchy' => $this->contentService->getHierarchyForTree($book)->map(fn ($item) => [
                'id' => (string) $item->id,
                'parent_id' => $item->parent_id ? (string) $item->parent_id : null,
                'type' => $item->type,
                'title' => $item->title,
                'order' => $item->order,
                'depth' => (int) $item->depth,
                'is_leaf' => (bool) $item->is_leaf,
                'path' => (string) $item->path,
            ]),
            'initialContent' => $initialContent,
            'childId' => $childId,
        ]);
    }

    /**
     * جلب محتويات وحدة معينة (فصل، مسألة، إلخ)
     */
    public function getChildContent(ContentNode $child): JsonResponse
    {
        return response()->json([
            'content_blocks' => $child->content_blocks ?? [],
            'title' => $child->title,
            'type' => $child->type,
            'metadata' => $child->metadata ?? [],
        ]);
    }

    public function updateValidation(Request $request, $id): JsonResponse
    {
        $child = ContentNode::find($id);
        if (! $child) {
            return response()->json(['message' => 'Not Found'], 404);
        }

        $validated = $request->validate([
            'content_blocks' => 'nullable|array',
            'content_html' => 'nullable|string',
            'plain_text' => 'nullable|string',
            'title' => 'nullable|string|max:255',
            'summary' => 'nullable|string|max:1000',
            'change_summary' => 'nullable|string|max:1000',
            'lock_token' => 'nullable|string|max:100',
            'save_mode' => 'nullable|in:autosave,milestone',
        ]);

        $payload = [];

        if (array_key_exists('content_blocks', $validated) && $validated['content_blocks'] !== null) {
            $payload['content_json'] = $validated['content_blocks'];
        }

        if (array_key_exists('content_html', $validated) && $validated['content_html'] !== null) {
            $payload['content_html'] = $validated['content_html'];
        }

        if (array_key_exists('plain_text', $validated) && $validated['plain_text'] !== null) {
            $payload['plain_text'] = $validated['plain_text'];
        }

        $summary = $validated['summary'] ?? $validated['change_summary'] ?? null;
        if ($summary !== null) {
            $payload['summary'] = $summary;
        }

        $saveMode = $validated['save_mode'] ?? NodeSaveService::SAVE_MODE_AUTOSAVE;
        $lockToken = $validated['lock_token'] ?? null;
        $title = $validated['title'] ?? null;

        try {
            $result = DB::transaction(function () use ($child, $payload, $lockToken, $saveMode, $request, $title): array {
                if ($title !== null) {
                    $child->update(['title' => $title]);
                }

                return $this->nodeSaveService->save(
                    $child,
                    $payload,
                    $lockToken,
                    $saveMode,
                    $request->user()?->id,
                    true,
                );
            });
        } catch (StudioLockConflictException $exception) {
            return $this->lockConflictResponse($exception);
        }

        $response = ['message' => 'Saved'];

        if ($result['revision'] !== null) {
            $response['revision'] = $result['revision'];
        }

        return response()->json($response);
    }

    private function lockConflictResponse(StudioLockConflictException $exception): JsonResponse
    {
        return response()->json([
            'message' => $exception->getMessage(),
            'code' => 'lock_conflict',
            'locked_by' => $exception->lockedBy,
            'expires_at' => $exception->expiresAt,
        ], 423);
    }

    public function restoreVersion(Request $request, $id, $version = null): JsonResponse
    {
        $validated = $request->validate([
            'lock_token' => 'nullable|string|max:100',
        ]);

        $child = ContentNode::find($id);
        if (! $child) {
            return response()->json(['message' => 'Not Found'], 404);
        }

        $versionIndex = $version ?? $request->input('version', 0);
        $versions = $child->versions ?? [];

        if (isset($versions[$versionIndex])) {
            $targetVersion = $versions[$versionIndex];

            try {
                $this->nodeSaveService->save(
                    $child,
                    ['content_json' => $targetVersion['content_json'] ?? null],
                    $validated['lock_token'] ?? null,
                    NodeSaveService::SAVE_MODE_AUTOSAVE,
                    $request->user()?->id,
                    true,
                );
            } catch (StudioLockConflictException $exception) {
                return $this->lockConflictResponse($exception);
            }

            return response()->json(['message' => 'Restored']);
        }

        return response()->json(['message' => 'Version not found'], 422);
    }
}

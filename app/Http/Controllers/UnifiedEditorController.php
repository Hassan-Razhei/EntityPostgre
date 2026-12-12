<?php

namespace App\Http\Controllers;

use App\Enums\ContentNodeType;
use App\Enums\EntityType;
use App\Exceptions\StudioLockConflictException;
use App\Models\Book;
use App\Models\ContentNode;
use App\Models\Entity;
use App\Models\Manuscript;
use App\Services\EntityContentService;
use App\Services\Studio\DocumentLockService;
use App\Services\Studio\NodeSaveService;
use App\Services\Studio\NodeVersionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Inertia\Inertia;

class UnifiedEditorController extends Controller
{
    public function __construct(
        private EntityContentService $contentService,
        private NodeSaveService $nodeSaveService,
        private NodeVersionService $nodeVersionService,
        private DocumentLockService $documentLockService,
    ) {}

    /**
     * المسار الموحد للمحرر: /studio/{type}/{slug}/{childId?}
     * slug is PARENT slug. childId is specific node ID.
     */
    public function show(string $type, string $slug, ?string $childId = null)
    {
        $entityType = EntityType::tryFrom($type);
        if (! $entityType) {
            abort(404, 'Invalid entity type');
        }

        // 1. Resolve Parent Entity
        $parentEntity = $this->resolveParentEntity($entityType, $slug);

        if (! $parentEntity) {
            abort(404, 'Parent resource not found');
        }

        // 2. Load Content
        // Always aggregate full content for instant client-side transitions
        $fullContent = $this->contentService->aggregateFullContent($parentEntity);
        $isFullView = false;
        $node = null;

        if ($childId && $childId !== 'full') {
            if (Str::isUuid($childId)) {
                $node = $parentEntity->nodes()->where('id', $childId)->first();
            }
            if (! $node) {
                $node = $parentEntity->nodes()->where('slug', $childId)->first();
            }

            if (! $node) {
                abort(404, 'Specific content node not found');
            }

            if (in_array($entityType, [EntityType::BOOK, EntityType::MANUSCRIPT])) {
                $currentEditorContent = $this->contentService->getBranchContent($parentEntity, $node->id);
            } else {
                $currentEditorContent = $node->content_html ?? $node->plain_text ?? '';
            }
        } else {
            // Default: Load FULL CONTENT
            $currentEditorContent = $fullContent;
            $isFullView = true;

            $node = $this->contentService->getFirstChild($parentEntity);
        }

        $entity = $parentEntity;

        // التحقق من الصلاحية
        Gate::authorize('update', $entity);

        // Load children directly from PostgreSQL relation (chronologically sorted for media)
        if (in_array($entityType, [EntityType::AUDIO, EntityType::VIDEO])) {
            $entity->load(['children' => fn ($q) => $q->reorder()->orderByRaw("(metadata->>'start_time')::float NULLS LAST")->orderBy('order', 'asc')]);
        } else {
            $entity->load('children');
        }

        // Load siblings for Manuscript if 'code' exists
        if ($entityType === EntityType::MANUSCRIPT && $entity->code) {
            $siblingsQuery = Manuscript::where('id', '!=', $entity->id)
                ->where(function ($q) use ($entity) {
                    $q->where('code', $entity->code);
                    if (str_contains($entity->code, '-')) {
                        $parts = explode('-', $entity->code);
                        array_pop($parts);
                        $workPrefix = implode('-', $parts);
                        if (! empty($workPrefix)) {
                            $q->orWhere('code', 'LIKE', $workPrefix.'-%');
                        }
                    }
                })
                ->with(['children' => fn ($q) => $q->orderBy('order')]);

            $entity->setRelation('siblings', $siblingsQuery->get());
        }

        // Record last active session
        if (auth()->check()) {
            auth()->user()->update([
                'last_studio_type' => $type,
                'last_studio_slug' => $slug,
                'last_studio_child_id' => $childId ? $node?->id : null,
            ]);
        }

        $data = $this->contentService->prepareEditorData($entity, $node?->slug);

        if ($node && ! $isFullView) {
            $data['contentNode'] = $node;
        }

        // Map to Studio Props
        $isSingleNode = ! $isFullView && $node !== null;

        $studioProps = [
            'type' => $type,
            'entity' => $entity,
            'editorContent' => $currentEditorContent,
            'fullContent' => $fullContent,
            'isFullView' => $isFullView,
            'contentNode' => (! $isFullView && $node) ? $node : null,
            'activeChildId' => $isFullView ? null : $node?->id,
            'contentVersions' => $isSingleNode ? $this->nodeVersionService->summaries($node) : [],
            'contentVersionsCount' => $isSingleNode ? $this->nodeVersionService->count($node) : 0,
            'title' => $entity->title.' | Entity Studio',
            'visual_map' => ContentNodeType::getVisualMap($entityType),
            '_legacy' => $data,
        ];

        return Inertia::render('Technologies/Studio/StudioLayout', $studioProps);
    }

    /**
     * حفظ المحتوى: /studio/{type}/{slug}/{childId?} /save
     */
    public function save(Request $request, string $type, string $slug, ?string $childId = null)
    {
        $request->validate([
            'content' => 'nullable',
            'html_content' => 'nullable|string',
            'json_content' => 'nullable|array',
            'footnotes' => 'nullable|array',
            'segments' => 'nullable|array',
            'segments.*.footnotes' => 'nullable|array',
            'plain_text' => 'nullable|string',
            'child_id' => 'nullable|string',
            'title' => 'nullable|string|max:255',
            'lock_token' => 'nullable|string|max:100',
            'document_lock_token' => 'nullable|string|max:100',
            'save_mode' => 'nullable|in:autosave,milestone',
            'summary' => 'nullable|string|max:1000',
            'change_summary' => 'nullable|string|max:1000',
            'lock_node_id' => 'nullable|string|max:100',
            'base_content_hashes' => 'nullable|array',
            'base_content_hashes.*' => 'nullable|string',
        ]);

        $childToSave = $childId ?: $request->input('child_id');

        $entityType = EntityType::tryFrom($type);
        if (! $entityType) {
            abort(404, 'Invalid entity type');
        }

        $parent = $this->resolveParentEntity($entityType, $slug);
        if (! $parent) {
            abort(404, 'Parent entity not found');
        }
        Gate::authorize('update', $parent);

        // --- HANDLE SMART SAVE (FULL VIEW) ---
        if ($childToSave === 'full') {
            try {
                $documentLockToken = (string) $request->input('document_lock_token', '');

                if ($documentLockToken === '') {
                    throw new StudioLockConflictException(
                        message: 'document_lock_token مطلوب لحفظ العرض الكامل.',
                    );
                }

                $this->documentLockService->assertHeld(
                    $entityType->value,
                    (string) $parent->id,
                    (string) $request->user()->id,
                    $documentLockToken,
                );
            } catch (StudioLockConflictException $exception) {
                return $this->lockConflictResponse($exception);
            }

            return $this->handleFullViewSave(
                $request,
                $entityType,
                $parent,
                (string) $request->input('document_lock_token', ''),
            );
        }

        if (! $childToSave) {
            return response()->json(['error' => 'Child ID is required for saving'], 422);
        }

        // --- RESOLVE SPECIFIC NODE ---
        $node = null;
        if (Str::isUuid($childToSave)) {
            $node = $parent->nodes()->where('id', $childToSave)->first();
        }
        if (! $node) {
            $node = $parent->nodes()->where('slug', $childToSave)->first();
        }

        if (! $node) {
            return response()->json(['error' => 'Specific content node not found'], 404);
        }

        $contentInput = $request->input('content');
        $payload = [];

        if (is_array($contentInput)) {
            if (array_key_exists('html', $contentInput)) {
                $payload['content_html'] = $contentInput['html'];
            }

            if (array_key_exists('json', $contentInput)) {
                $payload['content_json'] = $contentInput['json'];
            }

            if (array_key_exists('text', $contentInput)) {
                $payload['plain_text'] = $contentInput['text'];
            }
        } else {
            if ($request->has('html_content') || $request->has('content')) {
                $payload['content_html'] = $request->input('html_content') ?? $contentInput ?? '';
            }

            if ($request->has('json_content')) {
                $payload['content_json'] = $request->input('json_content');
            }

            if ($request->has('plain_text')) {
                $payload['plain_text'] = $request->input('plain_text');
            }

            if ($request->has('footnotes')) {
                $payload['footnotes'] = $request->input('footnotes');
            }
        }

        $summary = $request->input('summary') ?? $request->input('change_summary');
        if ($summary !== null) {
            $payload['summary'] = $summary;
        }

        $saveMode = $request->input('save_mode') ?? NodeSaveService::SAVE_MODE_AUTOSAVE;
        $lockToken = $request->input('lock_token');
        $title = $request->input('title');

        try {
            $result = DB::transaction(function () use ($node, $payload, $lockToken, $saveMode, $request, $title): array {
                if ($title !== null) {
                    $node->update(['title' => $title]);
                }

                return $this->nodeSaveService->save(
                    $node,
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

        $response = [
            'message' => 'تم الحفظ بنجاح',
            'last_saved' => now()->toIso8601String(),
            'full_content' => $this->contentService->aggregateFullContent($parent),
        ];

        if ($result['revision'] !== null) {
            $response['revision'] = $result['revision'];
        }

        return response()->json($response);
    }

    /**
     * معالجة الحفظ الذكي لوضع "كامل المحتوى"
     * يقوم بتقسيم النص المجمع وإمالة كل جزء لمقطعه الأصلي
     */
    protected function handleFullViewSave(Request $request, EntityType $type, $parent, string $documentLockToken)
    {
        $html = null;
        if (is_array($request->input('content'))) {
            $html = $request->input('content')['html'] ?? '';
        } else {
            $html = $request->input('html_content') ?? $request->input('content');
        }

        if (empty($html)) {
            return response()->json(['error' => 'Content is required'], 422);
        }

        $lockToken = $request->input('lock_token');
        $lockNodeId = $request->input('lock_node_id');

        // B4: a single lock_token cannot cover multiple nodes. It is applied only to
        // the node identified by lock_node_id (the node focused in the full view);
        // every other node is saved with a null token until B5 introduces per-node locks.
        if ($lockToken !== null && $lockNodeId === null) {
            return response()->json([
                'message' => 'lock_node_id مطلوب عند تمرير lock_token في حفظ العرض الكامل',
                'code' => 'lock_node_required',
            ], 422);
        }

        $query = $parent->nodes();
        if (in_array($type, [EntityType::AUDIO, EntityType::VIDEO])) {
            $query->reorder()->orderByRaw("(metadata->>'start_time')::float NULLS LAST")->orderBy('order', 'asc');
        } else {
            $query->orderBy('order', 'asc');
        }
        $children = $query->get();

        if ($lockToken !== null && ! $children->contains(
            fn (ContentNode $child): bool => (string) $child->id === (string) $lockNodeId
        )) {
            return response()->json([
                'message' => 'lock_node_id لا يطابق أي عقدة تابعة لهذا الأصل',
                'code' => 'lock_node_mismatch',
            ], 422);
        }

        if ($children->isEmpty()) {
            return response()->json(['message' => 'No segments found to update'], 200);
        }

        $baseContentHashes = $request->input('base_content_hashes');

        if (is_array($baseContentHashes) && $baseContentHashes !== []) {
            $staleNodes = [];

            foreach ($children as $child) {
                $expectedHash = $baseContentHashes[(string) $child->id] ?? null;

                if (is_string($expectedHash) && $expectedHash !== '' && (string) $child->content_hash !== $expectedHash) {
                    $staleNodes[] = (string) $child->id;
                }
            }

            if ($staleNodes !== []) {
                return response()->json([
                    'message' => 'تم تعديل المحتوى من جلسة أخرى. أعد تحميل الصفحة قبل الحفظ.',
                    'code' => 'stale_content',
                    'stale_nodes' => $staleNodes,
                ], 409);
            }
        }

        $segmentsData = $request->input('segments');
        $frontendDataMap = [];
        if (is_array($segmentsData)) {
            foreach ($segmentsData as $seg) {
                if (isset($seg['id'])) {
                    $frontendDataMap[(string) $seg['id']] = $seg;
                }
            }
        }

        $markerRegex = '/<(h[1-6]|p)[^>]*class="[^"]*structure-marker(?:-text)?[^"]*"[^>]*>.*?<\/\1>/siu';
        preg_match_all($markerRegex, $html, $matches, PREG_OFFSET_CAPTURE);

        $htmlDataMap = [];
        $fullHtmlDataMap = [];
        $headerCount = count($matches[0]);

        if ($headerCount === 0 && count($children) > 1) {
            return response()->json([
                'message' => 'تعذر العثور على علامات المقاطع في المحتوى. أعد تحميل الصفحة وحاول مرة أخرى.',
                'code' => 'no_segments',
            ], 422);
        }

        for ($i = 0; $i < $headerCount; $i++) {
            $headerHtml = $matches[0][$i][0];
            $headerStart = $matches[0][$i][1];
            $headerEnd = $headerStart + strlen($headerHtml);

            preg_match('/data-id="(?P<id>[^"]+)"/i', $headerHtml, $idMatch);
            preg_match('/<(h[1-6]|p)[^>]*>(?P<title>.*?)<\/\1>/siu', $headerHtml, $titleMatch);

            $id = $idMatch['id'] ?? null;
            $title = $titleMatch['title'] ?? null;

            if (! $id) {
                continue;
            }

            $nextHeaderStart = ($i + 1 < $headerCount) ? $matches[0][$i + 1][1] : strlen($html);
            $content = substr($html, $headerEnd, $nextHeaderStart - $headerEnd);

            $content = trim($content);
            $content = preg_replace('/^<p><br\/><\/p>/', '', $content);
            $content = preg_replace('/<p><br\/><\/p>$/', '', $content);

            $htmlDataMap[(string) $id] = [
                'title' => trim($title, " :\t\n\r\0\x0B"),
                'header_found' => true,
                'content_length' => strlen($content),
            ];

            $fullHtmlDataMap[(string) $id] = $content;
        }

        if ($headerCount === 0 && count($children) === 1) {
            $child = $children[0];
            $childId = (string) $child->id;
            $fullHtmlDataMap[$childId] = $html;

            $fullDocJson = $request->input('json_content') ?? null;
            if (is_array($fullDocJson) && isset($fullDocJson['content'])) {
                $frontendDataMap[$childId]['json'] = $fullDocJson['content'];
            }

            if ($request->has('footnotes')) {
                $frontendDataMap[$childId]['footnotes'] = $request->input('footnotes');
            }
        }

        $saveMode = $request->input('save_mode') ?? NodeSaveService::SAVE_MODE_AUTOSAVE;
        $userId = $request->user()?->id;
        $revisions = [];
        $updatedCount = 0;

        try {
            DB::transaction(function () use (
                $children,
                $frontendDataMap,
                $htmlDataMap,
                $fullHtmlDataMap,
                $saveMode,
                $lockToken,
                $lockNodeId,
                $documentLockToken,
                $type,
                $parent,
                $userId,
                &$revisions,
                &$updatedCount,
            ): void {
                // Hold the document lock row for the whole rewrite so another
                // editor cannot acquire it mid-save if the TTL elapses.
                $this->documentLockService->assertHeld(
                    $type->value,
                    (string) $parent->id,
                    (string) $userId,
                    $documentLockToken,
                );

                foreach ($children as $child) {
                    $childId = (string) $child->id;

                    $title = null;
                    if (isset($frontendDataMap[$childId]['title'])) {
                        $title = $frontendDataMap[$childId]['title'];
                    } elseif (isset($htmlDataMap[$childId]['title'])) {
                        $title = $htmlDataMap[$childId]['title'];
                    }

                    $contentToSave = $fullHtmlDataMap[$childId] ?? null;
                    $contentJson = $frontendDataMap[$childId]['json'] ?? null;

                    $payload = [];

                    if ($contentToSave !== null) {
                        $payload['content_html'] = $contentToSave;
                    }

                    if ($contentJson !== null) {
                        $payload['content_json'] = $contentJson;
                    }

                    if (isset($frontendDataMap[$childId]['footnotes'])) {
                        $payload['footnotes'] = $frontendDataMap[$childId]['footnotes'];
                    }

                    $titleChanged = $title !== null && $title !== (string) $child->title;

                    if ($title !== null) {
                        $child->update(['title' => $title]);
                    }

                    $hasChanges = $contentToSave !== null
                        || $contentJson !== null
                        || $titleChanged;

                    if (! $hasChanges) {
                        continue;
                    }

                    $nodeLockToken = $lockToken !== null
                        && $lockNodeId !== null
                        && $childId === (string) $lockNodeId
                            ? $lockToken
                            : null;

                    // E: العرض الكامل مستثنى من إلزام lock_token حتى يتوفر قفل على مستوى المستند.
                    $result = $this->nodeSaveService->save(
                        $child,
                        $payload,
                        $nodeLockToken,
                        $saveMode,
                        $userId,
                        false,
                    );

                    if ($result['revision'] !== null) {
                        $revisions[] = $result['revision'];
                    }

                    $updatedCount++;
                }
            });
        } catch (StudioLockConflictException $exception) {
            return $this->lockConflictResponse($exception);
        }

        $response = [
            'message' => 'تم الحفظ بنجاح',
            'updated_count' => $updatedCount,
            'last_saved' => now()->toIso8601String(),
            'full_content' => $this->contentService->aggregateFullContent($parent),
        ];

        if ($updatedCount === 0) {
            return response()->json([
                'message' => 'لم يتم العثور على تغييرات قابلة للحفظ.',
                'code' => 'no_changes',
            ], 422);
        }

        if ($revisions !== []) {
            $response['revisions'] = $revisions;
        }

        return response()->json($response);
    }

    /**
     * ملخصات مراجعات العقدة عند الطلب: /studio/{type}/{slug}/{childId}/versions
     */
    public function indexVersions(string $type, string $slug, string $childId): JsonResponse
    {
        $entityType = EntityType::tryFrom($type);
        if (! $entityType) {
            abort(404, 'Invalid entity type');
        }

        $parent = $this->resolveParentEntity($entityType, $slug);
        if (! $parent) {
            abort(404, 'Parent entity not found');
        }
        Gate::authorize('update', $parent);

        $node = $this->findChildNode($parent, $childId);
        if (! $node) {
            return response()->json(['error' => 'Specific content node not found'], 404);
        }

        return response()->json([
            'contentVersions' => $this->nodeVersionService->summaries($node),
            'contentVersionsCount' => $this->nodeVersionService->count($node),
        ]);
    }

    /**
     * معاينة نسخة محددة برقمها المستقر: /studio/{type}/{slug}/{childId}/versions/{versionNumber}
     */
    public function showVersion(string $type, string $slug, string $childId, int $versionNumber): JsonResponse
    {
        $entityType = EntityType::tryFrom($type);
        if (! $entityType) {
            abort(404, 'Invalid entity type');
        }

        $parent = $this->resolveParentEntity($entityType, $slug);
        if (! $parent) {
            abort(404, 'Parent entity not found');
        }
        Gate::authorize('update', $parent);

        $node = $this->findChildNode($parent, $childId);
        if (! $node) {
            return response()->json(['error' => 'Specific content node not found'], 404);
        }

        $revision = $this->nodeVersionService->find($node, $versionNumber);
        if (! $revision) {
            return response()->json(['error' => 'Version not found'], 404);
        }

        return response()->json([
            'version_number' => $revision->version_number,
            'created_at' => $revision->created_at?->toIso8601String(),
            'change_summary' => $revision->change_summary,
            'title' => $revision->title,
            'content_html' => $revision->content_html,
            'content_json' => $revision->content_json,
            'plain_text' => $revision->plain_text,
            'word_count' => $revision->word_count,
            'char_count' => $revision->char_count,
            'content_hash' => $revision->content_hash,
        ]);
    }

    /**
     * استرجاع نسخة برقمها المستقر: /studio/{type}/{slug}/{childId}/versions/{versionNumber}/restore
     */
    public function restoreVersionByNumber(Request $request, string $type, string $slug, string $childId, int $versionNumber): JsonResponse
    {
        $request->validate([
            'lock_token' => 'nullable|string|max:100',
        ]);

        $entityType = EntityType::tryFrom($type);
        if (! $entityType) {
            abort(404, 'Invalid entity type');
        }

        $parent = $this->resolveParentEntity($entityType, $slug);
        if (! $parent) {
            abort(404, 'Parent entity not found');
        }
        Gate::authorize('update', $parent);

        $node = $this->findChildNode($parent, $childId);
        if (! $node) {
            return response()->json(['error' => 'Specific content node not found'], 404);
        }

        $revision = $this->nodeVersionService->find($node, $versionNumber);
        if (! $revision) {
            return response()->json(['error' => 'Version not found'], 404);
        }

        try {
            $result = $this->nodeSaveService->save(
                $node,
                $this->nodeVersionService->toRestorePayload($revision),
                $request->input('lock_token'),
                NodeSaveService::SAVE_MODE_AUTOSAVE,
                $request->user()?->id,
                true,
            );
        } catch (StudioLockConflictException $exception) {
            return $this->lockConflictResponse($exception);
        }

        return response()->json([
            'message' => 'تم استرجاع النسخة بنجاح',
            'restored_content' => $result['node']->content_html,
            'version_number' => $revision->version_number,
        ]);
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

    /**
     * استئناف العمل بمجرد الدخول: /resume
     */
    public function resume(Request $request)
    {
        $user = $request->user();

        if ($user && $user->last_studio_type && $user->last_studio_slug) {
            return redirect()->route('studio.show', [
                'type' => $user->last_studio_type,
                'slug' => $user->last_studio_slug,
                'childId' => $user->last_studio_child_id,
            ]);
        }

        // Fallback: Check if we have any recently updated content
        $book = Book::first();

        if ($book) {
            return redirect()->route('studio.show', ['type' => EntityType::BOOK->value, 'slug' => $book->slug]);
        }

        return redirect()->route('superadmin.dashboard');
    }

    /**
     * تراجع عن نسخة سابقة بالاعتماد على ترتيب مصفوفة versions.
     *
     * @deprecated استخدم restoreVersionByNumber مع رقم الإصدار المستقر.
     */
    public function restoreVersion(Request $request, string $type, string $slug, string $childId, int $versionIndex)
    {
        $request->validate([
            'lock_token' => 'nullable|string|max:100',
        ]);

        $entityType = EntityType::tryFrom($type);
        if (! $entityType) {
            abort(404, 'Invalid entity type');
        }

        $parent = $this->resolveParentEntity($entityType, $slug);
        if (! $parent) {
            abort(404);
        }
        Gate::authorize('update', $parent);

        $node = $parent->nodes()->where('id', $childId)->firstOrFail();
        $versions = $node->versions ?? [];

        if (! isset($versions[$versionIndex])) {
            return response()->json(['error' => 'Version not found'], 404);
        }

        $versionNumber = (int) $versions[$versionIndex]['version_number'];

        $response = $this->restoreVersionByNumber($request, $type, $slug, $childId, $versionNumber);

        if ($response->getStatusCode() !== 200) {
            return $response;
        }

        return response()->json([
            'message' => 'تم استرجاع النسخة بنجاح',
            'restored_content' => $response->getData(true)['restored_content'],
        ]);
    }

    protected function getForeignKey(EntityType $type): string
    {
        return 'entity_id';
    }

    protected function getContentModelClass(EntityType $type): string
    {
        return ContentNode::class;
    }

    protected function resolveEntity(EntityType $type, string $slug): Entity
    {
        $entityModel = $type->modelClass();
        $node = ContentNode::where('slug', $slug)->firstOrFail();
        $entity = $entityModel::findOrFail($node->entity_id);
        $entity->load('children');

        return $entity;
    }

    private function findChildNode(Entity $parent, string $childId): ?ContentNode
    {
        if (Str::isUuid($childId)) {
            $node = $parent->nodes()->where('id', $childId)->first();

            if ($node !== null) {
                return $node;
            }
        }

        return $parent->nodes()->where('slug', $childId)->first();
    }

    protected function resolveParentEntity(EntityType $type, string $slug)
    {
        $modelClass = $type->modelClass();

        return $modelClass::where('slug', $slug)->first();
    }
}

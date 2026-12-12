<?php

namespace App\Services\Studio;

use App\Exceptions\StudioLockConflictException;
use App\Models\ContentNode;
use App\Models\NodeRevision;
use App\Services\Content\HtmlSanitizer;
use Illuminate\Support\Facades\DB;

/**
 * حفظ محتوى عقدة الاستوديو داخل معاملة واحدة: التحقق من القفل، تحديث المحتوى
 * والإحصاءات والبصمة، ثم إنشاء مراجعة كبرى عند نقطة حفظ معتمدة (ADR-005 و3.8 و4.5.1).
 */
class NodeSaveService
{
    public const SAVE_MODE_AUTOSAVE = 'autosave';

    public const SAVE_MODE_MILESTONE = 'milestone';

    private const WORDS_PER_MINUTE = 200;

    public function __construct(
        private NodeRevisionService $revisionService,
        private StudioLockService $lockService,
        private ?HtmlSanitizer $htmlSanitizer = null,
    ) {}

    /**
     * حفظ محتوى عقدة مع إعادة العقدة المحدثة والمراجعة المنشأة إن وجدت.
     *
     * @param  array<string, mixed>  $payload
     * @return array{node: ContentNode, revision: NodeRevision|null}
     *
     * @throws StudioLockConflictException
     */
    public function save(
        ContentNode $node,
        array $payload,
        ?string $lockToken,
        string $saveMode,
        ?string $userId,
        bool $requireLock = false
    ): array {
        return DB::transaction(function () use ($node, $payload, $lockToken, $saveMode, $userId, $requireLock): array {
            $lockedNode = ContentNode::query()
                ->whereKey($node->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($requireLock && $lockToken === null) {
                throw new StudioLockConflictException(message: 'lock_token مطلوب لحفظ هذه العقدة.');
            }

            if ($lockToken !== null) {
                if ($userId === null) {
                    throw new StudioLockConflictException;
                }

                $this->lockService->assertHeld((string) $lockedNode->getKey(), $userId, $lockToken);
            }

            $hasContentHtml = $this->hasPayloadKey($payload, ['content_html', 'html_content', 'content']);
            $hasContentJson = $this->hasPayloadKey($payload, ['content_json', 'json_content', 'content_blocks']);
            $contentHtml = $this->extractContentHtml($payload);
            $contentJson = $this->extractContentJson($payload);

            if ($hasContentHtml && $contentHtml !== null) {
                $contentHtml = ($this->htmlSanitizer ?? app(HtmlSanitizer::class))->sanitize($contentHtml);
            }

            $plainText = $this->resolvePlainText(
                $payload,
                $hasContentJson,
                $contentJson,
                $hasContentHtml,
                $contentHtml,
                $lockedNode,
            );
            $wordCount = $this->countWords($plainText);
            $charCount = mb_strlen($plainText, 'UTF-8');
            $readingTimeMinutes = $wordCount === 0 ? 0 : (int) ceil($wordCount / self::WORDS_PER_MINUTE);

            $metadata = is_array($lockedNode->metadata) ? $lockedNode->metadata : [];

            if (array_key_exists('footnotes', $payload)) {
                $metadata['footnotes'] = is_array($payload['footnotes']) ? $payload['footnotes'] : [];
            }

            ContentNode::query()->whereKey($lockedNode->getKey())->update([
                'content_html' => $hasContentHtml ? $contentHtml : $lockedNode->content_html,
                'content_json' => $this->encodeContentJson($hasContentJson ? $contentJson : $lockedNode->content_json),
                'metadata' => $metadata,
                'plain_text' => $plainText,
                'word_count' => $wordCount,
                'char_count' => $charCount,
                'reading_time_minutes' => $readingTimeMinutes,
                'content_hash' => hash('sha256', $plainText),
                'is_manually_edited' => true,
                'last_editor_id' => $userId,
                'updated_at' => now(),
            ]);

            $lockedNode->refresh();

            $revision = $saveMode === self::SAVE_MODE_MILESTONE
                ? $this->revisionService->createMilestone($lockedNode, $this->extractSummary($payload), $userId)
                : null;

            return [
                'node' => $lockedNode,
                'revision' => $revision,
            ];
        });
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  array<int, string>  $keys
     */
    private function hasPayloadKey(array $payload, array $keys): bool
    {
        foreach ($keys as $key) {
            if (array_key_exists($key, $payload)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function extractContentHtml(array $payload): ?string
    {
        $contentHtml = $payload['content_html'] ?? $payload['html_content'] ?? $payload['content'] ?? null;

        return $contentHtml === null ? null : (string) $contentHtml;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function extractContentJson(array $payload): mixed
    {
        return $payload['content_json'] ?? $payload['json_content'] ?? $payload['content_blocks'] ?? null;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function resolvePlainText(
        array $payload,
        bool $hasContentJson,
        mixed $contentJson,
        bool $hasContentHtml,
        ?string $contentHtml,
        ContentNode $node
    ): string {
        if (array_key_exists('plain_text', $payload) && $payload['plain_text'] !== null) {
            return (string) $payload['plain_text'];
        }

        if ($hasContentJson && $contentJson !== null) {
            return $this->extractTextFromJson($contentJson);
        }

        if ($hasContentHtml && $contentHtml !== null) {
            return trim(strip_tags($contentHtml));
        }

        return (string) ($node->plain_text ?? '');
    }

    /**
     * استخراج النص من شجرة Tiptap AST بالاجتياز البنيوي (ADR-006).
     */
    private function extractTextFromJson(mixed $contentJson): string
    {
        if (is_string($contentJson)) {
            $decoded = json_decode($contentJson, true);

            if (json_last_error() === JSON_ERROR_NONE) {
                $contentJson = $decoded;
            } else {
                return trim($contentJson);
            }
        }

        $segments = [];
        $this->collectTextSegments($contentJson, $segments);
        $plainText = implode(' ', $segments);

        return trim((string) preg_replace('/\s+/u', ' ', $plainText));
    }

    /**
     * @param  array<int, string>  $segments
     */
    private function collectTextSegments(mixed $node, array &$segments): void
    {
        if (is_string($node)) {
            $text = trim($node);

            if ($text !== '') {
                $segments[] = $text;
            }

            return;
        }

        if (! is_array($node)) {
            return;
        }

        if (array_key_exists('text', $node)) {
            $this->collectTextSegments($node['text'], $segments);

            return;
        }

        if (array_key_exists('content', $node)) {
            $this->collectTextSegments($node['content'], $segments);

            return;
        }

        if (! array_is_list($node)) {
            return;
        }

        foreach ($node as $child) {
            $this->collectTextSegments($child, $segments);
        }
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function extractSummary(array $payload): ?string
    {
        $summary = $payload['summary'] ?? $payload['change_summary'] ?? null;

        return $summary === null ? null : (string) $summary;
    }

    private function encodeContentJson(mixed $contentJson): ?string
    {
        if ($contentJson === null || $contentJson === '') {
            return null;
        }

        if (is_string($contentJson)) {
            return $contentJson;
        }

        return json_encode(
            $contentJson,
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR
        );
    }

    private function countWords(string $plainText): int
    {
        $words = preg_split('/\s+/u', trim($plainText), -1, PREG_SPLIT_NO_EMPTY);

        return $words === false ? 0 : count($words);
    }
}

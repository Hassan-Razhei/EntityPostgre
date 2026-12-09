<?php

namespace App\Ai\Tools;

use App\Models\Audio;
use App\Models\Book;
use App\Models\ContentNode;
use App\Models\Manuscript;
use App\Models\User;
use App\Models\Video;
use App\Services\AiAccessService;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Collection;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;
use Stringable;

class ReadContentNodeTool implements Tool
{
    public function __construct(
        protected ?User $user = null,
    ) {}

    public function description(): Stringable|string
    {
        return 'قراءة النص الكامل أو مقتطف من فصل أو لوحة مخطوطة أو مقطع صوتي/مرئي (ContentNode) عبر معرّف العقدة أو عبر نوع الكيان وslug العقدة.';
    }

    public function handle(Request $request): Stringable|string
    {
        $nodeId = trim((string) ($request['node_id'] ?? ''));
        $entityType = strtolower(trim((string) ($request['entity_type'] ?? '')));
        $entitySlug = trim((string) ($request['entity_slug'] ?? ''));
        $nodeSlug = trim((string) ($request['node_slug'] ?? ''));
        $maxChars = max(200, min((int) ($request['max_chars'] ?? 4000), 8000));

        $access = app(AiAccessService::class);
        $query = $access->scopeVisibleNodes(ContentNode::query(), $this->user)
            ->with(['parent:id,title,slug', 'children:id,parent_id,title,slug,type,order']);

        /** @var ContentNode|null $node */
        $node = null;

        if ($nodeId !== '' && preg_match('/^[0-9a-f\-]{36}$/i', $nodeId)) {
            $node = $query->where('id', $nodeId)->first();
        } elseif ($entityType !== '' && $entitySlug !== '' && $nodeSlug !== '') {
            $modelClass = match ($entityType) {
                'book' => Book::class,
                'manuscript' => Manuscript::class,
                'audio' => Audio::class,
                'video' => Video::class,
                default => null,
            };

            if ($modelClass === null) {
                return json_encode(['error' => 'نوع الكيان غير صالح.'], JSON_UNESCAPED_UNICODE);
            }

            $entity = $access->scopeVisibleEntities($modelClass::query(), $this->user)
                ->where('slug', $entitySlug)
                ->first();

            if ($entity === null) {
                return json_encode(['error' => 'الكيان غير موجود أو غير مصرح بالوصول إليه.'], JSON_UNESCAPED_UNICODE);
            }

            $node = $query->where('entity_type', $entity->getMorphClass())
                ->where('entity_id', $entity->getKey())
                ->where('slug', $nodeSlug)
                ->first();
        } else {
            return json_encode(['error' => 'يجب تمرير node_id أو (entity_type و entity_slug و node_slug).'], JSON_UNESCAPED_UNICODE);
        }

        if ($node === null) {
            return json_encode(['error' => 'العقدة غير موجودة أو غير مصرح بالوصول إليها.'], JSON_UNESCAPED_UNICODE);
        }

        $rawText = trim((string) ($node->plain_text ?? strip_tags((string) $node->getAttribute('content_html'))));
        $totalLength = mb_strlen($rawText);
        $truncated = $totalLength > $maxChars;
        $text = $truncated ? mb_substr($rawText, 0, $maxChars) : $rawText;

        /** @var ContentNode|null $parent */
        $parent = $node->getRelationValue('parent');
        /** @var Collection<int, ContentNode> $children */
        $children = $node->getRelationValue('children');

        return json_encode([
            'id' => $node->getAttribute('id'),
            'title' => $node->getAttribute('title'),
            'slug' => $node->getAttribute('slug'),
            'type' => $node->getAttribute('type'),
            'folio_number' => $node->getAttribute('folio_number'),
            'page_number' => $node->getAttribute('page_number'),
            'start_time' => $node->getAttribute('start_time'),
            'end_time' => $node->getAttribute('end_time'),
            'is_manually_edited' => (bool) $node->getAttribute('is_manually_edited'),
            'parent' => $parent ? [
                'id' => $parent->getAttribute('id'),
                'title' => $parent->getAttribute('title'),
                'slug' => $parent->slug,
            ] : null,
            'children' => $children->map(fn (ContentNode $c) => [
                'id' => $c->getAttribute('id'),
                'title' => $c->getAttribute('title'),
                'slug' => $c->getAttribute('slug'),
                'type' => $c->getAttribute('type'),
            ])->values(),
            'total_length' => $totalLength,
            'truncated' => $truncated,
            'text' => $text,
        ], JSON_UNESCAPED_UNICODE);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'node_id' => $schema->string()->description('معرّف العقدة UUID إن وُجد.'),
            'entity_type' => $schema->string()->description('نوع الكيان عند البحث بالـ slug: book أو manuscript أو audio أو video.'),
            'entity_slug' => $schema->string()->description('الـ slug الخاص بالكيان الأب.'),
            'node_slug' => $schema->string()->description('الـ slug الخاص بالعقدة المطلوبة.'),
            'max_chars' => $schema->integer()->description('الحد الأقصى للأحرف المسترجعة (200 إلى 8000، الافتراضي 4000).'),
        ];
    }
}

<?php

namespace App\Ai\Tools;

use App\Models\Audio;
use App\Models\Author;
use App\Models\Book;
use App\Models\Category;
use App\Models\ContentNode;
use App\Models\Entity;
use App\Models\Manuscript;
use App\Models\Tag;
use App\Models\User;
use App\Models\Video;
use App\Services\AiAccessService;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Collection;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;
use Stringable;

class GetEntityDetailsTool implements Tool
{
    public function __construct(
        protected ?User $user = null,
    ) {}

    public function description(): Stringable|string
    {
        return 'جلب البيانات الوصفية الكاملة والمؤلفين والتصنيفات وشجرة المحتوى (عناوين الفصول أو اللوحات أو المقاطع) لكتاب أو مخطوطة أو صوت أو فيديو محدد.';
    }

    public function handle(Request $request): Stringable|string
    {
        $type = strtolower(trim((string) $request['type']));
        $identifier = trim((string) $request['identifier']);

        $modelClass = match ($type) {
            'book' => Book::class,
            'manuscript' => Manuscript::class,
            'audio' => Audio::class,
            'video' => Video::class,
            default => null,
        };

        if ($modelClass === null || $identifier === '') {
            return json_encode(['error' => 'نوع الكيان أو المعرف غير صالح.'], JSON_UNESCAPED_UNICODE);
        }

        /** @var Entity|null $entity */
        $entity = $modelClass::query()
            ->where('slug', $identifier)
            ->orWhere(function ($q) use ($identifier) {
                if (preg_match('/^[0-9a-f\-]{36}$/i', $identifier)) {
                    $q->where('id', $identifier);
                } else {
                    $q->whereRaw('1 = 0');
                }
            })
            ->first();

        if ($entity === null) {
            return json_encode(['error' => 'لم يتم العثور على المادة المطلوبة.'], JSON_UNESCAPED_UNICODE);
        }

        $access = app(AiAccessService::class);

        if (! $access->canViewEntity($this->user, $entity)) {
            return json_encode(['error' => 'غير مصرح بالوصول إلى هذه المادة الأرشيفية.'], JSON_UNESCAPED_UNICODE);
        }

        $relations = ['authors', 'categories', 'tags'];
        if ($entity instanceof Book) {
            $relations[] = 'topics';
        }
        $entity->load($relations);

        $nodes = $entity->nodes()
            ->select(['id', 'parent_id', 'type', 'title', 'slug', 'order', 'metadata'])
            ->limit(100)
            ->get()
            ->map(function (ContentNode $node): array {
                return [
                    'id' => $node->getAttribute('id'),
                    'parent_id' => $node->getAttribute('parent_id'),
                    'type' => $node->getAttribute('type'),
                    'title' => $node->getAttribute('title'),
                    'slug' => $node->getAttribute('slug'),
                    'order' => $node->getAttribute('order'),
                    'folio_number' => $node->getAttribute('folio_number'),
                    'start_time' => $node->getAttribute('start_time'),
                    'end_time' => $node->getAttribute('end_time'),
                ];
            });

        /** @var Collection<int, Author> $authors */
        $authors = $entity->getRelationValue('authors');
        /** @var Collection<int, Category> $categories */
        $categories = $entity->getRelationValue('categories');
        /** @var Collection<int, Tag> $tags */
        $tags = $entity->getRelationValue('tags');

        $payload = [
            'id' => $entity->id,
            'type' => $type,
            'title' => $entity->title,
            'slug' => $entity->slug,
            'description' => $entity->getAttribute('description'),
            'authors' => $authors->map(fn (Author $a) => [
                'name' => $a->name,
                'madhab' => $a->getAttribute('madhab'),
                'century_lived' => $a->getAttribute('century_lived'),
                'original_region' => $a->getAttribute('original_region'),
            ])->values(),
            'categories' => $categories->pluck('name')->values(),
            'tags' => $tags->pluck('name')->values(),
            'topics' => $entity instanceof Book ? $entity->topics()->pluck('name')->values() : [],
            'toc' => $nodes,
        ];

        if ($access->canViewUnpublished($this->user)) {
            $payload['status'] = $entity->getAttribute('status');
        }

        if ($entity instanceof Manuscript) {
            $payload['manuscript_meta'] = [
                'catalog_number' => $entity->getAttribute('catalog_number'),
                'scribe' => $entity->getAttribute('scribe'),
                'copy_date' => $entity->getAttribute('copy_date'),
                'script_type' => $entity->getAttribute('script_type'),
                'century' => $entity->getAttribute('manuscript_century_label'),
                'is_autograph' => (bool) $entity->getAttribute('is_autograph'),
                'pages' => $entity->getAttribute('pages'),
                'location' => $entity->getAttribute('location'),
            ];
        } elseif ($entity instanceof Book) {
            $payload['isbn'] = $entity->isbn;
        } else {
            $payload['media_meta'] = [
                'duration_ms' => $entity->getAttribute('duration_ms'),
                'format' => $entity->getAttribute('format'),
            ];
        }

        return json_encode($payload, JSON_UNESCAPED_UNICODE);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'type' => $schema->string()
                ->description('نوع الكيان: book أو manuscript أو audio أو video.')
                ->required(),
            'identifier' => $schema->string()
                ->description('الرابط المختصر (slug) أو المعرّف (UUID) للكيان.')
                ->required(),
        ];
    }
}

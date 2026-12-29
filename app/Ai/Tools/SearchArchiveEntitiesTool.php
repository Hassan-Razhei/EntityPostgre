<?php

namespace App\Ai\Tools;

use App\Models\Audio;
use App\Models\Book;
use App\Models\Manuscript;
use App\Models\User;
use App\Models\Video;
use App\Services\AiAccessService;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Str;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;
use Stringable;

class SearchArchiveEntitiesTool implements Tool
{
    public function __construct(
        protected ?User $user = null,
    ) {}

    public function description(): Stringable|string
    {
        return 'البحث في أرشيف الكتب والمخطوطات والصوتيات والمرئيات حسب العنوان أو الوصف أو الرقم التصنيفي، مع الالتزام بصلاحيات المستخدم.';
    }

    public function handle(Request $request): Stringable|string
    {
        $queryTerm = trim((string) $request['query']);
        $type = strtolower(trim((string) ($request['type'] ?? 'all')));
        $limit = max(1, min((int) ($request['limit'] ?? 5), 15));

        if ($queryTerm === '') {
            return json_encode(['error' => 'يرجى تمرير عبارة بحث غير فارغة.'], JSON_UNESCAPED_UNICODE);
        }

        $models = match ($type) {
            'book' => ['book' => Book::class],
            'manuscript' => ['manuscript' => Manuscript::class],
            'audio' => ['audio' => Audio::class],
            'video' => ['video' => Video::class],
            default => [
                'book' => Book::class,
                'manuscript' => Manuscript::class,
                'audio' => Audio::class,
                'video' => Video::class,
            ],
        };

        $access = app(AiAccessService::class);
        $canSeeStatus = $access->canViewUnpublished($this->user);
        $results = [];

        foreach ($models as $entityType => $modelClass) {
            $query = $access->scopeVisibleEntities($modelClass::query(), $this->user);

            $query->where(function ($q) use ($queryTerm, $entityType) {
                $q->where('title', 'ilike', "%{$queryTerm}%")
                    ->orWhere('description', 'ilike', "%{$queryTerm}%");

                if ($entityType === 'book') {
                    $q->orWhere('isbn', 'ilike', "%{$queryTerm}%");
                } elseif ($entityType === 'manuscript') {
                    $q->orWhere('catalog_number', 'ilike', "%{$queryTerm}%")
                        ->orWhere('work_code', 'ilike', "%{$queryTerm}%")
                        ->orWhere('copy_symbol', 'ilike', "%{$queryTerm}%");
                } else {
                    $q->orWhere('event_code', 'ilike', "%{$queryTerm}%")
                        ->orWhere('copy_symbol', 'ilike', "%{$queryTerm}%");
                }
            });

            $items = $query->limit($limit)->get();

            foreach ($items as $item) {
                $entry = [
                    'id' => $item->id,
                    'type' => $entityType,
                    'title' => $item->title,
                    'slug' => $item->slug,
                    'excerpt' => $item->description ? Str::limit(strip_tags($item->description), 180) : null,
                ];

                if ($canSeeStatus) {
                    $entry['status'] = $item->status;
                }

                $results[] = $entry;

                if (count($results) >= $limit) {
                    break 2;
                }
            }
        }

        return json_encode([
            'count' => count($results),
            'results' => $results,
        ], JSON_UNESCAPED_UNICODE);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'query' => $schema->string()
                ->description('كلمة أو عبارة البحث في العنوان أو الوصف أو الرقم التصنيفي.')
                ->required(),
            'type' => $schema->string()
                ->description('نوع الكيان: all أو book أو manuscript أو audio أو video. الافتراضي all.'),
            'limit' => $schema->integer()
                ->description('الحد الأقصى للنتائج من 1 إلى 15. الافتراضي 5.'),
        ];
    }
}

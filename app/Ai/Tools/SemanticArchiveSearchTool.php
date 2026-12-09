<?php

namespace App\Ai\Tools;

use App\Models\Audio;
use App\Models\Book;
use App\Models\Manuscript;
use App\Models\User;
use App\Models\Video;
use App\Services\Ai\Rag\HybridRagSearchService;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;
use Stringable;

class SemanticArchiveSearchTool implements Tool
{
    public function __construct(
        protected ?User $user = null,
    ) {}

    public function description(): Stringable|string
    {
        return 'البحث الدلالي والنصي الهجين داخل متون ومحتوى الكتب والمخطوطات والتفريغات الصوتية والمرئية للعثور على الفقرات ذات الصلة بالمعنى أو اللفظ.';
    }

    public function handle(Request $request): Stringable|string
    {
        $query = trim((string) $request['query']);
        $entityType = strtolower(trim((string) ($request['entity_type'] ?? '')));
        $entitySlug = trim((string) ($request['entity_slug'] ?? ''));
        $limit = max(1, min((int) ($request['limit'] ?? 5), 10));

        if ($query === '') {
            return json_encode(['error' => 'يرجى تمرير سؤال أو عبارة بحث غير فارغة.'], JSON_UNESCAPED_UNICODE);
        }

        $scopeEntity = null;
        if ($entityType !== '' && $entitySlug !== '') {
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

            $scopeEntity = $modelClass::where('slug', $entitySlug)->first();
            if ($scopeEntity === null) {
                return json_encode(['error' => 'لم يتم العثور على الكيان المحدد.'], JSON_UNESCAPED_UNICODE);
            }
        }

        $results = app(HybridRagSearchService::class)->search(
            query: $query,
            user: $this->user,
            scopeEntity: $scopeEntity,
            limit: $limit,
        );

        return json_encode([
            'count' => $results->count(),
            'results' => $results->values()->all(),
        ], JSON_UNESCAPED_UNICODE);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'query' => $schema->string()
                ->description('السؤال أو الموضوع أو العبارة المطلوب البحث عنها داخل نصوص الكتب والمخطوطات.')
                ->required(),
            'entity_type' => $schema->string()
                ->description('اختياري لتقييد البحث في كيان محدد: book أو manuscript أو audio أو video.'),
            'entity_slug' => $schema->string()
                ->description('اختياري: الـ slug للكيان المراد حصر البحث داخله.'),
            'limit' => $schema->integer()
                ->description('الحد الأقصى للمقاطع المسترجعة (1 إلى 10، الافتراضي 5).'),
        ];
    }
}

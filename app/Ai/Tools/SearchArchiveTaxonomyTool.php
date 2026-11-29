<?php

namespace App\Ai\Tools;

use App\Models\Author;
use App\Models\Category;
use App\Models\Tag;
use App\Models\Topic;
use App\Models\User;
use App\Services\AiAccessService;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Model;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;
use Stringable;

class SearchArchiveTaxonomyTool implements Tool
{
    public function __construct(
        protected ?User $user = null,
    ) {}

    public function description(): Stringable|string
    {
        return 'البحث عن المؤلفين (بالاسم أو المذهب أو الإقليم أو القرن) أو التصنيفات أو المواضيع أو الوسوم، مع عرض الأعمال المرئية للمستخدم فقط.';
    }

    public function handle(Request $request): Stringable|string
    {
        $kind = strtolower(trim((string) $request['kind']));
        $queryTerm = trim((string) $request['query']);
        $limit = max(1, min((int) ($request['limit'] ?? 5), 15));

        if ($queryTerm === '') {
            return json_encode(['error' => 'يرجى تمرير عبارة بحث غير فارغة.'], JSON_UNESCAPED_UNICODE);
        }

        $access = app(AiAccessService::class);

        if ($kind === 'author') {
            $authors = Author::query()
                ->where(function ($q) use ($queryTerm) {
                    $q->where('full_name', 'ilike', "%{$queryTerm}%")
                        ->orWhere('famous_name', 'ilike', "%{$queryTerm}%")
                        ->orWhere('madhab', 'ilike', "%{$queryTerm}%")
                        ->orWhere('original_region', 'ilike', "%{$queryTerm}%");
                })
                ->limit($limit)
                ->get();

            $results = [];
            /** @var Author $author */
            foreach ($authors as $author) {
                $books = $access->scopeVisibleEntities($author->books()->getQuery(), $this->user)
                    ->limit(5)
                    ->get(['books.id', 'books.title', 'books.slug']);
                $manuscripts = $access->scopeVisibleEntities($author->manuscripts()->getQuery(), $this->user)
                    ->limit(5)
                    ->get(['manuscripts.id', 'manuscripts.title', 'manuscripts.slug']);

                $visibleBooks = [];
                /** @var Model $b */
                foreach ($books as $b) {
                    $visibleBooks[] = [
                        'title' => $b->getAttribute('title'),
                        'slug' => $b->getAttribute('slug'),
                    ];
                }

                $visibleManuscripts = [];
                /** @var Model $m */
                foreach ($manuscripts as $m) {
                    $visibleManuscripts[] = [
                        'title' => $m->getAttribute('title'),
                        'slug' => $m->getAttribute('slug'),
                    ];
                }

                $results[] = [
                    'id' => $author->id,
                    'name' => $author->name,
                    'madhab' => $author->getAttribute('madhab'),
                    'original_region' => $author->getAttribute('original_region'),
                    'century_hijri' => $author->getAttribute('century_hijri'),
                    'visible_works' => [
                        'books' => $visibleBooks,
                        'manuscripts' => $visibleManuscripts,
                    ],
                ];
            }

            return json_encode(['kind' => 'author', 'count' => count($results), 'results' => $results], JSON_UNESCAPED_UNICODE);
        }

        $modelClass = match ($kind) {
            'category' => Category::class,
            'topic' => Topic::class,
            'tag' => Tag::class,
            default => null,
        };

        if ($modelClass === null) {
            return json_encode(['error' => 'نوع التصنيف يجب أن يكون author أو category أو topic أو tag.'], JSON_UNESCAPED_UNICODE);
        }

        $items = $modelClass::query()
            ->where('name', 'ilike', "%{$queryTerm}%")
            ->limit($limit)
            ->get();

        $results = [];
        /** @var Category|Topic|Tag $item */
        foreach ($items as $item) {
            $booksQuery = $item->books()->getQuery();
            $visibleBooksRows = $access->scopeVisibleEntities($booksQuery, $this->user)
                ->limit(5)
                ->get(['books.id', 'books.title', 'books.slug']);

            $visibleBooks = [];
            /** @var Model $b */
            foreach ($visibleBooksRows as $b) {
                $visibleBooks[] = [
                    'title' => $b->getAttribute('title'),
                    'slug' => $b->getAttribute('slug'),
                ];
            }

            $results[] = [
                'id' => $item->getAttribute('id'),
                'kind' => $kind,
                'name' => $item->getAttribute('name'),
                'slug' => $item->getAttribute('slug'),
                'visible_books' => $visibleBooks,
            ];
        }

        return json_encode(['kind' => $kind, 'count' => count($results), 'results' => $results], JSON_UNESCAPED_UNICODE);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'kind' => $schema->string()
                ->description('نوع البحث: author أو category أو topic أو tag.')
                ->required(),
            'query' => $schema->string()
                ->description('اسم المؤلف أو المذهب أو التصنيف أو الموضوع أو الوسم.')
                ->required(),
            'limit' => $schema->integer()
                ->description('الحد الأقصى للنتائج من 1 إلى 15. الافتراضي 5.'),
        ];
    }
}

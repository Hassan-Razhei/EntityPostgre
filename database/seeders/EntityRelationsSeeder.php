<?php

namespace Database\Seeders;

use App\Models\Audio;
use App\Models\Book;
use App\Models\Category;
use App\Models\Collection;
use App\Models\Manuscript;
use App\Models\Series;
use App\Models\Tag;
use App\Models\Video;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;

/**
 * ربط الجسور البوليمورفية: الوسوم والتصنيفات والمجموعات والسلاسل بالأصول.
 * يُبذر بشكل متكرر آمن (syncWithoutDetaching).
 */
class EntityRelationsSeeder extends Seeder
{
    /** بذرة ثابتة لضمان تكرارية النتيجة بين التشغيلات. */
    private const RANDOM_SEED = 20261130;

    private const TAGS_PER_ENTITY = [1, 3];

    private const CATEGORIES_PER_ENTITY = [1, 2];

    public function run(): void
    {
        mt_srand(self::RANDOM_SEED);

        $tags = Tag::query()->pluck('id');
        $categories = Category::query()->pluck('id');
        $collections = Collection::query()->pluck('id');
        $series = Series::query()->pluck('id');

        if ($tags->isEmpty() || $categories->isEmpty()) {
            $this->command?->warn('تعذّر ربط الجسور: الوسوم أو التصنيفات غير مبذورة.');

            return;
        }

        $targets = [
            Book::class => 80,
            Manuscript::class => 30,
            Audio::class => 30,
            Video::class => 30,
        ];

        $stats = ['tags' => 0, 'categories' => 0, 'collections' => 0, 'series' => 0];

        foreach ($targets as $modelClass => $limit) {
            $index = 0;

            /** @var Model $model */
            foreach ($modelClass::query()->orderBy('id')->limit($limit)->get() as $entity) {
                $index++;

                if (! $entity->tags()->exists()) {
                    $tagIds = $tags->values()->shuffle()->take(mt_rand(...self::TAGS_PER_ENTITY))->all();
                    $entity->tags()->syncWithoutDetaching($tagIds);
                    $stats['tags'] += count($tagIds);
                }

                if (! $entity->categories()->exists()) {
                    $categoryIds = $categories->values()->shuffle()->take(mt_rand(...self::CATEGORIES_PER_ENTITY))->all();
                    $entity->categories()->syncWithoutDetaching($categoryIds);
                    $stats['categories'] += count($categoryIds);
                }

                // اختيار حتمي (لا عشوائي) حتى يكون البذر متكرراً بلا تراكم
                if ($collections->isNotEmpty() && $index % 3 === 0 && ! $entity->collections()->exists()) {
                    $entity->collections()->syncWithoutDetaching([$collections->values()[$index % $collections->count()]]);
                    $stats['collections']++;
                }

                if ($series->isNotEmpty() && $index % 5 === 0 && ! $entity->series()->exists()) {
                    $entity->series()->syncWithoutDetaching([$series->values()[$index % $series->count()]]);
                    $stats['series']++;
                }
            }
        }

        $this->command?->info(sprintf(
            'Linked pivots — tags:%d, categories:%d, collections:%d, series:%d',
            $stats['tags'],
            $stats['categories'],
            $stats['collections'],
            $stats['series']
        ));
    }
}

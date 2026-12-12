<?php

namespace App\Console\Commands;

use App\Jobs\Ai\IndexEntityArchiveJob;
use App\Models\Audio;
use App\Models\Book;
use App\Models\Manuscript;
use App\Models\Video;
use App\Services\Ai\Rag\ArchiveIndexingService;
use Illuminate\Console\Command;

class AiIndexArchiveCommand extends Command
{
    protected $signature = 'ai:index-archive
                            {type? : نوع الكيان (book, manuscript, audio, video)}
                            {--slug= : فهرسة كيان محدد بالـ slug}
                            {--sync : التنفيذ المباشر بدلاً من إرساله للطابور}
                            {--force : إعادة توليد التضمين حتى لو لم يتغير المحتوى}';

    protected $description = 'فهرسة محتوى الأرشيف دلالياً (Embeddings + tsvector) عبر الطابور أو بشكل مباشر';

    public function handle(ArchiveIndexingService $indexingService): int
    {
        $type = $this->argument('type');
        $slug = $this->option('slug');
        $sync = (bool) $this->option('sync');
        $force = (bool) $this->option('force');

        $models = match ($type) {
            'book' => ['book' => Book::class],
            'manuscript' => ['manuscript' => Manuscript::class],
            'audio' => ['audio' => Audio::class],
            'video' => ['video' => Video::class],
            null, '' => [
                'book' => Book::class,
                'manuscript' => Manuscript::class,
                'audio' => Audio::class,
                'video' => Video::class,
            ],
            default => null,
        };

        if ($models === null) {
            $this->error('نوع الكيان غير صالح. استخدم: book, manuscript, audio, video');

            return self::FAILURE;
        }

        $queued = 0;
        $indexedChunks = 0;

        foreach ($models as $key => $modelClass) {
            $query = $modelClass::query()->when($slug, fn ($q) => $q->where('slug', $slug));

            $query->chunk(50, function ($entities) use ($sync, $force, $indexingService, &$queued, &$indexedChunks) {
                foreach ($entities as $entity) {
                    if ($sync) {
                        $indexedChunks += $indexingService->indexEntity($entity, $force);
                    } else {
                        IndexEntityArchiveJob::dispatch($entity->getMorphClass(), $entity->getKey(), $force);
                        $queued++;
                    }
                }
            });
        }

        if ($sync) {
            $this->info("تمت الفهرسة المباشرة لعدد {$indexedChunks} مقطع.");
        } else {
            $this->info("تمت جدولة {$queued} كيان للفهرسة في طابور الذكاء الاصطناعي.");
        }

        return self::SUCCESS;
    }
}

<?php

namespace App\Console\Commands;

use App\Services\Studio\StudioLockService;
use Illuminate\Console\Command;

class CleanupStudioLocks extends Command
{
    /**
     * اسم الأمر.
     *
     * @var string
     */
    protected $signature = 'studio:cleanup-locks';

    /**
     * وصف الأمر.
     *
     * @var string
     */
    protected $description = 'حذف أقفال الاستوديو المنتهية وأقفال المستخدمين غير الموجودين (ADR-013)';

    public function __construct(private StudioLockService $studioLockService)
    {
        parent::__construct();
    }

    /**
     * تنفيذ تنظيف أقفال الاستوديو.
     */
    public function handle(): int
    {
        $deletedCount = $this->studioLockService->cleanup();

        $this->info("الأقفال المحذوفة: {$deletedCount}");

        return self::SUCCESS;
    }
}

<?php

namespace App\Console\Commands;

use App\Services\Quran\QuranDataImporter;
use Illuminate\Console\Command;
use Throwable;

class ImportQuranData extends Command
{
    /**
     * @var string
     */
    protected $signature = 'quran:import
                            {--check : التحقق من المصدر دون كتابة إلى قاعدة البيانات}
                            {--path= : مسار مجلد ملفات المصدر}';

    /**
     * @var string
     */
    protected $description = 'استيراد نصوص القرآن وبياناته من ملفات Tanzil الخام إلى جداول القرآن';

    public function handle(QuranDataImporter $importer): int
    {
        $path = $this->option('path') ?: database_path('data/quran');

        try {
            $counts = $this->option('check')
                ? $importer->check($path)
                : $importer->import($path);
        } catch (Throwable $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->info(
            "السور: {$counts['surahs']} | الآيات: {$counts['ayahs']} | السجدات: {$counts['sajdahs']}",
        );

        if ($this->option('check')) {
            $this->info('التحقق ناجح؛ لم تتم الكتابة إلى قاعدة البيانات.');
        }

        return self::SUCCESS;
    }
}

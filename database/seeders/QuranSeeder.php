<?php

namespace Database\Seeders;

use App\Services\Quran\QuranDataImporter;
use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * بذر السجل المعياري للقرآن الكريم من ملفات Tanzil الخام.
 *
 * - quran_surahs: 114 سورة من quran-data.xml.
 * - quran_ayahs: 6236 آية من quran-uthmani.txt وquran-simple.txt.
 * - عند غياب المصدر أو فشل التحقق: تحذير بلا استيراد جزئي.
 */
class QuranSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        try {
            $counts = app(QuranDataImporter::class)->import(database_path('data/quran'));
        } catch (RuntimeException $exception) {
            $this->command?->warn($exception->getMessage());

            return;
        }

        $this->command?->info(
            "Seeded {$counts['surahs']} surahs and {$counts['ayahs']} ayahs ({$counts['sajdahs']} sajdahs).",
        );
    }
}

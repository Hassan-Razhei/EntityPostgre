<?php

namespace Tests\Feature\Database;

use App\Services\Quran\QuranDataImporter;
use Tests\TestCase;

class QuranDataTest extends TestCase
{
    public function test_tanzil_sources_are_complete_and_valid(): void
    {
        $counts = app(QuranDataImporter::class)->check(database_path('data/quran'));

        $this->assertSame(
            ['surahs' => 114, 'ayahs' => 6236, 'sajdahs' => 15],
            $counts,
        );
    }
}

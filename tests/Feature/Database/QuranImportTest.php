<?php

namespace Tests\Feature\Database;

use App\Models\QuranAyah;
use App\Models\QuranSurah;
use Database\Seeders\QuranSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QuranImportTest extends TestCase
{
    use RefreshDatabase;

    public function test_quran_seeder_populates_both_tables_idempotently(): void
    {
        $this->seed(QuranSeeder::class);

        $this->assertSame(114, QuranSurah::query()->count());
        $this->assertSame(6236, QuranAyah::query()->count());
        $this->assertSame(1, (int) QuranAyah::query()->min('id'));
        $this->assertSame(6236, (int) QuranAyah::query()->max('id'));
        $this->assertSame(6236, QuranAyah::query()->distinct()->count('id'));
        $this->assertSame(15, QuranAyah::query()->whereNotNull('sajdah_type')->count());

        $first = QuranAyah::query()->findOrFail(1);

        $this->assertSame(1, (int) $first->surah_id);
        $this->assertSame(1, (int) $first->ayah_number);
        $this->assertSame(1, $first->juz);
        $this->assertSame(1, $first->hizb);
        $this->assertSame(1, $first->rub);
        $this->assertSame(1, $first->page);
        $this->assertSame(1, $first->manzil);

        $last = QuranAyah::query()->findOrFail(6236);

        $this->assertSame(114, (int) $last->surah_id);
        $this->assertSame(6, (int) $last->ayah_number);
        $this->assertSame(30, $last->juz);
        $this->assertSame(60, $last->hizb);
        $this->assertSame(240, $last->rub);
        $this->assertSame(604, $last->page);
        $this->assertSame(7, $last->manzil);

        $this->assertSame(
            'recommended',
            QuranAyah::query()->where('surah_id', 7)->where('ayah_number', 206)->value('sajdah_type'),
        );

        $this->assertSame(
            'obligatory',
            QuranAyah::query()->where('surah_id', 32)->where('ayah_number', 15)->value('sajdah_type'),
        );

        $this->seed(QuranSeeder::class);

        $this->assertSame(114, QuranSurah::query()->count());
        $this->assertSame(6236, QuranAyah::query()->count());
    }
}

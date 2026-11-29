<?php

namespace Database\Factories;

use App\Models\QuranAyah;
use App\Models\QuranSurah;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * مصنع بيانات اختبارية لجدول الآيات.
 *
 * ⚠️ تنبيه: النص الناتج هنا نص اختباري صريح وليس آية قرآنية، التزاماً بقاعدة
 * «لا نص قرآني مُختلَق». لا تستخدم هذا المصنع لبذر بيانات حقيقية؛ استورد الآيات
 * من مصدر موثوق عبر QuranSeeder.
 *
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\QuranAyah>
 */
class QuranAyahFactory extends Factory
{
    protected $model = QuranAyah::class;

    public function definition(): array
    {
        return [
            'id' => $this->faker->unique()->numberBetween(1, 6236),
            'surah_id' => QuranSurah::factory(),
            'ayah_number' => $this->faker->unique()->numberBetween(1, 999999),
            'juz' => $this->faker->numberBetween(1, 30),
            'hizb' => $this->faker->numberBetween(1, 60),
            'rub' => $this->faker->numberBetween(1, 240),
            'page' => $this->faker->numberBetween(1, 604),
            'manzil' => $this->faker->optional(0.3)->numberBetween(1, 7),
            'sajdah_type' => null,
            'text_uthmani' => '[نص اختباري — ليس نصاً قرآنياً]',
            'text_imlaei' => '[نص اختباري — ليس نصاً قرآنياً]',
            'content_json' => ['type' => 'doc', 'content' => []],
            'metadata' => [],
        ];
    }

    public function forSurah(QuranSurah $surah, int $ayahNumber = 1): static
    {
        return $this->state(fn () => [
            'surah_id' => $surah->getKey(),
            'ayah_number' => $ayahNumber,
        ]);
    }

    public function sajdah(string $type = 'recommended'): static
    {
        return $this->state(fn () => ['sajdah_type' => $type]);
    }
}

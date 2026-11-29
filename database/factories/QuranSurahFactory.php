<?php

namespace Database\Factories;

use App\Models\QuranSurah;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * مصنع بيانات اختبارية لجدول السور.
 * ملاحظة: الأسماء هنا اصطناعية وليست أسماء سور حقيقية؛ بيانات السور الحقيقية
 * تُبذر من QuranSeeder.
 *
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\QuranSurah>
 */
class QuranSurahFactory extends Factory
{
    protected $model = QuranSurah::class;

    public function definition(): array
    {
        // المعرف والترتيب أعداد smallint؛ نبدأ من 1000 لتفادي تصادم السور المبذورة (1–114)
        $id = $this->faker->unique()->numberBetween(1000, 32000);

        return [
            'id' => $id,
            'name_arabic' => 'سورة اختبار '.$id,
            'name_english' => 'Test Surah '.$id,
            'revelation_type' => $this->faker->randomElement(['meccan', 'medinan']),
            'ayahs_count' => $this->faker->numberBetween(3, 20),
            'order_index' => $id,
        ];
    }

    public function meccan(): static
    {
        return $this->state(fn () => ['revelation_type' => 'meccan']);
    }

    public function medinan(): static
    {
        return $this->state(fn () => ['revelation_type' => 'medinan']);
    }
}

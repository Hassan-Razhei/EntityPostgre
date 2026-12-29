<?php

namespace Database\Factories;

use App\Models\Manuscript;
use Illuminate\Database\Eloquent\Factories\Factory;

class ManuscriptFactory extends Factory
{
    protected $model = Manuscript::class;

    public function definition(): array
    {
        $title = $this->faker->unique()->realText(24);

        return [
            'title' => $title,
            'original_title' => $this->faker->optional(0.5)->realText(24),
            'status' => 'draft',
            'work_code' => $this->faker->optional(0.4)->bothify('MS-####-??'),
            'copy_symbol' => $this->faker->unique()->bothify('MS-CP-####-??'),
            'catalog_number' => $this->faker->optional(0.6)->bothify('###/####'),
            'parts' => (string) $this->faker->numberBetween(1, 8),
            'is_composite' => false,
            'is_autograph' => false,
            'completeness_status' => 'complete',
            'scribe' => $this->faker->optional(0.6)->name(),
            'copy_date' => $this->faker->optional(0.6)->numberBetween(700, 1400).' هـ',
            'copy_hijri_year' => $this->faker->optional(0.5)->numberBetween(700, 1400),
            'century' => $this->faker->numberBetween(2, 14),
            'script_type' => $this->faker->randomElement(['نسخ', 'كوفي', 'ديواني', 'رقعة', 'ثلث']),
            'material_type' => $this->faker->randomElement(['ورق', 'رق', 'كاغد']),
            'folios_count' => $this->faker->numberBetween(10, 300),
            'pages_count' => $this->faker->numberBetween(20, 600),
            'quires_count' => $this->faker->optional(0.5)->numberBetween(2, 30),
            'lines_per_page' => $this->faker->numberBetween(15, 31),
            'width_cm' => $this->faker->randomFloat(2, 10, 30),
            'height_cm' => $this->faker->randomFloat(2, 15, 45),
            'binding_type' => $this->faker->optional(0.4)->randomElement(['جلد', 'مجلد', 'بدون']),
            'physical_condition' => $this->faker->optional(0.4)->randomElement(['جيدة', 'متوسطة', 'رديئة']),
            'has_tashkeel' => $this->faker->boolean(20),
            'has_gold_illumination' => $this->faker->boolean(15),
            'has_marginalia' => $this->faker->boolean(30),
            'repository' => $this->faker->optional(0.6)->city(),
            'shelf_mark' => $this->faker->optional(0.6)->bothify('##/??'),
            'country' => $this->faker->optional(0.6)->country(),
            'city' => $this->faker->optional(0.6)->city(),
            'metadata' => json_encode([]),
            'codicological_records' => json_encode([]),
            'is_verified' => false,
        ];
    }

    /** مخطوط مجاميع (رسائل متعددة ملزمة). */
    public function composite(): static
    {
        return $this->state(fn () => [
            'is_composite' => true,
            'composite_order' => $this->faker->numberBetween(1, 10),
        ]);
    }

    /** مخطوط ناقص الطرف. */
    public function fragment(): static
    {
        return $this->state(fn () => ['completeness_status' => 'fragment']);
    }

    /** مخطوط محقَّق ومعتمد. */
    public function verified(): static
    {
        return $this->state(fn () => ['status' => 'published', 'is_verified' => true]);
    }

    /** مخطوط مقيّد الوصول. */
    public function restricted(): static
    {
        return $this->state(fn () => ['is_restricted' => true]);
    }
}

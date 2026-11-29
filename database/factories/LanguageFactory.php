<?php

namespace Database\Factories;

use App\Models\Language;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Language>
 */
class LanguageFactory extends Factory
{
    protected $model = Language::class;

    public function definition(): array
    {
        $name = $this->faker->unique()->languageCode();

        return [
            'code' => $this->faker->unique()->languageCode(),
            'name_arabic' => $name,
            'name_native' => $name,
            'direction' => $this->faker->randomElement(['rtl', 'ltr']),
            'is_active' => true,
        ];
    }
}

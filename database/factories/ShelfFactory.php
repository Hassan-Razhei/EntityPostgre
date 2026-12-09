<?php

namespace Database\Factories;

use App\Models\Shelf;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Shelf>
 */
class ShelfFactory extends Factory
{
    protected $model = Shelf::class;

    public function definition(): array
    {
        $name = 'خزانة '.$this->faker->unique()->words(2, true);

        return [
            'name' => $name,
            'slug' => Str::slug($name).'-'.$this->faker->unique()->numberBetween(1, 999999),
            'library_name' => $this->faker->optional(0.7)->company(),
            'hall_name' => $this->faker->optional(0.6)->randomElement(['القاعة الشرقية', 'القاعة الغربية', 'قاعة المخطوطات']),
            'cabinet_number' => $this->faker->bothify('C-###'),
            'shelf_number' => $this->faker->bothify('S-##'),
            'description' => $this->faker->optional(0.5)->sentence(),
        ];
    }
}

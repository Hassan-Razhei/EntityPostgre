<?php

namespace Database\Factories;

use App\Models\Booker;
use Illuminate\Database\Eloquent\Factories\Factory;

class BookerFactory extends Factory
{
    protected $model = Booker::class;

    public function definition(): array
    {
        return [
            'name' => $this->faker->name(),
            'slug' => $this->faker->unique()->slug(),
        ];
    }
}

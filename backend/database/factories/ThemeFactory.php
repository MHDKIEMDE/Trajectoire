<?php

namespace Database\Factories;

use App\Models\Theme;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Theme>
 */
class ThemeFactory extends Factory
{
    public function definition(): array
    {
        return [
            'nom' => 'Thème '.fake()->unique()->numberBetween(100, 99999),
            'ordre' => fake()->unique()->numberBetween(100, 30000),
        ];
    }
}

<?php

namespace Database\Factories;

use App\Models\Panneau;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Panneau>
 */
class PanneauFactory extends Factory
{
    public function definition(): array
    {
        return [
            'code' => fake()->randomElement(['A', 'AB', 'B', 'C']).fake()->unique()->numberBetween(1, 99999),
            'nom' => 'Panneau '.fake()->words(2, true),
            'signification' => fake()->sentence(),
            'image' => null,
        ];
    }
}

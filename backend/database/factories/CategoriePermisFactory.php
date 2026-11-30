<?php

namespace Database\Factories;

use App\Models\CategoriePermis;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CategoriePermis>
 */
class CategoriePermisFactory extends Factory
{
    public function definition(): array
    {
        return [
            'code' => 'X'.fake()->unique()->numberBetween(1, 99999),
            'libelle' => 'Catégorie de test',
        ];
    }
}

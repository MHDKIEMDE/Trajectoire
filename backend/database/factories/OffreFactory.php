<?php

namespace Database\Factories;

use App\Models\Offre;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Offre>
 */
class OffreFactory extends Factory
{
    public function definition(): array
    {
        return [
            'code' => fn (): string => 'pass_'.fake()->unique()->numberBetween(1, 99999),
            'nom' => 'Pass 30 jours',
            'accroche' => 'Toutes les séries pendant un mois',
            'prix_fcfa' => 2500,
            'duree_jours' => 30,
            'mise_en_avant' => false,
            'active' => true,
            'ordre' => 0,
        ];
    }
}

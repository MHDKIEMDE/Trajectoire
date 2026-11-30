<?php

namespace Database\Factories;

use App\Enums\StatutSerie;
use App\Models\Serie;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Serie>
 */
class SerieFactory extends Factory
{
    public function definition(): array
    {
        $ordre = fake()->unique()->numberBetween(1, 30000);

        return [
            'titre' => "Série {$ordre}",
            'ordre' => $ordre,
            'chrono_apprendre' => null,
            'chrono_examen' => null,
            'statut' => StatutSerie::Brouillon,
        ];
    }

    public function publiee(): static
    {
        return $this->state(['statut' => StatutSerie::Publiee]);
    }
}

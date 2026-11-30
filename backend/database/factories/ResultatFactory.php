<?php

namespace Database\Factories;

use App\Enums\ModeResultat;
use App\Models\Candidat;
use App\Models\Resultat;
use App\Models\Serie;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Resultat>
 */
class ResultatFactory extends Factory
{
    public function definition(): array
    {
        return [
            'candidat_id' => Candidat::factory(),
            'serie_id' => Serie::factory(),
            'mode' => ModeResultat::ExamenSerie,
            'score' => 30,
            'total' => 40,
            'pourcentage' => 75,
            'score_serveur' => null,
            'duree_secondes' => 800,
            'sorties_app' => 0,
            'duree_sorties_secondes' => null,
            'reponses' => null,
            'client_uuid' => (string) Str::uuid(),
            'fait_le' => now()->subHour(),
        ];
    }
}

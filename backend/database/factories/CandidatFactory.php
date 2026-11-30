<?php

namespace Database\Factories;

use App\Models\Candidat;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Candidat>
 */
class CandidatFactory extends Factory
{
    public function definition(): array
    {
        return [
            'code' => fn (): string => Candidat::genererCode(),
            'parrain_code' => null,
            'derniere_activite_le' => null,
        ];
    }
}

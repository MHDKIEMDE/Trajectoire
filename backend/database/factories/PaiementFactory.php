<?php

namespace Database\Factories;

use App\Enums\PilotePaiement;
use App\Enums\StatutPaiement;
use App\Models\Candidat;
use App\Models\Paiement;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Paiement>
 */
class PaiementFactory extends Factory
{
    public function definition(): array
    {
        return [
            'reference' => fn (): string => Paiement::nouvelleReference(),
            'candidat_id' => Candidat::factory(),
            'offre_id' => null,
            'offre_nom' => 'Pass 30 jours',
            'montant_fcfa' => 2500,
            'duree_jours' => 30,
            'pilote' => PilotePaiement::Simulation,
            'statut' => StatutPaiement::EnAttente,
        ];
    }
}

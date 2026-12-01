<?php

namespace Database\Seeders;

use App\Models\Offre;
use Illuminate\Database\Seeder;

/**
 * Offres validées par le PO le 01/12/2026 (§12.2). Ré-exécutable : ne remplace pas une offre
 * déjà modifiée dans l'admin.
 */
class OffreSeeder extends Seeder
{
    public const OFFRES = [
        ['code' => 'pass_7_jours', 'nom' => 'Pass 7 jours', 'accroche' => 'Pour réviser juste avant l\'examen', 'prix_fcfa' => 1000, 'duree_jours' => 7, 'mise_en_avant' => false, 'ordre' => 1],
        ['code' => 'pass_30_jours', 'nom' => 'Pass 30 jours', 'accroche' => 'Toutes les séries pendant un mois', 'prix_fcfa' => 2500, 'duree_jours' => 30, 'mise_en_avant' => false, 'ordre' => 2],
        ['code' => 'pass_examen', 'nom' => 'Pass Examen', 'accroche' => '3 mois pour préparer ton permis tranquillement', 'prix_fcfa' => 5000, 'duree_jours' => 90, 'mise_en_avant' => true, 'ordre' => 3],
    ];

    public function run(): void
    {
        foreach (self::OFFRES as $offre) {
            Offre::firstOrCreate(['code' => $offre['code']], $offre);
        }
    }
}

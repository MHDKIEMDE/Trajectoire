<?php

namespace Database\Seeders;

use App\Models\Theme;
use Illuminate\Database\Seeder;

/**
 * Les 12 thèmes du §9.6 (liste « à ajuster » par le PO).
 */
class ThemeSeeder extends Seeder
{
    public const THEMES = [
        'Signalisation',
        'Intersections et priorités',
        'Dépassement',
        'Vitesse',
        'Arrêt et stationnement',
        'Route et autoroute',
        'Croisement et circulation',
        'Usagers vulnérables',
        'Conducteur (alcool, fatigue, médicaments)',
        'Véhicule et équipements',
        'Réglementation',
        'Premiers secours',
    ];

    public function run(): void
    {
        foreach (self::THEMES as $index => $nom) {
            Theme::updateOrCreate(['nom' => $nom], ['ordre' => $index + 1]);
        }
    }
}

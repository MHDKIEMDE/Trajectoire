<?php

namespace Database\Seeders;

use App\Models\CategoriePermis;
use Illuminate\Database\Seeder;

/**
 * Catégories de permis du Burkina Faso (§9.7) : loi n°005-2018/AN du 19 avril 2018,
 * article 5. Les libellés résument les définitions de la loi.
 */
class CategoriePermisSeeder extends Seeder
{
    public const CATEGORIES = [
        'A1' => 'Vélomoteurs et cyclomoteurs (125 cm³ et 11 kW au plus)',
        'A' => 'Motocycles de plus de 125 cm³',
        'B1' => 'Tricycles et quadricycles à moteur',
        'B' => 'Véhicules automobiles de 3 500 kg au plus et de 8 places au plus, hors conducteur',
        'C' => 'Transport de marchandises ou de matériel, plus de 3 500 kg',
        'D' => 'Transport de personnes, plus de 8 places hors conducteur',
        'E' => 'Véhicules B, C ou D avec remorque ou semi-remorque de plus de 750 kg',
        'F' => 'Véhicules A, A1, B ou B1 aménagés pour un conducteur handicapé',
        'BCD' => 'Tracteurs agricoles, machines agricoles et engins spéciaux de 3 500 kg ou plus',
    ];

    public function run(): void
    {
        foreach (self::CATEGORIES as $code => $libelle) {
            CategoriePermis::updateOrCreate(['code' => $code], ['libelle' => $libelle]);
        }
    }
}

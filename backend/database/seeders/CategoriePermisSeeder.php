<?php

namespace Database\Seeders;

use App\Models\CategoriePermis;
use Illuminate\Database\Seeder;

/**
 * Catégories de permis — LISTE PROVISOIRE, À VÉRIFIER (§9.7, point ouvert) :
 * la liste et les libellés officiels au Burkina Faso doivent être confirmés par le PO.
 */
class CategoriePermisSeeder extends Seeder
{
    public const CATEGORIES = [
        'A' => 'Motocyclettes', // à vérifier
        'B' => 'Véhicules légers', // à vérifier
        'C' => 'Poids lourds (transport de marchandises)', // à vérifier
        'D' => 'Transport en commun de personnes', // à vérifier
        'E' => 'Véhicules avec remorque lourde', // à vérifier
    ];

    public function run(): void
    {
        foreach (self::CATEGORIES as $code => $libelle) {
            CategoriePermis::updateOrCreate(['code' => $code], ['libelle' => $libelle]);
        }
    }
}

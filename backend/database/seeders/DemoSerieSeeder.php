<?php

namespace Database\Seeders;

use App\Models\CategoriePermis;
use App\Models\Question;
use App\Models\Serie;
use App\Models\Theme;
use Illuminate\Database\Seeder;

/**
 * Série de démonstration (environnement local uniquement) : 3 questions fictives.
 */
class DemoSerieSeeder extends Seeder
{
    public function run(): void
    {
        $serie = Serie::firstOrCreate(['ordre' => 1], ['titre' => 'Série 1 (démo)']);
        $signalisation = Theme::where('nom', 'Signalisation')->firstOrFail();
        $priorites = Theme::where('nom', 'Intersections et priorités')->firstOrFail();
        $categorieB = CategoriePermis::where('code', 'B')->firstOrFail();

        $questions = [
            [1, $signalisation, [
                'enonce' => 'Ce panneau annonce le passage éventuel :',
                'reponses' => ['A' => "d'animaux domestiques", 'B' => "d'animaux sauvages"],
                'corrige' => ['B'],
                'explication' => "Regarde ce panneau triangulaire avec un cerf : il annonce un passage d'animaux sauvages.",
            ]],
            [2, $priorites, [
                'enonce' => 'À cette intersection, je dois :',
                'reponses' => [
                    'A' => 'céder le passage à droite',
                    'B' => 'passer sans ralentir',
                    'C' => 'klaxonner',
                    'D' => 'ralentir',
                ],
                'corrige' => ['A', 'D'],
                'explication' => 'Aucun panneau ne règle la priorité : je ralentis et je cède le passage aux véhicules venant de droite.',
            ]],
            [3, $signalisation, [
                'enonce' => 'Le stationnement est interdit à cet endroit :',
                'reponses' => ['A' => 'OUI', 'B' => 'NON'],
                'corrige' => ['A'],
                'explication' => 'Regarde le panneau rond à fond bleu barré de rouge : le stationnement est interdit.',
            ]],
        ];

        foreach ($questions as [$ordre, $theme, $donnees]) {
            $question = Question::updateOrCreate(
                ['serie_id' => $serie->id, 'ordre' => $ordre],
                [...$donnees, 'theme_id' => $theme->id, 'source' => 'Démo'],
            );
            $question->categoriesPermis()->syncWithoutDetaching([$categorieB->id]);
        }
    }
}

<?php

namespace Database\Factories;

use App\Enums\StatutQuestion;
use App\Models\Panneau;
use App\Models\Question;
use App\Models\Serie;
use App\Models\Theme;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Question>
 */
class QuestionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'serie_id' => Serie::factory(),
            'ordre' => fake()->unique()->numberBetween(1, 30000),
            'source' => 'PDF série 57, page '.fake()->numberBetween(2, 41),
            'enonce' => 'Ce panneau annonce le passage éventuel :',
            'reponses' => [
                'A' => "d'animaux domestiques",
                'B' => "d'animaux sauvages",
            ],
            'corrige' => ['B'],
            'explication' => 'Regarde ce panneau triangulaire avec un cerf : il annonce un passage d\'animaux sauvages.',
            'explication_simple' => null,
            'theme_id' => Theme::factory(),
            'panneau_id' => null,
            'indice' => null,
            'zone' => null,
            'statut' => StatutQuestion::Brouillon,
        ];
    }

    /**
     * Question à quatre lettres et deux bonnes réponses (cas fréquent A-D).
     */
    public function multiReponses(): static
    {
        return $this->state([
            'enonce' => 'À cette intersection, je dois :',
            'reponses' => [
                'A' => 'céder le passage aux véhicules venant de droite',
                'B' => 'passer en priorité',
                'C' => 'klaxonner avant de passer',
                'D' => 'ralentir',
            ],
            'corrige' => ['A', 'D'],
        ]);
    }

    public function avecPanneau(): static
    {
        return $this->state([
            'panneau_id' => Panneau::factory(),
            'zone' => ['x' => 40, 'y' => 20, 'l' => 25, 'h' => 30],
        ]);
    }

    public function statut(StatutQuestion $statut): static
    {
        return $this->state(['statut' => $statut]);
    }
}

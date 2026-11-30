<?php

namespace Database\Factories;

use App\Enums\OrigineImage;
use App\Models\Question;
use App\Models\QuestionImage;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Crée uniquement la ligne en base ; pour copier un vrai fichier, utiliser Question::ajouterImage().
 *
 * @extends Factory<QuestionImage>
 */
class QuestionImageFactory extends Factory
{
    public function definition(): array
    {
        return [
            'question_id' => Question::factory(),
            'version' => 1,
            'chemin' => 'img-'.fake()->unique()->numerify('######').'-v1.jpg',
            'origine' => OrigineImage::Originale,
            'auteur' => null,
            'est_active' => true,
        ];
    }
}

<?php

namespace App\Observers;

use App\Models\QuestionImage;
use App\Services\VersionPaquet;

/**
 * Version du paquet (S2-1) : l'image courante d'une question publiée change.
 * Note : Question::activerImage() passe par des requêtes directes et incrémente lui-même.
 */
class QuestionImageObserver
{
    public function created(QuestionImage $image): void
    {
        if ($image->est_active) {
            VersionPaquet::siQuestionPubliee($image->question_id);
        }
    }

    public function updated(QuestionImage $image): void
    {
        if ($image->wasChanged('est_active') || ($image->est_active && $image->wasChanged('chemin'))) {
            VersionPaquet::siQuestionPubliee($image->question_id);
        }
    }

    public function deleted(QuestionImage $image): void
    {
        if ($image->est_active) {
            VersionPaquet::siQuestionPubliee($image->question_id);
        }
    }
}

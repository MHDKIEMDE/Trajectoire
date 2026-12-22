<?php

namespace App\Observers;

use App\Enums\StatutQuestion;
use App\Models\Question;
use App\Services\VersionPaquet;

/**
 * Version du paquet (S2-1) : publication, modification d'une question publiée, dépublication,
 * suppression, restauration.
 */
class QuestionObserver
{
    public function created(Question $question): void
    {
        if ($question->statut === StatutQuestion::Publie) {
            VersionPaquet::incrementer($question->serie_id);
        }
    }

    public function updated(Question $question): void
    {
        // mini_test ne figure pas dans le paquet : inutile de le faire retélécharger.
        $changements = array_diff(array_keys($question->getChanges()), ['updated_at', 'created_at', 'mini_test']);

        if ($changements === []) {
            return;
        }

        $publieeAvant = $question->getOriginal('statut') === StatutQuestion::Publie;
        $publieeApres = $question->statut === StatutQuestion::Publie;

        if (! $publieeAvant && ! $publieeApres) {
            return; // brouillon ↔ vérifié : invisible pour l'app
        }

        $series = [$question->serie_id];

        // Changement de série d'une question publiée : l'ancienne série la perd.
        if ($publieeAvant && in_array('serie_id', $changements, true)) {
            $series[] = (int) $question->getOriginal('serie_id');
        }

        VersionPaquet::incrementer(...$series);
    }

    /**
     * Suppression (douce ou définitive). La restauration passe par save() → « updated » (deleted_at change).
     */
    public function deleted(Question $question): void
    {
        if ($question->statut === StatutQuestion::Publie) {
            VersionPaquet::incrementer($question->serie_id);
        }
    }
}

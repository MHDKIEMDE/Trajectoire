<?php

namespace App\Services;

use App\Enums\StatutQuestion;
use App\Exceptions\TransitionStatutInterditeException;
use App\Models\Question;

/**
 * Cycle de vie d'une question (§9.4, S1-5) : brouillon → vérifié → publié.
 *
 * - « Marquer vérifiée » : depuis brouillon (sans effet si déjà vérifiée) ;
 * - « Publier » : uniquement une question vérifiée, avec explication et corrigé ;
 * - « Repasser en brouillon » : toujours possible (retire la question de l'app).
 */
class WorkflowQuestion
{
    /**
     * Raison pour laquelle la transition est refusée (null = autorisée).
     */
    public function refus(Question $question, StatutQuestion $cible): ?string
    {
        $actuel = $question->statut;

        if ($actuel === $cible) {
            return null;
        }

        return match ($cible) {
            StatutQuestion::Brouillon => null,
            StatutQuestion::Verifie => $actuel === StatutQuestion::Publie
                ? "{$question->reference} est déjà publiée : repassez-la en brouillon pour la revérifier."
                : null,
            StatutQuestion::Publie => match (true) {
                $actuel !== StatutQuestion::Verifie => "{$question->reference} ne peut pas être publiée : elle doit d'abord être vérifiée (statut actuel : {$actuel->libelle()}).",
                blank($question->explication) => "{$question->reference} ne peut pas être publiée : l'explication est vide.",
                blank($question->corrige) => "{$question->reference} ne peut pas être publiée : le corrigé est vide.",
                default => null,
            },
        };
    }

    public function peutPasserA(Question $question, StatutQuestion $cible): bool
    {
        return $this->refus($question, $cible) === null;
    }

    /**
     * @throws TransitionStatutInterditeException
     */
    public function passerA(Question $question, StatutQuestion $cible): void
    {
        $refus = $this->refus($question, $cible);

        if ($refus !== null) {
            throw new TransitionStatutInterditeException($refus);
        }

        if ($question->statut !== $cible) {
            $question->statut = $cible;
            $question->save();
        }
    }

    public function marquerVerifiee(Question $question): void
    {
        $this->passerA($question, StatutQuestion::Verifie);
    }

    public function publier(Question $question): void
    {
        $this->passerA($question, StatutQuestion::Publie);
    }

    public function repasserEnBrouillon(Question $question): void
    {
        $this->passerA($question, StatutQuestion::Brouillon);
    }
}

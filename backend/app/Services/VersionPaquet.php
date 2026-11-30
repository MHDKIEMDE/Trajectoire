<?php

namespace App\Services;

use App\Enums\StatutQuestion;
use App\Models\Question;
use App\Models\Serie;

/**
 * Incrément de la version des paquets hors ligne (S2-1).
 *
 * Règle : la version d'une série change dès que le contenu téléchargé par l'app change,
 * c.-à-d. quand une question publiée de la série est créée, modifiée, dépubliée, supprimée
 * ou restaurée, quand son image courante ou ses catégories changent, quand un panneau ou
 * un thème utilisé par une question publiée change, ou quand le titre/les chronos de la série changent.
 * Les modifications de brouillons n'ont aucun effet (rien à retélécharger).
 */
class VersionPaquet
{
    public static function incrementer(int ...$serieIds): void
    {
        $serieIds = array_values(array_unique(array_filter($serieIds)));

        if ($serieIds !== []) {
            Serie::query()->whereKey($serieIds)->increment('version_paquet');
        }
    }

    /**
     * Incrémente la série de la question si celle-ci est publiée (requête directe : l'instance peut être périmée).
     */
    public static function siQuestionPubliee(int $questionId): void
    {
        $serieId = Question::query()
            ->whereKey($questionId)
            ->where('statut', StatutQuestion::Publie)
            ->value('serie_id');

        if ($serieId !== null) {
            self::incrementer((int) $serieId);
        }
    }

    /**
     * Séries ayant au moins une question publiée qui utilise ce panneau / ce thème.
     */
    public static function pourColonne(string $colonne, int $valeur): void
    {
        $serieIds = Question::query()
            ->where($colonne, $valeur)
            ->where('statut', StatutQuestion::Publie)
            ->distinct()
            ->pluck('serie_id')
            ->map(fn ($id): int => (int) $id)
            ->all();

        self::incrementer(...$serieIds);
    }
}

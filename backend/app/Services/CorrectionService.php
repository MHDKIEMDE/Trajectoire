<?php

namespace App\Services;

use InvalidArgumentException;

/**
 * Règles de correction d'une question (cahier des charges v2.1, §4.2 à §4.4).
 *
 * PHP pur : aucune dépendance aux modèles Eloquent. Les réponses sont des
 * tableaux de lettres (« A », « B », « C », « D »). Les questions OUI/NON
 * sont encodées en A-B puis C-D (ex. OUI à la 1re affirmation = A, NON à la
 * 2e = D), elles suivent donc exactement les mêmes règles.
 */
class CorrectionService
{
    /** Lettres valides : les 4 boutons A B C D de l'écran (§4.2). */
    public const LETTRES = ['A', 'B', 'C', 'D'];

    /** Bonne réponse cochée : affichée en vert. */
    public const BONNE_COCHEE = 'bonne_cochee';

    /** Mauvaise réponse cochée : affichée en rouge. */
    public const MAUVAISE_COCHEE = 'mauvaise_cochee';

    /** Bonne réponse oubliée : entourée de vert. */
    public const BONNE_OUBLIEE = 'bonne_oubliee';

    /** Lettre ni cochée ni attendue : aucun marquage. */
    public const NEUTRE = 'neutre';

    /**
     * Une question est juste seulement si toutes les bonnes lettres, et elles
     * seules, sont cochées. Ordre, doublons et casse sont ignorés.
     * Rien de coché (ex. temps écoulé) = faute.
     *
     * @param  array<int, string>  $cochees
     * @param  array<int, string>  $corrige
     */
    public function estJuste(array $cochees, array $corrige): bool
    {
        $cochees = $this->normaliser($cochees);
        $corrige = $this->normaliserCorrige($corrige);

        if ($cochees === []) {
            return false;
        }

        return $cochees === $corrige;
    }

    /**
     * Statut d'affichage de chaque lettre après correction (§4.3).
     *
     * @param  array<int, string>  $cochees
     * @param  array<int, string>  $corrige
     * @param  array<int, string>  $lettres  Lettres à décrire (par défaut A, B, C, D).
     * @return array<string, string> lettre => BONNE_COCHEE | MAUVAISE_COCHEE | BONNE_OUBLIEE | NEUTRE
     */
    public function detail(array $cochees, array $corrige, array $lettres = self::LETTRES): array
    {
        $cochees = $this->normaliser($cochees);
        $corrige = $this->normaliserCorrige($corrige);
        $lettres = $this->normaliser($lettres);

        $detail = [];
        foreach ($lettres as $lettre) {
            $cochee = in_array($lettre, $cochees, true);
            $bonne = in_array($lettre, $corrige, true);

            $detail[$lettre] = match (true) {
                $cochee => $bonne ? self::BONNE_COCHEE : self::MAUVAISE_COCHEE,
                $bonne => self::BONNE_OUBLIEE,
                default => self::NEUTRE,
            };
        }

        return $detail;
    }

    /**
     * Score d'une copie complète.
     *
     * La copie vient de l'extérieur (API) : sa forme est vérifiée à l'exécution.
     *
     * @param  array<int, mixed>  $copie  liste de ['cochees' => string[], 'corrige' => string[]]
     * @return array{bonnes: int, total: int, pourcentage: float} pourcentage arrondi à 2 décimales
     *
     * @throws InvalidArgumentException si la copie est vide ou mal formée
     */
    public function score(array $copie): array
    {
        if ($copie === []) {
            throw new InvalidArgumentException('Impossible de calculer un score : la copie ne contient aucune question (total = 0).');
        }

        $bonnes = 0;
        foreach ($copie as $index => $reponse) {
            if (! is_array($reponse) || ! array_key_exists('cochees', $reponse) || ! array_key_exists('corrige', $reponse)
                || ! is_array($reponse['cochees']) || ! is_array($reponse['corrige'])) {
                throw new InvalidArgumentException("Réponse n° {$index} mal formée : les clés « cochees » et « corrige » (tableaux) sont obligatoires.");
            }

            if ($this->estJuste($reponse['cochees'], $reponse['corrige'])) {
                $bonnes++;
            }
        }

        $total = count($copie);

        return [
            'bonnes' => $bonnes,
            'total' => $total,
            'pourcentage' => round($bonnes * 100 / $total, 2),
        ];
    }

    /**
     * Majuscules, sans espaces, sans doublons, triées.
     *
     * @param  array<int, mixed>  $lettres
     * @return array<int, string>
     */
    private function normaliser(array $lettres): array
    {
        $resultat = [];
        foreach ($lettres as $lettre) {
            if (! is_string($lettre)) {
                throw new InvalidArgumentException('Lettre invalide : une chaîne parmi A, B, C, D est attendue.');
            }

            $lettre = strtoupper(trim($lettre));
            if (! in_array($lettre, self::LETTRES, true)) {
                throw new InvalidArgumentException("Lettre invalide « {$lettre} » : seules A, B, C, D sont autorisées.");
            }

            $resultat[$lettre] = $lettre;
        }

        $resultat = array_values($resultat);
        sort($resultat);

        return $resultat;
    }

    /**
     * @param  array<int, mixed>  $corrige
     * @return array<int, string>
     */
    private function normaliserCorrige(array $corrige): array
    {
        $corrige = $this->normaliser($corrige);
        if ($corrige === []) {
            throw new InvalidArgumentException('Corrigé vide : une question doit avoir au moins une bonne lettre.');
        }

        return $corrige;
    }
}

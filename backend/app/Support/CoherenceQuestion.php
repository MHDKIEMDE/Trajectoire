<?php

namespace App\Support;

use App\Enums\Lettre;

/**
 * Règles de cohérence d'une question, partagées par le modèle et l'import.
 *
 * - reponses : 2 à 4 lettres consécutives à partir de A (A-B, A-C ou A-D), textes non vides ;
 * - corrige  : au moins une lettre, sans doublon, toutes présentes dans reponses.
 */
final class CoherenceQuestion
{
    /**
     * @return list<string> Messages d'erreur (vide = cohérent).
     */
    public static function erreurs(mixed $reponses, mixed $corrige): array
    {
        $erreurs = [];

        if (! is_array($reponses)) {
            return ['Les réponses doivent être une liste de lettres A à D.'];
        }

        $lettres = array_map('strval', array_keys($reponses));
        $nombre = count($lettres);

        if ($nombre < 2 || $nombre > 4) {
            $erreurs[] = "Il faut entre 2 et 4 réponses ({$nombre} trouvée(s)).";
        } elseif ($lettres !== array_slice(Lettre::valeurs(), 0, $nombre)) {
            $erreurs[] = 'Les réponses doivent suivre les lettres A, B, C, D sans trou (trouvé : '.implode(', ', $lettres).').';
        }

        foreach ($reponses as $lettre => $texte) {
            if (! is_string($texte) || trim($texte) === '') {
                $erreurs[] = "Le texte de la réponse {$lettre} est vide.";
            }
        }

        if (! is_array($corrige) || $corrige === []) {
            $erreurs[] = 'Le corrigé doit contenir au moins une lettre.';

            return $erreurs;
        }

        if (count($corrige) !== count(array_unique($corrige))) {
            $erreurs[] = 'Le corrigé contient une lettre en double.';
        }

        $absentes = array_diff(array_map('strval', $corrige), $lettres);
        if ($absentes !== []) {
            $erreurs[] = 'Le corrigé cite des lettres absentes des réponses : '.implode(', ', $absentes).'.';
        }

        return $erreurs;
    }

    /**
     * Zone du panneau / de l'indice : {x, y, l, h} en pourcentage de l'image (0 à 100).
     *
     * @return list<string>
     */
    public static function erreursZone(mixed $zone): array
    {
        if ($zone === null) {
            return [];
        }

        if (! is_array($zone) || array_diff(['x', 'y', 'l', 'h'], array_keys($zone)) !== []) {
            return ['La zone doit contenir x, y, l et h.'];
        }

        foreach (['x', 'y', 'l', 'h'] as $cle) {
            if (! is_numeric($zone[$cle]) || $zone[$cle] < 0 || $zone[$cle] > 100) {
                return ["La zone ({$cle}) doit être un pourcentage entre 0 et 100."];
            }
        }

        return [];
    }

    public static function estCoherente(mixed $reponses, mixed $corrige): bool
    {
        return self::erreurs($reponses, $corrige) === [];
    }

    /**
     * Transforme « A-D », « A,D », « a d » ou « AD » en ['A', 'D'] (trié, sans doublon).
     *
     * @return list<string>
     */
    public static function lireCorrige(string $valeur): array
    {
        $valeur = strtoupper(trim($valeur));
        if ($valeur === '') {
            return [];
        }

        $morceaux = preg_split('/[^A-Z]+/', $valeur, -1, PREG_SPLIT_NO_EMPTY) ?: [];

        // « AD » collé : on découpe lettre par lettre.
        if (count($morceaux) === 1 && strlen($morceaux[0]) > 1) {
            $morceaux = str_split($morceaux[0]);
        }

        $morceaux = array_values(array_unique($morceaux));
        sort($morceaux);

        return $morceaux;
    }
}

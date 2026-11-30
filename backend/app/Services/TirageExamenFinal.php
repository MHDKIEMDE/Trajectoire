<?php

namespace App\Services;

use InvalidArgumentException;
use Random\Engine\Mt19937;
use Random\Randomizer;

/**
 * Tirage des questions de l'examen final (cahier des charges v2.1, §3.1, §3.2 règle 8, §8.2).
 *
 * Logique PURE : les questions des séries publiées et le nombre à tirer (réglage, 30 par
 * défaut) sont passés en paramètre. À recoder à l'identique en Dart.
 *
 * Répartition retenue : « au hasard dans toutes les séries », STRATIFIÉE PROPORTIONNELLEMENT
 * à la taille de chaque série. Un tirage uniforme pur sur ~440 questions laisserait souvent
 * une série sans aucune question (≈ 1 tirage sur 2 avec 11 séries de 40) ; la stratification
 * garde la même espérance par série que le tirage uniforme tout en couvrant toutes les séries
 * quand N ≥ nombre de séries.
 *
 * Algorithme (ordre des appels au hasard sans importance pour le Dart : seules les
 * propriétés sont partagées, pas la suite pseudo-aléatoire) :
 *  1. quota(s) = ⌊N × taille(s) / total⌋ (division entière) ;
 *  2. reste = N − Σ quotas ; on donne +1 à « reste » séries tirées au hasard parmi celles dont
 *     la part N × taille(s) / total n'est pas entière (il y en a toujours au moins « reste ») ;
 *  3. dans chaque série, on prend d'abord des questions ABSENTES du tirage précédent (§3.2
 *     règle 8 : « chaque essai tire 30 nouvelles questions »), puis on complète au besoin avec
 *     des questions déjà tirées ;
 *  4. si malgré tout le tirage est identique au précédent alors qu'une autre question existe,
 *     on échange une question au hasard contre une question nouvelle ;
 *  5. l'ordre de présentation final est mélangé.
 *
 * Si le total de questions vaut exactement N, le tirage est forcément le même ensemble
 * (seul l'ordre change) : aucune exception, c'est la seule réponse possible.
 */
class TirageExamenFinal
{
    /** Nombre de questions de l'examen final par défaut (§3.1, §8.2). */
    public const NOMBRE_PAR_DEFAUT = 30;

    /**
     * @param  array<int|string, mixed>  $questionsParSerie  id de série => liste d'ids de questions (séries publiées).
     * @param  int  $nombre  Nombre de questions à tirer (réglage « Questions de l'examen final »).
     * @param  array<int, mixed>  $tiragePrecedent  Ids des questions de l'essai précédent (à éviter) ; les ids inconnus sont ignorés.
     * @param  int|null  $graine  Graine pour des tests déterministes ; null = hasard cryptographique.
     * @return list<array{serie: int|string, question: int|string}> la série d'origine sert au §3.3.
     *
     * @throws InvalidArgumentException nombre ≤ 0, entrée mal formée, question en double, ou pas assez de questions
     */
    public function tirer(array $questionsParSerie, int $nombre = self::NOMBRE_PAR_DEFAUT, array $tiragePrecedent = [], ?int $graine = null): array
    {
        if ($nombre <= 0) {
            throw new InvalidArgumentException("Nombre de questions à tirer invalide ({$nombre}) : il doit être strictement positif.");
        }

        $hasard = $graine === null ? new Randomizer : new Randomizer(new Mt19937($graine));
        $series = $this->valider($questionsParSerie);

        $total = array_sum(array_map('count', $series));
        if ($total < $nombre) {
            throw new InvalidArgumentException("Pas assez de questions pour l'examen final : {$total} disponible(s) dans les séries publiées pour {$nombre} demandée(s).");
        }

        // 1-2. Quotas proportionnels, reste réparti au hasard.
        $quotas = [];
        $fractionnaires = [];
        foreach ($series as $serie => $questions) {
            $part = $nombre * count($questions);
            $quotas[$serie] = intdiv($part, $total);
            if ($part % $total !== 0) {
                $fractionnaires[] = $serie;
            }
        }
        $reste = $nombre - array_sum($quotas);
        foreach (array_slice($hasard->shuffleArray($fractionnaires), 0, $reste) as $serie) {
            $quotas[$serie]++;
        }

        // 3. Questions nouvelles d'abord.
        $precedent = [];
        foreach ($tiragePrecedent as $id) {
            if (is_int($id) || is_string($id)) {
                $precedent[$this->cle($id)] = true;
            }
        }

        $tirage = [];
        $nonTirees = [];
        foreach ($series as $serie => $questions) {
            $nouvelles = [];
            $dejaVues = [];
            foreach ($questions as $question) {
                if (isset($precedent[$this->cle($question)])) {
                    $dejaVues[] = $question;
                } else {
                    $nouvelles[] = $question;
                }
            }
            $ordre = array_merge($hasard->shuffleArray($nouvelles), $hasard->shuffleArray($dejaVues));
            foreach ($ordre as $rang => $question) {
                if ($rang < $quotas[$serie]) {
                    $tirage[] = ['serie' => $serie, 'question' => $question];
                } elseif (! isset($precedent[$this->cle($question)])) {
                    $nonTirees[] = ['serie' => $serie, 'question' => $question];
                }
            }
        }

        // 4. Garantie « différent du précédent » quand c'est possible.
        if ($precedent !== [] && $nonTirees !== [] && $this->identiqueAuPrecedent($tirage, $precedent)) {
            $tirage[$hasard->getInt(0, count($tirage) - 1)] = $nonTirees[$hasard->getInt(0, count($nonTirees) - 1)];
        }

        // 5. Ordre de présentation mélangé.
        return $hasard->shuffleArray($tirage);
    }

    /**
     * @param  array<int|string, mixed>  $questionsParSerie
     * @return array<int|string, list<int|string>>
     */
    private function valider(array $questionsParSerie): array
    {
        $vues = [];
        $series = [];
        foreach ($questionsParSerie as $serie => $questions) {
            if (! is_array($questions)) {
                throw new InvalidArgumentException("Série « {$serie} » mal formée : une liste d'ids de questions est attendue.");
            }

            $series[$serie] = [];
            foreach ($questions as $question) {
                if (! is_int($question) && ! is_string($question)) {
                    throw new InvalidArgumentException("Id de question invalide dans la série « {$serie} » : un entier ou une chaîne est attendu.");
                }
                if (isset($vues[$this->cle($question)])) {
                    throw new InvalidArgumentException("La question « {$question} » apparaît deux fois dans les séries publiées.");
                }
                $vues[$this->cle($question)] = true;
                $series[$serie][] = $question;
            }
        }

        return $series;
    }

    /**
     * @param  list<array{serie: int|string, question: int|string}>  $tirage
     * @param  array<string, true>  $precedent
     */
    private function identiqueAuPrecedent(array $tirage, array $precedent): bool
    {
        foreach ($tirage as $entree) {
            if (! isset($precedent[$this->cle($entree['question'])])) {
                return false;
            }
        }

        return true;
    }

    /** Clé typée : l'id 12 et l'id « 12 » restent distincts. */
    private function cle(int|string $id): string
    {
        return (is_int($id) ? 'i:' : 's:').$id;
    }
}

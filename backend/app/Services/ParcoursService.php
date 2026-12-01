<?php

namespace App\Services;

use InvalidArgumentException;

/**
 * Déblocage du parcours du candidat (cahier des charges v2.1, §3.1, §3.2, §4.1, §12.2, §16).
 *
 * Logique PURE : aucune base, aucun réglage lu ici. Tout est passé en paramètre
 * (ordre des séries, état de chaque série, seuil du badge, nombre de séries gratuites),
 * pour être recodé à l'identique en Dart (app hors ligne, §4.7).
 *
 * Règles pédagogiques :
 *  - la série 1 est toujours ouverte (§3.2 règle 1) ;
 *  - une série est « apprise » quand le mode Apprendre a été mené JUSQU'AU BOUT, quel que
 *    soit le score (§3.1, §3.2 règle 4) ; cela ouvre l'examen de cette série ET la série suivante ;
 *  - un examen de série passé (même raté) implique que la série a été apprise : l'examen
 *    n'est accessible qu'après l'apprentissage, on ne perd donc pas une progression déjà faite ;
 *  - une série qui porte déjà une progression reste ouverte même si l'admin a changé l'ordre
 *    ou inséré une série avant elle (§8.1 : « sans casser la progression ») ;
 *  - badge « validée » : au moins un examen de la série au niveau du seuil en % (§3.2 règle 5) ;
 *  - examen final ouvert quand TOUS les examens de série ont été passés, même sous le seuil
 *    (§3.1, §3.2 règle 6) ; sinon la liste des séries manquantes est fournie.
 *
 * Verrouillage payant (§12.2, point ouvert n° 7) : calculé À PART, dans le champ « acces ».
 * Il ne modifie jamais le statut pédagogique : c'est à l'appelant de combiner les deux.
 * Examen final : « acces » vaut libre / abonnement / payante — réservé aux abonnés quand le
 * paiement est actif (décision PO du 30/11/2026), jamais « gratuite ».
 */
class ParcoursService
{
    public const VERROUILLEE = 'verrouillee';

    /** « ▶ en cours » du §4.1 : ouverte, apprentissage pas encore terminé. */
    public const OUVERTE = 'ouverte';

    /** « ✔ apprise » du §4.1. */
    public const APPRISE = 'apprise';

    /** « ✅ examen validé » du §4.1 (badge). */
    public const VALIDEE = 'validee';

    /** Paiement désactivé (séries gratuites = null) : tout est accessible. */
    public const ACCES_LIBRE = 'libre';

    /** Série dans les N premières séries gratuites. */
    public const ACCES_GRATUITE = 'gratuite';

    /** Série payante, candidat abonné. */
    public const ACCES_ABONNEMENT = 'abonnement';

    /** Série payante, candidat non abonné : verrouillée pour raison commerciale. */
    public const ACCES_PAYANTE = 'payante';

    public const RAISON_PREMIERE_SERIE = 'premiere_serie';

    public const RAISON_PRECEDENTE_APPRISE = 'serie_precedente_apprise';

    public const RAISON_PROGRESSION_EXISTANTE = 'progression_existante';

    public const RAISON_PRECEDENTE_NON_APPRISE = 'serie_precedente_non_apprise';

    public const RAISON_FINAL_AUCUNE_SERIE = 'aucune_serie';

    public const RAISON_FINAL_EXAMENS_MANQUANTS = 'examens_de_serie_manquants';

    public const RAISON_FINAL_TOUS_PASSES = 'tous_examens_de_serie_passes';

    public function __construct(private readonly SeuilService $seuils = new SeuilService) {}

    /**
     * @param  array<int, mixed>  $idsOrdonnes  Ids des séries publiées, dans l'ordre fixé par l'admin (§3.2 règle 2).
     * @param  array<int|string, mixed>  $etats  id => ['apprentissage_termine' => bool, 'examens' => list<['bonnes' => int, 'total' => int]>].
     *                                           Série absente = aucune progression. Ids inconnus (série retirée) ignorés.
     * @param  float  $seuilBadge  Seuil du badge de série en % (62 ou 83, point ouvert n° 1).
     * @param  int|null  $seriesGratuites  Nombre de séries gratuites (2 ou 3, point ouvert n° 7) ; null = paiement désactivé.
     * @param  bool  $abonne  Abonnement en cours.
     * @return array{
     *     series: list<array{id: int|string, numero: int, statut: string, raison: string, apprentissage_ouvert: bool,
     *         apprise: bool, examen_ouvert: bool, examen_passe: bool, badge: bool,
     *         meilleur_score: array{bonnes: int, total: int, pourcentage: float}|null, acces: string}>,
     *     examen_final: array{ouvert: bool, raison: string, series_manquantes: list<int>, series_sans_badge: list<int>, acces: string}
     * }
     */
    public function calculer(array $idsOrdonnes, array $etats, float $seuilBadge, ?int $seriesGratuites = null, bool $abonne = false): array
    {
        if ($seriesGratuites !== null && $seriesGratuites < 0) {
            throw new InvalidArgumentException("Nombre de séries gratuites invalide ({$seriesGratuites}) : il doit être positif ou nul.");
        }

        // Valide le seuil même s'il n'y a aucun examen à évaluer.
        $this->seuils->bonnesReponsesRequises(1, $seuilBadge);

        $vus = [];
        $ids = [];
        foreach (array_values($idsOrdonnes) as $id) {
            if (! is_int($id) && ! is_string($id)) {
                throw new InvalidArgumentException('Id de série invalide : un entier ou une chaîne est attendu.');
            }
            if (isset($vus[$id])) {
                throw new InvalidArgumentException("La série « {$id} » apparaît deux fois dans l'ordre du parcours.");
            }
            $vus[$id] = true;
            $ids[] = $id;
        }

        $series = [];
        $precedenteApprise = false;

        foreach ($ids as $index => $id) {
            $numero = $index + 1;
            $etat = $this->lireEtat($id, $etats[$id] ?? []);

            $examenPasse = $etat['examens'] !== [];
            $apprise = $etat['apprentissage_termine'] || $examenPasse;
            $badge = false;
            $meilleur = null;
            foreach ($etat['examens'] as $examen) {
                if ($this->seuils->estAuDessusDuSeuil($examen['bonnes'], $examen['total'], $seuilBadge)) {
                    $badge = true;
                }
                // Comparaison exacte en produits croisés : bonnes/total > meilleur.bonnes/meilleur.total.
                if ($meilleur === null || $examen['bonnes'] * $meilleur['total'] > $meilleur['bonnes'] * $examen['total']) {
                    $meilleur = $examen;
                }
            }

            [$ouverte, $raison] = match (true) {
                $index === 0 => [true, self::RAISON_PREMIERE_SERIE],
                $precedenteApprise => [true, self::RAISON_PRECEDENTE_APPRISE],
                $apprise => [true, self::RAISON_PROGRESSION_EXISTANTE],
                default => [false, self::RAISON_PRECEDENTE_NON_APPRISE],
            };

            $statut = match (true) {
                $badge => self::VALIDEE,
                $apprise => self::APPRISE,
                $ouverte => self::OUVERTE,
                default => self::VERROUILLEE,
            };

            $series[] = [
                'id' => $id,
                'numero' => $numero,
                'statut' => $statut,
                'raison' => $raison,
                'apprentissage_ouvert' => $ouverte,
                'apprise' => $apprise,
                'examen_ouvert' => $apprise,
                'examen_passe' => $examenPasse,
                'badge' => $badge,
                'meilleur_score' => $meilleur === null ? null : [
                    'bonnes' => $meilleur['bonnes'],
                    'total' => $meilleur['total'],
                    'pourcentage' => $this->seuils->pourcentage($meilleur['bonnes'], $meilleur['total']),
                ],
                'acces' => $this->acces($index, $seriesGratuites, $abonne),
            ];

            $precedenteApprise = $apprise;
        }

        return [
            'series' => $series,
            'examen_final' => $this->examenFinal($series) + ['acces' => $this->accesExamenFinal($seriesGratuites, $abonne)],
        ];
    }

    /**
     * @param  list<array{numero: int, examen_passe: bool, badge: bool}>  $series
     * @return array{ouvert: bool, raison: string, series_manquantes: list<int>, series_sans_badge: list<int>}
     */
    private function examenFinal(array $series): array
    {
        $manquantes = [];
        $sansBadge = [];
        foreach ($series as $serie) {
            if (! $serie['examen_passe']) {
                $manquantes[] = $serie['numero'];
            } elseif (! $serie['badge']) {
                $sansBadge[] = $serie['numero'];
            }
        }

        $raison = match (true) {
            $series === [] => self::RAISON_FINAL_AUCUNE_SERIE,
            $manquantes !== [] => self::RAISON_FINAL_EXAMENS_MANQUANTS,
            default => self::RAISON_FINAL_TOUS_PASSES,
        };

        return [
            'ouvert' => $raison === self::RAISON_FINAL_TOUS_PASSES,
            'raison' => $raison,
            'series_manquantes' => $manquantes,   // « Il te reste les examens des séries 4 et 9 » (§3.2 règle 6)
            'series_sans_badge' => $sansBadge,    // séries passées sous le seuil, à revoir (§3.2 règle 7, §3.3)
        ];
    }

    /**
     * Examen final réservé aux abonnés (décision PO du 30/11/2026) : il tire des questions
     * dans toutes les séries, payantes comprises. Jamais « gratuite ».
     */
    public function accesExamenFinal(?int $seriesGratuites, bool $abonne): string
    {
        return match (true) {
            $seriesGratuites === null => self::ACCES_LIBRE,
            $abonne => self::ACCES_ABONNEMENT,
            default => self::ACCES_PAYANTE,
        };
    }

    /**
     * Accès commercial de la série à la position $index (0 = première du parcours).
     * Public : le serveur l'applique aussi au catalogue et aux paquets (AccesContenu).
     */
    public function acces(int $index, ?int $seriesGratuites, bool $abonne): string
    {
        return match (true) {
            $seriesGratuites === null => self::ACCES_LIBRE,
            $index < $seriesGratuites => self::ACCES_GRATUITE,
            $abonne => self::ACCES_ABONNEMENT,
            default => self::ACCES_PAYANTE,
        };
    }

    /**
     * L'état vient du téléphone (synchronisation) : sa forme est vérifiée à l'exécution.
     *
     * @return array{apprentissage_termine: bool, examens: list<array{bonnes: int, total: int}>}
     */
    private function lireEtat(int|string $id, mixed $etat): array
    {
        if (! is_array($etat)) {
            throw new InvalidArgumentException("État de la série « {$id} » mal formé : un tableau est attendu.");
        }

        $termine = $etat['apprentissage_termine'] ?? false;
        if (! is_bool($termine)) {
            throw new InvalidArgumentException("État de la série « {$id} » mal formé : « apprentissage_termine » doit être un booléen.");
        }

        $examens = $etat['examens'] ?? [];
        if (! is_array($examens)) {
            throw new InvalidArgumentException("État de la série « {$id} » mal formé : « examens » doit être une liste.");
        }

        $propres = [];
        foreach ($examens as $examen) {
            if (! is_array($examen) || ! is_int($examen['bonnes'] ?? null) || ! is_int($examen['total'] ?? null)) {
                throw new InvalidArgumentException("Examen de la série « {$id} » mal formé : « bonnes » et « total » (entiers) sont obligatoires.");
            }
            // Valide 0 ≤ bonnes ≤ total et total > 0.
            $this->seuils->pourcentage($examen['bonnes'], $examen['total']);
            $propres[] = ['bonnes' => $examen['bonnes'], 'total' => $examen['total']];
        }

        return ['apprentissage_termine' => $termine, 'examens' => $propres];
    }
}

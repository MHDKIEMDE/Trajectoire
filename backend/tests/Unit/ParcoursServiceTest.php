<?php

use App\Services\ParcoursService;
use App\Services\SeuilService;

function etatAppris(array $examens = []): array
{
    return [
        'apprentissage_termine' => true,
        'examens' => array_map(fn (array $e) => ['bonnes' => $e[0], 'total' => $e[1]], $examens),
    ];
}

/** @return list<string> */
function statuts(array $parcours): array
{
    return array_column($parcours['series'], 'statut');
}

describe('déblocage des séries (§3.2 règles 1 et 4)', function () {
    it('n\'ouvre que la série 1 pour un nouveau candidat', function () {
        $parcours = (new ParcoursService)->calculer([57, 12, 33], [], 83);

        expect(statuts($parcours))->toBe(['ouverte', 'verrouillee', 'verrouillee'])
            ->and($parcours['series'][0]['raison'])->toBe(ParcoursService::RAISON_PREMIERE_SERIE)
            ->and($parcours['series'][1]['raison'])->toBe(ParcoursService::RAISON_PRECEDENTE_NON_APPRISE)
            ->and(array_column($parcours['series'], 'numero'))->toBe([1, 2, 3])
            ->and(array_column($parcours['series'], 'id'))->toBe([57, 12, 33]);
    });

    it('ouvre la série suivante et l\'examen dès la fin de l\'apprentissage, quel que soit le score', function () {
        $parcours = (new ParcoursService)->calculer([1, 2, 3], [1 => etatAppris()], 83);

        expect(statuts($parcours))->toBe(['apprise', 'ouverte', 'verrouillee'])
            ->and($parcours['series'][0]['examen_ouvert'])->toBeTrue()
            ->and($parcours['series'][1]['examen_ouvert'])->toBeFalse()
            ->and($parcours['series'][1]['raison'])->toBe(ParcoursService::RAISON_PRECEDENTE_APPRISE);
    });

    it('n\'ouvre pas la suite si l\'apprentissage n\'est pas fini', function () {
        $parcours = (new ParcoursService)->calculer([1, 2], [1 => ['apprentissage_termine' => false]], 83);

        expect(statuts($parcours))->toBe(['ouverte', 'verrouillee'])
            ->and($parcours['series'][0]['examen_ouvert'])->toBeFalse();
    });

    it('déverrouille en cascade toute la chaîne apprise', function () {
        $etats = [1 => etatAppris(), 2 => etatAppris(), 3 => etatAppris()];
        $parcours = (new ParcoursService)->calculer([1, 2, 3, 4, 5], $etats, 83);

        expect(statuts($parcours))->toBe(['apprise', 'apprise', 'apprise', 'ouverte', 'verrouillee']);
    });

    it('considère une série comme apprise si un examen a été passé', function () {
        $parcours = (new ParcoursService)->calculer([1, 2], [1 => ['examens' => [['bonnes' => 3, 'total' => 40]]]], 83);

        expect(statuts($parcours))->toBe(['apprise', 'ouverte']);
    });

    it('garde ouverte une série déjà travaillée après un réordonnancement', function () {
        $parcours = (new ParcoursService)->calculer([1, 99, 2], [1 => etatAppris(), 2 => etatAppris()], 83);

        expect(statuts($parcours))->toBe(['apprise', 'ouverte', 'apprise'])
            ->and($parcours['series'][2]['raison'])->toBe(ParcoursService::RAISON_PROGRESSION_EXISTANTE);
    });

    it('ignore les états de séries retirées et accepte des ids en chaîne', function () {
        $parcours = (new ParcoursService)->calculer(['S-1', 'S-2'], ['S-1' => etatAppris(), 'S-404' => etatAppris()], 83);

        expect(statuts($parcours))->toBe(['apprise', 'ouverte']);
    });
});

describe('badge « validée » (§3.2 règle 5, points ouverts n° 1 et 2)', function () {
    it('applique le seuil réglable', function (float $seuil, int $bonnes, int $total, string $statut) {
        $parcours = (new ParcoursService)->calculer([1], [1 => etatAppris([[$bonnes, $total]])], $seuil);

        expect($parcours['series'][0]['statut'])->toBe($statut)
            ->and($parcours['series'][0]['badge'])->toBe($statut === 'validee');
    })->with([
        '83 % : 30/36' => [83, 30, 36, 'validee'],
        '83 % : 29/36' => [83, 29, 36, 'apprise'],
        '83 % : 25/30' => [83, 25, 30, 'validee'],
        '83 % : 24/30' => [83, 24, 30, 'apprise'],
        '62 % : 25/40' => [62, 25, 40, 'validee'],
        '62 % : 24/40' => [62, 24, 40, 'apprise'],
        '62 % : 22/36' => [62, 22, 36, 'apprise'],
    ]);

    it('suit le mode d\'arrondi du SeuilService injecté', function () {
        $etats = [1 => etatAppris([[22, 36]])];

        expect((new ParcoursService(new SeuilService(SeuilService::ARRONDI_PROCHE)))->calculer([1], $etats, 62)['series'][0]['badge'])->toBeTrue()
            ->and((new ParcoursService(new SeuilService))->calculer([1], $etats, 62)['series'][0]['badge'])->toBeFalse();
    });

    it('accorde le badge si au moins un examen atteint le seuil, et retient le meilleur score', function () {
        $parcours = (new ParcoursService)->calculer([1], [1 => etatAppris([[20, 36], [31, 36], [25, 36]])], 83);

        expect($parcours['series'][0]['badge'])->toBeTrue()
            ->and($parcours['series'][0]['meilleur_score'])->toBe(['bonnes' => 31, 'total' => 36, 'pourcentage' => 86.11]);
    });

    it('compare les meilleurs scores en pourcentage, même si la taille de la série a changé', function () {
        $parcours = (new ParcoursService)->calculer([1], [1 => etatAppris([[30, 40], [28, 36]])], 83);

        expect($parcours['series'][0]['meilleur_score']['bonnes'])->toBe(28); // 77,78 % > 75 %
    });

    it('n\'a pas de meilleur score sans examen', function () {
        expect((new ParcoursService)->calculer([1], [], 83)['series'][0]['meilleur_score'])->toBeNull();
    });
});

describe('examen final (§3.2 règle 6)', function () {
    it('reste fermé et liste les examens manquants', function () {
        $etats = [1 => etatAppris([[30, 30]]), 2 => etatAppris([[30, 30]]), 3 => etatAppris()];
        $final = (new ParcoursService)->calculer([1, 2, 3, 4], $etats, 83)['examen_final'];

        expect($final)->toBe([
            'ouvert' => false,
            'raison' => ParcoursService::RAISON_FINAL_EXAMENS_MANQUANTS,
            'series_manquantes' => [3, 4],
            'series_sans_badge' => [],
            'acces' => ParcoursService::ACCES_LIBRE,
        ]);
    });

    it('s\'ouvre quand tous les examens sont passés, même sous le seuil', function () {
        $etats = [1 => etatAppris([[0, 30]]), 2 => etatAppris([[36, 40]])];
        $final = (new ParcoursService)->calculer([1, 2], $etats, 83)['examen_final'];

        expect($final['ouvert'])->toBeTrue()
            ->and($final['raison'])->toBe(ParcoursService::RAISON_FINAL_TOUS_PASSES)
            ->and($final['series_sans_badge'])->toBe([1]);
    });

    it('reste fermé sans aucune série', function () {
        $parcours = (new ParcoursService)->calculer([], [], 83);

        expect($parcours['series'])->toBe([])
            ->and($parcours['examen_final']['ouvert'])->toBeFalse()
            ->and($parcours['examen_final']['raison'])->toBe(ParcoursService::RAISON_FINAL_AUCUNE_SERIE);
    });
});

describe('accès payant, séparé du déblocage pédagogique (§12.2, point ouvert n° 7)', function () {
    it('calcule l\'accès selon le nombre de séries gratuites et l\'abonnement', function (?int $gratuites, bool $abonne, array $acces) {
        $parcours = (new ParcoursService)->calculer([1, 2, 3, 4], [], 83, $gratuites, $abonne);

        expect(array_column($parcours['series'], 'acces'))->toBe($acces)
            ->and(statuts($parcours))->toBe(['ouverte', 'verrouillee', 'verrouillee', 'verrouillee']);
    })->with([
        'paiement désactivé' => [null, false, ['libre', 'libre', 'libre', 'libre']],
        '2 gratuites' => [2, false, ['gratuite', 'gratuite', 'payante', 'payante']],
        '3 gratuites' => [3, false, ['gratuite', 'gratuite', 'gratuite', 'payante']],
        '2 gratuites, abonné' => [2, true, ['gratuite', 'gratuite', 'abonnement', 'abonnement']],
        '0 gratuite' => [0, false, ['payante', 'payante', 'payante', 'payante']],
    ]);

    it('réserve l\'examen final aux abonnés quand le paiement est actif (décision PO)', function (?int $gratuites, bool $abonne, string $acces) {
        $tout = [1 => etatAppris(examens: [[40, 40]]), 2 => etatAppris(examens: [[40, 40]])];
        $parcours = (new ParcoursService)->calculer([1, 2], $tout, 83, $gratuites, $abonne);

        // L'ouverture pédagogique ne dépend pas de l'abonnement : seul « acces » change.
        expect($parcours['examen_final'])->toMatchArray(['ouvert' => true, 'acces' => $acces]);
    })->with([
        'paiement désactivé' => [null, false, 'libre'],
        'toutes les séries gratuites, non abonné' => [3, false, 'payante'],
        'non abonné' => [1, false, 'payante'],
        'abonné' => [1, true, 'abonnement'],
    ]);

    it('ne modifie pas le statut pédagogique d\'une série payante', function () {
        $parcours = (new ParcoursService)->calculer([1, 2, 3], [1 => etatAppris(), 2 => etatAppris()], 83, 2);

        expect($parcours['series'][2])->toMatchArray(['statut' => 'ouverte', 'acces' => 'payante']);
    });
});

describe('erreurs', function () {
    it('refuse une entrée invalide', function (array $ordre, array $etats, float $seuil, ?int $gratuites, string $message) {
        expect(fn () => (new ParcoursService)->calculer($ordre, $etats, $seuil, $gratuites))
            ->toThrow(InvalidArgumentException::class, $message);
    })->with([
        'série en double' => [[1, 2, 1], [], 83, null, 'deux fois'],
        'seuil > 100' => [[1], [], 101, null, 'Seuil invalide'],
        'seuil < 0' => [[1], [], -1, null, 'Seuil invalide'],
        'seuil NaN' => [[1], [], NAN, null, 'Seuil invalide'],
        'gratuites négatives' => [[1], [], 83, -1, 'séries gratuites'],
        'état non tableau' => [[1], [1 => 'appris'], 83, null, 'mal formé'],
        'apprentissage non booléen' => [[1], [1 => ['apprentissage_termine' => 1]], 83, null, 'booléen'],
        'examens non liste' => [[1], [1 => ['examens' => 'x']], 83, null, 'liste'],
        'examen sans total' => [[1], [1 => ['examens' => [['bonnes' => 3]]]], 83, null, 'mal formé'],
        'examen en chaîne' => [[1], [1 => ['examens' => [['bonnes' => '3', 'total' => 30]]]], 83, null, 'mal formé'],
        'bonnes > total' => [[1], [1 => etatAppris([[31, 30]])], 83, null, 'bonnes réponses invalide'],
        'total nul' => [[1], [1 => etatAppris([[0, 0]])], 83, null, 'strictement positif'],
    ]);

    it('donne un message clair', function () {
        (new ParcoursService)->calculer([1, 2, 1], [], 83);
    })->throws(InvalidArgumentException::class, 'La série « 1 » apparaît deux fois');

    it('refuse un id de série invalide', function () {
        (new ParcoursService)->calculer([1.5], [], 83);
    })->throws(InvalidArgumentException::class, 'Id de série invalide');
});

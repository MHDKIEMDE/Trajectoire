<?php

use App\Services\TirageExamenFinal;

/** 11 séries de 40 questions, ids serie * 1000 + rang. */
function onzeSeries(int $taille = 40): array
{
    $series = [];
    for ($s = 1; $s <= 11; $s++) {
        $series[$s] = range($s * 1000 + 1, $s * 1000 + $taille);
    }

    return $series;
}

/** @return list<int|string> */
function idsTires(array $tirage): array
{
    return array_column($tirage, 'question');
}

describe('cas nominal (§3.2 règle 8)', function () {
    it('tire 30 questions par défaut, sans doublon, parmi les séries publiées', function () {
        $series = onzeSeries();
        $tirage = (new TirageExamenFinal)->tirer($series);
        $ids = idsTires($tirage);

        expect(TirageExamenFinal::NOMBRE_PAR_DEFAUT)->toBe(30)
            ->and($tirage)->toHaveCount(30)
            ->and(array_unique($ids))->toHaveCount(30);

        foreach ($tirage as $entree) {
            expect($series[$entree['serie']])->toContain($entree['question']);
        }
    });

    it('respecte le nombre passé en paramètre', function (int $nombre) {
        expect((new TirageExamenFinal)->tirer(onzeSeries(), $nombre))->toHaveCount($nombre);
    })->with([1, 11, 40, 440]);

    it('représente toutes les séries, proportionnellement à leur taille', function () {
        $series = [1 => range(1, 60), 2 => range(101, 120), 3 => range(201, 220)]; // 60 / 20 / 20 sur 100
        foreach (range(1, 30) as $graine) {
            $compte = array_count_values(array_column((new TirageExamenFinal)->tirer($series, 30, graine: $graine), 'serie'));
            ksort($compte);
            expect($compte)->toBe([1 => 18, 2 => 6, 3 => 6]); // parts entières : aucun hasard sur la répartition
        }
    });

    it('répartit le reste au hasard entre les séries à part fractionnaire', function () {
        $vus = [];
        foreach (range(1, 200) as $graine) {
            $compte = array_count_values(array_column((new TirageExamenFinal)->tirer(onzeSeries(), 30, graine: $graine), 'serie'));
            foreach ($compte as $serie => $n) {
                expect($n)->toBeIn([2, 3]); // 30 × 40 / 440 = 2,73
                $vus[$serie][$n] = true;
            }
            expect(array_sum($compte))->toBe(30)->and($compte)->toHaveCount(11);
        }
        foreach ($vus as $valeurs) {
            expect(array_keys($valeurs))->toEqualCanonicalizing([2, 3]); // chaque série reçoit parfois l'extra
        }
    });

    it('mélange l\'ordre de présentation (pas groupé par série)', function () {
        $groupes = 0;
        foreach (range(1, 20) as $graine) {
            $seriesDansLOrdre = array_column((new TirageExamenFinal)->tirer(onzeSeries(), 30, graine: $graine), 'serie');
            $tries = $seriesDansLOrdre;
            sort($tries);
            $groupes += (int) ($seriesDansLOrdre === $tries);
        }
        expect($groupes)->toBe(0);
    });

    it('ignore les séries vides', function () {
        $tirage = (new TirageExamenFinal)->tirer([1 => [], 2 => [5, 6, 7]], 2);

        expect(array_unique(array_column($tirage, 'serie')))->toBe([2]);
    });

    it('accepte des ids de questions en chaîne et distingue 12 de « 12 »', function () {
        $tirage = (new TirageExamenFinal)->tirer([1 => [12, 13], 2 => ['12', '13']], 4);

        expect(idsTires($tirage))->toEqualCanonicalizing([12, 13, '12', '13']);
    });
});

describe('différent à chaque essai', function () {
    it('ne reprend aucune question du tirage précédent quand le pool le permet', function () {
        $tirage = new TirageExamenFinal;
        $precedent = [];
        foreach (range(1, 14) as $essai) { // 440 / 30 : 14 essais sans aucune répétition consécutive
            $ids = idsTires($tirage->tirer(onzeSeries(), 30, $precedent));
            expect(array_intersect($ids, $precedent))->toBe([]);
            $precedent = $ids;
        }
    });

    it('produit un ensemble différent même quand le recouvrement est inévitable', function () {
        $series = [1 => [101, 102, 103], 2 => [201, 202, 203]];
        $precedent = [101, 102, 103, 201, 202];
        foreach (range(1, 50) as $graine) {
            $ids = idsTires((new TirageExamenFinal)->tirer($series, 5, $precedent, $graine));
            expect($ids)->toContain(203);
        }
    });

    it('échange une question quand la stratification retomberait sur le même tirage', function () {
        $serieA = range(1001, 1010);
        foreach (range(1, 50) as $graine) {
            $ids = idsTires((new TirageExamenFinal)->tirer([1 => $serieA, 2 => [2001]], 10, $serieA, $graine));
            expect($ids)->toContain(2001)->and(array_unique($ids))->toHaveCount(10);
        }
    });

    it('renvoie le même ensemble quand le pool vaut exactement N (seul choix possible)', function () {
        $ids = idsTires((new TirageExamenFinal)->tirer([1 => [1, 2, 3], 2 => [4, 5]], 5, [1, 2, 3, 4, 5]));

        expect($ids)->toEqualCanonicalizing([1, 2, 3, 4, 5]);
    });

    it('ignore les ids du tirage précédent absents du pool', function () {
        $ids = idsTires((new TirageExamenFinal)->tirer([1 => [1, 2, 3]], 2, [99, 'x', 1.5]));

        expect($ids)->toHaveCount(2);
    });
});

describe('graine', function () {
    it('est déterministe avec une graine', function () {
        $tirage = new TirageExamenFinal;

        expect($tirage->tirer(onzeSeries(), 30, graine: 42))->toBe($tirage->tirer(onzeSeries(), 30, graine: 42))
            ->and($tirage->tirer(onzeSeries(), 30, graine: 42))->not->toBe($tirage->tirer(onzeSeries(), 30, graine: 43));
    });

    it('varie sans graine', function () {
        $tirage = new TirageExamenFinal;

        expect(idsTires($tirage->tirer(onzeSeries())))->not->toBe(idsTires($tirage->tirer(onzeSeries())));
    });
});

describe('erreurs', function () {
    it('refuse une entrée invalide avec un message clair', function (array $series, int $nombre, string $message) {
        expect(fn () => (new TirageExamenFinal)->tirer($series, $nombre))
            ->toThrow(InvalidArgumentException::class, $message);
    })->with([
        'moins de questions que N' => [[1 => [1, 2], 2 => [3]], 30, "Pas assez de questions pour l'examen final : 3 disponible(s) dans les séries publiées pour 30 demandée(s)."],
        'aucune série' => [[], 30, 'Pas assez de questions'],
        'que des séries vides' => [[1 => [], 2 => []], 1, 'Pas assez de questions'],
        'N nul' => [[1 => [1]], 0, 'strictement positif'],
        'N négatif' => [[1 => [1]], -1, 'strictement positif'],
        'question dans deux séries' => [[1 => [1, 2], 2 => [2]], 1, 'La question « 2 » apparaît deux fois'],
        'doublon dans une série' => [[1 => [1, 1, 2]], 1, 'apparaît deux fois'],
        'série non liste' => [[1 => 5], 1, 'mal formée'],
        'id de question invalide' => [[1 => [1.5]], 1, 'Id de question invalide'],
    ]);
});

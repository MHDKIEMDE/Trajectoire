<?php

use App\Services\SeuilService;

describe('bonnesReponsesRequises (arrondi au supérieur, défaut)', function () {
    it('calcule le nombre requis', function (int $total, float $seuil, int $attendu) {
        expect((new SeuilService)->bonnesReponsesRequises($total, $seuil))->toBe($attendu);
    })->with([
        '83 % de 30 = 24,9 → 25 (examen final)' => [30, 83, 25],
        '83 % de 36 = 29,88 → 30' => [36, 83, 30],
        '83 % de 40 = 33,2 → 34' => [40, 83, 34],
        '62 % de 30 = 18,6 → 19' => [30, 62, 19],
        '62 % de 36 = 22,32 → 23' => [36, 62, 23],
        '62 % de 40 = 24,8 → 25 (ancien 25/40)' => [40, 62, 25],
        '62 % de 50 = 31 exact (piège flottant)' => [50, 62, 31],
        '56 % de 100 = 56 exact (piège flottant)' => [100, 56, 56],
        '0 %' => [30, 0, 0],
        '100 %' => [30, 100, 30],
    ]);

    it('n\'est pas piégé par les flottants (ceil(100 × 0,56) donne 57 au lieu de 56)', function (int $total, float $seuil, int $attendu) {
        expect((int) ceil($total * ($seuil / 100)))->toBe($attendu + 1) // le calcul naïf se trompe
            ->and((new SeuilService)->bonnesReponsesRequises($total, $seuil))->toBe($attendu);
    })->with([
        '56 % de 100' => [100, 56, 56],
        '7 % de 100' => [100, 7, 7],
        '14 % de 50' => [50, 14, 7],
    ]);
});

describe('bonnesReponsesRequises (arrondi au plus proche)', function () {
    it('calcule le nombre requis', function (int $total, float $seuil, int $attendu) {
        expect((new SeuilService(SeuilService::ARRONDI_PROCHE))->bonnesReponsesRequises($total, $seuil))->toBe($attendu);
    })->with([
        '83 % de 30 → 25' => [30, 83, 25],
        '83 % de 36 → 30' => [36, 83, 30],
        '83 % de 40 = 33,2 → 33' => [40, 83, 33],
        '62 % de 30 → 19' => [30, 62, 19],
        '62 % de 36 = 22,32 → 22' => [36, 62, 22],
        '62 % de 40 → 25' => [40, 62, 25],
        '50 % de 3 = 1,5 → 2' => [3, 50, 2],
    ]);
});

describe('estAuDessusDuSeuil', function () {
    it('applique le seuil (inclus) en mode ceil', function (int $bonnes, int $total, float $seuil, bool $attendu) {
        expect((new SeuilService)->estAuDessusDuSeuil($bonnes, $total, $seuil))->toBe($attendu);
    })->with([
        '25/30 à 83 % (83,33 %)' => [25, 30, 83, true],
        '24/30 à 83 %' => [24, 30, 83, false],
        '30/36 à 83 %' => [30, 36, 83, true],
        '29/36 à 83 %' => [29, 36, 83, false],
        '34/40 à 83 %' => [34, 40, 83, true],
        '33/40 à 83 %' => [33, 40, 83, false],
        '19/30 à 62 %' => [19, 30, 62, true],
        '18/30 à 62 %' => [18, 30, 62, false],
        '23/36 à 62 %' => [23, 36, 62, true],
        '22/36 à 62 %' => [22, 36, 62, false],
        '25/40 à 62 %' => [25, 40, 62, true],
        '24/40 à 62 %' => [24, 40, 62, false],
    ]);

    it('est plus permissif en mode round sur les cas qui divergent', function () {
        $round = new SeuilService(SeuilService::ARRONDI_PROCHE);

        expect($round->estAuDessusDuSeuil(33, 40, 83))->toBeTrue()   // 82,5 %
            ->and($round->estAuDessusDuSeuil(22, 36, 62))->toBeTrue(); // 61,11 %
    });

    it('est cohérent avec l\'examen final « 25/30 (83 %) » dans les deux modes', function (string $mode) {
        $service = new SeuilService($mode);

        expect($service->bonnesReponsesRequises(30, SeuilService::SEUIL_EXAMEN_FINAL))->toBe(25)
            ->and($service->estAuDessusDuSeuil(25, 30, SeuilService::SEUIL_EXAMEN_FINAL))->toBeTrue()
            ->and($service->estAuDessusDuSeuil(24, 30, SeuilService::SEUIL_EXAMEN_FINAL))->toBeFalse();
    })->with([SeuilService::ARRONDI_SUPERIEUR, SeuilService::ARRONDI_PROCHE]);

    it('en mode ceil, équivaut à « pourcentage obtenu ≥ seuil »', function () {
        $service = new SeuilService;
        foreach ([30, 36, 40] as $total) {
            foreach ([62, 83] as $seuil) {
                for ($bonnes = 0; $bonnes <= $total; $bonnes++) {
                    expect($service->estAuDessusDuSeuil($bonnes, $total, $seuil))
                        ->toBe($bonnes * 100 >= $seuil * $total, "{$bonnes}/{$total} à {$seuil} %");
                }
            }
        }
    });
});

describe('cas limites', function () {
    it('refuse un total nul ou négatif', function (int $total) {
        (new SeuilService)->bonnesReponsesRequises($total, 83);
    })->with([0, -5])->throws(InvalidArgumentException::class, 'strictement positif');

    it('refuse un total nul dans estAuDessusDuSeuil', function () {
        (new SeuilService)->estAuDessusDuSeuil(25, 0, 83);
    })->throws(InvalidArgumentException::class, 'strictement positif');

    it('refuse un seuil hors de [0 ; 100]', function (float $seuil) {
        (new SeuilService)->bonnesReponsesRequises(30, $seuil);
    })->with([-1, 100.5, NAN])->throws(InvalidArgumentException::class, 'Seuil invalide');

    it('refuse un nombre de bonnes réponses impossible', function (int $bonnes) {
        (new SeuilService)->estAuDessusDuSeuil($bonnes, 30, 83);
    })->with([-1, 31])->throws(InvalidArgumentException::class, 'bonnes réponses invalide');

    it('refuse un mode d\'arrondi inconnu', function () {
        new SeuilService('floor');
    })->throws(InvalidArgumentException::class, "Mode d'arrondi inconnu");
});

describe('pourcentage', function () {
    it('calcule le pourcentage à 2 décimales', function (int $bonnes, int $total, float $attendu) {
        expect((new SeuilService)->pourcentage($bonnes, $total))->toBe($attendu);
    })->with([
        '30/36' => [30, 36, 83.33],
        '25/30' => [25, 30, 83.33],
        '20/36' => [20, 36, 55.56],
        '0/30' => [0, 30, 0.0],
        '30/30' => [30, 30, 100.0],
    ]);

    it('refuse les valeurs impossibles', function (int $bonnes, int $total) {
        (new SeuilService)->pourcentage($bonnes, $total);
    })->with([[1, 0], [-1, 30], [31, 30]])->throws(InvalidArgumentException::class);

    it('expose les deux seuils candidats du badge de série (point ouvert n° 1)', function () {
        $service = new SeuilService;

        expect($service->bonnesReponsesRequises(40, SeuilService::SEUIL_BADGE_SERIE_ANCIEN_25_SUR_40))->toBe(25)
            ->and($service->bonnesReponsesRequises(30, SeuilService::SEUIL_BADGE_SERIE_COMME_FINAL))->toBe(25);
    });
});

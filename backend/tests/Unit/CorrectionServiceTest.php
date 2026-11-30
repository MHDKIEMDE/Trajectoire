<?php

use App\Services\CorrectionService;

beforeEach(function () {
    $this->correction = new CorrectionService;
});

describe('estJuste', function () {
    it('accepte A-D quand le corrigé est A-D', function () {
        expect($this->correction->estJuste(['A', 'D'], ['A', 'D']))->toBeTrue();
    });

    it('refuse A seul quand le corrigé est A-D', function () {
        expect($this->correction->estJuste(['A'], ['A', 'D']))->toBeFalse();
    });

    it('refuse A-B-D quand le corrigé est A-D', function () {
        expect($this->correction->estJuste(['A', 'B', 'D'], ['A', 'D']))->toBeFalse();
    });

    it('compte une faute quand rien n\'est coché (temps écoulé)', function () {
        expect($this->correction->estJuste([], ['A', 'D']))->toBeFalse();
    });

    it('ignore l\'ordre, la casse, les doublons et les espaces', function (array $cochees) {
        expect($this->correction->estJuste($cochees, ['A', 'D']))->toBeTrue();
    })->with([
        'ordre inversé' => [['D', 'A']],
        'minuscules' => [['a', 'd']],
        'casse mixte' => [['a', 'D']],
        'doublons' => [['A', 'a', 'D', 'D']],
        'espaces' => [[' a ', 'D ']],
    ]);

    it('normalise aussi le corrigé', function () {
        expect($this->correction->estJuste(['A', 'D'], ['d', 'a', 'A']))->toBeTrue();
    });

    it('gère les questions OUI/NON en A-B puis C-D', function (array $cochees, bool $attendu) {
        // Corrigé : OUI à la 1re affirmation (A), NON à la 2e (D).
        expect($this->correction->estJuste($cochees, ['A', 'D']))->toBe($attendu);
    })->with([
        'OUI puis NON' => [['A', 'D'], true],
        'NON puis NON' => [['B', 'D'], false],
        'OUI puis OUI' => [['A', 'C'], false],
        '1re seulement' => [['A'], false],
        '2e seulement' => [['D'], false],
        'OUI et NON sur la 1re' => [['A', 'B', 'D'], false],
    ]);

    it('rejette une lettre hors A-D', function () {
        $this->correction->estJuste(['E'], ['A']);
    })->throws(InvalidArgumentException::class, 'Lettre invalide');

    it('rejette une valeur non textuelle', function () {
        $this->correction->estJuste([1], ['A']);
    })->throws(InvalidArgumentException::class, 'Lettre invalide');

    it('rejette un corrigé vide', function () {
        $this->correction->estJuste(['A'], []);
    })->throws(InvalidArgumentException::class, 'Corrigé vide');
});

describe('detail', function () {
    it('donne vert, rouge, entouré de vert et neutre', function () {
        expect($this->correction->detail(['A', 'B'], ['A', 'D']))->toBe([
            'A' => CorrectionService::BONNE_COCHEE,
            'B' => CorrectionService::MAUVAISE_COCHEE,
            'C' => CorrectionService::NEUTRE,
            'D' => CorrectionService::BONNE_OUBLIEE,
        ]);
    });

    it('entoure toutes les bonnes réponses quand rien n\'est coché', function () {
        expect($this->correction->detail([], ['B', 'C']))->toBe([
            'A' => 'neutre',
            'B' => 'bonne_oubliee',
            'C' => 'bonne_oubliee',
            'D' => 'neutre',
        ]);
    });

    it('normalise la casse des lettres cochées', function () {
        expect($this->correction->detail(['a', 'd', 'd'], ['A', 'D']))->toBe([
            'A' => 'bonne_cochee',
            'B' => 'neutre',
            'C' => 'neutre',
            'D' => 'bonne_cochee',
        ]);
    });

    it('se limite aux lettres actives (question à 2 choix)', function () {
        expect($this->correction->detail(['B'], ['A'], ['A', 'B']))->toBe([
            'A' => 'bonne_oubliee',
            'B' => 'mauvaise_cochee',
        ]);
    });
});

describe('score', function () {
    it('compte les bonnes réponses et le pourcentage', function () {
        expect($this->correction->score([
            ['cochees' => ['A', 'D'], 'corrige' => ['A', 'D']],
            ['cochees' => ['A'], 'corrige' => ['A', 'D']],
            ['cochees' => ['b'], 'corrige' => ['B']],
        ]))->toBe(['bonnes' => 2, 'total' => 3, 'pourcentage' => 66.67]);
    });

    it('compte 0 % quand tout est faux ou non répondu', function () {
        expect($this->correction->score([
            ['cochees' => [], 'corrige' => ['A']],
            ['cochees' => ['C'], 'corrige' => ['A']],
        ]))->toBe(['bonnes' => 0, 'total' => 2, 'pourcentage' => 0.0]);
    });

    it('donne 25/30 = 83,33 % pour l\'examen final', function () {
        $copie = array_merge(
            array_fill(0, 25, ['cochees' => ['A'], 'corrige' => ['A']]),
            array_fill(0, 5, ['cochees' => ['B'], 'corrige' => ['A']]),
        );

        expect($this->correction->score($copie))->toBe(['bonnes' => 25, 'total' => 30, 'pourcentage' => 83.33]);
    });

    it('refuse une copie vide (total 0)', function () {
        $this->correction->score([]);
    })->throws(InvalidArgumentException::class, 'total = 0');

    it('refuse une réponse mal formée', function () {
        $this->correction->score([['cochees' => ['A']]]);
    })->throws(InvalidArgumentException::class, 'mal formée');
});

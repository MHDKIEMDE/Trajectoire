<?php

use App\Services\CorrectionService;
use App\Services\ParcoursService;
use App\Services\SeuilService;
use App\Services\TirageExamenFinal;

/*
 * Rejoue les cas de tests/fixtures/regles-metier.json (partagés avec l'app Flutter)
 * pour garantir que la fixture reste alignée sur l'implémentation PHP.
 */
function fixtureReglesMetier(): array
{
    return json_decode(
        file_get_contents(__DIR__.'/../fixtures/regles-metier.json'),
        true,
        flags: JSON_THROW_ON_ERROR,
    );
}

it('respecte les cas est_juste de la fixture', function () {
    $service = new CorrectionService;
    foreach (fixtureReglesMetier()['est_juste'] as $cas) {
        expect($service->estJuste($cas['cochees'], $cas['corrige']))->toBe($cas['attendu'], $cas['nom']);
    }
});

it('respecte les cas detail de la fixture', function () {
    $service = new CorrectionService;
    foreach (fixtureReglesMetier()['detail'] as $cas) {
        $detail = isset($cas['lettres'])
            ? $service->detail($cas['cochees'], $cas['corrige'], $cas['lettres'])
            : $service->detail($cas['cochees'], $cas['corrige']);
        expect($detail)->toBe($cas['attendu'], $cas['nom']);
    }
});

it('respecte les cas score de la fixture', function () {
    $service = new CorrectionService;
    foreach (fixtureReglesMetier()['score'] as $cas) {
        $score = $service->score($cas['copie']);
        expect($score['bonnes'])->toBe($cas['attendu']['bonnes'], $cas['nom'])
            ->and($score['total'])->toBe($cas['attendu']['total'], $cas['nom'])
            ->and($score['pourcentage'])->toEqual($cas['attendu']['pourcentage'], $cas['nom']);
    }
});

it('respecte les cas de seuil de la fixture dans les deux modes', function (string $mode) {
    $service = new SeuilService($mode);
    $fixture = fixtureReglesMetier();

    foreach ($fixture['bonnes_reponses_requises'] as $cas) {
        expect($service->bonnesReponsesRequises($cas['total'], $cas['seuil']))
            ->toBe($cas[$mode], "{$cas['seuil']} % de {$cas['total']} ({$mode})");
    }

    foreach ($fixture['est_au_dessus_du_seuil'] as $cas) {
        expect($service->estAuDessusDuSeuil($cas['bonnes'], $cas['total'], $cas['seuil']))
            ->toBe($cas[$mode], "{$cas['bonnes']}/{$cas['total']} à {$cas['seuil']} % ({$mode})");
    }
})->with([SeuilService::ARRONDI_SUPERIEUR, SeuilService::ARRONDI_PROCHE]);

it('lève une exception pour chaque cas d\'erreur de la fixture', function () {
    $correction = new CorrectionService;
    $seuil = new SeuilService;

    foreach (fixtureReglesMetier()['erreurs'] as $cas) {
        $appel = match ($cas['fonction']) {
            'bonnes_reponses_requises' => fn () => $seuil->bonnesReponsesRequises($cas['total'], $cas['seuil']),
            'est_au_dessus_du_seuil' => fn () => $seuil->estAuDessusDuSeuil($cas['bonnes'], $cas['total'], $cas['seuil']),
            'score' => fn () => $correction->score($cas['copie']),
            'est_juste' => fn () => $correction->estJuste($cas['cochees'], $cas['corrige']),
        };

        expect($appel)->toThrow(InvalidArgumentException::class);
    }
});

/*
 * Sprint 2 (S2-7) : parcours et tirage de l'examen final.
 */
function fixtureParcours(array $cas): array
{
    $seuils = new SeuilService($cas['arrondi'] ?? SeuilService::ARRONDI_SUPERIEUR);

    return (new ParcoursService($seuils))->calculer(
        $cas['ordre'],
        $cas['etats'],
        $cas['seuil_badge'],
        $cas['series_gratuites'] ?? null,
        $cas['abonne'] ?? false,
    );
}

/** Compare seulement les clés présentes dans $attendu (convention de la fixture). */
function fixtureComparerPartiel(mixed $obtenu, mixed $attendu, string $chemin): void
{
    if (is_array($attendu) && $attendu !== [] && ! array_is_list($attendu)) {
        expect($obtenu)->toBeArray($chemin);
        foreach ($attendu as $cle => $valeur) {
            expect($obtenu)->toHaveKey($cle, message: "{$chemin}.{$cle}");
            fixtureComparerPartiel($obtenu[$cle], $valeur, "{$chemin}.{$cle}");
        }

        return;
    }

    if (is_array($attendu) && array_is_list($attendu) && $attendu !== [] && is_array($attendu[0])) {
        expect($obtenu)->toHaveCount(count($attendu), $chemin);
        foreach ($attendu as $i => $valeur) {
            fixtureComparerPartiel($obtenu[$i], $valeur, "{$chemin}[{$i}]");
        }

        return;
    }

    expect($obtenu)->toEqual($attendu, $chemin);
}

/** @return array<int|string, list<int|string>> */
function fixtureQuestionsTirage(array $cas): array
{
    if (isset($cas['questions_par_serie'])) {
        return $cas['questions_par_serie'];
    }

    $questions = [];
    foreach ($cas['tailles'] as $serie => $taille) {
        $questions[$serie] = array_map(fn (int $rang) => $serie * 1000 + $rang, range(1, $taille));
    }

    return $questions;
}

it('respecte les cas de parcours de la fixture', function () {
    foreach (fixtureReglesMetier()['parcours'] as $cas) {
        fixtureComparerPartiel(fixtureParcours($cas), $cas['attendu'], $cas['nom']);
    }
});

it('lève une exception pour chaque cas d\'erreur de parcours de la fixture', function () {
    foreach (fixtureReglesMetier()['parcours_erreurs'] as $cas) {
        expect(fn () => fixtureParcours($cas))->toThrow(InvalidArgumentException::class, null, $cas['nom']);
    }
});

it('respecte les propriétés des cas de tirage de la fixture', function (?int $graineDeBase) {
    $tirage = new TirageExamenFinal;

    foreach (fixtureReglesMetier()['tirage'] as $cas) {
        $questions = fixtureQuestionsTirage($cas);
        $pool = [];
        foreach ($questions as $serie => $ids) {
            foreach ($ids as $id) {
                $pool[$id] = $serie;
            }
        }
        $total = count($pool);
        $nombre = $cas['nombre'];
        $attendu = $cas['attendu'];
        $precedent = $cas['tirage_precedent'];

        for ($essai = 0; $essai < $cas['essais']; $essai++) {
            $message = "{$cas['nom']} (essai {$essai})";
            $resultat = $tirage->tirer($questions, $nombre, $precedent, $graineDeBase === null ? null : $graineDeBase + $essai);
            $ids = array_column($resultat, 'question');

            expect($resultat)->toHaveCount($attendu['taille'], $message);
            if ($attendu['sans_doublon']) {
                expect(array_unique($ids))->toHaveCount(count($ids), $message);
            }
            if ($attendu['sous_ensemble']) {
                foreach ($resultat as $entree) {
                    expect($pool)->toHaveKey($entree['question'], message: $message)
                        ->and($pool[$entree['question']])->toBe($entree['serie'], $message);
                }
            }
            if ($precedent !== [] && isset($attendu['different_du_precedent'])) {
                $a = $ids;
                $b = $precedent;
                sort($a);
                sort($b);
                expect($a !== $b)->toBe($attendu['different_du_precedent'], $message);
            }
            if ($precedent !== [] && isset($attendu['aucune_question_du_precedent'])) {
                expect(array_intersect($ids, $precedent) === [])->toBe($attendu['aucune_question_du_precedent'], $message);
            }
            if ($attendu['toutes_series_representees'] ?? false) {
                $nonVides = array_keys(array_filter($questions, fn (array $q) => $q !== []));
                expect(array_values(array_unique(array_column($resultat, 'serie'))))->toEqualCanonicalizing($nonVides, $message);
            }
            if ($attendu['repartition_proportionnelle'] ?? false) {
                $compte = array_count_values(array_map('strval', array_column($resultat, 'serie')));
                foreach ($questions as $serie => $ids2) {
                    $n = $compte[(string) $serie] ?? 0;
                    $bas = intdiv($nombre * count($ids2), $total);
                    $haut = (int) ceil($nombre * count($ids2) / $total);
                    expect($n)->toBeGreaterThanOrEqual($bas, $message)->toBeLessThanOrEqual($haut, $message);
                }
            }
            foreach ($attendu['doit_contenir'] ?? [] as $id) {
                expect($ids)->toContain($id);
            }

            $precedent = $ids;
        }
    }
})->with([
    'hasard cryptographique' => [null],
    'graines déterministes' => [1000],
]);

it('lève une exception pour chaque cas d\'erreur de tirage de la fixture', function () {
    foreach (fixtureReglesMetier()['tirage_erreurs'] as $cas) {
        expect(fn () => (new TirageExamenFinal)->tirer($cas['questions_par_serie'], $cas['nombre']))
            ->toThrow(InvalidArgumentException::class, null, $cas['nom']);
    }
});

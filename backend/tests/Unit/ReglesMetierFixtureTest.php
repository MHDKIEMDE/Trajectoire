<?php

use App\Services\CorrectionService;
use App\Services\SeuilService;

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

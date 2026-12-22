<?php

use App\Enums\CleReglage;
use App\Models\Reglage;
use App\Services\Reglages;
use App\Services\SeuilService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->reglages = app(Reglages::class);
});

it('renvoie les défauts du §8.2 quand la table est vide', function () {
    expect($this->reglages->tous())->toBe([
        'chrono_apprendre' => 15,
        'chrono_examen' => 20,
        'seuil_badge_serie' => 83.0,
        'seuil_examen_final' => 83.0,
        'mode_arrondi' => 'ceil',
        'examen_final_questions' => 30,
        'series_gratuites' => 3,
        'message_mini_test' => "Sur l'app Trajectoire, on va vous donner des astuces pour mieux réussir votre permis et passer votre examen en bonne et due forme.",
    ]);
});

it('écrit puis relit une valeur typée', function (CleReglage $cle, mixed $saisie, mixed $attendu) {
    $this->reglages->definir($cle, $saisie);

    expect($this->reglages->valeur($cle))->toBe($attendu)
        ->and(Reglage::firstWhere('cle', $cle->value)?->type)->toBe($cle->type());
})->with([
    'chrono entier' => [CleReglage::ChronoApprendre, 25, 25],
    'chrono saisi en texte' => [CleReglage::ChronoExamen, '30', 30],
    'seuil entier → décimal' => [CleReglage::SeuilBadgeSerie, 62, 62.0],
    'seuil au centième' => [CleReglage::SeuilExamenFinal, '83.33', 83.33],
    'arrondi' => [CleReglage::ModeArrondi, 'round', 'round'],
    'examen final' => [CleReglage::ExamenFinalQuestions, 40, 40],
    'séries gratuites' => [CleReglage::SeriesGratuites, 3, 3],
    'zéro série gratuite' => [CleReglage::SeriesGratuites, 0, 0],
]);

it('expose des accesseurs typés', function () {
    $this->reglages->definirPlusieurs(['chrono_apprendre' => 10, 'seuil_badge_serie' => 62, 'series_gratuites' => 3]);

    expect($this->reglages->chronoApprendre())->toBe(10)
        ->and($this->reglages->chronoExamen())->toBe(20)
        ->and($this->reglages->seuilBadgeSerie())->toBe(62.0)
        ->and($this->reglages->seuilExamenFinal())->toBe(83.0)
        ->and($this->reglages->modeArrondi())->toBe('ceil')
        ->and($this->reglages->examenFinalQuestions())->toBe(30)
        ->and($this->reglages->seriesGratuites())->toBe(3);
});

it('refuse une valeur invalide', function (CleReglage $cle, mixed $valeur) {
    expect(fn () => $this->reglages->definir($cle, $valeur))->toThrow(ValidationException::class);

    expect(Reglage::count())->toBe(0);
})->with([
    'seuil négatif' => [CleReglage::SeuilBadgeSerie, -1],
    'seuil > 100' => [CleReglage::SeuilExamenFinal, 100.01],
    'seuil à 3 décimales' => [CleReglage::SeuilExamenFinal, 83.333],
    'seuil non numérique' => [CleReglage::SeuilExamenFinal, 'beaucoup'],
    'chrono nul' => [CleReglage::ChronoApprendre, 0],
    'chrono négatif' => [CleReglage::ChronoExamen, -5],
    'chrono décimal' => [CleReglage::ChronoExamen, 12.5],
    'chrono trop long' => [CleReglage::ChronoExamen, 61],
    'examen final vide' => [CleReglage::ExamenFinalQuestions, 0],
    'séries gratuites négatives' => [CleReglage::SeriesGratuites, -1],
    'arrondi inconnu' => [CleReglage::ModeArrondi, 'floor'],
    'valeur absente' => [CleReglage::ChronoApprendre, null],
]);

it('accepte les bornes des seuils', function (float $seuil) {
    $this->reglages->definir(CleReglage::SeuilBadgeSerie, $seuil);

    expect($this->reglages->seuilBadgeSerie())->toBe($seuil);
})->with([0.0, 100.0]);

it('écrit tout ou rien et refuse les clés inconnues', function () {
    expect(fn () => $this->reglages->definirPlusieurs(['chrono_apprendre' => 10, 'seuil_examen_final' => 120]))
        ->toThrow(ValidationException::class)
        ->and(fn () => $this->reglages->definirPlusieurs(['inconnu' => 1]))
        ->toThrow(ValidationException::class);

    expect(Reglage::count())->toBe(0)
        ->and($this->reglages->chronoApprendre())->toBe(15);
});

it('donne des messages de validation en français', function () {
    try {
        $this->reglages->definir(CleReglage::SeuilExamenFinal, 150);
        $this->fail('ValidationException attendue');
    } catch (ValidationException $e) {
        expect($e->errors()['seuil_examen_final'][0])->toBe('Le champ seuil examen final doit être compris entre 0 et 100.');
    }
});

it('met les valeurs en cache et invalide le cache à l\'écriture', function () {
    expect($this->reglages->chronoApprendre())->toBe(15)
        ->and(Cache::has(Reglages::CLE_CACHE))->toBeTrue();

    // Lecture suivante servie par le cache : aucune requête SQL.
    DB::enableQueryLog();
    $this->reglages->tous();
    expect(DB::getQueryLog())->toBeEmpty();
    DB::disableQueryLog();

    $this->reglages->definir(CleReglage::ChronoApprendre, 12);

    expect(Cache::has(Reglages::CLE_CACHE))->toBeFalse()
        ->and($this->reglages->chronoApprendre())->toBe(12);
});

it('revient au défaut après réinitialisation', function () {
    $this->reglages->definir(CleReglage::SeriesGratuites, 2);
    $this->reglages->reinitialiser(CleReglage::SeriesGratuites);

    expect($this->reglages->seriesGratuites())->toBe(3);
});

it('ignore une valeur d\'énumération corrompue en base', function () {
    Reglage::create(['cle' => 'mode_arrondi', 'type' => 'enum', 'valeur' => 'floor']);

    expect($this->reglages->modeArrondi())->toBe('ceil');
});

it('résout SeuilService avec le mode d\'arrondi réglé', function () {
    expect(app(SeuilService::class)->modeArrondi())->toBe(SeuilService::ARRONDI_SUPERIEUR)
        // 62 % de 36 = 22,32 : 23 en « ceil », 22 en « round ».
        ->and(app(SeuilService::class)->bonnesReponsesRequises(36, 62))->toBe(23);

    app(Reglages::class)->definir(CleReglage::ModeArrondi, SeuilService::ARRONDI_PROCHE);

    expect(app(SeuilService::class)->modeArrondi())->toBe(SeuilService::ARRONDI_PROCHE)
        ->and(app(SeuilService::class)->bonnesReponsesRequises(36, 62))->toBe(22);
});

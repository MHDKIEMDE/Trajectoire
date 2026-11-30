<?php

use App\Enums\CleReglage;
use App\Enums\EtatModule;
use App\Enums\ModuleDormant;
use App\Services\ModulesDormants;
use App\Services\Reglages;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('expose les réglages par défaut sans authentification', function () {
    $reponse = $this->getJson('/api/v1/reglages')->assertOk();

    $json = $reponse->json();
    expect(array_keys($json))->toBe(['version', 'chronos', 'seuils', 'examen_final', 'series_gratuites', 'modules'])
        ->and($json['version'])->toMatch('/^[0-9a-f]{16}$/');

    $reponse->assertExactJson([
        'version' => $json['version'],
        'chronos' => ['apprendre' => 15, 'examen' => 20],
        'seuils' => ['badge_serie' => 83.0, 'examen_final' => 83.0, 'mode_arrondi' => 'ceil'],
        'examen_final' => ['nombre_questions' => 30, 'bonnes_reponses_requises' => 25],
        'series_gratuites' => 3,
        'modules' => ['module_auto_ecole' => 'desactive', 'module_salle' => 'desactive', 'paiement' => 'desactive'],
    ]);
});

it('encode les seuils comme des décimaux (83.0)', function () {
    expect($this->get('/api/v1/reglages')->getContent())
        ->toContain('"badge_serie":83.0')
        ->toContain('"examen_final":83.0');
});

it('reflète les réglages et les modules modifiés', function () {
    app(Reglages::class)->definirPlusieurs([
        'chrono_apprendre' => 10,
        'seuil_badge_serie' => 62,
        'mode_arrondi' => 'round',
        'examen_final_questions' => 36,
        'series_gratuites' => 3,
    ]);
    app(ModulesDormants::class)->definir(ModuleDormant::Paiement, EtatModule::Simulation);
    app(ModulesDormants::class)->definir(ModuleDormant::ModuleAutoEcole, EtatModule::Active);
    app(ModulesDormants::class)->definir(ModuleDormant::ModuleSalle, EtatModule::Active);

    $this->getJson('/api/v1/reglages')
        ->assertOk()
        ->assertJsonPath('chronos.apprendre', 10)
        ->assertJsonPath('seuils.badge_serie', 62.0)
        ->assertJsonPath('seuils.mode_arrondi', 'round')
        ->assertJsonPath('examen_final.nombre_questions', 36)
        // 83 % de 36 = 29,88 → 30.
        ->assertJsonPath('examen_final.bonnes_reponses_requises', 30)
        ->assertJsonPath('series_gratuites', 3)
        ->assertJsonPath('modules', ['module_auto_ecole' => 'active', 'module_salle' => 'active', 'paiement' => 'simulation']);
});

it('renvoie un ETag et 304 si rien n\'a changé', function () {
    $premiere = $this->getJson('/api/v1/reglages')->assertOk();
    $etag = $premiere->headers->get('ETag');

    expect($etag)->toBe('"'.$premiere->json('version').'"');

    $this->getJson('/api/v1/reglages', ['If-None-Match' => $etag])
        ->assertStatus(304)
        ->assertNoContent(304);
});

it('change de version quand un réglage ou un module change', function () {
    $v1 = $this->getJson('/api/v1/reglages')->json('version');

    app(Reglages::class)->definir(CleReglage::SeriesGratuites, 2);
    $v2 = $this->getJson('/api/v1/reglages')->json('version');

    app(ModulesDormants::class)->definir(ModuleDormant::ModuleAutoEcole, EtatModule::Simulation);
    $v3 = $this->getJson('/api/v1/reglages')->json('version');

    expect($v2)->not->toBe($v1)
        ->and($v3)->not->toBe($v2);

    $this->getJson('/api/v1/reglages', ['If-None-Match' => '"'.$v1.'"'])->assertOk();
});

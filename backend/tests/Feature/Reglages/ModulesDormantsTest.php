<?php

use App\Enums\EtatModule;
use App\Enums\ModuleDormant;
use App\Models\User;
use App\Services\ModulesDormants;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Pennant\Feature;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->modules = app(ModulesDormants::class);
});

it('désactive tous les modules par défaut', function () {
    expect($this->modules->tous())->toBe([
        'module_auto_ecole' => EtatModule::Desactive,
        'module_salle' => EtatModule::Desactive,
        'paiement' => EtatModule::Desactive,
    ]);
});

it('bascule un module entre les 3 états', function (ModuleDormant $module, EtatModule $etat) {
    // Le mode salle exige l'auto-école au moins au même niveau.
    if ($module === ModuleDormant::ModuleSalle) {
        $this->modules->definir(ModuleDormant::ModuleAutoEcole, EtatModule::Active);
    }

    $this->modules->definir($module, $etat);

    // Relecture depuis la base, sans le cache mémoire de Pennant.
    Feature::flushCache();

    expect($this->modules->etat($module))->toBe($etat)
        ->and($this->modules->estDesactive($module))->toBe($etat === EtatModule::Desactive)
        ->and($this->modules->enSimulation($module))->toBe($etat === EtatModule::Simulation)
        ->and($this->modules->estActive($module))->toBe($etat === EtatModule::Active);
})->with(ModuleDormant::cases())->with(EtatModule::cases());

it('revient à « désactivé » après activation', function () {
    $this->modules->definir(ModuleDormant::Paiement, EtatModule::Active);
    $this->modules->definir(ModuleDormant::Paiement, EtatModule::Desactive);
    Feature::flushCache();

    expect($this->modules->etat(ModuleDormant::Paiement))->toBe(EtatModule::Desactive)
        ->and(Feature::for(ModulesDormants::PORTEE)->active('paiement'))->toBeFalse();
});

it('ne touche que le module visé', function () {
    $this->modules->definir(ModuleDormant::Paiement, EtatModule::Simulation);

    expect($this->modules->etat(ModuleDormant::Paiement))->toBe(EtatModule::Simulation)
        ->and($this->modules->etat(ModuleDormant::ModuleAutoEcole))->toBe(EtatModule::Desactive)
        ->and($this->modules->etat(ModuleDormant::ModuleSalle))->toBe(EtatModule::Desactive);
});

it('refuse un mode salle plus élevé que le module auto-école', function (EtatModule $autoEcole, EtatModule $salle) {
    $this->modules->definir(ModuleDormant::ModuleAutoEcole, $autoEcole);

    expect(fn () => $this->modules->definir(ModuleDormant::ModuleSalle, $salle))
        ->toThrow(InvalidArgumentException::class, 'Le mode salle ne peut pas être');
    expect($this->modules->etat(ModuleDormant::ModuleSalle))->toBe(EtatModule::Desactive);
})->with([
    'auto-école désactivée, salle en simulation' => [EtatModule::Desactive, EtatModule::Simulation],
    'auto-école désactivée, salle activée' => [EtatModule::Desactive, EtatModule::Active],
    'auto-école en simulation, salle activée' => [EtatModule::Simulation, EtatModule::Active],
]);

it('accepte un mode salle égal ou inférieur au module auto-école', function () {
    $this->modules->definir(ModuleDormant::ModuleAutoEcole, EtatModule::Simulation);
    $this->modules->definir(ModuleDormant::ModuleSalle, EtatModule::Simulation);

    expect($this->modules->etat(ModuleDormant::ModuleSalle))->toBe(EtatModule::Simulation);
});

it('fait baisser le mode salle quand le module auto-école baisse', function (EtatModule $nouvelEtat, EtatModule $salleAttendue) {
    $this->modules->definir(ModuleDormant::ModuleAutoEcole, EtatModule::Active);
    $this->modules->definir(ModuleDormant::ModuleSalle, EtatModule::Active);

    $this->modules->definir(ModuleDormant::ModuleAutoEcole, $nouvelEtat);
    Feature::flushCache();

    expect($this->modules->etat(ModuleDormant::ModuleSalle))->toBe($salleAttendue);
})->with([
    'vers simulation' => [EtatModule::Simulation, EtatModule::Simulation],
    'vers désactivé' => [EtatModule::Desactive, EtatModule::Desactive],
    'reste activé' => [EtatModule::Active, EtatModule::Active],
]);

it('a une portée globale, indépendante de l\'utilisateur connecté', function () {
    $this->actingAs(User::factory()->admin()->create());
    $this->modules->definir(ModuleDormant::ModuleAutoEcole, EtatModule::Active);

    $this->actingAs(User::factory()->create());
    Feature::flushCache();

    expect($this->modules->etat(ModuleDormant::ModuleAutoEcole))->toBe(EtatModule::Active);
});

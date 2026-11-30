<?php

use App\Enums\EtatModule;
use App\Enums\ModuleDormant;
use App\Filament\Pages\GererReglages;
use App\Models\User;
use App\Services\ModulesDormants;
use App\Services\Reglages;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Pennant\Feature;
use Livewire\Livewire;

uses(RefreshDatabase::class);

it('affiche la page Réglages à un admin', function () {
    $this->actingAs(User::factory()->admin()->create())
        ->get('/admin/reglages')
        ->assertOk()
        ->assertSee('Chrono mode Apprendre')
        ->assertSee('Modules dormants');
});

it('refuse la page Réglages à un non-admin', function () {
    $this->actingAs(User::factory()->create())
        ->get('/admin/reglages')
        ->assertForbidden();
});

it('redirige vers la connexion sans être connecté', function () {
    $this->get('/admin/reglages')->assertRedirect('/admin/login');
});

it('pré-remplit le formulaire avec les valeurs actuelles', function () {
    $this->actingAs(User::factory()->admin()->create());
    app(ModulesDormants::class)->definir(ModuleDormant::Paiement, EtatModule::Simulation);

    Livewire::test(GererReglages::class)
        ->assertSchemaStateSet([
            'chrono_apprendre' => 15,
            'chrono_examen' => 20,
            'seuil_badge_serie' => 83.0,
            'seuil_examen_final' => 83.0,
            'mode_arrondi' => 'ceil',
            'examen_final_questions' => 30,
            'series_gratuites' => 3,
            'modules.paiement' => EtatModule::Simulation,
            'modules.module_salle' => EtatModule::Desactive,
        ]);
});

it('enregistre les réglages et bascule les modules', function () {
    $this->actingAs(User::factory()->admin()->create());

    Livewire::test(GererReglages::class)
        ->fillForm([
            'chrono_apprendre' => 12,
            'seuil_badge_serie' => 62,
            'mode_arrondi' => 'round',
            'series_gratuites' => 2,
            'modules.module_auto_ecole' => 'simulation',
            'modules.paiement' => 'active',
        ])
        ->call('save')
        ->assertHasNoFormErrors()
        ->assertNotified('Réglages enregistrés');

    Feature::flushCache();
    $reglages = app(Reglages::class);

    expect($reglages->chronoApprendre())->toBe(12)
        ->and($reglages->seuilBadgeSerie())->toBe(62.0)
        ->and($reglages->modeArrondi())->toBe('round')
        ->and($reglages->seriesGratuites())->toBe(2)
        ->and($reglages->chronoExamen())->toBe(20)
        ->and(app(ModulesDormants::class)->tous())->toBe([
            'module_auto_ecole' => EtatModule::Simulation,
            'module_salle' => EtatModule::Desactive,
            'paiement' => EtatModule::Active,
        ]);
});

it('refuse des valeurs hors bornes sans rien enregistrer', function () {
    $this->actingAs(User::factory()->admin()->create());

    Livewire::test(GererReglages::class)
        ->fillForm([
            'chrono_apprendre' => 0,
            'seuil_examen_final' => 101,
            'examen_final_questions' => 0,
        ])
        ->call('save')
        ->assertHasFormErrors(['chrono_apprendre', 'seuil_examen_final', 'examen_final_questions']);

    expect(app(Reglages::class)->chronoApprendre())->toBe(15)
        ->and(app(Reglages::class)->seuilExamenFinal())->toBe(83.0);
});

it('refuse un mode salle plus élevé que le module auto-école, sans rien enregistrer', function () {
    $this->actingAs(User::factory()->admin()->create());

    Livewire::test(GererReglages::class)
        ->fillForm([
            'chrono_apprendre' => 12,
            'modules.module_auto_ecole' => 'simulation',
            'modules.module_salle' => 'active',
        ])
        ->call('save')
        ->assertHasFormErrors(['modules.module_salle']);

    Feature::flushCache();

    expect(app(Reglages::class)->chronoApprendre())->toBe(15)
        ->and(app(ModulesDormants::class)->etat(ModuleDormant::ModuleAutoEcole))->toBe(EtatModule::Desactive);
});

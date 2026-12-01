<?php

use App\Enums\PilotePaiement;
use App\Enums\StatutPaiement;
use App\Filament\Resources\Offres\Pages\ManageOffres;
use App\Filament\Resources\Paiements\Pages\ListPaiements;
use App\Models\Candidat;
use App\Models\Offre;
use App\Models\Paiement;
use App\Models\User;
use Database\Seeders\OffreSeeder;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->admin = User::factory()->admin()->create();
    $this->actingAs($this->admin);
    $this->seed(OffreSeeder::class);
});

it('affiche les offres et les paiements à un admin', function () {
    $this->get('/admin/offres')->assertOk()->assertSee('Pass Examen');
    $this->get('/admin/paiements')->assertOk();
});

it('refuse ces pages à un non-admin', function () {
    $this->actingAs(User::factory()->create());

    $this->get('/admin/offres')->assertForbidden();
    $this->get('/admin/paiements')->assertForbidden();
});

it('crée une offre et refuse un prix ou une durée absurde', function () {
    Livewire::test(ManageOffres::class)
        ->callAction('create', data: ['nom' => 'Pass 3 jours', 'code' => 'pass_3_jours', 'prix_fcfa' => 500, 'duree_jours' => 3, 'ordre' => 0])
        ->assertHasNoFormErrors();

    expect(Offre::where('code', 'pass_3_jours')->exists())->toBeTrue();

    Livewire::test(ManageOffres::class)
        ->callAction('create', data: ['nom' => 'X', 'code' => 'pass_examen', 'prix_fcfa' => 0, 'duree_jours' => 0, 'ordre' => 0])
        ->assertHasFormErrors(['code', 'prix_fcfa', 'duree_jours']);
});

it('débloque un candidat par son code, saisi librement', function () {
    $candidat = Candidat::factory()->create(['code' => 'TRJ-7K4M-2P']);
    $offre = Offre::where('code', 'pass_examen')->firstOrFail();

    Livewire::test(ListPaiements::class)
        ->callAction('debloquer', data: ['code' => 'trj 7k4m 2p', 'offre_id' => $offre->id, 'reference_externe' => 'OM-555'])
        ->assertHasNoFormErrors()
        ->assertNotified();

    $paiement = Paiement::sole();
    expect($paiement->pilote)->toBe(PilotePaiement::Manuel)
        ->and($paiement->statut)->toBe(StatutPaiement::Confirme)
        ->and($paiement->montant_fcfa)->toBe(5000)
        ->and($paiement->admin_id)->toBe($this->admin->id)
        ->and($candidat->fresh()->estAbonne())->toBeTrue();
});

it('refuse un code inconnu et une transaction déjà utilisée', function () {
    Candidat::factory()->create(['code' => 'TRJ-7K4M-2P']);
    Paiement::factory()->create(['pilote' => PilotePaiement::Manuel, 'reference_externe' => 'OM-555']);
    $offre = Offre::firstOrFail();

    Livewire::test(ListPaiements::class)
        ->callAction('debloquer', data: ['code' => 'TRJ-AAAA-AA', 'offre_id' => $offre->id, 'reference_externe' => 'OM-555'])
        ->assertHasFormErrors(['code', 'reference_externe']);

    expect(Paiement::count())->toBe(1);
});

it('confirme un encaissement en attente, puis masque l\'action', function () {
    $paiement = Paiement::factory()->create(['pilote' => PilotePaiement::Manuel]);

    Livewire::test(ListPaiements::class)
        ->assertCanSeeTableRecords([$paiement])
        ->callAction(TestAction::make('confirmer')->table($paiement), data: ['reference_externe' => 'MOOV-9'])
        ->assertNotified('Encaissement confirmé');

    expect($paiement->fresh())
        ->statut->toBe(StatutPaiement::Confirme)
        ->reference_externe->toBe('MOOV-9')
        ->admin_id->toBe($this->admin->id);

    Livewire::test(ListPaiements::class)
        ->assertActionHidden(TestAction::make('confirmer')->table($paiement->fresh()));
});

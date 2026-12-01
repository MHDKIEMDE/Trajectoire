<?php

use App\Enums\PilotePaiement;
use App\Enums\StatutPaiement;
use App\Models\Candidat;
use App\Models\Offre;
use App\Models\Paiement;
use App\Models\User;
use App\Payment\NotificationPaiement;
use App\Payment\Passerelles;
use App\Services\AbonnementService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;

uses(RefreshDatabase::class);

beforeEach(function () {
    Carbon::setTestNow('2026-12-01 10:00:00');
    $this->service = app(AbonnementService::class);
    $this->simulation = app(Passerelles::class)->pour(PilotePaiement::Simulation);
    $this->offre = Offre::factory()->create(['prix_fcfa' => 2500, 'duree_jours' => 30, 'nom' => 'Pass 30 jours']);
    $this->candidat = Candidat::factory()->create();
});

afterEach(fn () => Carbon::setTestNow());

it('crée un paiement en attente qui copie l\'offre', function () {
    $paiement = $this->service->demarrer($this->candidat, $this->offre, $this->simulation);

    expect($paiement->statut)->toBe(StatutPaiement::EnAttente)
        ->and($paiement->pilote)->toBe(PilotePaiement::Simulation)
        ->and($paiement->reference)->toMatch('/^PAY-[0-9A-Z]{10}$/')
        ->and($paiement->montant_fcfa)->toBe(2500)
        ->and($paiement->offre_nom)->toBe('Pass 30 jours');

    // L'offre change ensuite : le paiement garde le prix d'achat.
    $this->offre->update(['prix_fcfa' => 3000]);
    expect($paiement->fresh()->montant_fcfa)->toBe(2500);
});

it('réutilise le paiement en attente quand la même offre est relancée', function () {
    $premier = $this->service->demarrer($this->candidat, $this->offre, $this->simulation);
    $second = $this->service->demarrer($this->candidat, $this->offre, $this->simulation);

    expect($second->id)->toBe($premier->id)
        ->and(Paiement::count())->toBe(1);
});

it('refuse une offre retirée', function () {
    $this->offre->update(['active' => false]);

    $this->service->demarrer($this->candidat, $this->offre, $this->simulation);
})->throws(InvalidArgumentException::class);

it('abonne le candidat pour la durée de l\'offre à partir de maintenant', function () {
    $paiement = $this->service->demarrer($this->candidat, $this->offre, $this->simulation);

    $confirme = $this->service->confirmer($paiement, 'SIM-1');

    expect($confirme->statut)->toBe(StatutPaiement::Confirme)
        ->and($confirme->confirme_le->toDateTimeString())->toBe('2026-12-01 10:00:00')
        ->and($confirme->abonne_jusqu_au_apres->toDateTimeString())->toBe('2026-12-31 10:00:00')
        ->and($confirme->reference_externe)->toBe('SIM-1')
        ->and($this->candidat->fresh()->estAbonne())->toBeTrue();
});

it('ne prolonge jamais deux fois le même paiement', function () {
    $paiement = $this->service->demarrer($this->candidat, $this->offre, $this->simulation);

    $this->service->confirmer($paiement);
    $this->service->confirmer($paiement);
    $this->service->confirmer($paiement->fresh());

    expect($this->candidat->fresh()->abonne_jusqu_au->toDateTimeString())->toBe('2026-12-31 10:00:00');
});

it('ajoute la durée à la fin de l\'abonnement en cours, sans rien faire perdre', function () {
    $this->candidat->forceFill(['abonne_jusqu_au' => '2026-12-11 10:00:00'])->save();
    $paiement = $this->service->demarrer($this->candidat, $this->offre, $this->simulation);

    $this->service->confirmer($paiement);

    expect($this->candidat->fresh()->abonne_jusqu_au->toDateTimeString())->toBe('2027-01-10 10:00:00');
});

it('repart de maintenant quand l\'abonnement est expiré', function () {
    $this->candidat->forceFill(['abonne_jusqu_au' => '2026-10-01 00:00:00'])->save();
    $paiement = $this->service->demarrer($this->candidat, $this->offre, $this->simulation);

    $this->service->confirmer($paiement);

    expect($this->candidat->fresh()->abonne_jusqu_au->toDateTimeString())->toBe('2026-12-31 10:00:00');
});

it('referme l\'accès quand l\'abonnement arrive à son terme', function () {
    $this->service->confirmer($this->service->demarrer($this->candidat, $this->offre, $this->simulation));

    Carbon::setTestNow('2026-12-31 09:59:59');
    expect($this->candidat->fresh()->estAbonne())->toBeTrue();

    Carbon::setTestNow('2026-12-31 10:00:01');
    expect($this->candidat->fresh()->estAbonne())->toBeFalse();
});

it('marque un échec sans toucher un paiement déjà confirmé', function () {
    $echoue = $this->service->echouer($this->service->demarrer($this->candidat, $this->offre, $this->simulation));
    expect($echoue->statut)->toBe(StatutPaiement::Echoue);

    $autre = Paiement::factory()->for($this->candidat)->create();
    $this->service->confirmer($autre);
    expect($this->service->echouer($autre)->statut)->toBe(StatutPaiement::Confirme);
});

it('confirme encore un paiement échoué si l\'argent arrive finalement', function () {
    $paiement = $this->service->echouer($this->service->demarrer($this->candidat, $this->offre, $this->simulation));

    expect($this->service->confirmer($paiement)->statut)->toBe(StatutPaiement::Confirme);
});

it('refuse une notification dont le montant ne correspond pas', function () {
    $paiement = $this->service->demarrer($this->candidat, $this->offre, $this->simulation);

    expect(fn () => $this->service->traiterNotification(
        $this->simulation,
        new NotificationPaiement($paiement->reference, StatutPaiement::Confirme, 'SIM-2', 100),
    ))->toThrow(RuntimeException::class);

    expect($paiement->fresh()->statut)->toBe(StatutPaiement::EnAttente);
});

it('ignore une référence d\'un autre pilote', function () {
    $paiement = Paiement::factory()->for($this->candidat)->create(['pilote' => PilotePaiement::Manuel]);

    expect($this->service->traiterNotification(
        $this->simulation,
        new NotificationPaiement($paiement->reference, StatutPaiement::Confirme),
    ))->toBeNull();
});

it('débloque manuellement un candidat avec trace de l\'admin', function () {
    $admin = User::factory()->admin()->create();

    $paiement = $this->service->debloquerManuellement($this->candidat, $this->offre, $admin, 2000, 'OM-123', 'Payé en espèces');

    expect($paiement->pilote)->toBe(PilotePaiement::Manuel)
        ->and($paiement->statut)->toBe(StatutPaiement::Confirme)
        ->and($paiement->montant_fcfa)->toBe(2000)
        ->and($paiement->admin_id)->toBe($admin->id)
        ->and($paiement->note)->toBe('Payé en espèces')
        ->and($this->candidat->fresh()->estAbonne())->toBeTrue();
});

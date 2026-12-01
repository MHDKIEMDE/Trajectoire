<?php

use App\Enums\EtatModule;
use App\Enums\ModuleDormant;
use App\Enums\PilotePaiement;
use App\Enums\StatutPaiement;
use App\Enums\StatutQuestion;
use App\Models\Candidat;
use App\Models\Offre;
use App\Models\Paiement;
use App\Models\Question;
use App\Models\QuestionImage;
use App\Models\Serie;
use App\Payment\Passerelles;
use App\Payment\SimulationGateway;
use App\Services\ModulesDormants;
use Database\Seeders\OffreSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(OffreSeeder::class);
    $this->candidat = Candidat::factory()->create();
    $this->jeton = $this->candidat->emettreJeton();
});

function modulePaiement(EtatModule $etat): void
{
    app(ModulesDormants::class)->definir(ModuleDormant::Paiement, $etat);
}

/**
 * Envoie un faux webhook signé (pilote simulation).
 *
 * @param  array<string, mixed>  $donnees
 */
function webhookSimulation($test, array $donnees, ?string $signature = null)
{
    $corps = (string) json_encode($donnees);
    /** @var SimulationGateway $passerelle */
    $passerelle = app(Passerelles::class)->pour(PilotePaiement::Simulation);

    return $test->call('POST', '/api/v1/paiements/webhook/simulation', [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_X_SIGNATURE' => $signature ?? $passerelle->signer($corps),
    ], $corps);
}

it('liste les offres validées par le PO avec le prix par jour', function () {
    modulePaiement(EtatModule::Simulation);

    $reponse = $this->withToken($this->jeton)->getJson('/api/v1/offres')->assertOk();

    expect($reponse->json('data.*.nom'))->toBe(['Pass 7 jours', 'Pass 30 jours', 'Pass Examen'])
        ->and($reponse->json('data.*.prix_fcfa'))->toBe([1000, 2500, 5000])
        ->and($reponse->json('data.*.duree_jours'))->toBe([7, 30, 90])
        ->and($reponse->json('data.*.prix_par_jour_fcfa'))->toBe([143, 83, 56])
        ->and($reponse->json('data.*.mise_en_avant'))->toBe([false, false, true])
        ->and($reponse->json('meta'))->toMatchArray([
            'paiement_en_vigueur' => true,
            'pilote' => 'simulation',
            'prelevement_automatique' => false,
            'abonne' => false,
        ]);
});

it('masque une offre désactivée', function () {
    Offre::where('code', 'pass_7_jours')->update(['active' => false]);

    $this->withToken($this->jeton)->getJson('/api/v1/offres')
        ->assertOk()
        ->assertJsonCount(2, 'data');
});

it('refuse de lancer un paiement quand le module est désactivé', function () {
    $this->withToken($this->jeton)->postJson('/api/v1/abonnements', ['offre' => 'pass_examen'])
        ->assertStatus(409)
        ->assertJson(['raison' => 'paiement_desactive']);
});

it('refuse une offre inconnue', function () {
    modulePaiement(EtatModule::Simulation);

    $this->withToken($this->jeton)->postJson('/api/v1/abonnements', ['offre' => 'pass_inconnu'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('offre');
});

it('lance un paiement simulé puis renvoie le même tant qu\'il est en attente', function () {
    modulePaiement(EtatModule::Simulation);

    $premier = $this->withToken($this->jeton)->postJson('/api/v1/abonnements', ['offre' => 'pass_examen'])
        ->assertCreated()
        ->assertJsonPath('data.statut', 'en_attente')
        ->assertJsonPath('data.montant_fcfa', 5000)
        ->assertJsonPath('data.pilote', 'simulation')
        ->assertJsonPath('data.instructions.type', 'simulation');

    $this->withToken($this->jeton)->postJson('/api/v1/abonnements', ['offre' => 'pass_examen'])
        ->assertOk()
        ->assertJsonPath('data.reference', $premier->json('data.reference'));
});

it('donne les instructions d\'encaissement manuel quand le paiement est activé', function () {
    modulePaiement(EtatModule::Active);
    config(['paiement.pilote' => 'manuel', 'paiement.manuel.numero' => '70 00 00 00']);

    $reponse = $this->withToken($this->jeton)->postJson('/api/v1/abonnements', ['offre' => 'pass_7_jours'])
        ->assertCreated()
        ->assertJsonPath('data.pilote', 'manuel')
        ->assertJsonPath('data.instructions.type', 'manuel');

    expect($reponse->json('data.instructions.message'))
        ->toContain('1000 FCFA')
        ->toContain('70 00 00 00')
        ->toContain($reponse->json('data.reference'));
});

it('ne montre un paiement qu\'à son candidat', function () {
    $paiement = Paiement::factory()->for($this->candidat)->create();
    $autre = Paiement::factory()->create();

    $this->withToken($this->jeton)->getJson("/api/v1/abonnements/{$paiement->reference}")
        ->assertOk()
        ->assertJsonPath('data.reference', $paiement->reference)
        ->assertJsonMissingPath('data.instructions');

    $this->withToken($this->jeton)->getJson("/api/v1/abonnements/{$autre->reference}")->assertNotFound();
});

it('déverrouille la série 4 de bout en bout : paiement, webhook, catalogue', function () {
    Storage::fake(QuestionImage::DISQUE);
    modulePaiement(EtatModule::Simulation);
    $series = collect([1, 2, 3, 4])->map(function (int $ordre) {
        $serie = Serie::factory()->publiee()->create(['ordre' => $ordre]);
        Question::factory()->statut(StatutQuestion::Publie)->for($serie)->create();

        return $serie;
    });

    $this->withToken($this->jeton)->getJson("/api/v1/series/{$series[3]->id}/paquet")->assertForbidden();

    $reference = $this->withToken($this->jeton)->postJson('/api/v1/abonnements', ['offre' => 'pass_examen'])
        ->json('data.reference');

    webhookSimulation($this, ['reference' => $reference, 'statut' => 'confirme', 'transaction' => 'SIM-42', 'montant' => 5000])
        ->assertOk()
        ->assertJson(['reference' => $reference, 'statut' => 'confirme']);

    app('auth')->forgetGuards(); // en test, la garde garde le candidat en mémoire d'une requête à l'autre

    $this->withToken($this->jeton)->getJson("/api/v1/abonnements/{$reference}")
        ->assertJsonPath('data.statut', 'confirme')
        ->assertJsonPath('data.abonne_jusqu_au', fn (string $date) => str_starts_with($date, now()->addDays(90)->toDateString()));

    $this->withToken($this->jeton)->getJson('/api/v1/catalogue')
        ->assertJsonPath('data.3.verrouillee', false)
        ->assertJsonPath('meta.examen_final.verrouille', false);
    $this->withToken($this->jeton)->getJson("/api/v1/series/{$series[3]->id}/paquet")->assertOk();
});

it('traite un webhook rejoué une seule fois', function () {
    $paiement = Paiement::factory()->for($this->candidat)->create(['montant_fcfa' => 2500, 'duree_jours' => 30]);
    $donnees = ['reference' => $paiement->reference, 'statut' => 'confirme', 'transaction' => 'SIM-7'];

    webhookSimulation($this, $donnees)->assertOk();
    $fin = $this->candidat->fresh()->abonne_jusqu_au;

    $this->travel(1)->hours();
    webhookSimulation($this, $donnees)->assertOk()->assertJson(['statut' => 'confirme']);

    expect($this->candidat->fresh()->abonne_jusqu_au->equalTo($fin))->toBeTrue()
        ->and(Paiement::count())->toBe(1);
});

it('accepte le webhook même si le module a été désactivé entre-temps', function () {
    $paiement = Paiement::factory()->for($this->candidat)->create();

    webhookSimulation($this, ['reference' => $paiement->reference, 'statut' => 'confirme'])->assertOk();

    expect($paiement->fresh()->statut)->toBe(StatutPaiement::Confirme);
});

it('rejette un webhook mal signé', function () {
    $paiement = Paiement::factory()->for($this->candidat)->create();

    webhookSimulation($this, ['reference' => $paiement->reference, 'statut' => 'confirme'], 'fausse-signature')
        ->assertUnauthorized();

    expect($paiement->fresh()->statut)->toBe(StatutPaiement::EnAttente);
});

it('répond 404 à une référence inconnue, 422 à un montant faux, 404 au pilote manuel', function () {
    webhookSimulation($this, ['reference' => 'PAY-INCONNU000', 'statut' => 'confirme'])->assertNotFound();

    $paiement = Paiement::factory()->for($this->candidat)->create(['montant_fcfa' => 2500]);
    webhookSimulation($this, ['reference' => $paiement->reference, 'statut' => 'confirme', 'montant' => 100])
        ->assertUnprocessable();
    expect($paiement->fresh()->statut)->toBe(StatutPaiement::EnAttente);

    $this->postJson('/api/v1/paiements/webhook/manuel', [])->assertNotFound();
    $this->postJson('/api/v1/paiements/webhook/inconnu', [])->assertNotFound();
});

it('enregistre un échec signalé par l\'agrégateur', function () {
    $paiement = Paiement::factory()->for($this->candidat)->create();

    webhookSimulation($this, ['reference' => $paiement->reference, 'statut' => 'echoue'])
        ->assertOk()
        ->assertJson(['statut' => 'echoue']);

    expect($this->candidat->fresh()->estAbonne())->toBeFalse();
});

it('exige un jeton candidat pour les offres et les abonnements', function () {
    $this->getJson('/api/v1/offres')->assertUnauthorized();
    $this->postJson('/api/v1/abonnements', ['offre' => 'pass_examen'])->assertUnauthorized();
});

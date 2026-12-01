<?php

use App\Enums\CleReglage;
use App\Enums\EtatModule;
use App\Enums\ModuleDormant;
use App\Enums\StatutQuestion;
use App\Models\Candidat;
use App\Models\Question;
use App\Models\QuestionImage;
use App\Models\Serie;
use App\Services\ModulesDormants;
use App\Services\Reglages;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake(QuestionImage::DISQUE);
    app(Reglages::class)->definir(CleReglage::SeriesGratuites, 2);

    // 4 séries publiées (ordres non contigus) + un brouillon intercalé, ignoré du parcours.
    Serie::factory()->create(['ordre' => 2]);
    $this->series = collect([1, 3, 5, 6])->map(function (int $ordre) {
        $serie = Serie::factory()->publiee()->create(['ordre' => $ordre]);
        Question::factory()->statut(StatutQuestion::Publie)->for($serie)->create();

        return $serie;
    });

    $this->candidat = Candidat::factory()->create();
});

function paiement(EtatModule $etat): void
{
    app(ModulesDormants::class)->definir(ModuleDormant::Paiement, $etat);
}

it('laisse tout libre quand le paiement est désactivé', function () {
    $jeton = $this->candidat->emettreJeton();

    $reponse = $this->withToken($jeton)->getJson('/api/v1/catalogue')->assertOk();

    expect($reponse->json('data.*.acces'))->toBe(['libre', 'libre', 'libre', 'libre'])
        ->and($reponse->json('data.*.verrouillee'))->toBe([false, false, false, false])
        ->and($reponse->json('meta.paiement_en_vigueur'))->toBeFalse()
        ->and($reponse->json('meta.series_gratuites'))->toBeNull()
        ->and($reponse->json('meta.examen_final.acces'))->toBe('libre');

    $this->withToken($jeton)->getJson("/api/v1/series/{$this->series[3]->id}/paquet")->assertOk();
});

it('verrouille les séries au-delà des gratuites pour un non-abonné', function (EtatModule $etat) {
    paiement($etat);
    $jeton = $this->candidat->emettreJeton();

    $reponse = $this->withToken($jeton)->getJson('/api/v1/catalogue')->assertOk();

    expect($reponse->json('data.*.id'))->toBe($this->series->pluck('id')->all())
        ->and($reponse->json('data.*.acces'))->toBe(['gratuite', 'gratuite', 'payante', 'payante'])
        ->and($reponse->json('data.*.verrouillee'))->toBe([false, false, true, true])
        ->and($reponse->json('data.2.raison_verrou'))->toBe('abonnement_requis')
        ->and($reponse->json('data.0.raison_verrou'))->toBeNull()
        ->and($reponse->json('meta.series_gratuites'))->toBe(2)
        ->and($reponse->json('meta.examen_final'))->toBe(['acces' => 'payante', 'verrouille' => true]);

    $this->withToken($jeton)->getJson("/api/v1/series/{$this->series[1]->id}/paquet")->assertOk();
    $this->withToken($jeton)->getJson("/api/v1/series/{$this->series[2]->id}/paquet")
        ->assertForbidden()
        ->assertJson(['raison' => 'abonnement_requis', 'acces' => 'payante']);
    $this->withToken($jeton)->getJson("/api/v1/series/{$this->series[3]->id}/paquet")->assertForbidden();
})->with([
    'simulation' => [EtatModule::Simulation],
    'activé' => [EtatModule::Active],
]);

it('ne confirme jamais un paquet verrouillé par un 304', function () {
    paiement(EtatModule::Active);
    $serie = $this->series[2];
    $etag = "\"paquet-{$serie->id}-v{$serie->fresh()->version_paquet}-f1\"";

    $this->withToken($this->candidat->emettreJeton())
        ->getJson("/api/v1/series/{$serie->id}/paquet", ['If-None-Match' => $etag])
        ->assertForbidden();
});

it('ouvre tout à un abonné, examen final compris', function () {
    paiement(EtatModule::Active);
    $abonne = Candidat::factory()->abonne()->create();
    $jeton = $abonne->emettreJeton();

    $reponse = $this->withToken($jeton)->getJson('/api/v1/catalogue')->assertOk();

    expect($reponse->json('data.*.acces'))->toBe(['gratuite', 'gratuite', 'abonnement', 'abonnement'])
        ->and($reponse->json('data.*.verrouillee'))->toBe([false, false, false, false])
        ->and($reponse->json('meta.abonne'))->toBeTrue()
        ->and($reponse->json('meta.examen_final'))->toBe(['acces' => 'abonnement', 'verrouille' => false]);

    $this->withToken($jeton)->getJson("/api/v1/series/{$this->series[3]->id}/paquet")->assertOk();
});

it('reverrouille quand l\'abonnement a expiré', function () {
    paiement(EtatModule::Active);
    $expire = Candidat::factory()->create(['abonne_jusqu_au' => now()->subDay()]);

    expect($expire->estAbonne())->toBeFalse();

    $this->withToken($expire->emettreJeton())
        ->getJson("/api/v1/series/{$this->series[2]->id}/paquet")
        ->assertForbidden();
});

it('change l\'ETag du catalogue quand le candidat s\'abonne ou que le paiement bascule', function () {
    $jeton = $this->candidat->emettreJeton();
    $etagLibre = $this->withToken($jeton)->getJson('/api/v1/catalogue')->headers->get('ETag');

    paiement(EtatModule::Active);
    $etagPayant = $this->withToken($jeton)->getJson('/api/v1/catalogue', ['If-None-Match' => $etagLibre])
        ->assertOk()->headers->get('ETag');

    $this->withToken($jeton)->getJson('/api/v1/catalogue', ['If-None-Match' => $etagPayant])->assertStatus(304);

    $this->candidat->forceFill(['abonne_jusqu_au' => now()->addMonth()])->save();
    app('auth')->forgetGuards(); // en test, la garde garde le candidat en mémoire d'une requête à l'autre

    $this->withToken($jeton)->getJson('/api/v1/catalogue', ['If-None-Match' => $etagPayant])
        ->assertOk()
        ->assertJsonPath('data.2.verrouillee', false);
});

it('suit le nombre de séries gratuites réglé dans l\'admin', function () {
    paiement(EtatModule::Active);
    app(Reglages::class)->definir(CleReglage::SeriesGratuites, 3);

    $this->withToken($this->candidat->emettreJeton())->getJson('/api/v1/catalogue')
        ->assertOk()
        ->assertJsonPath('data.2.acces', 'gratuite')
        ->assertJsonPath('data.3.acces', 'payante');
});

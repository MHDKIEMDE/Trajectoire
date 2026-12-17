<?php

use App\Models\Candidat;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\PersonalAccessToken;

uses(RefreshDatabase::class);

it('crée un code lisible et un jeton', function () {
    $reponse = $this->postJson('/api/v1/candidats')->assertCreated();

    $code = $reponse->json('data.code');
    expect($code)->toMatch(Candidat::FORMAT)
        ->and($code)->not->toMatch('/[01OIL]/', 'aucun caractère ambigu après le préfixe')
        ->and($reponse->json('data.jeton'))->toBeString()->not->toBeEmpty();

    $candidat = Candidat::firstWhere('code', $code);
    expect($candidat)->not->toBeNull()
        ->and($candidat->tokens()->count())->toBe(1)
        ->and($candidat->derniere_activite_le)->not->toBeNull();
});

it('génère des codes sans caractères ambigus', function () {
    foreach (range(1, 200) as $i) {
        $code = Candidat::genererCode();
        expect(substr($code, 4))->not->toMatch('/[01OIL]/')
            ->and($code)->toMatch(Candidat::FORMAT);
    }
});

it('accepte un parrain existant et refuse un parrain inconnu', function () {
    $parrain = Candidat::factory()->create();

    $this->postJson('/api/v1/candidats', ['parrain_code' => strtolower($parrain->code)])
        ->assertCreated()
        ->assertJsonPath('data.parrain_code', $parrain->code);

    $this->postJson('/api/v1/candidats', ['parrain_code' => 'TRJ-2222-22'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('parrain_code');
});

it('restaure un code avec un nouveau jeton utilisable', function () {
    $code = $this->postJson('/api/v1/candidats')->json('data.code');

    $reponse = $this->postJson('/api/v1/candidats/restaurer', ['code' => strtolower(str_replace('-', ' ', $code))])
        ->assertOk()
        ->assertJsonPath('data.code', $code);

    $this->withToken($reponse->json('data.jeton'))->getJson('/api/v1/catalogue')->assertOk();
});

it('garde les anciens jetons mais au plus trois par code', function () {
    $creation = $this->postJson('/api/v1/candidats');
    $code = $creation->json('data.code');
    $premier = $creation->json('data.jeton');

    $this->postJson('/api/v1/candidats/restaurer', ['code' => $code])->assertOk();
    expect(PersonalAccessToken::findToken($premier))->not->toBeNull();

    $this->postJson('/api/v1/candidats/restaurer', ['code' => $code]);
    $this->postJson('/api/v1/candidats/restaurer', ['code' => $code]);

    expect(Candidat::firstWhere('code', $code)->tokens()->count())->toBe(Candidat::MAX_JETONS)
        ->and(PersonalAccessToken::findToken($premier))->toBeNull();
});

it('répond de façon générique à un code inconnu ou mal formé', function (string $code) {
    $this->postJson('/api/v1/candidats/restaurer', ['code' => $code])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['code' => 'Code inconnu ou invalide.']);
})->with(['TRJ-2222-22', 'n importe quoi', 'TRJ-0000-00']);

it('limite les tentatives de restauration (anti-énumération)', function () {
    foreach (range(1, 5) as $i) {
        $this->postJson('/api/v1/candidats/restaurer', ['code' => 'TRJ-2222-2'.($i + 1)])->assertUnprocessable();
    }

    $this->postJson('/api/v1/candidats/restaurer', ['code' => 'TRJ-2222-33'])->assertTooManyRequests();
});

it('limite les créations de codes par IP', function () {
    foreach (range(1, 10) as $i) {
        $this->postJson('/api/v1/candidats')->assertCreated();
    }

    $this->postJson('/api/v1/candidats')->assertTooManyRequests();
    expect(Candidat::count())->toBe(10);
});

it('met à jour la dernière activité sur les requêtes authentifiées', function () {
    $candidat = Candidat::factory()->create(['derniere_activite_le' => now()->subDays(3)]);
    $jeton = $candidat->emettreJeton();

    $this->travel(1)->minutes();
    $this->withToken($jeton)->getJson('/api/v1/catalogue')->assertOk();

    expect($candidat->fresh()->derniere_activite_le->isSameMinute(now()))->toBeTrue();
});

it('exige un jeton candidat sur les routes de contenu', function (string $methode, string $url) {
    $this->json($methode, $url)->assertUnauthorized();
    $this->withToken('1|faux')->json($methode, $url)->assertUnauthorized();
})->with([
    ['GET', '/api/v1/catalogue'],
    ['GET', '/api/v1/series/1/paquet'],
    ['POST', '/api/v1/resultats'],
]);

it('répond 401 en JSON sans en-tête Accept, sans rediriger vers une page de connexion', function () {
    $this->get('/api/v1/catalogue')
        ->assertUnauthorized()
        ->assertJson(['message' => 'Unauthenticated.']);
});

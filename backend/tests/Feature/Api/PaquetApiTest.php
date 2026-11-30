<?php

use App\Enums\OrigineImage;
use App\Enums\StatutQuestion;
use App\Enums\StatutSerie;
use App\Models\Candidat;
use App\Models\CategoriePermis;
use App\Models\Question;
use App\Models\QuestionImage;
use App\Models\Serie;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake(QuestionImage::DISQUE);
    $this->jeton = Candidat::factory()->create()->emettreJeton();
});

it('liste uniquement les séries publiées, dans l\'ordre, avec version et taille', function () {
    $s2 = Serie::factory()->publiee()->create(['ordre' => 2, 'titre' => 'Série B']);
    $s1 = Serie::factory()->publiee()->create(['ordre' => 1, 'titre' => 'Série A']);
    Serie::factory()->create(['ordre' => 3]); // brouillon
    Serie::factory()->create(['ordre' => 4, 'statut' => StatutSerie::Retiree]);
    Question::factory()->count(2)->statut(StatutQuestion::Publie)->for($s1)->create();
    Question::factory()->statut(StatutQuestion::Verifie)->for($s1)->create();

    $reponse = $this->withToken($this->jeton)->getJson('/api/v1/catalogue')->assertOk();

    expect($reponse->json('data.*.id'))->toBe([$s1->id, $s2->id])
        ->and($reponse->json('data.0.nb_questions'))->toBe(2)
        ->and($reponse->json('data.1.nb_questions'))->toBe(0)
        ->and($reponse->json('data.0.version_paquet'))->toBe($s1->fresh()->version_paquet)
        ->and($reponse->json('data.0.taille_octets'))->toBeGreaterThan(0)
        ->and($reponse->json('data.0.etag'))->toBe("\"paquet-{$s1->id}-v{$s1->fresh()->version_paquet}-f1\"")
        ->and($reponse->json('data.0.url_paquet'))->toEndWith("/api/v1/series/{$s1->id}/paquet");
});

it('renvoie 304 sur le catalogue inchangé, 200 après une publication', function () {
    $serie = Serie::factory()->publiee()->create();
    $etag = $this->withToken($this->jeton)->getJson('/api/v1/catalogue')->assertOk()->headers->get('ETag');

    $this->withToken($this->jeton)->getJson('/api/v1/catalogue', ['If-None-Match' => $etag])
        ->assertStatus(304)
        ->assertNoContent(304);

    Question::factory()->statut(StatutQuestion::Publie)->for($serie)->create();

    $this->withToken($this->jeton)->getJson('/api/v1/catalogue', ['If-None-Match' => $etag])->assertOk();
});

it('construit le paquet avec les seules questions publiées et tout le contenu hors ligne', function () {
    $serie = Serie::factory()->publiee()->create(['chrono_examen' => 25]);
    $publiee = Question::factory()->avecPanneau()->multiReponses()->for($serie)->create(['ordre' => 2, 'statut' => StatutQuestion::Publie]);
    $publiee->categoriesPermis()->attach(CategoriePermis::factory()->create(['code' => 'B', 'libelle' => 'Voiture']));
    Question::factory()->for($serie)->create(['ordre' => 1, 'statut' => StatutQuestion::Publie]);
    Question::factory()->for($serie)->create(['ordre' => 3, 'statut' => StatutQuestion::Verifie]);
    Question::factory()->for($serie)->create(['ordre' => 4, 'statut' => StatutQuestion::Brouillon]);
    QuestionImage::factory()->for($publiee)->create(['version' => 1, 'chemin' => 'img-x-v1.jpg', 'est_active' => false]);
    QuestionImage::factory()->for($publiee)->create(['version' => 2, 'chemin' => 'img-x-v2.jpg', 'est_active' => true, 'origine' => OrigineImage::PhotoBurkina]);

    $reponse = $this->withToken($this->jeton)->getJson("/api/v1/series/{$serie->id}/paquet")->assertOk();

    expect($reponse->json('data.questions'))->toHaveCount(2)
        ->and($reponse->json('data.questions.*.ordre'))->toBe([1, 2])
        ->and($reponse->json('data.chrono_examen'))->toBe(25)
        ->and($reponse->json('data.chrono_apprendre'))->toBeNull()
        ->and($reponse->json('data.version_paquet'))->toBe($serie->fresh()->version_paquet);

    $q = $reponse->json('data.questions.1');
    expect($q['id'])->toBe($publiee->reference)
        ->and($q['id'])->toMatch('/^Q-\d{6}$/')
        ->and($q['corrige'])->toBe(['A', 'D'])
        ->and($q['reponses'])->toHaveKeys(['A', 'B', 'C', 'D'])
        ->and($q['panneau'])->toHaveKeys(['code', 'nom', 'signification'])
        ->and($q['zone'])->toBe(['x' => 40, 'y' => 20, 'l' => 25, 'h' => 30])
        ->and($q['theme']['nom'])->toBe($publiee->theme->nom)
        ->and($q['categories_permis'])->toBe([['code' => 'B', 'libelle' => 'Voiture']])
        ->and($q['image']['version'])->toBe(2)
        ->and($q['image']['url'])->toStartWith('http')->toEndWith('img-x-v2.jpg')
        ->and($reponse->json('data.questions.0.image'))->toBeNull();

    $reponse->assertHeader('ETag', "\"paquet-{$serie->id}-v{$serie->fresh()->version_paquet}-f1\"");
});

it('renvoie 304 si l\'ETag correspond, 200 dès que la version change', function () {
    $serie = Serie::factory()->publiee()->create();
    $question = Question::factory()->for($serie)->statut(StatutQuestion::Publie)->create();

    $etag = $this->withToken($this->jeton)->getJson("/api/v1/series/{$serie->id}/paquet")->headers->get('ETag');

    $this->withToken($this->jeton)->getJson("/api/v1/series/{$serie->id}/paquet", ['If-None-Match' => $etag])->assertStatus(304);
    $this->withToken($this->jeton)->getJson("/api/v1/series/{$serie->id}/paquet", ['If-None-Match' => 'W/'.$etag])->assertStatus(304);

    $question->update(['enonce' => 'Énoncé corrigé :']);

    $this->withToken($this->jeton)->getJson("/api/v1/series/{$serie->id}/paquet", ['If-None-Match' => $etag])
        ->assertOk()
        ->assertJsonPath('data.questions.0.enonce', 'Énoncé corrigé :')
        ->assertJsonPath('data.questions.0.id', $question->reference);
});

it('renvoie 404 pour une série non publiée ou inexistante', function () {
    $brouillon = Serie::factory()->create();

    $this->withToken($this->jeton)->getJson("/api/v1/series/{$brouillon->id}/paquet")->assertNotFound();
    $this->withToken($this->jeton)->getJson('/api/v1/series/999999/paquet')->assertNotFound();
});

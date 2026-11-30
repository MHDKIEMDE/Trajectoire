<?php

use App\Enums\ModeResultat;
use App\Enums\StatutQuestion;
use App\Models\Candidat;
use App\Models\Question;
use App\Models\Resultat;
use App\Models\Serie;
use App\Services\ResultatService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->candidat = Candidat::factory()->create();
    $this->jeton = $this->candidat->emettreJeton();
    $this->serie = Serie::factory()->publiee()->create();
});

function resultat(array $surcharge = []): array
{
    return [
        'client_uuid' => (string) Str::uuid(),
        'mode' => 'examen_serie',
        'serie_id' => test()->serie->id,
        'score' => 30,
        'total' => 40,
        'pourcentage' => 75,
        'duree_secondes' => 812,
        'sorties_app' => 1,
        'duree_sorties_secondes' => 14,
        'fait_le' => '2026-12-20T09:15:00+00:00',
        ...$surcharge,
    ];
}

it('enregistre un lot et conserve l\'horodatage du téléphone', function () {
    $lot = [resultat(), resultat(['mode' => 'examen_final', 'serie_id' => null, 'score' => 25, 'total' => 30, 'pourcentage' => 83.33])];

    $this->withToken($this->jeton)->postJson('/api/v1/resultats', ['resultats' => $lot])
        ->assertOk()
        ->assertJsonPath('data.0.statut', 'cree')
        ->assertJsonPath('data.1.statut', 'cree')
        ->assertJsonPath('resume', ['crees' => 2, 'deja_presents' => 0, 'invalides' => 0]);

    $final = Resultat::firstWhere('mode', ModeResultat::ExamenFinal);
    expect(Resultat::count())->toBe(2)
        ->and($final->serie_id)->toBeNull()
        ->and($final->candidat_id)->toBe($this->candidat->id)
        ->and($final->pourcentage)->toBe('83.33')
        ->and($final->fait_le->toIso8601String())->toBe('2026-12-20T09:15:00+00:00')
        ->and($final->recu_le)->not->toBeNull();
});

it('est idempotent : le même lot envoyé deux fois n\'est enregistré qu\'une fois', function () {
    $lot = ['resultats' => [resultat()]];

    $premier = $this->withToken($this->jeton)->postJson('/api/v1/resultats', $lot)->assertJsonPath('data.0.statut', 'cree');
    $this->withToken($this->jeton)->postJson('/api/v1/resultats', $lot)
        ->assertOk()
        ->assertJsonPath('data.0.statut', 'deja_present')
        ->assertJsonPath('data.0.id', $premier->json('data.0.id'));

    expect(Resultat::count())->toBe(1);
});

it('traite un doublon à l\'intérieur du même lot', function () {
    $element = resultat();

    $this->withToken($this->jeton)->postJson('/api/v1/resultats', ['resultats' => [$element, $element]])
        ->assertJsonPath('data.0.statut', 'cree')
        ->assertJsonPath('data.1.statut', 'deja_present');

    expect(Resultat::count())->toBe(1);
});

it('isole le même client_uuid entre deux candidats', function () {
    $element = resultat();
    $autre = Candidat::factory()->create()->emettreJeton();

    $this->withToken($this->jeton)->postJson('/api/v1/resultats', ['resultats' => [$element]])->assertJsonPath('data.0.statut', 'cree');
    app('auth')->forgetGuards(); // le garde garde l'utilisateur en mémoire entre deux requêtes de test
    $this->withToken($autre)->postJson('/api/v1/resultats', ['resultats' => [$element]])->assertJsonPath('data.0.statut', 'cree');

    expect(Resultat::count())->toBe(2);
});

it('rejette seulement les éléments invalides du lot', function (array $surcharge, string $champ) {
    $this->withToken($this->jeton)->postJson('/api/v1/resultats', ['resultats' => [resultat(), resultat($surcharge)]])
        ->assertOk()
        ->assertJsonPath('data.0.statut', 'cree')
        ->assertJsonPath('data.1.statut', 'invalide')
        ->assertJsonStructure(['data' => [1 => ['erreurs' => [$champ]]]])
        ->assertJsonPath('resume.invalides', 1);

    expect(Resultat::count())->toBe(1);
})->with([
    'score > total' => [['score' => 41], 'score'],
    'pourcentage incohérent' => [['pourcentage' => 80], 'pourcentage'],
    'mode inconnu' => [['mode' => 'triche'], 'mode'],
    'série manquante' => [['serie_id' => null], 'serie_id'],
    'série inexistante' => [['serie_id' => 999999], 'serie_id'],
    'série pour examen final' => [['mode' => 'examen_final'], 'serie_id'],
    'uuid invalide' => [['client_uuid' => 'abc'], 'client_uuid'],
    'date absente' => [['fait_le' => null], 'fait_le'],
    'lettre invalide' => [['total' => 1, 'score' => 1, 'pourcentage' => 100, 'reponses' => [['question_id' => 'Q-000001', 'cochees' => ['E']]]], 'reponses.0.cochees.0'],
    'nombre de réponses ≠ total' => [['reponses' => [['question_id' => 'Q-000001', 'cochees' => ['A']]]], 'reponses'],
]);

it('rejette l\'enveloppe vide, mal formée ou trop grosse', function (mixed $corps) {
    $this->withToken($this->jeton)->postJson('/api/v1/resultats', $corps)
        ->assertUnprocessable()
        ->assertJsonValidationErrors('resultats');
})->with([
    'vide' => [[]],
    'tableau vide' => [['resultats' => []]],
    'pas un tableau' => [['resultats' => 'x']],
    'trop gros' => fn () => [['resultats' => array_fill(0, ResultatService::TAILLE_LOT_MAX + 1, ['client_uuid' => 'x'])]],
]);

it('recalcule le score côté serveur à partir des réponses', function () {
    $q1 = Question::factory()->for($this->serie)->statut(StatutQuestion::Publie)->create(['corrige' => ['B']]);
    $q2 = Question::factory()->multiReponses()->for($this->serie)->statut(StatutQuestion::Publie)->create();

    $element = resultat([
        'score' => 2, 'total' => 2, 'pourcentage' => 100,
        'reponses' => [
            ['question_id' => $q1->reference, 'cochees' => ['B'], 'temps_secondes' => 8],
            ['question_id' => $q2->reference, 'cochees' => ['A']], // incomplet → faux
        ],
    ]);

    $this->withToken($this->jeton)->postJson('/api/v1/resultats', ['resultats' => [$element]])
        ->assertJsonPath('data.0.statut', 'cree')
        ->assertJsonPath('data.0.score_serveur', 1);

    $enregistre = Resultat::sole();
    expect($enregistre->score)->toBe(2) // ce que le téléphone a affiché est conservé
        ->and($enregistre->score_serveur)->toBe(1)
        ->and($enregistre->reponses[0])->toBe(['question_id' => $q1->reference, 'cochees' => ['B'], 'temps_secondes' => 8]);
});

it('laisse score_serveur vide si une question est inconnue', function () {
    $element = resultat(['score' => 1, 'total' => 1, 'pourcentage' => 100, 'reponses' => [['question_id' => 'Q-999999', 'cochees' => ['A']]]]);

    $this->withToken($this->jeton)->postJson('/api/v1/resultats', ['resultats' => [$element]])
        ->assertJsonPath('data.0.statut', 'cree')
        ->assertJsonPath('data.0.score_serveur', null);
});

it('calcule le pourcentage s\'il est absent', function () {
    $element = resultat(['score' => 1, 'total' => 3]);
    unset($element['pourcentage']);

    $this->withToken($this->jeton)->postJson('/api/v1/resultats', ['resultats' => [$element]])->assertJsonPath('data.0.statut', 'cree');

    expect(Resultat::sole()->pourcentage)->toBe('33.33');
});

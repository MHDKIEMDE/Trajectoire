<?php

use App\Exceptions\QuestionIncoherenteException;
use App\Models\Question;
use App\Support\CoherenceQuestion;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('accepte un corrigé inclus dans les réponses', function () {
    expect(CoherenceQuestion::erreurs(['A' => 'oui', 'B' => 'non'], ['B']))->toBe([])
        ->and(CoherenceQuestion::erreurs(['A' => 'a', 'B' => 'b', 'C' => 'c', 'D' => 'd'], ['A', 'D']))->toBe([]);
});

it('refuse les incohérences', function (array $reponses, array $corrige) {
    expect(CoherenceQuestion::erreurs($reponses, $corrige))->not->toBe([]);
})->with([
    'lettre absente des réponses' => [['A' => 'oui', 'B' => 'non'], ['C']],
    'corrigé vide' => [['A' => 'oui', 'B' => 'non'], []],
    'une seule réponse' => [['A' => 'oui'], ['A']],
    'cinq réponses' => [['A' => 'a', 'B' => 'b', 'C' => 'c', 'D' => 'd', 'E' => 'e'], ['A']],
    'trou dans les lettres' => [['A' => 'a', 'B' => 'b', 'D' => 'd'], ['A']],
    'texte de réponse vide' => [['A' => 'a', 'B' => ' '], ['A']],
    'lettre en double' => [['A' => 'a', 'B' => 'b'], ['A', 'A']],
]);

it('lit les formats de corrigé du tableur', function (string $saisie, array $attendu) {
    expect(CoherenceQuestion::lireCorrige($saisie))->toBe($attendu);
})->with([
    ['A-D', ['A', 'D']],
    ['A,D', ['A', 'D']],
    ['d, a', ['A', 'D']],
    ['AD', ['A', 'D']],
    ['A-B-C', ['A', 'B', 'C']],
    ['B', ['B']],
    ['', []],
]);

it('empêche d\'enregistrer une question dont le corrigé cite une lettre absente', function () {
    Question::factory()->create([
        'reponses' => ['A' => 'oui', 'B' => 'non'],
        'corrige' => ['A', 'D'],
    ]);
})->throws(QuestionIncoherenteException::class);

it('empêche de rendre incohérente une question existante', function () {
    $question = Question::factory()->multiReponses()->create();

    $question->reponses = ['A' => 'oui', 'B' => 'non'];

    expect(fn () => $question->save())->toThrow(QuestionIncoherenteException::class)
        ->and($question->fresh()->reponses)->toHaveCount(4);
});

it('rend l\'explication obligatoire', function () {
    Question::factory()->create(['explication' => '']);
})->throws(QuestionIncoherenteException::class, "L'explication est obligatoire.");

it('vérifie la zone du panneau', function () {
    Question::factory()->create(['zone' => ['x' => 10, 'y' => 10, 'l' => 150, 'h' => 10]]);
})->throws(QuestionIncoherenteException::class);

it('trie le corrigé à l\'enregistrement', function () {
    $question = Question::factory()->multiReponses()->create(['corrige' => ['D', 'A']]);

    expect($question->fresh()->corrige)->toBe(['A', 'D'])
        ->and($question->estJusteAvec('D', 'A'))->toBeTrue()
        ->and($question->estJusteAvec('A'))->toBeFalse();
});

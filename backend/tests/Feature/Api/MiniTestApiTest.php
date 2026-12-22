<?php

use App\Enums\StatutQuestion;
use App\Enums\StatutSerie;
use App\Exceptions\MiniTestException;
use App\Filament\Resources\Questions\Pages\ListQuestions;
use App\Models\Question;
use App\Models\QuestionImage;
use App\Models\Serie;
use App\Models\User;
use App\Services\MiniTestService;
use App\Services\WorkflowQuestion;
use Filament\Actions\Testing\TestAction;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake(QuestionImage::DISQUE);
    $this->serie = Serie::factory()->publiee()->create();
});

/**
 * @return Collection<int, Question>
 */
function choisirMiniTest(int $nombre = 10): Collection
{
    $questions = Question::factory()->count($nombre)->statut(StatutQuestion::Publie)->for(test()->serie)->create();
    $questions->each(fn (Question $question) => app(MiniTestService::class)->ajouter($question));

    return $questions;
}

it('renvoie sans jeton les 10 questions choisies, renumérotées, avec corrigé et explication', function () {
    $choisies = choisirMiniTest();
    Question::factory()->statut(StatutQuestion::Publie)->for($this->serie)->create(); // non choisie

    $reponse = $this->getJson('/api/v1/mini-test')->assertOk()
        ->assertJsonPath('data.disponible', true)
        ->assertJsonPath('data.nombre_questions', 10)
        ->assertJsonPath('data.questions.0.corrige', ['B']);

    expect($reponse->json('data.questions.*.id'))->toBe($choisies->sortBy('ordre')->pluck('reference')->values()->all())
        ->and($reponse->json('data.questions.*.ordre'))->toBe(range(1, 10))
        ->and($reponse->json('data.questions.0.explication'))->not->toBeEmpty();
});

it('est indisponible et vide avec 9 questions seulement', function () {
    choisirMiniTest(9);

    $this->getJson('/api/v1/mini-test')->assertOk()
        ->assertJsonPath('data.disponible', false)
        ->assertJsonPath('data.questions', []);
});

it('refuse une question non publiée, une série non publiée et une 11e question', function () {
    $service = app(MiniTestService::class);
    $brouillon = Question::factory()->for($this->serie)->create();
    $serieBrouillon = Question::factory()->statut(StatutQuestion::Publie)->create();

    expect(fn () => $service->ajouter($brouillon))->toThrow(MiniTestException::class, 'publiée')
        ->and(fn () => $service->ajouter($serieBrouillon))->toThrow(MiniTestException::class, 'série non publiée');

    choisirMiniTest();
    $onzieme = Question::factory()->statut(StatutQuestion::Publie)->for($this->serie)->create();

    expect(fn () => $service->ajouter($onzieme))->toThrow(MiniTestException::class, 'déjà 10')
        ->and($onzieme->fresh()->mini_test)->toBeFalse();
});

it('retire du mini-test une question dépubliée, sans la remettre à la republication', function () {
    $question = choisirMiniTest()->first();
    $workflow = app(WorkflowQuestion::class);

    $workflow->repasserEnBrouillon($question);
    $this->getJson('/api/v1/mini-test')->assertJsonPath('data.disponible', false);

    $workflow->marquerVerifiee($question);
    $workflow->publier($question);
    expect($question->fresh()->mini_test)->toBeFalse();
});

it('devient indisponible si la série est retirée ou une question supprimée', function () {
    $question = choisirMiniTest()->first();

    $this->serie->update(['statut' => StatutSerie::Retiree]);
    $this->getJson('/api/v1/mini-test')->assertJsonPath('data.disponible', false);

    $this->serie->update(['statut' => StatutSerie::Publiee]);
    $this->getJson('/api/v1/mini-test')->assertJsonPath('data.disponible', true);

    $question->delete();
    $this->getJson('/api/v1/mini-test')->assertJsonPath('data.disponible', false);
});

it('renvoie 304 si rien n\'a changé, 200 après une modification', function () {
    $question = choisirMiniTest()->first();
    $etag = $this->getJson('/api/v1/mini-test')->assertOk()->headers->get('ETag');

    $this->getJson('/api/v1/mini-test', ['If-None-Match' => $etag])->assertStatus(304);

    $question->update(['explication' => 'Nouvelle explication.']);
    $this->getJson('/api/v1/mini-test', ['If-None-Match' => $etag])->assertOk();
});

it('ne change pas la version du paquet quand on choisit ou retire une question', function () {
    $question = Question::factory()->statut(StatutQuestion::Publie)->for($this->serie)->create();
    $version = $this->serie->fresh()->version_paquet;

    app(MiniTestService::class)->ajouter($question);
    app(MiniTestService::class)->retirer($question);

    expect($this->serie->fresh()->version_paquet)->toBe($version);
});

it('permet à l\'admin d\'ajouter, de filtrer et de retirer une question, et refuse un brouillon', function () {
    $this->actingAs(User::factory()->admin()->create());
    $publiee = Question::factory()->statut(StatutQuestion::Publie)->for($this->serie)->create();
    $brouillon = Question::factory()->for($this->serie)->create();

    Livewire::test(ListQuestions::class)
        ->assertSee('0 / 10')
        ->callAction(TestAction::make('ajouterMiniTest')->table($publiee))
        ->assertNotified("{$publiee->reference} ajoutée au mini-test.")
        ->callAction(TestAction::make('ajouterMiniTest')->table($brouillon))
        ->assertNotified('Ajout au mini-test refusé')
        ->assertSee('1 / 10')
        ->filterTable('mini_test')
        ->assertCanSeeTableRecords([$publiee])
        ->assertCanNotSeeTableRecords([$brouillon]);

    expect($publiee->fresh()->mini_test)->toBeTrue()
        ->and($brouillon->fresh()->mini_test)->toBeFalse();

    Livewire::test(ListQuestions::class)->callAction(TestAction::make('retirerMiniTest')->table($publiee));
    expect($publiee->fresh()->mini_test)->toBeFalse();
});

<?php

use App\Enums\StatutQuestion;
use App\Enums\StatutSerie;
use App\Models\CategoriePermis;
use App\Models\Question;
use App\Models\Serie;
use App\Models\Theme;
use Database\Seeders\ThemeSeeder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;

uses(RefreshDatabase::class);

it('crée toutes les tables du schéma', function () {
    foreach (['series', 'questions', 'panneaux', 'themes', 'categories_permis', 'categorie_permis_question', 'question_images'] as $table) {
        expect(Schema::hasTable($table))->toBeTrue("table {$table} absente");
    }
});

it('remplit les 12 thèmes du §9.6 et les 9 catégories de permis de la loi', function () {
    $this->seed();

    expect(Theme::orderBy('ordre')->pluck('nom')->all())->toBe(ThemeSeeder::THEMES)
        ->and(CategoriePermis::pluck('code')->sort()->values()->all())->toBe(['A', 'A1', 'B', 'B1', 'BCD', 'C', 'D', 'E', 'F']);
});

it('peut relancer les seeders sans doublon', function () {
    $this->seed();
    $this->seed();

    expect(Theme::count())->toBe(12)->and(CategoriePermis::count())->toBe(9);
});

it('génère une référence stable Q-000001, Q-000002…', function () {
    $q1 = Question::factory()->create();
    $q2 = Question::factory()->create();
    $q2->delete();
    $q3 = Question::factory()->create();

    expect($q1->reference)->toBe('Q-000001')
        ->and($q2->reference)->toBe('Q-000002')
        ->and($q3->reference)->toBe('Q-000003'); // jamais de réutilisation, même après suppression
});

it('calcule le nombre de questions d\'une série', function () {
    $serie = Serie::factory()->create();
    Question::factory()->count(3)->for($serie)->create();

    expect(Serie::withCount('questions')->find($serie->id)->questions_count)->toBe(3)
        ->and($serie->nombreQuestions())->toBe(3)
        ->and($serie->statut)->toBe(StatutSerie::Brouillon);
});

it('relie question, thème, panneau et catégories', function () {
    $question = Question::factory()->multiReponses()->avecPanneau()->create();
    $question->categoriesPermis()->attach(CategoriePermis::factory()->create());

    $question->refresh();
    expect($question->statut)->toBe(StatutQuestion::Brouillon)
        ->and($question->corrige)->toBe(['A', 'D'])
        ->and($question->reponses)->toHaveKeys(['A', 'B', 'C', 'D'])
        ->and($question->theme)->toBeInstanceOf(Theme::class)
        ->and($question->panneau?->code)->not->toBeNull()
        ->and($question->zone)->toEqual(['x' => 40, 'y' => 20, 'l' => 25, 'h' => 30])
        ->and($question->categoriesPermis)->toHaveCount(1);
});

it('refuse deux questions au même ordre dans une série', function () {
    $serie = Serie::factory()->create();
    Question::factory()->for($serie)->create(['ordre' => 1]);

    Question::factory()->for($serie)->create(['ordre' => 1]);
})->throws(UniqueConstraintViolationException::class);

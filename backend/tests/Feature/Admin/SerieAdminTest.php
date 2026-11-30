<?php

use App\Filament\Resources\Series\Pages\CreateSerie;
use App\Filament\Resources\Series\Pages\ListSeries;
use App\Models\Question;
use App\Models\Serie;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->actingAs(User::factory()->admin()->create());
});

it('liste les séries dans l\'ordre avec leur nombre de questions', function () {
    $deux = Serie::factory()->create(['ordre' => 2, 'titre' => 'Série B']);
    $un = Serie::factory()->create(['ordre' => 1, 'titre' => 'Série A']);
    Question::factory()->count(3)->create(['serie_id' => $un->id]);

    Livewire::test(ListSeries::class)
        ->assertCanSeeTableRecords([$un, $deux], inOrder: true)
        ->assertTableColumnStateSet('questions_count', 3, $un)
        ->assertTableColumnStateSet('questions_count', 0, $deux);
});

it('réordonne les séries par glisser-déposer malgré la contrainte unique sur l\'ordre', function () {
    $a = Serie::factory()->create(['ordre' => 1]);
    $b = Serie::factory()->create(['ordre' => 2]);
    $c = Serie::factory()->create(['ordre' => 3]);

    // Échange complet : c, a, b (chaque série prend la place d'une autre).
    Livewire::test(ListSeries::class)
        ->call('reorderTable', [(string) $c->id, (string) $a->id, (string) $b->id])
        ->assertHasNoErrors();

    expect([$c->refresh()->ordre, $a->refresh()->ordre, $b->refresh()->ordre])->toBe([1, 2, 3]);
});

it('renumérote 1, 2, 3 quand toutes les séries sont réordonnées', function () {
    $a = Serie::factory()->create(['ordre' => 10]);
    $b = Serie::factory()->create(['ordre' => 20]);

    Serie::reordonner([$b->id, $a->id]);

    expect([$b->refresh()->ordre, $a->refresh()->ordre])->toBe([1, 2]);
});

it('ne déplace que les séries fournies quand la liste est partielle', function () {
    $a = Serie::factory()->create(['ordre' => 1]);
    $b = Serie::factory()->create(['ordre' => 2]);
    $c = Serie::factory()->create(['ordre' => 3]);

    Serie::reordonner([$c->id, $a->id]);

    expect([$a->refresh()->ordre, $b->refresh()->ordre, $c->refresh()->ordre])->toBe([3, 2, 1]);
});

it('crée une série en fin de parcours et valide les chronos (5 à 60 s)', function () {
    Serie::factory()->create(['ordre' => 4]);

    Livewire::test(CreateSerie::class)
        ->fillForm(['titre' => 'Série 58', 'chrono_apprendre' => 3, 'chrono_examen' => 61])
        ->call('create')
        ->assertHasFormErrors(['chrono_apprendre', 'chrono_examen']);

    Livewire::test(CreateSerie::class)
        ->fillForm(['titre' => 'Série 58', 'chrono_apprendre' => 15, 'chrono_examen' => null])
        ->call('create')
        ->assertHasNoFormErrors();

    $serie = Serie::where('titre', 'Série 58')->sole();
    expect($serie->ordre)->toBe(5)
        ->and($serie->chrono_apprendre)->toBe(15)
        ->and($serie->chrono_examen)->toBeNull();
});

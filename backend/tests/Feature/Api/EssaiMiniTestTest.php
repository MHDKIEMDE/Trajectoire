<?php

use App\Enums\CleReglage;
use App\Enums\StatutQuestion;
use App\Filament\Resources\EssaisMiniTest\EssaiMiniTestResource;
use App\Filament\Resources\EssaisMiniTest\Pages\ListEssaisMiniTest;
use App\Filament\Resources\EssaisMiniTest\Widgets\StatistiquesMiniTest;
use App\Models\EssaiMiniTest;
use App\Models\Question;
use App\Models\Serie;
use App\Models\User;
use App\Models\Visiteur;
use App\Services\MiniTestService;
use App\Services\Reglages;
use App\Services\WorkflowQuestion;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    // Corrigé de la factory : B.
    $this->questions = Question::factory()->count(10)->statut(StatutQuestion::Publie)
        ->for(Serie::factory()->publiee())->create();
    $this->questions->each(fn (Question $q) => app(MiniTestService::class)->ajouter($q));
});

/**
 * @return array<string, mixed>
 */
function essaiMiniTest(int $bonnes, ?string $visiteur = null): array
{
    return [
        'visiteur_uuid' => $visiteur ?? (string) Str::uuid(),
        'client_uuid' => (string) Str::uuid(),
        'reponses' => test()->questions->values()->map(fn (Question $q, int $i): array => [
            'question_id' => $q->reference,
            'cochees' => $i < $bonnes ? ['B'] : ['A'],
        ])->all(),
    ];
}

it('corrige l\'essai, donne un numéro et renvoie le message', function (int $bonnes, bool $reussi) {
    $reponse = $this->postJson('/api/v1/mini-test/essais', essaiMiniTest($bonnes))->assertCreated();

    expect($reponse->json('data'))->toBe([
        'numero' => Visiteur::sole()->numero,
        'score' => $bonnes,
        'total' => 10,
        'reussi' => $reussi,
        'message' => CleReglage::MessageMiniTest->defaut(),
    ])->and($reponse->json('data.numero'))->toMatch('/^MT-\d{6}$/');
})->with([[10, true], [9, true], [8, false], [0, false]]);

it('garde le même numéro pour le même téléphone et en donne un autre au suivant', function () {
    $telephone = (string) Str::uuid();
    $numero = fn (array $essai): string => $this->postJson('/api/v1/mini-test/essais', $essai)->assertCreated()->json('data.numero');

    $premier = $numero(essaiMiniTest(4, $telephone));

    expect($numero(essaiMiniTest(9, strtoupper($telephone))))->toBe($premier)
        ->and($numero(essaiMiniTest(9)))->not->toBe($premier)
        ->and(Visiteur::count())->toBe(2)
        ->and(EssaiMiniTest::count())->toBe(3);
});

it('ne crée pas de doublon au renvoi, même si le mini-test a changé entre-temps', function () {
    $essai = essaiMiniTest(9);
    $this->postJson('/api/v1/mini-test/essais', $essai)->assertCreated();
    app(WorkflowQuestion::class)->repasserEnBrouillon($this->questions->first());

    $this->postJson('/api/v1/mini-test/essais', $essai)->assertOk()->assertJsonPath('data.score', 9);
    expect(EssaiMiniTest::count())->toBe(1);
});

it('refuse un essai incomplet, en double, mal formé ou avec une autre question', function () {
    $autre = Question::factory()->statut(StatutQuestion::Publie)->create();

    $incomplet = essaiMiniTest(9);
    array_pop($incomplet['reponses']);
    $double = essaiMiniTest(9);
    $double['reponses'][1] = $double['reponses'][0];
    $etranger = essaiMiniTest(9);
    $etranger['reponses'][0]['question_id'] = $autre->reference;
    $lettre = essaiMiniTest(9);
    $lettre['reponses'][0]['cochees'] = ['Z'];
    $sansUuid = ['visiteur_uuid' => 'abc'] + essaiMiniTest(9);

    foreach ([$incomplet, $double, $etranger, $lettre, $sansUuid] as $essai) {
        $this->postJson('/api/v1/mini-test/essais', $essai)->assertUnprocessable();
    }

    expect(EssaiMiniTest::count())->toBe(0)->and(Visiteur::count())->toBe(0);
});

it('compte faute une question sans réponse', function () {
    $essai = essaiMiniTest(10);
    $essai['reponses'][0]['cochees'] = [];

    $this->postJson('/api/v1/mini-test/essais', $essai)->assertCreated()->assertJsonPath('data.score', 9);
});

it('suit le message et le seuil réglés dans l\'admin', function () {
    $etag = $this->getJson('/api/v1/mini-test')->assertJsonPath('data.bonnes_reponses_requises', 9)->headers->get('ETag');
    app(Reglages::class)->definir(CleReglage::MessageMiniTest, 'Bravo, continuez !');
    app(Reglages::class)->definir(CleReglage::SeuilBadgeSerie, 50);

    $this->getJson('/api/v1/mini-test', ['If-None-Match' => $etag])->assertOk()
        ->assertJsonPath('data.message_fin', 'Bravo, continuez !')
        ->assertJsonPath('data.bonnes_reponses_requises', 5);
    $this->postJson('/api/v1/mini-test/essais', essaiMiniTest(5))
        ->assertJsonPath('data.reussi', true)
        ->assertJsonPath('data.message', 'Bravo, continuez !');
});

it('affiche le suivi dans l\'admin, réservé aux administrateurs', function () {
    $this->get(EssaiMiniTestResource::getUrl('index'))->assertRedirect();

    $this->postJson('/api/v1/mini-test/essais', essaiMiniTest(9));
    $this->postJson('/api/v1/mini-test/essais', essaiMiniTest(4));
    [$reussi, $rate] = EssaiMiniTest::orderBy('id')->get()->all();
    $derniere = $this->questions->last()->reference; // ratée dans les deux essais

    $this->actingAs(User::factory()->admin()->create());
    $this->get(EssaiMiniTestResource::getUrl('index'))->assertOk();

    Livewire::test(ListEssaisMiniTest::class)
        ->assertCanSeeTableRecords([$reussi, $rate])
        ->assertSee([$reussi->visiteur->numero, '9 / 10', '4 / 10', $derniere])
        ->filterTable('reussi', true)
        ->assertCanSeeTableRecords([$reussi])
        ->assertCanNotSeeTableRecords([$rate]);

    Livewire::test(StatistiquesMiniTest::class)
        ->assertSee(['2 essai(s)', '50 %', '6,5 / 10', $derniere, 'Ratée 2 fois']);
});

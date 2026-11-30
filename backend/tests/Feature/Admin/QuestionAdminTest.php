<?php

use App\Enums\OrigineImage;
use App\Enums\StatutQuestion;
use App\Filament\Resources\Questions\Pages\CreateQuestion;
use App\Filament\Resources\Questions\Pages\EditQuestion;
use App\Filament\Resources\Questions\Pages\ListQuestions;
use App\Filament\Resources\Questions\RelationManagers\ImagesRelationManager;
use App\Models\CategoriePermis;
use App\Models\Panneau;
use App\Models\Question;
use App\Models\QuestionImage;
use App\Models\Serie;
use App\Models\Theme;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->actingAs(User::factory()->admin()->create());
    $this->serie = Serie::factory()->create(['titre' => 'Série 57', 'ordre' => 1]);
    $this->theme = Theme::factory()->create();
});

/**
 * @return array<string, mixed>
 */
function donneesQuestion(array $surcharges = []): array
{
    return array_replace_recursive([
        'serie_id' => test()->serie->id,
        'ordre' => 1,
        'source' => 'PDF série 57, page 2',
        'enonce' => 'À cette intersection, je dois :',
        'reponses' => ['A' => 'céder le passage', 'B' => 'passer', 'C' => '', 'D' => ''],
        'corrige' => ['A'],
        'explication' => 'Aucun panneau : je cède le passage à droite.',
        'theme_id' => test()->theme->id,
        'statut' => StatutQuestion::Brouillon->value,
    ], $surcharges);
}

it('affiche la liste des questions avec référence, corrigé et statut', function () {
    $questions = Question::factory()->multiReponses()->count(3)->create(['serie_id' => $this->serie->id]);

    Livewire::test(ListQuestions::class)
        ->assertOk()
        ->assertCanSeeTableRecords($questions)
        ->assertSee($questions[0]->reference)
        ->assertSee('A-D')
        ->assertSee('Brouillon');
});

it('filtre les questions par statut et « sans image »', function () {
    $brouillon = Question::factory()->create(['serie_id' => $this->serie->id]);
    $verifiee = Question::factory()->statut(StatutQuestion::Verifie)->create(['serie_id' => $this->serie->id]);
    QuestionImage::factory()->create(['question_id' => $verifiee->id, 'est_active' => true]);

    Livewire::test(ListQuestions::class)
        ->filterTable('statut', [StatutQuestion::Verifie->value])
        ->assertCanSeeTableRecords([$verifiee])
        ->assertCanNotSeeTableRecords([$brouillon]);

    Livewire::test(ListQuestions::class)
        ->filterTable('sans_image')
        ->assertCanSeeTableRecords([$brouillon])
        ->assertCanNotSeeTableRecords([$verifiee]);
});

it('filtre les questions avec panneau ou avec indice', function () {
    $avecPanneau = Question::factory()->avecPanneau()->create(['serie_id' => $this->serie->id]);
    $avecIndice = Question::factory()->create(['serie_id' => $this->serie->id, 'indice' => 'Le feu est orange']);

    Livewire::test(ListQuestions::class)
        ->filterTable('repere', 'panneau')
        ->assertCanSeeTableRecords([$avecPanneau])
        ->assertCanNotSeeTableRecords([$avecIndice]);

    Livewire::test(ListQuestions::class)
        ->filterTable('repere', 'indice')
        ->assertCanSeeTableRecords([$avecIndice])
        ->assertCanNotSeeTableRecords([$avecPanneau]);
});

it('crée une question cohérente : réponses C/D vides retirées, catégories enregistrées', function () {
    $categorie = CategoriePermis::factory()->create();

    Livewire::test(CreateQuestion::class)
        ->fillForm(donneesQuestion([
            'reponses' => ['C' => 'klaxonner', 'D' => 'ralentir'],
            'corrige' => ['D', 'A'],
            'categoriesPermis' => [$categorie->id],
            'zone' => ['x' => 10, 'y' => 20, 'l' => 30, 'h' => 40],
        ]))
        ->call('create')
        ->assertHasNoFormErrors();

    $question = Question::sole();
    expect($question->reponses)->toHaveKeys(['A', 'B', 'C', 'D'])
        ->and($question->corrige)->toBe(['A', 'D'])
        ->and($question->zone)->toEqual(['x' => 10, 'y' => 20, 'l' => 30, 'h' => 40])
        ->and($question->categoriesPermis->pluck('id')->all())->toBe([$categorie->id]);

    Livewire::test(CreateQuestion::class)
        ->fillForm(donneesQuestion(['ordre' => 2]))
        ->call('create')
        ->assertHasNoFormErrors();

    expect(Question::where('ordre', 2)->sole()->reponses)->toBe(['A' => 'céder le passage', 'B' => 'passer'])
        ->and(Question::where('ordre', 2)->sole()->zone)->toBeNull();
});

it('affiche une erreur de formulaire (pas une 500) pour un corrigé qui cite une réponse absente', function () {
    Livewire::test(CreateQuestion::class)
        ->fillForm(donneesQuestion(['corrige' => ['A', 'C']]))
        ->call('create')
        ->assertHasFormErrors(['corrige'])
        ->assertNotified();

    expect(Question::count())->toBe(0);
});

it('affiche une erreur de formulaire pour une réponse D sans réponse C', function () {
    Livewire::test(CreateQuestion::class)
        ->fillForm(donneesQuestion(['reponses' => ['D' => 'ralentir']]))
        ->call('create')
        ->assertHasFormErrors(['reponses.A']);

    expect(Question::count())->toBe(0);
});

it('exige une explication, un corrigé et refuse panneau + indice ensemble', function () {
    $panneau = Panneau::factory()->create();

    $donnees = donneesQuestion([
        'explication' => '',
        'panneau_id' => $panneau->id,
        'indice' => 'Un indice en plus',
    ]);
    $donnees['corrige'] = []; // array_replace_recursive ne vide pas un tableau

    Livewire::test(CreateQuestion::class)
        ->fillForm($donnees)
        ->call('create')
        ->assertHasFormErrors(['explication' => 'required', 'corrige', 'indice']);

    expect(Question::count())->toBe(0);
});

it('refuse de créer une question directement publiée', function () {
    Livewire::test(CreateQuestion::class)
        ->fillForm(donneesQuestion(['statut' => StatutQuestion::Publie->value]))
        ->call('create')
        ->assertHasFormErrors(['statut']);
});

it('modifie une question et affiche l\'incohérence comme erreur de formulaire', function () {
    $question = Question::factory()->multiReponses()->create(['serie_id' => $this->serie->id]);

    Livewire::test(EditQuestion::class, ['record' => $question->getRouteKey()])
        ->assertSchemaStateSet(['reponses.D' => 'ralentir', 'corrige' => ['A', 'D']])
        ->fillForm(['reponses' => ['C' => '', 'D' => '']])
        ->call('save')
        ->assertHasFormErrors(['corrige']);

    expect($question->refresh()->reponses)->toHaveCount(4);
});

it('refuse « Publier » sur un brouillon avec un message clair', function () {
    $question = Question::factory()->create(['serie_id' => $this->serie->id]);

    Livewire::test(ListQuestions::class)
        ->callAction(TestAction::make('publier')->table($question))
        ->assertNotified('« Publier » refusé');

    expect($question->refresh()->statut)->toBe(StatutQuestion::Brouillon);
});

it('publie une question vérifiée', function () {
    $question = Question::factory()->statut(StatutQuestion::Verifie)->create(['serie_id' => $this->serie->id]);

    Livewire::test(ListQuestions::class)
        ->callAction(TestAction::make('publier')->table($question))
        ->assertNotified();

    expect($question->refresh()->statut)->toBe(StatutQuestion::Publie);
});

it('marque vérifiées puis publie en lot, en refusant les brouillons', function () {
    $brouillons = Question::factory()->count(2)->create(['serie_id' => $this->serie->id]);
    $verifiee = Question::factory()->statut(StatutQuestion::Verifie)->create(['serie_id' => $this->serie->id]);

    // Publier en lot : seule la question vérifiée passe.
    Livewire::test(ListQuestions::class)
        ->selectTableRecords([...$brouillons, $verifiee])
        ->callAction(TestAction::make('publier')->table()->bulk())
        ->assertNotified('« Publier » : 1 réussie(s), 2 refusée(s)');

    expect($verifiee->refresh()->statut)->toBe(StatutQuestion::Publie)
        ->and($brouillons->fresh()->pluck('statut')->unique()->all())->toBe([StatutQuestion::Brouillon]);

    // Marquer vérifiée en lot, puis publier : tout passe.
    Livewire::test(ListQuestions::class)
        ->selectTableRecords($brouillons)
        ->callAction(TestAction::make('marquerVerifiee')->table()->bulk())
        ->assertNotified('2 question(s) marquée(s) vérifiée(s).');

    Livewire::test(ListQuestions::class)
        ->selectTableRecords($brouillons)
        ->callAction(TestAction::make('publier')->table()->bulk());

    expect($brouillons->fresh()->pluck('statut')->unique()->all())->toBe([StatutQuestion::Publie]);
});

it('change le statut depuis la fiche d\'une question', function () {
    $question = Question::factory()->create(['serie_id' => $this->serie->id]);

    Livewire::test(EditQuestion::class, ['record' => $question->getRouteKey()])
        ->callAction('publier')
        ->assertNotified('« Publier » refusé')
        ->callAction('marquerVerifiee')
        ->assertSchemaStateSet(['statut' => StatutQuestion::Verifie])
        ->callAction('publier');

    expect($question->refresh()->statut)->toBe(StatutQuestion::Publie);
});

it('liste l\'historique des images et réactive une ancienne version', function () {
    Storage::fake(QuestionImage::DISQUE);
    $question = Question::factory()->create(['serie_id' => $this->serie->id]);
    $fichier = tempnam(sys_get_temp_dir(), 'img').'.jpg';
    file_put_contents($fichier, 'image');
    $originale = $question->ajouterImage($fichier, OrigineImage::Originale);
    $amelioree = $question->ajouterImage($fichier, OrigineImage::Amelioree);
    unlink($fichier);

    Livewire::test(ImagesRelationManager::class, ['ownerRecord' => $question, 'pageClass' => EditQuestion::class])
        ->assertCanSeeTableRecords([$originale, $amelioree])
        ->assertActionHidden(TestAction::make('reactiver')->table($amelioree))
        ->callAction(TestAction::make('reactiver')->table($originale));

    expect($question->refresh()->imageActive->id)->toBe($originale->id)
        ->and($question->images()->count())->toBe(2);
});

<?php

use App\Enums\OrigineImage;
use App\Enums\StatutQuestion;
use App\Imports\SerieImport;
use App\Models\Panneau;
use App\Models\Question;
use App\Models\QuestionImage;
use App\Models\Serie;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

/**
 * Écrit un CSV d'import dans le dossier temporaire du test.
 *
 * @param  list<array<string, string>>  $lignes
 */
function ecrireCsvImport(string $dossier, array $lignes, string $nom = 'import.csv'): string
{
    $chemin = $dossier.'/'.$nom;
    $flux = fopen($chemin, 'w');
    fputcsv($flux, SerieImport::COLONNES, escape: '');
    foreach ($lignes as $ligne) {
        fputcsv($flux, array_map(fn (string $colonne) => $ligne[$colonne] ?? '', SerieImport::COLONNES), escape: '');
    }
    fclose($flux);

    return $chemin;
}

/**
 * @return array<string, string>
 */
function ligneImport(array $surcharges = []): array
{
    return [
        'ordre' => '1',
        'source' => 'PDF série 57, page 2',
        'enonce' => 'Ce panneau annonce le passage éventuel :',
        'reponse_a' => "d'animaux domestiques",
        'reponse_b' => "d'animaux sauvages",
        'corrige' => 'B',
        'explication' => 'Regarde ce panneau triangulaire avec un cerf.',
        'theme' => 'Signalisation',
        'categories' => 'B',
        ...$surcharges,
    ];
}

beforeEach(function () {
    $this->seed();
    Storage::fake(QuestionImage::DISQUE);
    $this->dossier = sys_get_temp_dir().'/trajectoire-import-'.uniqid();
    mkdir($this->dossier);
});

afterEach(function () {
    array_map('unlink', glob($this->dossier.'/*') ?: []);
    rmdir($this->dossier);
});

it('importe le gabarit fourni dans docs/', function () {
    $this->artisan('trajectoire:import', ['fichier' => base_path('docs/gabarit-import.csv'), '--serie' => '1'])
        ->assertSuccessful();

    $serie = Serie::where('ordre', 1)->firstOrFail();
    $questions = $serie->questions()->orderBy('ordre')->get();

    expect($questions)->toHaveCount(3)
        ->and($questions->pluck('statut')->unique()->all())->toBe([StatutQuestion::Brouillon])
        ->and($questions[0]->panneau->code)->toBe('A15b')
        ->and($questions[0]->categoriesPermis->pluck('code')->sort()->values()->all())->toBe(['A', 'B'])
        ->and($questions[1]->corrige)->toBe(['A', 'D'])
        ->and($questions[1]->reponses)->toHaveCount(4)
        ->and($questions[1]->indice)->not->toBeNull()
        ->and($questions[1]->panneau_id)->toBeNull()
        ->and($questions[2]->reponses)->toBe(['A' => 'OUI', 'B' => 'NON'])
        ->and($questions[2]->theme->nom)->toBe('Arrêt et stationnement');
});

it('est idempotent : un second import ne crée aucun doublon', function () {
    $fichier = base_path('docs/gabarit-import.csv');

    $this->artisan('trajectoire:import', ['fichier' => $fichier, '--serie' => '1'])->assertSuccessful();
    $references = Question::orderBy('ordre')->pluck('reference')->all();
    $this->artisan('trajectoire:import', ['fichier' => $fichier, '--serie' => '1'])->assertSuccessful();

    expect(Question::count())->toBe(3)
        ->and(Question::orderBy('ordre')->pluck('reference')->all())->toBe($references)
        ->and(Panneau::count())->toBe(2)
        ->and(Serie::count())->toBe(1);
});

it('met à jour la question de même référence et la repasse en brouillon', function () {
    $question = Question::factory()->for(Serie::factory()->state(['ordre' => 1]))
        ->statut(StatutQuestion::Publie)->create(['ordre' => 1]);
    $intacte = Question::factory()->for($question->serie)
        ->statut(StatutQuestion::Verifie)->create(['ordre' => 2]);

    $fichier = ecrireCsvImport($this->dossier, [
        ligneImport(['reference' => $question->reference, 'enonce' => 'Énoncé corrigé :', 'corrige' => 'A-B']),
    ]);

    $this->artisan('trajectoire:import', ['fichier' => $fichier, '--serie' => '1'])->assertSuccessful();

    $question->refresh();
    expect(Question::count())->toBe(2)
        ->and($question->enonce)->toBe('Énoncé corrigé :')
        ->and($question->corrige)->toBe(['A', 'B'])
        ->and($question->statut)->toBe(StatutQuestion::Brouillon)
        ->and($intacte->fresh()->statut)->toBe(StatutQuestion::Verifie);
});

it('garde le statut d\'une question réimportée sans changement', function () {
    $fichier = ecrireCsvImport($this->dossier, [ligneImport()]);
    $this->artisan('trajectoire:import', ['fichier' => $fichier, '--serie' => '1'])->assertSuccessful();
    Question::query()->update(['statut' => StatutQuestion::Verifie->value]);

    $this->artisan('trajectoire:import', ['fichier' => $fichier, '--serie' => '1'])->assertSuccessful();

    expect(Question::sole()->statut)->toBe(StatutQuestion::Verifie);
});

it('permet de permuter l\'ordre de deux questions', function () {
    $serie = Serie::factory()->create(['ordre' => 1]);
    $q1 = Question::factory()->for($serie)->create(['ordre' => 1]);
    $q2 = Question::factory()->for($serie)->create(['ordre' => 2]);

    $fichier = ecrireCsvImport($this->dossier, [
        ligneImport(['reference' => $q1->reference, 'ordre' => '2']),
        ligneImport(['reference' => $q2->reference, 'ordre' => '1']),
    ]);

    $this->artisan('trajectoire:import', ['fichier' => $fichier, '--serie' => '1'])->assertSuccessful();

    expect($q1->fresh()->ordre)->toBe(2)->and($q2->fresh()->ordre)->toBe(1);
});

it('refuse tout le fichier si une ligne est invalide et indique la ligne', function () {
    $fichier = ecrireCsvImport($this->dossier, [
        ligneImport(['ordre' => '1']),
        ligneImport(['ordre' => '2', 'corrige' => 'A-D']),          // D absent des réponses
        ligneImport(['ordre' => '3', 'theme' => 'Astronomie']),     // thème inconnu
        ligneImport(['ordre' => '4', 'explication' => '']),         // explication obligatoire
    ]);

    $this->artisan('trajectoire:import', ['fichier' => $fichier, '--serie' => '1'])
        ->expectsOutputToContain('Ligne 3 : le corrigé cite des lettres absentes des réponses : D.')
        ->expectsOutputToContain('Ligne 4 : thème « Astronomie » inconnu.')
        ->expectsOutputToContain('Ligne 5 : explication manquant(e).')
        ->expectsOutputToContain("rien n'a été importé")
        ->assertFailed();

    expect(Question::count())->toBe(0)->and(Serie::count())->toBe(0);
});

it('refuse un ordre déjà pris par une autre question de la série', function () {
    $serie = Serie::factory()->create(['ordre' => 1]);
    $existante = Question::factory()->for($serie)->create(['ordre' => 1]);

    $fichier = ecrireCsvImport($this->dossier, [ligneImport(['reference' => 'Q-000999', 'ordre' => '1'])]);

    $this->artisan('trajectoire:import', ['fichier' => $fichier, '--serie' => '1'])
        ->expectsOutputToContain("l'ordre 1 est déjà pris dans la série par la question {$existante->reference}")
        ->assertFailed();

    expect(Question::count())->toBe(1);
});

it('refuse un fichier sans les colonnes obligatoires', function () {
    $chemin = $this->dossier.'/mauvais.csv';
    file_put_contents($chemin, "titre,texte\nfoo,bar\n");

    $this->artisan('trajectoire:import', ['fichier' => $chemin, '--serie' => '1'])
        ->expectsOutputToContain('colonne(s) obligatoire(s) absente(s)')
        ->assertFailed();
});

it('exige l\'option --serie', function () {
    $this->artisan('trajectoire:import', ['fichier' => base_path('docs/gabarit-import.csv')])->assertFailed();
});

it('rattache l\'image et ne crée pas de nouvelle version si elle est identique', function () {
    file_put_contents($this->dossier.'/q1.jpg', 'diapo');
    $fichier = ecrireCsvImport($this->dossier, [ligneImport(['image' => 'q1.jpg'])]);
    $options = ['fichier' => $fichier, '--serie' => '1', '--images' => $this->dossier, '--auteur' => 'Agent Data'];

    $this->artisan('trajectoire:import', $options)->assertSuccessful();
    $this->artisan('trajectoire:import', $options)->assertSuccessful();

    $question = Question::sole();
    expect($question->images()->count())->toBe(1)
        ->and($question->imageActive->origine)->toBe(OrigineImage::Originale)
        ->and($question->imageActive->auteur)->toBe('Agent Data');

    // Nouvelle image (version améliorée) : v2 active, l'originale reste.
    file_put_contents($this->dossier.'/q1.jpg', 'diapo-amelioree');
    $this->artisan('trajectoire:import', $options)->assertSuccessful();

    $question->refresh();
    expect($question->images()->count())->toBe(2)
        ->and($question->imageActive->version)->toBe(2)
        ->and($question->imageActive->origine)->toBe(OrigineImage::Amelioree);
});

it('signale une image introuvable sans bloquer l\'import', function () {
    $fichier = ecrireCsvImport($this->dossier, [ligneImport(['image' => 'absente.jpg'])]);

    $this->artisan('trajectoire:import', ['fichier' => $fichier, '--serie' => '1', '--images' => $this->dossier])
        ->expectsOutputToContain('absente.jpg')
        ->assertSuccessful();

    expect(Question::sole()->images()->count())->toBe(0);
});

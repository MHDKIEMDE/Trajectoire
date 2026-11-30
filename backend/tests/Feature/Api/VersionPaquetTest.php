<?php

use App\Enums\OrigineImage;
use App\Enums\StatutQuestion;
use App\Models\CategoriePermis;
use App\Models\Question;
use App\Models\QuestionImage;
use App\Models\Serie;
use App\Services\WorkflowQuestion;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

function versionDe(Serie $serie): int
{
    return (int) $serie->fresh()->version_paquet;
}

beforeEach(function () {
    $this->serie = Serie::factory()->publiee()->create();
    $this->workflow = app(WorkflowQuestion::class);
});

it('démarre à la version 1', function () {
    expect(versionDe($this->serie))->toBe(1);
});

it('ne bouge pas pour les brouillons et questions vérifiées', function () {
    $question = Question::factory()->for($this->serie)->create();
    $question->update(['enonce' => 'Autre énoncé :']);
    $this->workflow->marquerVerifiee($question);
    $question->delete();

    expect(versionDe($this->serie))->toBe(1);
});

it('incrémente à la publication, à la modification et à la dépublication', function () {
    $question = Question::factory()->for($this->serie)->statut(StatutQuestion::Verifie)->create();

    $this->workflow->publier($question);
    expect(versionDe($this->serie))->toBe(2);

    $question->update(['explication' => 'Nouvelle explication.']);
    expect(versionDe($this->serie))->toBe(3);

    $question->update(['explication' => 'Nouvelle explication.']); // aucune modification réelle
    expect(versionDe($this->serie))->toBe(3);

    $this->workflow->repasserEnBrouillon($question);
    expect(versionDe($this->serie))->toBe(4);
});

it('incrémente à la suppression et à la restauration d\'une question publiée', function () {
    $question = Question::factory()->for($this->serie)->statut(StatutQuestion::Publie)->create();
    $depart = versionDe($this->serie);

    $question->delete();
    expect(versionDe($this->serie))->toBe($depart + 1);

    $question->restore();
    expect(versionDe($this->serie))->toBe($depart + 2);
});

it('incrémente les deux séries quand une question publiée change de série', function () {
    $autre = Serie::factory()->publiee()->create();
    $question = Question::factory()->for($this->serie)->statut(StatutQuestion::Publie)->create();
    $depart = versionDe($this->serie);

    $question->update(['serie_id' => $autre->id]);

    expect(versionDe($this->serie))->toBe($depart + 1)
        ->and(versionDe($autre))->toBe(2);
});

it('incrémente quand l\'image courante d\'une question publiée change', function () {
    Storage::fake(QuestionImage::DISQUE);
    $fichier = tempnam(sys_get_temp_dir(), 'img');
    file_put_contents($fichier, 'image');

    $question = Question::factory()->for($this->serie)->statut(StatutQuestion::Publie)->create();
    $depart = versionDe($this->serie);

    $v1 = $question->ajouterImage($fichier, OrigineImage::Originale);
    expect(versionDe($this->serie))->toBe($depart + 1);

    $question->ajouterImage($fichier, OrigineImage::Amelioree);
    expect(versionDe($this->serie))->toBe($depart + 2);

    $question->activerImage($v1);
    expect(versionDe($this->serie))->toBe($depart + 3);

    unlink($fichier);
});

it('n\'incrémente pas pour une image de question en brouillon', function () {
    $question = Question::factory()->for($this->serie)->create();
    QuestionImage::factory()->for($question)->create();

    expect(versionDe($this->serie))->toBe(1);
});

it('incrémente quand les catégories, le panneau ou le thème d\'une question publiée changent', function () {
    $question = Question::factory()->avecPanneau()->for($this->serie)->statut(StatutQuestion::Publie)->create();
    $categorie = CategoriePermis::factory()->create();
    $depart = versionDe($this->serie);

    $question->categoriesPermis()->sync([$categorie->id]);
    expect(versionDe($this->serie))->toBe($depart + 1);

    $question->categoriesPermis()->sync([]);
    expect(versionDe($this->serie))->toBe($depart + 2);

    $question->panneau->update(['nom' => 'Nouveau nom']);
    expect(versionDe($this->serie))->toBe($depart + 3);

    $question->theme->update(['nom' => 'Signalisation verticale']);
    expect(versionDe($this->serie))->toBe($depart + 4);
});

it('incrémente quand le titre ou un chrono de la série change, pas pour le statut', function () {
    $this->serie->update(['chrono_examen' => 30]);
    expect(versionDe($this->serie))->toBe(2);

    $this->serie->refresh()->update(['titre' => 'Série renommée']);
    expect(versionDe($this->serie))->toBe(3);
});

it('ne change jamais l\'identifiant d\'une question mise à jour', function () {
    $question = Question::factory()->for($this->serie)->statut(StatutQuestion::Publie)->create();
    $avant = [$question->id, $question->reference];

    $question->update(['enonce' => 'Nouvel énoncé :', 'corrige' => ['A']]);

    expect([$question->fresh()->id, $question->fresh()->reference])->toBe($avant);
});

it('incrémente seulement les séries déplacées par le glisser-déposer', function () {
    $b = Serie::factory()->publiee()->create(['ordre' => 2]);
    $c = Serie::factory()->publiee()->create(['ordre' => 3]);
    $this->serie->update(['ordre' => 1]);
    $avant = versionDe($this->serie);

    Serie::reordonner([$this->serie->id, $c->id, $b->id]);

    expect(versionDe($this->serie))->toBe($avant)
        ->and(versionDe($b))->toBe(2)
        ->and(versionDe($c))->toBe(2);
});

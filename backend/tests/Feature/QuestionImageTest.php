<?php

use App\Enums\OrigineImage;
use App\Exceptions\ImageOriginaleProtegeeException;
use App\Models\Question;
use App\Models\QuestionImage;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake(QuestionImage::DISQUE);
    $this->dossier = sys_get_temp_dir().'/trajectoire-img-'.uniqid();
    mkdir($this->dossier);
    file_put_contents($this->dossier.'/diapo.jpg', 'diapo-originale');
    file_put_contents($this->dossier.'/amelioree.png', 'diapo-amelioree');
    file_put_contents($this->dossier.'/photo.jpg', 'photo-ouaga');
});

afterEach(function () {
    array_map('unlink', glob($this->dossier.'/*') ?: []);
    rmdir($this->dossier);
});

it('ajoute une première version originale active', function () {
    $question = Question::factory()->create();

    $image = $question->ajouterImage($this->dossier.'/diapo.jpg', OrigineImage::Originale, 'MKD Studio');

    expect($image->version)->toBe(1)
        ->and($image->est_active)->toBeTrue()
        ->and($image->chemin)->toBe('img-000001-v1.jpg')
        ->and($image->auteur)->toBe('MKD Studio')
        ->and(Storage::disk(QuestionImage::DISQUE)->get('img-000001-v1.jpg'))->toBe('diapo-originale');
});

it('désactive l\'ancienne version et garde tout l\'historique', function () {
    $question = Question::factory()->create();

    $v1 = $question->ajouterImage($this->dossier.'/diapo.jpg', OrigineImage::Originale);
    $v2 = $question->ajouterImage($this->dossier.'/amelioree.png', OrigineImage::Amelioree);
    $v3 = $question->ajouterImage($this->dossier.'/photo.jpg', OrigineImage::PhotoBurkina);

    expect($question->images()->count())->toBe(3)
        ->and($question->images()->where('est_active', true)->count())->toBe(1)
        ->and($question->imageActive->id)->toBe($v3->id)
        ->and($v1->fresh()->est_active)->toBeFalse()
        ->and($v2->fresh()->chemin)->toBe('img-000001-v2.png')
        ->and($v3->version)->toBe(3);

    Storage::disk(QuestionImage::DISQUE)->assertExists(['img-000001-v1.jpg', 'img-000001-v2.png', 'img-000001-v3.jpg']);
});

it('ne change ni la référence ni l\'identifiant de la question', function () {
    $question = Question::factory()->create();
    $avant = [$question->id, $question->reference];

    $question->ajouterImage($this->dossier.'/diapo.jpg', OrigineImage::Originale);
    $question->ajouterImage($this->dossier.'/photo.jpg', OrigineImage::PhotoBurkina);

    expect([$question->fresh()->id, $question->fresh()->reference])->toBe($avant);
});

it('permet de revenir à une version précédente', function () {
    $question = Question::factory()->create();
    $v1 = $question->ajouterImage($this->dossier.'/diapo.jpg', OrigineImage::Originale);
    $question->ajouterImage($this->dossier.'/amelioree.png', OrigineImage::Amelioree);

    $question->activerImage($v1);

    expect($question->imageActive->id)->toBe($v1->id)
        ->and($question->images()->where('est_active', true)->count())->toBe(1);
});

it('interdit de supprimer l\'image originale', function () {
    $question = Question::factory()->create();
    $v1 = $question->ajouterImage($this->dossier.'/diapo.jpg', OrigineImage::Originale);

    $v1->delete();
})->throws(ImageOriginaleProtegeeException::class);

it('interdit deux images actives pour une même question', function () {
    $question = Question::factory()->create();
    QuestionImage::factory()->for($question)->create(['version' => 1, 'est_active' => true]);

    QuestionImage::factory()->for($question)->create(['version' => 2, 'est_active' => true]);
})->throws(UniqueConstraintViolationException::class);

it('refuse un fichier inexistant', function () {
    Question::factory()->create()->ajouterImage($this->dossier.'/absent.jpg', OrigineImage::Originale);
})->throws(InvalidArgumentException::class);

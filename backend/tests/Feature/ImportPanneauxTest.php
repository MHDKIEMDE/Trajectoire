<?php

use App\Models\Panneau;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake('public');
    $this->dossier = sys_get_temp_dir().'/panneaux-'.uniqid();
    mkdir($this->dossier.'/images', 0777, true);
    file_put_contents($this->dossier.'/images/A15b.png', 'png-a15b');
    file_put_contents($this->dossier.'/images/B14.png', 'png-b14');
});

function csvPanneaux(string $dossier, array $lignes): string
{
    $chemin = $dossier.'/panneaux.csv';
    $flux = fopen($chemin, 'w');
    fputcsv($flux, ['code', 'nom', 'signification', 'image'], escape: '');
    foreach ($lignes as $ligne) {
        fputcsv($flux, $ligne, escape: '');
    }
    fclose($flux);

    return $chemin;
}

it('crée les panneaux et copie leurs images', function () {
    $csv = csvPanneaux($this->dossier, [
        ['A15b', "Passage d'animaux sauvages", "Passage d'animaux sauvages.", 'A15b.png'],
        ['B14', 'Limitation de vitesse', 'Interdiction de dépasser la vitesse indiquée.', 'B14.png'],
    ]);

    $this->artisan('trajectoire:import-panneaux', ['fichier' => $csv, '--images' => $this->dossier.'/images'])
        ->assertSuccessful();

    expect(Panneau::count())->toBe(2);
    $panneau = Panneau::where('code', 'A15b')->first();
    expect($panneau->image)->toBe('panneaux/A15b.png');
    Storage::disk('public')->assertExists('panneaux/A15b.png');
});

it('garde le nom réécrit d\'un panneau existant mais lui ajoute son image', function () {
    Panneau::create(['code' => 'a15b', 'nom' => 'Animaux sauvages', 'signification' => 'Texte pour les candidats.']);
    $csv = csvPanneaux($this->dossier, [
        ['A15b', "Passage d'animaux sauvages", "Passage d'animaux sauvages.", 'A15b.png'],
    ]);

    $this->artisan('trajectoire:import-panneaux', ['fichier' => $csv, '--images' => $this->dossier.'/images'])
        ->assertSuccessful();

    $panneau = Panneau::sole();
    expect($panneau->nom)->toBe('Animaux sauvages')
        ->and($panneau->signification)->toBe('Texte pour les candidats.')
        ->and($panneau->image)->toBe('panneaux/A15b.png');
});

it('remplace le nom et la signification avec --ecraser', function () {
    Panneau::create(['code' => 'B14', 'nom' => 'Ancien', 'signification' => 'Ancienne.']);
    $csv = csvPanneaux($this->dossier, [
        ['B14', 'Limitation de vitesse', 'Interdiction de dépasser la vitesse indiquée.', ''],
    ]);

    $this->artisan('trajectoire:import-panneaux', ['fichier' => $csv, '--ecraser' => true])->assertSuccessful();

    expect(Panneau::sole()->nom)->toBe('Limitation de vitesse');
});

it('est idempotent', function () {
    $csv = csvPanneaux($this->dossier, [
        ['B14', 'Limitation de vitesse', 'Interdiction de dépasser la vitesse indiquée.', 'B14.png'],
    ]);
    $options = ['fichier' => $csv, '--images' => $this->dossier.'/images'];

    $this->artisan('trajectoire:import-panneaux', $options)->assertSuccessful();
    $this->artisan('trajectoire:import-panneaux', $options)->assertSuccessful();

    expect(Panneau::count())->toBe(1);
});

it('n\'importe rien si une ligne est invalide', function () {
    $csv = csvPanneaux($this->dossier, [
        ['B14', 'Limitation de vitesse', 'Interdiction.', 'B14.png'],
        ['b14', 'Doublon', 'Doublon.', ''],
        ['C12', '', 'Sens unique.', ''],
        ['A1', 'Virage', 'Virage.', 'absente.png'],
    ]);

    $this->artisan('trajectoire:import-panneaux', ['fichier' => $csv, '--images' => $this->dossier.'/images'])
        ->assertFailed()
        ->expectsOutputToContain('code b14 déjà utilisé ligne 2')
        ->expectsOutputToContain('obligatoires')
        ->expectsOutputToContain('absente du dossier');

    expect(Panneau::count())->toBe(0);
    Storage::disk('public')->assertMissing('panneaux/B14.png');
});

it('garde l\'image existante sans --remplacer-images et la remplace avec', function () {
    Storage::disk('public')->put('panneaux/ancien.png', 'ancien');
    Panneau::create(['code' => 'B14', 'nom' => 'Vitesse', 'signification' => 'Limite.', 'image' => 'panneaux/ancien.png']);
    $csv = csvPanneaux($this->dossier, [['B14', 'Autre', 'Autre.', 'B14.png']]);
    $options = ['fichier' => $csv, '--images' => $this->dossier.'/images'];

    $this->artisan('trajectoire:import-panneaux', $options)->assertSuccessful();
    expect(Panneau::sole()->image)->toBe('panneaux/ancien.png');

    $this->artisan('trajectoire:import-panneaux', [...$options, '--remplacer-images' => true])->assertSuccessful();
    expect(Panneau::sole()->image)->toBe('panneaux/B14.png')
        ->and(Panneau::sole()->nom)->toBe('Vitesse');
    Storage::disk('public')->assertExists(['panneaux/ancien.png', 'panneaux/B14.png']);
});

it('met à jour le fichier quand un dessin du même nom a changé', function () {
    $csv = csvPanneaux($this->dossier, [['B14', 'Vitesse', 'Limite.', 'B14.png']]);
    $options = ['fichier' => $csv, '--images' => $this->dossier.'/images', '--remplacer-images' => true];
    $this->artisan('trajectoire:import-panneaux', $options)->assertSuccessful();

    file_put_contents($this->dossier.'/images/B14.png', 'nouveau-dessin');
    $this->artisan('trajectoire:import-panneaux', $options)->assertSuccessful();

    expect(Storage::disk('public')->get('panneaux/B14.png'))->toBe('nouveau-dessin');
});

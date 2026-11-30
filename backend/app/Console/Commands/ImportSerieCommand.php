<?php

namespace App\Console\Commands;

use App\Imports\SerieImport;
use App\Models\Serie;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;
use Throwable;

class ImportSerieCommand extends Command
{
    protected $signature = 'trajectoire:import
        {fichier : Chemin du fichier .xlsx, .xls, .ods ou .csv (1 ligne = 1 question)}
        {--serie= : Numéro (ordre) de la série dans le parcours ; créée en brouillon si elle n\'existe pas}
        {--images= : Dossier contenant les images citées dans la colonne « image »}
        {--auteur= : Auteur enregistré dans l\'historique des images}';

    protected $description = 'Importe ou met à jour une série de questions depuis un tableur (questions en brouillon).';

    private const EXTENSIONS = ['xlsx', 'xls', 'ods', 'csv'];

    public function handle(): int
    {
        $fichier = (string) $this->argument('fichier');
        $chemin = realpath($fichier);

        if ($chemin === false || ! is_file($chemin)) {
            $this->error("Fichier introuvable : {$fichier}");

            return self::FAILURE;
        }

        if (! in_array(strtolower(pathinfo($chemin, PATHINFO_EXTENSION)), self::EXTENSIONS, true)) {
            $this->error('Format non pris en charge (attendu : '.implode(', ', self::EXTENSIONS).').');

            return self::FAILURE;
        }

        $numeroSerie = $this->option('serie');
        if (! is_string($numeroSerie) || ! ctype_digit($numeroSerie) || (int) $numeroSerie < 1) {
            $this->error('Indique la série avec --serie=N (N = numéro de la série dans le parcours, 1, 2, 3…).');

            return self::FAILURE;
        }

        $dossierImages = $this->option('images');
        if ($dossierImages !== null) {
            $dossierImages = realpath((string) $dossierImages) ?: null;
            if ($dossierImages === null || ! is_dir($dossierImages)) {
                $this->error('Dossier d\'images introuvable : '.$this->option('images'));

                return self::FAILURE;
            }
        }

        $auteur = $this->option('auteur');

        // La série n'est créée que si l'import réussit (même transaction).
        DB::beginTransaction();

        try {
            $serie = Serie::firstOrCreate(
                ['ordre' => (int) $numeroSerie],
                ['titre' => 'Série '.$numeroSerie],
            );

            $import = new SerieImport($serie, $dossierImages, is_string($auteur) ? $auteur : null);
            Excel::import($import, $chemin);
        } catch (Throwable $e) {
            DB::rollBack();
            $this->error('Lecture du fichier impossible : '.$e->getMessage());

            return self::FAILURE;
        }

        foreach ($import->avertissements as $avertissement) {
            $this->warn($avertissement);
        }

        if (! $import->estValide()) {
            DB::rollBack();

            $this->error(count($import->erreurs).' erreur(s) : rien n\'a été importé.');
            foreach ($import->erreurs as $erreur) {
                $this->line('  - '.$erreur);
            }

            return self::FAILURE;
        }

        DB::commit();

        $this->info("Série {$serie->ordre} « {$serie->titre} » : import terminé (questions en brouillon).");
        $this->table(
            ['Créées', 'Mises à jour', 'Inchangées', 'Images ajoutées', 'Total dans la série'],
            [[$import->creees, $import->misesAJour, $import->inchangees, $import->imagesAjoutees, $serie->questions()->count()]],
        );

        return self::SUCCESS;
    }
}

<?php

namespace App\Console\Commands;

use App\Models\Panneau;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Import de la table de référence des panneaux (code, nom, signification, image).
 *
 * Source : contenu/panneaux/panneaux.csv, extrait de « TOUS LES PANNEAUX ».
 * Un panneau déjà présent garde son nom et sa signification (souvent réécrits
 * pour les candidats lors de l'import d'une série) sauf avec --ecraser ;
 * son image n'est ajoutée que s'il n'en a pas, sauf avec --remplacer-images
 * (l'ancien fichier reste sur le disque).
 */
class ImportPanneauxCommand extends Command
{
    protected $signature = 'trajectoire:import-panneaux
        {fichier : Fichier .csv (colonnes : code, nom, signification, image)}
        {--images= : Dossier contenant les images citées dans la colonne « image »}
        {--ecraser : Remplace aussi le nom et la signification des panneaux existants}
        {--remplacer-images : Remplace aussi l\'image des panneaux existants}';

    protected $description = 'Importe ou complète la table de référence des panneaux.';

    public const COLONNES = ['code', 'nom', 'signification', 'image'];

    public const DISQUE = 'public';

    public const DOSSIER = 'panneaux';

    public function handle(): int
    {
        $chemin = realpath((string) $this->argument('fichier'));
        if ($chemin === false || ! is_file($chemin)) {
            $this->error('Fichier introuvable : '.$this->argument('fichier'));

            return self::FAILURE;
        }

        $dossierImages = null;
        if ($this->option('images') !== null) {
            $dossierImages = realpath((string) $this->option('images')) ?: null;
            if ($dossierImages === null || ! is_dir($dossierImages)) {
                $this->error('Dossier d\'images introuvable : '.$this->option('images'));

                return self::FAILURE;
            }
        }

        [$lignes, $erreurs] = $this->lire($chemin, $dossierImages);
        if ($erreurs !== []) {
            $this->error(count($erreurs).' erreur(s) : rien n\'a été importé.');
            foreach ($erreurs as $erreur) {
                $this->line('  - '.$erreur);
            }

            return self::FAILURE;
        }

        $ecraser = (bool) $this->option('ecraser');
        $remplacerImages = (bool) $this->option('remplacer-images');
        $disque = Storage::disk(self::DISQUE);
        $compteurs = ['crees' => 0, 'maj' => 0, 'inchanges' => 0, 'images' => 0];
        $fichiersCrees = [];

        DB::beginTransaction();
        try {
            $existants = Panneau::all()->keyBy(fn (Panneau $p) => strtolower($p->code));

            foreach ($lignes as $ligne) {
                $panneau = $existants->get(strtolower($ligne['code'])) ?? new Panneau(['code' => $ligne['code']]);
                $nouveau = ! $panneau->exists;

                if ($nouveau || $ecraser) {
                    $panneau->nom = $ligne['nom'];
                    $panneau->signification = $ligne['signification'];
                }

                if ($ligne['image'] !== null && $dossierImages !== null && ($remplacerImages || blank($panneau->image))) {
                    $cible = self::DOSSIER.'/'.$ligne['image'];
                    $contenu = (string) file_get_contents($dossierImages.DIRECTORY_SEPARATOR.$ligne['image']);
                    $existe = $disque->exists($cible);

                    if (! $existe || $disque->get($cible) !== $contenu) {
                        $disque->put($cible, $contenu);
                        if (! $existe) {
                            $fichiersCrees[] = $cible;
                        }
                    }
                    if ($panneau->image !== $cible) {
                        $panneau->image = $cible;
                        $compteurs['images']++;
                    }
                }

                if ($nouveau) {
                    $compteurs['crees']++;
                } elseif ($panneau->isDirty()) {
                    $compteurs['maj']++;
                } else {
                    $compteurs['inchanges']++;
                }
                $panneau->save();
            }

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            $disque->delete($fichiersCrees);
            $this->error('Import interrompu : '.$e->getMessage());

            return self::FAILURE;
        }

        $this->info('Panneaux importés.');
        $this->table(
            ['Créés', 'Mis à jour', 'Inchangés', 'Images ajoutées', 'Total'],
            [[$compteurs['crees'], $compteurs['maj'], $compteurs['inchanges'], $compteurs['images'], Panneau::count()]],
        );

        return self::SUCCESS;
    }

    /**
     * @return array{0: list<array{code: string, nom: string, signification: string, image: string|null}>, 1: list<string>}
     */
    private function lire(string $chemin, ?string $dossierImages): array
    {
        $flux = fopen($chemin, 'r');
        if ($flux === false) {
            return [[], ['lecture du fichier impossible']];
        }

        $entete = fgetcsv($flux, escape: '');
        $entete = array_map(fn ($c) => strtolower(trim((string) preg_replace('/^\xEF\xBB\xBF/', '', (string) $c))), $entete ?: []);
        $manquantes = array_diff(['code', 'nom', 'signification'], $entete);
        if ($manquantes !== []) {
            fclose($flux);

            return [[], ['colonnes manquantes : '.implode(', ', $manquantes)]];
        }

        $lignes = [];
        $erreurs = [];
        $codes = [];
        $numero = 1;
        while (($valeurs = fgetcsv($flux, escape: '')) !== false) {
            $numero++;
            if ($valeurs === [null] || $valeurs === ['']) {
                continue;
            }
            $brut = array_combine($entete, array_pad(array_slice($valeurs, 0, count($entete)), count($entete), ''));
            $champ = fn (string $c): ?string => ($v = trim((string) ($brut[$c] ?? ''))) === '' ? null : $v;

            $code = $champ('code');
            $nom = $champ('nom');
            $signification = $champ('signification');
            $image = $champ('image');

            if ($code === null || $nom === null || $signification === null) {
                $erreurs[] = "Ligne {$numero} : code, nom et signification sont obligatoires.";

                continue;
            }
            if (mb_strlen($code) > 20 || mb_strlen($nom) > 255) {
                $erreurs[] = "Ligne {$numero} : code (20 caractères max.) ou nom (255 max.) trop long.";
            }
            $cle = strtolower($code);
            if (isset($codes[$cle])) {
                $erreurs[] = "Ligne {$numero} : code {$code} déjà utilisé ligne {$codes[$cle]}.";
            }
            $codes[$cle] ??= $numero;

            if ($image !== null) {
                if (basename($image) !== $image) {
                    $erreurs[] = "Ligne {$numero} : nom d'image « {$image} » invalide.";
                } elseif ($dossierImages !== null && ! is_file($dossierImages.DIRECTORY_SEPARATOR.$image)) {
                    $erreurs[] = "Ligne {$numero} : image « {$image} » absente du dossier.";
                }
            }

            $lignes[] = compact('code', 'nom', 'signification', 'image');
        }
        fclose($flux);

        return [$lignes, $erreurs];
    }
}

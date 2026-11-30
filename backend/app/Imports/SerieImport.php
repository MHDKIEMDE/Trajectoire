<?php

namespace App\Imports;

use App\Enums\OrigineImage;
use App\Enums\StatutQuestion;
use App\Exceptions\QuestionIncoherenteException;
use App\Models\CategoriePermis;
use App\Models\Panneau;
use App\Models\Question;
use App\Models\QuestionImage;
use App\Models\Serie;
use App\Models\Theme;
use App\Support\CoherenceQuestion;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Throwable;

/**
 * Import d'une série depuis un tableur (1 ligne = 1 question, §9.2).
 *
 * Fonctionnement en deux temps :
 *  1. toutes les lignes sont validées ; les erreurs sont collectées (« Ligne 4 : … ») ;
 *  2. s'il n'y a aucune erreur, tout est écrit dans une seule transaction (sinon rien n'est écrit).
 *
 * Idempotent : une ligne dont la `reference` existe déjà met à jour la question.
 */
class SerieImport implements ToCollection, WithHeadingRow
{
    public const COLONNES = [
        'reference', 'ordre', 'source', 'enonce',
        'reponse_a', 'reponse_b', 'reponse_c', 'reponse_d',
        'corrige', 'explication', 'explication_simple',
        'panneau_code', 'panneau_nom', 'panneau_signification', 'indice',
        'theme', 'categories', 'image',
    ];

    public const COLONNES_OBLIGATOIRES = [
        'ordre', 'enonce', 'reponse_a', 'reponse_b', 'corrige', 'explication', 'theme',
    ];

    private const ORDRE_MAX = 9999;

    /** Décalage temporaire des ordres pour permettre les permutations sans violer l'unicité. */
    private const DECALAGE_ORDRE = 30000;

    /** @var list<string> */
    public array $erreurs = [];

    /** @var list<string> */
    public array $avertissements = [];

    public int $creees = 0;

    public int $misesAJour = 0;

    public int $inchangees = 0;

    public int $imagesAjoutees = 0;

    /** @var array<string, int> nom normalisé → id */
    private array $themes = [];

    /** @var array<string, int> code en majuscules → id */
    private array $categories = [];

    /** @var array<string, Panneau> code en minuscules → panneau existant */
    private array $panneaux = [];

    public function __construct(
        private readonly Serie $serie,
        private readonly ?string $dossierImages = null,
        private readonly ?string $auteur = null,
    ) {}

    public function headingRow(): int
    {
        return 1;
    }

    /**
     * @param  Collection<int, Collection<string, mixed>>  $rows
     */
    public function collection(Collection $rows): void
    {
        $this->chargerReferentiels();

        $lignes = [];
        $colonnesVerifiees = false;

        foreach ($rows as $index => $row) {
            $numero = $index + 2; // ligne 1 = en-têtes
            $valeurs = $row->toArray();

            if (! $colonnesVerifiees) {
                $manquantes = array_diff(self::COLONNES_OBLIGATOIRES, array_keys($valeurs));
                if ($manquantes !== []) {
                    $this->erreurs[] = 'En-têtes : colonne(s) obligatoire(s) absente(s) : '.implode(', ', $manquantes).'.';

                    return;
                }
                $colonnesVerifiees = true;
            }

            if ($this->ligneVide($valeurs)) {
                continue;
            }

            $donnees = $this->validerLigne($numero, $valeurs);
            if ($donnees !== null) {
                $lignes[$numero] = $donnees;
            }
        }

        if ($lignes === [] && $this->erreurs === []) {
            $this->erreurs[] = 'Le fichier ne contient aucune question.';
        }

        $this->verifierDoublons($lignes);

        if ($this->erreurs !== []) {
            return;
        }

        $this->ecrire($lignes);
    }

    public function estValide(): bool
    {
        return $this->erreurs === [];
    }

    private function chargerReferentiels(): void
    {
        foreach (Theme::all() as $theme) {
            $this->themes[$this->normaliser($theme->nom)] = $theme->id;
        }
        foreach (CategoriePermis::all() as $categorie) {
            $this->categories[strtoupper($categorie->code)] = $categorie->id;
        }
        foreach (Panneau::all() as $panneau) {
            $this->panneaux[strtolower($panneau->code)] = $panneau;
        }
    }

    /**
     * @param  array<string, mixed>  $valeurs
     * @return array<string, mixed>|null Données normalisées, ou null si la ligne est invalide.
     */
    private function validerLigne(int $numero, array $valeurs): ?array
    {
        $erreurs = [];
        $texte = fn (string $cle): ?string => $this->texte($valeurs[$cle] ?? null);

        $reference = $texte('reference');
        if ($reference !== null) {
            $reference = strtoupper($reference);
            if (! preg_match('/^Q-\d{6}$/', $reference)) {
                $erreurs[] = "référence « {$reference} » invalide (format attendu : Q-000123)";
            }
        }

        $ordreBrut = $texte('ordre');
        $ordre = null;
        if ($ordreBrut === null) {
            $erreurs[] = 'ordre manquant';
        } elseif (! preg_match('/^\d+(\.0+)?$/', $ordreBrut) || (int) $ordreBrut < 1 || (int) $ordreBrut > self::ORDRE_MAX) {
            $erreurs[] = "ordre « {$ordreBrut} » invalide (nombre entier de 1 à ".self::ORDRE_MAX.')';
        } else {
            $ordre = (int) $ordreBrut;
        }

        foreach (['enonce' => 'énoncé', 'explication' => 'explication'] as $cle => $libelle) {
            if ($texte($cle) === null) {
                $erreurs[] = "{$libelle} manquant(e)";
            }
        }

        $source = $texte('source');
        if ($source !== null && mb_strlen($source) > 255) {
            $erreurs[] = 'source trop longue (255 caractères maximum)';
        }

        // Réponses : on garde les lettres remplies ; un trou (C vide, D rempli) est signalé par CoherenceQuestion.
        $reponses = [];
        foreach (['A', 'B', 'C', 'D'] as $lettre) {
            $valeur = $texte('reponse_'.strtolower($lettre));
            if ($valeur !== null) {
                $reponses[$lettre] = $valeur;
            }
        }

        $corrigeBrut = $texte('corrige') ?? '';
        $corrige = CoherenceQuestion::lireCorrige($corrigeBrut);
        $lettresInconnues = array_diff($corrige, ['A', 'B', 'C', 'D']);
        if ($lettresInconnues !== []) {
            $erreurs[] = "corrigé « {$corrigeBrut} » invalide (lettres A à D uniquement)";
        } else {
            foreach (CoherenceQuestion::erreurs($reponses, $corrige) as $message) {
                $erreurs[] = lcfirst($message);
            }
        }

        $themeNom = $texte('theme');
        $themeId = null;
        if ($themeNom === null) {
            $erreurs[] = 'thème manquant';
        } elseif (! isset($this->themes[$this->normaliser($themeNom)])) {
            $erreurs[] = "thème « {$themeNom} » inconnu";
        } else {
            $themeId = $this->themes[$this->normaliser($themeNom)];
        }

        $categorieIds = [];
        $categoriesBrut = $texte('categories');
        if ($categoriesBrut !== null) {
            foreach (preg_split('/[\s,;\/-]+/', strtoupper($categoriesBrut), -1, PREG_SPLIT_NO_EMPTY) ?: [] as $code) {
                if (! isset($this->categories[$code])) {
                    $erreurs[] = "catégorie de permis « {$code} » inconnue";
                } else {
                    $categorieIds[] = $this->categories[$code];
                }
            }
        }

        $panneau = null;
        $panneauCode = $texte('panneau_code');
        $indice = $texte('indice');
        if ($panneauCode !== null) {
            if ($indice !== null) {
                $erreurs[] = 'panneau et indice remplis tous les deux (l\'indice sert quand il n\'y a pas de panneau)';
            }
            $panneau = [
                'code' => $panneauCode,
                'nom' => $texte('panneau_nom'),
                'signification' => $texte('panneau_signification'),
            ];
            $cle = strtolower($panneauCode);
            if (! isset($this->panneaux[$cle])) {
                if ($panneau['nom'] === null || $panneau['signification'] === null) {
                    $erreurs[] = "panneau « {$panneauCode} » inconnu : panneau_nom et panneau_signification sont obligatoires pour le créer";
                } else {
                    // Défini par cette ligne : les lignes suivantes peuvent le citer par son seul code.
                    $this->panneaux[$cle] = new Panneau($panneau);
                }
            }
        } elseif ($texte('panneau_nom') !== null || $texte('panneau_signification') !== null) {
            $erreurs[] = 'panneau_nom ou panneau_signification rempli sans panneau_code';
        }

        $image = $texte('image');
        $cheminImage = null;
        if ($image !== null) {
            if ($this->dossierImages === null) {
                $this->avertissements[] = "Ligne {$numero} : image « {$image} » ignorée (option --images non fournie).";
            } else {
                $candidat = rtrim($this->dossierImages, '/').'/'.basename($image);
                if (is_file($candidat)) {
                    $cheminImage = $candidat;
                } else {
                    $this->avertissements[] = "Ligne {$numero} : image « {$image} » introuvable dans {$this->dossierImages}, non rattachée.";
                }
            }
        }

        if ($erreurs !== []) {
            foreach ($erreurs as $message) {
                $this->erreurs[] = "Ligne {$numero} : {$message}.";
            }

            return null;
        }

        return [
            'reference' => $reference,
            'question' => [
                'ordre' => $ordre,
                'source' => $source,
                'enonce' => $texte('enonce'),
                'reponses' => $reponses,
                'corrige' => $corrige,
                'explication' => $texte('explication'),
                'explication_simple' => $texte('explication_simple'),
                'theme_id' => $themeId,
                'indice' => $indice,
            ],
            'panneau' => $panneau,
            'categories' => array_values(array_unique($categorieIds)),
            'image' => $cheminImage,
        ];
    }

    /**
     * Contrôles entre lignes et contre la base.
     *
     * Une ligne sans référence reprend la question déjà présente au même ordre dans la série
     * (ré-import du fichier d'extraction = mise à jour) ; sinon elle crée une nouvelle question.
     *
     * @param  array<int, array<string, mixed>>  $lignes
     */
    private function verifierDoublons(array &$lignes): void
    {
        $references = [];
        $ordres = [];
        foreach ($lignes as $numero => $ligne) {
            if ($ligne['reference'] !== null) {
                if (isset($references[$ligne['reference']])) {
                    $this->erreurs[] = "Ligne {$numero} : référence {$ligne['reference']} déjà utilisée ligne {$references[$ligne['reference']]}.";
                }
                $references[$ligne['reference']] ??= $numero;
            }
            $ordre = $ligne['question']['ordre'];
            if (isset($ordres[$ordre])) {
                $this->erreurs[] = "Ligne {$numero} : ordre {$ordre} déjà utilisé ligne {$ordres[$ordre]}.";
            }
            $ordres[$ordre] ??= $numero;
        }

        $occupants = Question::withTrashed()
            ->where('serie_id', $this->serie->id)
            ->whereIn('ordre', array_keys($ordres))
            ->get(['reference', 'ordre']);

        foreach ($occupants as $occupant) {
            if (isset($references[$occupant->reference])) {
                continue; // la question est dans le fichier : son ordre sera mis à jour
            }

            $numero = $ordres[$occupant->ordre];
            if ($lignes[$numero]['reference'] === null) {
                $lignes[$numero]['reference'] = $occupant->reference;
                $references[$occupant->reference] = $numero;

                continue;
            }

            $this->erreurs[] = "Ligne {$numero} : l'ordre {$occupant->ordre} est déjà pris dans la série par la question {$occupant->reference} (absente du fichier).";
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $lignes
     */
    private function ecrire(array $lignes): void
    {
        /** @var list<string> $fichiersCrees */
        $fichiersCrees = [];
        $numero = 0;

        try {
            DB::transaction(function () use ($lignes, &$fichiersCrees, &$numero): void {
                $references = array_filter(array_column($lignes, 'reference'));

                // Libère les ordres des questions du fichier déjà présentes dans la série (permutations possibles).
                Question::withTrashed()
                    ->where('serie_id', $this->serie->id)
                    ->whereIn('reference', $references)
                    ->increment('ordre', self::DECALAGE_ORDRE);

                foreach ($lignes as $numero => $ligne) {
                    $question = $ligne['reference'] !== null
                        ? Question::withTrashed()->firstWhere('reference', $ligne['reference'])
                        : null;
                    $nouvelle = $question === null;
                    $question ??= new Question(['reference' => $ligne['reference']]);

                    if ($question->trashed()) {
                        $question->deleted_at = null;
                    }

                    $question->fill([
                        ...$ligne['question'],
                        'serie_id' => $this->serie->id,
                        'panneau_id' => $this->enregistrerPanneau($ligne['panneau']),
                    ]);

                    // On compare en tenant compte du décalage temporaire d'ordre.
                    $modifiee = $nouvelle || $this->contenuModifie($question);

                    if ($modifiee) {
                        $question->statut = StatutQuestion::Brouillon;
                    }
                    $question->save();

                    $categoriesModifiees = $question->categoriesPermis()->sync($ligne['categories']);
                    $modifiee = $modifiee || array_filter($categoriesModifiees) !== [];

                    if ($ligne['image'] !== null && $this->imageDifferente($question, $ligne['image'])) {
                        $origine = $question->images()->exists() ? OrigineImage::Amelioree : OrigineImage::Originale;
                        $image = $question->ajouterImage($ligne['image'], $origine, $this->auteur);
                        $fichiersCrees[] = $image->chemin;
                        $this->imagesAjoutees++;
                        $modifiee = true;
                    }

                    match (true) {
                        $nouvelle => $this->creees++,
                        $modifiee => $this->misesAJour++,
                        default => $this->inchangees++,
                    };
                }
            });
        } catch (Throwable $e) {
            Storage::disk(QuestionImage::DISQUE)->delete($fichiersCrees);
            $this->creees = $this->misesAJour = $this->inchangees = $this->imagesAjoutees = 0;

            $message = $e instanceof QuestionIncoherenteException
                ? implode(' ', $e->erreurs)
                : $e->getMessage();
            $this->erreurs[] = "Ligne {$numero} : écriture impossible, rien n'a été importé ({$message}).";
        }
    }

    private function contenuModifie(Question $question): bool
    {
        $sales = array_keys($question->getDirty());
        $sales = array_diff($sales, ['deleted_at']);

        if (in_array('ordre', $sales, true)
            && (int) $question->getOriginal('ordre') - self::DECALAGE_ORDRE === $question->ordre) {
            $sales = array_diff($sales, ['ordre']);
        }

        return $sales !== [] || $question->isDirty('deleted_at');
    }

    /**
     * @param  array{code: string, nom: ?string, signification: ?string}|null  $donnees
     */
    private function enregistrerPanneau(?array $donnees): ?int
    {
        if ($donnees === null) {
            return null;
        }

        $cle = strtolower($donnees['code']);
        $panneau = $this->panneaux[$cle] ?? new Panneau(['code' => $donnees['code']]);
        $panneau->fill(array_filter([
            'nom' => $donnees['nom'],
            'signification' => $donnees['signification'],
        ], fn (?string $valeur): bool => $valeur !== null));
        $panneau->save();
        $this->panneaux[$cle] = $panneau;

        return $panneau->id;
    }

    private function imageDifferente(Question $question, string $fichier): bool
    {
        $active = $question->imageActive()->first();
        if ($active === null) {
            return true;
        }

        $disque = Storage::disk(QuestionImage::DISQUE);
        if (! $disque->exists($active->chemin)) {
            return true;
        }

        return sha1((string) $disque->get($active->chemin)) !== sha1_file($fichier);
    }

    private function texte(mixed $valeur): ?string
    {
        if ($valeur === null) {
            return null;
        }

        if (is_float($valeur) && floor($valeur) === $valeur) {
            $valeur = (int) $valeur;
        }

        $valeur = trim((string) $valeur);

        return $valeur === '' ? null : $valeur;
    }

    /**
     * @param  array<string, mixed>  $valeurs
     */
    private function ligneVide(array $valeurs): bool
    {
        foreach ($valeurs as $valeur) {
            if ($this->texte($valeur) !== null) {
                return false;
            }
        }

        return true;
    }

    private function normaliser(string $texte): string
    {
        return Str::lower(Str::ascii(trim($texte)));
    }
}

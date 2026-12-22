<?php

namespace App\Models;

use App\Enums\OrigineImage;
use App\Enums\StatutQuestion;
use App\Exceptions\QuestionIncoherenteException;
use App\Services\VersionPaquet;
use App\Support\CoherenceQuestion;
use Database\Factories\QuestionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use Throwable;

/**
 * Fiche d'une question (§9.4).
 *
 * @property int $id
 * @property string $reference Identifiant stable « Q-000123 ».
 * @property int $serie_id
 * @property int $ordre
 * @property string|null $source
 * @property string $enonce
 * @property array<string, string> $reponses {"A": "...", "B": "..."}
 * @property list<string>|null $corrige ["A", "D"] (null tant que non renseigné)
 * @property string $explication
 * @property string|null $explication_simple
 * @property int $theme_id
 * @property int|null $panneau_id
 * @property string|null $indice
 * @property array{x: float|int, y: float|int, l: float|int, h: float|int}|null $zone
 * @property StatutQuestion $statut
 * @property bool $mini_test Choisie pour le mini-test public (MiniTestService).
 * @property-read Serie $serie
 * @property-read Theme $theme
 * @property-read Panneau|null $panneau
 * @property-read QuestionImage|null $imageActive
 */
#[Fillable([
    'reference', 'serie_id', 'ordre', 'source', 'enonce', 'reponses', 'corrige',
    'explication', 'explication_simple', 'theme_id', 'panneau_id', 'indice', 'zone', 'statut',
])]
class Question extends Model
{
    /** @use HasFactory<QuestionFactory> */
    use HasFactory, SoftDeletes;

    public const PREFIXE_REFERENCE = 'Q-';

    /** @var array<string, mixed> */
    protected $attributes = [
        'statut' => 'brouillon',
        'mini_test' => false,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'ordre' => 'integer',
            'reponses' => 'array',
            'corrige' => 'array',
            'zone' => 'array',
            'statut' => StatutQuestion::class,
            'mini_test' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Question $question): void {
            if (blank($question->reference)) {
                $question->reference = self::prochaineReference();
            }
        });

        // Garde-fou : aucune question incohérente n'entre en base, quelle que soit la source.
        static::saving(function (Question $question): void {
            // Une question dépubliée quitte le mini-test public.
            if ($question->mini_test && $question->statut !== StatutQuestion::Publie) {
                $question->mini_test = false;
            }

            if ($question->corrige !== null) {
                $corrige = array_map('strval', $question->corrige);
                sort($corrige);
                $question->corrige = $corrige;
            }

            $erreurs = [
                ...CoherenceQuestion::erreurs($question->reponses, $question->corrige),
                ...CoherenceQuestion::erreursZone($question->zone),
            ];

            if (blank($question->explication)) {
                $erreurs[] = "L'explication est obligatoire.";
            }

            if ($erreurs !== []) {
                throw new QuestionIncoherenteException($erreurs, $question->reference);
            }
        });
    }

    /**
     * Référence suivante : Q-000001, Q-000002… (y compris questions supprimées, pour ne jamais réutiliser).
     */
    public static function prochaineReference(): string
    {
        $max = static::withTrashed()
            ->where('reference', 'like', self::PREFIXE_REFERENCE.'%')
            ->max('reference');

        $numero = $max ? ((int) substr((string) $max, strlen(self::PREFIXE_REFERENCE))) + 1 : 1;

        return self::PREFIXE_REFERENCE.str_pad((string) $numero, 6, '0', STR_PAD_LEFT);
    }

    public function estJusteAvec(string ...$lettres): bool
    {
        $lettres = array_values(array_unique($lettres));
        sort($lettres);

        return $lettres === $this->corrige;
    }

    /**
     * @return BelongsTo<Serie, $this>
     */
    public function serie(): BelongsTo
    {
        return $this->belongsTo(Serie::class);
    }

    /**
     * @return BelongsTo<Theme, $this>
     */
    public function theme(): BelongsTo
    {
        return $this->belongsTo(Theme::class);
    }

    /**
     * @return BelongsTo<Panneau, $this>
     */
    public function panneau(): BelongsTo
    {
        return $this->belongsTo(Panneau::class);
    }

    /**
     * @return BelongsToMany<CategoriePermis, $this, CategoriePermisQuestion>
     */
    public function categoriesPermis(): BelongsToMany
    {
        return $this->belongsToMany(CategoriePermis::class, 'categorie_permis_question')
            ->using(CategoriePermisQuestion::class);
    }

    /**
     * Historique complet des images (trier par version au besoin).
     *
     * @return HasMany<QuestionImage, $this>
     */
    public function images(): HasMany
    {
        return $this->hasMany(QuestionImage::class);
    }

    /**
     * @return HasOne<QuestionImage, $this>
     */
    public function imageActive(): HasOne
    {
        return $this->hasOne(QuestionImage::class)->where('est_active', true);
    }

    /**
     * Ajoute une nouvelle version d'image (§9.5) : le fichier est copié sur le disque « questions »
     * (img-000123-v2.jpg), devient l'image active, et les versions précédentes restent dans l'historique.
     */
    public function ajouterImage(string $fichierSource, OrigineImage $origine, ?string $auteur = null): QuestionImage
    {
        if (! is_file($fichierSource) || ! is_readable($fichierSource)) {
            throw new InvalidArgumentException("Fichier image introuvable : {$fichierSource}");
        }

        $disque = Storage::disk(QuestionImage::DISQUE);
        $extension = strtolower(pathinfo($fichierSource, PATHINFO_EXTENSION)) ?: 'jpg';

        return DB::transaction(function () use ($fichierSource, $origine, $auteur, $disque, $extension): QuestionImage {
            // Verrou sur la question pour éviter deux versions identiques en parallèle.
            static::withTrashed()->whereKey($this->getKey())->lockForUpdate()->first();

            $version = (int) $this->images()->max('version') + 1;
            $numero = substr($this->reference, strlen(self::PREFIXE_REFERENCE));
            $chemin = "img-{$numero}-v{$version}.{$extension}";

            $flux = fopen($fichierSource, 'rb');
            if ($flux === false || ! $disque->put($chemin, $flux)) {
                throw new InvalidArgumentException("Impossible de copier l'image {$fichierSource}.");
            }

            try {
                $this->images()->where('est_active', true)->update(['est_active' => false]);

                $image = $this->images()->create([
                    'version' => $version,
                    'chemin' => $chemin,
                    'origine' => $origine,
                    'auteur' => $auteur,
                    'est_active' => true,
                ]);
            } catch (Throwable $e) {
                $disque->delete($chemin);

                throw $e;
            }

            $this->unsetRelation('imageActive');
            $this->unsetRelation('images');

            return $image;
        });
    }

    /**
     * Revient à une version précédente sans rien supprimer.
     */
    public function activerImage(QuestionImage $image): void
    {
        if ($image->question_id !== $this->id) {
            throw new InvalidArgumentException("Cette image n'appartient pas à la question {$this->reference}.");
        }

        DB::transaction(function () use ($image): void {
            $this->images()->where('est_active', true)->update(['est_active' => false]);
            // Requête directe : l'instance en mémoire peut être périmée (est_active déjà à true).
            QuestionImage::whereKey($image->getKey())->update(['est_active' => true]);

            // Requêtes directes = pas d'événement : on incrémente le paquet ici (S2-1).
            VersionPaquet::siQuestionPubliee($this->id);
        });

        $image->est_active = true;
        $image->syncOriginalAttribute('est_active');

        $this->unsetRelation('imageActive');
    }
}

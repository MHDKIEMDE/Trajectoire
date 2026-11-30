<?php

namespace App\Models;

use App\Enums\StatutSerie;
use App\Services\VersionPaquet;
use Database\Factories\SerieFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

/**
 * Série de questions (§3, §8.1). Le nombre de questions est calculé :
 * Serie::withCount('questions') → $serie->questions_count.
 *
 * @property int $id
 * @property string $titre
 * @property int $ordre
 * @property int|null $chrono_apprendre Secondes ; null = réglage global.
 * @property int|null $chrono_examen Secondes ; null = réglage global.
 * @property StatutSerie $statut
 * @property int $version_paquet Version du paquet hors ligne (S2-1), voir VersionPaquet.
 * @property int|null $questions_count
 */
#[Fillable(['titre', 'ordre', 'chrono_apprendre', 'chrono_examen', 'statut'])]
class Serie extends Model
{
    /** @use HasFactory<SerieFactory> */
    use HasFactory;

    protected $table = 'series';

    /** @var array<string, mixed> */
    protected $attributes = [
        'statut' => 'brouillon',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'ordre' => 'integer',
            'chrono_apprendre' => 'integer',
            'chrono_examen' => 'integer',
            'statut' => StatutSerie::class,
            'version_paquet' => 'integer',
        ];
    }

    /**
     * @return HasMany<Question, $this>
     */
    public function questions(): HasMany
    {
        return $this->hasMany(Question::class);
    }

    public function nombreQuestions(): int
    {
        return $this->questions_count ?? $this->questions()->count();
    }

    /**
     * Prochaine position libre en fin de parcours.
     */
    public static function prochainOrdre(): int
    {
        return ((int) static::max('ordre')) + 1;
    }

    /**
     * Réordonne les séries (glisser-déposer, S1-6) en respectant la contrainte unique sur « ordre ».
     *
     * Une mise à jour directe (1, 2, 3…) échoue dès que deux séries échangent leur place, car
     * PostgreSQL et SQLite vérifient l'unicité ligne par ligne. On passe donc, dans une transaction,
     * par des valeurs temporaires négatives (-ordre - 1, toutes distinctes) avant d'écrire l'ordre final.
     *
     * - Si toutes les séries sont fournies : renumérotation 1, 2, 3…
     * - Sinon (liste filtrée) : les séries fournies se partagent leurs positions actuelles,
     *   les autres ne bougent pas.
     *
     * @param  array<int|string>  $ids  Identifiants dans le nouvel ordre.
     */
    public static function reordonner(array $ids): void
    {
        DB::transaction(function () use ($ids): void {
            $ids = array_values(array_unique(array_map('intval', $ids)));

            $actuels = static::query()->whereKey($ids)->lockForUpdate()->pluck('ordre', 'id');
            $ids = array_values(array_filter($ids, fn (int $id): bool => $actuels->has($id)));

            if ($ids === []) {
                return;
            }

            $positions = count($ids) === static::query()->count()
                ? range(1, count($ids))
                : $actuels->values()->map(fn ($ordre): int => (int) $ordre)->sort()->values()->all();

            static::query()->whereKey($ids)->update(['ordre' => DB::raw('-ordre - 1')]);

            $deplacees = [];

            foreach ($ids as $index => $id) {
                static::query()->whereKey($id)->update(['ordre' => $positions[$index]]);

                if ((int) $actuels[$id] !== $positions[$index]) {
                    $deplacees[] = $id;
                }
            }

            // Le champ « ordre » figure dans le paquet : les séries déplacées changent de version.
            if ($deplacees !== []) {
                VersionPaquet::incrementer(...$deplacees);
            }
        });
    }
}

<?php

namespace App\Models;

use Database\Factories\OffreFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Offre d'abonnement public (§12.2) : « Pass 7 jours », « Pass 30 jours », « Pass Examen ».
 *
 * @property int $id
 * @property string $code
 * @property string $nom
 * @property string|null $accroche
 * @property int $prix_fcfa
 * @property int $duree_jours
 * @property bool $mise_en_avant
 * @property bool $active
 * @property int $ordre
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['code', 'nom', 'accroche', 'prix_fcfa', 'duree_jours', 'mise_en_avant', 'active', 'ordre'])]
class Offre extends Model
{
    /** @use HasFactory<OffreFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'prix_fcfa' => 'integer',
            'duree_jours' => 'integer',
            'mise_en_avant' => 'boolean',
            'active' => 'boolean',
            'ordre' => 'integer',
        ];
    }

    /**
     * Prix par jour arrondi à l'entier (repère affiché : « moins de 60 FCFA par jour »).
     */
    public function prixParJour(): int
    {
        return (int) round($this->prix_fcfa / max(1, $this->duree_jours));
    }

    /**
     * @param  Builder<Offre>  $query
     */
    public function scopeProposees(Builder $query): void
    {
        $query->where('active', true)->orderBy('ordre')->orderBy('id');
    }

    /**
     * @return HasMany<Paiement, $this>
     */
    public function paiements(): HasMany
    {
        return $this->hasMany(Paiement::class);
    }
}

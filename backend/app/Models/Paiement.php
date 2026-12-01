<?php

namespace App\Models;

use App\Enums\PilotePaiement;
use App\Enums\StatutPaiement;
use Database\Factories\PaiementFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * Paiement d'une offre par un candidat (S3). Nom, montant et durée sont copiés de l'offre
 * au moment de l'achat. Seul AbonnementService change le statut.
 *
 * @property int $id
 * @property string $reference PAY-XXXXXXXXXX
 * @property int $candidat_id
 * @property int|null $offre_id
 * @property string $offre_nom
 * @property int $montant_fcfa
 * @property int $duree_jours
 * @property PilotePaiement $pilote
 * @property StatutPaiement $statut
 * @property string|null $reference_externe
 * @property Carbon|null $confirme_le
 * @property Carbon|null $abonne_jusqu_au_apres
 * @property int|null $admin_id
 * @property string|null $note
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Candidat $candidat
 * @property-read Offre|null $offre
 * @property-read User|null $admin
 */
#[Fillable([
    'reference', 'candidat_id', 'offre_id', 'offre_nom', 'montant_fcfa', 'duree_jours', 'pilote', 'statut',
    'reference_externe', 'confirme_le', 'abonne_jusqu_au_apres', 'admin_id', 'note',
])]
class Paiement extends Model
{
    /** @use HasFactory<PaiementFactory> */
    use HasFactory;

    public const PREFIXE = 'PAY-';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'montant_fcfa' => 'integer',
            'duree_jours' => 'integer',
            'pilote' => PilotePaiement::class,
            'statut' => StatutPaiement::class,
            'confirme_le' => 'datetime',
            'abonne_jusqu_au_apres' => 'datetime',
        ];
    }

    /** Référence lisible et non devinable (ULID tronqué, majuscules). */
    public static function nouvelleReference(): string
    {
        return self::PREFIXE.strtoupper(substr((string) Str::ulid(), -10));
    }

    public function getRouteKeyName(): string
    {
        return 'reference';
    }

    /**
     * @return BelongsTo<Candidat, $this>
     */
    public function candidat(): BelongsTo
    {
        return $this->belongsTo(Candidat::class);
    }

    /**
     * @return BelongsTo<Offre, $this>
     */
    public function offre(): BelongsTo
    {
        return $this->belongsTo(Offre::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function admin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'admin_id');
    }
}

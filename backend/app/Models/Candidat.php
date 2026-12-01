<?php

namespace App\Models;

use Database\Factories\CandidatFactory;
use Illuminate\Auth\Authenticatable;
use Illuminate\Contracts\Auth\Authenticatable as AuthenticatableContract;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\HasApiTokens;
use RuntimeException;

/**
 * Candidat identifié par un simple code (S2-2) : pas de compte, pas de mot de passe.
 * Ce n'est PAS un User (le back-office reste réservé aux admins) ; il s'authentifie
 * uniquement par jeton Sanctum.
 *
 * @property int $id
 * @property string $code TRJ-XXXX-XX
 * @property string|null $parrain_code
 * @property Carbon|null $derniere_activite_le
 * @property Carbon|null $abonne_jusqu_au Fin de l'abonnement ; null = jamais abonné
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Candidat|null $parrain
 */
#[Fillable(['code', 'parrain_code', 'derniere_activite_le'])]
class Candidat extends Model implements AuthenticatableContract
{
    /** @use HasFactory<CandidatFactory> */
    use Authenticatable, HasApiTokens, HasFactory;

    public const PREFIXE = 'TRJ';

    /** Sans caractères ambigus : ni 0/O, ni 1/I/L. */
    public const ALPHABET = '23456789ABCDEFGHJKMNPQRSTUVWXYZ';

    /** Format complet : TRJ-XXXX-XX. */
    public const FORMAT = '/^TRJ-[23456789ABCDEFGHJKMNPQRSTUVWXYZ]{4}-[23456789ABCDEFGHJKMNPQRSTUVWXYZ]{2}$/';

    /**
     * Nombre maximal de jetons actifs par code (téléphones simultanés) : au-delà, les plus
     * anciens sont révoqués à chaque restauration (voir docs/api.md).
     */
    public const MAX_JETONS = 3;

    /** Pas de mot de passe ni de « remember me » : authentification par jeton uniquement. */
    public function getRememberTokenName(): string
    {
        return '';
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'derniere_activite_le' => 'datetime',
            'abonne_jusqu_au' => 'datetime',
        ];
    }

    /**
     * Abonnement en cours (§12.2) : la date de fin n'est pas encore passée.
     * Volontairement hors de #[Fillable] : seule la passerelle de paiement le renseigne.
     */
    public function estAbonne(): bool
    {
        return $this->abonne_jusqu_au !== null && $this->abonne_jusqu_au->isFuture();
    }

    /**
     * Génère un code inédit (31^6 ≈ 887 millions de combinaisons).
     */
    public static function genererCode(): string
    {
        for ($essai = 0; $essai < 10; $essai++) {
            $code = self::PREFIXE.'-'.self::aleatoire(4).'-'.self::aleatoire(2);

            if (! static::query()->where('code', $code)->exists()) {
                return $code;
            }
        }

        throw new RuntimeException('Impossible de générer un code candidat unique.');
    }

    /**
     * Normalise une saisie : majuscules, espaces retirés, tirets remis (« trj 7k4m2p » → « TRJ-7K4M-2P »).
     * Renvoie null si la saisie ne peut pas être un code.
     */
    public static function normaliserCode(mixed $saisie): ?string
    {
        if (! is_string($saisie)) {
            return null;
        }

        $brut = (string) preg_replace('/[^A-Z0-9]/', '', strtoupper($saisie));

        if (strlen($brut) !== 9 || ! str_starts_with($brut, self::PREFIXE)) {
            return null;
        }

        $code = self::PREFIXE.'-'.substr($brut, 3, 4).'-'.substr($brut, 7, 2);

        return preg_match(self::FORMAT, $code) === 1 ? $code : null;
    }

    private static function aleatoire(int $longueur): string
    {
        $resultat = '';
        $max = strlen(self::ALPHABET) - 1;

        for ($i = 0; $i < $longueur; $i++) {
            $resultat .= self::ALPHABET[random_int(0, $max)];
        }

        return $resultat;
    }

    /**
     * Nouveau jeton Sanctum ; ne garde que les MAX_JETONS plus récents.
     */
    public function emettreJeton(string $appareil = 'app'): string
    {
        $jeton = $this->createToken($appareil, ['candidat'])->plainTextToken;

        $aGarder = $this->tokens()->latest('id')->limit(self::MAX_JETONS)->pluck('id');
        $this->tokens()->whereNotIn('id', $aGarder)->delete();

        return $jeton;
    }

    /**
     * @return BelongsTo<Candidat, $this>
     */
    public function parrain(): BelongsTo
    {
        return $this->belongsTo(Candidat::class, 'parrain_code', 'code');
    }

    /**
     * @return HasMany<Paiement, $this>
     */
    public function paiements(): HasMany
    {
        return $this->hasMany(Paiement::class);
    }

    /**
     * @return HasMany<Resultat, $this>
     */
    public function resultats(): HasMany
    {
        return $this->hasMany(Resultat::class);
    }
}

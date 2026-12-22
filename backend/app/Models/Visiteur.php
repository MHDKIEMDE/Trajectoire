<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Utilisateur du mini-test, sans code candidat : un numéro et un identifiant aléatoire du téléphone.
 *
 * @property int $id
 * @property string $uuid
 * @property-read string $numero « MT-000042 »
 */
#[Fillable(['uuid'])]
class Visiteur extends Model
{
    public const PREFIXE_NUMERO = 'MT-';

    public function getNumeroAttribute(): string
    {
        return self::PREFIXE_NUMERO.str_pad((string) $this->id, 6, '0', STR_PAD_LEFT);
    }

    /**
     * @return HasMany<EssaiMiniTest, $this>
     */
    public function essais(): HasMany
    {
        return $this->hasMany(EssaiMiniTest::class);
    }
}

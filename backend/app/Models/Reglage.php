<?php

namespace App\Models;

use App\Enums\TypeReglage;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * Ligne de la table `reglages` (§8.2). Ne pas lire/écrire directement :
 * passer par App\Services\Reglages (typage, validation, cache).
 *
 * @property int $id
 * @property string $cle
 * @property TypeReglage $type
 * @property string $valeur Valeur sérialisée en texte.
 */
#[Fillable(['cle', 'type', 'valeur'])]
class Reglage extends Model
{
    protected $table = 'reglages';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => TypeReglage::class,
        ];
    }
}

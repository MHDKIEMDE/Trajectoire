<?php

namespace App\Models;

use Database\Factories\PanneauFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Panneau de signalisation (ex. A15b « Passage d'animaux sauvages »).
 *
 * @property int $id
 * @property string $code
 * @property string $nom
 * @property string $signification
 * @property string|null $image
 */
#[Fillable(['code', 'nom', 'signification', 'image'])]
class Panneau extends Model
{
    /** @use HasFactory<PanneauFactory> */
    use HasFactory;

    protected $table = 'panneaux';

    /**
     * @return HasMany<Question, $this>
     */
    public function questions(): HasMany
    {
        return $this->hasMany(Question::class);
    }
}

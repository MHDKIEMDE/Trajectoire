<?php

namespace App\Models;

use Database\Factories\CategoriePermisFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * Catégorie de permis (§9.7). Liste officielle au Burkina à vérifier.
 *
 * @property int $id
 * @property string $code
 * @property string $libelle
 */
#[Fillable(['code', 'libelle'])]
class CategoriePermis extends Model
{
    /** @use HasFactory<CategoriePermisFactory> */
    use HasFactory;

    protected $table = 'categories_permis';

    /**
     * @return BelongsToMany<Question, $this, CategoriePermisQuestion>
     */
    public function questions(): BelongsToMany
    {
        return $this->belongsToMany(Question::class, 'categorie_permis_question')
            ->using(CategoriePermisQuestion::class);
    }
}

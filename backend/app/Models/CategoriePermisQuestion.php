<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\Pivot;

/**
 * Pivot question ↔ catégorie de permis. Modèle dédié pour que attach/detach/sync
 * déclenchent des événements (incrément de la version du paquet, S2-1).
 *
 * @property int $categorie_permis_id
 * @property int $question_id
 */
class CategoriePermisQuestion extends Pivot
{
    protected $table = 'categorie_permis_question';

    public $timestamps = false;
}

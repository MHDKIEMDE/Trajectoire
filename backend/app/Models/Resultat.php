<?php

namespace App\Models;

use App\Enums\ModeResultat;
use Database\Factories\ResultatFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Résultat envoyé par le téléphone (S2-3), éventuellement longtemps après avoir été obtenu hors ligne.
 *
 * @property int $id
 * @property int $candidat_id
 * @property int|null $serie_id Null pour l'examen final.
 * @property ModeResultat $mode
 * @property int $score Score déclaré par le téléphone (ce que le candidat a vu).
 * @property int $total
 * @property string $pourcentage
 * @property int|null $score_serveur Score recalculé avec les corrigés actuels (null si réponses absentes).
 * @property int $duree_secondes
 * @property int $sorties_app
 * @property int|null $duree_sorties_secondes
 * @property list<array{question_id: string, cochees: list<string>, temps_secondes?: int|null}>|null $reponses
 * @property string $client_uuid
 * @property Carbon $fait_le
 * @property Carbon $recu_le
 */
#[Fillable([
    'candidat_id', 'serie_id', 'mode', 'score', 'total', 'pourcentage', 'score_serveur',
    'duree_secondes', 'sorties_app', 'duree_sorties_secondes', 'reponses', 'client_uuid', 'fait_le',
])]
class Resultat extends Model
{
    /** @use HasFactory<ResultatFactory> */
    use HasFactory;

    public const CREATED_AT = 'recu_le';

    public const UPDATED_AT = null;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'mode' => ModeResultat::class,
            'score' => 'integer',
            'total' => 'integer',
            'pourcentage' => 'decimal:2',
            'score_serveur' => 'integer',
            'duree_secondes' => 'integer',
            'sorties_app' => 'integer',
            'duree_sorties_secondes' => 'integer',
            'reponses' => 'array',
            'fait_le' => 'datetime',
            'recu_le' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Candidat, $this>
     */
    public function candidat(): BelongsTo
    {
        return $this->belongsTo(Candidat::class);
    }

    /**
     * @return BelongsTo<Serie, $this>
     */
    public function serie(): BelongsTo
    {
        return $this->belongsTo(Serie::class);
    }
}

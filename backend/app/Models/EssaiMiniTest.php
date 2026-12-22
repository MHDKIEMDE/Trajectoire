<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Essai du mini-test, corrigé par le serveur.
 *
 * @property int $id
 * @property int $visiteur_id
 * @property string $client_uuid
 * @property int $score
 * @property int $total
 * @property bool $reussi
 * @property list<array{question_id: string, cochees: list<string>, juste: bool}> $reponses
 * @property Carbon $recu_le
 * @property-read Visiteur $visiteur
 */
#[Fillable(['visiteur_id', 'client_uuid', 'score', 'total', 'reussi', 'reponses'])]
class EssaiMiniTest extends Model
{
    public const CREATED_AT = 'recu_le';

    public const UPDATED_AT = null;

    protected $table = 'essais_mini_test';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'score' => 'integer',
            'total' => 'integer',
            'reussi' => 'boolean',
            'reponses' => 'array',
            'recu_le' => 'datetime',
        ];
    }

    /**
     * Références des questions ratées.
     *
     * @return list<string>
     */
    public function questionsRatees(): array
    {
        return array_column(array_filter($this->reponses, fn (array $r): bool => ! $r['juste']), 'question_id');
    }

    /**
     * @return BelongsTo<Visiteur, $this>
     */
    public function visiteur(): BelongsTo
    {
        return $this->belongsTo(Visiteur::class);
    }
}

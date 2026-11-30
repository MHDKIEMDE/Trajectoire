<?php

namespace App\Http\Resources\V1;

use App\Models\Candidat;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Code du candidat + jeton Sanctum en clair (affiché une seule fois).
 *
 * @property Candidat $resource
 */
class JetonCandidatResource extends JsonResource
{
    public function __construct(Candidat $candidat, public readonly string $jeton)
    {
        parent::__construct($candidat);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            /** Code à noter par le candidat (seul moyen de restaurer sa progression). */
            'code' => $this->resource->code,
            /** Jeton à envoyer dans « Authorization: Bearer … ». */
            'jeton' => $this->jeton,
            'parrain_code' => $this->resource->parrain_code,
            'cree_le' => $this->resource->created_at?->toIso8601String(),
        ];
    }
}

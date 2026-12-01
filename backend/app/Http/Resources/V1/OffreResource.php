<?php

namespace App\Http\Resources\V1;

use App\Models\Offre;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Une offre d'abonnement (S3-2).
 *
 * @mixin Offre
 */
class OffreResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'code' => $this->code,
            'nom' => $this->nom,
            'accroche' => $this->accroche,
            'prix_fcfa' => $this->prix_fcfa,
            'duree_jours' => $this->duree_jours,
            /** Repère affiché : « moins de 60 FCFA par jour ». */
            'prix_par_jour_fcfa' => $this->prixParJour(),
            /** Offre à mettre en avant (⭐), une seule en principe. */
            'mise_en_avant' => $this->mise_en_avant,
        ];
    }
}

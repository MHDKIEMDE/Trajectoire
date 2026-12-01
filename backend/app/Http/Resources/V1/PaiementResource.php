<?php

namespace App\Http\Resources\V1;

use App\Models\Paiement;
use App\Payment\InstructionsPaiement;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Un paiement vu par le candidat (S3-3).
 *
 * @mixin Paiement
 */
class PaiementResource extends JsonResource
{
    public function __construct(Paiement $resource, private readonly ?InstructionsPaiement $instructions = null)
    {
        parent::__construct($resource);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'reference' => $this->reference,
            'offre' => $this->offre_nom,
            'montant_fcfa' => $this->montant_fcfa,
            'duree_jours' => $this->duree_jours,
            'pilote' => $this->pilote->value,
            /** en_attente / confirme / echoue / annule. */
            'statut' => $this->statut->value,
            'confirme_le' => $this->confirme_le?->toIso8601String(),
            /** Fin de l'abonnement obtenue grâce à ce paiement (« Valable jusqu'au … »). */
            'abonne_jusqu_au' => $this->abonne_jusqu_au_apres?->toIso8601String(),
            /** Présent au lancement : ce que l'app affiche pour payer. */
            'instructions' => $this->when($this->instructions !== null, fn () => $this->instructions?->toArray()),
            'cree_le' => $this->created_at?->toIso8601String(),
        ];
    }
}

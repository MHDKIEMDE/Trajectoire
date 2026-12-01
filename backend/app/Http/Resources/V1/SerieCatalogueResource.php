<?php

namespace App\Http\Resources\V1;

use App\Models\Serie;
use App\Services\AccesContenu;
use App\Services\PaquetService;
use App\Services\ParcoursService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Une série du catalogue (S2-1).
 *
 * @mixin Serie
 */
class SerieCatalogueResource extends JsonResource
{
    /** Attribut non persisté posé par CatalogueController (accès du candidat à cette série). */
    public const ATTRIBUT_ACCES = 'acces_candidat';

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $paquets = app(PaquetService::class);
        $taille = $paquets->taille($this->resource);
        $acces = (string) ($this->getAttribute(self::ATTRIBUT_ACCES) ?? ParcoursService::ACCES_LIBRE);
        $verrouillee = AccesContenu::estVerrouille($acces);

        return [
            'id' => $this->id,
            'titre' => $this->titre,
            'ordre' => $this->ordre,
            /** Nombre de questions publiées (celles du paquet). */
            'nb_questions' => (int) $this->getAttribute('questions_publiees_count'),
            'version_paquet' => $this->version_paquet,
            /** ETag du paquet : le comparer à celui stocké sur le téléphone pour savoir s'il faut retélécharger. */
            'etag' => $paquets->etag($this->resource),
            /** Taille approximative en octets (JSON + images). */
            'taille_octets' => $taille['total'],
            'taille_json_octets' => $taille['json'],
            'taille_images_octets' => $taille['images'],
            'url_paquet' => route('api.v1.series.paquet', $this->id),
            /** libre (paiement désactivé) / gratuite / abonnement / payante (non abonné). */
            'acces' => $acces,
            /** true : le paquet renverra 403 ; afficher un cadenas. */
            'verrouillee' => $verrouillee,
            'raison_verrou' => $verrouillee ? AccesContenu::RAISON_ABONNEMENT_REQUIS : null,
        ];
    }
}

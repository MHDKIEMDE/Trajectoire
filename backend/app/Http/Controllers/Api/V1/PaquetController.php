<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\StatutSerie;
use App\Http\Controllers\Controller;
use App\Http\Resources\V1\PaquetSerieResource;
use App\Models\Serie;
use App\Services\PaquetService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * @tags Contenu
 */
class PaquetController extends Controller
{
    /**
     * Paquet hors ligne d'une série.
     *
     * Contenu complet de la série pour fonctionner sans réseau : questions PUBLIÉES uniquement,
     * corrigés en clair, panneaux, catégories et URL absolue de l'image courante.
     * Renvoie un en-tête ETag (id + version) ; « If-None-Match » identique → 304 sans corps.
     * 404 si la série n'existe pas ou n'est pas publiée.
     *
     * @param  Serie  $serie  Identifiant numérique de la série.
     */
    public function __invoke(Request $request, Serie $serie, PaquetService $paquets): JsonResponse|Response
    {
        abort_unless($serie->statut === StatutSerie::Publiee, 404);

        $etag = $paquets->etag($serie);

        if ($paquets->nonModifie($request, $etag)) {
            return response('', 304)->setEtag($etag)->setPrivate();
        }

        return (new PaquetSerieResource($paquets->charger($serie)))
            ->response()
            ->setEtag($etag)
            ->setPrivate();
    }
}

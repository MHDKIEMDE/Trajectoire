<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\V1\SerieCatalogueResource;
use App\Services\PaquetService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * @tags Contenu
 */
class CatalogueController extends Controller
{
    /**
     * Catalogue des séries publiées.
     *
     * Séries publiées dans l'ordre du parcours, avec version et taille de leur paquet.
     * Renvoie un en-tête ETag ; renvoyer sa valeur dans « If-None-Match » → 304 sans corps si rien n'a changé.
     */
    public function __invoke(Request $request, PaquetService $paquets): JsonResponse|Response
    {
        $series = $paquets->catalogue();
        $etag = $paquets->etagCatalogue($series);

        if ($paquets->nonModifie($request, $etag)) {
            return response('', 304)->setEtag($etag)->setPrivate();
        }

        return SerieCatalogueResource::collection($series)
            ->response()
            ->setEtag($etag)
            ->setPrivate();
    }
}

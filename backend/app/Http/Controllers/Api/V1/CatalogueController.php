<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\V1\SerieCatalogueResource;
use App\Models\Candidat;
use App\Models\Serie;
use App\Services\AccesContenu;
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
     * Toutes les séries restent visibles ; celles que le candidat ne peut pas télécharger portent
     * `verrouillee: true` et `raison_verrou: "abonnement_requis"` (cadenas dans l'app).
     * Renvoie un en-tête ETag ; renvoyer sa valeur dans « If-None-Match » → 304 sans corps si rien n'a changé.
     */
    public function __invoke(Request $request, PaquetService $paquets, AccesContenu $acces): JsonResponse|Response
    {
        /** @var Candidat $candidat */
        $candidat = $request->user('sanctum');

        $series = $paquets->catalogue();
        $etag = $paquets->etagCatalogue($series, $acces->empreinte($candidat));

        if ($paquets->nonModifie($request, $etag)) {
            return response('', 304)->setEtag($etag)->setPrivate();
        }

        // Accès calculé à la volée, jamais enregistré (la position = rang dans le parcours publié).
        $series->values()->each(fn (Serie $serie, int $position) => $serie->setAttribute(
            SerieCatalogueResource::ATTRIBUT_ACCES,
            $acces->accesSerie($position, $candidat),
        ));

        return SerieCatalogueResource::collection($series)
            ->additional(['meta' => [
                /** false : module paiement désactivé, tout est libre. */
                'paiement_en_vigueur' => $acces->paiementEnVigueur(),
                'series_gratuites' => $acces->seriesGratuites(),
                'abonne' => $candidat->estAbonne(),
                'abonne_jusqu_au' => $candidat->abonne_jusqu_au?->toIso8601String(),
                'examen_final' => [
                    /** libre / abonnement / payante (payante = réservé aux abonnés, verrouillé). */
                    'acces' => $acces->accesExamenFinal($candidat),
                    'verrouille' => AccesContenu::estVerrouille($acces->accesExamenFinal($candidat)),
                ],
            ]])
            ->response()
            ->setEtag($etag)
            ->setPrivate();
    }
}

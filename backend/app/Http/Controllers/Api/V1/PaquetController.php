<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\StatutSerie;
use App\Http\Controllers\Controller;
use App\Http\Resources\V1\PaquetSerieResource;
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
class PaquetController extends Controller
{
    /**
     * Paquet hors ligne d'une série.
     *
     * Contenu complet de la série pour fonctionner sans réseau : questions PUBLIÉES uniquement,
     * corrigés en clair, panneaux, catégories et URL absolue de l'image courante.
     * Renvoie un en-tête ETag (id + version) ; « If-None-Match » identique → 304 sans corps.
     * 404 si la série n'existe pas ou n'est pas publiée.
     * 403 (`raison: "abonnement_requis"`) si la série est payante et le candidat non abonné ;
     * vérifié AVANT l'ETag : un 304 ne doit jamais confirmer un contenu verrouillé.
     *
     * @param  Serie  $serie  Identifiant numérique de la série.
     */
    public function __invoke(Request $request, Serie $serie, PaquetService $paquets, AccesContenu $acces): JsonResponse|Response
    {
        abort_unless($serie->statut === StatutSerie::Publiee, 404);

        /** @var Candidat $candidat */
        $candidat = $request->user('sanctum');
        $niveau = $acces->accesSerie($acces->position($serie), $candidat);

        if (AccesContenu::estVerrouille($niveau)) {
            return new JsonResponse([
                'message' => 'Cette série est réservée aux abonnés.',
                'raison' => AccesContenu::RAISON_ABONNEMENT_REQUIS,
                'acces' => $niveau,
            ], 403);
        }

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

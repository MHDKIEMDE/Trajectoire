<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\DemarrerAbonnementRequest;
use App\Http\Resources\V1\OffreResource;
use App\Http\Resources\V1\PaiementResource;
use App\Models\Candidat;
use App\Models\Offre;
use App\Models\Paiement;
use App\Payment\Passerelles;
use App\Services\AbonnementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * @tags Abonnement
 */
class AbonnementController extends Controller
{
    /**
     * Offres d'abonnement.
     *
     * Offres proposées, dans l'ordre d'affichage, avec le prix par jour. `meta` indique si le
     * paiement est possible (`paiement_en_vigueur`), qu'il n'y a pas de prélèvement automatique,
     * et l'abonnement en cours du candidat.
     */
    public function offres(Request $request, Passerelles $passerelles): AnonymousResourceCollection
    {
        /** @var Candidat $candidat */
        $candidat = $request->user('sanctum');
        $passerelle = $passerelles->active();

        return OffreResource::collection(Offre::query()->proposees()->get())->additional(['meta' => [
            'paiement_en_vigueur' => $passerelle !== null,
            /** simulation / manuel / null (paiement désactivé). */
            'pilote' => $passerelle?->pilote()->value,
            'prelevement_automatique' => false,
            'abonne' => $candidat->estAbonne(),
            'abonne_jusqu_au' => $candidat->abonne_jusqu_au?->toIso8601String(),
        ]]);
    }

    /**
     * Lancer un abonnement.
     *
     * Crée un paiement « en_attente » pour l'offre choisie et renvoie les instructions à afficher.
     * Relancer la même offre réutilise le paiement en attente (même référence).
     * 409 si le paiement est désactivé.
     */
    public function demarrer(DemarrerAbonnementRequest $request, Passerelles $passerelles, AbonnementService $abonnements): JsonResponse
    {
        $passerelle = $passerelles->active();

        if ($passerelle === null) {
            return new JsonResponse([
                'message' => 'Le paiement n\'est pas encore ouvert.',
                'raison' => 'paiement_desactive',
            ], 409);
        }

        /** @var Candidat $candidat */
        $candidat = $request->user('sanctum');
        $offre = Offre::query()->where('code', $request->validated('offre'))->firstOrFail();

        $paiement = $abonnements->demarrer($candidat, $offre, $passerelle);

        return (new PaiementResource($paiement, $passerelle->initier($paiement)))
            ->response()
            ->setStatusCode($paiement->wasRecentlyCreated ? 201 : 200);
    }

    /**
     * État d'un paiement.
     *
     * À interroger après le paiement (ou au retour du réseau) jusqu'à « confirme » ou « echoue ».
     * 404 si la référence n'appartient pas au candidat.
     *
     * @param  string  $reference  Référence du paiement, ex. PAY-01JDX4K2MZ.
     */
    public function show(Request $request, string $reference): PaiementResource
    {
        /** @var Candidat $candidat */
        $candidat = $request->user('sanctum');

        /** @var Paiement $paiement */
        $paiement = $candidat->paiements()->where('reference', $reference)->firstOrFail();

        return new PaiementResource($paiement);
    }
}

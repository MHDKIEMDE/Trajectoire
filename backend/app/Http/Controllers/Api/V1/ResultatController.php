<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\EnvoyerResultatsRequest;
use App\Models\Candidat;
use App\Services\ResultatService;
use Illuminate\Http\JsonResponse;

/**
 * @tags Résultats
 */
class ResultatController extends Controller
{
    /**
     * Envoyer un lot de résultats.
     *
     * Synchronisation des résultats obtenus hors ligne : 1 à 50 résultats par appel.
     * Idempotent via « client_uuid » : renvoyer un lot déjà reçu ne crée aucun doublon.
     * Chaque élément est validé séparément ; la réponse donne le statut de chacun :
     * « cree », « deja_present » (à retirer de la file d'envoi) ou « invalide » (avec « erreurs » ;
     * inutile de le renvoyer tel quel). 422 seulement si l'enveloppe elle-même est invalide.
     */
    public function store(EnvoyerResultatsRequest $request, ResultatService $service): JsonResponse
    {
        /** @var Candidat $candidat */
        $candidat = $request->user('sanctum');

        $statuts = $service->enregistrerLot($candidat, $request->elements());

        $compter = fn (string $statut): int => count(array_filter($statuts, fn (array $s): bool => $s['statut'] === $statut));

        return response()->json([
            'data' => $statuts,
            'resume' => [
                'crees' => $compter(ResultatService::CREE),
                'deja_presents' => $compter(ResultatService::DEJA_PRESENT),
                'invalides' => $compter(ResultatService::INVALIDE),
            ],
        ]);
    }
}

<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\CreerCandidatRequest;
use App\Http\Requests\Api\V1\RestaurerCandidatRequest;
use App\Http\Resources\V1\JetonCandidatResource;
use App\Models\Candidat;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Codes candidats (S2-2) : pas de compte, pas de mot de passe.
 *
 * @tags Candidats
 */
class CandidatController extends Controller
{
    /**
     * Créer un code candidat.
     *
     * Renvoie le code à afficher au candidat et un jeton Sanctum à stocker sur le téléphone.
     * Limité à 10 créations/minute et 100/heure par adresse IP.
     *
     * @unauthenticated
     *
     * @status 201
     */
    public function store(CreerCandidatRequest $request): JsonResponse
    {
        [$candidat, $jeton] = DB::transaction(function () use ($request): array {
            $candidat = Candidat::create([
                'code' => Candidat::genererCode(),
                'parrain_code' => $request->validated('parrain_code'),
                'derniere_activite_le' => now(),
            ]);

            return [$candidat, $candidat->emettreJeton()];
        });

        return (new JetonCandidatResource($candidat, $jeton))->response()->setStatusCode(201);
    }

    /**
     * Restaurer un code (changement de téléphone).
     *
     * Émet un nouveau jeton pour un code existant. Les anciens jetons restent valides
     * (envoi des résultats encore en attente sur l'ancien téléphone), mais seuls les
     * 3 plus récents sont conservés. Code inconnu ou mal formé : 422 générique.
     * Limité à 5 essais/minute et 30/heure par adresse IP (anti-énumération).
     *
     * @unauthenticated
     */
    public function restaurer(RestaurerCandidatRequest $request): JetonCandidatResource
    {
        $code = Candidat::normaliserCode($request->validated('code'));
        $candidat = $code === null ? null : Candidat::query()->where('code', $code)->first();

        if ($candidat === null) {
            // Même réponse pour « mal formé » et « inconnu » : rien à apprendre pour un attaquant.
            throw ValidationException::withMessages(['code' => 'Code inconnu ou invalide.']);
        }

        $jeton = $candidat->emettreJeton();
        $candidat->forceFill(['derniere_activite_le' => now()])->saveQuietly();

        return new JetonCandidatResource($candidat, $jeton);
    }
}

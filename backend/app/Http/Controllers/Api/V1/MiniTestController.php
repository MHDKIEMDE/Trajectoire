<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\EnvoyerMiniTestRequest;
use App\Http\Resources\V1\QuestionPaquetResource;
use App\Models\Question;
use App\Services\EssaiMiniTestService;
use App\Services\MiniTestService;
use App\Services\Reglages;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * @tags Mini-test
 */
class MiniTestController extends Controller
{
    /**
     * Mini-test de découverte.
     *
     * Public (sans code candidat) : 10 questions fixes choisies par l'administrateur, au même format
     * que dans le paquet d'une série, corrigé et explication compris. `ordre` va de 1 à 10.
     * `disponible` vaut false et `questions` est vide tant que les 10 questions ne sont pas prêtes.
     * `message_fin` est à afficher avec le score, même hors ligne.
     * En-tête ETag ; « If-None-Match » identique → 304.
     */
    public function show(Request $request, MiniTestService $miniTest, EssaiMiniTestService $essais, Reglages $reglages): JsonResponse
    {
        $questions = $miniTest->questions()->values()->map(fn (Question $question, int $rang): array => [
            ...(new QuestionPaquetResource($question))->toArray($request),
            'ordre' => $rang + 1,
        ])->all();

        $donnees = [
            'disponible' => $questions !== [],
            'nombre_questions' => MiniTestService::NOMBRE_QUESTIONS,
            'bonnes_reponses_requises' => $essais->bonnesReponsesRequises(),
            'message_fin' => $reglages->messageMiniTest(),
            'questions' => $questions,
        ];

        $reponse = new JsonResponse(['data' => $donnees]);
        $reponse->setEtag(sha1((string) json_encode($donnees)));
        $reponse->headers->set('Cache-Control', 'public, no-cache');
        $reponse->isNotModified($request);

        return $reponse;
    }

    /**
     * Envoyer un essai du mini-test.
     *
     * Public. Le serveur corrige, calcule le score et donne un numéro à l'utilisateur (« MT-000042 »),
     * toujours le même pour un même `visiteur_uuid`. Renvoyer le même `client_uuid` ne crée pas de doublon :
     * 201 au premier envoi, 200 ensuite. 422 si les questions ne sont pas celles du mini-test actuel.
     */
    public function store(EnvoyerMiniTestRequest $request, EssaiMiniTestService $essais, Reglages $reglages): JsonResponse
    {
        /** @var array{visiteur_uuid: string, client_uuid: string, reponses: list<array{question_id: string, cochees: list<string>}>} $donnees */
        $donnees = $request->validated();
        $essai = $essais->enregistrer($donnees['visiteur_uuid'], $donnees['client_uuid'], $donnees['reponses']);

        return new JsonResponse(['data' => [
            'numero' => $essai->visiteur->numero,
            'score' => $essai->score,
            'total' => $essai->total,
            'reussi' => $essai->reussi,
            'message' => $reglages->messageMiniTest(),
        ]], $essai->wasRecentlyCreated ? 201 : 200);
    }
}

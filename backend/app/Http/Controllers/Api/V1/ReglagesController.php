<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\EtatModule;
use App\Http\Controllers\Controller;
use App\Services\ModulesDormants;
use App\Services\Reglages;
use App\Services\SeuilService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Réglages globaux et état des modules dormants pour l'app (S2-4, S2-5).
 */
class ReglagesController extends Controller
{
    /**
     * Réglages de l'app candidat.
     *
     * Public (sans authentification). Forme stable, clés en snake_case :
     *
     * ```json
     * {
     *   "version": "1f0c3a9e5b7d2c4a",
     *   "chronos": { "apprendre": 15, "examen": 20 },
     *   "seuils": { "badge_serie": 83.0, "examen_final": 83.0, "mode_arrondi": "ceil" },
     *   "examen_final": { "nombre_questions": 30, "bonnes_reponses_requises": 25 },
     *   "series_gratuites": 2,
     *   "modules": { "module_auto_ecole": "desactive", "module_salle": "desactive", "paiement": "desactive" }
     * }
     * ```
     *
     * - `version` : empreinte (16 caractères hexadécimaux) du reste du document ; change dès
     *   qu'un réglage ou un module change. Renvoyée aussi en en-tête `ETag` : un client qui
     *   envoie `If-None-Match` reçoit `304 Not Modified` (corps vide) si rien n'a changé.
     * - `chronos` : secondes par question (entiers). Une série peut avoir sa propre exception.
     * - `seuils` : pourcentages (nombres décimaux, toujours avec partie décimale : 83.0) ;
     *   `mode_arrondi` vaut `ceil` (atteindre au moins le %) ou `round` (plus proche).
     * - `examen_final.bonnes_reponses_requises` : calculé côté serveur (SeuilService) avec le seuil et l'arrondi réglés.
     * - `modules.*` : `desactive`, `simulation` ou `active`.
     */
    public function __invoke(Request $request, Reglages $reglages, ModulesDormants $modules, SeuilService $seuils): JsonResponse
    {
        $nombreQuestions = $reglages->examenFinalQuestions();

        $document = [
            'chronos' => [
                'apprendre' => $reglages->chronoApprendre(),
                'examen' => $reglages->chronoExamen(),
            ],
            'seuils' => [
                'badge_serie' => $reglages->seuilBadgeSerie(),
                'examen_final' => $reglages->seuilExamenFinal(),
                'mode_arrondi' => $reglages->modeArrondi(),
            ],
            'examen_final' => [
                'nombre_questions' => $nombreQuestions,
                'bonnes_reponses_requises' => $seuils->bonnesReponsesRequises($nombreQuestions, $reglages->seuilExamenFinal()),
            ],
            'series_gratuites' => $reglages->seriesGratuites(),
            'modules' => array_map(fn (EtatModule $etat): string => $etat->value, $modules->tous()),
        ];

        $version = substr(hash('sha256', (string) json_encode($document, JSON_PRESERVE_ZERO_FRACTION)), 0, 16);

        $reponse = new JsonResponse(['version' => $version] + $document, 200, [], JSON_PRESERVE_ZERO_FRACTION);
        $reponse->setEtag($version);
        // Le client peut garder la réponse mais doit revalider (ETag) avant de la réutiliser.
        $reponse->headers->set('Cache-Control', 'public, no-cache');
        $reponse->isNotModified($request);

        return $reponse;
    }
}

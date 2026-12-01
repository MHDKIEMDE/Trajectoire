<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\PilotePaiement;
use App\Http\Controllers\Controller;
use App\Payment\NotificationInvalideException;
use App\Payment\Passerelles;
use App\Services\AbonnementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * @tags Abonnement
 */
class WebhookPaiementController extends Controller
{
    /**
     * Notification d'un agrégateur.
     *
     * Appelé par l'agrégateur (pas par l'app). Authentifié par signature propre à chaque pilote.
     * Idempotent : une notification rejouée renvoie 200 sans rien prolonger de plus.
     * 401 signature invalide · 404 référence inconnue · 422 montant incohérent.
     *
     * @param  string  $pilote  simulation (un agrégateur réel s'ajoutera ici).
     */
    public function __invoke(Request $request, string $pilote, Passerelles $passerelles, AbonnementService $abonnements): JsonResponse
    {
        $type = PilotePaiement::tryFrom($pilote);
        abort_if($type === null || $type === PilotePaiement::Manuel, 404);

        $passerelle = $passerelles->pour($type);

        try {
            $notification = $passerelle->lireNotification($request);
        } catch (NotificationInvalideException $e) {
            Log::warning('Webhook paiement refusé', ['pilote' => $pilote, 'motif' => $e->getMessage(), 'ip' => $request->ip()]);

            return new JsonResponse(['message' => $e->getMessage()], 401);
        }

        try {
            $paiement = $abonnements->traiterNotification($passerelle, $notification);
        } catch (RuntimeException $e) {
            Log::error('Webhook paiement incohérent', ['pilote' => $pilote, 'reference' => $notification->reference, 'motif' => $e->getMessage()]);

            return new JsonResponse(['message' => $e->getMessage()], 422);
        }

        if ($paiement === null) {
            return new JsonResponse(['message' => 'Référence inconnue.'], 404);
        }

        return new JsonResponse(['reference' => $paiement->reference, 'statut' => $paiement->statut->value]);
    }
}

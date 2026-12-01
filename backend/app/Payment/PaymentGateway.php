<?php

namespace App\Payment;

use App\Enums\PilotePaiement;
use App\Models\Paiement;
use Illuminate\Http\Request;

/**
 * Passerelle de paiement (S3-1). Un agrégateur réel (§12.3) = une nouvelle implémentation.
 */
interface PaymentGateway
{
    public function pilote(): PilotePaiement;

    /**
     * Ce que l'app doit montrer ou faire pour payer (redirection, instructions…).
     */
    public function initier(Paiement $paiement): InstructionsPaiement;

    /**
     * Lit et AUTHENTIFIE une notification (webhook) de l'agrégateur.
     *
     * @throws NotificationInvalideException signature absente ou fausse, contenu illisible
     */
    public function lireNotification(Request $request): NotificationPaiement;
}

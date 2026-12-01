<?php

namespace App\Payment;

use App\Enums\PilotePaiement;
use App\Models\Paiement;
use Illuminate\Http\Request;

/**
 * Encaissement manuel (§12.3, décision PO du 01/12/2026) : le candidat envoie l'argent par
 * mobile money au numéro de l'équipe avec sa référence ; un admin confirme ensuite dans le
 * back-office. Pas de webhook.
 */
class ManuelGateway implements PaymentGateway
{
    public function __construct(private readonly string $numero) {}

    public function pilote(): PilotePaiement
    {
        return PilotePaiement::Manuel;
    }

    public function initier(Paiement $paiement): InstructionsPaiement
    {
        return new InstructionsPaiement(
            InstructionsPaiement::TYPE_MANUEL,
            "Envoie {$paiement->montant_fcfa} FCFA par Orange Money, Moov Money ou Wave au {$this->numero}, "
            ."en indiquant la référence {$paiement->reference}. Ton accès est débloqué dès réception.",
        );
    }

    public function lireNotification(Request $request): NotificationPaiement
    {
        throw new NotificationInvalideException('Le pilote manuel ne reçoit pas de notification : la confirmation se fait dans l\'admin.');
    }
}

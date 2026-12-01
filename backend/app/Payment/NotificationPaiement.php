<?php

namespace App\Payment;

use App\Enums\StatutPaiement;

/**
 * Notification authentifiée d'un agrégateur : « le paiement X est confirmé / a échoué ».
 */
final readonly class NotificationPaiement
{
    public function __construct(
        public string $reference,
        public StatutPaiement $statut,
        public ?string $referenceExterne = null,
        public ?int $montantFcfa = null,
    ) {}
}

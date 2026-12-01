<?php

namespace App\Payment;

use App\Enums\ModuleDormant;
use App\Enums\PilotePaiement;
use App\Services\ModulesDormants;

/**
 * Choix du pilote selon le module « paiement » (§8.2) :
 * désactivé → aucun ; simulation → SimulationGateway ; activé → pilote configuré (paiement.pilote).
 */
class Passerelles
{
    public function __construct(private readonly ModulesDormants $modules) {}

    /** Passerelle pour un NOUVEAU paiement ; null quand le paiement est désactivé. */
    public function active(): ?PaymentGateway
    {
        if ($this->modules->estDesactive(ModuleDormant::Paiement)) {
            return null;
        }

        if ($this->modules->enSimulation(ModuleDormant::Paiement)) {
            return $this->pour(PilotePaiement::Simulation);
        }

        return $this->pour(PilotePaiement::from((string) config('paiement.pilote')));
    }

    /** Passerelle d'un paiement existant (webhooks), quel que soit l'état actuel du module. */
    public function pour(PilotePaiement $pilote): PaymentGateway
    {
        return match ($pilote) {
            PilotePaiement::Simulation => new SimulationGateway((string) config('paiement.simulation.secret')),
            PilotePaiement::Manuel => new ManuelGateway((string) config('paiement.manuel.numero')),
        };
    }
}

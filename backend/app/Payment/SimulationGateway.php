<?php

namespace App\Payment;

use App\Enums\PilotePaiement;
use App\Enums\StatutPaiement;
use App\Models\Paiement;
use Illuminate\Http\Request;

/**
 * Faux agrégateur (module paiement en « simulation ») : aucun argent ne circule.
 *
 * Webhook : POST /api/v1/paiements/webhook/simulation, corps JSON
 * {"reference": "PAY-…", "statut": "confirme"|"echoue", "transaction": "SIM-…", "montant": 2500},
 * en-tête X-Signature = HMAC-SHA256 hexadécimal du corps brut avec paiement.simulation.secret.
 * Même schéma de signature que la plupart des agrégateurs réels.
 */
class SimulationGateway implements PaymentGateway
{
    public const ENTETE_SIGNATURE = 'X-Signature';

    public function __construct(private readonly string $secret) {}

    public function pilote(): PilotePaiement
    {
        return PilotePaiement::Simulation;
    }

    public function initier(Paiement $paiement): InstructionsPaiement
    {
        return new InstructionsPaiement(
            InstructionsPaiement::TYPE_SIMULATION,
            "Paiement fictif de {$paiement->montant_fcfa} FCFA (référence {$paiement->reference}) : aucun argent n'est prélevé.",
        );
    }

    public function signer(string $corps): string
    {
        return hash_hmac('sha256', $corps, $this->secret);
    }

    public function lireNotification(Request $request): NotificationPaiement
    {
        $corps = $request->getContent();
        $signature = (string) $request->header(self::ENTETE_SIGNATURE, '');

        if ($signature === '' || ! hash_equals($this->signer($corps), $signature)) {
            throw new NotificationInvalideException('Signature absente ou invalide.');
        }

        $donnees = json_decode($corps, true);
        $statut = is_array($donnees) ? StatutPaiement::tryFrom((string) ($donnees['statut'] ?? '')) : null;

        if (! is_array($donnees) || ! is_string($donnees['reference'] ?? null)
            || ! in_array($statut, [StatutPaiement::Confirme, StatutPaiement::Echoue], true)) {
            throw new NotificationInvalideException('Notification illisible : « reference » et « statut » (confirme / echoue) sont obligatoires.');
        }

        return new NotificationPaiement(
            reference: $donnees['reference'],
            statut: $statut,
            referenceExterne: is_string($donnees['transaction'] ?? null) ? $donnees['transaction'] : null,
            montantFcfa: is_int($donnees['montant'] ?? null) ? $donnees['montant'] : null,
        );
    }
}

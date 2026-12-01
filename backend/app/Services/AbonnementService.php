<?php

namespace App\Services;

use App\Enums\PilotePaiement;
use App\Enums\StatutPaiement;
use App\Models\Candidat;
use App\Models\Offre;
use App\Models\Paiement;
use App\Models\User;
use App\Payment\NotificationPaiement;
use App\Payment\PaymentGateway;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;

/**
 * Abonnements publics (S3). Seul endroit qui change le statut d'un paiement ou prolonge
 * candidats.abonne_jusqu_au.
 *
 * Règles :
 *  - un paiement confirmé ajoute sa durée à partir de la fin de l'abonnement en cours
 *    (ou de maintenant s'il est expiré) : acheter avant la fin ne fait rien perdre ;
 *  - confirmer est idempotent : un webhook rejoué ne prolonge jamais deux fois ;
 *  - un paiement confirmé ne change plus de statut ; un paiement échoué ou annulé peut encore
 *    être confirmé (argent finalement reçu) ;
 *  - lancer deux fois la même offre réutilise le paiement en attente (pas de doublon).
 */
class AbonnementService
{
    public function demarrer(Candidat $candidat, Offre $offre, PaymentGateway $passerelle): Paiement
    {
        if (! $offre->active) {
            throw new InvalidArgumentException("L'offre « {$offre->code} » n'est plus proposée.");
        }

        $existant = $candidat->paiements()
            ->where('offre_id', $offre->id)
            ->where('pilote', $passerelle->pilote())
            ->where('statut', StatutPaiement::EnAttente)
            ->where('montant_fcfa', $offre->prix_fcfa)
            ->latest('id')
            ->first();

        return $existant ?? $candidat->paiements()->create([
            'reference' => Paiement::nouvelleReference(),
            'offre_id' => $offre->id,
            'offre_nom' => $offre->nom,
            'montant_fcfa' => $offre->prix_fcfa,
            'duree_jours' => $offre->duree_jours,
            'pilote' => $passerelle->pilote(),
            'statut' => StatutPaiement::EnAttente,
        ]);
    }

    public function confirmer(Paiement $paiement, ?string $referenceExterne = null, ?User $admin = null, ?string $note = null): Paiement
    {
        return DB::transaction(function () use ($paiement, $referenceExterne, $admin, $note): Paiement {
            /** @var Paiement $verrouille */
            $verrouille = Paiement::query()->lockForUpdate()->findOrFail($paiement->id);

            if ($verrouille->statut === StatutPaiement::Confirme) {
                return $verrouille; // déjà traité : on ne prolonge pas deux fois
            }

            /** @var Candidat $candidat */
            $candidat = Candidat::query()->lockForUpdate()->findOrFail($verrouille->candidat_id);

            $depart = $candidat->estAbonne() ? $candidat->abonne_jusqu_au : Carbon::now();
            $fin = $depart?->copy()->addDays($verrouille->duree_jours);

            $candidat->forceFill(['abonne_jusqu_au' => $fin])->save();

            $verrouille->forceFill([
                'statut' => StatutPaiement::Confirme,
                'confirme_le' => Carbon::now(),
                'abonne_jusqu_au_apres' => $fin,
                'reference_externe' => $referenceExterne ?? $verrouille->reference_externe,
                'admin_id' => $admin->id ?? $verrouille->admin_id,
                'note' => $note ?? $verrouille->note,
            ])->save();

            return $verrouille;
        });
    }

    /** Échec signalé par l'agrégateur : sans effet sur un paiement déjà final. */
    public function echouer(Paiement $paiement, ?string $referenceExterne = null): Paiement
    {
        return DB::transaction(function () use ($paiement, $referenceExterne): Paiement {
            /** @var Paiement $verrouille */
            $verrouille = Paiement::query()->lockForUpdate()->findOrFail($paiement->id);

            if ($verrouille->statut === StatutPaiement::EnAttente) {
                $verrouille->forceFill([
                    'statut' => StatutPaiement::Echoue,
                    'reference_externe' => $referenceExterne ?? $verrouille->reference_externe,
                ])->save();
            }

            return $verrouille;
        });
    }

    /**
     * Applique une notification authentifiée. Renvoie null si la référence est inconnue pour ce pilote.
     *
     * @throws RuntimeException montant différent de celui attendu (rien n'est appliqué)
     */
    public function traiterNotification(PaymentGateway $passerelle, NotificationPaiement $notification): ?Paiement
    {
        $paiement = Paiement::query()
            ->where('reference', $notification->reference)
            ->where('pilote', $passerelle->pilote())
            ->first();

        if ($paiement === null) {
            return null;
        }

        if ($notification->statut === StatutPaiement::Confirme) {
            if ($notification->montantFcfa !== null && $notification->montantFcfa !== $paiement->montant_fcfa) {
                throw new RuntimeException("Montant reçu ({$notification->montantFcfa} FCFA) différent du montant attendu ({$paiement->montant_fcfa} FCFA) pour {$paiement->reference}.");
            }

            return $this->confirmer($paiement, $notification->referenceExterne);
        }

        return $this->echouer($paiement, $notification->referenceExterne);
    }

    /**
     * Déblocage par un admin à partir du code du candidat (pilote manuel, §12.3) :
     * crée le paiement et le confirme aussitôt.
     */
    public function debloquerManuellement(Candidat $candidat, Offre $offre, User $admin, ?int $montantFcfa = null, ?string $referenceExterne = null, ?string $note = null): Paiement
    {
        $paiement = $candidat->paiements()->create([
            'reference' => Paiement::nouvelleReference(),
            'offre_id' => $offre->id,
            'offre_nom' => $offre->nom,
            'montant_fcfa' => $montantFcfa ?? $offre->prix_fcfa,
            'duree_jours' => $offre->duree_jours,
            'pilote' => PilotePaiement::Manuel,
            'statut' => StatutPaiement::EnAttente,
            'admin_id' => $admin->id,
        ]);

        return $this->confirmer($paiement, $referenceExterne, $admin, $note);
    }
}

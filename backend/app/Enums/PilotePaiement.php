<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * Pilotes de paiement (S3-1). Un agrégateur réel (§12.3) s'ajoutera ici comme nouveau cas.
 */
enum PilotePaiement: string implements HasLabel
{
    /** Faux paiements pour tests et démos (module paiement en « simulation »). */
    case Simulation = 'simulation';

    /** Encaissement mobile money par le PO, déblocage dans l'admin par le code du candidat. */
    case Manuel = 'manuel';

    public function libelle(): string
    {
        return match ($this) {
            self::Simulation => 'Simulation',
            self::Manuel => 'Manuel (mobile money encaissé par l\'équipe)',
        };
    }

    public function getLabel(): string
    {
        return $this->libelle();
    }
}

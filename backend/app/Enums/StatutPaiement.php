<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * Cycle de vie d'un paiement (S3) : en attente → confirmé, ou échoué / annulé.
 * Seul « confirmé » prolonge l'abonnement ; c'est un état final.
 */
enum StatutPaiement: string implements HasColor, HasLabel
{
    case EnAttente = 'en_attente';
    case Confirme = 'confirme';
    case Echoue = 'echoue';
    case Annule = 'annule';

    public function estFinal(): bool
    {
        return $this !== self::EnAttente;
    }

    public function libelle(): string
    {
        return match ($this) {
            self::EnAttente => 'En attente',
            self::Confirme => 'Confirmé',
            self::Echoue => 'Échoué',
            self::Annule => 'Annulé',
        };
    }

    public function getLabel(): string
    {
        return $this->libelle();
    }

    public function getColor(): string
    {
        return match ($this) {
            self::EnAttente => 'warning',
            self::Confirme => 'success',
            self::Echoue => 'danger',
            self::Annule => 'gray',
        };
    }
}

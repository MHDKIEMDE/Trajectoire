<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * Statut d'une série (§8.1) : en préparation, publiée ou retirée.
 */
enum StatutSerie: string implements HasColor, HasLabel
{
    case Brouillon = 'brouillon';
    case Publiee = 'publiee';
    case Retiree = 'retiree';

    public function libelle(): string
    {
        return match ($this) {
            self::Brouillon => 'Brouillon',
            self::Publiee => 'Publiée',
            self::Retiree => 'Retirée',
        };
    }

    public function getLabel(): string
    {
        return $this->libelle();
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Brouillon => 'gray',
            self::Publiee => 'success',
            self::Retiree => 'danger',
        };
    }
}

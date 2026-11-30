<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * Cycle de vie d'une question (§9.4) : brouillon → vérifié → publié.
 */
enum StatutQuestion: string implements HasColor, HasLabel
{
    case Brouillon = 'brouillon';
    case Verifie = 'verifie';
    case Publie = 'publie';

    public function libelle(): string
    {
        return match ($this) {
            self::Brouillon => 'Brouillon',
            self::Verifie => 'Vérifié',
            self::Publie => 'Publié',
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
            self::Verifie => 'warning',
            self::Publie => 'success',
        };
    }
}

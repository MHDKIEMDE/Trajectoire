<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * Origine d'une version d'image (§9.3, §9.5).
 */
enum OrigineImage: string implements HasColor, HasLabel
{
    case Originale = 'originale';
    case Amelioree = 'amelioree';
    case PhotoBurkina = 'photo_burkina';

    public function libelle(): string
    {
        return match ($this) {
            self::Originale => 'Diapo originale',
            self::Amelioree => 'Image améliorée',
            self::PhotoBurkina => 'Photo prise au Burkina',
        };
    }

    public function getLabel(): string
    {
        return $this->libelle();
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Originale => 'gray',
            self::Amelioree => 'info',
            self::PhotoBurkina => 'success',
        };
    }
}

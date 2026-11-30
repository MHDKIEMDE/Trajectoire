<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * État d'un module dormant (§8.2, §12) : désactivé, en simulation (fausse auto-école,
 * faux élèves, faux paiements pour tests et démos) ou activé pour de vrai.
 */
enum EtatModule: string implements HasColor, HasLabel
{
    case Desactive = 'desactive';
    case Simulation = 'simulation';
    case Active = 'active';

    /** Rang croissant : désactivé < simulation < activé. */
    public function rang(): int
    {
        return match ($this) {
            self::Desactive => 0,
            self::Simulation => 1,
            self::Active => 2,
        };
    }

    public function libelle(): string
    {
        return match ($this) {
            self::Desactive => 'Désactivé',
            self::Simulation => 'Simulation',
            self::Active => 'Activé',
        };
    }

    public function getLabel(): string
    {
        return $this->libelle();
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Desactive => 'gray',
            self::Simulation => 'warning',
            self::Active => 'success',
        };
    }
}

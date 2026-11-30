<?php

namespace App\Enums;

/**
 * Type de la valeur d'un réglage (§8.2). La base stocke du texte ; ce type
 * sert à le relire (cast) et à l'écrire (sérialisation) sans perte.
 */
enum TypeReglage: string
{
    case Entier = 'int';
    case Decimal = 'float';
    case Booleen = 'bool';
    case Texte = 'string';
    case Enumeration = 'enum';

    /**
     * Texte stocké en base → valeur PHP typée.
     */
    public function lire(string $brut): int|float|bool|string
    {
        return match ($this) {
            self::Entier => (int) $brut,
            self::Decimal => (float) $brut,
            self::Booleen => filter_var($brut, FILTER_VALIDATE_BOOLEAN),
            self::Texte, self::Enumeration => $brut,
        };
    }

    /**
     * Valeur (déjà validée) → texte stocké en base.
     */
    public function ecrire(mixed $valeur): string
    {
        return match ($this) {
            self::Entier => (string) (int) $valeur,
            // 83 → "83", 83.5 → "83.5" ; arrondi au centième comme SeuilService.
            self::Decimal => (string) round((float) $valeur, 2),
            self::Booleen => filter_var($valeur, FILTER_VALIDATE_BOOLEAN) ? '1' : '0',
            self::Texte, self::Enumeration => (string) $valeur,
        };
    }
}

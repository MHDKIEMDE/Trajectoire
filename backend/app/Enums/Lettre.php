<?php

namespace App\Enums;

/**
 * Lettres de réponse possibles (2 à 4 par question, §9.1).
 */
enum Lettre: string
{
    case A = 'A';
    case B = 'B';
    case C = 'C';
    case D = 'D';

    /**
     * @return list<string>
     */
    public static function valeurs(): array
    {
        return array_map(fn (self $lettre): string => $lettre->value, self::cases());
    }
}

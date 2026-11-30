<?php

namespace App\Enums;

/**
 * Mode dans lequel un résultat a été obtenu sur le téléphone (§4.3, §3.2).
 */
enum ModeResultat: string
{
    /** Mode « Apprendre » d'une série (correction après chaque question). */
    case Apprendre = 'apprendre';

    /** Examen d'une série (correction à la fin). */
    case ExamenSerie = 'examen_serie';

    /** Examen final : 30 questions tirées dans toutes les séries (pas de série). */
    case ExamenFinal = 'examen_final';

    public function exigeSerie(): bool
    {
        return $this !== self::ExamenFinal;
    }
}

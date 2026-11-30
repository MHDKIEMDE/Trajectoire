<?php

namespace App\Services;

use InvalidArgumentException;

/**
 * Seuils de réussite exprimés en pourcentage (cahier des charges v2.1, §3.2 et §16).
 *
 * Calculs en arithmétique entière (seuil converti en centièmes de point,
 * « points de base ») pour éviter toute erreur de flottant :
 * en float, ceil(100 × 0,56) donne 57 (0,56 × 100 = 56,000000000000001) au lieu de 56 ;
 * ici on calcule 100 × 5600 / 10000 exactement. Même piège pour 7 % de 100, 14 % de 50…
 *
 * Mode d'arrondi (point ouvert n° 2 du cahier) :
 *  - ARRONDI_SUPERIEUR (défaut, « ceil ») : il faut atteindre AU MOINS le pourcentage.
 *    83 % de 36 = 29,88 → 30 ; 62 % de 40 = 24,8 → 25.
 *  - ARRONDI_PROCHE (« round », demi vers le haut) : arrondi au plus proche.
 *    62 % de 36 = 22,32 → 22 (soit 61,11 % réels, légèrement SOUS le seuil affiché).
 *
 * Cohérence examen final « 25/30 (83 %) » : 83 % de 30 = 24,9 → 25 dans les deux modes,
 * et 25/30 = 83,33 % ≥ 83 % ; 24/30 = 80 % < 83 %.
 */
class SeuilService
{
    public const ARRONDI_SUPERIEUR = 'ceil';

    public const ARRONDI_PROCHE = 'round';

    /** Seuil de l'examen final (§16) : 25/30. */
    public const SEUIL_EXAMEN_FINAL = 83.0;

    /**
     * Seuils candidats pour le badge « validée » d'un examen de série (§3.2 règle 5,
     * point ouvert n° 1 du §16, tranché à 83 % par le PO) ; 62 % (l'ancien 25/40) ou 83 % (comme
     * l'examen final). Le seuil retenu est un réglage (S2-4) passé en paramètre aux
     * services ; aucune valeur n'est imposée ici.
     */
    public const SEUIL_BADGE_SERIE_ANCIEN_25_SUR_40 = 62.0;

    public const SEUIL_BADGE_SERIE_COMME_FINAL = 83.0;

    private const ECHELLE = 10000; // 100 % = 10 000 points de base

    public function __construct(private readonly string $modeArrondi = self::ARRONDI_SUPERIEUR)
    {
        if (! in_array($modeArrondi, [self::ARRONDI_SUPERIEUR, self::ARRONDI_PROCHE], true)) {
            throw new InvalidArgumentException("Mode d'arrondi inconnu « {$modeArrondi} » : utiliser « ceil » ou « round ».");
        }
    }

    public function modeArrondi(): string
    {
        return $this->modeArrondi;
    }

    /**
     * Le candidat atteint-il le seuil ? (seuil inclus : 25/30 à 83 % → oui)
     * Cohérent par construction avec bonnesReponsesRequises() quel que soit le mode.
     */
    public function estAuDessusDuSeuil(int $bonnes, int $total, float $seuilPourcent): bool
    {
        $requises = $this->bonnesReponsesRequises($total, $seuilPourcent);

        if ($bonnes < 0 || $bonnes > $total) {
            throw new InvalidArgumentException("Nombre de bonnes réponses invalide ({$bonnes}) : il doit être compris entre 0 et {$total}.");
        }

        return $bonnes >= $requises;
    }

    /**
     * Pourcentage obtenu, arrondi à 2 décimales (même formule que CorrectionService::score) :
     * 30/36 → 83,33. Sert à l'affichage (« meilleur score »), jamais à la décision de
     * réussite, qui passe par estAuDessusDuSeuil() en arithmétique entière.
     */
    public function pourcentage(int $bonnes, int $total): float
    {
        if ($total <= 0) {
            throw new InvalidArgumentException("Nombre total de questions invalide ({$total}) : il doit être strictement positif.");
        }

        if ($bonnes < 0 || $bonnes > $total) {
            throw new InvalidArgumentException("Nombre de bonnes réponses invalide ({$bonnes}) : il doit être compris entre 0 et {$total}.");
        }

        return round($bonnes * 100 / $total, 2);
    }

    /**
     * Nombre minimal de bonnes réponses pour atteindre le seuil.
     * Le pourcentage est pris au centième près (83,333 → 83,33).
     */
    public function bonnesReponsesRequises(int $total, float $seuilPourcent): int
    {
        if ($total <= 0) {
            throw new InvalidArgumentException("Nombre total de questions invalide ({$total}) : il doit être strictement positif.");
        }

        if (is_nan($seuilPourcent)) {
            throw new InvalidArgumentException('Seuil invalide (NaN) : il doit être compris entre 0 et 100.');
        }

        if ($seuilPourcent < 0 || $seuilPourcent > 100) {
            throw new InvalidArgumentException("Seuil invalide ({$seuilPourcent} %) : il doit être compris entre 0 et 100.");
        }

        $pointsDeBase = (int) round($seuilPourcent * 100);
        $produit = $total * $pointsDeBase; // = requis exact × ECHELLE

        // Le constructeur garantit que le mode vaut « ceil » ou « round ».
        if ($this->modeArrondi === self::ARRONDI_PROCHE) {
            return intdiv($produit + intdiv(self::ECHELLE, 2), self::ECHELLE);
        }

        return intdiv($produit + self::ECHELLE - 1, self::ECHELLE);
    }
}

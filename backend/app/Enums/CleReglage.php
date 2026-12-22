<?php

namespace App\Enums;

use App\Services\SeuilService;

/**
 * Réglages globaux modifiables depuis l'admin (cahier des charges v2.1, §8.2).
 *
 * Le code est la source de vérité du type, du défaut et des règles de validation :
 * une clé absente de la table `reglages` vaut son défaut.
 * Les chronos par série (exception, §8.2) restent sur la table `series`.
 */
enum CleReglage: string
{
    case ChronoApprendre = 'chrono_apprendre';
    case ChronoExamen = 'chrono_examen';
    case SeuilBadgeSerie = 'seuil_badge_serie';
    case SeuilExamenFinal = 'seuil_examen_final';
    case ModeArrondi = 'mode_arrondi';
    case ExamenFinalQuestions = 'examen_final_questions';
    case SeriesGratuites = 'series_gratuites';
    case MessageMiniTest = 'message_mini_test';

    public function type(): TypeReglage
    {
        return match ($this) {
            self::ChronoApprendre, self::ChronoExamen, self::ExamenFinalQuestions, self::SeriesGratuites => TypeReglage::Entier,
            self::SeuilBadgeSerie, self::SeuilExamenFinal => TypeReglage::Decimal,
            self::ModeArrondi => TypeReglage::Enumeration,
            self::MessageMiniTest => TypeReglage::Texte,
        };
    }

    public function defaut(): int|float|string
    {
        return match ($this) {
            self::ChronoApprendre => 15,
            self::ChronoExamen => 20,
            // Point ouvert n° 1 tranché par le PO (30/11/2026) : 83 %, comme l'examen final. Reste réglable.
            self::SeuilBadgeSerie => SeuilService::SEUIL_EXAMEN_FINAL,
            self::SeuilExamenFinal => SeuilService::SEUIL_EXAMEN_FINAL,
            // Point ouvert n° 2 : « ceil » retenu par le PO (atteindre AU MOINS le %).
            self::ModeArrondi => SeuilService::ARRONDI_SUPERIEUR,
            self::ExamenFinalQuestions => 30,
            // Point ouvert n° 7 tranché par le PO (30/11/2026) : 3 séries gratuites.
            self::SeriesGratuites => 3,
            self::MessageMiniTest => "Sur l'app Trajectoire, on va vous donner des astuces pour mieux réussir votre permis et passer votre examen en bonne et due forme.",
        };
    }

    public function libelle(): string
    {
        return match ($this) {
            self::ChronoApprendre => 'Chrono mode Apprendre',
            self::ChronoExamen => 'Chrono mode Examen',
            self::SeuilBadgeSerie => 'Seuil du badge examen de série',
            self::SeuilExamenFinal => 'Seuil examen final',
            self::ModeArrondi => "Mode d'arrondi des seuils",
            self::ExamenFinalQuestions => "Questions de l'examen final",
            self::SeriesGratuites => 'Séries gratuites pour le public',
            self::MessageMiniTest => 'Message de fin du mini-test',
        };
    }

    /**
     * Valeurs permises (type Enumeration uniquement), valeur => libellé.
     *
     * @return array<string, string>
     */
    public function options(): array
    {
        return match ($this) {
            self::ModeArrondi => [
                SeuilService::ARRONDI_SUPERIEUR => 'Arrondi supérieur : atteindre au moins le % (83 % de 36 → 30)',
                SeuilService::ARRONDI_PROCHE => 'Arrondi au plus proche (83 % de 36 → 30, 62 % de 36 → 22)',
            ],
            default => [],
        };
    }

    /**
     * Règles de validation Laravel de la valeur.
     *
     * @return list<string>
     */
    public function regles(): array
    {
        return match ($this) {
            // Même plage que l'exception par série (SerieForm : 5 à 60 s).
            self::ChronoApprendre, self::ChronoExamen => ['required', 'integer', 'between:5,60'],
            self::SeuilBadgeSerie, self::SeuilExamenFinal => ['required', 'numeric', 'between:0,100', 'decimal:0,2'],
            self::ModeArrondi => ['required', 'string', 'in:'.implode(',', array_keys($this->options()))],
            self::ExamenFinalQuestions => ['required', 'integer', 'between:1,100'],
            self::SeriesGratuites => ['required', 'integer', 'between:0,50'],
            self::MessageMiniTest => ['required', 'string', 'max:500'],
        };
    }
}

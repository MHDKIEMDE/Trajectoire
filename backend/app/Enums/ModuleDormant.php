<?php

namespace App\Enums;

/**
 * Modules livrés mais dormants au lancement (§1, §8.2), pilotés par Laravel Pennant.
 * La valeur sert de nom de feature Pennant et de clé dans `GET /api/v1/reglages`.
 */
enum ModuleDormant: string
{
    case ModuleAutoEcole = 'module_auto_ecole';
    case ModuleSalle = 'module_salle';
    case Paiement = 'paiement';

    public function libelle(): string
    {
        return match ($this) {
            self::ModuleAutoEcole => 'Module auto-école',
            self::ModuleSalle => 'Mode salle',
            self::Paiement => 'Paiement',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::ModuleAutoEcole => 'Codes élèves, espace moniteur, note de préparation, facturation.',
            self::ModuleSalle => 'Sessions en salle avec code et synchronisation. Dépend du module auto-école : jamais plus élevé que lui.',
            self::Paiement => 'Abonnements publics par mobile money (simulation tant que l\'agrégateur n\'est pas branché).',
        };
    }
}

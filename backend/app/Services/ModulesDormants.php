<?php

namespace App\Services;

use App\Enums\EtatModule;
use App\Enums\ModuleDormant;
use InvalidArgumentException;
use Laravel\Pennant\Feature;

/**
 * Interrupteurs des modules dormants (§8.2) : désactivé / simulation / activé, via Laravel Pennant.
 *
 * Portée globale : toutes les lectures/écritures se font sur la portée fixe PORTEE,
 * jamais sur l'utilisateur connecté (portée par défaut de Pennant).
 *
 * Valeur Pennant stockée : `false` pour « désactivé », sinon la chaîne de l'état
 * (« simulation », « active »). Ainsi `Feature::for(ModulesDormants::PORTEE)->active('paiement')`
 * reste faux quand le module est désactivé — mais vrai en simulation : pour distinguer
 * simulation et activé, passer par ce service.
 */
class ModulesDormants
{
    public const PORTEE = '__trajectoire';

    /**
     * Déclare les features Pennant (appelé au démarrage de l'application).
     */
    public static function declarer(): void
    {
        foreach (ModuleDormant::cases() as $module) {
            Feature::define($module->value, fn (): bool => false);
        }
    }

    public function etat(ModuleDormant $module): EtatModule
    {
        return self::versEtat(Feature::for(self::PORTEE)->value($module->value));
    }

    /**
     * Le mode salle dépend du module auto-école (décision PO du 30/11/2026) :
     * il ne peut jamais être dans un état plus élevé que l'auto-école.
     *  - monter la salle au-dessus de l'auto-école → InvalidArgumentException ;
     *  - baisser l'auto-école fait baisser la salle au même niveau.
     */
    public function definir(ModuleDormant $module, EtatModule $etat): void
    {
        if ($module === ModuleDormant::ModuleSalle) {
            $autoEcole = $this->etat(ModuleDormant::ModuleAutoEcole);

            if ($etat->rang() > $autoEcole->rang()) {
                throw new InvalidArgumentException(
                    "Le mode salle ne peut pas être « {$etat->libelle()} » tant que le module auto-école est « {$autoEcole->libelle()} »."
                );
            }
        }

        $this->ecrire($module, $etat);

        if ($module === ModuleDormant::ModuleAutoEcole && $this->etat(ModuleDormant::ModuleSalle)->rang() > $etat->rang()) {
            $this->ecrire(ModuleDormant::ModuleSalle, $etat);
        }
    }

    private function ecrire(ModuleDormant $module, EtatModule $etat): void
    {
        $feature = Feature::for(self::PORTEE);

        if ($etat === EtatModule::Desactive) {
            $feature->deactivate($module->value);

            return;
        }

        $feature->activate($module->value, $etat->value);
    }

    /**
     * @return array<string, EtatModule> clé = nom du module (snake_case)
     */
    public function tous(): array
    {
        $etats = [];

        foreach (ModuleDormant::cases() as $module) {
            $etats[$module->value] = $this->etat($module);
        }

        return $etats;
    }

    public function estDesactive(ModuleDormant $module): bool
    {
        return $this->etat($module) === EtatModule::Desactive;
    }

    public function enSimulation(ModuleDormant $module): bool
    {
        return $this->etat($module) === EtatModule::Simulation;
    }

    public function estActive(ModuleDormant $module): bool
    {
        return $this->etat($module) === EtatModule::Active;
    }

    private static function versEtat(mixed $valeur): EtatModule
    {
        return match (true) {
            $valeur === true => EtatModule::Active,
            is_string($valeur) => EtatModule::tryFrom($valeur) ?? EtatModule::Desactive,
            default => EtatModule::Desactive,
        };
    }
}

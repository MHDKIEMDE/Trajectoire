<?php

namespace App\Services;

use App\Enums\ModuleDormant;
use App\Enums\StatutSerie;
use App\Models\Candidat;
use App\Models\Serie;

/**
 * Verrouillage commercial côté serveur (§8.2, §12.2, point ouvert n° 7).
 *
 * Même règle que ParcoursService::acces(), appliquée au catalogue et aux paquets :
 *  - paiement désactivé → tout est libre ;
 *  - paiement en simulation OU activé → les N premières séries du parcours sont gratuites,
 *    les suivantes exigent un abonnement en cours (la simulation sert justement à tester ce verrou) ;
 *  - examen final réservé aux abonnés (décision PO du 30/11/2026).
 *
 * Le verrou porte sur le contenu (paquet), jamais sur les résultats déjà obtenus.
 */
class AccesContenu
{
    public const RAISON_ABONNEMENT_REQUIS = 'abonnement_requis';

    public function __construct(
        private readonly ModulesDormants $modules,
        private readonly Reglages $reglages,
        private readonly ParcoursService $parcours,
    ) {}

    public function paiementEnVigueur(): bool
    {
        return ! $this->modules->estDesactive(ModuleDormant::Paiement);
    }

    /** Nombre de séries gratuites ; null quand le paiement est désactivé (tout libre). */
    public function seriesGratuites(): ?int
    {
        return $this->paiementEnVigueur() ? $this->reglages->seriesGratuites() : null;
    }

    /**
     * @param  int  $position  Position dans le parcours publié (0 = première série).
     */
    public function accesSerie(int $position, Candidat $candidat): string
    {
        return $this->parcours->acces($position, $this->seriesGratuites(), $candidat->estAbonne());
    }

    public function accesExamenFinal(Candidat $candidat): string
    {
        return $this->parcours->accesExamenFinal($this->seriesGratuites(), $candidat->estAbonne());
    }

    public static function estVerrouille(string $acces): bool
    {
        return $acces === ParcoursService::ACCES_PAYANTE;
    }

    /**
     * Position d'une série publiée dans le parcours (même tri que PaquetService::catalogue()) :
     * nombre de séries publiées placées avant elle. « ordre » est unique (contrainte en base).
     */
    public function position(Serie $serie): int
    {
        return Serie::query()
            ->where('statut', StatutSerie::Publiee)
            ->where('ordre', '<', $serie->ordre)
            ->count();
    }

    /**
     * Empreinte de tout ce qui fait varier les accès d'un candidat : entre dans l'ETag du catalogue,
     * pour qu'un abonnement (ou un changement de réglage) invalide le cache du téléphone.
     */
    public function empreinte(Candidat $candidat): string
    {
        return implode('|', [
            $this->seriesGratuites() ?? 'libre',
            $candidat->estAbonne() ? 'abonne:'.$candidat->abonne_jusqu_au?->getTimestamp() : 'non-abonne',
        ]);
    }
}

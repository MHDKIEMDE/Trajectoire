<?php

namespace App\Providers;

use App\Models\CategoriePermis;
use App\Models\CategoriePermisQuestion;
use App\Models\Panneau;
use App\Models\Question;
use App\Models\QuestionImage;
use App\Models\Serie;
use App\Models\Theme;
use App\Models\User;
use App\Observers\ContenuPaquetObserver;
use App\Observers\QuestionImageObserver;
use App\Observers\QuestionObserver;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

/**
 * API candidat v1 (sprint 2) : limitations de débit, versions de paquet, documentation.
 */
class ApiServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->limitations();
        $this->versionsDePaquet();
        $this->documentation();
    }

    /**
     * Anti-abus (S2-2). Clés distinctes par limite, sinon les compteurs se mélangent.
     * Attention : les opérateurs mobiles partagent souvent une IP (CGNAT) ; seuils volontairement larges.
     */
    private function limitations(): void
    {
        RateLimiter::for('candidats-creation', fn (Request $request) => [
            Limit::perMinute(10)->by('creation-min:'.$request->ip()),
            Limit::perHour(100)->by('creation-h:'.$request->ip()),
        ]);

        // Restauration = deviner un code : limite stricte (anti-énumération).
        RateLimiter::for('candidats-restauration', fn (Request $request) => [
            Limit::perMinute(5)->by('restauration-min:'.$request->ip()),
            Limit::perHour(30)->by('restauration-h:'.$request->ip()),
        ]);

        // Route publique : par IP, large à cause du CGNAT.
        RateLimiter::for('mini-test', fn (Request $request) => Limit::perMinute(60)->by('mini-test:'.$request->ip()));
        RateLimiter::for('mini-test-envoi', fn (Request $request) => Limit::perMinute(30)->by('mini-test-envoi:'.$request->ip()));

        RateLimiter::for('api-candidat', fn (Request $request) => Limit::perMinute(120)
            ->by('candidat:'.($request->user()?->getAuthIdentifier() ?? $request->ip())));
    }

    private function versionsDePaquet(): void
    {
        Question::observe(QuestionObserver::class);
        QuestionImage::observe(QuestionImageObserver::class);

        foreach ([Serie::class, Panneau::class, Theme::class, CategoriePermis::class, CategoriePermisQuestion::class] as $modele) {
            $modele::observe(ContenuPaquetObserver::class);
        }
    }

    private function documentation(): void
    {
        // /docs/api : libre en local, réservé aux admins du back-office ailleurs.
        Gate::define('viewApiDocs', fn (?User $user = null): bool => (bool) $user?->est_admin);
    }
}

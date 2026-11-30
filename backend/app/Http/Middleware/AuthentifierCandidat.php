<?php

namespace App\Http\Middleware;

use App\Models\Candidat;
use Closure;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * À placer après « auth:sanctum » : l'appelant doit être un candidat (pas un admin),
 * et sa dernière activité est mise à jour (au plus une écriture par minute).
 */
class AuthentifierCandidat
{
    /** Intervalle minimal entre deux mises à jour de « derniere_activite_le ». */
    private const INTERVALLE_SECONDES = 60;

    public function handle(Request $request, Closure $next): Response
    {
        $candidat = $request->user('sanctum');

        if (! $candidat instanceof Candidat) {
            throw new AuthenticationException('Jeton candidat requis.', ['sanctum']);
        }

        $derniere = $candidat->derniere_activite_le;
        if ($derniere === null || $derniere->lt(now()->subSeconds(self::INTERVALLE_SECONDES))) {
            $candidat->forceFill(['derniere_activite_le' => now()])->saveQuietly();
        }

        return $next($request);
    }
}

<?php

use App\Http\Controllers\Api\V1\AbonnementController;
use App\Http\Controllers\Api\V1\CandidatController;
use App\Http\Controllers\Api\V1\CatalogueController;
use App\Http\Controllers\Api\V1\MiniTestController;
use App\Http\Controllers\Api\V1\PaquetController;
use App\Http\Controllers\Api\V1\ReglagesController;
use App\Http\Controllers\Api\V1\ResultatController;
use App\Http\Controllers\Api\V1\WebhookPaiementController;
use App\Http\Middleware\AuthentifierCandidat;
use Illuminate\Support\Facades\Route;

/*
| API v1 de l'app candidat (Sprint 2).
| Propriété des sections : chaque agent n'édite que sa section.
*/

Route::prefix('v1')->name('api.v1.')->group(function () {
    // --- Section Réglages (agent Réglages, S2-4/S2-5) ---
    Route::get('reglages', ReglagesController::class)->name('reglages');

    // --- Mini-test public, sans code candidat ---
    Route::get('mini-test', [MiniTestController::class, 'show'])
        ->middleware('throttle:mini-test')
        ->name('mini-test.show');
    Route::post('mini-test/essais', [MiniTestController::class, 'store'])
        ->middleware('throttle:mini-test-envoi')
        ->name('mini-test.store');

    // --- Section API candidat (agent API, S2-1/S2-2/S2-3) ---
    // Noms de classe complets : pas de conflit sur les « use » partagés.
    Route::post('candidats', [CandidatController::class, 'store'])
        ->middleware('throttle:candidats-creation')
        ->name('candidats.store');
    Route::post('candidats/restaurer', [CandidatController::class, 'restaurer'])
        ->middleware('throttle:candidats-restauration')
        ->name('candidats.restaurer');

    Route::middleware(['auth:sanctum', AuthentifierCandidat::class, 'throttle:api-candidat'])->group(function () {
        Route::get('catalogue', CatalogueController::class)->name('catalogue');
        Route::get('series/{serie}/paquet', PaquetController::class)
            ->whereNumber('serie')
            ->name('series.paquet');
        Route::post('resultats', [ResultatController::class, 'store'])->name('resultats.store');

        // --- Section Abonnement (Sprint 3) ---
        Route::get('offres', [AbonnementController::class, 'offres'])->name('offres');
        Route::post('abonnements', [AbonnementController::class, 'demarrer'])->name('abonnements.store');
        Route::get('abonnements/{reference}', [AbonnementController::class, 'show'])->name('abonnements.show');
    });

    // Webhooks des agrégateurs : pas de jeton candidat, authentification par signature (pilote).
    Route::post('paiements/webhook/{pilote}', WebhookPaiementController::class)
        ->middleware('throttle:60,1')
        ->name('paiements.webhook');
});

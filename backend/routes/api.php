<?php

use App\Http\Controllers\Api\V1\CandidatController;
use App\Http\Controllers\Api\V1\CatalogueController;
use App\Http\Controllers\Api\V1\PaquetController;
use App\Http\Controllers\Api\V1\ReglagesController;
use App\Http\Controllers\Api\V1\ResultatController;
use App\Http\Middleware\AuthentifierCandidat;
use Illuminate\Support\Facades\Route;

/*
| API v1 de l'app candidat (Sprint 2).
| Propriété des sections : chaque agent n'édite que sa section.
*/

Route::prefix('v1')->name('api.v1.')->group(function () {
    // --- Section Réglages (agent Réglages, S2-4/S2-5) ---
    Route::get('reglages', ReglagesController::class)->name('reglages');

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
    });
});

<?php

return [
    /*
    | Pilote utilisé quand le module « paiement » est ACTIVÉ (en simulation, c'est toujours « simulation »).
    | « manuel » tant qu'aucun agrégateur n'est branché (§12.3).
    */
    'pilote' => env('PAIEMENT_PILOTE', 'manuel'),

    'simulation' => [
        // Secret HMAC des faux webhooks ; à définir dans .env hors tests.
        'secret' => env('PAIEMENT_SIMULATION_SECRET', 'secret-simulation-local'),
    ],

    'manuel' => [
        // Numéro mobile money affiché au candidat pour l'encaissement manuel.
        'numero' => env('PAIEMENT_MANUEL_NUMERO', 'à définir'),
    ],
];

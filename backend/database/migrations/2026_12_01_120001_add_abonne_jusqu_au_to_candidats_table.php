<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('candidats', function (Blueprint $table) {
            // Fin de l'abonnement (§12.2) ; null = jamais abonné. Renseigné plus tard par la passerelle de paiement.
            $table->timestamp('abonne_jusqu_au')->nullable()->after('derniere_activite_le');
        });
    }

    public function down(): void
    {
        Schema::table('candidats', function (Blueprint $table) {
            $table->dropColumn('abonne_jusqu_au');
        });
    }
};

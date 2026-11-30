<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('resultats', function (Blueprint $table) {
            $table->id();
            $table->foreignId('candidat_id')->constrained('candidats')->cascadeOnDelete();
            // Null pour l'examen final (toutes séries).
            $table->foreignId('serie_id')->nullable()->constrained('series')->restrictOnDelete();
            $table->string('mode', 20)->index(); // apprendre | examen_serie | examen_final
            $table->unsignedSmallInteger('score');          // déclaré par le téléphone
            $table->unsignedSmallInteger('total');
            $table->decimal('pourcentage', 5, 2);
            $table->unsignedSmallInteger('score_serveur')->nullable(); // recalculé à partir des réponses
            $table->unsignedInteger('duree_secondes');
            $table->unsignedSmallInteger('sorties_app')->default(0);    // §10.2 : nombre de sorties…
            $table->unsignedInteger('duree_sorties_secondes')->nullable(); // … et leur durée
            $table->json('reponses')->nullable();
            // Idempotence de la synchronisation hors ligne (S2-3).
            $table->uuid('client_uuid');
            $table->timestamp('fait_le');  // horodatage du téléphone, conservé tel quel
            $table->timestamp('recu_le');  // réception par le serveur

            $table->unique(['candidat_id', 'client_uuid']);
            $table->index(['candidat_id', 'fait_le']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('resultats');
    }
};

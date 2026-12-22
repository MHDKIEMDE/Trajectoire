<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Utilisateur du mini-test sans code candidat : un numéro, aucune donnée personnelle.
        Schema::create('visiteurs', function (Blueprint $table) {
            $table->id(); // sert de numéro : MT-000042
            $table->uuid('uuid')->unique(); // généré au hasard par le téléphone
            $table->timestamps();
        });

        Schema::create('essais_mini_test', function (Blueprint $table) {
            $table->id();
            $table->foreignId('visiteur_id')->constrained('visiteurs')->cascadeOnDelete();
            $table->uuid('client_uuid');
            $table->unsignedSmallInteger('score'); // calculé par le serveur
            $table->unsignedSmallInteger('total');
            $table->boolean('reussi')->index();
            $table->json('reponses');
            $table->timestamp('recu_le')->index();

            $table->unique(['visiteur_id', 'client_uuid']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('essais_mini_test');
        Schema::dropIfExists('visiteurs');
    }
};

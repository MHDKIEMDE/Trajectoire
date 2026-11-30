<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('candidats', function (Blueprint $table) {
            $table->id();
            // Code lisible sans compte ni mot de passe (S2-2) : TRJ-7K4M-2P.
            $table->string('code', 12)->unique();
            // Parrainage (§4.8) : code d'un autre candidat.
            $table->string('parrain_code', 12)->nullable()->index();
            $table->timestamp('derniere_activite_le')->nullable()->index();
            $table->timestamps();
        });

        // Après coup : PostgreSQL exige que l'index unique sur « code » existe déjà.
        Schema::table('candidats', function (Blueprint $table) {
            $table->foreign('parrain_code')->references('code')->on('candidats')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('candidats');
    }
};

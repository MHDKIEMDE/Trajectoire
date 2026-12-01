<?php

use App\Models\Candidat;
use App\Models\Offre;
use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('paiements', function (Blueprint $table) {
            $table->id();
            $table->string('reference')->unique(); // PAY-XXXXXXXXXX, montrée au candidat et à l'agrégateur
            $table->foreignIdFor(Candidat::class)->constrained()->cascadeOnDelete();
            $table->foreignIdFor(Offre::class)->nullable()->constrained()->nullOnDelete();
            // Copie au moment de l'achat : changer une offre ne modifie pas les paiements passés.
            $table->string('offre_nom');
            $table->unsignedInteger('montant_fcfa');
            $table->unsignedSmallInteger('duree_jours');
            $table->string('pilote');
            $table->string('statut')->index();
            $table->string('reference_externe')->nullable(); // identifiant chez l'agrégateur
            $table->timestamp('confirme_le')->nullable();
            $table->timestamp('abonne_jusqu_au_apres')->nullable(); // fin d'abonnement obtenue par ce paiement
            $table->foreignIdFor(User::class, 'admin_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('note')->nullable();
            $table->timestamps();

            $table->unique(['pilote', 'reference_externe']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('paiements');
    }
};

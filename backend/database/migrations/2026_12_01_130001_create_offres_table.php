<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Offres d'abonnement public (§12.2, décision PO du 01/12/2026), réglables dans l'admin.
        Schema::create('offres', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique(); // stable, utilisé par l'app (ex. pass_examen)
            $table->string('nom');
            $table->string('accroche')->nullable();
            $table->unsignedInteger('prix_fcfa');
            $table->unsignedSmallInteger('duree_jours');
            $table->boolean('mise_en_avant')->default(false);
            $table->boolean('active')->default(true);
            $table->unsignedSmallInteger('ordre')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('offres');
    }
};

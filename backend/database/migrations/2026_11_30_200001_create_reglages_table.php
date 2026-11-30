<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Réglages globaux (§8.2) : clé unique → valeur stockée en texte, typée par le code (App\Enums\CleReglage).
        // Une clé absente vaut son défaut : la table peut rester vide.
        Schema::create('reglages', function (Blueprint $table) {
            $table->id();
            $table->string('cle', 64)->unique();
            // int, float, bool, string ou enum (App\Enums\TypeReglage), pour lecture humaine en base.
            $table->string('type', 10);
            $table->text('valeur');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reglages');
    }
};

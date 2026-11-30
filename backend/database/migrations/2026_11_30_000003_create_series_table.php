<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('series', function (Blueprint $table) {
            $table->id();
            $table->string('titre');
            // Position dans le parcours (§3.2), renumérotée 1, 2, 3…
            $table->unsignedSmallInteger('ordre')->unique();
            // En secondes ; null = réglage global (§8.2 : 15 s / 20 s).
            $table->unsignedSmallInteger('chrono_apprendre')->nullable();
            $table->unsignedSmallInteger('chrono_examen')->nullable();
            $table->string('statut', 20)->default('brouillon')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('series');
    }
};

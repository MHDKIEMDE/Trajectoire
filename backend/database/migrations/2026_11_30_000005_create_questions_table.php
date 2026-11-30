<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('questions', function (Blueprint $table) {
            $table->id();
            // Identifiant stable affiché (§9.4) : Q-000123.
            $table->string('reference', 20)->unique();
            $table->foreignId('serie_id')->constrained('series')->restrictOnDelete();
            $table->unsignedSmallInteger('ordre');
            $table->string('source')->nullable();
            $table->text('enonce');
            $table->jsonb('reponses');   // {"A": "...", "B": "..."}
            $table->jsonb('corrige');    // ["A", "D"]
            $table->text('explication');
            $table->text('explication_simple')->nullable();
            $table->foreignId('theme_id')->constrained('themes')->restrictOnDelete();
            $table->foreignId('panneau_id')->nullable()->constrained('panneaux')->nullOnDelete();
            $table->text('indice')->nullable();
            $table->jsonb('zone')->nullable(); // {x, y, l, h} en % de l'image
            $table->string('statut', 20)->default('brouillon')->index();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['serie_id', 'ordre']);
        });

        Schema::create('categorie_permis_question', function (Blueprint $table) {
            $table->foreignId('categorie_permis_id')->constrained('categories_permis')->cascadeOnDelete();
            $table->foreignId('question_id')->constrained('questions')->cascadeOnDelete();
            $table->primary(['categorie_permis_id', 'question_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('categorie_permis_question');
        Schema::dropIfExists('questions');
    }
};

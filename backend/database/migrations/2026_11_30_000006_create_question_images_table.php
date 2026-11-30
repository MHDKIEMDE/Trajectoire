<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('question_images', function (Blueprint $table) {
            $table->id();
            // restrict : on ne perd jamais l'historique (l'originale n'est jamais supprimée).
            $table->foreignId('question_id')->constrained('questions')->restrictOnDelete();
            $table->unsignedSmallInteger('version');
            $table->string('chemin'); // relatif au disque « questions »
            $table->string('origine', 20);
            $table->string('auteur')->nullable();
            $table->boolean('est_active')->default(false);
            $table->timestamps();

            $table->unique(['question_id', 'version']);
        });

        // Une seule image active par question (index partiel, PostgreSQL et SQLite).
        DB::statement('CREATE UNIQUE INDEX question_images_une_active ON question_images (question_id) WHERE est_active');
    }

    public function down(): void
    {
        Schema::dropIfExists('question_images');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('series', function (Blueprint $table) {
            // Version du paquet hors ligne (S2-1) : incrémentée à chaque changement visible par l'app.
            $table->unsignedInteger('version_paquet')->default(1)->after('statut');
        });
    }

    public function down(): void
    {
        Schema::table('series', function (Blueprint $table) {
            $table->dropColumn('version_paquet');
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('panneaux', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique(); // ex. A15b
            $table->string('nom');
            $table->text('signification');
            $table->string('image')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('panneaux');
    }
};

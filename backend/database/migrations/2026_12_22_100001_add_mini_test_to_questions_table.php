<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('questions', function (Blueprint $table) {
            // Question choisie pour le mini-test public (voir MiniTestService).
            $table->boolean('mini_test')->default(false)->index();
        });
    }

    public function down(): void
    {
        Schema::table('questions', function (Blueprint $table) {
            $table->dropIndex(['mini_test']);
            $table->dropColumn('mini_test');
        });
    }
};

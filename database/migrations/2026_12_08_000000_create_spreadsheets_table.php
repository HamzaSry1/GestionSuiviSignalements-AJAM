<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Table des tableaux annuels : la grille de chaque utilisateur pour une année, stockée en JSON.
 *
 * @author Hamza SRAIDI
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('spreadsheets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('year');
            $table->string('title');
            $table->json('cells');
            $table->timestamps();

            // Un seul tableau par utilisateur et par année.
            $table->unique(['user_id', 'year']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('spreadsheets');
    }
};

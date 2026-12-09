<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Table des soumissions : copies figées des tableaux envoyés à l'administration.
 *
 * @author Hamza SRAIDI
 */
return new class extends Migration
{
    /**
     * Une soumission est une copie figée des cellules d'un tableau au moment où l'utilisateur
     * l'a envoyé à l'administration. L'utilisateur continue de modifier son tableau.
     */
    public function up(): void
    {
        Schema::create('spreadsheet_submissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('spreadsheet_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('year');
            $table->string('title');
            $table->json('cells');
            $table->timestamp('submitted_at')->index();
            $table->timestamps();

            $table->index(['spreadsheet_id', 'submitted_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('spreadsheet_submissions');
    }
};

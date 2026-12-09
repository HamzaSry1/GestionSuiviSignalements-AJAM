<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Table des signalements extraits des tableaux soumis, base des statistiques.
 *
 * @author Hamza SRAIDI
 */
return new class extends Migration
{
    /**
     * Une ligne par signalement d'un tableau soumis. L'utilisateur, l'unité et l'année viennent de la
     * soumission, ils ne sont donc stockés qu'une fois ; les colonnes connues ont leur propre champ et
     * la ligne complète est gardée dans « values ».
     */
    public function up(): void
    {
        Schema::create('reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('spreadsheet_submission_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('row_number');
            $table->foreignId('report_outcome_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('reference')->nullable();
            $table->date('received_on')->nullable();
            $table->text('subject')->nullable();
            $table->text('concerned_body')->nullable();
            $table->json('values');
            $table->timestamps();

            $table->unique(['spreadsheet_submission_id', 'row_number']);
            $table->index('received_on');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reports');
    }
};

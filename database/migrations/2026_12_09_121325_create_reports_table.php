<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * One row per report (signalement) of a submitted spreadsheet. The user, the
     * unit and the year come from the submission it belongs to, so they are stored
     * once; the known columns get their own fields and the whole row is kept in values.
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

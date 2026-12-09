<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A submission is a frozen copy of a spreadsheet's cells at the moment the
     * user sent it to the administration. The user keeps editing the live sheet.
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

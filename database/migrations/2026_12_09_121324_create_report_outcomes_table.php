<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Lookup table of the outcomes proposed for a report
     * (column « المآل المقترح تخصيصه للشكاية »): each distinct value is stored once.
     */
    public function up(): void
    {
        Schema::create('report_outcomes', function (Blueprint $table) {
            $table->id();
            $table->string('label')->unique();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('report_outcomes');
    }
};

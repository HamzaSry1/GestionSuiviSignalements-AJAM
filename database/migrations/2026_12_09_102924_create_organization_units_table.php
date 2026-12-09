<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Regional courts of accounts and chambers, which users belong to.
     */
    public function up(): void
    {
        Schema::create('organization_units', function (Blueprint $table) {
            $table->id();
            $table->string('type', 32);
            $table->string('code', 64)->unique();
            $table->string('name_fr');
            $table->string('name_ar');
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestamps();

            $table->index(['type', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('organization_units');
    }
};

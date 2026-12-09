<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Table des unités : cours régionales des comptes et chambres.
 *
 * @author Hamza SRAIDI
 */
return new class extends Migration
{
    /**
     * Cours régionales des comptes et chambres, auxquelles les utilisateurs sont rattachés.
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

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Ajoute la couleur des graphiques d'aboutissements aux réglages.
 *
 * @author Hamza SRAIDI
 */
return new class extends Migration
{
    /**
     * Applique la migration (php artisan migrate).
     */
    public function up(): void
    {
        Schema::table('report_settings', function (Blueprint $table) {
            $table->string('outcome_color', 7)->default('#9b1c1c')->after('palette');
        });
    }

    /**
     * Annule la migration (php artisan migrate:rollback).
     */
    public function down(): void
    {
        Schema::table('report_settings', function (Blueprint $table) {
            $table->dropColumn('outcome_color');
        });
    }
};

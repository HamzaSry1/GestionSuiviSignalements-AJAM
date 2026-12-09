<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Ajoute la mise en forme (fusions, styles, volets figés) aux tableaux et aux soumissions.
 *
 * @author Hamza SRAIDI
 */
return new class extends Migration
{
    /**
     * Mise en forme des cellules (fusions, alignement, tableaux, bordures, gras), gardée à part des
     * valeurs pour que les statistiques continuent de lire des cellules simples.
     */
    public function up(): void
    {
        foreach (['spreadsheets', 'spreadsheet_submissions'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->json('formatting')->nullable()->after('cells');
            });
        }
    }

    public function down(): void
    {
        foreach (['spreadsheets', 'spreadsheet_submissions'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->dropColumn('formatting');
            });
        }
    }
};

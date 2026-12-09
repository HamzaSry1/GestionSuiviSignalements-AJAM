<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Ajoute aux tableaux la date de la dernière modification du contenu.
 *
 * @author Hamza SRAIDI
 */
return new class extends Migration
{
    /**
     * Date du dernier changement des cellules (un renommage ne compte pas) : sert à savoir si le
     * tableau a été modifié depuis sa dernière soumission.
     */
    public function up(): void
    {
        Schema::table('spreadsheets', function (Blueprint $table) {
            $table->timestamp('edited_at')->nullable()->after('cells');
        });
    }

    public function down(): void
    {
        Schema::table('spreadsheets', function (Blueprint $table) {
            $table->dropColumn('edited_at');
        });
    }
};

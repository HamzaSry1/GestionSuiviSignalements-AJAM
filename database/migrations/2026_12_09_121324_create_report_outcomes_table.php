<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Table de référence des aboutissements proposés pour les signalements.
 *
 * @author Hamza SRAIDI
 */
return new class extends Migration
{
    /**
     * Table de référence des aboutissements proposés pour un signalement
     * (colonne « المآل المقترح تخصيصه للشكاية ») : chaque valeur distincte n'est enregistrée qu'une fois.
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

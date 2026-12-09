<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Rattache les comptes et les soumissions à une unité.
 *
 * @author Hamza SRAIDI
 */
return new class extends Migration
{
    /**
     * L'unité d'un utilisateur (facultative : les administrateurs et les anciens comptes peuvent ne pas
     * en avoir) et l'unité depuis laquelle une soumission a été envoyée, gardée même si l'utilisateur change d'unité.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('organization_unit_id')->nullable()->after('is_admin')->constrained()->nullOnDelete();
        });

        Schema::table('spreadsheet_submissions', function (Blueprint $table) {
            $table->foreignId('organization_unit_id')->nullable()->after('user_id')->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('spreadsheet_submissions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('organization_unit_id');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('organization_unit_id');
        });
    }
};

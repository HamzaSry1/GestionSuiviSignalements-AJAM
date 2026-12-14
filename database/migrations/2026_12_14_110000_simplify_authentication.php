<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Connexion simplifiée : plus d'inscription publique, de validation des comptes par l'administrateur,
 * de vérification de l'adresse e-mail ni de mot de passe oublié (les comptes viendront du LDAP).
 * Supprime donc les colonnes users.approved_at et users.email_verified_at, et la table password_reset_tokens.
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
        foreach (['approved_at', 'email_verified_at'] as $column) {
            if (Schema::hasColumn('users', $column)) {
                Schema::table('users', fn (Blueprint $table) => $table->dropColumn($column));
            }
        }

        Schema::dropIfExists('password_reset_tokens');
    }

    /**
     * Annule la migration (php artisan migrate:rollback) : les colonnes reviennent vides.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('email_verified_at')->nullable()->after('email');
            $table->timestamp('approved_at')->nullable()->after('organization_unit_id');
        });

        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Nettoyage de la base : ne garder que les tables dont l'application a besoin.
 *
 * Supprimées :
 * - monitoring_entries et monitoring_settings : le module de monitoring est remplacé par le journal des utilisateurs ;
 * - jobs, job_batches et failed_jobs : aucune tâche n'est mise en file d'attente (QUEUE_CONNECTION=sync) ;
 * - personal_access_tokens : l'API est utilisée par les pages avec la session, aucun jeton d'accès n'est créé.
 *
 * Créée : user_activities, le journal des utilisateurs (connexions, déconnexions, tableaux créés et soumis).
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
        foreach (['monitoring_entries', 'monitoring_settings', 'job_batches', 'failed_jobs', 'jobs', 'personal_access_tokens'] as $table) {
            Schema::dropIfExists($table);
        }

        Schema::create('user_activities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('action', 32);
            $table->string('description', 255)->nullable();
            $table->string('ip', 45)->nullable();
            $table->timestamp('created_at')->index();

            $table->index(['user_id', 'created_at']);
        });
    }

    /**
     * Annule la migration (php artisan migrate:rollback) : le journal est supprimé, les anciennes tables ne sont pas recréées.
     */
    public function down(): void
    {
        Schema::dropIfExists('user_activities');
    }
};

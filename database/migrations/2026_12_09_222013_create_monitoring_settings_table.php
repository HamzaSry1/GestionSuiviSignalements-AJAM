<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Table des réglages du module de monitoring (marche/arrêt, sections, rafraîchissement, conservation, seuils).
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
        Schema::create('monitoring_settings', function (Blueprint $table) {
            $table->id();
            $table->boolean('enabled')->default(true);
            $table->json('sections');
            $table->unsignedSmallInteger('refresh_seconds')->default(30);
            $table->unsignedSmallInteger('retention_days')->default(14);
            $table->unsignedInteger('slow_request_ms')->default(1000);
            $table->unsignedInteger('slow_query_ms')->default(100);
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Annule la migration (php artisan migrate:rollback).
     */
    public function down(): void
    {
        Schema::dropIfExists('monitoring_settings');
    }
};

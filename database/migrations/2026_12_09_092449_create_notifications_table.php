<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Table des notifications enregistrées en base (soumissions signalées aux administrateurs).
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
        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Annule la migration (php artisan migrate:rollback).
     */
    public function down(): void
    {
        Schema::dropIfExists('notifications');
    }
};

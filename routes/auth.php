<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\PasswordController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Routes d'authentification
|--------------------------------------------------------------------------
|
| Volontairement simple : un écran de connexion (e-mail + mot de passe), la déconnexion et
| le changement de mot de passe depuis le profil. Pas d'inscription publique : les comptes
| sont créés par l'administrateur (php artisan app:create-unit-users), puis viendront du LDAP.
| Le nombre d'essais de connexion est limité (throttle:login, défini dans AppServiceProvider).
|
| Branchement du LDAP : la vérification de l'e-mail et du mot de passe se fait à un seul
| endroit, App\Http\Requests\Auth\LoginRequest::authenticate().
|
| @author Hamza SRAIDI
*/

// Écran de connexion, réservé aux visiteurs non connectés.
Route::middleware('guest')->group(function () {
    Route::get('login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('login', [AuthenticatedSessionController::class, 'store'])->middleware('throttle:login');
});

// Changement de mot de passe (page Profil) et déconnexion.
Route::middleware('auth')->group(function () {
    Route::put('password', [PasswordController::class, 'update'])->name('password.update');
    Route::post('logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
});

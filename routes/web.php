<?php

use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\ReportSettingController;
use App\Http\Controllers\Admin\StatisticsController;
use App\Http\Controllers\Admin\SubmissionController;
use App\Http\Controllers\Admin\UserActivityController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SpreadsheetPageController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Routes des pages web (HTML)
|--------------------------------------------------------------------------
|
| Chaque adresse de l'application, le contrôleur qui la sert et les conditions d'accès :
| - auth : il faut être connecté ;
| - can:access-admin : réservé aux administrateurs.
| Les routes de connexion, de déconnexion et de mot de passe sont dans routes/auth.php.
|
| @author Hamza SRAIDI
*/

// L'application s'ouvre sur la page de connexion ; un utilisateur déjà connecté est renvoyé au tableau de bord.
Route::redirect('/', '/login');

// Changement de langue (fr ou ar), mémorisé dans la session.
Route::get('/locale/{locale}', LocaleController::class)->name('locale.switch');

// Pages des utilisateurs connectés.
Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [SpreadsheetPageController::class, 'index'])->name('dashboard');

    // Tableaux annuels de l'utilisateur : création, ouverture par année, renommage, suppression.
    Route::controller(SpreadsheetPageController::class)->prefix('spreadsheets')->name('spreadsheets.')->group(function () {
        Route::post('/', 'store')->name('store');
        Route::get('/{year}', 'show')->whereNumber('year')->name('show');
        Route::patch('/{spreadsheet}', 'update')->name('update');
        Route::delete('/{spreadsheet}', 'destroy')->name('destroy');
    });

    // Administration (/admin/...) : vue d'ensemble, statistiques et PDF, paramétrage, soumissions,
    // gestion des utilisateurs et journal des utilisateurs.
    Route::middleware('can:access-admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/', StatisticsController::class)->name('dashboard');
        Route::get('/reports', [ReportController::class, 'index'])->name('reports');
        Route::get('/reports/print', [ReportController::class, 'print'])->name('reports.print');
        Route::get('/settings', [ReportSettingController::class, 'edit'])->name('settings.edit');
        Route::put('/settings', [ReportSettingController::class, 'update'])->name('settings.update');
        Route::get('/submissions', [SubmissionController::class, 'index'])->name('submissions.index');
        Route::get('/submissions/{submission}', [SubmissionController::class, 'show'])->name('submissions.show');
        Route::get('/activity', UserActivityController::class)->name('activity');
        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::patch('/users/{user}', [UserController::class, 'update'])->name('users.update');
    });

    // Profil : nom, adresse e-mail et mot de passe.
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
});

require __DIR__.'/auth.php';

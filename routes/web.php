<?php

use App\Http\Controllers\Admin\MonitoringController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\ReportSettingController;
use App\Http\Controllers\Admin\StatisticsController;
use App\Http\Controllers\Admin\SubmissionController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Auth\ApprovalNoticeController;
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
| - verified : l'adresse e-mail doit être vérifiée ;
| - approved : le compte doit avoir été validé par un administrateur ;
| - can:access-admin : réservé aux administrateurs.
| Les routes de connexion, d'inscription et de mot de passe sont dans routes/auth.php.
|
| @author Hamza SRAIDI
*/

// L'application s'ouvre sur la page de connexion ; un utilisateur déjà connecté est renvoyé au tableau de bord.
Route::redirect('/', '/login');

// Changement de langue (fr ou ar), mémorisé dans la session.
Route::get('/locale/{locale}', LocaleController::class)->name('locale.switch');

// Pages des utilisateurs connectés, vérifiés et validés.
Route::middleware(['auth', 'verified', 'approved'])->group(function () {
    Route::get('/dashboard', [SpreadsheetPageController::class, 'index'])->name('dashboard');

    // Tableaux annuels de l'utilisateur : création, ouverture par année, renommage, suppression.
    Route::controller(SpreadsheetPageController::class)->prefix('spreadsheets')->name('spreadsheets.')->group(function () {
        Route::post('/', 'store')->name('store');
        Route::get('/{year}', 'show')->whereNumber('year')->name('show');
        Route::patch('/{spreadsheet}', 'update')->name('update');
        Route::delete('/{spreadsheet}', 'destroy')->name('destroy');
    });

    // Administration (/admin/...) : vue d'ensemble, statistiques et PDF, paramétrage, soumissions,
    // monitoring et gestion des utilisateurs.
    Route::middleware('can:access-admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/', StatisticsController::class)->name('dashboard');
        Route::get('/reports', [ReportController::class, 'index'])->name('reports');
        Route::get('/reports/print', [ReportController::class, 'print'])->name('reports.print');
        Route::get('/settings', [ReportSettingController::class, 'edit'])->name('settings.edit');
        Route::put('/settings', [ReportSettingController::class, 'update'])->name('settings.update');
        Route::get('/submissions', [SubmissionController::class, 'index'])->name('submissions.index');
        Route::get('/submissions/{submission}', [SubmissionController::class, 'show'])->name('submissions.show');
        Route::get('/monitoring', [MonitoringController::class, 'index'])->name('monitoring');
        Route::put('/monitoring/settings', [MonitoringController::class, 'update'])->name('monitoring.settings');
        Route::delete('/monitoring/entries', [MonitoringController::class, 'destroy'])->name('monitoring.clear');
        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::patch('/users/{user}', [UserController::class, 'update'])->name('users.update');
        Route::patch('/users/{user}/approve', [UserController::class, 'approve'])->name('users.approve');
    });
});

// Pages accessibles dès la connexion, même avant validation du compte : message d'attente et profil.
Route::middleware('auth')->group(function () {
    Route::get('/approval-pending', ApprovalNoticeController::class)->name('approval.notice');
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';

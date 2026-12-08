<?php

use App\Http\Controllers\Admin\StatisticsController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SpreadsheetPageController;
use Illuminate\Support\Facades\Route;

// The app starts on the login page; signed-in users are sent on to the dashboard.
Route::redirect('/', '/login');

Route::get('/locale/{locale}', LocaleController::class)->name('locale.switch');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/dashboard', [SpreadsheetPageController::class, 'index'])->name('dashboard');

    Route::controller(SpreadsheetPageController::class)->prefix('spreadsheets')->name('spreadsheets.')->group(function () {
        Route::post('/', 'store')->name('store');
        Route::get('/{year}', 'show')->whereNumber('year')->name('show');
        Route::patch('/{spreadsheet}', 'update')->name('update');
        Route::delete('/{spreadsheet}', 'destroy')->name('destroy');
    });

    Route::get('/admin', StatisticsController::class)->middleware('can:access-admin')->name('admin.dashboard');
});

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';

<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SpreadsheetPageController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::redirect('/dashboard', '/spreadsheets')->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::controller(SpreadsheetPageController::class)->prefix('spreadsheets')->name('spreadsheets.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->name('store');
        Route::get('/{year}', 'show')->whereNumber('year')->name('show');
    });
});

require __DIR__.'/auth.php';

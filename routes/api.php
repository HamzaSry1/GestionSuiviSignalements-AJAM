<?php

use App\Http\Controllers\Api\SpreadsheetController;
use App\Http\Controllers\Api\SpreadsheetSubmissionController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Routes de l'API JSON (préfixe /api)
|--------------------------------------------------------------------------
|
| Utilisée par le tableur JavaScript des pages, avec le cookie de session (Sanctum).
| Réservée aux comptes connectés et validés ; limitée à 120 requêtes par minute et par compte.
|
| @author Hamza SRAIDI
*/

Route::middleware(['auth:sanctum', 'approved'])->group(function () {
    // L'utilisateur connecté.
    Route::get('/user', fn (Request $request) => $request->user());

    Route::prefix('v1')->name('api.v1.')->group(function () {
        // Tableaux : liste, création, lecture, enregistrement de la grille, suppression.
        Route::apiResource('spreadsheets', SpreadsheetController::class);

        // Soumission d'un tableau à l'administration, et lecture d'une soumission.
        Route::post('spreadsheets/{spreadsheet}/submissions', [SpreadsheetSubmissionController::class, 'store'])
            ->name('spreadsheets.submissions.store');
        Route::get('submissions/{submission}', [SpreadsheetSubmissionController::class, 'show'])
            ->name('submissions.show');
    });
});

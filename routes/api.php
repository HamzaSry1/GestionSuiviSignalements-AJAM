<?php

use App\Http\Controllers\Api\SpreadsheetController;
use App\Http\Controllers\Api\SpreadsheetSubmissionController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum', 'approved'])->group(function () {
    Route::get('/user', fn (Request $request) => $request->user());

    Route::prefix('v1')->name('api.v1.')->group(function () {
        Route::apiResource('spreadsheets', SpreadsheetController::class);

        Route::post('spreadsheets/{spreadsheet}/submissions', [SpreadsheetSubmissionController::class, 'store'])
            ->name('spreadsheets.submissions.store');
        Route::get('submissions/{submission}', [SpreadsheetSubmissionController::class, 'show'])
            ->name('submissions.show');
    });
});

<?php

use App\Http\Controllers\Api\SpreadsheetController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/user', fn (Request $request) => $request->user());

    Route::prefix('v1')->name('api.v1.')->group(function () {
        Route::apiResource('spreadsheets', SpreadsheetController::class);
    });
});

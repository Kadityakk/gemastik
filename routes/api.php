<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\ReportController;

Route::middleware('auth:sanctum')->group(function () {

    Route::post('/reports', [ReportController::class, 'store']);

    Route::get('/reports/me', [ReportController::class, 'myReports']);

    Route::get('/reports/{report}', [ReportController::class, 'show']);

    Route::get(
        '/reports/{report}/duplicates',
        [ReportController::class, 'duplicates']
    );

    Route::post(
        '/reports/{report}/join',
        [ReportController::class, 'join']
    );
});
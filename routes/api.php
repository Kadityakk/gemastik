<?php

use App\Http\Controllers\Api\Admin\AgencyVerificationController;
use App\Http\Controllers\Api\Agency\ReportManagementController;
use App\Http\Controllers\Api\Agency\StaffController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ChatController;
use App\Http\Controllers\Api\MapController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\PublicPerformanceController;
use App\Http\Controllers\Api\ReferenceController;
use App\Http\Controllers\Api\ReportController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Endpoint Publik
|--------------------------------------------------------------------------
|
| Transparansi adalah inti produk: peta laporan, rapor kinerja instansi, dan
| Daftar Terlambat Publik dapat diakses tanpa login.
|
*/

Route::middleware('throttle:6,1')->group(function () {
    Route::post('/auth/register', [AuthController::class, 'register']);
    Route::post('/auth/register/agency', [AuthController::class, 'registerAgency']);
    Route::post('/auth/login', [AuthController::class, 'login']);
});

Route::get('/report-categories', [ReferenceController::class, 'categories']);
Route::get('/agencies', [ReferenceController::class, 'agencies']);
Route::get('/regencies', [ReferenceController::class, 'regencies']);

// Rute statis harus dideklarasikan sebelum rute berparameter {agency}.
Route::get('/agencies/performance', [PublicPerformanceController::class, 'index']);
Route::get('/agencies/{agency}/performance', [PublicPerformanceController::class, 'show']);
Route::get('/public/late-reports', [PublicPerformanceController::class, 'lateReports']);
Route::get('/map/reports', [MapController::class, 'reports']);

/*
|--------------------------------------------------------------------------
| Endpoint Terautentikasi
|--------------------------------------------------------------------------
*/

Route::middleware('auth:sanctum')->group(function () {

    Route::post('/auth/logout', [AuthController::class, 'logout']);
    Route::get('/auth/me', [AuthController::class, 'me']);

    Route::get('/notifications', [NotificationController::class, 'index']);
    Route::patch('/notifications/read', [NotificationController::class, 'markAsRead']);

    /*
    | Modul pelaporan & pemantauan (warga)
    */

    // Rate limiting submit laporan untuk mencegah spam.
    Route::post('/reports', [ReportController::class, 'store'])->middleware('throttle:10,1');

    Route::get('/reports/me', [ReportController::class, 'myReports']);
    Route::get('/reports/nearby', [ReportController::class, 'nearby']);
    Route::get('/reports/{report}', [ReportController::class, 'show']);
    Route::get('/reports/{report}/duplicates', [ReportController::class, 'duplicates']);
    Route::post('/reports/{report}/join', [ReportController::class, 'join'])->middleware('throttle:10,1');
    Route::post('/reports/{report}/rating', [ReportController::class, 'rate']);

    Route::get('/reports/{report}/chat', [ChatController::class, 'index']);
    Route::post('/reports/{report}/chat', [ChatController::class, 'store']);

    /*
    | Dashboard instansi (petugas & admin instansi)
    */

    Route::middleware('role:petugas|admin_instansi')->prefix('agency')->group(function () {
        Route::get('/reports', [ReportManagementController::class, 'index']);
        Route::patch('/reports/{report}/accept', [ReportManagementController::class, 'accept']);
        Route::patch('/reports/{report}/reject', [ReportManagementController::class, 'reject']);
        Route::patch('/reports/{report}/status', [ReportManagementController::class, 'updateStatus']);
    });

    Route::middleware('role:admin_instansi')->prefix('agency')->group(function () {
        Route::get('/staff', [StaffController::class, 'index']);
        Route::post('/staff', [StaffController::class, 'store']);
        Route::patch('/reports/{report}/assign', [ReportManagementController::class, 'assign']);
    });

    /*
    | Superadmin platform
    */

    Route::middleware('role:superadmin')->prefix('admin')->group(function () {
        Route::get('/agencies', [AgencyVerificationController::class, 'index']);
        Route::patch('/agencies/{agency}/verify', [AgencyVerificationController::class, 'verify']);
    });
});

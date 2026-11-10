<?php

use App\Http\Controllers\Api\ActivationController;
use App\Http\Controllers\Api\ExamTokenController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes — CBT Edupongo Portal
|--------------------------------------------------------------------------
|
| Endpoint publik yang dipakai oleh aplikasi siswa (Flutter) untuk
| memverifikasi token kelas, token pelanggaran, token keluar, dan
| mengakhiri sesi ujian.
|
*/

Route::prefix('activation')->group(function () {
    Route::post('verify', [ActivationController::class, 'verify'])
        ->middleware('throttle:20,1');

    Route::post('complete', [ActivationController::class, 'complete'])
        ->middleware('throttle:30,1');

    Route::post('validate-token', [ExamTokenController::class, 'validateToken'])
        ->middleware('throttle:30,1');

    // TODO: diimplementasikan setelah rancangan Flutter siap.
    // Route::post('heartbeat', [ActivationController::class, 'heartbeat']);
});

// Endpoint validasi token keamanan (Violations Token & Exit Token)
Route::prefix('tokens')->group(function () {
    Route::post('validate', [ExamTokenController::class, 'validateToken'])
        ->middleware('throttle:30,1');
});

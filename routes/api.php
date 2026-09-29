<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes — CBT Edupongo Portal
|--------------------------------------------------------------------------
|
| Endpoint publik yang dipakai oleh aplikasi siswa (Flutter) untuk
| memverifikasi token kelas dan mengakhiri sesi ujian.
|
| Catatan: route /api/activation/heartbeat sengaja BELUM diimplementasikan,
| menunggu rancangan sisi Flutter. Slot-nya disiapkan di sini.
|
*/

Route::prefix('activation')->group(function () {
    Route::post('verify', [\App\Http\Controllers\Api\ActivationController::class, 'verify'])
        ->middleware('throttle:20,1');

    Route::post('complete', [\App\Http\Controllers\Api\ActivationController::class, 'complete'])
        ->middleware('throttle:30,1');

    // TODO: diimplementasikan setelah rancangan Flutter siap.
    // Route::post('heartbeat', [\App\Http\Controllers\Api\ActivationController::class, 'heartbeat']);
});

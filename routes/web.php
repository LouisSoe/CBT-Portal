<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExamUrlController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes — CBT Edupongo Portal
|--------------------------------------------------------------------------
|
| Portal khusus GURU. Sisi siswa (input token, buka ujian) ditangani oleh
| aplikasi Flutter melalui route API di routes/api.php.
|
*/

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
})->name('home');

// --- Autentikasi ------------------------------------------------------------
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
});

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

// --- Area guru --------------------------------------------------------------
Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Modul URL Ujian (per guru)
    Route::post('/ujian/nonaktifkan', [ExamUrlController::class, 'deactivate'])
        ->name('exam-urls.deactivate');

    Route::post('/ujian/{exam_url}/aktifkan', [ExamUrlController::class, 'activate'])
        ->name('exam-urls.activate');

    Route::resource('/ujian', ExamUrlController::class)
        ->parameters(['ujian' => 'exam_url'])
        ->except(['show'])
        ->names('exam-urls');
});

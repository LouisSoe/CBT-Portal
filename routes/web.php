<?php

use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\Admin;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExamUrlController;
use App\Http\Controllers\MonitoringController;
use App\Http\Controllers\SubscriptionController;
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

// --- Webhook Midtrans (publik, dikecualikan dari CSRF) ----------------------
Route::post('/midtrans/webhook', [SubscriptionController::class, 'webhook'])
    ->name('midtrans.webhook');

// --- Autentikasi ------------------------------------------------------------
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');

    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])
        ->middleware('throttle:6,1')
        ->name('register.attempt');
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

    // Modul Langganan & Token Kelas
    Route::get('/paket', [SubscriptionController::class, 'plans'])->name('plans.index');
    Route::get('/paket/{plan}/beli', [SubscriptionController::class, 'checkout'])->name('subscriptions.checkout');
    Route::post('/paket/{plan}/beli', [SubscriptionController::class, 'store'])->name('subscriptions.store');

    Route::get('/token', [SubscriptionController::class, 'index'])->name('subscriptions.index');
    Route::get('/pesanan/{orderId}', [SubscriptionController::class, 'show'])->name('subscriptions.show');
    Route::post('/pesanan/{orderId}/cek', [SubscriptionController::class, 'checkStatus'])->name('subscriptions.check-status');

    // Modul Monitoring Ujian
    Route::get('/monitoring', [MonitoringController::class, 'index'])->name('monitoring.index');
    Route::get('/monitoring/feed', [MonitoringController::class, 'feed'])->name('monitoring.feed');
    Route::post('/monitoring/sesi/{session}/akhiri', [MonitoringController::class, 'endSession'])->name('monitoring.end-session');
    Route::post('/monitoring/akhiri-semua', [MonitoringController::class, 'endAll'])->name('monitoring.end-all');

    // Log Aktivitas
    Route::get('/log-aktivitas', [ActivityLogController::class, 'index'])->name('activity-logs.index');
});

// --- Area Admin -------------------------------------------------------------
Route::middleware(['auth', 'admin'])->prefix('admin')->as('admin.')->group(function () {
    Route::get('/', [Admin\DashboardController::class, 'index'])->name('dashboard');

    // Manajemen Guru
    Route::post('/guru/{guru}/aktifkan', [Admin\UserController::class, 'activate'])
        ->name('users.activate');
    Route::post('/guru/{guru}/nonaktifkan', [Admin\UserController::class, 'deactivate'])
        ->name('users.deactivate');
    Route::resource('guru', Admin\UserController::class)
        ->parameters(['guru' => 'guru'])
        ->except(['show', 'destroy'])
        ->names('users');

    // Kelola Paket Langganan
    Route::resource('paket', Admin\PlanOptionController::class)
        ->parameters(['paket' => 'paket'])
        ->except(['show'])
        ->names('plans');

    // Riwayat Token & Transaksi
    Route::get('/token', [Admin\SubscriptionController::class, 'index'])
        ->name('subscriptions.index');
    Route::post('/token/{subscription}/batalkan', [Admin\SubscriptionController::class, 'cancel'])
        ->name('subscriptions.cancel');
});

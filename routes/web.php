<?php

use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\Admin;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExamUrlController;
use App\Http\Controllers\MonitoringController;
use App\Http\Controllers\ScheduleController;
use App\Http\Controllers\SchoolAdmin;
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
    if (! auth()->check()) {
        return redirect()->route('login');
    }

    $user = auth()->user();

    if ($user->isAdmin()) {
        return redirect()->route('admin.dashboard');
    }

    if ($user->isSchoolAdmin()) {
        return redirect()->route('school.dashboard');
    }

    return redirect()->route('dashboard');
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

    // Modul Jadwal Ujian (Kalender)
    Route::get('/jadwal', [ScheduleController::class, 'index'])->name('schedules.index');

    // Modul Langganan & Token Kelas
    Route::get('/paket', [SubscriptionController::class, 'plans'])->name('plans.index');
    Route::get('/paket/{plan}/beli', [SubscriptionController::class, 'checkout'])->name('subscriptions.checkout');
    Route::post('/paket/{plan}/beli', [SubscriptionController::class, 'store'])->name('subscriptions.store');

    Route::get('/token', [SubscriptionController::class, 'index'])->name('subscriptions.index');
    Route::post('/token/pelanggaran/generate', [SubscriptionController::class, 'generateViolationToken'])->name('subscriptions.generate-violation');
    Route::post('/token/keluar/generate', [SubscriptionController::class, 'generateExitToken'])->name('subscriptions.generate-exit');
    Route::get('/token/proctor-status', [SubscriptionController::class, 'proctorTokenStatus'])->name('subscriptions.proctor-status');
    Route::post('/token/{subscription}/pasangkan-ujian', [SubscriptionController::class, 'assignExam'])->name('subscriptions.assign-exam');
    Route::post('/token/{subscription}/jadwalkan', [SubscriptionController::class, 'updateSchedule'])->name('subscriptions.update-schedule');
    Route::post('/token/{subscription}/darurat-perpanjang', [SubscriptionController::class, 'extendEmergency'])->name('subscriptions.extend-emergency');
    Route::post('/token/{subscription}/addons', [SubscriptionController::class, 'purchaseAddon'])->name('subscriptions.purchase-addon');
    Route::get('/topup/{orderId}', [SubscriptionController::class, 'showAddon'])->name('subscriptions.addons.show');
    Route::post('/topup/{orderId}/cek', [SubscriptionController::class, 'checkAddonStatus'])->name('subscriptions.addons.check-status');
    Route::get('/pesanan/{orderId}', [SubscriptionController::class, 'show'])->name('subscriptions.show');
    Route::post('/pesanan/{orderId}/cek', [SubscriptionController::class, 'checkStatus'])->name('subscriptions.check-status');

    // Modul Monitoring Ujian
    Route::get('/monitoring', [MonitoringController::class, 'index'])->name('monitoring.index');
    Route::get('/monitoring/feed', [MonitoringController::class, 'feed'])->name('monitoring.feed');
    Route::post('/monitoring/sesi/{session}/akhiri', [MonitoringController::class, 'endSession'])->name('monitoring.end-session');
    Route::post('/monitoring/sesi/{session}/buka-blokir', [MonitoringController::class, 'unblock'])->name('monitoring.unblock');
    Route::post('/monitoring/akhiri-semua', [MonitoringController::class, 'endAll'])->name('monitoring.end-all');
    Route::post('/monitoring/token/pelanggaran/generate', [MonitoringController::class, 'generateViolationToken'])->name('monitoring.generate-violation');
    Route::post('/monitoring/token/keluar/generate', [MonitoringController::class, 'generateExitToken'])->name('monitoring.generate-exit');
    Route::get('/monitoring/token/proctor-status', [MonitoringController::class, 'proctorTokenStatus'])->name('monitoring.proctor-status');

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
    Route::post('/token/{subscription}/override', [Admin\SubscriptionController::class, 'override'])
        ->name('subscriptions.override');

    // Kampanye Promosi / Event Marketing
    Route::patch('/campaigns/{campaign}/toggle', [Admin\CampaignController::class, 'toggle'])
        ->name('campaigns.toggle');
    Route::resource('campaigns', Admin\CampaignController::class)
        ->names('campaigns');
});

// --- Area Admin Sekolah -----------------------------------------------------
Route::middleware(['auth', 'school_admin'])->prefix('school')->as('school.')->group(function () {
    Route::get('/', SchoolAdmin\DashboardController::class)->name('dashboard');

    // Manajemen Guru Sekolah
    Route::post('/teachers/{teacher}/activate', [SchoolAdmin\TeacherController::class, 'activate'])
        ->name('teachers.activate');
    Route::post('/teachers/{teacher}/deactivate', [SchoolAdmin\TeacherController::class, 'deactivate'])
        ->name('teachers.deactivate');
    Route::patch('/teachers/{teacher}/toggle', [SchoolAdmin\TeacherController::class, 'toggle'])
        ->name('teachers.toggle');
    Route::resource('teachers', SchoolAdmin\TeacherController::class)
        ->except(['show', 'destroy'])
        ->parameters(['teachers' => 'teacher']);

    // Bank URL Ujian Sekolah
    Route::resource('exam-urls', SchoolAdmin\ExamUrlController::class)
        ->except(['show'])
        ->parameters(['exam-urls' => 'exam_url']);

    // Jadwal Ujian Sekolah (Kalender)
    Route::get('/jadwal', [SchoolAdmin\ScheduleController::class, 'index'])->name('schedules.index');

    // Langganan & Token Sekolah
    Route::get('/token', [SchoolAdmin\SubscriptionController::class, 'index'])->name('subscriptions.index');
    Route::post('/token/{subscription}/assign', [SchoolAdmin\SubscriptionController::class, 'assign'])->name('subscriptions.assign');
    Route::post('/token/{subscription}/override', [SchoolAdmin\SubscriptionController::class, 'override'])->name('subscriptions.override');
    Route::get('/paket', [SchoolAdmin\SubscriptionController::class, 'plans'])->name('subscriptions.plans');
    Route::get('/paket/{plan}/beli', [SchoolAdmin\SubscriptionController::class, 'checkout'])->name('subscriptions.checkout');
    Route::post('/paket/{plan}/beli', [SchoolAdmin\SubscriptionController::class, 'store'])->name('subscriptions.store');
    Route::get('/pesanan/{orderId}', [SchoolAdmin\SubscriptionController::class, 'show'])->name('subscriptions.show');
    Route::post('/pesanan/{orderId}/cek', [SchoolAdmin\SubscriptionController::class, 'checkStatus'])->name('subscriptions.check-status');

    // Monitoring Terpusat Sekolah
    Route::get('/monitoring', [SchoolAdmin\MonitoringController::class, 'index'])->name('monitoring.index');
    Route::get('/monitoring/feed', [SchoolAdmin\MonitoringController::class, 'feed'])->name('monitoring.feed');
    Route::post('/monitoring/session/{session}/end', [SchoolAdmin\MonitoringController::class, 'endSession'])->name('monitoring.end-session');
    Route::post('/monitoring/session/{session}/unblock', [SchoolAdmin\MonitoringController::class, 'unblock'])->name('monitoring.unblock');
    Route::post('/monitoring/end-all', [SchoolAdmin\MonitoringController::class, 'endAll'])->name('monitoring.end-all');
    Route::post('/monitoring/token/pelanggaran/generate', [SchoolAdmin\MonitoringController::class, 'generateViolationToken'])->name('monitoring.generate-violation');
    Route::post('/monitoring/token/keluar/generate', [SchoolAdmin\MonitoringController::class, 'generateExitToken'])->name('monitoring.generate-exit');
    Route::get('/monitoring/token/proctor-status', [SchoolAdmin\MonitoringController::class, 'proctorTokenStatus'])->name('monitoring.proctor-status');

    // Laporan & Export Kehadiran
    Route::get('/reports/attendance/export', [SchoolAdmin\ReportController::class, 'exportAttendance'])
        ->name('reports.attendance.export');
});

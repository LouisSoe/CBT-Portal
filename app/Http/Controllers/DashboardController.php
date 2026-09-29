<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

/**
 * Dashboard guru. Implementasi ringkasan lengkap dikerjakan pada tahap
 * "Monitoring + Log Aktivitas"; saat ini hanya menampilkan halaman dasar.
 */
class DashboardController extends Controller
{
    public function index(): View
    {
        return view('dashboard.index', [
            'user' => auth()->user(),
        ]);
    }
}

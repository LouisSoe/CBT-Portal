<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AdminService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private readonly AdminService $adminService,
    ) {}

    public function index(Request $request): View
    {
        return view('admin.dashboard', [
            'admin' => $request->user(),
            'stats' => $this->adminService->stats(),
        ]);
    }
}

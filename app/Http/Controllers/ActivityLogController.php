<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ActivityLogController extends Controller
{
    /**
     * Riwayat aksi guru, terbaru lebih dulu.
     */
    public function index(Request $request): View
    {
        $logs = ActivityLog::query()
            ->where('user_id', $request->user()->id)
            ->latest('id')
            ->paginate(30);

        return view('activity-logs.index', [
            'logs' => $logs,
        ]);
    }
}

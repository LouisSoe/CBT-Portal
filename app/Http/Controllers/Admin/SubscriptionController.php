<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PlanOption;
use App\Models\Subscription;
use App\Services\AdminService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SubscriptionController extends Controller
{
    public function __construct(
        private readonly AdminService $adminService,
    ) {}

    public function index(Request $request): View
    {
        $subscriptions = $this->adminService->subscriptionsFor($request->only([
            'status',
            'plan_option_id',
            'user_id',
            'search',
        ]));

        $plans = PlanOption::query()->orderBy('name')->get();

        return view('admin.subscriptions.index', [
            'subscriptions' => $subscriptions,
            'plans' => $plans,
            'filters' => $request->only(['status', 'plan_option_id', 'user_id', 'search']),
        ]);
    }

    public function cancel(Request $request, Subscription $subscription): RedirectResponse
    {
        $this->adminService->cancelSubscription($subscription, $request->user());

        return back()->with('success', "Pesanan token #{$subscription->order_id} berhasil dibatalkan.");
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PlanOptionRequest;
use App\Models\ActivityLog;
use App\Models\PlanOption;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PlanOptionController extends Controller
{
    public function index(): View
    {
        $plans = PlanOption::query()
            ->withCount('subscriptions')
            ->orderBy('price')
            ->get();

        return view('admin.plans.index', [
            'plans' => $plans,
        ]);
    }

    public function create(): View
    {
        return view('admin.plans.create');
    }

    public function store(PlanOptionRequest $request): RedirectResponse
    {
        $plan = PlanOption::create($request->validated());

        ActivityLog::create([
            'user_id' => $request->user()->id,
            'action_type' => 'admin_create_plan',
            'description' => "Admin \"{$request->user()->full_name}\" membuat paket langganan baru: \"{$plan->name}\".",
            'subject_type' => PlanOption::class,
            'subject_id' => $plan->id,
        ]);

        return redirect()
            ->route('admin.plans.index')
            ->with('success', "Paket \"{$plan->name}\" berhasil ditambahkan.");
    }

    public function edit(PlanOption $paket): View
    {
        return view('admin.plans.edit', [
            'plan' => $paket,
        ]);
    }

    public function update(PlanOptionRequest $request, PlanOption $paket): RedirectResponse
    {
        $paket->update($request->validated());

        ActivityLog::create([
            'user_id' => $request->user()->id,
            'action_type' => 'admin_update_plan',
            'description' => "Admin \"{$request->user()->full_name}\" memperbarui paket langganan: \"{$paket->name}\".",
            'subject_type' => PlanOption::class,
            'subject_id' => $paket->id,
        ]);

        return redirect()
            ->route('admin.plans.index')
            ->with('success', "Paket \"{$paket->name}\" berhasil diperbarui.");
    }

    public function destroy(Request $request, PlanOption $paket): RedirectResponse
    {
        if ($paket->subscriptions()->exists()) {
            return back()->with('error', "Paket \"{$paket->name}\" tidak dapat dihapus karena sudah memiliki riwayat transaksi/token. Anda dapat mengubah statusnya menjadi nonaktif.");
        }

        $namaPaket = $paket->name;
        $planId = $paket->id;
        $paket->delete();

        ActivityLog::create([
            'user_id' => $request->user()->id,
            'action_type' => 'admin_delete_plan',
            'description' => "Admin \"{$request->user()->full_name}\" menghapus paket langganan: \"{$namaPaket}\".",
            'subject_type' => PlanOption::class,
            'subject_id' => $planId,
        ]);

        return redirect()
            ->route('admin.plans.index')
            ->with('success', "Paket \"{$namaPaket}\" berhasil dihapus.");
    }
}

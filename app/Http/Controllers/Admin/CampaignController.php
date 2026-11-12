<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CampaignRequest;
use App\Models\ActivityLog;
use App\Models\PromotionalCampaign;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class CampaignController extends Controller
{
    public function index(): View
    {
        $campaigns = PromotionalCampaign::query()
            ->orderByDesc('id')
            ->get();

        return view('admin.campaigns.index', [
            'campaigns' => $campaigns,
        ]);
    }

    public function create(): View
    {
        return view('admin.campaigns.create');
    }

    public function store(CampaignRequest $request): RedirectResponse
    {
        $campaign = PromotionalCampaign::create($request->validated());

        ActivityLog::create([
            'user_id' => $request->user()->id,
            'action_type' => 'admin_create_campaign',
            'description' => "Admin \"{$request->user()->full_name}\" membuat kampanye promosi baru: \"{$campaign->name}\" ({$campaign->code}).",
            'subject_type' => PromotionalCampaign::class,
            'subject_id' => $campaign->id,
        ]);

        return redirect()
            ->route('admin.campaigns.index')
            ->with('success', "Kampanye promosi \"{$campaign->name}\" berhasil dibuat.");
    }

    public function edit(PromotionalCampaign $campaign): View
    {
        return view('admin.campaigns.edit', [
            'campaign' => $campaign,
        ]);
    }

    public function update(CampaignRequest $request, PromotionalCampaign $campaign): RedirectResponse
    {
        $campaign->update($request->validated());

        ActivityLog::create([
            'user_id' => $request->user()->id,
            'action_type' => 'admin_update_campaign',
            'description' => "Admin \"{$request->user()->full_name}\" memperbarui kampanye promosi: \"{$campaign->name}\".",
            'subject_type' => PromotionalCampaign::class,
            'subject_id' => $campaign->id,
        ]);

        return redirect()
            ->route('admin.campaigns.index')
            ->with('success', "Kampanye promosi \"{$campaign->name}\" berhasil diperbarui.");
    }

    public function toggle(PromotionalCampaign $campaign): RedirectResponse
    {
        $campaign->update([
            'is_active' => ! $campaign->is_active,
        ]);

        $statusStr = $campaign->is_active ? 'diaktifkan' : 'dinonaktifkan';

        ActivityLog::create([
            'user_id' => auth()->id(),
            'action_type' => 'admin_toggle_campaign',
            'description' => 'Admin "'.auth()->user()->full_name."\" mengubah status kampanye \"{$campaign->name}\" menjadi {$statusStr}.",
            'subject_type' => PromotionalCampaign::class,
            'subject_id' => $campaign->id,
        ]);

        return back()->with('success', "Status kampanye \"{$campaign->name}\" berhasil {$statusStr}.");
    }

    public function destroy(PromotionalCampaign $campaign): RedirectResponse
    {
        if ($campaign->claimed_count > 0) {
            $campaign->update(['is_active' => false]);

            return back()->with('success', "Kampanye \"{$campaign->name}\" sudah memiliki klaim ({$campaign->claimed_count} guru), statusnya otomatis dinonaktifkan.");
        }

        $nama = $campaign->name;
        $campaignId = $campaign->id;
        $campaign->delete();

        ActivityLog::create([
            'user_id' => auth()->id(),
            'action_type' => 'admin_delete_campaign',
            'description' => 'Admin "'.auth()->user()->full_name."\" menghapus kampanye promosi \"{$nama}\".",
            'subject_type' => PromotionalCampaign::class,
            'subject_id' => $campaignId,
        ]);

        return redirect()
            ->route('admin.campaigns.index')
            ->with('success', "Kampanye \"{$nama}\" berhasil dihapus.");
    }
}

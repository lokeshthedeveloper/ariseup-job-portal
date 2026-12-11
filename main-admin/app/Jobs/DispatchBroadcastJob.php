<?php

namespace App\Jobs;

use App\Models\ActivityLog;
use App\Models\BroadcastCampaign;
use App\Models\CompanyEmployee;
use App\Models\Employer;
use App\Models\ReferralPartner;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class DispatchBroadcastJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(public readonly int $campaignId)
    {
    }

    public function handle(): void
    {
        $campaign = BroadcastCampaign::find($this->campaignId);
        if (!$campaign) {
            return;
        }

        $companyId = $campaign->company_id;
        $count = match ($campaign->target_audience) {
            'employees' => $companyId
                ? CompanyEmployee::where('company_id', $companyId)->where('status', CompanyEmployee::STATUS_ACTIVE)->count()
                : \App\Models\Employee::count(),
            'employers' => Employer::when($companyId, fn ($q) => $q->where('company_id', $companyId))
                ->where('is_active', true)->count(),
            'referrals' => ReferralPartner::when($companyId, fn ($q) => $q->where('company_id', $companyId))
                ->where('is_active', true)->count(),
            default => Employer::when($companyId, fn ($q) => $q->where('company_id', $companyId))
                ->where('is_active', true)->count()
                + ($companyId
                    ? CompanyEmployee::where('company_id', $companyId)->where('status', CompanyEmployee::STATUS_ACTIVE)->count()
                    : \App\Models\Employee::count()),
        };

        $campaign->update([
            'status' => 'sent',
            'sent_at' => now(),
            'sent_count' => $count,
        ]);

        ActivityLog::record('broadcast.dispatched_via_queue', null, $campaign, $companyId, [
            'sent_count' => $count,
        ]);
    }
}

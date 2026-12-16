<?php

namespace App\Services;

use App\Models\Company;
use App\Models\HyperlocalJobPick;
use App\Models\JobPosting;
use App\Models\JobTrackingSession;
use App\Models\LocationPing;
use App\Models\SeekerServiceProfile;
use App\Models\ServiceCategory;
use App\Models\ServiceContactRequest;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

class HyperlocalService
{
    public function isHyperlocalEnabled(Company $company): bool
    {
        return in_array($company->portal_mode, [Company::PORTAL_MODE_HYPERLOCAL, Company::PORTAL_MODE_HYBRID], true);
    }

    public function haversineKm(?float $lat1, ?float $lon1, ?float $lat2, ?float $lon2): ?float
    {
        if ($lat1 === null || $lon1 === null || $lat2 === null || $lon2 === null) {
            return null;
        }

        $earthRadius = 6371.0;
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);
        $a = sin($dLat / 2) * sin($dLat / 2)
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon / 2) * sin($dLon / 2);

        return round(2 * $earthRadius * asin(min(1.0, sqrt($a))), 2);
    }

    public function discoverHelpers(
        Company $company,
        ?int $categoryId = null,
        ?float $lat = null,
        ?float $lng = null,
        ?float $radiusKm = null,
        bool $availableOnly = false,
        ?string $nowTime = null,
        ?Model $viewer = null,
    ): Collection {
        $categoryIds = [];
        if ($categoryId !== null) {
            $childIds = ServiceCategory::where('parent_id', $categoryId)->pluck('id')->all();
            $categoryIds = array_merge([$categoryId], $childIds);
        }

        $profiles = SeekerServiceProfile::query()
            ->where('company_id', $company->id)
            ->with(['employee:id,fullname,mobile_number,email', 'primaryCategory:id,name_en,name_hi,slug'])
            ->when(! empty($categoryIds), fn ($q) => $q->whereIn('primary_category_id', $categoryIds))
            ->when($availableOnly, fn ($q) => $q->where('is_available_now', true))
            ->get();

        $acceptedByProfile = [];
        $pendingByProfile = [];
        if ($viewer) {
            $reqs = ServiceContactRequest::where('company_id', $company->id)
                ->where('sender_type', $viewer->getMorphClass())
                ->where('sender_id', $viewer->getKey())
                ->get();
            foreach ($reqs as $r) {
                if ($r->status === ServiceContactRequest::STATUS_ACCEPTED) {
                    $acceptedByProfile[$r->seeker_service_profile_id] = true;
                } elseif ($r->status === ServiceContactRequest::STATUS_PENDING) {
                    $pendingByProfile[$r->seeker_service_profile_id] = true;
                }
            }
        }

        $items = $profiles->map(function (SeekerServiceProfile $profile) use ($lat, $lng, $nowTime, $acceptedByProfile, $pendingByProfile) {
            $distanceKm = $this->haversineKm($lat, $lng, $profile->latitude, $profile->longitude);
            $withinShift = $profile->isWithinShiftWindow($nowTime);
            $isAvailableRightNow = (bool) $profile->is_available_now && $withinShift;
            $isPrivate = $profile->profile_visibility === 'private';

            $needsRequest = $isPrivate || ! $withinShift;
            $hasAcceptedRequest = ! empty($acceptedByProfile[$profile->id]);
            $contactUnlocked = ! $needsRequest || $hasAcceptedRequest;

            return [
                'id' => $profile->id,
                'employee_id' => $profile->employee_id,
                'display_name' => $isPrivate && ! $hasAcceptedRequest
                    ? 'Verified Helper #'.$profile->id
                    : ($profile->employee?->fullname ?: 'Service Helper #'.$profile->id),
                'phone' => $contactUnlocked ? $profile->employee?->mobile_number : null,
                'contact_locked' => ! $contactUnlocked,
                'lock_reason' => ! $contactUnlocked ? ($isPrivate ? 'private_profile' : 'after_hours') : null,
                'request_pending' => ! empty($pendingByProfile[$profile->id]),
                'profile_visibility' => $profile->profile_visibility,
                'category' => $profile->primaryCategory ? [
                    'id' => $profile->primaryCategory->id,
                    'name_en' => $profile->primaryCategory->name_en,
                    'name_hi' => $profile->primaryCategory->name_hi,
                ] : null,
                'rate_type' => $profile->rate_type,
                'rate_amount' => (float) $profile->rate_amount,
                'currency' => $profile->currency,
                'work_start_time' => $profile->work_start_time,
                'work_end_time' => $profile->work_end_time,
                'is_available_now' => (bool) $profile->is_available_now,
                'within_shift_window' => $withinShift,
                'live_available' => $isAvailableRightNow,
                'locality_text' => $profile->locality_text,
                'latitude' => $profile->latitude,
                'longitude' => $profile->longitude,
                'service_radius_km' => $profile->service_radius_km,
                'distance_km' => $distanceKm,
                'skills_text' => $profile->skills_text,
                'bio_en' => $profile->bio_en,
                'bio_hi' => $profile->bio_hi,
                'qr_code_token' => $profile->qr_code_token,
            ];
        });

        if ($radiusKm !== null && $lat !== null && $lng !== null) {
            $items = $items->filter(fn ($row) => $row['distance_km'] !== null && $row['distance_km'] <= $radiusKm);
        }

        if ($availableOnly) {
            $items = $items->filter(fn ($row) => $row['live_available']);
        }

        if ($lat !== null && $lng !== null) {
            $items = $items->sortBy(fn ($row) => $row['distance_km'] ?? 999999);
        }

        return $items->values();
    }

    public function pickJob(Company $company, int $seekerEmployeeId, int $jobPostingId): HyperlocalJobPick
    {
        $job = JobPosting::where('company_id', $company->id)->active()->findOrFail($jobPostingId);

        $pick = HyperlocalJobPick::firstOrCreate(
            [
                'company_id' => $company->id,
                'job_posting_id' => $job->id,
                'seeker_employee_id' => $seekerEmployeeId,
            ],
            [
                'status' => 'picked',
                'picked_at' => now(),
            ]
        );

        JobTrackingSession::firstOrCreate(
            [
                'company_id' => $company->id,
                'hyperlocal_job_pick_id' => $pick->id,
                'seeker_employee_id' => $seekerEmployeeId,
            ],
            [
                'is_active' => true,
                'started_at' => now(),
            ]
        );

        return $pick->load(['jobPosting:id,title,title_hi,location_text,salary_min,salary_max,salary_type', 'trackingSession']);
    }

    public function recordGpsPing(Company $company, int $seekerEmployeeId, int $pickId, float $lat, float $lng): LocationPing
    {
        $pick = HyperlocalJobPick::where('company_id', $company->id)
            ->where('seeker_employee_id', $seekerEmployeeId)
            ->whereIn('status', ['picked', 'in_progress'])
            ->findOrFail($pickId);

        $session = JobTrackingSession::firstOrCreate(
            [
                'company_id' => $company->id,
                'hyperlocal_job_pick_id' => $pick->id,
                'seeker_employee_id' => $seekerEmployeeId,
            ],
            [
                'is_active' => true,
                'started_at' => now(),
            ]
        );

        $session->update([
            'last_latitude' => $lat,
            'last_longitude' => $lng,
            'is_active' => true,
        ]);

        return LocationPing::create([
            'job_tracking_session_id' => $session->id,
            'latitude' => $lat,
            'longitude' => $lng,
            'recorded_at' => now(),
        ]);
    }
}

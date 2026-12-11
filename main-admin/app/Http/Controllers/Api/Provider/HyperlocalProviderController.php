<?php

namespace App\Http\Controllers\Api\Provider;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Company;
use App\Models\Employer;
use App\Models\HyperlocalJobPick;
use App\Models\JobPosting;
use App\Models\SeekerServiceProfile;
use App\Models\ServiceContactRequest;
use App\Services\FeatureAuthorizationService;
use App\Services\HyperlocalService;
use App\Support\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class HyperlocalProviderController extends Controller
{
    public function __construct(
        private readonly TenantContext $tenantContext,
        private readonly HyperlocalService $hyperlocalService,
        private readonly FeatureAuthorizationService $authService,
    ) {
    }

    public function dashboard(Request $request): JsonResponse
    {
        $company = $this->tenantContext->company();
        if ($err = $this->guard($company)) {
            return $err;
        }

        /** @var Employer $employer */
        $employer = $request->user();

        $requests = ServiceContactRequest::where('company_id', $company->id)
            ->where('sender_type', $employer->getMorphClass())
            ->where('sender_id', $employer->id)
            ->with(['targetEmployee:id,fullname,mobile_number', 'serviceProfile.primaryCategory:id,name_en,name_hi'])
            ->latest('id')
            ->get()
            ->map(function (ServiceContactRequest $r) {
                $accepted = $r->status === ServiceContactRequest::STATUS_ACCEPTED;
                return [
                    'id' => $r->id,
                    'request_kind' => $r->request_kind,
                    'reason' => $r->reason,
                    'status' => $r->status,
                    'message' => $r->message,
                    'helper_name' => $accepted || $r->serviceProfile?->profile_visibility === 'public'
                        ? $r->targetEmployee?->fullname
                        : 'Verified Helper #' . $r->seeker_service_profile_id,
                    'helper_phone' => $accepted ? $r->targetEmployee?->mobile_number : null,
                    'category' => $r->serviceProfile?->primaryCategory,
                    'created_at' => $r->created_at?->toIso8601String(),
                ];
            });

        $activePicks = HyperlocalJobPick::where('company_id', $company->id)
            ->whereHas('jobPosting', fn ($q) => $q->where('employer_id', $employer->rootEmployerId()))
            ->with(['seeker:id,fullname,mobile_number', 'jobPosting:id,title,title_hi,location_text', 'trackingSession'])
            ->latest('id')
            ->get();

        return response()->json([
            'success' => true,
            'data' => [
                'requests' => $requests,
                'active_picks' => $activePicks,
            ],
        ]);
    }

    public function sendContactRequest(Request $request): JsonResponse
    {
        $company = $this->tenantContext->company();
        if ($err = $this->guard($company)) {
            return $err;
        }

        $validated = $request->validate([
            'seeker_service_profile_id' => 'required|integer',
            'request_kind' => 'nullable|in:connect,contact',
            'message' => 'nullable|string|max:1000',
        ]);

        $profile = SeekerServiceProfile::where('company_id', $company->id)
            ->findOrFail((int) $validated['seeker_service_profile_id']);

        /** @var Employer $employer */
        $employer = $request->user();

        $reason = $profile->profile_visibility === 'private'
            ? 'private_profile'
            : (!$profile->isWithinShiftWindow() ? 'after_hours' : 'direct_booking');

        $req = ServiceContactRequest::create([
            'company_id' => $company->id,
            'sender_type' => $employer->getMorphClass(),
            'sender_id' => $employer->id,
            'target_employee_id' => $profile->employee_id,
            'seeker_service_profile_id' => $profile->id,
            'request_kind' => $validated['request_kind'] ?: ($reason === 'direct_booking' ? 'connect' : 'contact'),
            'reason' => $reason,
            'message' => $validated['message'] ?? null,
            'status' => ServiceContactRequest::STATUS_PENDING,
        ]);

        ActivityLog::record('hyperlocal.contact_requested', $employer, $req, $company->id, ['reason' => $reason], $request);

        return response()->json([
            'success' => true,
            'message' => $req->request_kind === 'contact'
                ? 'Request to Contact sent. Phone unlocks once accepted.'
                : 'Request to Connect sent.',
            'data' => $req,
        ], 201);
    }

    public function storeQuickJob(Request $request): JsonResponse
    {
        $company = $this->tenantContext->company();
        if ($err = $this->guard($company)) {
            return $err;
        }

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'title_hi' => 'nullable|string|max:255',
            'location_text' => 'required|string|max:255',
            'salary_min' => 'nullable|numeric|min:0',
            'salary_type' => 'nullable|in:hourly,daily,monthly',
            'description' => 'required|string|max:3000',
        ]);

        /** @var Employer $employer */
        $employer = $request->user();
        $job = JobPosting::create([
            'company_id' => $company->id,
            'employer_id' => $employer->rootEmployerId(),
            'created_by_type' => 'Employer',
            'created_by_id' => $employer->id,
            'display_company_name' => $employer->company_name ?: $employer->fullname,
            'title' => $validated['title'],
            'title_hi' => $validated['title_hi'] ?? null,
            'slug' => Str::slug($validated['title']) . '-' . strtolower(Str::random(6)),
            'posting_tier' => 'free',
            'employment_type' => 'walk_in',
            'work_mode' => 'office',
            'salary_type' => $validated['salary_type'] ?? 'daily',
            'salary_min' => $validated['salary_min'] ?? null,
            'currency' => 'INR',
            'location_text' => $validated['location_text'],
            'description' => $validated['description'],
            'status' => 'active',
            'published_at' => now(),
        ]);

        return response()->json(['success' => true, 'data' => $job], 201);
    }

    public function pickTracking(Request $request, int $pickId): JsonResponse
    {
        $company = $this->tenantContext->company();
        if ($err = $this->guard($company)) {
            return $err;
        }

        /** @var Employer $employer */
        $employer = $request->user();
        $pick = HyperlocalJobPick::where('company_id', $company->id)
            ->whereHas('jobPosting', fn ($q) => $q->where('employer_id', $employer->rootEmployerId()))
            ->with(['trackingSession.pings' => fn ($p) => $p->limit(25), 'seeker:id,fullname'])
            ->findOrFail($pickId);

        return response()->json([
            'success' => true,
            'data' => $pick,
        ]);
    }

    private function guard(?Company $company): ?JsonResponse
    {
        if (!$company || !$this->hyperlocalService->isHyperlocalEnabled($company)) {
            return response()->json(['success' => false, 'message' => 'Hyperlocal mode is disabled on this portal.'], 403);
        }

        if (!$this->authService->isFeatureEnabledForCompany($company->id, 'hyperlocal_services')) {
            return response()->json(['success' => false, 'message' => 'Hyperlocal feature is locked by portal plan.'], 403);
        }

        return null;
    }
}

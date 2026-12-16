<?php

namespace App\Http\Controllers\Api\Seeker;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Company;
use App\Models\ContactInvite;
use App\Models\Employee;
use App\Models\HyperlocalJobPick;
use App\Models\JobTrackingSession;
use App\Models\SeekerServiceProfile;
use App\Models\ServiceContactRequest;
use App\Models\WorkReel;
use App\Services\FeatureAuthorizationService;
use App\Services\HyperlocalService;
use App\Support\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class HyperlocalSeekerController extends Controller
{
    public function __construct(
        private readonly TenantContext $tenantContext,
        private readonly HyperlocalService $hyperlocalService,
        private readonly FeatureAuthorizationService $authService,
    ) {}

    public function profile(Request $request): JsonResponse
    {
        $company = $this->tenantContext->company();
        if ($err = $this->guard($company)) {
            return $err;
        }

        /** @var Employee $employee */
        $employee = $request->user();
        $profile = SeekerServiceProfile::firstOrCreate(
            ['company_id' => $company->id, 'employee_id' => $employee->id],
            [
                'qr_code_token' => 'QR-'.strtoupper(Str::random(10)),
                'preferred_locale' => 'en',
                'rate_type' => 'daily',
                'rate_amount' => 500,
                'currency' => 'INR',
                'work_start_time' => '09:00',
                'work_end_time' => '19:00',
                'service_radius_km' => 10,
            ]
        );

        return response()->json([
            'success' => true,
            'data' => $profile->load('primaryCategory:id,name_en,name_hi'),
        ]);
    }

    public function upsertProfile(Request $request): JsonResponse
    {
        $company = $this->tenantContext->company();
        if ($err = $this->guard($company)) {
            return $err;
        }

        $validated = $request->validate([
            'primary_category_id' => 'nullable|exists:service_categories,id',
            'rate_type' => 'required|in:hourly,daily,monthly',
            'rate_amount' => 'required|numeric|min:0',
            'work_start_time' => 'required|string|max:10',
            'work_end_time' => 'required|string|max:10',
            'is_available_now' => 'boolean',
            'profile_visibility' => 'required|in:public,private',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
            'locality_text' => 'nullable|string|max:255',
            'service_radius_km' => 'integer|min:1|max:100',
            'preferred_locale' => 'in:en,hi',
            'skills_text' => 'nullable|string|max:500',
            'bio_en' => 'nullable|string|max:1500',
            'bio_hi' => 'nullable|string|max:1500',
        ]);

        /** @var Employee $employee */
        $employee = $request->user();

        $existing = SeekerServiceProfile::where('company_id', $company->id)
            ->where('employee_id', $employee->id)
            ->first();

        $profile = SeekerServiceProfile::updateOrCreate(
            ['company_id' => $company->id, 'employee_id' => $employee->id],
            array_merge($validated, [
                'qr_code_token' => $existing?->qr_code_token ?: ('QR-'.strtoupper(Str::random(10))),
                'is_available_now' => $request->boolean('is_available_now', true),
            ])
        );

        return response()->json([
            'success' => true,
            'message' => 'Service helper profile saved.',
            'data' => $profile->fresh('primaryCategory:id,name_en,name_hi'),
        ]);
    }

    public function picks(Request $request): JsonResponse
    {
        $company = $this->tenantContext->company();
        if ($err = $this->guard($company)) {
            return $err;
        }

        /** @var Employee $employee */
        $employee = $request->user();
        $picks = HyperlocalJobPick::where('company_id', $company->id)
            ->where('seeker_employee_id', $employee->id)
            ->with(['jobPosting:id,title,title_hi,location_text,salary_min,salary_max,salary_type', 'trackingSession'])
            ->latest('id')
            ->get();

        return response()->json(['success' => true, 'data' => $picks]);
    }

    public function pickJob(Request $request, int $jobId): JsonResponse
    {
        $company = $this->tenantContext->company();
        if ($err = $this->guard($company)) {
            return $err;
        }

        /** @var Employee $employee */
        $employee = $request->user();
        $pick = $this->hyperlocalService->pickJob($company, $employee->id, $jobId);
        ActivityLog::record('hyperlocal.job.picked', $employee, $pick, $company->id, [], $request);

        return response()->json([
            'success' => true,
            'message' => 'Job accepted into your active tasks.',
            'data' => $pick,
        ], 201);
    }

    public function updatePickStatus(Request $request, int $pickId): JsonResponse
    {
        $company = $this->tenantContext->company();
        if ($err = $this->guard($company)) {
            return $err;
        }

        /** @var Employee $employee */
        $employee = $request->user();
        $pick = HyperlocalJobPick::where('company_id', $company->id)
            ->where('seeker_employee_id', $employee->id)
            ->findOrFail($pickId);

        $validated = $request->validate([
            'status' => 'required|in:picked,in_progress,completed,cancelled',
        ]);

        $pick->update([
            'status' => $validated['status'],
            'completed_at' => $validated['status'] === 'completed' ? now() : $pick->completed_at,
        ]);

        if (in_array($validated['status'], ['completed', 'cancelled'], true)) {
            JobTrackingSession::where('hyperlocal_job_pick_id', $pick->id)->update([
                'is_active' => false,
                'ended_at' => now(),
            ]);
        }

        return response()->json([
            'success' => true,
            'data' => $pick->fresh('trackingSession'),
        ]);
    }

    public function pingLocation(Request $request, int $pickId): JsonResponse
    {
        $company = $this->tenantContext->company();
        if ($err = $this->guard($company)) {
            return $err;
        }

        $validated = $request->validate([
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
        ]);

        /** @var Employee $employee */
        $employee = $request->user();
        $ping = $this->hyperlocalService->recordGpsPing(
            $company,
            $employee->id,
            $pickId,
            (float) $validated['latitude'],
            (float) $validated['longitude']
        );

        return response()->json([
            'success' => true,
            'data' => $ping,
        ], 201);
    }

    public function incomingRequests(Request $request): JsonResponse
    {
        $company = $this->tenantContext->company();
        if ($err = $this->guard($company)) {
            return $err;
        }

        /** @var Employee $employee */
        $employee = $request->user();
        $requests = ServiceContactRequest::where('company_id', $company->id)
            ->where('target_employee_id', $employee->id)
            ->with('sender')
            ->latest('id')
            ->get();

        return response()->json(['success' => true, 'data' => $requests]);
    }

    public function respondRequest(Request $request, int $id): JsonResponse
    {
        $company = $this->tenantContext->company();
        if ($err = $this->guard($company)) {
            return $err;
        }

        $validated = $request->validate([
            'status' => 'required|in:accepted,rejected',
        ]);

        /** @var Employee $employee */
        $employee = $request->user();
        $req = ServiceContactRequest::where('company_id', $company->id)
            ->where('target_employee_id', $employee->id)
            ->findOrFail($id);

        $req->update([
            'status' => $validated['status'],
            'responded_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Connection request updated.',
            'data' => $req->fresh(),
        ]);
    }

    public function createReel(Request $request): JsonResponse
    {
        $company = $this->tenantContext->company();
        if ($err = $this->guard($company)) {
            return $err;
        }

        $validated = $request->validate([
            'service_category_id' => 'nullable|exists:service_categories,id',
            'video_url' => 'nullable|url|max:500',
            'caption_en' => 'required|string|max:500',
            'caption_hi' => 'nullable|string|max:500',
        ]);

        /** @var Employee $employee */
        $employee = $request->user();
        $reel = WorkReel::create([
            'company_id' => $company->id,
            'author_type' => $employee->getMorphClass(),
            'author_id' => $employee->id,
            'service_category_id' => $validated['service_category_id'] ?? null,
            'video_url' => $validated['video_url'] ?? null,
            'caption_en' => $validated['caption_en'],
            'caption_hi' => $validated['caption_hi'] ?? null,
            'status' => 'active',
        ]);

        return response()->json(['success' => true, 'data' => $reel], 201);
    }

    public function invites(Request $request): JsonResponse
    {
        $company = $this->tenantContext->company();
        if ($err = $this->guard($company)) {
            return $err;
        }

        /** @var Employee $employee */
        $employee = $request->user();
        $invites = ContactInvite::where('company_id', $company->id)
            ->where('inviter_type', $employee->getMorphClass())
            ->where('inviter_id', $employee->id)
            ->latest('id')
            ->get();

        return response()->json(['success' => true, 'data' => $invites]);
    }

    public function createInvite(Request $request): JsonResponse
    {
        $company = $this->tenantContext->company();
        if ($err = $this->guard($company)) {
            return $err;
        }

        $validated = $request->validate([
            'contact_name' => 'required|string|max:120',
            'contact_phone' => 'required|string|max:30',
            'channel' => 'required|in:whatsapp,sms,qr',
        ]);

        /** @var Employee $employee */
        $employee = $request->user();
        $invite = ContactInvite::create([
            'company_id' => $company->id,
            'inviter_type' => $employee->getMorphClass(),
            'inviter_id' => $employee->id,
            'contact_name' => $validated['contact_name'],
            'contact_phone' => trim($validated['contact_phone']),
            'channel' => $validated['channel'],
            'invite_token' => 'INV-'.strtoupper(Str::random(10)),
            'status' => 'sent',
        ]);

        return response()->json(['success' => true, 'data' => $invite], 201);
    }

    private function guard(?Company $company): ?JsonResponse
    {
        if (! $company || ! $this->hyperlocalService->isHyperlocalEnabled($company)) {
            return response()->json(['success' => false, 'message' => 'Hyperlocal mode is disabled on this portal.'], 403);
        }

        if (! $this->authService->isFeatureEnabledForCompany($company->id, 'hyperlocal_services')) {
            return response()->json(['success' => false, 'message' => 'Hyperlocal feature is locked by portal plan.'], 403);
        }

        return null;
    }
}

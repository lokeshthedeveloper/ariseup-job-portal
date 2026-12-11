<?php

namespace App\Http\Controllers\Api\Employee;

use App\Http\Controllers\Controller;
use App\Models\CompanyEmployee;
use App\Models\Employee;
use App\Models\JobApplication;
use App\Models\JobPosting;
use App\Models\Resume;
use App\Models\SavedJob;
use App\Support\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __construct(private readonly TenantContext $tenantContext)
    {
    }

    /**
     * Get candidate (employee) dashboard stats and details scoped strictly to the active tenant.
     */
    public function __invoke(Request $request): JsonResponse
    {
        /** @var Employee $employee */
        $employee = $request->user();
        $company = $this->tenantContext->company();
        $token = $employee->currentAccessToken();

        $membership = CompanyEmployee::with('employeeProfile')
            ->where('company_id', $company->id)
            ->where('employee_id', $employee->id)
            ->when($token?->employee_profile_id, fn ($q, $pid) => $q->where('employee_profile_id', $pid))
            ->where('status', CompanyEmployee::STATUS_ACTIVE)
            ->first();

        $profile = $membership?->employeeProfile ?? $employee->profile;
        $completion = $profile ? $profile->calculateCompletionScore() : 10;

        $profilesList = CompanyEmployee::query()
            ->with('employeeProfile:id,headline,public_slug,profile_completion_score')
            ->where('company_id', $company->id)
            ->where('employee_id', $employee->id)
            ->where('status', CompanyEmployee::STATUS_ACTIVE)
            ->get()
            ->map(fn (CompanyEmployee $m) => [
                'employee_profile_id' => $m->employee_profile_id,
                'employee_code' => $m->employee_code,
                'headline' => $m->employeeProfile?->headline ?? 'Candidate Profile',
                'public_slug' => $m->public_slug ?? $m->employeeProfile?->public_slug,
            ]);

        $recommendedQuery = JobPosting::query()
            ->active()
            ->where('company_id', $company->id);

        if ($profile?->industry_id || $profile?->city_id) {
            $recommendedQuery->orderByRaw(
                'CASE WHEN industry_id = ? THEN 0 ELSE 1 END, CASE WHEN city_id = ? THEN 0 ELSE 1 END',
                [(int) ($profile->industry_id ?? 0), (int) ($profile->city_id ?? 0)]
            );
        }

        $recommendedJobs = (clone $recommendedQuery)
            ->orderByDesc('is_featured')
            ->orderByDesc('published_at')
            ->limit(5)
            ->get(['id', 'title', 'slug', 'display_company_name', 'employment_type', 'work_mode', 'location_text', 'salary_min', 'salary_max', 'currency', 'hide_salary']);

        $totalActiveJobsCount = JobPosting::query()->active()->where('company_id', $company->id)->count();

        $savedCount = SavedJob::where('company_id', $company->id)
            ->where('employee_id', $employee->id)
            ->when($profile?->id, fn ($q) => $q->where(fn ($s) => $s->where('employee_profile_id', $profile->id)->orWhereNull('employee_profile_id')))
            ->count();

        $resumesCount = Resume::where('company_id', $company->id)
            ->where('employee_id', $employee->id)
            ->count();

        $applicationsCount = JobApplication::where('company_id', $company->id)
            ->where('employee_id', $employee->id)
            ->when($profile?->id, fn ($q) => $q->where('employee_profile_id', $profile->id))
            ->count();

        return response()->json([
            'success' => true,
            'data' => [
                'employee' => [
                    'id' => $employee->id,
                    'company_id' => $company->id,
                    'employee_profile_id' => $profile?->id,
                    'fullname' => $employee->fullname,
                    'email' => $employee->email,
                    'mobile_number' => $employee->mobile_number,
                    'headline' => $profile?->headline,
                    'public_slug' => $profile?->public_slug ?? $membership?->public_slug,
                    'is_public_profile' => (bool) $profile?->is_public_profile,
                    'resume_file_name' => $profile?->resume_file_name,
                    'membership' => $membership ? [
                        'id' => $membership->id,
                        'employee_code' => $membership->employee_code,
                        'approval_status' => $membership->approval_status ?? CompanyEmployee::APPROVAL_APPROVED,
                        'status' => $membership->status,
                        'joined_at' => $membership->joined_at?->toIso8601String(),
                    ] : null,
                    'company' => [
                        'id' => $company->id,
                        'name' => $company->name,
                        'logo_url' => $company->logo_url,
                        'website' => $company->website,
                        'subdomain' => $company->subdomain,
                    ],
                ],
                'stats' => [
                    'profileCompletion' => $completion,
                    'recommendedJobs' => $totalActiveJobsCount,
                    'savedJobs' => $savedCount,
                    'resumesCount' => $resumesCount,
                    'applications' => $applicationsCount,
                    'activeProfilesOnPortal' => $profilesList->count(),
                ],
                'recommendedJobsList' => $recommendedJobs,
                'availableProfiles' => $profilesList,
                'allowMultipleProfiles' => (bool) $company->allow_multiple_profiles_per_contact,
                'portal' => [
                    'companyName' => $company->name,
                    'companyWebsite' => $company->website,
                    'portalMode' => $company->portal_mode,
                ],
            ],
        ]);
    }
}

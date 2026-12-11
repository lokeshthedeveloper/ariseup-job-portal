<?php

namespace App\Http\Controllers\Api\Employee;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\JobAlert;
use App\Models\JobPosting;
use App\Models\SavedJob;
use App\Support\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SavedJobAndAlertController extends Controller
{
    public function __construct(private readonly TenantContext $tenantContext)
    {
    }

    public function savedJobs(Request $request): JsonResponse
    {
        $company = $this->tenantContext->company();
        /** @var Employee $employee */
        $employee = $request->user();
        $profileId = $employee->currentAccessToken()?->employee_profile_id;

        $saved = SavedJob::query()
            ->where('company_id', $company->id)
            ->where('employee_id', $employee->id)
            ->when($profileId, fn ($q) => $q->where(fn ($s) => $s->where('employee_profile_id', $profileId)->orWhereNull('employee_profile_id')))
            ->with(['jobPosting:id,title,slug,display_company_name,employment_type,work_mode,location_text,salary_min,salary_max,currency,hide_salary,status'])
            ->latest()
            ->get();

        return response()->json([
            'success' => true,
            'data' => $saved,
        ]);
    }

    public function toggleSave(Request $request, int $jobId): JsonResponse
    {
        $company = $this->tenantContext->company();
        /** @var Employee $employee */
        $employee = $request->user();
        $profileId = $employee->currentAccessToken()?->employee_profile_id;

        JobPosting::where('company_id', $company->id)->findOrFail($jobId);

        $existing = SavedJob::where('company_id', $company->id)
            ->where('employee_id', $employee->id)
            ->when($profileId, fn ($q) => $q->where('employee_profile_id', $profileId))
            ->where('job_posting_id', $jobId)
            ->first();

        if ($existing) {
            $existing->delete();
            return response()->json([
                'success' => true,
                'saved' => false,
                'message' => 'Job removed from saved list.',
            ]);
        }

        SavedJob::create([
            'company_id' => $company->id,
            'employee_id' => $employee->id,
            'employee_profile_id' => $profileId,
            'job_posting_id' => $jobId,
        ]);

        return response()->json([
            'success' => true,
            'saved' => true,
            'message' => 'Job saved to your dashboard.',
        ], 201);
    }

    public function alerts(Request $request): JsonResponse
    {
        $company = $this->tenantContext->company();
        /** @var Employee $employee */
        $employee = $request->user();
        $profileId = $employee->currentAccessToken()?->employee_profile_id;

        $alerts = JobAlert::where('company_id', $company->id)
            ->where('employee_id', $employee->id)
            ->when($profileId, fn ($q) => $q->where(fn ($s) => $s->where('employee_profile_id', $profileId)->orWhereNull('employee_profile_id')))
            ->latest()
            ->get();

        return response()->json([
            'success' => true,
            'data' => $alerts,
        ]);
    }

    public function storeAlert(Request $request): JsonResponse
    {
        $company = $this->tenantContext->company();
        /** @var Employee $employee */
        $employee = $request->user();
        $profileId = $employee->currentAccessToken()?->employee_profile_id;

        $validated = $request->validate([
            'keywords' => 'required|string|max:200',
            'location' => 'nullable|string|max:150',
            'employment_type' => 'nullable|string|max:40',
            'salary_min' => 'nullable|numeric|min:0',
            'frequency' => 'nullable|in:daily,weekly',
        ]);

        $alert = JobAlert::create([
            'company_id' => $company->id,
            'employee_id' => $employee->id,
            'employee_profile_id' => $profileId,
            'keywords' => $validated['keywords'],
            'location' => $validated['location'] ?? null,
            'employment_type' => $validated['employment_type'] ?? null,
            'salary_min' => $validated['salary_min'] ?? null,
            'frequency' => $validated['frequency'] ?? 'weekly',
            'is_active' => true,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Job alert created.',
            'data' => $alert,
        ], 201);
    }

    public function destroyAlert(Request $request, int $id): JsonResponse
    {
        $company = $this->tenantContext->company();
        /** @var Employee $employee */
        $employee = $request->user();

        $alert = JobAlert::where('company_id', $company->id)
            ->where('employee_id', $employee->id)
            ->findOrFail($id);

        $alert->delete();

        return response()->json([
            'success' => true,
            'message' => 'Job alert removed.',
        ]);
    }
}

<?php

namespace App\Http\Controllers\Frontend;

use App\Exceptions\QuotaExceededException;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\CompanyEmployee;
use App\Models\EmployeeEducation;
use App\Models\EmployeeEmployment;
use App\Models\EmployeeSkill;
use App\Models\Resume;
use App\Models\ResumeAccessLog;
use App\Services\CandidateMembershipService;
use App\Services\CompanyPortalContext;
use App\Services\FeatureAuthorizationService;
use App\Services\ResumeDocumentService;
use App\Support\QueryHelper;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class CompanyEmployeeController extends Controller
{
    public function __construct(
        private readonly FeatureAuthorizationService $authService,
        private readonly CandidateMembershipService $membershipService,
    ) {}

    public function index(Request $request)
    {
        $company = CompanyPortalContext::company();
        abort_if(! $company, 403);

        $like = QueryHelper::likeOperator();
        $approvalStatus = $request->input('approval_status');

        $memberships = CompanyEmployee::query()
            ->where('company_id', $company->id)
            ->with(['employee', 'employeeProfile.industry:id,name', 'employeeProfile.city:id,name'])
            ->when($request->filled('q'), function ($query) use ($request, $like) {
                $term = '%'.trim($request->string('q')->toString()).'%';
                $query->where(function ($sub) use ($like, $term) {
                    $sub->where('employee_code', $like, $term)
                        ->orWhereHas('employee', fn ($eq) => $eq->where('fullname', $like, $term)->orWhere('email', $like, $term)->orWhere('mobile_number', $like, $term))
                        ->orWhereHas('employeeProfile', fn ($pq) => $pq->where('headline', $like, $term)->orWhere('search_skills', $like, $term));
                });
            })
            ->when(in_array($approvalStatus, [
                CompanyEmployee::APPROVAL_PENDING,
                CompanyEmployee::APPROVAL_APPROVED,
                CompanyEmployee::APPROVAL_REJECTED,
                CompanyEmployee::APPROVAL_SUSPENDED,
            ], true), fn ($q) => $q->where('approval_status', $approvalStatus))
            ->when($request->filled('status'), fn ($q) => $q->where('status', (int) $request->input('status')))
            ->orderByRaw("CASE WHEN approval_status = 'pending' THEN 0 ELSE 1 END")
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $quotaSummary = $this->membershipService->quotaSummary($company);

        return view('company.employees.index', compact('memberships', 'company', 'quotaSummary'));
    }

    public function show(CompanyEmployee $membership)
    {
        $company = CompanyPortalContext::company();
        abort_if(! $company || (int) $membership->company_id !== (int) $company->id, 404);

        $membership->load(['employee', 'employeeProfile.industry', 'employeeProfile.department', 'employeeProfile.city', 'employeeProfile.state']);
        $employee = $membership->employee;
        if (! $employee) {
            return redirect()->route('company.employees.index')
                ->with('error', 'This candidate account is unavailable or was removed.');
        }

        $profile = $membership->employeeProfile;

        $actor = CompanyPortalContext::user();
        $canViewResume = $this->authService->actorCan($actor, 'employee_management.view_resumes', $company->id);

        $scopeFilter = fn ($q) => $q->where('employee_id', $employee->id)
            ->when($profile?->id, fn ($p) => $p->where(fn ($s) => $s->where('employee_profile_id', $profile->id)->orWhereNull('employee_profile_id')));

        $skills = EmployeeSkill::query()->tap($scopeFilter)->get();
        $educations = EmployeeEducation::query()->tap($scopeFilter)->get();
        $employments = EmployeeEmployment::query()->tap($scopeFilter)->orderByDesc('start_date')->get();
        $latestResume = Resume::query()
            ->withoutGlobalScope('company_tenant')
            ->where('employee_id', $employee->id)
            ->where('is_uploaded_resume', true)
            ->orderByDesc('id')
            ->first();

        return view('company.employees.show', compact(
            'membership',
            'employee',
            'profile',
            'skills',
            'educations',
            'employments',
            'canViewResume',
            'latestResume',
            'company'
        ));
    }

    public function previewResume(Request $request, CompanyEmployee $membership, ResumeDocumentService $documentService): BinaryFileResponse
    {
        $company = CompanyPortalContext::company();
        abort_if(! $company || (int) $membership->company_id !== (int) $company->id, 404);

        $actor = CompanyPortalContext::user();
        abort_if(! $this->authService->actorCan($actor, 'employee_management.view_resumes', $company->id), 403);

        $resume = Resume::query()
            ->withoutGlobalScope('company_tenant')
            ->where('employee_id', $membership->employee_id)
            ->where('is_uploaded_resume', true)
            ->orderByDesc('id')
            ->first();

        abort_if(! $resume, 404, 'Resume not found.');

        $documentService->generateDerivatives($resume);
        $path = $documentService->resolveAbsoluteFilePath($resume->fresh(), 'preview');
        abort_if(! $path || ! is_file($path), 404, 'Resume preview file unavailable.');

        ResumeAccessLog::query()->create([
            'candidate_id' => $membership->employee_id,
            'resume_id' => $resume->id,
            'tenant_id' => $company->id,
            'user_id' => $actor?->getKey(),
            'actor_type' => $actor?->getMorphClass(),
            'action' => 'company_portal_resume_previewed',
            'accessed_at' => now(),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        $safeName = pathinfo($resume->original_filename ?: 'candidate-resume.pdf', PATHINFO_FILENAME).'.pdf';

        return response()->file($path, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$safeName.'"',
            'Cache-Control' => 'private, no-store, max-age=0',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function approve(Request $request, CompanyEmployee $membership)
    {
        $company = CompanyPortalContext::company();
        abort_if(! $company || (int) $membership->company_id !== (int) $company->id, 404);

        $actor = CompanyPortalContext::user();
        try {
            $updated = $this->membershipService->approve($membership, $actor);
            ActivityLog::record('company.candidate.approved', $actor, $updated, $company->id, [], $request);

            return back()->with('success', 'Candidate membership approved successfully.');
        } catch (QuotaExceededException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function reject(Request $request, CompanyEmployee $membership)
    {
        $company = CompanyPortalContext::company();
        abort_if(! $company || (int) $membership->company_id !== (int) $company->id, 404);

        $validated = $request->validate([
            'rejection_reason' => 'nullable|string|max:1000',
        ]);

        $actor = CompanyPortalContext::user();
        $updated = $this->membershipService->reject($membership, $validated['rejection_reason'] ?? null, $actor);
        ActivityLog::record('company.candidate.rejected', $actor, $updated, $company->id, [
            'rejection_reason' => $validated['rejection_reason'] ?? null,
        ], $request);

        return back()->with('success', 'Candidate membership rejected.');
    }

    public function suspend(Request $request, CompanyEmployee $membership)
    {
        $company = CompanyPortalContext::company();
        abort_if(! $company || (int) $membership->company_id !== (int) $company->id, 404);

        $validated = $request->validate([
            'rejection_reason' => 'nullable|string|max:1000',
        ]);

        $actor = CompanyPortalContext::user();
        $updated = $this->membershipService->suspend($membership, $validated['rejection_reason'] ?? null, $actor);
        ActivityLog::record('company.candidate.suspended', $actor, $updated, $company->id, [], $request);

        return back()->with('success', 'Candidate membership suspended.');
    }

    public function toggleStatus(Request $request, CompanyEmployee $membership)
    {
        $company = CompanyPortalContext::company();
        abort_if(! $company || (int) $membership->company_id !== (int) $company->id, 404);

        $actor = CompanyPortalContext::user();

        if ($membership->isActive()) {
            $updated = $this->membershipService->suspend($membership, null, $actor);
            ActivityLog::record('company.candidate.suspended', $actor, $updated, $company->id, [], $request);

            return back()->with('success', 'Candidate access suspended.');
        }

        try {
            $updated = $this->membershipService->approve($membership, $actor);
            ActivityLog::record('company.candidate.approved', $actor, $updated, $company->id, [], $request);

            return back()->with('success', 'Candidate access approved and activated.');
        } catch (QuotaExceededException $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}

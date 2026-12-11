<?php

namespace App\Http\Controllers\Api\Employee;

use App\Http\Controllers\Controller;
use App\Models\CompanyEmployee;
use App\Models\Employee;
use App\Models\EmployeeEducation;
use App\Models\EmployeeEmployment;
use App\Models\EmployeeLanguage;
use App\Models\EmployeeOnlineProfile;
use App\Models\EmployeeProject;
use App\Models\EmployeeSkill;
use App\Models\Resume;
use App\Models\ResumeTemplate;
use App\Models\ResumeVersion;
use App\Services\DocumentExportService;
use App\Services\FeatureAuthorizationService;
use App\Services\ResumeAtsScorerService;
use App\Support\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ResumeBuilderController extends Controller
{
    public function __construct(
        private readonly TenantContext $tenantContext,
        private readonly FeatureAuthorizationService $authService,
        private readonly ResumeAtsScorerService $scorerService,
        private readonly DocumentExportService $exportService,
    ) {
    }

    public function templates(Request $request): JsonResponse
    {
        $company = $this->tenantContext->company();
        if (!$this->authService->isFeatureEnabledForCompany($company->id, 'resume_builder')) {
            return response()->json(['success' => false, 'message' => 'Resume builder is not enabled on this portal.'], 403);
        }

        return response()->json([
            'success' => true,
            'data' => ResumeTemplate::active()->get(),
        ]);
    }

    public function index(Request $request): JsonResponse
    {
        $company = $this->tenantContext->company();
        if (!$this->authService->isFeatureEnabledForCompany($company->id, 'resume_builder')) {
            return response()->json(['success' => false, 'message' => 'Resume builder is not enabled.'], 403);
        }

        /** @var Employee $employee */
        $employee = $request->user();
        $profileId = $employee->currentAccessToken()?->employee_profile_id;

        $resumes = Resume::query()
            ->where('company_id', $company->id)
            ->where('employee_id', $employee->id)
            ->when($profileId, fn ($q) => $q->where(fn ($sub) => $sub->where('employee_profile_id', $profileId)->orWhereNull('employee_profile_id')))
            ->withCount('versions')
            ->orderByDesc('is_default')
            ->orderByDesc('updated_at')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $resumes,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $company = $this->tenantContext->company();
        /** @var Employee $employee */
        $employee = $request->user();
        if (!$this->authService->actorCan($employee, 'resume_builder.access_templates', $company->id)) {
            return response()->json(['success' => false, 'message' => 'Resume builder is restricted for your account.'], 403);
        }

        $validated = $request->validate([
            'title' => 'required|string|max:200',
            'template_slug' => 'required|string|max:60|exists:resume_templates,slug',
            'layout_config' => 'nullable|array',
            'sections_data' => 'nullable|array',
            'cover_letter_text' => 'nullable|string|max:15000',
            'is_default' => 'boolean',
        ]);

        $profile = $this->activeProfile($company->id, $employee);
        $template = ResumeTemplate::where('slug', $validated['template_slug'])->firstOrFail();

        $sectionsData = $validated['sections_data'] ?? $this->prefillSectionsFromProfile($employee, $profile);
        $layoutConfig = $validated['layout_config'] ?? $template->default_layout_config;
        $eval = $this->scorerService->evaluate($sectionsData, $validated['cover_letter_text'] ?? null);

        if ($request->boolean('is_default')) {
            Resume::where('company_id', $company->id)->where('employee_id', $employee->id)->update(['is_default' => false]);
        }

        $resume = Resume::create([
            'company_id' => $company->id,
            'employee_id' => $employee->id,
            'employee_profile_id' => $profile?->id,
            'title' => $validated['title'],
            'template_slug' => $validated['template_slug'],
            'layout_config' => $layoutConfig,
            'sections_data' => $sectionsData,
            'cover_letter_text' => $validated['cover_letter_text'] ?? null,
            'ats_score' => $eval['ats_score'],
            'completeness_score' => $eval['completeness_score'],
            'ai_suggestions' => $eval['ai_suggestions'],
            'is_default' => $request->boolean('is_default'),
            'version_number' => 1,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Resume created cleanly.',
            'data' => $resume->load('versions'),
        ], 201);
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $company = $this->tenantContext->company();
        /** @var Employee $employee */
        $employee = $request->user();

        $resume = Resume::where('company_id', $company->id)
            ->where('employee_id', $employee->id)
            ->with('versions')
            ->findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => $resume,
        ]);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $company = $this->tenantContext->company();
        /** @var Employee $employee */
        $employee = $request->user();

        $resume = Resume::where('company_id', $company->id)
            ->where('employee_id', $employee->id)
            ->findOrFail($id);

        $validated = $request->validate([
            'title' => 'required|string|max:200',
            'template_slug' => 'required|string|max:60|exists:resume_templates,slug',
            'layout_config' => 'nullable|array',
            'sections_data' => 'nullable|array',
            'cover_letter_text' => 'nullable|string|max:15000',
            'is_default' => 'boolean',
        ]);

        // Snapshot previous version before overwriting
        ResumeVersion::create([
            'resume_id' => $resume->id,
            'version_number' => $resume->version_number,
            'title' => $resume->title,
            'template_slug' => $resume->template_slug,
            'layout_config' => $resume->layout_config,
            'sections_data' => $resume->sections_data,
            'ats_score' => $resume->ats_score,
            'created_at' => now(),
        ]);

        $sectionsData = $validated['sections_data'] ?? $resume->sections_data ?? [];
        $eval = $this->scorerService->evaluate($sectionsData, $validated['cover_letter_text'] ?? $resume->cover_letter_text);

        if ($request->boolean('is_default')) {
            Resume::where('company_id', $company->id)->where('employee_id', $employee->id)->where('id', '!=', $resume->id)->update(['is_default' => false]);
        }

        $resume->update([
            'title' => $validated['title'],
            'template_slug' => $validated['template_slug'],
            'layout_config' => $validated['layout_config'] ?? $resume->layout_config,
            'sections_data' => $sectionsData,
            'cover_letter_text' => $validated['cover_letter_text'] ?? $resume->cover_letter_text,
            'ats_score' => $eval['ats_score'],
            'completeness_score' => $eval['completeness_score'],
            'ai_suggestions' => $eval['ai_suggestions'],
            'is_default' => $request->has('is_default') ? $request->boolean('is_default') : $resume->is_default,
            'version_number' => $resume->version_number + 1,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Resume saved (Version ' . $resume->version_number . ').',
            'data' => $resume->fresh('versions'),
        ]);
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $company = $this->tenantContext->company();
        /** @var Employee $employee */
        $employee = $request->user();

        $resume = Resume::where('company_id', $company->id)
            ->where('employee_id', $employee->id)
            ->findOrFail($id);

        $resume->delete();

        return response()->json([
            'success' => true,
            'message' => 'Resume deleted.',
        ]);
    }

    public function exportPdf(Request $request, int $id): Response|JsonResponse
    {
        $company = $this->tenantContext->company();
        /** @var Employee $employee */
        $employee = $request->user();

        if (!$this->authService->actorCan($employee, 'resume_builder.export_pdf', $company->id)) {
            return response()->json(['success' => false, 'message' => 'PDF export is not permitted on this portal plan.'], 403);
        }

        $resume = Resume::where('company_id', $company->id)->where('employee_id', $employee->id)->findOrFail($id);
        $profile = $this->activeProfile($company->id, $employee);
        $bytes = $this->exportService->buildPdf($resume, $employee, $profile);

        $path = "exports/{$company->id}/resume-{$resume->id}-v{$resume->version_number}.pdf";
        Storage::disk('public')->put($path, $bytes);
        $resume->update(['pdf_path' => $path]);
        $resume->increment('downloads_count');

        $filename = Str::slug($resume->title ?: 'resume') . '.pdf';

        return response($bytes, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }

    public function exportDocx(Request $request, int $id): Response|JsonResponse
    {
        $company = $this->tenantContext->company();
        /** @var Employee $employee */
        $employee = $request->user();

        if (!$this->authService->actorCan($employee, 'resume_builder.export_docx', $company->id)) {
            return response()->json(['success' => false, 'message' => 'DOCX export is not permitted on this portal plan.'], 403);
        }

        $resume = Resume::where('company_id', $company->id)->where('employee_id', $employee->id)->findOrFail($id);
        $profile = $this->activeProfile($company->id, $employee);
        $bytes = $this->exportService->buildDocx($resume, $employee, $profile);

        $path = "exports/{$company->id}/resume-{$resume->id}-v{$resume->version_number}.docx";
        Storage::disk('public')->put($path, $bytes);
        $resume->update(['docx_path' => $path]);
        $resume->increment('downloads_count');

        $filename = Str::slug($resume->title ?: 'resume') . '.docx';

        return response($bytes, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }

    private function activeProfile(int $companyId, Employee $employee)
    {
        $pid = $employee->currentAccessToken()?->employee_profile_id;

        return CompanyEmployee::with('employeeProfile')
            ->where('company_id', $companyId)
            ->where('employee_id', $employee->id)
            ->when($pid, fn ($q) => $q->where('employee_profile_id', $pid))
            ->first()?->employeeProfile ?? $employee->profile;
    }

    private function prefillSectionsFromProfile(Employee $employee, $profile): array
    {
        $pid = $profile?->id;

        $skills = EmployeeSkill::where('employee_id', $employee->id)
            ->when($pid, fn ($q) => $q->where(fn ($s) => $s->where('employee_profile_id', $pid)->orWhereNull('employee_profile_id')))
            ->pluck('skill_name')
            ->values()
            ->all();

        $educations = EmployeeEducation::where('employee_id', $employee->id)
            ->when($pid, fn ($q) => $q->where(fn ($s) => $s->where('employee_profile_id', $pid)->orWhereNull('employee_profile_id')))
            ->get()
            ->map(fn ($e) => [
                'degree' => $e->course_name,
                'institution' => $e->institute_name,
                'year' => $e->completion_year,
            ])->all();

        $employments = EmployeeEmployment::where('employee_id', $employee->id)
            ->when($pid, fn ($q) => $q->where(fn ($s) => $s->where('employee_profile_id', $pid)->orWhereNull('employee_profile_id')))
            ->get()
            ->map(fn ($emp) => [
                'company' => $emp->organization_name,
                'role' => $emp->designation_name,
                'start_date' => $emp->start_date?->format('Y-m'),
                'end_date' => $emp->end_date?->format('Y-m'),
                'description' => $emp->job_description,
            ])->all();

        $projects = EmployeeProject::where('employee_id', $employee->id)
            ->when($pid, fn ($q) => $q->where(fn ($s) => $s->where('employee_profile_id', $pid)->orWhereNull('employee_profile_id')))
            ->get()
            ->map(fn ($p) => [
                'title' => $p->project_title,
                'description' => $p->project_details,
                'technologies' => $p->technologies_used,
            ])->all();

        $languages = EmployeeLanguage::where('employee_id', $employee->id)
            ->when($pid, fn ($q) => $q->where(fn ($s) => $s->where('employee_profile_id', $pid)->orWhereNull('employee_profile_id')))
            ->pluck('language_name')
            ->all();

        $links = EmployeeOnlineProfile::where('employee_id', $employee->id)
            ->when($pid, fn ($q) => $q->where(fn ($s) => $s->where('employee_profile_id', $pid)->orWhereNull('employee_profile_id')))
            ->get()
            ->map(fn ($o) => ['platform' => $o->platform, 'url' => $o->url])
            ->all();

        return [
            'summary' => $profile?->summary ?: '',
            'skills' => $skills,
            'experience' => $employments,
            'education' => $educations,
            'projects' => $projects,
            'languages' => $languages,
            'social_links' => $links,
            'certifications' => [],
            'achievements' => [],
            'awards' => [],
            'internships' => [],
            'volunteer' => [],
            'references' => [],
            'portfolio_links' => [],
        ];
    }
}

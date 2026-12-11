<?php

namespace App\Http\Controllers\Frontend;

use App\Exceptions\QuotaExceededException;
use App\Http\Controllers\Controller;
use App\Models\ApplicationNote;
use App\Models\Employer;
use App\Models\HiringPipelineStage;
use App\Models\Interview;
use App\Models\JobApplication;
use App\Models\JobPosting;
use App\Services\AtsWorkflowService;
use App\Services\CompanyPortalContext;
use App\Support\QueryHelper;
use Illuminate\Http\Request;

class CompanyAtsController extends Controller
{
    public function __construct(private readonly AtsWorkflowService $atsService)
    {
    }

    public function index(Request $request)
    {
        $company = CompanyPortalContext::company();
        abort_if(!$company, 403);

        $pipeline = $this->atsService->ensureDefaultPipelineForCompany($company->id);
        $like = QueryHelper::likeOperator();

        $applications = $this->atsService->scopedApplicationsQuery($company)
            ->with(['employee:id,fullname,email,mobile_number', 'employeeProfile:id,headline,total_experience_years', 'jobPosting:id,title,employer_id,display_company_name', 'currentStage:id,slug,name,color'])
            ->when($request->filled('job_posting_id'), fn ($q) => $q->where('job_posting_id', (int) $request->input('job_posting_id')))
            ->when($request->filled('employer_id'), fn ($q) => $q->whereHas('jobPosting', fn ($jq) => $jq->where('employer_id', (int) $request->input('employer_id'))))
            ->when($request->filled('stage_id'), fn ($q) => $q->where('current_stage_id', (int) $request->input('stage_id')))
            ->when($request->filled('q'), function ($q) use ($request, $like) {
                $term = '%' . trim($request->string('q')->toString()) . '%';
                $q->whereHas('employee', fn ($eq) => $eq->where('fullname', $like, $term)->orWhere('email', $like, $term));
            })
            ->orderByDesc('applied_at')
            ->orderByDesc('id')
            ->paginate(18)
            ->withQueryString();

        $jobs = JobPosting::where('company_id', $company->id)->orderBy('title')->get(['id', 'title']);
        $employers = Employer::where('company_id', $company->id)->whereNull('parent_employer_id')->orderBy('fullname')->get(['id', 'fullname', 'company_name']);

        return view('company.applications.index', compact('applications', 'pipeline', 'jobs', 'employers', 'company'));
    }

    public function show(JobApplication $application)
    {
        $company = CompanyPortalContext::company();
        abort_if(!$company || (int) $application->company_id !== (int) $company->id, 404);

        $pipeline = $this->atsService->ensureDefaultPipelineForCompany($company->id);
        $application->load([
            'employee',
            'employeeProfile',
            'jobPosting.employer',
            'resume',
            'currentStage',
            'notes',
            'stageHistories.fromStage',
            'stageHistories.toStage',
            'interviews',
            'offerLetters',
        ]);

        return view('company.applications.show', compact('application', 'pipeline', 'company'));
    }

    public function moveStage(Request $request, JobApplication $application)
    {
        $company = CompanyPortalContext::company();
        abort_if(!$company || (int) $application->company_id !== (int) $company->id, 404);

        $validated = $request->validate([
            'stage_id' => 'required|integer|exists:hiring_pipeline_stages,id',
            'remarks' => 'nullable|string|max:500',
        ]);

        $stage = HiringPipelineStage::whereHas('pipeline', fn ($q) => $q->where('company_id', $company->id))
            ->findOrFail($validated['stage_id']);

        $actor = CompanyPortalContext::user();
        $this->atsService->moveStage($application, $stage, class_basename($actor), (int) $actor->id, $validated['remarks'] ?? null);

        return back()->with('success', 'Application moved to ' . $stage->name . '.');
    }

    public function addNote(Request $request, JobApplication $application)
    {
        $company = CompanyPortalContext::company();
        abort_if(!$company || (int) $application->company_id !== (int) $company->id, 404);

        $validated = $request->validate([
            'note' => 'required|string|max:3000',
            'rating' => 'nullable|integer|min:1|max:5',
        ]);

        $actor = CompanyPortalContext::user();
        ApplicationNote::create([
            'job_application_id' => $application->id,
            'author_type' => class_basename($actor),
            'author_id' => $actor->id,
            'author_name' => $actor->name ?? $actor->contact_name ?? 'Admin',
            'note' => $validated['note'],
        ]);

        if (!empty($validated['rating'])) {
            $application->update(['rating' => $validated['rating']]);
        }

        return back()->with('success', 'Evaluation note saved.');
    }

    public function scheduleInterview(Request $request, JobApplication $application)
    {
        $company = CompanyPortalContext::company();
        abort_if(!$company || (int) $application->company_id !== (int) $company->id, 404);

        $validated = $request->validate([
            'interview_type' => 'required|in:in_person,phone,video,e_hire_test',
            'scheduled_at' => 'required|date',
            'duration_minutes' => 'nullable|integer|min:10|max:480',
            'meeting_url' => 'nullable|url|max:500',
            'location_address' => 'nullable|string|max:500',
        ]);

        $actor = CompanyPortalContext::user();
        try {
            $this->atsService->scheduleInterview($application, $validated, class_basename($actor), (int) $actor->id);

            return back()->with('success', 'Interview scheduled cleanly.');
        } catch (QuotaExceededException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function downloadInterviewIcs(Interview $interview)
    {
        $company = CompanyPortalContext::company();
        abort_if(!$company || (int) $interview->company_id !== (int) $company->id, 404);

        return response($this->atsService->buildIcsContent($interview), 200, [
            'Content-Type' => 'text/calendar; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="interview-' . $interview->id . '.ics"',
        ]);
    }

    public function createOffer(Request $request, JobApplication $application)
    {
        $company = CompanyPortalContext::company();
        abort_if(!$company || (int) $application->company_id !== (int) $company->id, 404);

        $validated = $request->validate([
            'offered_ctc' => 'nullable|numeric|min:0',
            'currency' => 'nullable|string|max:5',
            'joining_date' => 'nullable|date',
            'expiry_date' => 'nullable|date',
            'letter_content' => 'required|string|max:20000',
        ]);

        $actor = CompanyPortalContext::user();
        $this->atsService->createAndSendOffer($application, $validated, class_basename($actor), (int) $actor->id, true);

        return back()->with('success', 'Offer letter generated and sent to candidate.');
    }
}

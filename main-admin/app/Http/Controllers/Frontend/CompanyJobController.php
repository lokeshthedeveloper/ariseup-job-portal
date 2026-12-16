<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\City;
use App\Models\Country;
use App\Models\Department;
use App\Models\DepartmentRole;
use App\Models\District;
use App\Models\Education;
use App\Models\Employer;
use App\Models\Industry;
use App\Models\JobPosting;
use App\Models\JobRole;
use App\Models\JobTitle;
use App\Models\Language;
use App\Models\Skill;
use App\Models\State;
use App\Services\BillingAndQuotaService;
use App\Services\CompanyPortalContext;
use App\Services\JobPostingService;
use App\Support\QueryHelper;
use Illuminate\Http\Request;

class CompanyJobController extends Controller
{
    public function __construct(private readonly JobPostingService $jobService) {}

    public function index(Request $request)
    {
        $company = CompanyPortalContext::company();
        abort_if(! $company, 403);

        $like = QueryHelper::likeOperator();
        $jobs = JobPosting::query()
            ->where('company_id', $company->id)
            ->with(['employer:id,fullname,company_name', 'industry:id,name', 'department:id,name'])
            ->when($request->filled('employer_id'), fn ($q) => $q->where('employer_id', (int) $request->input('employer_id')))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')->toString()))
            ->when($request->filled('q'), function ($query) use ($request, $like) {
                $term = '%'.trim($request->string('q')->toString()).'%';
                $query->where(function ($sub) use ($like, $term) {
                    $sub->where('title', $like, $term)
                        ->orWhere('display_company_name', $like, $term)
                        ->orWhere('location_text', $like, $term);
                });
            })
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $employers = Employer::where('company_id', $company->id)
            ->whereNull('parent_employer_id')
            ->orderBy('fullname')
            ->get(['id', 'fullname', 'company_name']);

        return view('company.jobs.index', compact('jobs', 'employers', 'company'));
    }

    public function create()
    {
        $company = CompanyPortalContext::company();
        abort_if(! $company, 403);

        return view('company.jobs.form', array_merge(
            ['job' => null, 'company' => $company],
            $this->formLookups($company->id)
        ));
    }

    public function store(Request $request)
    {
        $company = CompanyPortalContext::company();
        abort_if(! $company, 403);

        $validated = $request->validate($this->jobService->validationRules());
        $isPremium = in_array($validated['posting_tier'] ?? 'free', ['paid', 'advance', 'e_hire', 'urgent'], true);
        $quota = app(BillingAndQuotaService::class)->canPostJob($company, $isPremium);
        if (! $quota['allowed']) {
            return back()->withInput()->with('error', $quota['reason']);
        }

        $employer = null;
        if (! empty($validated['employer_id'])) {
            $employer = Employer::where('company_id', $company->id)->findOrFail((int) $validated['employer_id']);
        }

        $actor = CompanyPortalContext::user();
        $job = $this->jobService->save(
            $validated,
            $company,
            $employer,
            class_basename($actor),
            (int) $actor->id
        );

        ActivityLog::record('company.job.created', $actor, $job, $company->id, ['title' => $job->title], $request);

        return redirect()->route('company.jobs.index')->with('success', 'Job posting created successfully.');
    }

    public function edit(JobPosting $job)
    {
        $company = CompanyPortalContext::company();
        abort_if(! $company || (int) $job->company_id !== (int) $company->id, 404);

        $job->load(['skills:id', 'languages:id', 'screeningQuestions']);

        return view('company.jobs.form', array_merge(
            ['job' => $job, 'company' => $company],
            $this->formLookups($company->id, $job)
        ));
    }

    public function update(Request $request, JobPosting $job)
    {
        $company = CompanyPortalContext::company();
        abort_if(! $company || (int) $job->company_id !== (int) $company->id, 404);

        $validated = $request->validate($this->jobService->validationRules());
        $isPremium = in_array($validated['posting_tier'] ?? 'free', ['paid', 'advance', 'e_hire', 'urgent'], true);
        $wasActive = $job->status === 'active';
        $willBeActive = ($validated['status'] ?? $job->status) === 'active';
        $wasPremium = in_array($job->posting_tier ?? 'free', ['paid', 'advance', 'e_hire', 'urgent'], true);

        if ((! $wasActive && $willBeActive) || (! $wasPremium && $isPremium)) {
            $quota = app(BillingAndQuotaService::class)->canPostJob($company, $isPremium);
            if (! $quota['allowed']) {
                return back()->withInput()->with('error', $quota['reason']);
            }
        }

        $employer = null;
        if (! empty($validated['employer_id'])) {
            $employer = Employer::where('company_id', $company->id)->findOrFail((int) $validated['employer_id']);
        }

        $actor = CompanyPortalContext::user();
        $this->jobService->save(
            $validated,
            $company,
            $employer,
            class_basename($actor),
            (int) $actor->id,
            $job
        );

        ActivityLog::record('company.job.updated', $actor, $job, $company->id, ['title' => $job->title], $request);

        return redirect()->route('company.jobs.index')->with('success', 'Job posting updated successfully.');
    }

    public function toggleStatus(Request $request, JobPosting $job)
    {
        $company = CompanyPortalContext::company();
        abort_if(! $company || (int) $job->company_id !== (int) $company->id, 404);

        $next = $request->input('status');
        if (! in_array($next, JobPosting::STATUSES, true)) {
            $next = $job->status === 'active' ? 'inactive' : 'active';
        }

        $job->update([
            'status' => $next,
            'published_at' => $next === 'active' && ! $job->published_at ? now() : $job->published_at,
        ]);

        return back()->with('success', 'Job status updated.');
    }

    public function toggleFeatured(JobPosting $job)
    {
        $company = CompanyPortalContext::company();
        abort_if(! $company || (int) $job->company_id !== (int) $company->id, 404);

        $job->update(['is_featured' => ! $job->is_featured]);

        return back()->with('success', 'Featured status updated.');
    }

    public function destroy(JobPosting $job)
    {
        $company = CompanyPortalContext::company();
        abort_if(! $company || (int) $job->company_id !== (int) $company->id, 404);

        $job->delete();

        return redirect()->route('company.jobs.index')->with('success', 'Job posting deleted.');
    }

    private function formLookups(int $companyId, ?JobPosting $job = null): array
    {
        $selectedCountryId = old('country_id', $job?->country_id);
        $selectedStateId = old('state_id', $job?->state_id);
        $selectedCityId = old('city_id', $job?->city_id);
        $selectedDistrictId = $selectedCityId ? City::whereKey((int) $selectedCityId)->value('district_id') : null;

        return [
            'employers' => Employer::where('company_id', $companyId)
                ->whereNull('parent_employer_id')
                ->orderBy('fullname')
                ->get(['id', 'fullname', 'company_name']),
            'industries' => Industry::where('status', 1)->orderBy('name')->get(['id', 'name']),
            'departments' => Department::where('status', 1)->orderBy('name')->get(['id', 'name']),
            'departmentRoles' => DepartmentRole::where('status', 1)->orderBy('role_name')->get(['id', 'role_name', 'department_id']),
            'jobTitles' => JobTitle::where('status', 1)->orderBy('name')->get(['id', 'name']),
            'jobRoles' => JobRole::where('status', 1)->orderBy('name')->get(['id', 'name']),
            'educations' => Education::where('status', 1)->orderBy('name')->get(['id', 'name']),
            'skills' => Skill::where('status', 1)->orderBy('name')->get(['id', 'name']),
            'languages' => Language::where('status', 1)->orderBy('name')->get(['id', 'name']),
            'countries' => Country::where('status', 1)->orderBy('name')->get(['id', 'name']),
            'states' => $selectedCountryId
                ? State::where('country_id', (int) $selectedCountryId)->where('status', 1)->orderBy('name')->get(['id', 'name'])
                : collect(),
            'districts' => $selectedStateId
                ? District::where('state_id', (int) $selectedStateId)->where('status', 1)->orderBy('name')->get(['id', 'name'])
                : collect(),
            'cities' => $selectedDistrictId
                ? City::where('district_id', (int) $selectedDistrictId)->where('status', 1)->orderBy('name')->get(['id', 'name'])
                : ($selectedStateId
                    ? City::where('state_id', (int) $selectedStateId)->where('status', 1)->orderBy('name')->get(['id', 'name'])
                    : collect()),
            'selectedDistrictId' => $selectedDistrictId,
            'standardQuestions' => JobPosting::standardScreeningTemplates(),
            'benefitOptions' => JobPosting::STANDARD_BENEFITS,
        ];
    }
}

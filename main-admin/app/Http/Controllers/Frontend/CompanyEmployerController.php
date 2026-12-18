<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Employer;
use App\Models\Industry;
use App\Models\Role;
use App\Services\BillingAndQuotaService;
use App\Services\CompanyPortalContext;
use App\Support\QueryHelper;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CompanyEmployerController extends Controller
{
    public function index(Request $request)
    {
        $company = CompanyPortalContext::company();
        abort_if(! $company, 403);

        $like = QueryHelper::likeOperator();
        $employers = Employer::query()
            ->where('company_id', $company->id)
            ->with(['industry:id,name', 'parentEmployer:id,fullname,company_name'])
            ->withCount('jobPostings')
            ->when($request->filled('q'), function ($query) use ($request, $like) {
                $term = '%'.trim($request->string('q')->toString()).'%';
                $query->where(function ($sub) use ($like, $term) {
                    $sub->where('fullname', $like, $term)
                        ->orWhere('company_name', $like, $term)
                        ->orWhere('email', $like, $term);
                });
            })
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('company.employers.index', compact('employers', 'company'));
    }

    public function create()
    {
        $company = CompanyPortalContext::company();
        abort_if(! $company, 403);

        $industries = Industry::where('status', 1)->orderBy('name')->get(['id', 'name']);

        return view('company.employers.create', compact('industries', 'company'));
    }

    public function store(Request $request)
    {
        $company = CompanyPortalContext::company();
        abort_if(! $company, 403);

        $email = strtolower(trim($request->string('email')->toString()));
        $request->merge(['email' => $email]);

        $validated = $request->validate([
            'fullname' => 'required|string|max:255',
            'company_name' => 'required|string|max:255',
            'company_type' => 'required|'.Company::accountTypesValidationRule(),
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('employers', 'email')->where(fn ($q) => $q->where('company_id', $company->id)->whereNull('deleted_at')),
            ],
            'mobile_number' => 'required|string|max:20',
            'password' => 'required|string|min:8',
            'industry_id' => 'nullable|exists:industries,id',
            'website' => 'nullable|url|max:255',
            'is_verified' => 'boolean',
        ]);

        $quota = app(BillingAndQuotaService::class)->canAddEmployer($company);
        if (! $quota['allowed']) {
            return back()->withInput()->with('error', $quota['reason']);
        }

        $employer = Employer::create([
            'company_id' => $company->id,
            'role_label' => 'owner',
            'fullname' => $validated['fullname'],
            'company_name' => $validated['company_name'],
            'company_type' => $validated['company_type'],
            'email' => $email,
            'password' => $validated['password'],
            'mobile_number' => trim($validated['mobile_number']),
            'industry_id' => $validated['industry_id'] ?? null,
            'website' => $validated['website'] ?? null,
            'terms_accepted_at' => now(),
            'is_verified' => $request->boolean('is_verified', true),
            'is_active' => true,
        ]);

        $defaultRole = Role::where('company_id', $company->id)
            ->where('scope', Role::SCOPE_EMPLOYER)
            ->where('is_default', true)
            ->first();
        if ($defaultRole) {
            $employer->roles()->syncWithoutDetaching([$defaultRole->id => ['company_id' => $company->id]]);
        }

        ActivityLog::record('company.employer.created', CompanyPortalContext::user(), $employer, $company->id, [], $request);

        return redirect()->route('company.employers.index')->with('success', 'Employer created successfully.');
    }

    public function verify(Request $request, Employer $employer)
    {
        $company = CompanyPortalContext::company();
        abort_if(! $company || (int) $employer->company_id !== (int) $company->id, 404);

        $employer->update(['is_verified' => ! $employer->is_verified]);

        return back()->with('success', 'Employer verification status updated.');
    }

    public function toggleStatus(Request $request, Employer $employer)
    {
        $company = CompanyPortalContext::company();
        abort_if(! $company || (int) $employer->company_id !== (int) $company->id, 404);

        $employer->update(['is_active' => ! $employer->is_active]);

        return back()->with('success', 'Employer active status updated.');
    }
}

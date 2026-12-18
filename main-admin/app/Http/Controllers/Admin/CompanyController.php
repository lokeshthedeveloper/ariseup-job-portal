<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Company;
use App\Models\CompanyFeatureOverride;
use App\Models\Domain;
use App\Models\Feature;
use App\Models\Industry;
use App\Models\SubscriptionPlan;
use App\Services\FeatureAuthorizationService;
use App\Support\CompanyResolver;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class CompanyController extends Controller
{
    public function __construct(private readonly CompanyResolver $companyResolver) {}

    public function index(Request $request)
    {
        $query = Company::with('domains');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('industry', 'like', "%{$search}%")
                    ->orWhere('location', 'like', "%{$search}%")
                    ->orWhere('subdomain', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if ($request->filled('approval_status')) {
            $query->where('approval_status', $request->approval_status);
        }

        $companies = $query->latest()->orderBy('id', 'desc')->paginate(10);

        return view('admin.companies.index', compact('companies'));
    }

    public function create()
    {
        $industries = Industry::where('status', 1)->orderBy('name')->get(['id', 'name']);

        return view('admin.companies.create', compact('industries'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'contact_name' => 'nullable|string|max:255',
            'email' => 'required|email|max:255|unique:companies,email',
            'password' => 'required|string|min:8|confirmed',
            'phone' => 'nullable|string|max:20',
            'company_type' => 'nullable|'.Company::accountTypesValidationRule(),
            'portal_mode' => 'nullable|in:corporate_erp,hyperlocal_services,hybrid',
            'identity_mode' => 'nullable|in:network_profile,strict_isolated',
            'subdomain' => 'nullable|string|max:255|unique:companies,subdomain',
            'approval_status' => 'nullable|in:pending,approved,rejected,suspended',
            'logo' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'description' => 'nullable|string',
            'industry_id' => 'nullable|exists:industries,id',
            'industry' => 'nullable|string|max:255',
            'company_size' => 'nullable|string|max:255',
            'location' => 'nullable|string|max:255',
            'website' => 'nullable|url|max:255',
            'about_us' => 'nullable|string|max:1000',
            'open_positions_note' => 'nullable|string',
            'employee_benefits' => 'nullable|string',
            'work_culture' => 'nullable|string',
            'notable_clients_projects' => 'nullable|string',
            'employee_reviews' => 'nullable|string',
            'diversity_inclusion' => 'nullable|string',
            'company_video' => 'nullable|url|max:255',
            'application_process' => 'nullable|string',
            'legal_information' => 'nullable|string',
        ]);

        $validated['subdomain'] = Domain::normalizeHost($request->input('subdomain'));
        $allowSubdomain = $request->has('allow_company_subdomain')
            ? $request->boolean('allow_company_subdomain', true)
            : $request->boolean('allow_subdomain_access', true);
        $validated['allow_subdomain_access'] = $allowSubdomain;
        $validated['allow_company_subdomain'] = $allowSubdomain;
        $validated['allow_custom_domain'] = $request->boolean('allow_custom_domain', true);
        $validated['allow_company_admin_portal'] = $request->boolean('allow_company_admin_portal', true);
        $validated['allow_sub_admin_management'] = $request->boolean('allow_sub_admin_management', true);
        $validated['max_sub_admins'] = $request->filled('max_sub_admins') ? (int) $request->input('max_sub_admins') : null;
        $validated['company_type'] = $request->input('company_type', 'company');
        if ($request->filled('industry_id')) {
            $validated['industry'] = Industry::whereKey((int) $request->input('industry_id'))->value('name') ?: ($validated['industry'] ?? null);
        }
        $validated['portal_mode'] = $request->input('portal_mode', Company::PORTAL_MODE_CORPORATE);
        $validated['identity_mode'] = $request->input('identity_mode', Company::IDENTITY_MODE_NETWORK);
        $validated['allow_multiple_profiles_per_contact'] = $request->boolean('allow_multiple_profiles_per_contact');
        $validated['require_candidate_approval'] = $request->boolean('require_candidate_approval');
        $validated['share_jobs_pool'] = $request->boolean('share_jobs_pool');
        $validated['share_candidate_pool'] = $request->boolean('share_candidate_pool');
        $validated['share_referral_pool'] = $request->boolean('share_referral_pool');
        $validated['access_shared_jobs'] = $request->boolean('access_shared_jobs');
        $validated['access_shared_candidates'] = $request->boolean('access_shared_candidates');

        $approvalStatus = $request->input('approval_status', Company::APPROVAL_APPROVED);
        $validated['approval_status'] = $approvalStatus;
        $validated['is_active'] = $request->has('is_active') && $approvalStatus === Company::APPROVAL_APPROVED;
        if ($approvalStatus === Company::APPROVAL_APPROVED) {
            $validated['approved_at'] = now();
            $validated['approved_by'] = Auth::guard('admin')->id();
        }

        if ($request->hasFile('logo')) {
            $validated['logo'] = $request->file('logo')->store('companies/logos', 'public');
        }

        $validated['social_media_links'] = $request->input('social_media_links', []);
        $validated['job_categories'] = $request->input('job_categories', []);
        $validated['contact_info'] = $request->input('contact_info', []);

        $company = Company::create($validated);
        $this->syncPrimaryDomain($company);
        if ($company->isApprovedAndActive()) {
            app(FeatureAuthorizationService::class)->cloneDefaultRolesToCompany($company);
        }
        $this->companyResolver->clearCacheForCompany($company);

        ActivityLog::record('company.created_by_admin', Auth::guard('admin')->user(), $company, $company->id, [], $request);

        return redirect()->route('admin.companies.index')->with('success', 'Company created successfully.');
    }

    public function show(Company $company)
    {
        $company->load(['domains', 'subscriptionPlan']);
        $companyFeatures = Feature::query()->active()->forCompany()->orderBy('sort_order')->get();
        $featureOverrides = CompanyFeatureOverride::where('company_id', $company->id)
            ->pluck('is_enabled', 'feature_id')
            ->all();
        $platformPlans = SubscriptionPlan::platform()
            ->active()
            ->whereIn('target_role', ['company', 'consultancy'])
            ->orderBy('sort_order')
            ->get();

        return view('admin.companies.show', compact('company', 'companyFeatures', 'featureOverrides', 'platformPlans'));
    }

    public function edit(Company $company)
    {
        $industries = Industry::where('status', 1)->orderBy('name')->get(['id', 'name']);

        return view('admin.companies.edit', compact('company', 'industries'));
    }

    public function update(Request $request, Company $company)
    {
        $oldHosts = array_filter([$company->subdomain, $company->website]);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'contact_name' => 'nullable|string|max:255',
            'email' => 'required|email|max:255|unique:companies,email,'.$company->id,
            'password' => 'nullable|string|min:8|confirmed',
            'phone' => 'nullable|string|max:20',
            'company_type' => 'nullable|'.Company::accountTypesValidationRule(),
            'portal_mode' => 'nullable|in:corporate_erp,hyperlocal_services,hybrid',
            'identity_mode' => 'nullable|in:network_profile,strict_isolated',
            'subdomain' => 'nullable|string|max:255|unique:companies,subdomain,'.$company->id,
            'approval_status' => 'nullable|in:pending,approved,rejected,suspended',
            'logo' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'description' => 'nullable|string',
            'industry_id' => 'nullable|exists:industries,id',
            'industry' => 'nullable|string|max:255',
            'company_size' => 'nullable|string|max:255',
            'location' => 'nullable|string|max:255',
            'website' => 'nullable|url|max:255',
            'about_us' => 'nullable|string|max:1000',
            'open_positions_note' => 'nullable|string',
            'employee_benefits' => 'nullable|string',
            'work_culture' => 'nullable|string',
            'notable_clients_projects' => 'nullable|string',
            'employee_reviews' => 'nullable|string',
            'diversity_inclusion' => 'nullable|string',
            'company_video' => 'nullable|url|max:255',
            'application_process' => 'nullable|string',
            'legal_information' => 'nullable|string',
        ]);

        $validated['subdomain'] = Domain::normalizeHost($request->input('subdomain'));
        $allowSubdomain = $request->has('allow_company_subdomain')
            ? $request->boolean('allow_company_subdomain', true)
            : ($request->has('allow_subdomain_access') ? $request->boolean('allow_subdomain_access', true) : (bool) $company->allow_company_subdomain);
        $validated['allow_subdomain_access'] = $allowSubdomain;
        $validated['allow_company_subdomain'] = $allowSubdomain;
        $validated['allow_custom_domain'] = $request->has('allow_custom_domain')
            ? $request->boolean('allow_custom_domain', true)
            : (bool) $company->allow_custom_domain;
        $validated['allow_company_admin_portal'] = $request->boolean('allow_company_admin_portal', true);
        $validated['allow_sub_admin_management'] = $request->boolean('allow_sub_admin_management', true);
        $validated['max_sub_admins'] = $request->filled('max_sub_admins') ? (int) $request->input('max_sub_admins') : null;
        $validated['company_type'] = $request->input('company_type', $company->company_type ?? 'company');
        if ($request->filled('industry_id')) {
            $validated['industry'] = Industry::whereKey((int) $request->input('industry_id'))->value('name') ?: ($validated['industry'] ?? $company->industry);
        } elseif ($request->has('industry_id') && ! $request->filled('industry_id')) {
            $validated['industry_id'] = null;
        }
        $validated['portal_mode'] = $request->input('portal_mode', $company->portal_mode ?? Company::PORTAL_MODE_CORPORATE);
        $validated['identity_mode'] = $request->input('identity_mode', $company->identity_mode ?? Company::IDENTITY_MODE_NETWORK);
        $validated['allow_multiple_profiles_per_contact'] = $request->boolean('allow_multiple_profiles_per_contact');
        $validated['require_candidate_approval'] = $request->boolean('require_candidate_approval');
        $validated['share_jobs_pool'] = $request->boolean('share_jobs_pool');
        $validated['share_candidate_pool'] = $request->boolean('share_candidate_pool');
        $validated['share_referral_pool'] = $request->boolean('share_referral_pool');
        $validated['access_shared_jobs'] = $request->boolean('access_shared_jobs');
        $validated['access_shared_candidates'] = $request->boolean('access_shared_candidates');

        $approvalStatus = $request->input('approval_status', $company->approval_status ?? Company::APPROVAL_APPROVED);
        $validated['approval_status'] = $approvalStatus;
        $validated['is_active'] = $request->has('is_active') && $approvalStatus === Company::APPROVAL_APPROVED;

        if ($approvalStatus === Company::APPROVAL_APPROVED && ! $company->approved_at) {
            $validated['approved_at'] = now();
            $validated['approved_by'] = Auth::guard('admin')->id();
        }

        if ($request->hasFile('logo')) {
            if ($company->logo && ! str_starts_with($company->logo, 'uploads/')) {
                Storage::disk('public')->delete($company->logo);
            }
            $validated['logo'] = $request->file('logo')->store('companies/logos', 'public');
        }

        $validated['social_media_links'] = $request->input('social_media_links', []);
        $validated['job_categories'] = $request->input('job_categories', []);
        $validated['contact_info'] = $request->input('contact_info', []);

        if ($request->filled('password')) {
            $validated['password'] = bcrypt($request->password);
        } else {
            unset($validated['password']);
        }

        $company->update($validated);
        $this->syncPrimaryDomain($company);
        $this->companyResolver->clearCacheForCompany($company, $oldHosts);

        ActivityLog::record('company.updated_by_admin', Auth::guard('admin')->user(), $company, $company->id, [], $request);

        return redirect()->route('admin.companies.index')->with('success', 'Company updated successfully.');
    }

    public function approve(Request $request, Company $company)
    {
        $company->update([
            'approval_status' => Company::APPROVAL_APPROVED,
            'is_active' => true,
            'approved_at' => now(),
            'approved_by' => Auth::guard('admin')->id(),
            'rejection_reason' => null,
        ]);

        $this->syncPrimaryDomain($company);
        app(FeatureAuthorizationService::class)->cloneDefaultRolesToCompany($company);
        $this->companyResolver->clearCacheForCompany($company);

        ActivityLog::record('company.approved', Auth::guard('admin')->user(), $company, $company->id, [], $request);

        return back()->with('success', "{$company->name} has been approved and activated.");
    }

    public function reject(Request $request, Company $company)
    {
        $request->validate([
            'rejection_reason' => 'nullable|string|max:500',
        ]);

        $company->update([
            'approval_status' => Company::APPROVAL_REJECTED,
            'is_active' => false,
            'rejection_reason' => $request->input('rejection_reason'),
        ]);

        $this->companyResolver->clearCacheForCompany($company);

        ActivityLog::record('company.rejected', Auth::guard('admin')->user(), $company, $company->id, [
            'reason' => $request->input('rejection_reason'),
        ], $request);

        return back()->with('success', "{$company->name} has been rejected.");
    }

    public function suspend(Request $request, Company $company)
    {
        $company->update([
            'approval_status' => Company::APPROVAL_SUSPENDED,
            'is_active' => false,
        ]);

        $this->companyResolver->clearCacheForCompany($company);

        ActivityLog::record('company.suspended', Auth::guard('admin')->user(), $company, $company->id, [], $request);

        return back()->with('success', "{$company->name} portal has been suspended.");
    }

    public function activate(Request $request, Company $company)
    {
        $company->update([
            'approval_status' => Company::APPROVAL_APPROVED,
            'is_active' => true,
            'approved_at' => $company->approved_at ?? now(),
            'approved_by' => $company->approved_by ?? Auth::guard('admin')->id(),
        ]);

        $this->companyResolver->clearCacheForCompany($company);

        ActivityLog::record('company.activated', Auth::guard('admin')->user(), $company, $company->id, [], $request);

        return back()->with('success', "{$company->name} portal has been activated.");
    }

    public function saveFeatureOverrides(Request $request, Company $company)
    {
        $enabledInput = $request->input('overrides', []);
        $companyFeatures = Feature::query()->active()->forCompany()->get();
        $adminId = Auth::guard('admin')->id();

        foreach ($companyFeatures as $feature) {
            $setting = $enabledInput[$feature->id] ?? 'default';
            if ($setting === 'default') {
                CompanyFeatureOverride::where('company_id', $company->id)
                    ->where('feature_id', $feature->id)
                    ->delete();

                continue;
            }

            CompanyFeatureOverride::updateOrCreate(
                ['company_id' => $company->id, 'feature_id' => $feature->id],
                [
                    'is_enabled' => $setting === 'enabled',
                    'updated_by' => $adminId,
                ]
            );
        }

        app(FeatureAuthorizationService::class)->cloneDefaultRolesToCompany($company, false);
        $this->companyResolver->clearCacheForCompany($company);

        ActivityLog::record('company.feature_overrides_updated', Auth::guard('admin')->user(), $company, $company->id, [], $request);

        return back()->with('success', 'Company feature entitlements updated successfully.');
    }

    public function syncDefaultRoles(Request $request, Company $company)
    {
        $count = app(FeatureAuthorizationService::class)->cloneDefaultRolesToCompany($company, $request->boolean('overwrite'));

        ActivityLog::record('company.roles_synced', Auth::guard('admin')->user(), $company, $company->id, ['count' => $count], $request);

        return back()->with('success', "Synced {$count} role template(s) into {$company->name}.");
    }

    public function updateGovernance(Request $request, Company $company)
    {
        $validated = $request->validate([
            'max_sub_admins' => 'nullable|integer|min:0',
        ]);

        $allowSubdomain = ($request->has('allow_company_subdomain') || $request->has('allow_subdomain_access'))
            ? ($request->boolean('allow_company_subdomain') || $request->boolean('allow_subdomain_access'))
            : false;

        $allowCustomDomain = $request->has('allow_custom_domain')
            ? $request->boolean('allow_custom_domain')
            : (bool) $company->allow_custom_domain;

        $company->update([
            'allow_subdomain_access' => $allowSubdomain,
            'allow_company_subdomain' => $allowSubdomain,
            'allow_custom_domain' => $allowCustomDomain,
            'allow_company_admin_portal' => $request->boolean('allow_company_admin_portal'),
            'allow_sub_admin_management' => $request->boolean('allow_sub_admin_management'),
            'max_sub_admins' => $validated['max_sub_admins'] ?? null,
        ]);

        $this->companyResolver->clearCacheForCompany($company);

        ActivityLog::record('company.governance_updated', Auth::guard('admin')->user(), $company, $company->id, [], $request);

        return back()->with('success', 'Subdomain, custom domain, and sub-admin governance updated cleanly.');
    }

    public function addDomain(Request $request, Company $company)
    {
        $normalized = Domain::normalizeHost($request->input('domain'));
        $request->merge(['domain' => $normalized]);

        $validated = $request->validate([
            'domain' => 'required|string|max:255|unique:domains,domain',
            'type' => 'required|in:subdomain,custom_domain',
            'is_primary' => 'nullable|boolean',
            'mark_verified' => 'nullable|boolean',
        ]);

        if ($request->boolean('is_primary')) {
            $company->domains()->update(['is_primary' => false]);
        }

        $isDevVerified = $request->boolean('mark_verified')
            || str_ends_with($normalized, '.local')
            || $normalized === 'localhost';

        $domain = Domain::create([
            'company_id' => $company->id,
            'domain' => $normalized,
            'type' => $validated['type'],
            'is_primary' => $request->boolean('is_primary') || $company->domains()->count() === 0,
            'dns_record_type' => 'CNAME',
            'dns_target' => parse_url((string) config('app.url'), PHP_URL_HOST) ?: 'portal.ariseup.com',
            'verification_token' => Str::random(32),
            'is_verified' => $isDevVerified,
            'verified_at' => $isDevVerified ? now() : null,
            'ssl_status' => $isDevVerified ? 'active' : 'pending',
            'status' => $isDevVerified ? Domain::STATUS_ACTIVE : Domain::STATUS_PENDING,
        ]);

        if ($domain->is_primary && ! $company->subdomain) {
            $company->update(['subdomain' => $domain->domain]);
        }

        $this->companyResolver->clearCacheForCompany($company, [$domain->domain]);
        try {
            Artisan::call('domains:provision-ssl');
        } catch (\Throwable) {
        }

        ActivityLog::record('company.domain_added', Auth::guard('admin')->user(), $domain, $company->id, [
            'domain' => $domain->domain,
        ], $request);

        return back()->with('success', "Domain {$domain->domain} added.");
    }

    public function verifyDomain(Request $request, Company $company, Domain $domain)
    {
        if ((int) $domain->company_id !== (int) $company->id) {
            abort(404);
        }

        $verified = false;
        if (str_ends_with($domain->domain, '.local')
            || $domain->domain === 'localhost'
            || $request->boolean('force_verify')
        ) {
            $verified = true;
        } elseif (function_exists('dns_get_record')) {
            $records = @dns_get_record($domain->domain, DNS_CNAME + DNS_A);
            $verified = is_array($records) && count($records) > 0;
        }

        $domain->last_checked_at = now();
        if ($verified) {
            $domain->is_verified = true;
            $domain->verified_at = now();
            $domain->status = Domain::STATUS_ACTIVE;
            $domain->ssl_status = 'active';
        }
        $domain->save();

        $this->companyResolver->clearCacheForCompany($company, [$domain->domain]);
        try {
            Artisan::call('domains:provision-ssl');
        } catch (\Throwable) {
        }

        if (! $verified) {
            return back()->with('error', "DNS record for {$domain->domain} could not be verified yet.");
        }

        ActivityLog::record('company.domain_verified', Auth::guard('admin')->user(), $domain, $company->id, [
            'domain' => $domain->domain,
        ], $request);

        return back()->with('success', "Domain {$domain->domain} verified and activated.");
    }

    public function destroyDomain(Request $request, Company $company, Domain $domain)
    {
        if ((int) $domain->company_id !== (int) $company->id) {
            abort(404);
        }

        $host = $domain->domain;
        $domain->delete();
        $this->companyResolver->clearCacheForCompany($company, [$host]);
        try {
            Artisan::call('domains:provision-ssl');
        } catch (\Throwable) {
        }

        return back()->with('success', "Domain {$host} removed.");
    }

    public function destroy(Company $company)
    {
        $this->companyResolver->clearCacheForCompany($company);

        if ($company->logo && ! str_starts_with($company->logo, 'uploads/')) {
            Storage::disk('public')->delete($company->logo);
        }

        $company->delete();

        return redirect()->route('admin.companies.index')->with('success', 'Company deleted successfully.');
    }

    public function bulkDelete(Request $request)
    {
        $request->validate([
            'ids' => 'required|array',
            'ids.*' => 'exists:companies,id',
        ]);

        $companies = Company::whereIn('id', $request->ids)->get();

        foreach ($companies as $company) {
            $this->companyResolver->clearCacheForCompany($company);
            if ($company->logo && ! str_starts_with($company->logo, 'uploads/')) {
                Storage::disk('public')->delete($company->logo);
            }
            $company->delete();
        }

        return redirect()->route('admin.companies.index')->with('success', 'Companies deleted successfully.');
    }

    private function syncPrimaryDomain(Company $company): void
    {
        $host = Domain::normalizeHost($company->subdomain);
        if (! $host) {
            return;
        }

        $existing = Domain::where('domain', $host)->first();
        if ($existing && (int) $existing->company_id !== (int) $company->id) {
            return;
        }

        $status = $company->isApprovedAndActive() ? Domain::STATUS_ACTIVE : Domain::STATUS_PENDING;

        if ($existing) {
            $existing->update([
                'is_verified' => true,
                'verified_at' => $existing->verified_at ?? now(),
                'status' => $status,
                'ssl_status' => 'active',
            ]);

            return;
        }

        $company->domains()->update(['is_primary' => false]);
        Domain::create([
            'company_id' => $company->id,
            'domain' => $host,
            'type' => Domain::TYPE_SUBDOMAIN,
            'is_primary' => true,
            'dns_record_type' => 'CNAME',
            'dns_target' => parse_url((string) config('app.url'), PHP_URL_HOST) ?: 'portal.ariseup.com',
            'verification_token' => Str::random(32),
            'is_verified' => true,
            'verified_at' => now(),
            'ssl_status' => 'active',
            'status' => $status,
        ]);
    }
}

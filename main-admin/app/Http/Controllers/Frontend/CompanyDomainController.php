<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Domain;
use App\Services\CompanyPortalContext;
use App\Support\CompanyResolver;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CompanyDomainController extends Controller
{
    public function __construct(
        private readonly \App\Services\BillingAndQuotaService $billing,
    ) {
    }

    public function index()
    {
        $company = CompanyPortalContext::company();
        abort_if(!$company, 403);

        $domains = $company->domains()->orderByDesc('is_primary')->orderBy('domain')->get();
        $plan = $this->billing->effectivePlanForCompany($company);

        return view('company.domains.index', compact('company', 'domains', 'plan'));
    }

    public function store(Request $request)
    {
        $company = CompanyPortalContext::company();
        abort_if(!$company, 403);

        $type = $request->input('type', Domain::TYPE_CUSTOM) === Domain::TYPE_SUBDOMAIN
            ? Domain::TYPE_SUBDOMAIN
            : Domain::TYPE_CUSTOM;

        $plan = $this->billing->effectivePlanForCompany($company);

        if ($type === Domain::TYPE_SUBDOMAIN) {
            if (!$company->allow_subdomain_access || !$company->allow_company_subdomain || ($plan && !$plan->allow_company_subdomain)) {
                return back()->with('error', 'Subdomain access is currently disabled for your company.');
            }

            $label = strtolower(trim((string) $request->input('subdomain_label', $request->input('domain'))));
            $label = preg_replace('/\.ariseup\.in$/', '', $label) ?? $label;

            if (!Domain::isValidSubdomainLabel($label)) {
                return back()->withInput()->with('error', 'Subdomain label must be 2–63 alphanumeric/hyphen characters and not a reserved keyword.');
            }

            $normalized = $label . '.ariseup.in';
            $request->merge(['domain' => $normalized]);
        } else {
            if (!$company->allow_custom_domain || ($plan && !$plan->allow_custom_domain)) {
                return back()->with('error', 'Custom domains are not enabled for your company or subscription plan.');
            }

            $normalized = Domain::normalizeHost($request->input('domain'));
            $request->merge(['domain' => $normalized]);
        }

        $request->validate([
            'domain' => 'required|string|max:255|unique:domains,domain',
        ]);

        $token = Str::random(32);
        $isDevVerified = str_ends_with($normalized, '.local') || $type === Domain::TYPE_SUBDOMAIN;

        $domain = Domain::create([
            'company_id' => $company->id,
            'domain' => $normalized,
            'type' => $type,
            'is_primary' => $company->domains()->count() === 0,
            'dns_record_type' => $type === Domain::TYPE_SUBDOMAIN ? 'CNAME' : 'CNAME',
            'dns_target' => parse_url((string) config('app.url'), PHP_URL_HOST) ?: 'portal.ariseup.in',
            'verification_token' => $token,
            'dns_txt_record' => 'ariseup-verify=' . $token,
            'is_verified' => $isDevVerified,
            'verified_at' => $isDevVerified ? now() : null,
            'ssl_status' => $isDevVerified ? 'active' : 'pending',
            'status' => $isDevVerified && $company->isApprovedAndActive() ? Domain::STATUS_ACTIVE : Domain::STATUS_PENDING,
        ]);

        if ($type === Domain::TYPE_SUBDOMAIN && !$company->subdomain) {
            $company->update(['subdomain' => $domain->domain]);
        }

        app(CompanyResolver::class)->clearCacheForCompany($company, [$domain->domain]);
        try {
            \Illuminate\Support\Facades\Artisan::call('domains:provision-ssl');
        } catch (\Throwable) {
        }
        ActivityLog::record('company.domain_submitted', CompanyPortalContext::user(), $domain, $company->id, [], $request);

        return back()->with('success', $type === Domain::TYPE_SUBDOMAIN
            ? "Subdomain {$domain->domain} claimed and activated."
            : "Domain {$domain->domain} added. Configure your CNAME or TXT record and click Verify DNS.");
    }

    public function verify(Request $request, Domain $domain)
    {
        $company = CompanyPortalContext::company();
        abort_if(!$company || (int) $domain->company_id !== (int) $company->id, 404);

        $verified = str_ends_with($domain->domain, '.local') || $domain->domain === 'localhost';
        if (!$verified && function_exists('dns_get_record')) {
            $records = @dns_get_record($domain->domain, DNS_CNAME | DNS_A | DNS_TXT);
            if (is_array($records)) {
                foreach ($records as $rec) {
                    if (!empty($rec['target']) && strtolower((string) $rec['target']) === strtolower((string) $domain->dns_target)) {
                        $verified = true;
                        break;
                    }
                    if (!empty($rec['txt']) && $domain->dns_txt_record && str_contains((string) $rec['txt'], $domain->dns_txt_record)) {
                        $verified = true;
                        break;
                    }
                    if (!empty($rec['ip'])) {
                        $verified = true;
                        break;
                    }
                }
            }
        }

        $domain->update([
            'last_checked_at' => now(),
            'is_verified' => $verified,
            'verified_at' => $verified ? now() : null,
            'ssl_status' => $verified ? 'active' : 'pending',
            'status' => $verified && $company->isApprovedAndActive() ? Domain::STATUS_ACTIVE : Domain::STATUS_PENDING,
        ]);

        app(CompanyResolver::class)->clearCacheForCompany($company, [$domain->domain]);
        try {
            \Illuminate\Support\Facades\Artisan::call('domains:provision-ssl');
        } catch (\Throwable) {
        }

        return $verified
            ? back()->with('success', "Domain {$domain->domain} verified cleanly.")
            : back()->with('error', "DNS record for {$domain->domain} is not pointing to {$domain->dns_target} or matching TXT {$domain->dns_txt_record} yet.");
    }

    public function toggleStatus(Domain $domain)
    {
        $company = CompanyPortalContext::company();
        abort_if(!$company || (int) $domain->company_id !== (int) $company->id, 404);

        $nextStatus = $domain->status === Domain::STATUS_ACTIVE ? Domain::STATUS_SUSPENDED : Domain::STATUS_ACTIVE;
        $domain->update(['status' => $nextStatus]);

        app(CompanyResolver::class)->clearCacheForCompany($company, [$domain->domain]);
        try {
            \Illuminate\Support\Facades\Artisan::call('domains:provision-ssl');
        } catch (\Throwable) {
        }

        return back()->with('success', "Domain {$domain->domain} status changed to {$nextStatus}.");
    }
}

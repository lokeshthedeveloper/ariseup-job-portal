<?php

namespace App\Http\Middleware;

use App\Models\Company;
use App\Services\BillingAndQuotaService;
use App\Services\CompanyPortalContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureCompanyVerified
{
    public function handle(Request $request, Closure $next): Response
    {
        $company = CompanyPortalContext::company()?->fresh();

        if (! $company) {
            return $next($request);
        }

        if ($company->approval_status === Company::APPROVAL_SUSPENDED) {
            CompanyPortalContext::logoutAll();

            return redirect()->route('company.login')
                ->withErrors(['email' => 'This company portal is suspended. Contact platform support.']);
        }

        $plan = app(BillingAndQuotaService::class)->effectivePlanForCompany($company);
        if (! $company->allow_company_admin_portal || ($plan && ! $plan->allow_company_admin_portal)) {
            CompanyPortalContext::logoutAll();

            return redirect()->route('company.login')
                ->withErrors(['email' => 'Company Admin Portal access has been disabled by platform administration.']);
        }

        $emailVerified = $company->email_verified_at !== null;
        $phoneVerified = $company->phone_verified_at !== null;

        if (! $emailVerified || ! $phoneVerified) {
            session([
                'verification_needed' => [
                    'email' => ! $emailVerified,
                    'phone' => ! $phoneVerified,
                ],
            ]);

            return redirect()->route('company.verify-otp')
                ->with('error', 'Please verify your account to continue.');
        }

        return $next($request);
    }
}

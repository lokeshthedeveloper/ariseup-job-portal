<?php

namespace App\Http\Middleware;

use App\Services\CompanyPortalContext;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class IsCompany
{
    /**
     * Allow either authenticated Company owners or active CompanyUser staff.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::guard('company_user')->check()) {
            $staff = Auth::guard('company_user')->user();
            if (! $staff || ! $staff->isActive()) {
                Auth::guard('company_user')->logout();

                return redirect()->route('company.login')
                    ->with('error', 'Your company staff account is inactive.');
            }

            return $next($request);
        }

        if (Auth::guard('company')->check()) {
            return $next($request);
        }

        if (! CompanyPortalContext::company()) {
            return redirect()->route('company.login')
                ->with('error', 'Please login to access the company portal.');
        }

        return $next($request);
    }
}

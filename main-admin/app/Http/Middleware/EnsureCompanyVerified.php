<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureCompanyVerified
{
    /**
     * Handle an incoming request.
     *
     * The guard's user IS the Company model directly, so we read
     * email_verified_at and phone_verified_at straight from it.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        /** @var \App\Models\Company $company */
        $company = Auth::guard('company')->user();

        if (!$company) {
            return $next($request);
        }

        $emailVerified = $company->email_verified_at !== null;
        $phoneVerified = $company->phone_verified_at !== null;

        if (!$emailVerified || !$phoneVerified) {
            session([
                'verification_needed' => [
                    'email' => !$emailVerified,
                    'phone' => !$phoneVerified,
                ]
            ]);

            return redirect()->route('company.verify-otp')
                ->with('error', 'Please verify your account to continue.');
        }

        return $next($request);
    }
}

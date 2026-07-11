<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class IsCompany
{
    /**
     * Handle an incoming request.
     *
     * Ensures the request is authenticated via the 'company' guard.
     * Since the guard uses the Company model directly, any authenticated
     * user on this guard IS a company — no role check needed.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (!Auth::guard('company')->check()) {
            return redirect()->route('company.login')
                ->with('error', 'Please login to access the company portal.');
        }

        return $next($request);
    }
}

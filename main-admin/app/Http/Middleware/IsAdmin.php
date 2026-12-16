<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class IsAdmin
{
    /**
     * Handle an incoming request for the admin guard.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $guard = Auth::guard('admin');

        if (! $guard->check()) {
            return redirect()->route('admin.login')->with('error', 'Please login to access admin area.');
        }

        $admin = $guard->user();
        if (! $admin || (method_exists($admin, 'isAdmin') && ! $admin->isAdmin())) {
            $guard->logout();

            return redirect()->route('admin.login')->with('error', 'Your administrator account is inactive.');
        }

        return $next($request);
    }
}

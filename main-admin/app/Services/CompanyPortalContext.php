<?php

namespace App\Services;

use App\Models\Company;
use App\Models\CompanyUser;
use Illuminate\Support\Facades\Auth;

class CompanyPortalContext
{
    public static function user(): Company|CompanyUser|null
    {
        if (Auth::guard('company_user')->check()) {
            return Auth::guard('company_user')->user();
        }

        if (Auth::guard('company')->check()) {
            return Auth::guard('company')->user();
        }

        return null;
    }

    public static function company(): ?Company
    {
        if (Auth::guard('company_user')->check()) {
            /** @var CompanyUser|null $staff */
            $staff = Auth::guard('company_user')->user();

            return $staff?->company;
        }

        if (Auth::guard('company')->check()) {
            /** @var Company|null $company */
            $company = Auth::guard('company')->user();

            return $company;
        }

        return null;
    }

    public static function guardName(): ?string
    {
        if (Auth::guard('company_user')->check()) {
            return 'company_user';
        }

        if (Auth::guard('company')->check()) {
            return 'company';
        }

        return null;
    }

    public static function logoutAll(): void
    {
        if (Auth::guard('company')->check()) {
            Auth::guard('company')->logout();
        }
        if (Auth::guard('company_user')->check()) {
            Auth::guard('company_user')->logout();
        }
    }
}

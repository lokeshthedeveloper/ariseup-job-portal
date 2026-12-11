<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\CompanyUser;
use App\Services\CompanyPortalContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

class CompanyController extends Controller
{
    /**
     * Show the company login form.
     */
    public function login()
    {
        if (CompanyPortalContext::company()) {
            return redirect()->route('company.dashboard');
        }

        return view('company.auth.login');
    }

    /**
     * Handle company login submission (supports both Company owner and CompanyUser staff).
     */
    public function loginSubmit(Request $request)
    {
        $request->validate([
            'email'    => 'required|email',
            'password' => 'required',
        ]);

        $resolvedTenant = app(\App\Support\CompanyResolver::class)->resolveDetailedFromRequest($request);
        $resolvedCompany = $resolvedTenant['company'] ?? null;

        if ($resolvedTenant['status'] === 'suspended') {
            return back()->withErrors(['email' => 'This company portal is suspended.']);
        }

        if (Auth::guard('company')->attempt(
            $request->only('email', 'password'),
            $request->filled('remember')
        )) {
            /** @var \App\Models\Company $company */
            $company = Auth::guard('company')->user();

            if ($resolvedCompany && (int) $resolvedCompany->id !== (int) $company->id) {
                Auth::guard('company')->logout();
                return back()->withErrors(['email' => 'This account does not belong to the active portal domain.']);
            }

            if ($company->approval_status === Company::APPROVAL_SUSPENDED) {
                Auth::guard('company')->logout();
                return back()->withErrors(['email' => 'This company account has been suspended.']);
            }

            $plan = app(\App\Services\BillingAndQuotaService::class)->effectivePlanForCompany($company);
            if (!$company->allow_company_admin_portal || ($plan && !$plan->allow_company_admin_portal)) {
                Auth::guard('company')->logout();
                return back()->withErrors(['email' => 'Company Admin Portal access is disabled for this account.']);
            }

            if (!$company->email_verified_at && !$company->phone_verified_at) {
                return redirect()->route('company.verify-otp');
            }

            return redirect()->route('company.dashboard');
        }

        // Check CompanyUser staff login (tenant-scoped when portal hostname resolves to a company)
        $staffQuery = CompanyUser::with('company')->where('email', strtolower(trim((string) $request->email)));
        if ($resolvedCompany) {
            $staffQuery->where('company_id', $resolvedCompany->id);
        }
        $staff = $staffQuery->first();

        if ($staff && Hash::check((string) $request->password, $staff->password)) {
            if (!$staff->isActive()) {
                return back()->withErrors(['email' => 'Your staff account is inactive. Please contact your company administrator.']);
            }

            $staffCompany = $staff->company;
            if (!$staffCompany || $staffCompany->approval_status === Company::APPROVAL_SUSPENDED || !$staffCompany->is_active) {
                return back()->withErrors(['email' => 'Your company portal is suspended or inactive.']);
            }

            $plan = app(\App\Services\BillingAndQuotaService::class)->effectivePlanForCompany($staffCompany);
            if (!$staffCompany->allow_company_admin_portal || ($plan && !$plan->allow_company_admin_portal)) {
                return back()->withErrors(['email' => 'Company Admin Portal access is disabled for your company.']);
            }

            Auth::guard('company_user')->login($staff, $request->filled('remember'));
            $staff->forceFill(['last_login_at' => now()])->save();

            return redirect()->route('company.dashboard');
        }

        return back()->withErrors(['email' => 'The provided credentials are incorrect.']);
    }

    /**
     * Handle company logout.
     */
    public function logout(Request $request)
    {
        CompanyPortalContext::logoutAll();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('company.login');
    }

    /**
     * Show the company registration form.
     */
    public function register(Request $request)
    {
        $initialStep = 1;

        if (Auth::guard('company')->check()) {
            /** @var \App\Models\Company $company */
            $company = Auth::guard('company')->user();

            // Already fully verified → send to dashboard
            if ($company->email_verified_at || $company->phone_verified_at) {
                return redirect()->route('company.dashboard')
                    ->with('info', 'Your profile is already complete. If you need to make changes, please contact the administrator.');
            }

            // Has a name but not verified → OTP step
            if ($company->name && !$company->email_verified_at && !$company->phone_verified_at) {
                return redirect()->route('company.verify-otp');
            }

            $initialStep = 2;
        }

        if ($request->has('step')) {
            $initialStep = (int) $request->step;
        }

        $companyId = Auth::guard('company')->id();
        $countries = \App\Models\Country::where('status', 1)->orderBy('name')->get();
        $industries = \App\Models\Industry::where('status', 1)->orderBy('name')->get();

        return view('company.auth.register', compact('countries', 'industries', 'initialStep', 'companyId'));
    }

    /**
     * Show the OTP verification form.
     */
    public function showVerifyOtp()
    {
        /** @var \App\Models\Company $company */
        $company = Auth::guard('company')->user();

        if (!$company) {
            return redirect()->route('company.login');
        }

        $emailVerified = $company->email_verified_at !== null;
        $phoneVerified = $company->phone_verified_at !== null;

        if ($emailVerified && $phoneVerified) {
            return redirect()->route('company.dashboard')
                ->with('success', 'Your account is already verified.');
        }

        $verificationNeeded = session('verification_needed', [
            'email' => !$emailVerified,
            'phone' => !$phoneVerified,
        ]);

        return view('company.auth.verify-otp', [
            'email'              => $company->email,
            'phone'              => $company->phone ?? '',
            'emailVerified'      => $emailVerified,
            'phoneVerified'      => $phoneVerified,
            'verificationNeeded' => $verificationNeeded,
        ]);
    }

    // -------------------------------------------------------------------------
    // Location AJAX helpers
    // -------------------------------------------------------------------------

    public function getStates($country_id)
    {
        return response()->json(
            \App\Models\State::where('country_id', $country_id)->where('status', 1)->get()
        );
    }

    public function getDistricts($state_id)
    {
        return response()->json(
            \App\Models\District::where('state_id', $state_id)->where('status', 1)->get()
        );
    }

    public function getCities($district_id)
    {
        return response()->json(
            \App\Models\City::where('district_id', $district_id)->where('status', 1)->get()
        );
    }

    // -------------------------------------------------------------------------
    // Registration (web form — single-step)
    // -------------------------------------------------------------------------

    /**
     * Handle company registration submission.
     *
     * Creates the Company record directly with auth fields.
     * No separate User record is needed.
     */
    public function registerSubmit(Request $request)
    {
        $request->validate([
            'contact_name'   => 'required|string|max:255',
            'email'          => 'required|string|email|max:255|unique:companies,email',
            'password'       => 'required|string|min:8|confirmed',
            'name'           => 'required|string|max:255',
            'phone'          => 'required|string|max:20',
            'country'        => 'required|exists:countries,id',
            'state'          => 'required|exists:states,id',
            'district'       => 'required|exists:districts,id',
            'city'           => 'required|exists:cities,id',
            'terms_accepted' => 'sometimes|accepted',
        ]);

        $country  = \App\Models\Country::find($request->country)->name;
        $state    = \App\Models\State::find($request->state)->name;
        $district = \App\Models\District::find($request->district)->name;
        $city     = \App\Models\City::find($request->city)->name;

        $company = Company::create([
            'contact_name'      => $request->contact_name,
            'email'             => $request->email,
            'password'          => $request->password, // hashed by model cast
            'name'              => $request->name,
            'phone'             => $request->phone,
            'company_email'     => $request->email,
            'country'           => $country,
            'state'             => $state,
            'district'          => $district,
            'city'              => $city,
            'address'           => "$city, $state, $country",
            'terms_accepted_at' => now(),
            'approval_status'   => Company::APPROVAL_PENDING,
            'is_active'         => false,
        ]);

        Auth::guard('company')->login($company);

        return redirect()->route('company.dashboard')->with('success', 'Registration successful!');
    }

    // -------------------------------------------------------------------------
    // Password reset
    // -------------------------------------------------------------------------

    public function forgotPassword()
    {
        return view('company.auth.forgot-password');
    }

    public function forgotPasswordSubmit(Request $request)
    {
        $request->validate(['email' => 'required|email']);
        $email = strtolower(trim((string) $request->email));

        $broker = Company::where('email', $email)->exists() ? 'companies' : 'company_users';
        $status = Password::broker($broker)->sendResetLink(['email' => $email]);

        if ($status === Password::RESET_LINK_SENT || $status === Password::INVALID_USER) {
            return back()->with('status', 'If a company account is registered with this email, a password reset link has been sent.');
        }

        return back()->withErrors(['email' => __($status)]);
    }

    public function resetPassword($token)
    {
        return view('company.auth.reset-password', ['token' => $token]);
    }

    public function resetPasswordSubmit(Request $request)
    {
        $request->validate([
            'token'    => 'required',
            'email'    => 'required|email',
            'password' => 'required|confirmed|min:8',
        ]);

        $email = strtolower(trim((string) $request->email));

        if (Company::where('email', $email)->exists()) {
            $status = Password::broker('companies')->reset(
                $request->only('email', 'password', 'password_confirmation', 'token'),
                function (Company $company, string $password) {
                    $company->forceFill([
                        'password' => $password,
                    ])->setRememberToken(Str::random(60));
                    $company->save();
                }
            );
        } else {
            $status = Password::broker('company_users')->reset(
                $request->only('email', 'password', 'password_confirmation', 'token'),
                function (CompanyUser $staff, string $password) {
                    $staff->forceFill([
                        'password' => $password,
                        'must_reset_password' => false,
                    ])->setRememberToken(Str::random(60));
                    $staff->save();
                }
            );
        }

        if ($status === Password::PASSWORD_RESET) {
            return redirect()->route('company.login')->with('status', __($status));
        }

        return back()->withErrors(['email' => __($status)]);
    }

    // -------------------------------------------------------------------------
    // Dashboard & profile
    // -------------------------------------------------------------------------

    public function dashboard(\App\Services\BillingAndQuotaService $billingService)
    {
        $company = CompanyPortalContext::company();
        if (!$company) {
            return redirect()->route('company.login');
        }

        if (!$company->email_verified_at && !$company->phone_verified_at) {
            return redirect()->route('company.verify-otp')
                ->with('error', 'Please verify your account first.');
        }

        $totalJobs = \App\Models\JobPosting::where('company_id', $company->id)->count();
        $activeJobs = \App\Models\JobPosting::where('company_id', $company->id)->where('status', 'active')->count();
        $resumeEarnings = (float) \App\Models\ResumeServiceOrder::where('company_id', $company->id)
            ->where('status', 'completed')
            ->sum('amount');

        $companyWallet = app(\App\Services\WalletLedgerService::class)->getOrCreateWallet($company->id, $company);

        $data = [
            'employee_count'   => \App\Models\CompanyEmployee::where('company_id', $company->id)
                ->where('status', \App\Models\CompanyEmployee::STATUS_ACTIVE)
                ->count(),
            'employer_count'   => \App\Models\Employer::where('company_id', $company->id)->count(),
            'referral_count'   => \App\Models\Referral::where('company_id', $company->id)->count(),
            'total_earning'    => $resumeEarnings,
            'total_post_jobs'  => $totalJobs,
            'active_jobs'      => $activeJobs,
            'inactive_jobs'    => max(0, $totalJobs - $activeJobs),
            'wallet_resume_credits' => (float) $companyWallet->total_credits,
            'wallet_comm_credits' => (int) ($companyWallet->email_credits + $companyWallet->sms_credits),
            'resume_unlocks'   => \App\Models\ResumeUnlock::where('company_id', $company->id)->count(),
            'active_campaigns' => \App\Models\ReferralCampaign::where('company_id', $company->id)->where('status', 'active')->count(),
        ];

        $recentApplications = \App\Models\JobApplication::where('company_id', $company->id)
            ->with(['employee:id,fullname,email', 'jobPosting:id,title', 'currentStage:id,name,color'])
            ->latest('id')
            ->limit(6)
            ->get();

        $recentActivity = \App\Models\ActivityLog::where('company_id', $company->id)
            ->latest('id')
            ->limit(6)
            ->get();

        $usageSummary = $billingService->companyUsageSummary($company);

        return view('company.dashboard', compact('data', 'company', 'recentApplications', 'recentActivity', 'usageSummary'));
    }

    public function profile()
    {
        $company = CompanyPortalContext::company();
        if (!$company) {
            return redirect()->route('company.login');
        }

        if (!$company->email_verified_at && !$company->phone_verified_at) {
            return redirect()->route('company.verify-otp')
                ->with('error', 'Please verify your account first.');
        }

        return view('company.profile.edit', compact('company'));
    }

    public function updateProfile(Request $request)
    {
        $company = CompanyPortalContext::company();
        if (!$company) {
            return redirect()->route('company.login');
        }

        $request->validate([
            'name'         => 'required|string|max:255',
            'portal_mode'  => 'nullable|in:corporate_erp,hyperlocal_services,hybrid',
            'contact_name' => 'nullable|string|max:255',
            'company_email'=> 'nullable|email|max:255',
            'phone'        => 'nullable|string|max:20',
            'logo'         => 'nullable|image|mimes:jpeg,png,jpg,gif,svg|max:2048',
            'address'      => 'nullable|string|max:255',
            'city'         => 'nullable|string|max:100',
            'state'        => 'nullable|string|max:100',
            'country'      => 'nullable|string|max:100',
            'facebook'     => 'nullable|url',
            'linkedin'     => 'nullable|url',
            'youtube'      => 'nullable|url',
            'twitter'      => 'nullable|url',
        ]);

        if ($request->hasFile('logo')) {
            if ($company->logo && !str_starts_with($company->logo, 'uploads/')) {
                \Illuminate\Support\Facades\Storage::disk('public')->delete($company->logo);
            }
            $company->logo = $request->file('logo')->store('companies/logos', 'public');
        }

        $company->name          = $request->name;
        $company->contact_name  = $request->contact_name;
        $company->company_email = $request->company_email;
        $company->phone         = $request->phone;
        $company->address       = $request->address;
        $company->city          = $request->city;
        $company->state         = $request->state;
        $company->country       = $request->country;
        $company->social_media_links = [
            'facebook' => $request->facebook,
            'linkedin' => $request->linkedin,
            'youtube'  => $request->youtube,
            'twitter'  => $request->twitter,
        ];

        if ($request->filled('portal_mode')) {
            $company->portal_mode = $request->input('portal_mode');
        }

        $company->require_candidate_approval = $request->boolean('require_candidate_approval');
        if ($request->filled('candidate_privacy_mode') && in_array($request->input('candidate_privacy_mode'), \App\Models\ResumeUnlock::PRIVACY_MODES, true)) {
            $company->candidate_privacy_mode = $request->input('candidate_privacy_mode');
            $company->share_candidate_pool = $company->candidate_privacy_mode !== \App\Models\ResumeUnlock::PRIVACY_PRIVATE;
        }

        if (app(\App\Services\FeatureAuthorizationService::class)->isFeatureEnabledForCompany($company->id, 'shared_network_pool')) {
            $company->share_jobs_pool = $request->boolean('share_jobs_pool');
            $company->share_candidate_pool = $request->boolean('share_candidate_pool');
            $company->share_referral_pool = $request->boolean('share_referral_pool');
            $company->access_shared_jobs = $request->boolean('access_shared_jobs');
            $company->access_shared_candidates = $request->boolean('access_shared_candidates');
        }

        $company->save();
        app(\App\Support\CompanyResolver::class)->clearCacheForCompany($company);

        return redirect()->route('company.profile')->with('success', 'Profile updated successfully.');
    }
}

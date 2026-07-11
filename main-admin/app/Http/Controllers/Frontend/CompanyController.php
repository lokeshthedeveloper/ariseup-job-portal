<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Company;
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
        if (Auth::guard('company')->check()) {
            return redirect()->route('company.dashboard');
        }

        return view('company.auth.login');
    }

    /**
     * Handle company login submission.
     *
     * The company guard now authenticates directly against the companies table,
     * so Auth::guard('company')->user() returns a Company instance.
     */
    public function loginSubmit(Request $request)
    {
        $request->validate([
            'email'    => 'required|email',
            'password' => 'required',
        ]);

        if (Auth::guard('company')->attempt(
            $request->only('email', 'password'),
            $request->filled('remember')
        )) {
            /** @var \App\Models\Company $company */
            $company = Auth::guard('company')->user();

            // Check verification
            if (!$company->email_verified_at && !$company->phone_verified_at) {
                return redirect()->route('company.verify-otp');
            }

            return redirect()->route('company.dashboard');
        }

        return back()->withErrors(['email' => 'The provided credentials are incorrect.']);
    }

    /**
     * Handle company logout.
     */
    public function logout(Request $request)
    {
        Auth::guard('company')->logout();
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
        $countries = \App\Models\Country::where('status', 1)->get();

        return view('company.auth.register', compact('countries', 'initialStep', 'companyId'));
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
            'contact_name' => 'required|string|max:255',
            'email'        => 'required|string|email|max:255|unique:companies,email',
            'password'     => 'required|string|min:8|confirmed',
            'name'         => 'required|string|max:255',
            'phone'        => 'required|string|max:20',
            'country'      => 'required|exists:countries,id',
            'state'        => 'required|exists:states,id',
            'district'     => 'required|exists:districts,id',
            'city'         => 'required|exists:cities,id',
        ]);

        $country  = \App\Models\Country::find($request->country)->name;
        $state    = \App\Models\State::find($request->state)->name;
        $district = \App\Models\District::find($request->district)->name;
        $city     = \App\Models\City::find($request->city)->name;

        $company = Company::create([
            'contact_name'  => $request->contact_name,
            'email'         => $request->email,
            'password'      => $request->password, // hashed by model cast
            'name'          => $request->name,
            'phone'         => $request->phone,
            'company_email' => $request->email,
            'country'       => $country,
            'state'         => $state,
            'district'      => $district,
            'city'          => $city,
            'address'       => "$city, $state, $country",
            'is_active'     => true,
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

        $status = Password::broker('companies')->sendResetLink($request->only('email'));

        if ($status === Password::RESET_LINK_SENT || $status === Password::INVALID_USER) {
            return back()->with('status', 'If a company is registered with this email, a password reset link has been sent.');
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

        $status = Password::broker('companies')->reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (Company $company, string $password) {
                $company->forceFill([
                    'password' => $password,
                ])->setRememberToken(Str::random(60));
                $company->save();
            }
        );

        if ($status === Password::PASSWORD_RESET) {
            return redirect()->route('company.login')->with('status', __($status));
        }

        return back()->withErrors(['email' => __($status)]);
    }

    // -------------------------------------------------------------------------
    // Dashboard & profile
    // -------------------------------------------------------------------------

    public function dashboard()
    {
        /** @var \App\Models\Company $company */
        $company = Auth::guard('company')->user();

        if (!$company->email_verified_at && !$company->phone_verified_at) {
            return redirect()->route('company.verify-otp')
                ->with('error', 'Please verify your account first.');
        }

        $data = [
            'employee_count'   => 120,
            'employer_count'   => 43,
            'referral_count'   => 89,
            'total_earning'    => 24500,
            'total_post_jobs'  => 65,
            'active_jobs'      => 42,
            'inactive_jobs'    => 23,
        ];

        return view('company.dashboard', compact('data'));
    }

    public function profile()
    {
        /** @var \App\Models\Company $company */
        $company = Auth::guard('company')->user();

        if (!$company->email_verified_at && !$company->phone_verified_at) {
            return redirect()->route('company.verify-otp')
                ->with('error', 'Please verify your account first.');
        }

        return view('company.profile.edit', compact('company'));
    }

    public function updateProfile(Request $request)
    {
        /** @var \App\Models\Company $company */
        $company = Auth::guard('company')->user();

        $request->validate([
            'name'         => 'required|string|max:255',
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
            $imageName = time() . '.' . $request->logo->extension();
            $request->logo->move(public_path('uploads/company/logos'), $imageName);
            $company->logo = 'uploads/company/logos/' . $imageName;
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

        $company->save();

        return redirect()->route('company.profile')->with('success', 'Profile updated successfully.');
    }
}

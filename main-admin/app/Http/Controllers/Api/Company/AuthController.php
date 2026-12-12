<?php

namespace App\Http\Controllers\Api\Company;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Services\OtpService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    protected $otpService;

    public function __construct(OtpService $otpService)
    {
        $this->otpService = $otpService;
    }

    /**
     * Step 1: Register Contact & Auth Details
     * Creates the Company record with auth fields only.
     */
    public function registerStep1(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'contact_name' => 'required|string|max:255',
            'email'        => 'required|string|email|max:255|unique:companies,email',
            'password'     => 'required|string|min:8|confirmed',
            'phone'        => 'required|string|max:20|unique:companies,phone',
            'terms_accepted' => 'sometimes|accepted',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'errors' => $validator->errors()], 422);
        }

        try {
            $company = Company::create([
                'contact_name'      => $request->contact_name,
                'email'             => $request->email,
                'password'          => $request->password, // hashed by model cast
                'phone'             => $request->phone,
                'terms_accepted_at' => now(),
                'approval_status'   => Company::APPROVAL_PENDING,
                'is_active'         => false,
            ]);

            Auth::guard('company')->login($company);

            return response()->json([
                'success'    => true,
                'message'    => 'Contact details registered successfully.',
                'company_id' => $company->id,
            ], 201);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => 'Registration failed: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Step 2: Register Company Details
     * Fills in company profile fields on the existing Company record.
     */
    public function registerStep2(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'company_id'   => 'required|exists:companies,id',
            'name'         => 'required|string|max:255',
            'company_type' => 'required|in:company,consultancy',
            'logo'         => 'nullable|string',
            'description'  => 'nullable|string',
            'industry_id'  => 'nullable|exists:industries,id',
            'industry'     => 'nullable|string|max:255',
            'company_size' => 'nullable|string',
            'country'      => 'required|exists:countries,id',
            'state'        => 'required|exists:states,id',
            'district'     => 'required|exists:districts,id',
            'city'         => 'required|exists:cities,id',
            'website'                 => 'nullable|string',
            'social_media_links'      => 'nullable|json',
            'job_categories'          => 'nullable|json',
            'about_us'                => 'nullable|string',
            'open_positions_note'     => 'nullable|string',
            'contact_info'            => 'nullable|json',
            'employee_benefits'       => 'nullable|string',
            'work_culture'            => 'nullable|string',
            'notable_clients_projects'=> 'nullable|string',
            'employee_reviews'        => 'nullable|string',
            'diversity_inclusion'     => 'nullable|string',
            'company_video'           => 'nullable|string',
            'application_process'     => 'nullable|string',
            'legal_information'       => 'nullable|string',
            'subdomain_slug'          => 'nullable|string|max:63',
            'sub_admin_name'          => 'nullable|string|max:150',
            'sub_admin_email'         => 'nullable|email|max:190',
            'sub_admin_password'      => 'nullable|string|min:8',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'errors' => $validator->errors()], 422);
        }

        try {
            /** @var Company $company */
            $company = Company::findOrFail($request->company_id);

            $authedCompanyId = Auth::guard('company')->id();
            if (($authedCompanyId !== null && (int) $authedCompanyId !== (int) $company->id)
                || ($authedCompanyId === null && ($company->email_verified_at !== null || $company->phone_verified_at !== null || $company->name))) {
                return response()->json(['success' => false, 'message' => 'Unauthorized company registration session.'], 403);
            }

            $slug = \App\Helpers\SlugHelper::generateUniqueSlug(Company::class, $request->name, 'slug', $company->id);

            $industryName = $request->industry;
            if ($request->filled('industry_id')) {
                $industryModel = \App\Models\Industry::find($request->industry_id);
                if ($industryModel) {
                    $industryName = $industryModel->name;
                }
            }

            $countryName = \App\Models\Country::find($request->country)?->name ?? (string) $request->country;
            $stateName = \App\Models\State::find($request->state)?->name ?? (string) $request->state;
            $districtName = \App\Models\District::find($request->district)?->name ?? (string) $request->district;
            $cityName = \App\Models\City::find($request->city)?->name ?? (string) $request->city;
            $formattedAddress = implode(', ', array_filter([$cityName, $stateName, $countryName])) ?: null;

            $company->update([
                'name'                    => $request->name,
                'slug'                    => $slug,
                'company_type'            => $request->company_type,
                'logo'                    => $request->logo,
                'description'             => $request->description,
                'industry_id'             => $request->industry_id,
                'industry'                => $industryName,
                'company_size'            => $request->company_size,
                'country'                 => $countryName,
                'state'                   => $stateName,
                'district'                => $districtName,
                'city'                    => $cityName,
                'address'                 => $formattedAddress,
                'website'                 => $request->website,
                'social_media_links'      => $request->social_media_links,
                'job_categories'          => $request->job_categories,
                'about_us'                => $request->about_us,
                'open_positions_note'     => $request->open_positions_note,
                'contact_info'            => $request->contact_info,
                'employee_benefits'       => $request->employee_benefits,
                'work_culture'            => $request->work_culture,
                'notable_clients_projects'=> $request->notable_clients_projects,
                'employee_reviews'        => $request->employee_reviews,
                'diversity_inclusion'     => $request->diversity_inclusion,
                'company_video'           => $request->company_video,
                'application_process'     => $request->application_process,
                'legal_information'       => $request->legal_information,
            ]);

            if ($request->filled('subdomain_slug')) {
                $label = strtolower(trim((string) $request->subdomain_slug));
                $label = preg_replace('/\.ariseup\.in$/', '', $label) ?? $label;
                if (\App\Models\Domain::isValidSubdomainLabel($label)) {
                    $host = $label . '.ariseup.in';
                    if (!\App\Models\Domain::where('domain', $host)->exists()) {
                        $company->update(['subdomain' => $host]);
                        \App\Models\Domain::create([
                            'company_id' => $company->id,
                            'domain' => $host,
                            'type' => \App\Models\Domain::TYPE_SUBDOMAIN,
                            'is_primary' => true,
                            'dns_record_type' => 'CNAME',
                            'dns_target' => parse_url((string) config('app.url'), PHP_URL_HOST) ?: 'portal.ariseup.in',
                            'verification_token' => Str::random(32),
                            'dns_txt_record' => 'ariseup-verify=' . Str::random(24),
                            'is_verified' => true,
                            'verified_at' => now(),
                            'ssl_status' => 'active',
                            'status' => \App\Models\Domain::STATUS_PENDING,
                        ]);
                    }
                }
            }

            if ($request->filled('sub_admin_email') && $request->filled('sub_admin_password')) {
                $subEmail = strtolower(trim((string) $request->sub_admin_email));
                \App\Models\CompanyUser::firstOrCreate(
                    [
                        'company_id' => $company->id,
                        'email' => $subEmail,
                    ],
                    [
                        'name' => $request->input('sub_admin_name') ?: ($company->name . ' Sub-Admin'),
                        'password' => $request->sub_admin_password,
                        'is_owner' => false,
                        'is_active' => true,
                        'email_verified_at' => now(),
                    ]
                );
            }

            return response()->json([
                'success'    => true,
                'message'    => 'Company details registered successfully.',
                'company_id' => $company->id,
            ], 201);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => 'Registration failed: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Full registration in a single request (kept for backward compatibility).
     */
    public function register(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'contact_name'        => 'required|string|max:255',
            'email'               => 'required|string|email|max:255|unique:companies,email',
            'password'            => 'required|string|min:8|confirmed',
            'phone'               => 'required|string|max:20',
            'name'                => 'required|string|max:255',
            'company_type'        => 'required|in:company,consultancy',
            'verification_method' => 'required|in:email,phone',
            'terms_accepted'      => 'sometimes|accepted',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'errors' => $validator->errors()], 422);
        }

        try {
            $company = Company::create([
                'contact_name'      => $request->contact_name,
                'email'             => $request->email,
                'password'          => $request->password,
                'phone'             => $request->phone,
                'name'              => $request->name,
                'company_type'      => $request->company_type,
                'terms_accepted_at' => now(),
                'approval_status'   => Company::APPROVAL_PENDING,
                'is_active'         => false,
            ]);

            $identifier = $request->verification_method === 'email' ? $request->email : $request->phone;
            $otpResult  = $this->otpService->generateAndSend($identifier, $request->verification_method);

            return response()->json([
                'success'             => true,
                'message'             => 'Company registered. Please verify your ' . $request->verification_method,
                'company_id'          => $company->id,
                'verification_method' => $request->verification_method,
                'otp_expires_at'      => $otpResult['expires_at'],
            ], 201);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => 'Registration failed: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Verify OTP (single type — email or phone).
     */
    public function verifyOtp(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'identifier' => 'required|string',
            'type'       => 'required|in:email,phone',
            'otp'        => 'required|string|between:4,6',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'errors' => $validator->errors()], 422);
        }

        $result = $this->otpService->verify($request->identifier, $request->type, $request->otp);
        if (!$result['success']) {
            return response()->json($result, 400);
        }

        /** @var Company|null $company */
        $company = null;

        if ($request->type === 'email') {
            $company = Company::where('email', $request->identifier)->first();
            $company?->update(['email_verified_at' => now()]);
        } elseif ($request->type === 'phone') {
            $company = Company::where('phone', $request->identifier)->first();
            $company?->update(['phone_verified_at' => now()]);
        }

        if (!$company) {
            return response()->json(['success' => false, 'message' => 'Company not found'], 404);
        }

        Auth::guard('company')->login($company);
        $token = $company->createToken('auth_token')->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => $result['message'],
            'company' => $company,
            'token'   => $token,
        ]);
    }

    /**
     * Verify both Email and Phone OTPs in a single request.
     */
    public function verifyBothOtps(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email'      => 'required|email',
            'phone'      => 'nullable|string',
            'email_otp'  => 'nullable|string|between:4,6',
            'phone_otp'  => 'nullable|string|between:4,6',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'errors' => $validator->errors()], 422);
        }

        /** @var Company|null $company */
        $company = Company::where('email', $request->email)->first();

        if (!$company) {
            return response()->json(['success' => false, 'message' => 'Company not found'], 404);
        }

        $results  = [];
        $hasError = false;

        if ($request->email_otp) {
            $res = $this->otpService->verify($request->email, 'email', $request->email_otp);
            if ($res['success']) {
                $company->update(['email_verified_at' => now()]);
                $results['email'] = 'Email verified successfully';
            } else {
                $hasError = true;
                $results['email'] = $res['message'];
            }
        }

        if ($request->phone_otp) {
            $res = $this->otpService->verify($request->phone, 'phone', $request->phone_otp);
            if ($res['success']) {
                $company->update(['phone_verified_at' => now()]);
                $results['phone'] = 'Phone verified successfully';
            } else {
                $hasError = true;
                $results['phone'] = $res['message'];
            }
        }

        if ($hasError) {
            return response()->json([
                'success' => false,
                'message' => 'One or more verifications failed',
                'results' => $results,
            ], 400);
        }

        Auth::guard('company')->login($company);
        $token = $company->createToken('auth_token')->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => 'Verification successful',
            'results' => $results,
            'company' => $company,
            'token'   => $token,
        ]);
    }

    /**
     * Resend OTP.
     */
    public function resendOtp(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'identifier' => 'required|string',
            'type'       => 'required|in:email,phone',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'errors' => $validator->errors()], 422);
        }

        return response()->json(
            $this->otpService->generateAndSend($request->identifier, $request->type)
        );
    }

    /**
     * Login.
     */
    public function login(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email'    => 'required|email',
            'password' => 'required',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'errors' => $validator->errors()], 422);
        }

        /** @var Company|null $company */
        $company = Company::where('email', $request->email)->first();

        if (!$company || !Hash::check($request->password, $company->password)) {
            throw ValidationException::withMessages([
                'email' => ['The provided credentials are incorrect.'],
            ]);
        }

        $token = $company->createToken('auth_token')->plainTextToken;

        // Determine next step
        $nextStep = 'dashboard';
        if (!$company->name) {
            $nextStep = 2; // Company details not filled yet
        } elseif (!$company->email_verified_at && !$company->phone_verified_at) {
            $nextStep = 3; // Verification needed
        }

        return response()->json([
            'success'   => true,
            'company'   => $company,
            'token'     => $token,
            'next_step' => $nextStep,
        ]);
    }

    /**
     * Logout.
     */
    public function logout(Request $request)
    {
        /** @var \Laravel\Sanctum\PersonalAccessToken|null $token */
        $token = $request->user()->currentAccessToken();
        $token?->delete();

        return response()->json(['success' => true, 'message' => 'Logged out successfully']);
    }

    /**
     * Get authenticated company.
     */
    public function me(Request $request)
    {
        return response()->json([
            'success' => true,
            'company' => $request->user(),
        ]);
    }
}

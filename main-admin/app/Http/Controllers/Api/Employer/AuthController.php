<?php

namespace App\Http\Controllers\Api\Employer;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Company;
use App\Models\Employer;
use App\Models\Role;
use App\Services\BillingAndQuotaService;
use App\Services\FeatureAuthorizationService;
use App\Services\OtpService;
use App\Support\CompanyResolver;
use App\Support\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function __construct(
        private readonly CompanyResolver $companyResolver,
        private readonly TenantContext $tenantContext,
        private readonly OtpService $otpService
    ) {}

    public function sendOtp(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'identifier' => 'required|string|max:255',
            'type' => 'required|in:email,phone',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'errors' => $validator->errors()], 422);
        }

        $company = $this->resolveActiveCompany($request);
        if (! $company) {
            return response()->json([
                'success' => false,
                'error_code' => 'PORTAL_NOT_FOUND',
                'message' => 'Company not found for this domain.',
            ], 404);
        }

        $result = $this->otpService->generateAndSend(
            strtolower(trim($request->string('identifier')->toString())),
            $request->string('type')->toString()
        );

        return response()->json($result);
    }

    public function register(Request $request): JsonResponse
    {
        $company = $this->resolveActiveCompany($request);
        if (! $company) {
            return response()->json([
                'success' => false,
                'error_code' => 'PORTAL_NOT_FOUND',
                'message' => 'Company not found for this domain.',
            ], 404);
        }

        $email = strtolower(trim($request->string('email')->toString()));
        $request->merge(['email' => $email]);

        $validator = Validator::make($request->all(), [
            'hostname' => 'nullable|string',
            'fullname' => 'required|string|max:255',
            'company_name' => 'nullable|string|max:255',
            'company_type' => 'nullable|'.Company::accountTypesValidationRule(),
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique('employers', 'email')->where(fn ($q) => $q->where('company_id', $company->id)->whereNull('deleted_at')),
            ],
            'password' => 'required|string|min:8|confirmed',
            'mobile_number' => 'required|string|max:20',
            'industry_id' => 'nullable|exists:industries,id',
            'country_id' => 'nullable|exists:countries,id',
            'state_id' => 'nullable|exists:states,id',
            'district_id' => 'nullable|exists:districts,id',
            'city_id' => 'nullable|exists:cities,id',
            'address' => 'nullable|string|max:500',
            'website' => 'nullable|url|max:255',
            'description' => 'nullable|string|max:5000',
            'otp' => 'nullable|string|between:4,6',
            'otp_type' => 'nullable|in:email,phone',
            'terms_accepted' => 'sometimes|accepted',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors(),
            ], 422);
        }

        $quota = app(BillingAndQuotaService::class)->canAddEmployer($company);
        if (! $quota['allowed']) {
            return response()->json([
                'success' => false,
                'error_code' => 'SUBSCRIPTION_QUOTA_EXCEEDED',
                'message' => $quota['reason'],
            ], 422);
        }

        $emailVerifiedAt = null;
        $phoneVerifiedAt = null;
        if ($request->filled('otp')) {
            $otpType = $request->input('otp_type', 'email');
            $identifier = $otpType === 'phone'
                ? trim($request->string('mobile_number')->toString())
                : $email;

            $verifyResult = $this->otpService->verify($identifier, $otpType, $request->string('otp')->toString());
            if (! ($verifyResult['success'] ?? false)) {
                return response()->json([
                    'success' => false,
                    'message' => $verifyResult['message'] ?? 'Invalid or expired verification OTP.',
                    'errors' => ['otp' => [$verifyResult['message'] ?? 'Invalid or expired verification OTP.']],
                ], 422);
            }

            if ($otpType === 'phone') {
                $phoneVerifiedAt = now();
            } else {
                $emailVerifiedAt = now();
            }
        }

        $employer = Employer::create([
            'company_id' => $company->id,
            'role_label' => 'owner',
            'fullname' => $request->string('fullname')->toString(),
            'company_name' => $request->input('company_name') ?: $request->string('fullname')->toString(),
            'company_type' => $request->input('company_type', 'company'),
            'email' => $email,
            'password' => $request->string('password')->toString(),
            'mobile_number' => trim($request->string('mobile_number')->toString()),
            'industry_id' => $request->input('industry_id'),
            'country_id' => $request->input('country_id'),
            'state_id' => $request->input('state_id'),
            'district_id' => $request->input('district_id'),
            'city_id' => $request->input('city_id'),
            'address' => $request->input('address'),
            'website' => $request->input('website'),
            'description' => $request->input('description'),
            'terms_accepted_at' => now(),
            'email_verified_at' => $emailVerifiedAt,
            'phone_verified_at' => $phoneVerifiedAt,
            'is_active' => true,
        ]);

        $defaultRole = Role::where('company_id', $company->id)
            ->where('scope', Role::SCOPE_EMPLOYER)
            ->where('is_default', true)
            ->first();
        if ($defaultRole) {
            $employer->roles()->syncWithoutDetaching([$defaultRole->id => ['company_id' => $company->id]]);
        }

        $token = $this->issueTenantToken($employer, $company->id);

        ActivityLog::record('employer.registered', $employer, $employer, $company->id, [], $request);

        return response()->json([
            'success' => true,
            'message' => 'Employer account created successfully.',
            'data' => $this->buildEmployerAuthPayload($employer, $company->id, $token),
        ], 201);
    }

    public function login(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'hostname' => 'nullable|string',
            'email' => 'required|string|email',
            'password' => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors(),
            ], 422);
        }

        $company = $this->resolveActiveCompany($request);
        if (! $company) {
            return response()->json([
                'success' => false,
                'error_code' => 'PORTAL_NOT_FOUND',
                'message' => 'Company not found for this domain.',
            ], 404);
        }

        $email = strtolower(trim($request->string('email')->toString()));
        $employer = Employer::where('email', $email)
            ->where('company_id', $company->id)
            ->first();

        if (! $employer || ! Hash::check($request->string('password')->toString(), $employer->password)) {
            throw ValidationException::withMessages([
                'email' => ['The provided credentials are incorrect.'],
            ]);
        }

        if (! $employer->is_active) {
            return response()->json([
                'success' => false,
                'message' => 'Your employer account is inactive.',
            ], 403);
        }

        $token = $this->issueTenantToken($employer, $company->id);

        return response()->json([
            'success' => true,
            'message' => 'Employer logged in successfully.',
            'data' => $this->buildEmployerAuthPayload($employer, $company->id, $token),
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        /** @var Employer $employer */
        $employer = $request->user();
        $companyId = $this->tenantContext->id() ?? $employer->company_id;

        return response()->json([
            'success' => true,
            'data' => $this->buildEmployerAuthPayload($employer, $companyId),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        /** @var Employer $employer */
        $employer = $request->user();
        $employer->currentAccessToken()?->delete();

        return response()->json([
            'success' => true,
            'message' => 'Employer logged out successfully.',
        ]);
    }

    private function resolveActiveCompany(Request $request): ?Company
    {
        return $this->tenantContext->company() ?? $this->companyResolver->resolveFromRequest($request);
    }

    private function issueTenantToken(Employer $employer, int $companyId): string
    {
        $token = $employer->createToken('employer_portal');
        $token->accessToken->company_id = $companyId;
        $token->accessToken->save();

        return $token->plainTextToken;
    }

    private function buildEmployerAuthPayload(Employer $employer, int $companyId, ?string $token = null): array
    {
        $authService = app(FeatureAuthorizationService::class);
        $permissions = $authService->getPermissionKeysForActor($employer, Role::SCOPE_EMPLOYER, $companyId);
        if ($employer->parent_employer_id && is_array($employer->permissions ?? null)) {
            $permissions = array_values(array_intersect($permissions, $employer->permissions));
        }

        $roles = $employer->roles()->wherePivot('company_id', $companyId)->pluck('slug')->all();

        $payload = [
            'employer' => $employer->load('company'),
            'roles' => $roles,
            'permissions' => $permissions,
        ];

        if ($token !== null) {
            $payload['token'] = $token;
        }

        return $payload;
    }
}

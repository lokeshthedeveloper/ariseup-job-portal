<?php

namespace App\Http\Controllers\Api\Referral;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Company;
use App\Models\ReferralPartner;
use App\Models\Role;
use App\Services\FeatureAuthorizationService;
use App\Support\CompanyResolver;
use App\Support\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function __construct(
        private readonly CompanyResolver $companyResolver,
        private readonly TenantContext $tenantContext,
        private readonly FeatureAuthorizationService $authService,
    ) {
    }

    public function register(Request $request): JsonResponse
    {
        $company = $this->resolveActiveCompany($request);
        if (!$company) {
            return response()->json(['success' => false, 'message' => 'Company not found for this domain.'], 404);
        }

        if (!$this->authService->isFeatureEnabledForCompany($company->id, 'referral_system')) {
            return response()->json(['success' => false, 'message' => 'Referral partner program is not enabled on this portal.'], 403);
        }

        $email = strtolower(trim($request->string('email')->toString()));
        $request->merge(['email' => $email]);

        $validator = Validator::make($request->all(), [
            'fullname' => 'required|string|max:255',
            'company_name' => 'nullable|string|max:255',
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('referral_partners', 'email')->where(fn ($q) => $q->where('company_id', $company->id)->whereNull('deleted_at')),
            ],
            'mobile_number' => 'required|string|max:20',
            'password' => 'required|string|min:8|confirmed',
            'industry_id' => 'nullable|exists:industries,id',
            'country_id' => 'nullable|exists:countries,id',
            'state_id' => 'nullable|exists:states,id',
            'city_id' => 'nullable|exists:cities,id',
            'address' => 'nullable|string|max:500',
            'terms_accepted' => 'accepted',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'errors' => $validator->errors()], 422);
        }

        $code = $this->generateUniqueCode($company->id, $request->string('fullname')->toString());

        $partner = ReferralPartner::create([
            'company_id' => $company->id,
            'fullname' => $request->string('fullname')->toString(),
            'company_name' => $request->input('company_name'),
            'email' => $email,
            'mobile_number' => trim($request->string('mobile_number')->toString()),
            'password' => $request->string('password')->toString(),
            'referral_code' => $code,
            'industry_id' => $request->input('industry_id'),
            'country_id' => $request->input('country_id'),
            'state_id' => $request->input('state_id'),
            'city_id' => $request->input('city_id'),
            'address' => $request->input('address'),
            'approval_status' => 'pending',
            'kyc_status' => 'pending',
            'is_active' => true,
            'terms_accepted_at' => now(),
        ]);

        $defaultRole = Role::where('company_id', $company->id)
            ->where('scope', Role::SCOPE_REFERRAL)
            ->where('is_default', true)
            ->first();
        if ($defaultRole) {
            $partner->roles()->syncWithoutDetaching([$defaultRole->id => ['company_id' => $company->id]]);
        }

        $token = $this->issueTenantToken($partner, $company->id);
        ActivityLog::record('referral.registered', $partner, $partner, $company->id, [], $request);

        return response()->json([
            'success' => true,
            'message' => 'Referral partner account registered. Pending company approval for payouts.',
            'data' => $this->buildPayload($partner, $company->id, $token),
        ], 201);
    }

    public function login(Request $request): JsonResponse
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        $company = $this->resolveActiveCompany($request);
        if (!$company) {
            return response()->json(['success' => false, 'message' => 'Company not found for this domain.'], 404);
        }

        $email = strtolower(trim($request->string('email')->toString()));
        $partner = ReferralPartner::where('company_id', $company->id)->where('email', $email)->first();

        if (!$partner || !Hash::check($request->string('password')->toString(), $partner->password)) {
            throw ValidationException::withMessages(['email' => ['Invalid credentials provided.']]);
        }

        if (!$partner->is_active || $partner->approval_status === 'blocked') {
            return response()->json(['success' => false, 'message' => 'Your referral partner account is blocked or inactive.'], 403);
        }

        $token = $this->issueTenantToken($partner, $company->id);

        return response()->json([
            'success' => true,
            'message' => 'Logged in successfully.',
            'data' => $this->buildPayload($partner, $company->id, $token),
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        /** @var ReferralPartner $partner */
        $partner = $request->user();
        $companyId = $this->tenantContext->id() ?? $partner->company_id;

        return response()->json([
            'success' => true,
            'data' => $this->buildPayload($partner, $companyId),
        ]);
    }

    public function submitKyc(Request $request): JsonResponse
    {
        /** @var ReferralPartner $partner */
        $partner = $request->user();

        $validated = $request->validate([
            'pan_number' => 'required|string|max:30',
            'bank_account_name' => 'required|string|max:150',
            'bank_account_number' => 'required|string|max:40',
            'ifsc_code' => 'required|string|max:20',
            'upi_id' => 'nullable|string|max:80',
        ]);

        $partner->update([
            'kyc_documents' => $validated,
            'kyc_status' => 'pending',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'KYC details submitted for company verification.',
            'data' => $partner->fresh(),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()?->currentAccessToken()?->delete();

        return response()->json(['success' => true, 'message' => 'Logged out.']);
    }

    private function resolveActiveCompany(Request $request): ?Company
    {
        return $this->tenantContext->company() ?? $this->companyResolver->resolveFromRequest($request);
    }

    private function issueTenantToken(ReferralPartner $partner, int $companyId): string
    {
        $token = $partner->createToken('referral_portal');
        $token->accessToken->company_id = $companyId;
        $token->accessToken->save();

        return $token->plainTextToken;
    }

    private function generateUniqueCode(int $companyId, string $name): string
    {
        $prefix = strtoupper(substr(preg_replace('/[^a-zA-Z]/', '', $name) ?: 'REF', 0, 4));
        do {
            $code = $prefix . '-' . strtoupper(Str::random(5));
        } while (ReferralPartner::where('company_id', $companyId)->where('referral_code', $code)->exists());

        return $code;
    }

    private function buildPayload(ReferralPartner $partner, int $companyId, ?string $token = null): array
    {
        $permissions = $this->authService->getPermissionKeysForActor($partner, Role::SCOPE_REFERRAL, $companyId);
        $roles = $partner->roles()->wherePivot('company_id', $companyId)->pluck('slug')->all();

        $data = [
            'partner' => $partner->load('company:id,name,website,subdomain,logo'),
            'roles' => $roles,
            'permissions' => $permissions,
        ];

        if ($token !== null) {
            $data['token'] = $token;
        }

        return $data;
    }
}

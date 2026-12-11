<?php

namespace App\Http\Controllers\Api\Employee;

use App\Exceptions\QuotaExceededException;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Company;
use App\Models\CompanyEmployee;
use App\Models\Employee;
use App\Models\EmployeeProfile;
use App\Models\Role;
use App\Services\CandidateMembershipService;
use App\Services\FeatureAuthorizationService;
use App\Services\OtpService;
use App\Support\CompanyResolver;
use App\Support\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function __construct(
        private readonly CompanyResolver $companyResolver,
        private readonly TenantContext $tenantContext,
        private readonly OtpService $otpService,
        private readonly CandidateMembershipService $membershipService,
    ) {
    }

    /**
     * Send email or phone OTP for verification / cross-company profile linking.
     */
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
        if (!$company) {
            return $this->portalNotFoundResponse();
        }

        $result = $this->otpService->generateAndSend(
            strtolower(trim($request->string('identifier')->toString())),
            $request->string('type')->toString()
        );

        return response()->json($result);
    }

    /**
     * Handle employee registration with multi-company & optional multi-profile support.
     */
    public function register(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'fullname' => 'required_without:first_name|string|max:255',
            'first_name' => 'nullable|string|max:120',
            'last_name' => 'nullable|string|max:120',
            'email' => 'required|string|email|max:255',
            'password' => 'required|string|min:8|confirmed',
            'mobile_number' => 'required|string|max:20',
            'profile_label' => 'nullable|string|max:255',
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

        $company = $this->resolveActiveCompany($request);
        if (!$company) {
            return $this->portalNotFoundResponse();
        }

        $email = strtolower(trim($request->string('email')->toString()));
        $mobile = trim($request->string('mobile_number')->toString());
        [$firstName, $lastName, $fullName] = $this->parseNames(
            $request->input('fullname'),
            $request->input('first_name'),
            $request->input('last_name')
        );

        $lookup = $this->membershipService->findExistingGlobalEmployee($email, $mobile);
        if ($lookup['conflict']) {
            return response()->json([
                'success' => false,
                'message' => 'The email address and mobile number belong to different existing accounts.',
                'errors' => [
                    'email' => ['The email address and mobile number match separate candidate accounts.'],
                ],
            ], 422);
        }

        /** @var Employee|null $existing */
        $existing = $lookup['employee'];

        if (!$existing) {
            try {
                [$employee, $profile, $membership] = DB::transaction(function () use ($company, $fullName, $firstName, $lastName, $email, $request, $mobile) {
                    $employee = Employee::create([
                        'company_id' => $company->id,
                        'fullname' => $fullName,
                        'first_name' => $firstName,
                        'last_name' => $lastName,
                        'email' => $email,
                        'password' => Hash::make($request->string('password')->toString()),
                        'mobile_number' => $mobile,
                        'terms_accepted_at' => now(),
                        'is_active' => true,
                    ]);

                    $profile = $this->membershipService->resolveOrCreateProfile($employee, $company, $request->input('profile_label'));
                    $membership = $this->membershipService->createMembership($company, $employee, $profile);

                    return [$employee, $profile, $membership];
                });
            } catch (QuotaExceededException $e) {
                return response()->json([
                    'success' => false,
                    'error_code' => $e->errorCode,
                    'message' => $e->getMessage(),
                ], $e->statusCode);
            }

            $token = $membership->isActive()
                ? $this->issueTenantToken($employee, $company->id, $profile->id)
                : null;

            ActivityLog::record(
                $membership->isPending() ? 'employee.registered_pending_approval' : 'employee.registered',
                $employee,
                $membership,
                $company->id,
                [],
                $request
            );

            return response()->json([
                'success' => true,
                'requires_approval' => $membership->isPending(),
                'approval_status' => $membership->approval_status,
                'message' => $membership->isPending()
                    ? "Registration submitted. Your membership on {$company->name} is pending administrator approval."
                    : 'Employee account created successfully.',
                'data' => $this->buildAuthPayload($employee, $company, $profile, $membership, $token),
            ], 201);
        }

        // Existing global candidate found — verify current tenant state without leaking external companies.
        $existingMemberships = CompanyEmployee::where('company_id', $company->id)
            ->where('employee_id', $existing->id)
            ->get();

        $blocking = $this->membershipService->inspectBlockingState($existingMemberships, $company);
        if ($blocking !== null) {
            return response()->json([
                'success' => false,
                'error_code' => $blocking['error_code'],
                'approval_status' => $blocking['approval_status'],
                'rejection_reason' => $blocking['rejection_reason'] ?? null,
                'message' => $blocking['message'],
            ], $blocking['status_code']);
        }

        $alreadyMemberHere = $existingMemberships->contains(fn (CompanyEmployee $m) => $m->isActive());

        if ($alreadyMemberHere && !$company->allow_multiple_profiles_per_contact) {
            return response()->json([
                'success' => false,
                'message' => 'This account is already registered on this portal. Please sign in.',
                'errors' => [
                    'email' => ['This account is already registered on this portal. Please sign in.'],
                ],
            ], 422);
        }

        // Strict proof-of-ownership check (password or email/mobile OTP) before linking to this tenant.
        $verified = $this->membershipService->verifyOwnership(
            $existing,
            $request->input('password'),
            $request->input('otp'),
            $request->input('otp_type', 'email')
        );

        if (!$verified) {
            return response()->json([
                'success' => false,
                'error_code' => 'ACCOUNT_EXISTS_VERIFY_OWNERSHIP',
                'requires_ownership_verification' => true,
                'verification_methods' => array_values(array_filter([
                    'password',
                    $existing->email ? 'email_otp' : null,
                    $existing->mobile_number ? 'phone_otp' : null,
                ])),
                'message' => "An existing verified profile matches your contact details. Enter your existing password or verify via email/mobile OTP to activate your profile on {$company->name}.",
            ], 409);
        }

        try {
            [$profile, $membership] = DB::transaction(function () use ($existing, $company, $alreadyMemberHere, $request) {
                $profile = $this->membershipService->resolveOrCreateProfile(
                    $existing,
                    $company,
                    $request->input('profile_label'),
                    $alreadyMemberHere
                );

                $membership = $this->membershipService->createMembership($company, $existing, $profile);

                return [$profile, $membership];
            });
        } catch (QuotaExceededException $e) {
            return response()->json([
                'success' => false,
                'error_code' => $e->errorCode,
                'message' => $e->getMessage(),
            ], $e->statusCode);
        }

        $token = $membership->isActive()
            ? $this->issueTenantToken($existing, $company->id, $profile->id)
            : null;

        ActivityLog::record(
            $alreadyMemberHere ? 'employee.secondary_profile_created' : 'employee.portal_linked',
            $existing,
            $membership,
            $company->id,
            ['approval_status' => $membership->approval_status],
            $request
        );

        return response()->json([
            'success' => true,
            'linked_existing_account' => true,
            'is_secondary_profile' => $alreadyMemberHere,
            'requires_approval' => $membership->isPending(),
            'approval_status' => $membership->approval_status,
            'message' => $membership->isPending()
                ? "Ownership verified. Your membership request on {$company->name} is pending administrator approval."
                : ($alreadyMemberHere
                    ? 'Additional employee profile created successfully.'
                    : "Profile activated on {$company->name} successfully."),
            'data' => $this->buildAuthPayload($existing, $company, $profile, $membership, $token),
        ], 201);
    }

    /**
     * Handle employee login with multi-company activation & multi-profile picker support.
     */
    public function login(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'hostname' => 'nullable|string',
            'email' => 'required|string|email',
            'password' => 'required|string',
            'employee_profile_id' => 'nullable|integer',
            'activate_portal' => 'nullable|boolean',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors(),
            ], 422);
        }

        $company = $this->resolveActiveCompany($request);
        if (!$company) {
            return $this->portalNotFoundResponse();
        }

        $email = strtolower(trim($request->string('email')->toString()));
        $employee = Employee::where('email', $email)->first();

        if (!$employee || !Hash::check($request->string('password')->toString(), $employee->password)) {
            throw ValidationException::withMessages([
                'email' => ['The provided credentials are incorrect.'],
            ]);
        }

        if (!$employee->is_active) {
            return response()->json([
                'success' => false,
                'message' => 'Your employee account is inactive.',
            ], 403);
        }

        $memberships = CompanyEmployee::query()
            ->with('employeeProfile')
            ->where('company_id', $company->id)
            ->where('employee_id', $employee->id)
            ->get();

        $activeMemberships = $memberships->filter(fn (CompanyEmployee $m) => $m->isActive())->values();

        if ($activeMemberships->isEmpty()) {
            $blocking = $this->membershipService->inspectBlockingState($memberships, $company);
            if ($blocking !== null) {
                return response()->json([
                    'success' => false,
                    'error_code' => $blocking['error_code'],
                    'approval_status' => $blocking['approval_status'],
                    'rejection_reason' => $blocking['rejection_reason'] ?? null,
                    'message' => $blocking['message'],
                ], $blocking['status_code']);
            }

            if (!$request->boolean('activate_portal')) {
                return response()->json([
                    'success' => false,
                    'error_code' => 'ACCOUNT_NOT_LINKED_TO_PORTAL',
                    'requires_portal_activation' => true,
                    'message' => "Your account is verified. Confirm activating your profile on {$company->name} to continue.",
                ], 409);
            }

            try {
                $membership = DB::transaction(function () use ($employee, $company) {
                    $profile = $this->membershipService->resolveOrCreateProfile($employee, $company);
                    return $this->membershipService->createMembership($company, $employee, $profile);
                });
            } catch (QuotaExceededException $e) {
                return response()->json([
                    'success' => false,
                    'error_code' => $e->errorCode,
                    'message' => $e->getMessage(),
                ], $e->statusCode);
            }

            $membership->load('employeeProfile');

            if ($membership->isPending()) {
                return response()->json([
                    'success' => true,
                    'requires_approval' => true,
                    'approval_status' => CompanyEmployee::APPROVAL_PENDING,
                    'error_code' => 'MEMBERSHIP_PENDING_APPROVAL',
                    'message' => "Your request to join {$company->name} has been submitted and is pending administrator approval.",
                    'data' => $this->buildAuthPayload($employee, $company, $membership->employeeProfile, $membership),
                ], 202);
            }

            $activeMemberships = collect([$membership]);
        }

        // Disambiguate when multiple employee profiles share this email/mobile in the same company.
        if ($activeMemberships->count() > 1 && !$request->filled('employee_profile_id')) {
            return response()->json([
                'success' => true,
                'requires_profile_selection' => true,
                'message' => 'Select a profile to continue.',
                'data' => [
                    'profiles' => $activeMemberships->map(fn (CompanyEmployee $m) => [
                        'employee_profile_id' => $m->employee_profile_id,
                        'employee_code' => $m->employee_code,
                        'headline' => $m->employeeProfile?->headline ?? $employee->fullname,
                        'public_slug' => $m->public_slug,
                    ])->values(),
                ],
            ]);
        }

        /** @var CompanyEmployee|null $selected */
        $selected = $request->filled('employee_profile_id')
            ? $activeMemberships->firstWhere('employee_profile_id', (int) $request->input('employee_profile_id'))
            : $activeMemberships->first();

        if (!$selected) {
            return response()->json([
                'success' => false,
                'message' => 'Selected employee profile does not belong to this portal.',
            ], 403);
        }

        $profile = $selected->employeeProfile ?: $employee->profile;
        $token = $this->issueTenantToken($employee, $company->id, $profile?->id);

        return response()->json([
            'success' => true,
            'message' => 'Employee logged in successfully.',
            'data' => $this->buildAuthPayload($employee, $company, $profile, $selected, $token),
        ]);
    }

    /**
     * Switch active profile within the same tenant company (when multi-profile is active).
     */
    public function switchProfile(Request $request): JsonResponse
    {
        $request->validate([
            'employee_profile_id' => 'required|integer',
        ]);

        /** @var Employee $employee */
        $employee = $request->user();
        $company = $this->tenantContext->company();

        $membership = CompanyEmployee::with('employeeProfile')
            ->where('company_id', $company->id)
            ->where('employee_id', $employee->id)
            ->where('employee_profile_id', (int) $request->input('employee_profile_id'))
            ->where('status', CompanyEmployee::STATUS_ACTIVE)
            ->where('approval_status', CompanyEmployee::APPROVAL_APPROVED)
            ->first();

        if (!$membership) {
            return response()->json([
                'success' => false,
                'message' => 'Profile not found on this portal.',
            ], 404);
        }

        $request->user()->currentAccessToken()?->delete();
        $token = $this->issueTenantToken($employee, $company->id, $membership->employee_profile_id);

        return response()->json([
            'success' => true,
            'message' => 'Switched profile successfully.',
            'data' => $this->buildAuthPayload($employee, $company, $membership->employeeProfile, $membership, $token),
        ]);
    }

    /**
     * Get current authenticated employee profile for the active tenant.
     */
    public function me(Request $request): JsonResponse
    {
        /** @var Employee $employee */
        $employee = $request->user();
        $company = $this->tenantContext->company();
        $token = $employee->currentAccessToken();

        $membership = CompanyEmployee::with('employeeProfile')
            ->where('company_id', $company->id)
            ->where('employee_id', $employee->id)
            ->when($token?->employee_profile_id, fn ($q, $pid) => $q->where('employee_profile_id', $pid))
            ->where('status', CompanyEmployee::STATUS_ACTIVE)
            ->where('approval_status', CompanyEmployee::APPROVAL_APPROVED)
            ->first();

        return response()->json([
            'success' => true,
            'data' => $this->buildAuthPayload($employee, $company, $membership?->employeeProfile, $membership),
        ]);
    }

    /**
     * Handle employee logout.
     */
    public function logout(Request $request): JsonResponse
    {
        /** @var Employee $employee */
        $employee = $request->user();
        $employee->currentAccessToken()?->delete();

        return response()->json([
            'success' => true,
            'message' => 'Logged out successfully.',
        ]);
    }

    private function resolveActiveCompany(Request $request): ?Company
    {
        return $this->tenantContext->company() ?? $this->companyResolver->resolveFromRequest($request);
    }

    private function portalNotFoundResponse(): JsonResponse
    {
        return response()->json([
            'success' => false,
            'error_code' => 'PORTAL_NOT_FOUND',
            'message' => 'Company not found for this domain.',
        ], 404);
    }

    private function parseNames(?string $fullname, ?string $firstName, ?string $lastName): array
    {
        $first = trim((string) $firstName);
        $last = trim((string) $lastName);
        $full = trim((string) $fullname);

        if ($full === '' && ($first !== '' || $last !== '')) {
            $full = trim($first . ' ' . $last);
        }

        if ($first === '' && $full !== '') {
            $parts = preg_split('/\s+/', $full, 2);
            $first = $parts[0] ?? $full;
            $last = $last !== '' ? $last : ($parts[1] ?? '');
        }

        return [$first ?: null, $last ?: null, $full];
    }

    private function issueTenantToken(Employee $employee, int $companyId, ?int $profileId = null): string
    {
        $token = $employee->createToken('employee_portal');
        $token->accessToken->company_id = $companyId;
        $token->accessToken->employee_profile_id = $profileId;
        $token->accessToken->save();

        return $token->plainTextToken;
    }

    private function buildAuthPayload(
        Employee $employee,
        Company $company,
        ?EmployeeProfile $profile = null,
        ?CompanyEmployee $membership = null,
        ?string $token = null
    ): array {
        $authService = app(FeatureAuthorizationService::class);
        $permissions = $authService->getPermissionKeysForActor($employee, Role::SCOPE_EMPLOYEE, $company->id);
        $roles = $employee->roles()->wherePivot('company_id', $company->id)->pluck('slug')->all();

        $payload = [
            'employee' => [
                'id' => $employee->id,
                'company_id' => $company->id,
                'employee_profile_id' => $profile?->id,
                'fullname' => $employee->fullname,
                'first_name' => $employee->first_name,
                'last_name' => $employee->last_name,
                'email' => $employee->email,
                'mobile_number' => $employee->mobile_number,
                'roles' => $roles,
                'permissions' => $permissions,
                'membership' => $membership ? [
                    'id' => $membership->id,
                    'employee_code' => $membership->employee_code,
                    'public_slug' => $membership->public_slug,
                    'profile_visibility' => $membership->profile_visibility,
                    'status' => $membership->status,
                    'approval_status' => $membership->approval_status ?? CompanyEmployee::APPROVAL_APPROVED,
                    'approved_at' => $membership->approved_at?->toIso8601String(),
                    'joined_at' => $membership->joined_at?->toIso8601String(),
                ] : null,
                'profile' => $profile ? [
                    'id' => $profile->id,
                    'headline' => $profile->headline,
                    'profile_completion_score' => $profile->profile_completion_score,
                    'public_slug' => $membership?->public_slug ?? $profile->public_slug,
                ] : null,
                'company' => [
                    'id' => $company->id,
                    'name' => $company->name,
                    'logo_url' => $company->logo_url,
                    'website' => $company->website,
                    'subdomain' => $company->subdomain,
                ],
            ],
        ];

        if ($token !== null) {
            $payload['token'] = $token;
        }

        return $payload;
    }
}

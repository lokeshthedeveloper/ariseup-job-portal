<?php

namespace App\Services;

use App\Exceptions\QuotaExceededException;
use App\Models\Company;
use App\Models\CompanyEmployee;
use App\Models\Employee;
use App\Models\EmployeeProfile;
use App\Models\Employer;
use App\Models\SocialAccount;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;

class SocialAuthService
{
    public const SUPPORTED_PROVIDERS = ['google', 'facebook', 'linkedin'];

    public function __construct(private readonly CandidateMembershipService $membershipService)
    {
    }

    /**
     * Redirect to social provider.
     */
    public function redirectToProvider(string $provider, array $statePayload = [])
    {
        $this->validateProvider($provider);

        $driver = Socialite::driver($provider);
        if (!empty($statePayload) && method_exists($driver, 'with')) {
            $driver->with(['state' => base64_encode(json_encode($statePayload))]);
        }

        return $driver->redirect();
    }

    /**
     * Handle OAuth callback for Company, Employer, or Employee within an optional tenant company.
     */
    public function handleProviderCallback(
        string $provider,
        string $persona = 'company',
        ?Company $company = null
    ): array {
        $this->validateProvider($provider);

        try {
            $socialUser = Socialite::driver($provider)->user();
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => 'Failed to authenticate with ' . $provider,
            ];
        }

        $email = strtolower(trim((string) $socialUser->getEmail()));
        $name = (string) ($socialUser->getName() ?: $socialUser->getNickname() ?: 'Portal User');

        if ($email === '') {
            return [
                'success' => false,
                'message' => 'Email address was not returned by ' . $provider,
            ];
        }

        return DB::transaction(function () use ($provider, $persona, $company, $socialUser, $email, $name) {
            $socialAccount = SocialAccount::where('provider', $provider)
                ->where('provider_id', (string) $socialUser->getId())
                ->when($company && $persona === 'employer', fn ($q) => $q->where('company_id', $company->id))
                ->first();

            if ($socialAccount && $socialAccount->authenticatable) {
                $socialAccount->update([
                    'provider_token' => $socialUser->token,
                    'provider_refresh_token' => $socialUser->refreshToken,
                ]);

                $model = $socialAccount->authenticatable;
                if ($model instanceof Employee && $company) {
                    try {
                        $membership = $this->ensureEmployeeMembership($model, $company);
                    } catch (QuotaExceededException $e) {
                        return ['success' => false, 'message' => $e->getMessage()];
                    }

                    if (!$membership->isActive()) {
                        return [
                            'success' => false,
                            'error_code' => $membership->isPending() ? 'MEMBERSHIP_PENDING_APPROVAL' : 'TENANT_ACCESS_BLOCKED',
                            'message' => $membership->isPending()
                                ? "Your membership on {$company->name} is pending administrator approval."
                                : "Your access to {$company->name} is currently blocked ({$membership->approval_status}).",
                        ];
                    }
                }

                $token = $this->issueToken($model, $persona, $company);

                return [
                    'success' => true,
                    'persona' => $persona,
                    'user' => $model,
                    'token' => $token,
                ];
            }

            try {
                $model = $this->findOrCreateAuthenticatable($persona, $email, $name, $company);
            } catch (QuotaExceededException $e) {
                return ['success' => false, 'message' => $e->getMessage()];
            }

            SocialAccount::updateOrCreate(
                [
                    'company_id' => $company?->id,
                    'provider' => $provider,
                    'provider_id' => (string) $socialUser->getId(),
                ],
                [
                    'authenticatable_type' => $model->getMorphClass(),
                    'authenticatable_id' => $model->getKey(),
                    'provider_token' => $socialUser->token,
                    'provider_refresh_token' => $socialUser->refreshToken,
                ]
            );

            if ($model instanceof Employee && $company) {
                $membership = CompanyEmployee::where('company_id', $company->id)
                    ->where('employee_id', $model->id)
                    ->latest('id')
                    ->first();

                if ($membership && !$membership->isActive()) {
                    return [
                        'success' => false,
                        'error_code' => $membership->isPending() ? 'MEMBERSHIP_PENDING_APPROVAL' : 'TENANT_ACCESS_BLOCKED',
                        'message' => $membership->isPending()
                            ? "Your registration on {$company->name} is pending administrator approval."
                            : "Your access to {$company->name} is currently blocked ({$membership->approval_status}).",
                    ];
                }
            }

            $token = $this->issueToken($model, $persona, $company);

            return [
                'success' => true,
                'persona' => $persona,
                'user' => $model,
                'token' => $token,
            ];
        });
    }

    private function findOrCreateAuthenticatable(string $persona, string $email, string $name, ?Company $company): Model
    {
        if ($persona === 'employee') {
            if (!$company) {
                throw new \InvalidArgumentException('Tenant company is required for employee social login.');
            }

            $employee = Employee::where('email', $email)->first();
            if (!$employee) {
                $employee = Employee::create([
                    'company_id' => $company->id,
                    'fullname' => $name,
                    'email' => $email,
                    'password' => Hash::make(Str::random(24)),
                    'mobile_number' => '',
                    'email_verified_at' => now(),
                    'terms_accepted_at' => now(),
                    'is_active' => true,
                ]);
            }

            $this->ensureEmployeeMembership($employee, $company);
            return $employee;
        }

        if ($persona === 'employer') {
            if (!$company) {
                throw new \InvalidArgumentException('Tenant company is required for employer social login.');
            }

            return Employer::firstOrCreate(
                [
                    'company_id' => $company->id,
                    'email' => $email,
                ],
                [
                    'fullname' => $name,
                    'password' => Hash::make(Str::random(24)),
                    'mobile_number' => '',
                    'email_verified_at' => now(),
                    'terms_accepted_at' => now(),
                    'is_verified' => true,
                    'is_active' => true,
                ]
            );
        }

        // Default: Company / Consultancy account
        return Company::firstOrCreate(
            ['email' => $email],
            [
                'contact_name' => $name,
                'name' => $name,
                'password' => Hash::make(Str::random(24)),
                'email_verified_at' => now(),
                'terms_accepted_at' => now(),
                'approval_status' => Company::APPROVAL_PENDING,
                'is_active' => false,
            ]
        );
    }

    private function ensureEmployeeMembership(Employee $employee, Company $company): CompanyEmployee
    {
        $existing = CompanyEmployee::where('company_id', $company->id)
            ->where('employee_id', $employee->id)
            ->latest('id')
            ->first();

        if ($existing) {
            return $existing;
        }

        $profile = $this->membershipService->resolveOrCreateProfile($employee, $company);

        return $this->membershipService->createMembership($company, $employee, $profile);
    }

    private function issueToken(Model $model, string $persona, ?Company $company): string
    {
        $token = $model->createToken($persona . '_portal');
        if ($company) {
            $token->accessToken->company_id = $company->id;
            $token->accessToken->save();
        }

        return $token->plainTextToken;
    }

    protected function validateProvider(string $provider): void
    {
        if (!in_array($provider, self::SUPPORTED_PROVIDERS, true)) {
            throw new \InvalidArgumentException('Invalid social provider');
        }
    }
}

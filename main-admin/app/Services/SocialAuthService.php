<?php

namespace App\Services;

use App\Exceptions\QuotaExceededException;
use App\Models\ActivityLog;
use App\Models\Company;
use App\Models\CompanyEmployee;
use App\Models\Employee;
use App\Models\Employer;
use App\Models\PlatformSetting;
use App\Models\SocialAccount;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;

class SocialAuthService
{
    public const SUPPORTED_PROVIDERS = ['google', 'facebook', 'linkedin', 'linkedin-openid'];

    public function __construct(private readonly CandidateMembershipService $membershipService) {}

    /**
     * Canonicalize provider slug (maps linkedin-openid -> linkedin for toggles & DB).
     */
    public function canonicalProvider(string $provider): string
    {
        $clean = strtolower(trim($provider));

        return $clean === 'linkedin-openid' ? 'linkedin' : $clean;
    }

    public function isGloballyEnabled(string $provider): bool
    {
        return match ($this->canonicalProvider($provider)) {
            'google' => PlatformSetting::getBool('social_google_enabled', true),
            'linkedin' => PlatformSetting::getBool('social_linkedin_enabled', true),
            'facebook' => PlatformSetting::getBool('social_facebook_enabled', true),
            'email_password' => PlatformSetting::getBool('auth_email_password_enabled', true),
            default => false,
        };
    }

    public function isEnabledForCompany(?Company $company, string $provider): bool
    {
        $canon = $this->canonicalProvider($provider);
        if (! $this->isGloballyEnabled($canon)) {
            return false;
        }

        if (! $company) {
            return true;
        }

        $attrs = $company->getAttributes();

        return match ($canon) {
            'google' => array_key_exists('enable_google_login', $attrs) ? (bool) $company->enable_google_login : true,
            'linkedin' => array_key_exists('enable_linkedin_login', $attrs) ? (bool) $company->enable_linkedin_login : true,
            'email_password' => array_key_exists('enable_email_password_login', $attrs) ? (bool) $company->enable_email_password_login : true,
            'facebook' => true,
            default => false,
        };
    }

    public function enabledProvidersForCompany(?Company $company): array
    {
        $globalDiscovery = PlatformSetting::getBool('candidate_cross_tenant_discovery_enabled', true);

        return [
            'enable_google_login' => $this->isEnabledForCompany($company, 'google'),
            'enable_linkedin_login' => $this->isEnabledForCompany($company, 'linkedin'),
            'enable_email_password_login' => $this->isEnabledForCompany($company, 'email_password'),
            'global_google_enabled' => $this->isGloballyEnabled('google'),
            'global_linkedin_enabled' => $this->isGloballyEnabled('linkedin'),
            'global_email_password_enabled' => $this->isGloballyEnabled('email_password'),
            'discovery_globally_enabled' => $globalDiscovery,
            'company_discovery_enabled' => $company
                ? (array_key_exists('enable_candidate_discovery', $company->getAttributes()) ? (bool) $company->enable_candidate_discovery : true)
                : true,
            'allow_candidate_sharing_options' => $globalDiscovery && $company
                ? (bool) ($company->allow_candidate_sharing_options ?? false)
                : false,
        ];
    }

    /**
     * Redirect to social provider after enforcing Super Admin & Company toggles.
     */
    public function redirectToProvider(string $provider, array $statePayload = [], ?Company $company = null)
    {
        $canon = $this->canonicalProvider($provider);
        $this->validateProvider($canon);

        if (! $this->isEnabledForCompany($company, $canon)) {
            abort(403, ucfirst($canon).' login is disabled for this portal.');
        }

        $nonce = Str::random(32);
        Cache::put("oauth_state:{$nonce}", array_merge($statePayload, [
            'provider' => $canon,
            'issued_at' => now()->timestamp,
        ]), now()->addMinutes(15));

        $driver = Socialite::driver($this->socialiteDriverName($provider));
        if (method_exists($driver, 'stateless') && ! app()->runningUnitTests()) {
            $driver = $driver->stateless();
        }
        if ($company && method_exists($driver, 'redirectUrl')) {
            $host = $statePayload['hostname'] ?? ($company->primaryDomain?->domain ?: $company->subdomain);
            if ($host) {
                $scheme = request()->getScheme() ?: 'https';
                $driver->redirectUrl("{$scheme}://{$host}/auth/{$canon}/callback");
            }
        }
        if (method_exists($driver, 'with')) {
            $encodedState = base64_encode((string) json_encode(['nonce' => $nonce]));
            $driver->with(['state' => $encodedState]);
        }

        return $driver->redirect();
    }

    /**
     * Build external authorization URL for SPA JSON redirect calls.
     */
    public function buildRedirectUrl(string $provider, array $statePayload = [], ?Company $company = null): string
    {
        $response = $this->redirectToProvider($provider, $statePayload, $company);

        return method_exists($response, 'getTargetUrl') ? (string) $response->getTargetUrl() : '';
    }

    /**
     * Validate and consume OAuth state nonce stored during redirectToProvider().
     *
     * @return array{valid: bool, payload: array<string, mixed>}
     */
    public function verifyAndConsumeOAuthState(?string $rawState, string $provider): array
    {
        $canon = $this->canonicalProvider($provider);
        $raw = trim((string) $rawState);

        if ($raw === '') {
            if (app()->runningUnitTests()) {
                return ['valid' => true, 'payload' => []];
            }

            return ['valid' => false, 'payload' => []];
        }

        $decoded = json_decode((string) base64_decode($raw, true), true);
        if (! is_array($decoded) || empty($decoded['nonce']) || ! is_string($decoded['nonce'])) {
            return ['valid' => false, 'payload' => []];
        }

        $nonce = preg_replace('/[^A-Za-z0-9]/', '', $decoded['nonce']);
        if ($nonce === '') {
            return ['valid' => false, 'payload' => []];
        }

        $cached = Cache::pull("oauth_state:{$nonce}");
        if (! is_array($cached) || ($cached['provider'] ?? '') !== $canon) {
            return ['valid' => false, 'payload' => []];
        }

        return ['valid' => true, 'payload' => $cached];
    }

    /**
     * Handle OAuth callback for Company, Employer, or Employee within an optional tenant company.
     */
    public function handleProviderCallback(
        string $provider,
        string $persona = 'employee',
        ?Company $company = null
    ): array {
        $canon = $this->canonicalProvider($provider);
        $this->validateProvider($canon);

        if (! $this->isEnabledForCompany($company, $canon)) {
            return [
                'success' => false,
                'error_code' => 'AUTH_PROVIDER_DISABLED',
                'status_code' => 403,
                'message' => ucfirst($canon).' login is disabled for this portal.',
            ];
        }

        try {
            $driver = Socialite::driver($this->socialiteDriverName($provider));
            if (method_exists($driver, 'stateless') && ! app()->runningUnitTests()) {
                $driver = $driver->stateless();
            }
            $socialUser = $driver->user();
        } catch (\Throwable $e) {
            return [
                'success' => false,
                'error_code' => 'OAUTH_EXCHANGE_FAILED',
                'message' => 'Failed to authenticate with '.$canon.'. Please try again.',
            ];
        }

        $email = strtolower(trim((string) $socialUser->getEmail()));
        $name = trim((string) ($socialUser->getName() ?: $socialUser->getNickname() ?: 'Portal User'));

        if ($email === '') {
            return [
                'success' => false,
                'error_code' => 'EMAIL_NOT_PROVIDED',
                'message' => 'Email address was not returned by '.$canon.'.',
            ];
        }

        return DB::transaction(function () use ($canon, $persona, $company, $socialUser, $email, $name) {
            $providerId = (string) $socialUser->getId();

            $socialAccount = SocialAccount::query()
                ->whereIn('provider', array_unique([$canon, $canon === 'linkedin' ? 'linkedin-openid' : $canon]))
                ->where('provider_id', $providerId)
                ->when($company && $persona === 'employer', fn ($q) => $q->where('company_id', $company->id))
                ->first();

            if ($socialAccount && $socialAccount->authenticatable) {
                $socialAccount->update([
                    'provider_email' => $email,
                    'provider_token' => $socialUser->token,
                    'provider_refresh_token' => $socialUser->refreshToken,
                ]);

                $model = $socialAccount->authenticatable;

                return $this->finalizeAuthenticatedModel($model, $persona, $company, $canon);
            }

            if ($persona === 'employee') {
                if (! $company) {
                    throw new \InvalidArgumentException('Tenant company is required for candidate social login.');
                }

                $existing = Employee::query()->where('email', $email)->first();

                // NEVER blindly link unlinked social account to an existing email without verifying ownership!
                if ($existing) {
                    $linkToken = Str::random(48);
                    Cache::put("social_link:{$linkToken}", [
                        'provider' => $canon,
                        'provider_id' => $providerId,
                        'provider_email' => $email,
                        'provider_token' => $socialUser->token,
                        'provider_refresh_token' => $socialUser->refreshToken,
                        'employee_id' => $existing->id,
                        'company_id' => $company->id,
                        'persona' => $persona,
                    ], now()->addMinutes(15));

                    return [
                        'success' => false,
                        'requires_account_linking' => true,
                        'error_code' => 'SOCIAL_ACCOUNT_LINKING_REQUIRED',
                        'status_code' => 409,
                        'linking_token' => $linkToken,
                        'verification_methods' => array_values(array_filter([
                            'password',
                            $existing->email ? 'email_otp' : null,
                            $existing->mobile_number ? 'phone_otp' : null,
                        ])),
                        'message' => "An existing candidate account matches {$email}. Verify your existing password or OTP to link {$canon} login.",
                    ];
                }

                [$firstName, $lastName] = $this->splitFullName($name);
                $model = Employee::query()->create([
                    'company_id' => $company->id,
                    'fullname' => $name,
                    'first_name' => $firstName,
                    'last_name' => $lastName,
                    'email' => $email,
                    'password' => Hash::make(Str::random(24)),
                    'mobile_number' => '',
                    'email_verified_at' => now(),
                    'terms_accepted_at' => now(),
                    'is_active' => true,
                ]);
            } elseif ($persona === 'employer') {
                if (! $company) {
                    throw new \InvalidArgumentException('Tenant company is required for employer social login.');
                }

                $model = Employer::query()->firstOrCreate(
                    ['company_id' => $company->id, 'email' => $email],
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
            } else {
                $model = Company::query()->firstOrCreate(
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

            SocialAccount::query()->updateOrCreate(
                [
                    'company_id' => $persona === 'employer' ? $company?->id : null,
                    'provider' => $canon,
                    'provider_id' => $providerId,
                ],
                [
                    'authenticatable_type' => $model->getMorphClass(),
                    'authenticatable_id' => $model->getKey(),
                    'provider_email' => $email,
                    'provider_token' => $socialUser->token,
                    'provider_refresh_token' => $socialUser->refreshToken,
                ]
            );

            ActivityLog::record("social.{$canon}.registered", $model, $model, $company?->id);

            return $this->finalizeAuthenticatedModel($model, $persona, $company, $canon);
        });
    }

    /**
     * Verify ownership of an existing global account before linking Google/LinkedIn social login.
     */
    public function completePendingSocialLink(
        string $linkingToken,
        ?string $password,
        ?string $otp,
        string $otpType = 'email',
        ?Company $requestCompany = null
    ): array {
        $pending = Cache::get("social_link:{$linkingToken}");
        if (! is_array($pending)) {
            return [
                'success' => false,
                'error_code' => 'LINK_TOKEN_EXPIRED',
                'status_code' => 422,
                'message' => 'Your social verification session has expired. Please try signing in again.',
            ];
        }

        /** @var Employee|null $employee */
        $employee = Employee::query()->find((int) ($pending['employee_id'] ?? 0));
        $company = $requestCompany ?: Company::query()->find((int) ($pending['company_id'] ?? 0));

        if (! $employee || ! $company) {
            Cache::forget("social_link:{$linkingToken}");

            return [
                'success' => false,
                'error_code' => 'LINK_TARGET_NOT_FOUND',
                'status_code' => 404,
                'message' => 'Associated candidate or portal could not be found.',
            ];
        }

        $verified = $this->membershipService->verifyOwnership($employee, $password, $otp, $otpType);
        if (! $verified) {
            return [
                'success' => false,
                'error_code' => 'OWNERSHIP_VERIFICATION_FAILED',
                'status_code' => 403,
                'message' => 'Verification failed. Enter your existing password or a valid OTP code.',
            ];
        }

        $canon = $this->canonicalProvider((string) $pending['provider']);

        $result = DB::transaction(function () use ($pending, $employee, $company, $canon) {
            SocialAccount::query()->updateOrCreate(
                [
                    'company_id' => null,
                    'provider' => $canon,
                    'provider_id' => (string) $pending['provider_id'],
                ],
                [
                    'authenticatable_type' => $employee->getMorphClass(),
                    'authenticatable_id' => $employee->id,
                    'provider_email' => $pending['provider_email'] ?? $employee->email,
                    'provider_token' => $pending['provider_token'] ?? null,
                    'provider_refresh_token' => $pending['provider_refresh_token'] ?? null,
                ]
            );

            ActivityLog::record("social.{$canon}.linked", $employee, $employee, $company->id);

            return $this->finalizeAuthenticatedModel($employee, 'employee', $company, $canon);
        });

        Cache::forget("social_link:{$linkingToken}");

        return $result;
    }

    private function finalizeAuthenticatedModel(Model $model, string $persona, ?Company $company, string $provider): array
    {
        if ($model instanceof Employee && $company) {
            try {
                $membership = $this->ensureEmployeeMembership($model, $company);
            } catch (QuotaExceededException $e) {
                return [
                    'success' => false,
                    'error_code' => $e->errorCode,
                    'status_code' => $e->statusCode,
                    'message' => $e->getMessage(),
                ];
            }

            if (! $membership->isActive()) {
                return [
                    'success' => false,
                    'error_code' => $membership->isPending() ? 'MEMBERSHIP_PENDING_APPROVAL' : 'TENANT_ACCESS_BLOCKED',
                    'status_code' => $membership->isPending() ? 202 : 403,
                    'message' => $membership->isPending()
                        ? "Your membership on {$company->name} is pending administrator approval."
                        : "Your access to {$company->name} is currently blocked ({$membership->approval_status}).",
                ];
            }
        }

        $token = $this->issueToken($model, $persona, $company);
        $needsResumeOnboarding = $model instanceof Employee ? ! $model->hasUploadedResume() : false;

        return [
            'success' => true,
            'provider' => $provider,
            'persona' => $persona,
            'user' => $model,
            'token' => $token,
            'needs_resume_onboarding' => $needsResumeOnboarding,
            'has_uploaded_resume' => ! $needsResumeOnboarding,
        ];
    }

    private function ensureEmployeeMembership(Employee $employee, Company $company): CompanyEmployee
    {
        $existing = CompanyEmployee::query()
            ->where('company_id', $company->id)
            ->where('employee_id', $employee->id)
            ->latest('id')
            ->first();

        if ($existing) {
            return $existing;
        }

        $profile = $this->membershipService->resolveOrCreateProfile($employee, $company);

        return $this->membershipService->createMembership($company, $employee, $profile, null, null, 'public', false, 'candidate');
    }

    private function issueToken(Model $model, string $persona, ?Company $company): string
    {
        $token = $model->createToken($persona.'_portal');
        if ($company) {
            $token->accessToken->company_id = $company->id;
            if ($model instanceof Employee) {
                $profile = $model->profile;
                $token->accessToken->employee_profile_id = $profile?->id;
            }
            $token->accessToken->save();
        }

        return $token->plainTextToken;
    }

    private function socialiteDriverName(string $provider): string
    {
        $canon = $this->canonicalProvider($provider);
        if ($canon === 'linkedin' && ! app()->runningUnitTests()) {
            return 'linkedin-openid';
        }

        return $canon;
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function splitFullName(string $fullName): array
    {
        $parts = preg_split('/\s+/', trim($fullName), 2) ?: [];
        $first = $parts[0] ?? 'Candidate';
        $last = $parts[1] ?? '';

        return [$first, $last];
    }

    protected function validateProvider(string $provider): void
    {
        if (! in_array($provider, self::SUPPORTED_PROVIDERS, true)) {
            throw new \InvalidArgumentException('Invalid social provider');
        }
    }
}

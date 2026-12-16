<?php

namespace App\Services;

use App\Exceptions\QuotaExceededException;
use App\Models\Company;
use App\Models\CompanyEmployee;
use App\Models\Employee;
use App\Models\EmployeeProfile;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class CandidateMembershipService
{
    public function __construct(
        private readonly BillingAndQuotaService $billingService,
        private readonly OtpService $otpService,
    ) {}

    /**
     * Find an existing global employee account matching either email or mobile number.
     *
     * @return array{conflict: bool, employee: ?Employee}
     */
    public function findExistingGlobalEmployee(string $email, ?string $mobile): array
    {
        $normalizedEmail = strtolower(trim($email));
        $emailMatch = $normalizedEmail !== ''
            ? Employee::where('email', $normalizedEmail)->first()
            : null;

        $mobileMatch = null;
        $mobileVariants = $this->mobileVariants($mobile);
        if (! empty($mobileVariants)) {
            $placeholders = implode(', ', array_fill(0, count($mobileVariants), '?'));
            $mobileMatch = Employee::where(function ($q) use ($mobileVariants, $placeholders) {
                $q->whereIn('mobile_number', $mobileVariants)
                    ->orWhereRaw(
                        "REPLACE(REPLACE(REPLACE(REPLACE(mobile_number, ' ', ''), '-', ''), '(', ''), ')', '') IN ({$placeholders})",
                        $mobileVariants
                    );
            })->first();
        }

        if ($emailMatch && $mobileMatch && (int) $emailMatch->id !== (int) $mobileMatch->id) {
            return ['conflict' => true, 'employee' => null];
        }

        return ['conflict' => false, 'employee' => $emailMatch ?: $mobileMatch];
    }

    /**
     * Verify ownership of an existing global candidate account without leaking external tenant details.
     */
    public function verifyOwnership(Employee $existing, ?string $password, ?string $otp, string $otpType = 'email'): bool
    {
        if ($password !== null && $password !== '' && Hash::check($password, $existing->password)) {
            return true;
        }

        if ($otp === null || $otp === '') {
            return false;
        }

        $type = $otpType === 'phone' ? 'phone' : 'email';
        if ($type === 'phone') {
            foreach ($this->mobileVariants($existing->mobile_number) as $candidateIdentifier) {
                $result = $this->otpService->verify($candidateIdentifier, 'phone', $otp);
                if (! empty($result['success'])) {
                    return true;
                }
            }

            return false;
        }

        if (! $existing->email) {
            return false;
        }

        $result = $this->otpService->verify(strtolower(trim($existing->email)), 'email', $otp);

        return (bool) ($result['success'] ?? false);
    }

    /**
     * Resolve or create the appropriate profile according to company identity_mode.
     */
    public function resolveOrCreateProfile(
        Employee $employee,
        Company $company,
        ?string $headline = null,
        bool $forceTenantScoped = false
    ): EmployeeProfile {
        if (! $forceTenantScoped && $company->identity_mode !== Company::IDENTITY_MODE_STRICT) {
            $existingProfile = $employee->profile;
            if ($existingProfile) {
                return $existingProfile;
            }
        }

        return EmployeeProfile::create([
            'employee_id' => $employee->id,
            'account_employee_id' => $employee->id,
            'company_id' => ($forceTenantScoped || $company->identity_mode === Company::IDENTITY_MODE_STRICT) ? $company->id : null,
            'headline' => $headline,
            'privacy_mode' => 'private',
            'sharing_consent' => false,
            'notify_on_resume_access' => true,
            'notify_on_access_requests' => true,
            'is_email_verified' => $employee->email_verified_at !== null,
            'is_mobile_verified' => $employee->phone_verified_at !== null,
            'is_active' => true,
            'public_slug' => Str::slug($employee->fullname ?: 'candidate').'-'.Str::lower(Str::random(6)),
            'qr_code_token' => Str::random(32),
            'profile_completion_score' => 20,
        ]);
    }

    /**
     * Create a tenant membership atomically, enforcing approval workflow and approved-candidate quotas.
     */
    public function createMembership(
        Company $company,
        Employee $employee,
        EmployeeProfile $profile,
        ?bool $forceAutoApprove = null,
        ?Model $actor = null,
        string $profileVisibility = 'public',
        bool $shareProfileConsent = false,
        string $membershipRole = 'candidate'
    ): CompanyEmployee {
        return DB::transaction(function () use (
            $company,
            $employee,
            $profile,
            $forceAutoApprove,
            $actor,
            $profileVisibility,
            $shareProfileConsent,
            $membershipRole
        ) {
            /** @var Company $lockedCompany */
            $lockedCompany = Company::whereKey($company->id)->lockForUpdate()->firstOrFail();

            if (! $lockedCompany->allow_multiple_profiles_per_contact) {
                $existing = CompanyEmployee::where('company_id', $lockedCompany->id)
                    ->where('employee_id', $employee->id)
                    ->lockForUpdate()
                    ->first();

                if ($existing) {
                    return $existing;
                }
            }

            $autoApprove = $forceAutoApprove ?? ! (bool) $lockedCompany->require_candidate_approval;
            if ($autoApprove) {
                $this->assertWithinApprovedQuota($lockedCompany);
            }

            $baseSlug = Str::slug($profile->headline ?: $employee->fullname ?: 'candidate');
            $slug = ($baseSlug ?: 'candidate').'-'.$profile->id;

            return CompanyEmployee::create([
                'company_id' => $lockedCompany->id,
                'employee_id' => $employee->id,
                'employee_profile_id' => $profile->id,
                'membership_role' => $membershipRole,
                'employee_code' => 'EMP-'.$lockedCompany->id.'-'.$profile->id,
                'public_slug' => $slug,
                'profile_visibility' => $profileVisibility,
                'status' => $autoApprove ? CompanyEmployee::STATUS_ACTIVE : CompanyEmployee::STATUS_REVOKED,
                'approval_status' => $autoApprove ? CompanyEmployee::APPROVAL_APPROVED : CompanyEmployee::APPROVAL_PENDING,
                'approved_by' => $autoApprove ? $actor?->getKey() : null,
                'approved_by_type' => ($autoApprove && $actor) ? $actor->getMorphClass() : null,
                'approved_at' => $autoApprove ? now() : null,
                'terms_accepted_at' => now(),
                'share_profile_consent' => $shareProfileConsent,
                'joined_at' => $autoApprove ? now() : null,
            ]);
        });
    }

    /**
     * Approve (or reactivate) a candidate membership under row lock while enforcing subscription quota.
     */
    public function approve(CompanyEmployee $membership, ?Model $actor = null): CompanyEmployee
    {
        return DB::transaction(function () use ($membership, $actor) {
            /** @var Company $lockedCompany */
            $lockedCompany = Company::whereKey($membership->company_id)->lockForUpdate()->firstOrFail();

            /** @var CompanyEmployee $lockedMembership */
            $lockedMembership = CompanyEmployee::whereKey($membership->id)->lockForUpdate()->firstOrFail();

            if ($lockedMembership->isActive()) {
                return $lockedMembership;
            }

            $this->assertWithinApprovedQuota($lockedCompany);

            $lockedMembership->update([
                'status' => CompanyEmployee::STATUS_ACTIVE,
                'approval_status' => CompanyEmployee::APPROVAL_APPROVED,
                'approved_by' => $actor?->getKey(),
                'approved_by_type' => $actor?->getMorphClass(),
                'approved_at' => now(),
                'rejected_at' => null,
                'rejection_reason' => null,
                'suspended_at' => null,
                'joined_at' => $lockedMembership->joined_at ?? now(),
            ]);

            return $lockedMembership->fresh();
        });
    }

    public function reject(CompanyEmployee $membership, ?string $reason = null, ?Model $actor = null): CompanyEmployee
    {
        return DB::transaction(function () use ($membership, $reason) {
            /** @var CompanyEmployee $locked */
            $locked = CompanyEmployee::whereKey($membership->id)->lockForUpdate()->firstOrFail();
            $locked->update([
                'status' => CompanyEmployee::STATUS_REVOKED,
                'approval_status' => CompanyEmployee::APPROVAL_REJECTED,
                'rejected_at' => now(),
                'rejection_reason' => $reason,
            ]);

            $this->revokeTenantTokens($locked);

            return $locked->fresh();
        });
    }

    public function suspend(CompanyEmployee $membership, ?string $reason = null, ?Model $actor = null): CompanyEmployee
    {
        return DB::transaction(function () use ($membership, $reason) {
            /** @var CompanyEmployee $locked */
            $locked = CompanyEmployee::whereKey($membership->id)->lockForUpdate()->firstOrFail();
            $locked->update([
                'status' => CompanyEmployee::STATUS_REVOKED,
                'approval_status' => CompanyEmployee::APPROVAL_SUSPENDED,
                'suspended_at' => now(),
                'rejection_reason' => $reason ?? $locked->rejection_reason,
            ]);

            $this->revokeTenantTokens($locked);

            return $locked->fresh();
        });
    }

    /**
     * Evaluate membership access state for a candidate on a given portal without leaking other companies.
     */
    public function inspectBlockingState(EloquentCollection $memberships, Company $company): ?array
    {
        if ($memberships->isEmpty()) {
            return null;
        }

        if ($memberships->contains(fn (CompanyEmployee $m) => $m->isActive())) {
            return null;
        }

        /** @var CompanyEmployee|null $suspended */
        $suspended = $memberships->first(fn (CompanyEmployee $m) => $m->isSuspended());
        if ($suspended) {
            return [
                'status_code' => 403,
                'error_code' => 'MEMBERSHIP_SUSPENDED',
                'approval_status' => CompanyEmployee::APPROVAL_SUSPENDED,
                'message' => "Your access to {$company->name} has been suspended. Please contact the portal administrator.",
            ];
        }

        /** @var CompanyEmployee|null $rejected */
        $rejected = $memberships->first(fn (CompanyEmployee $m) => $m->isRejected());
        if ($rejected) {
            return [
                'status_code' => 403,
                'error_code' => 'MEMBERSHIP_REJECTED',
                'approval_status' => CompanyEmployee::APPROVAL_REJECTED,
                'rejection_reason' => $rejected->rejection_reason,
                'message' => "Your registration on {$company->name} was rejected.",
            ];
        }

        /** @var CompanyEmployee|null $pending */
        $pending = $memberships->first(fn (CompanyEmployee $m) => $m->isPending());
        if ($pending) {
            return [
                'status_code' => 403,
                'error_code' => 'MEMBERSHIP_PENDING_APPROVAL',
                'approval_status' => CompanyEmployee::APPROVAL_PENDING,
                'message' => "Your registration on {$company->name} is pending administrator approval.",
            ];
        }

        return [
            'status_code' => 403,
            'error_code' => 'TENANT_ACCESS_REVOKED',
            'approval_status' => CompanyEmployee::APPROVAL_SUSPENDED,
            'message' => "Your access to {$company->name} has been disabled.",
        ];
    }

    public function quotaSummary(Company $company): array
    {
        $plan = $this->billingService->effectivePlanForCompany($company);
        $limit = $plan?->max_approved_candidates;

        $counts = CompanyEmployee::query()
            ->where('company_id', $company->id)
            ->selectRaw('approval_status, COUNT(*) as total')
            ->groupBy('approval_status')
            ->pluck('total', 'approval_status');

        $approved = (int) ($counts[CompanyEmployee::APPROVAL_APPROVED] ?? 0);
        $pending = (int) ($counts[CompanyEmployee::APPROVAL_PENDING] ?? 0);
        $rejected = (int) ($counts[CompanyEmployee::APPROVAL_REJECTED] ?? 0);
        $suspended = (int) ($counts[CompanyEmployee::APPROVAL_SUSPENDED] ?? 0);

        return [
            'limit' => $limit,
            'approved' => $approved,
            'pending' => $pending,
            'rejected' => $rejected,
            'suspended' => $suspended,
            'remaining' => $limit !== null ? max(0, $limit - $approved) : null,
            'require_candidate_approval' => (bool) $company->require_candidate_approval,
        ];
    }

    public function maxApprovedCandidates(Company $company): ?int
    {
        $plan = $this->billingService->effectivePlanForCompany($company);

        return $plan?->max_approved_candidates;
    }

    private function assertWithinApprovedQuota(Company $company): void
    {
        $max = $this->maxApprovedCandidates($company);
        if ($max === null) {
            return;
        }

        // Parent company row is locked with lockForUpdate() above, serializing approvals cleanly on PostgreSQL.
        $approvedCount = CompanyEmployee::where('company_id', $company->id)
            ->where('approval_status', CompanyEmployee::APPROVAL_APPROVED)
            ->count();

        if ($approvedCount >= $max) {
            throw new QuotaExceededException(
                "Approved candidate quota ({$max}) reached for {$company->name}. Upgrade the subscription plan to approve more candidates.",
                'CANDIDATE_QUOTA_REACHED',
                422
            );
        }
    }

    private function revokeTenantTokens(CompanyEmployee $membership): void
    {
        $employee = $membership->employee;
        if (! $employee) {
            return;
        }

        $employee->tokens()
            ->where('company_id', $membership->company_id)
            ->when(
                $membership->employee_profile_id,
                fn ($q, $profileId) => $q->where('employee_profile_id', $profileId)
            )
            ->delete();
    }

    /**
     * Generate canonical index-lookup variants for mobile numbers without risking false short-string collisions.
     *
     * @return array<int, string>
     */
    private function mobileVariants(?string $mobile): array
    {
        $raw = trim((string) $mobile);
        if ($raw === '') {
            return [];
        }

        $digits = preg_replace('/\D+/', '', $raw) ?: '';
        if (strlen($digits) < 7) {
            return [$raw];
        }

        $variants = [
            $raw,
            preg_replace('/[\s\-\(\)]+/', '', $raw),
            $digits,
            '+'.$digits,
        ];

        if (strlen($digits) > 10) {
            $last10 = substr($digits, -10);
            $variants[] = $last10;
            $variants[] = '+91'.$last10;
            $variants[] = '91'.$last10;
        }

        return array_values(array_unique(array_filter($variants)));
    }
}

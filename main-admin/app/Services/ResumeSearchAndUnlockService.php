<?php

namespace App\Services;

use App\Exceptions\QuotaExceededException;
use App\Models\Company;
use App\Models\CompanyEmployee;
use App\Models\CreditTransaction;
use App\Models\EmployeeProfile;
use App\Models\JobPosting;
use App\Models\ResumeUnlock;
use App\Models\Subscription;
use App\Models\UsageTransaction;
use App\Models\Wallet;
use App\Support\QueryHelper;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class ResumeSearchAndUnlockService
{
    public function __construct(
        private readonly BillingAndQuotaService $billingService,
        private readonly WalletLedgerService $walletService,
    ) {
    }

    public function searchInternal(Company $consumer, Model $actor, array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $plan = $this->billingService->effectivePlanForCompany($consumer);
        if ($consumer->subscription_status === Subscription::STATUS_EXPIRED || ($plan && !$plan->allow_internal_search)) {
            throw new QuotaExceededException('Internal candidate search is disabled for your current subscription.', 'SEARCH_FORBIDDEN', 403);
        }

        $like = QueryHelper::likeOperator();
        $query = CompanyEmployee::query()
            ->approved()
            ->where('company_id', $consumer->id)
            ->with([
                'company:id,name,candidate_privacy_mode',
                'employee:id,fullname,email,mobile_number',
                'employeeProfile' => fn ($p) => $p->with(['city:id,name', 'state:id,name', 'skills:id,employee_profile_id,skill_name', 'industry:id,name']),
            ])
            ->latest('id');

        $this->applyCandidateFilters($query, $filters, $like, true);
        $paginator = $query->paginate(min(50, max(1, $perPage)));

        return $this->hydratePaginator($paginator, $consumer, $actor, $filters['job_posting_id'] ?? null, false);
    }

    public function searchTalentNetwork(Company $consumer, Model $actor, array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        if (!$this->canAccessTalentNetwork($consumer)) {
            throw new QuotaExceededException('Cross-company Talent Network Search is not enabled on your subscription plan.', 'NETWORK_SEARCH_FORBIDDEN', 403);
        }

        $like = QueryHelper::likeOperator();
        $query = CompanyEmployee::query()
            ->approved()
            ->where('company_id', '!=', $consumer->id)
            ->where('share_profile_consent', true)
            ->whereHas('company', function ($c) {
                $c->where('approval_status', Company::APPROVAL_APPROVED)
                    ->where('is_active', true)
                    ->whereIn('candidate_privacy_mode', [
                        ResumeUnlock::PRIVACY_NETWORK_DISCOVERABLE,
                        ResumeUnlock::PRIVACY_CONTACT_RESTRICTED,
                        ResumeUnlock::PRIVACY_NETWORK_ALLOWED,
                    ]);
            })
            ->whereHas('employeeProfile', function ($p) {
                $p->where('sharing_consent', true)
                    ->where('privacy_mode', '!=', ResumeUnlock::PRIVACY_PRIVATE);
            })
            ->with([
                'company:id,name,candidate_privacy_mode',
                'employee:id,fullname,email,mobile_number',
                'employeeProfile' => fn ($p) => $p->with(['city:id,name', 'state:id,name', 'skills:id,employee_profile_id,skill_name', 'industry:id,name']),
            ])
            ->latest('id');

        $this->applyCandidateFilters($query, $filters, $like, false);
        $paginator = $query->paginate(min(50, max(1, $perPage)));

        return $this->hydratePaginator($paginator, $consumer, $actor, $filters['job_posting_id'] ?? null, true);
    }

    public function unlockResume(
        Company $consumer,
        Model $actor,
        int $companyEmployeeId,
        ?int $jobPostingId = null,
        string $operation = 'resume_unlock'
    ): array {
        $membership = CompanyEmployee::with([
            'company:id,name,candidate_privacy_mode,approval_status,is_active',
            'employee:id,fullname,email,mobile_number',
            'employeeProfile.city:id,name',
            'employeeProfile.state:id,name',
            'employeeProfile.skills:id,employee_profile_id,skill_name',
            'employeeProfile.industry:id,name',
        ])->findOrFail($companyEmployeeId);

        if (!$membership->isActive()) {
            throw new InvalidArgumentException('Candidate membership is not active.');
        }

        $isCrossCompany = (int) $membership->company_id !== (int) $consumer->id;
        if ($isCrossCompany) {
            $this->assertCrossCompanyUnlockPermitted($consumer, $membership);
        }

        if ($jobPostingId !== null) {
            JobPosting::where('company_id', $consumer->id)->findOrFail($jobPostingId);
        }

        $policy = $this->walletService->resolvePolicy($consumer->id);
        $scope = $policy->unlock_uniqueness_scope ?: 'company';
        $scopeHash = $this->buildScopeHash($scope, $consumer->id, $actor, (int) $membership->employee_id, $jobPostingId);

        $existing = ResumeUnlock::where('scope_hash', $scopeHash)->first();
        if ($existing) {
            $this->recordFreeRepeatUsage($consumer, $actor, $existing, $operation);

            return [
                'unlock' => $existing,
                'already_unlocked' => true,
                'credits_charged' => 0.0,
                'candidate' => $this->formatCandidate($membership, true, $isCrossCompany),
            ];
        }

        $ruleKey = $isCrossCompany ? 'cross_company_unlock' : $operation;
        $rule = $this->walletService->resolveRule($consumer->id, $ruleKey);
        $cost = $rule ? (float) $rule->credit_cost : ($isCrossCompany ? 2.0 : 1.0);

        $unlock = null;
        $alreadyUnlocked = false;

        try {
            $unlock = DB::transaction(function () use (
                $consumer,
                $actor,
                $membership,
                $jobPostingId,
                $scope,
                $scopeHash,
                $isCrossCompany,
                $cost,
                $ruleKey,
                &$alreadyUnlocked
            ) {
                $lockedExisting = ResumeUnlock::where('scope_hash', $scopeHash)->lockForUpdate()->first();
                if ($lockedExisting) {
                    $alreadyUnlocked = true;

                    return $lockedExisting;
                }

                $creditTxn = null;
                $walletId = null;

                if ($cost > 0) {
                    $payingWallet = $this->selectPayingWallet($consumer, $actor, $cost, Wallet::UNIT_RESUME);
                    $creditTxn = $this->walletService->debit(
                        wallet: $payingWallet,
                        amount: $cost,
                        transactionType: CreditTransaction::TYPE_RESUME_UNLOCK,
                        creditUnit: Wallet::UNIT_RESUME,
                        actor: $actor,
                        related: $membership,
                        idempotencyKey: "unlock:{$scopeHash}",
                        description: ($isCrossCompany ? 'Cross-company' : 'Internal') . " resume unlock for candidate #{$membership->employee_id}",
                        usageAction: $ruleKey
                    );
                    $walletId = $payingWallet->id;
                }

                return ResumeUnlock::create([
                    'company_id' => $consumer->id,
                    'unlocked_by_type' => $actor->getMorphClass(),
                    'unlocked_by_id' => $actor->getKey(),
                    'source_company_id' => $membership->company_id,
                    'company_employee_id' => $membership->id,
                    'employee_id' => $membership->employee_id,
                    'employee_profile_id' => $membership->employee_profile_id,
                    'job_posting_id' => $jobPostingId,
                    'unlock_scope' => $scope,
                    'scope_hash' => $scopeHash,
                    'is_cross_company' => $isCrossCompany,
                    'credits_charged' => $cost,
                    'wallet_id' => $walletId,
                    'credit_transaction_id' => $creditTxn?->id,
                    'unlocked_at' => now(),
                ]);
            });
        } catch (UniqueConstraintViolationException) {
            $unlock = ResumeUnlock::where('scope_hash', $scopeHash)->firstOrFail();
            $alreadyUnlocked = true;
        }

        if ($alreadyUnlocked) {
            $this->recordFreeRepeatUsage($consumer, $actor, $unlock, $operation);
        } elseif ($isCrossCompany && class_exists(CrossCompanyRewardService::class)) {
            app(CrossCompanyRewardService::class)->issueUnlockReward($unlock);
        }

        return [
            'unlock' => $unlock,
            'already_unlocked' => $alreadyUnlocked,
            'credits_charged' => $alreadyUnlocked ? 0.0 : $cost,
            'candidate' => $this->formatCandidate($membership, true, $isCrossCompany),
        ];
    }

    public function performPostUnlockAction(
        Company $consumer,
        Model $actor,
        int $companyEmployeeId,
        string $action,
        ?int $jobPostingId = null
    ): array {
        if (!in_array($action, ['view_email', 'view_mobile', 'download_resume'], true)) {
            throw new InvalidArgumentException('Unsupported resume access action.');
        }

        $membership = CompanyEmployee::with([
            'company',
            'employee',
            'employeeProfile.city:id,name',
            'employeeProfile.state:id,name',
            'employeeProfile.skills:id,employee_profile_id,skill_name',
            'employeeProfile.industry:id,name',
        ])->findOrFail($companyEmployeeId);
        $isCrossCompany = (int) $membership->company_id !== (int) $consumer->id;
        if ($isCrossCompany) {
            $this->assertCrossCompanyUnlockPermitted($consumer, $membership);
        }

        $policy = $this->walletService->resolvePolicy($consumer->id);
        $existingUnlock = $this->findExistingUnlock($consumer->id, $actor, (int) $membership->employee_id, $jobPostingId, $policy->unlock_uniqueness_scope ?: 'company');

        if ($existingUnlock && !$policy->charge_subsequent_views) {
            $this->recordFreeRepeatUsage($consumer, $actor, $existingUnlock, $action);

            return [
                'already_unlocked' => true,
                'credits_charged' => 0.0,
                'candidate' => $this->formatCandidate($membership, true, $isCrossCompany),
            ];
        }

        return $this->unlockResume($consumer, $actor, $companyEmployeeId, $jobPostingId, 'resume_unlock');
    }

    public function sendCommunication(
        Company $consumer,
        Model $actor,
        int $companyEmployeeId,
        string $channel,
        string $message,
        ?string $subject = null,
        ?string $idempotencyKey = null
    ): array {
        if (!in_array($channel, ['email', 'sms'], true)) {
            throw new InvalidArgumentException('Channel must be email or sms.');
        }

        $membership = CompanyEmployee::with(['employee', 'employeeProfile', 'company'])->findOrFail($companyEmployeeId);
        $isCrossCompany = (int) $membership->company_id !== (int) $consumer->id;

        if ($isCrossCompany) {
            $this->assertCrossCompanyUnlockPermitted($consumer, $membership);
            $policy = $this->walletService->resolvePolicy($consumer->id);
            $unlock = $this->findExistingUnlock($consumer->id, $actor, (int) $membership->employee_id, null, $policy->unlock_uniqueness_scope ?: 'company');
            if (!$unlock) {
                throw new QuotaExceededException('Unlock this candidate resume before sending outreach messages.', 'UNLOCK_REQUIRED', 403);
            }
        }

        $profile = $membership->employeeProfile;
        if ($channel === 'email' && ($profile && !$profile->allow_email_reveal)) {
            throw new QuotaExceededException('Candidate has restricted email contact.', 'CANDIDATE_CONTACT_RESTRICTED', 403);
        }
        if ($channel === 'sms' && ($profile && !$profile->allow_mobile_reveal)) {
            throw new QuotaExceededException('Candidate has restricted mobile contact.', 'CANDIDATE_CONTACT_RESTRICTED', 403);
        }

        $unit = $channel === 'email' ? Wallet::UNIT_EMAIL : Wallet::UNIT_SMS;
        $opKey = $channel === 'email' ? 'email_send' : 'sms_send';
        $rule = $this->walletService->resolveRule($consumer->id, $opKey);
        $cost = $rule ? max(1.0, (float) $rule->credit_cost) : 1.0;

        $wallet = $this->selectPayingWallet($consumer, $actor, $cost, $unit);
        $txn = $this->walletService->debit(
            wallet: $wallet,
            amount: $cost,
            transactionType: $channel === 'email' ? CreditTransaction::TYPE_EMAIL_USAGE : CreditTransaction::TYPE_SMS_USAGE,
            creditUnit: $unit,
            actor: $actor,
            related: $membership,
            idempotencyKey: $idempotencyKey,
            description: strtoupper($channel) . " outreach to candidate #{$membership->employee_id}",
            metadata: ['subject' => $subject, 'message_preview' => mb_substr($message, 0, 120)],
            usageAction: $opKey
        );

        return [
            'channel' => $channel,
            'credits_charged' => $cost,
            'credit_unit' => $unit,
            'transaction_reference' => $txn->reference,
            'remaining_balance' => (float) $txn->new_balance,
        ];
    }

    public function canAccessTalentNetwork(Company $consumer): bool
    {
        if ($consumer->subscription_status === Subscription::STATUS_EXPIRED || !$consumer->isApprovedAndActive()) {
            return false;
        }

        $plan = $this->billingService->effectivePlanForCompany($consumer);
        if ($plan) {
            return (bool) $plan->allow_cross_company_search;
        }

        return (bool) $consumer->access_shared_candidates;
    }

    private function assertCrossCompanyUnlockPermitted(Company $consumer, CompanyEmployee $membership): void
    {
        if (!$this->canAccessTalentNetwork($consumer)) {
            throw new QuotaExceededException('Cross-company Talent Network access is disabled on your plan.', 'NETWORK_SEARCH_FORBIDDEN', 403);
        }

        $sourceCompany = $membership->company;
        $profile = $membership->employeeProfile;
        $companyMode = $sourceCompany?->candidate_privacy_mode ?? ResumeUnlock::PRIVACY_PRIVATE;

        if (!$sourceCompany || !$sourceCompany->isApprovedAndActive() || $companyMode === ResumeUnlock::PRIVACY_PRIVATE) {
            throw new QuotaExceededException('The source company does not permit external access to this candidate.', 'COMPANY_PRIVACY_PRIVATE', 403);
        }

        if (!$membership->share_profile_consent
            || ($profile && (!$profile->sharing_consent || $profile->privacy_mode === ResumeUnlock::PRIVACY_PRIVATE))
        ) {
            throw new QuotaExceededException('This candidate has opted out of cross-company discovery.', 'CANDIDATE_PRIVACY_RESTRICTED', 403);
        }
    }

    private function selectPayingWallet(Company $consumer, Model $actor, float $cost, string $unit): Wallet
    {
        if (!($actor instanceof Company)) {
            $actorWallet = $this->walletService->refreshWalletForExpiry(
                $this->walletService->getOrCreateWallet($consumer->id, $actor)
            );
            $actorBal = $unit === Wallet::UNIT_EMAIL
                ? (float) $actorWallet->email_credits
                : ($unit === Wallet::UNIT_SMS ? (float) $actorWallet->sms_credits : (float) $actorWallet->total_credits);

            if ($actorBal >= $cost) {
                return $actorWallet;
            }
        }

        return $this->walletService->refreshWalletForExpiry(
            $this->walletService->getOrCreateWallet($consumer->id, $consumer)
        );
    }

    private function findExistingUnlock(int $companyId, Model $actor, int $employeeId, ?int $jobPostingId, string $scope): ?ResumeUnlock
    {
        $exact = ResumeUnlock::where('scope_hash', $this->buildScopeHash($scope, $companyId, $actor, $employeeId, $jobPostingId))->first();
        if ($exact) {
            return $exact;
        }

        return ResumeUnlock::where('company_id', $companyId)
            ->where('employee_id', $employeeId)
            ->when($scope === 'recruiter', fn ($q) => $q->where('unlocked_by_type', $actor->getMorphClass())->where('unlocked_by_id', $actor->getKey()))
            ->when($scope === 'job' && $jobPostingId, fn ($q) => $q->where('job_posting_id', $jobPostingId))
            ->first();
    }

    private function buildScopeHash(string $scope, int $companyId, Model $actor, int $employeeId, ?int $jobPostingId): string
    {
        return match ($scope) {
            'recruiter' => "recruiter:{$companyId}:{$actor->getMorphClass()}:{$actor->getKey()}:emp:{$employeeId}",
            'job' => "job:{$companyId}:job:" . ($jobPostingId ?: 0) . ":emp:{$employeeId}",
            default => "company:{$companyId}:emp:{$employeeId}",
        };
    }

    private function recordFreeRepeatUsage(Company $consumer, Model $actor, ResumeUnlock $unlock, string $action): void
    {
        UsageTransaction::create([
            'company_id' => $consumer->id,
            'actor_type' => $actor->getMorphClass(),
            'actor_id' => $actor->getKey(),
            'wallet_id' => $unlock->wallet_id,
            'credit_transaction_id' => null,
            'action' => $action,
            'subject_type' => CompanyEmployee::class,
            'subject_id' => $unlock->company_employee_id,
            'credits_used' => 0,
            'credit_unit' => Wallet::UNIT_RESUME,
            'was_free_repeat' => true,
            'metadata' => ['resume_unlock_id' => $unlock->id],
        ]);
    }

    private function hydratePaginator(
        LengthAwarePaginator $paginator,
        Company $consumer,
        Model $actor,
        ?int $jobPostingId,
        bool $isCrossCompany
    ): LengthAwarePaginator {
        $policy = $this->walletService->resolvePolicy($consumer->id);
        $scope = $policy->unlock_uniqueness_scope ?: 'company';
        $hashes = [];

        foreach ($paginator->getCollection() as $membership) {
            $hashes[$membership->employee_id] = $this->buildScopeHash($scope, $consumer->id, $actor, (int) $membership->employee_id, $jobPostingId);
        }

        $unlocks = ResumeUnlock::whereIn('scope_hash', array_values($hashes))->get()->keyBy('scope_hash');
        $rule = $this->walletService->resolveRule($consumer->id, $isCrossCompany ? 'cross_company_unlock' : 'resume_unlock');
        $defaultFreeInternal = !$isCrossCompany && (!$rule || (float) $rule->credit_cost <= 0);

        $paginator->getCollection()->transform(function (CompanyEmployee $membership) use ($hashes, $unlocks, $isCrossCompany, $defaultFreeInternal) {
            $hash = $hashes[$membership->employee_id] ?? '';
            $unlocked = $defaultFreeInternal || $unlocks->has($hash);

            return $this->formatCandidate($membership, $unlocked, $isCrossCompany);
        });

        return $paginator;
    }

    public function formatCandidate(CompanyEmployee $membership, bool $unlocked, bool $isCrossCompany): array
    {
        $profile = $membership->employeeProfile;
        $emp = $membership->employee;
        $srcCompany = $membership->company;

        $contactRestricted = $isCrossCompany && (
            ($srcCompany?->candidate_privacy_mode === ResumeUnlock::PRIVACY_CONTACT_RESTRICTED)
            || ($profile?->privacy_mode === ResumeUnlock::PRIVACY_CONTACT_RESTRICTED)
        );

        $canShowEmail = $unlocked && (!$contactRestricted || $profile?->allow_email_reveal) && ($profile ? $profile->allow_email_reveal : true);
        $canShowMobile = $unlocked && (!$contactRestricted || $profile?->allow_mobile_reveal) && ($profile ? $profile->allow_mobile_reveal : true);
        $canDownloadResume = $unlocked && ($profile ? $profile->allow_resume_download : true);

        if ($contactRestricted && $isCrossCompany) {
            $canShowEmail = false;
            $canShowMobile = false;
        }

        $showCompanyName = !$isCrossCompany || (
            ($srcCompany?->candidate_privacy_mode === ResumeUnlock::PRIVACY_NETWORK_ALLOWED)
            && ($profile?->allow_source_company_visibility ?? true)
        );

        return [
            'company_employee_id' => $membership->id,
            'employee_id' => $membership->employee_id,
            'source_company_id' => $showCompanyName ? $membership->company_id : null,
            'source_company_name' => $showCompanyName ? ($srcCompany?->name ?: 'Partner') : 'Verified Partner Network',
            'is_cross_company' => $isCrossCompany,
            'badge_label' => $isCrossCompany ? 'Talent Network (External)' : 'Internal Candidate',
            'unlocked' => $unlocked,
            'employee_code' => $membership->employee_code,
            'display_name' => $unlocked ? ($emp?->fullname ?: 'Verified Candidate') : ('Candidate #' . $membership->id),
            'email' => $canShowEmail ? $emp?->email : $this->maskEmail($emp?->email),
            'email_revealed' => $canShowEmail,
            'mobile_number' => $canShowMobile ? $emp?->mobile_number : $this->maskPhone($emp?->mobile_number),
            'mobile_revealed' => $canShowMobile,
            'resume_file_url' => ($canDownloadResume && $profile?->resume_file_path)
                ? asset('storage/' . ltrim($profile->resume_file_path, '/'))
                : null,
            'headline' => $profile?->headline,
            'summary' => $profile?->summary,
            'total_experience_years' => $profile?->total_experience_years,
            'city' => $profile?->city?->name,
            'state' => $profile?->state?->name,
            'industry' => $profile?->industry?->name,
            'skills' => $profile
                ? ($profile->skills->isNotEmpty()
                    ? $profile->skills->pluck('skill_name')->filter()->values()->all()
                    : array_values(array_filter(array_map('trim', explode(',', (string) $profile->search_skills)))))
                : [],
            'privacy_mode' => $profile?->privacy_mode ?? ResumeUnlock::PRIVACY_NETWORK_ALLOWED,
        ];
    }

    private function applyCandidateFilters($query, array $filters, string $like, bool $internal): void
    {
        if (!empty($filters['q'])) {
            $term = '%' . trim((string) $filters['q']) . '%';
            $query->where(function ($sub) use ($like, $term, $internal) {
                $sub->whereHas('employeeProfile', fn ($p) => $p->where('headline', $like, $term)
                    ->orWhere('search_skills', $like, $term)
                    ->orWhere('summary', $like, $term));
                if ($internal) {
                    $sub->orWhereHas('employee', fn ($e) => $e->where('fullname', $like, $term)->orWhere('email', $like, $term));
                }
            });
        }

        if (isset($filters['min_exp']) && $filters['min_exp'] !== '') {
            $query->whereHas('employeeProfile', fn ($p) => $p->where('total_experience_years', '>=', (int) $filters['min_exp']));
        }

        if (!empty($filters['city_id'])) {
            $query->whereHas('employeeProfile', fn ($p) => $p->where('city_id', (int) $filters['city_id']));
        }
    }

    private function maskEmail(?string $email): ?string
    {
        if (!$email || !str_contains($email, '@')) {
            return null;
        }
        [$local, $domain] = explode('@', $email, 2);

        return substr($local, 0, 1) . str_repeat('*', max(2, strlen($local) - 1)) . '@' . $domain;
    }

    private function maskPhone(?string $phone): ?string
    {
        $raw = trim((string) $phone);
        if ($raw === '') {
            return null;
        }

        return strlen($raw) > 4 ? str_repeat('*', strlen($raw) - 4) . substr($raw, -4) : '****';
    }
}

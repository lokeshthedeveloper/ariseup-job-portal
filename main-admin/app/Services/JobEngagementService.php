<?php

namespace App\Services;

use App\Exceptions\QuotaExceededException;
use App\Models\ApplicationStageHistory;
use App\Models\CampaignBudget;
use App\Models\Company;
use App\Models\CompanyEmployee;
use App\Models\EngagementModelConfig;
use App\Models\Interview;
use App\Models\InterviewLimit;
use App\Models\JobApplication;
use App\Models\JobEngagement;
use App\Models\JobPosting;
use App\Models\RecruitmentPayment;
use App\Models\RecruitmentServiceOrder;
use App\Models\ServiceMilestone;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

class JobEngagementService
{
    public function resolveModelConfig(?int $companyId, string $modelKey): ?EngagementModelConfig
    {
        if ($companyId) {
            $override = EngagementModelConfig::where('company_id', $companyId)
                ->where('model_key', $modelKey)
                ->where('is_active', true)
                ->first();
            if ($override) {
                return $override;
            }
        }

        return EngagementModelConfig::whereNull('company_id')
            ->where('model_key', $modelKey)
            ->where('is_active', true)
            ->first();
    }

    public function syncForJob(JobPosting $job, array $input = []): JobEngagement
    {
        return DB::transaction(function () use ($job, $input) {
            $modelKey = in_array($input['engagement_model'] ?? $job->engagement_model ?? 'self_managed', JobEngagement::MODELS, true)
                ? ($input['engagement_model'] ?? $job->engagement_model ?? 'self_managed')
                : 'self_managed';

            $config = $this->resolveModelConfig($job->company_id, $modelKey);

            $ownershipMode = match ($modelKey) {
                'self_managed' => 'employer_owned',
                'company_assisted' => 'co_managed',
                default => 'company_managed',
            };

            $existing = JobEngagement::where('job_posting_id', $job->id)->lockForUpdate()->first();

            $defaultPayStatus = match ($modelKey) {
                'self_managed' => 'not_required',
                default => $existing?->payment_status ?: 'pending',
            };

            $engagement = JobEngagement::updateOrCreate(
                ['job_posting_id' => $job->id],
                [
                    'company_id' => $job->company_id,
                    'employer_id' => $job->employer_id,
                    'engagement_model' => $modelKey,
                    'ownership_mode' => $ownershipMode,
                    'status' => $existing?->status ?: 'active',
                    'payment_status' => $defaultPayStatus,
                    'hiring_status' => $existing?->hiring_status ?: 'open',
                    'annual_ctc_basis' => $input['annual_ctc_basis'] ?? $existing?->annual_ctc_basis ?? $job->salary_max,
                    'success_fee_fixed' => $input['success_fee_fixed'] ?? $existing?->success_fee_fixed ?? (float) ($config?->default_fixed_fee ?? 0),
                    'success_fee_percentage' => $input['success_fee_percentage'] ?? $existing?->success_fee_percentage ?? (float) ($config?->default_success_fee_pct ?? 0),
                    'replacement_guarantee_days' => (int) ($input['replacement_guarantee_days'] ?? $existing?->replacement_guarantee_days ?? $config?->replacement_guarantee_days ?? 30),
                ]
            );

            if ($modelKey !== 'self_managed') {
                $agreedFixed = (float) ($input['agreed_fixed_amount'] ?? ($modelKey === 'referral_campaign' ? ($input['campaign_budget'] ?? $config?->default_fixed_fee ?? 10000) : ($config?->default_fixed_fee ?? 0)));
                $order = RecruitmentServiceOrder::firstOrCreate(
                    ['job_engagement_id' => $engagement->id],
                    [
                        'company_id' => $job->company_id,
                        'job_posting_id' => $job->id,
                        'employer_id' => $job->employer_id,
                        'order_reference' => 'RSO-' . now()->format('Ymd') . '-' . strtoupper(Str::random(6)),
                        'engagement_model' => $modelKey,
                        'package_name' => $config?->display_name ?? ucwords(str_replace('_', ' ', $modelKey)),
                        'agreed_fixed_amount' => $agreedFixed,
                        'success_fee_percentage' => $engagement->success_fee_percentage,
                        'currency' => $job->currency ?: 'INR',
                        'payment_status' => 'pending',
                        'order_status' => 'active',
                    ]
                );

                if (in_array($modelKey, ['fixed_interview_package', 'fixed_hiring_package'], true)) {
                    $defaultMax = $modelKey === 'fixed_hiring_package' ? 20 : 10;
                    InterviewLimit::updateOrCreate(
                        ['job_engagement_id' => $engagement->id],
                        [
                            'company_id' => $job->company_id,
                            'job_posting_id' => $job->id,
                            'max_interviews' => max(1, (int) ($input['max_interviews'] ?? $config?->default_max_interviews ?? $defaultMax)),
                            'cancelled_count_rule' => $input['cancelled_count_rule'] ?? $config?->cancelled_count_rule ?? 'refund_slot',
                            'rescheduled_count_rule' => $input['rescheduled_count_rule'] ?? $config?->rescheduled_count_rule ?? 'count_once',
                            'is_active' => true,
                        ]
                    );
                }

                if ($modelKey === 'referral_campaign') {
                    $budgetTotal = (float) ($input['campaign_budget'] ?? $agreedFixed);
                    $rewardPerHire = (float) ($input['reward_per_hire'] ?? 5000);
                    CampaignBudget::firstOrCreate(
                        ['job_engagement_id' => $engagement->id],
                        [
                            'company_id' => $job->company_id,
                            'job_posting_id' => $job->id,
                            'total_budget' => $budgetTotal,
                            'allocated_reward_amount' => 0,
                            'spent_amount' => 0,
                            'reserved_amount' => 0,
                            'remaining_balance' => $budgetTotal,
                            'reward_per_hire' => $rewardPerHire,
                            'currency' => $job->currency ?: 'INR',
                            'status' => 'pending_funding',
                        ]
                    );
                }

                if ($engagement->milestones()->count() === 0) {
                    $this->seedInitialMilestones($engagement, $order, $modelKey);
                }
            }

            return $engagement->fresh(['interviewLimit', 'campaignBudget', 'serviceOrders', 'milestones']);
        });
    }

    public function recordPayment(
        JobEngagement $engagement,
        float $amount,
        string $paymentType = 'advance',
        string $gateway = 'manual',
        ?string $gatewayTxnId = null,
        ?int $milestoneId = null
    ): RecruitmentPayment {
        if ($amount <= 0) {
            throw new InvalidArgumentException('Payment amount must be greater than zero.');
        }

        return DB::transaction(function () use ($engagement, $amount, $paymentType, $gateway, $gatewayTxnId, $milestoneId) {
            /** @var JobEngagement $locked */
            $locked = JobEngagement::whereKey($engagement->id)->lockForUpdate()->firstOrFail();
            $order = $locked->serviceOrders()->latest('id')->first();

            $payment = RecruitmentPayment::create([
                'company_id' => $locked->company_id,
                'job_engagement_id' => $locked->id,
                'recruitment_service_order_id' => $order?->id,
                'service_milestone_id' => $milestoneId,
                'payment_reference' => 'RCP-' . now()->format('YmdHis') . '-' . strtoupper(Str::random(5)),
                'payment_type' => $paymentType,
                'amount' => $amount,
                'currency' => $order?->currency ?? 'INR',
                'gateway' => $gateway,
                'gateway_txn_id' => $gatewayTxnId,
                'status' => 'paid',
                'paid_at' => now(),
            ]);

            if ($milestoneId) {
                ServiceMilestone::where('id', $milestoneId)
                    ->where('job_engagement_id', $locked->id)
                    ->update(['status' => 'paid']);
            }

            $totalPaid = (float) $locked->payments()->where('status', 'paid')->sum('amount');
            $payStatus = ($order && $order->agreed_fixed_amount > 0 && $totalPaid < (float) $order->agreed_fixed_amount)
                ? 'partial_paid'
                : 'paid';

            $locked->update([
                'payment_status' => $payStatus,
                'status' => $locked->status === 'awaiting_payment' ? 'active' : $locked->status,
            ]);

            if ($order) {
                $order->update([
                    'payment_status' => $payStatus,
                    'advance_paid_at' => $order->advance_paid_at ?? now(),
                ]);
            }

            if ($locked->engagement_model === 'referral_campaign') {
                $budget = CampaignBudget::where('job_engagement_id', $locked->id)->lockForUpdate()->first();
                if ($budget) {
                    $newTotal = $budget->status === 'pending_funding' ? max((float) $budget->total_budget, $totalPaid) : ((float) $budget->total_budget + $amount);
                    $remaining = max(0.0, round($newTotal - (float) $budget->spent_amount - (float) $budget->reserved_amount, 2));
                    $budget->update([
                        'total_budget' => $newTotal,
                        'remaining_balance' => $remaining,
                        'status' => 'funded',
                    ]);
                }
            }

            return $payment;
        });
    }

    public function reserveInterviewSlot(?JobPosting $job): void
    {
        if (!$job) {
            return;
        }

        DB::transaction(function () use ($job) {
            $limit = InterviewLimit::where('job_posting_id', $job->id)
                ->where('is_active', true)
                ->lockForUpdate()
                ->first();

            if (!$limit) {
                return;
            }

            if ($limit->interviews_used >= $limit->max_interviews) {
                throw new QuotaExceededException(
                    "Interview package limit ({$limit->max_interviews}) reached for job \"{$job->title}\".",
                    'INTERVIEW_LIMIT_REACHED',
                    422
                );
            }

            $limit->increment('interviews_used');
        });
    }

    public function handleInterviewCancelled(Interview $interview): void
    {
        DB::transaction(function () use ($interview) {
            $jobId = $interview->jobApplication?->job_posting_id;
            if (!$jobId) {
                return;
            }

            $limit = InterviewLimit::where('job_posting_id', $jobId)
                ->where('is_active', true)
                ->lockForUpdate()
                ->first();

            if ($limit && $limit->cancelled_count_rule === 'refund_slot' && $limit->interviews_used > 0) {
                $limit->decrement('interviews_used');
            }
        });
    }

    public function handleInterviewRescheduled(Interview $interview): void
    {
        DB::transaction(function () use ($interview) {
            $jobId = $interview->jobApplication?->job_posting_id;
            if (!$jobId) {
                return;
            }

            $limit = InterviewLimit::where('job_posting_id', $jobId)
                ->where('is_active', true)
                ->lockForUpdate()
                ->first();

            if ($limit && $limit->rescheduled_count_rule === 'count_each') {
                if ($limit->interviews_used >= $limit->max_interviews) {
                    throw new QuotaExceededException(
                        "Cannot reschedule interview because package limit ({$limit->max_interviews}) is exhausted.",
                        'INTERVIEW_LIMIT_REACHED',
                        422
                    );
                }

                $limit->increment('interviews_used');
            }
        });
    }

    public function attachCandidateToJob(Company $company, JobPosting $job, CompanyEmployee $membership, Model $actor): JobApplication
    {
        if ((int) $job->company_id !== (int) $company->id || (int) $membership->company_id !== (int) $company->id) {
            throw new InvalidArgumentException('Job and candidate must belong to the active company.');
        }

        return DB::transaction(function () use ($company, $job, $membership, $actor) {
            $existing = JobApplication::where('job_posting_id', $job->id)
                ->where('employee_id', $membership->employee_id)
                ->first();
            if ($existing) {
                return $existing;
            }

            $pipeline = app(AtsWorkflowService::class)->ensureDefaultPipelineForCompany($company->id);
            $stage = $pipeline->stages->firstWhere('slug', 'shortlisted') ?? $pipeline->stages->first();

            $app = JobApplication::create([
                'company_id' => $company->id,
                'job_posting_id' => $job->id,
                'employee_id' => $membership->employee_id,
                'employee_profile_id' => $membership->employee_profile_id,
                'current_stage_id' => $stage?->id,
                'status' => $stage?->slug ?? 'shortlisted',
                'cover_note' => 'Attached via Company-Assisted recruitment search',
                'applied_at' => now(),
            ]);

            ApplicationStageHistory::create([
                'job_application_id' => $app->id,
                'to_stage_id' => $stage?->id,
                'to_status' => $app->status,
                'changed_by_type' => $actor->getMorphClass(),
                'changed_by_id' => $actor->getKey(),
                'remarks' => 'Candidate attached by company recruiter',
                'changed_at' => now(),
            ]);

            $job->increment('applications_count');

            if ($engagement = JobEngagement::where('job_posting_id', $job->id)->first()) {
                $engagement->update(['hiring_status' => 'sourcing']);
                ServiceMilestone::create([
                    'company_id' => $company->id,
                    'job_engagement_id' => $engagement->id,
                    'milestone_key' => 'candidate_attached',
                    'title' => "Candidate #{$membership->employee_id} shortlisted & attached",
                    'status' => 'achieved',
                    'actor_type' => $actor->getMorphClass(),
                    'actor_id' => $actor->getKey(),
                    'achieved_at' => now(),
                ]);
            }

            return $app;
        });
    }

    public function onCandidateJoined(JobApplication $application, string $actorType, int $actorId): void
    {
        $engagement = JobEngagement::where('job_posting_id', $application->job_posting_id)->first();
        if (!$engagement) {
            return;
        }

        DB::transaction(function () use ($engagement, $application, $actorType, $actorId) {
            /** @var JobEngagement $locked */
            $locked = JobEngagement::whereKey($engagement->id)->lockForUpdate()->firstOrFail();
            $locked->update(['hiring_status' => 'joined']);

            if ($locked->engagement_model === 'success_fee') {
                $ctc = (float) ($locked->annual_ctc_basis ?: ($application->jobPosting?->salary_max ?? 0));
                $pctFee = round(($ctc * (float) $locked->success_fee_percentage) / 100, 2);
                $totalDue = round((float) $locked->success_fee_fixed + $pctFee, 2);

                $milestone = ServiceMilestone::where('job_engagement_id', $locked->id)
                    ->where('milestone_key', 'candidate_joined_success_fee')
                    ->first();

                if ($milestone) {
                    $milestone->update([
                        'status' => 'invoiced',
                        'due_amount' => $totalDue,
                        'achieved_at' => now(),
                        'actor_type' => $actorType,
                        'actor_id' => $actorId,
                        'notes' => "CTC basis: {$ctc}, Fixed: {$locked->success_fee_fixed}, Pct: {$locked->success_fee_percentage}%",
                    ]);
                } else {
                    ServiceMilestone::create([
                        'company_id' => $locked->company_id,
                        'job_engagement_id' => $locked->id,
                        'milestone_key' => 'candidate_joined_success_fee',
                        'title' => 'Candidate Joined — Success Fee Payable',
                        'status' => 'invoiced',
                        'due_amount' => $totalDue,
                        'achieved_at' => now(),
                        'actor_type' => $actorType,
                        'actor_id' => $actorId,
                    ]);
                }
            } else {
                ServiceMilestone::create([
                    'company_id' => $locked->company_id,
                    'job_engagement_id' => $locked->id,
                    'milestone_key' => 'candidate_joined',
                    'title' => "Candidate #{$application->employee_id} joined successfully",
                    'status' => 'achieved',
                    'achieved_at' => now(),
                    'actor_type' => $actorType,
                    'actor_id' => $actorId,
                ]);
            }
        });
    }

    public function cancelEngagement(
        JobEngagement $engagement,
        string $reason,
        float $refundAmount = 0.0,
        ?Model $actor = null
    ): JobEngagement {
        return DB::transaction(function () use ($engagement, $reason, $refundAmount, $actor) {
            /** @var JobEngagement $locked */
            $locked = JobEngagement::whereKey($engagement->id)->lockForUpdate()->firstOrFail();

            $paidTotal = (float) $locked->payments()->where('status', 'paid')->sum('amount');
            $actualRefund = min($paidTotal, max(0.0, $refundAmount));

            if ($actualRefund > 0) {
                RecruitmentPayment::create([
                    'company_id' => $locked->company_id,
                    'job_engagement_id' => $locked->id,
                    'recruitment_service_order_id' => $locked->serviceOrders()->latest('id')->value('id'),
                    'payment_reference' => 'RRF-' . now()->format('YmdHis') . '-' . strtoupper(Str::random(5)),
                    'payment_type' => 'refund',
                    'amount' => $actualRefund,
                    'currency' => 'INR',
                    'gateway' => 'manual',
                    'status' => 'refunded',
                    'paid_at' => now(),
                    'metadata' => ['reason' => $reason],
                ]);
            }

            $locked->update([
                'status' => 'cancelled',
                'hiring_status' => 'closed',
                'payment_status' => $actualRefund > 0 ? 'refunded' : $locked->payment_status,
                'cancelled_at' => now(),
                'cancellation_reason' => $reason,
            ]);

            if ($locked->engagement_model === 'referral_campaign') {
                CampaignBudget::where('job_engagement_id', $locked->id)->update(['status' => 'refunded']);
            }

            ServiceMilestone::create([
                'company_id' => $locked->company_id,
                'job_engagement_id' => $locked->id,
                'milestone_key' => 'engagement_cancelled',
                'title' => 'Recruitment engagement cancelled',
                'status' => 'achieved',
                'due_amount' => $actualRefund,
                'achieved_at' => now(),
                'notes' => $reason,
                'actor_type' => $actor?->getMorphClass(),
                'actor_id' => $actor?->getKey(),
            ]);

            return $locked->fresh(['milestones', 'payments']);
        });
    }

    public function openDispute(JobEngagement $engagement, string $notes, bool $requestReplacement = false, ?Model $actor = null): JobEngagement
    {
        return DB::transaction(function () use ($engagement, $notes, $requestReplacement, $actor) {
            /** @var JobEngagement $locked */
            $locked = JobEngagement::whereKey($engagement->id)->lockForUpdate()->firstOrFail();
            $locked->update([
                'dispute_status' => $requestReplacement ? 'replacement_requested' : 'open',
                'dispute_notes' => $notes,
                'disputed_at' => now(),
                'hiring_status' => $requestReplacement ? 'replacement_required' : $locked->hiring_status,
            ]);

            ServiceMilestone::create([
                'company_id' => $locked->company_id,
                'job_engagement_id' => $locked->id,
                'milestone_key' => $requestReplacement ? 'replacement_guarantee_claim' : 'fee_dispute_opened',
                'title' => $requestReplacement ? 'Replacement guarantee requested' : 'Engagement dispute opened',
                'status' => 'disputed',
                'notes' => $notes,
                'actor_type' => $actor?->getMorphClass(),
                'actor_id' => $actor?->getKey(),
            ]);

            return $locked->fresh(['milestones']);
        });
    }

    public function resolveDispute(JobEngagement $engagement, string $resolutionNotes, ?Model $actor = null): JobEngagement
    {
        return DB::transaction(function () use ($engagement, $resolutionNotes, $actor) {
            /** @var JobEngagement $locked */
            $locked = JobEngagement::whereKey($engagement->id)->lockForUpdate()->firstOrFail();
            $locked->update([
                'dispute_status' => 'resolved',
                'dispute_notes' => $resolutionNotes,
            ]);

            ServiceMilestone::create([
                'company_id' => $locked->company_id,
                'job_engagement_id' => $locked->id,
                'milestone_key' => 'dispute_resolved',
                'title' => 'Engagement dispute resolved',
                'status' => 'achieved',
                'achieved_at' => now(),
                'notes' => $resolutionNotes,
                'actor_type' => $actor?->getMorphClass(),
                'actor_id' => $actor?->getKey(),
            ]);

            return $locked->fresh(['milestones']);
        });
    }

    private function seedInitialMilestones(JobEngagement $engagement, RecruitmentServiceOrder $order, string $modelKey): void
    {
        $rows = match ($modelKey) {
            'fixed_interview_package' => [
                ['milestone_key' => 'package_ordered', 'title' => 'Fixed Interview Package Ordered', 'status' => 'pending'],
                ['milestone_key' => 'interviews_conducted', 'title' => 'Configured Interviews Completed', 'status' => 'pending'],
            ],
            'fixed_hiring_package' => [
                ['milestone_key' => 'sourcing_started', 'title' => 'Dedicated Candidate Sourcing', 'status' => 'pending'],
                ['milestone_key' => 'candidate_joining', 'title' => 'Candidate Joining Confirmed', 'status' => 'pending'],
            ],
            'success_fee' => [
                ['milestone_key' => 'requirement_accepted', 'title' => 'Success-Fee Requirement Accepted', 'status' => 'achieved', 'achieved_at' => now()],
                ['milestone_key' => 'candidate_joined_success_fee', 'title' => 'Candidate Joining & Success Fee Settlement', 'status' => 'pending'],
            ],
            'referral_campaign' => [
                ['milestone_key' => 'campaign_created', 'title' => 'Referral Campaign Funded & Launched', 'status' => 'pending'],
            ],
            default => [
                ['milestone_key' => 'company_assistance_started', 'title' => 'Company-Assisted Recruitment Started', 'status' => 'achieved', 'achieved_at' => now()],
            ],
        };

        foreach ($rows as $row) {
            ServiceMilestone::create(array_merge($row, [
                'company_id' => $engagement->company_id,
                'job_engagement_id' => $engagement->id,
                'recruitment_service_order_id' => $order->id,
                'due_amount' => 0,
            ]));
        }
    }
}

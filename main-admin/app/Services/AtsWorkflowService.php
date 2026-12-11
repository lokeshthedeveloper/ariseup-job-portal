<?php

namespace App\Services;

use App\Models\ApplicationStageHistory;
use App\Models\Company;
use App\Models\Employer;
use App\Models\HiringPipeline;
use App\Models\HiringPipelineStage;
use App\Models\Interview;
use App\Models\JobApplication;
use App\Models\OfferLetter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class AtsWorkflowService
{
    public const DEFAULT_STAGES = [
        ['slug' => 'applied', 'name' => 'Applied', 'color' => '#6366f1', 'sort_order' => 1, 'is_terminal' => false],
        ['slug' => 'under_review', 'name' => 'Under Review', 'color' => '#3b82f6', 'sort_order' => 2, 'is_terminal' => false],
        ['slug' => 'shortlisted', 'name' => 'Shortlisted', 'color' => '#0ea5e9', 'sort_order' => 3, 'is_terminal' => false],
        ['slug' => 'interview_scheduled', 'name' => 'Interview Scheduled', 'color' => '#8b5cf6', 'sort_order' => 4, 'is_terminal' => false],
        ['slug' => 'interview_completed', 'name' => 'Interview Completed', 'color' => '#a855f7', 'sort_order' => 5, 'is_terminal' => false],
        ['slug' => 'hold', 'name' => 'On Hold', 'color' => '#f59e0b', 'sort_order' => 6, 'is_terminal' => false],
        ['slug' => 'selected', 'name' => 'Selected', 'color' => '#10b981', 'sort_order' => 7, 'is_terminal' => false],
        ['slug' => 'offer_sent', 'name' => 'Offer Sent', 'color' => '#14b8a6', 'sort_order' => 8, 'is_terminal' => false],
        ['slug' => 'offer_accepted', 'name' => 'Offer Accepted', 'color' => '#059669', 'sort_order' => 9, 'is_terminal' => false],
        ['slug' => 'joined', 'name' => 'Joined', 'color' => '#15803d', 'sort_order' => 10, 'is_terminal' => true],
        ['slug' => 'rejected', 'name' => 'Rejected', 'color' => '#ef4444', 'sort_order' => 11, 'is_terminal' => true],
    ];

    public function __construct(private readonly DocumentExportService $exportService)
    {
    }

    public function ensureDefaultPipelineForCompany(int $companyId): HiringPipeline
    {
        $existing = HiringPipeline::where('company_id', $companyId)
            ->whereNull('employer_id')
            ->where('is_default', true)
            ->with('stages')
            ->first();

        if ($existing) {
            return $existing;
        }

        return DB::transaction(function () use ($companyId) {
            $pipeline = HiringPipeline::create([
                'company_id' => $companyId,
                'employer_id' => null,
                'name' => 'Standard Hiring Pipeline',
                'is_default' => true,
            ]);

            foreach (self::DEFAULT_STAGES as $stage) {
                $pipeline->stages()->create($stage);
            }

            return $pipeline->load('stages');
        });
    }

    public function scopedApplicationsQuery(Company $company, ?Employer $employer = null): Builder
    {
        $query = JobApplication::query()->where('company_id', $company->id);

        if ($employer !== null) {
            $rootEmployerId = $employer->rootEmployerId();
            $query->whereHas('jobPosting', fn ($jq) => $jq->where('employer_id', $rootEmployerId));
        }

        return $query;
    }

    public function moveStage(
        JobApplication $application,
        HiringPipelineStage $toStage,
        string $actorType,
        int $actorId,
        ?string $remarks = null
    ): JobApplication {
        return DB::transaction(function () use ($application, $toStage, $actorType, $actorId, $remarks) {
            $fromStageId = $application->current_stage_id;
            $fromStatus = $application->status;

            ApplicationStageHistory::create([
                'job_application_id' => $application->id,
                'from_stage_id' => $fromStageId,
                'to_stage_id' => $toStage->id,
                'from_status' => $fromStatus,
                'to_status' => $toStage->slug,
                'changed_by_type' => $actorType,
                'changed_by_id' => $actorId,
                'remarks' => $remarks,
                'changed_at' => now(),
            ]);

            $application->update([
                'current_stage_id' => $toStage->id,
                'status' => $toStage->slug,
            ]);

            if ($toStage->slug === 'joined') {
                app(JobEngagementService::class)->onCandidateJoined($application, $actorType, $actorId);
            }

            app(ReferralService::class)->syncJourneyOnAtsStage($application, $toStage->slug);

            return $application->fresh(['currentStage', 'stageHistories']);
        });
    }

    public function moveStageBySlug(
        JobApplication $application,
        string $stageSlug,
        string $actorType,
        int $actorId,
        ?string $remarks = null
    ): JobApplication {
        $pipeline = $this->ensureDefaultPipelineForCompany($application->company_id);
        $stage = $pipeline->stages->firstWhere('slug', $stageSlug);
        if (!$stage) {
            return $application;
        }

        return $this->moveStage($application, $stage, $actorType, $actorId, $remarks);
    }

    public function scheduleInterview(
        JobApplication $application,
        array $data,
        string $actorType,
        int $actorId
    ): Interview {
        return DB::transaction(function () use ($application, $data, $actorType, $actorId) {
            app(JobEngagementService::class)->reserveInterviewSlot($application->jobPosting);

            $interview = Interview::create([
                'company_id' => $application->company_id,
                'job_application_id' => $application->id,
                'employer_id' => $application->jobPosting?->employer_id,
                'employee_id' => $application->employee_id,
                'interview_type' => $data['interview_type'],
                'scheduled_at' => $data['scheduled_at'],
                'duration_minutes' => (int) ($data['duration_minutes'] ?? 45),
                'meeting_url' => $data['meeting_url'] ?? null,
                'location_address' => $data['location_address'] ?? null,
                'status' => 'scheduled',
                'calendar_ics_uid' => Str::uuid()->toString() . '@portal.local',
            ]);

            $this->moveStageBySlug($application, 'interview_scheduled', $actorType, $actorId, 'Interview scheduled (' . $interview->interview_type . ')');

            return $interview->fresh(['jobApplication.jobPosting', 'employee']);
        });
    }

    public function cancelInterview(
        Interview $interview,
        string $actorType,
        int $actorId,
        ?string $reason = null
    ): Interview {
        return DB::transaction(function () use ($interview, $reason) {
            $locked = Interview::whereKey($interview->id)->with('jobApplication')->lockForUpdate()->firstOrFail();
            if ($locked->status === 'cancelled') {
                return $locked;
            }

            $locked->update([
                'status' => 'cancelled',
                'feedback_notes' => $reason ?: $locked->feedback_notes,
            ]);

            app(JobEngagementService::class)->handleInterviewCancelled($locked);

            return $locked->fresh();
        });
    }

    public function rescheduleInterview(
        Interview $interview,
        array $data,
        string $actorType,
        int $actorId
    ): Interview {
        return DB::transaction(function () use ($interview, $data) {
            $locked = Interview::whereKey($interview->id)->with('jobApplication')->lockForUpdate()->firstOrFail();
            app(JobEngagementService::class)->handleInterviewRescheduled($locked);

            $locked->update([
                'scheduled_at' => $data['scheduled_at'],
                'duration_minutes' => (int) ($data['duration_minutes'] ?? $locked->duration_minutes),
                'meeting_url' => $data['meeting_url'] ?? $locked->meeting_url,
                'location_address' => $data['location_address'] ?? $locked->location_address,
                'status' => 'rescheduled',
            ]);

            return $locked->fresh();
        });
    }

    public function createAndSendOffer(
        JobApplication $application,
        array $data,
        string $actorType,
        int $actorId,
        bool $sendNow = true
    ): OfferLetter {
        $application->loadMissing(['jobPosting', 'employee']);

        $offer = OfferLetter::create([
            'company_id' => $application->company_id,
            'job_application_id' => $application->id,
            'offered_ctc' => $data['offered_ctc'] ?? null,
            'currency' => strtoupper((string) ($data['currency'] ?? 'INR')),
            'joining_date' => $data['joining_date'] ?? null,
            'expiry_date' => $data['expiry_date'] ?? null,
            'letter_content' => $data['letter_content'],
            'status' => $sendNow ? 'sent' : 'draft',
        ]);

        $pdfBytes = $this->exportService->buildOfferPdf($offer, $application);
        $pdfPath = "offers/{$application->company_id}/offer-{$offer->id}.pdf";
        Storage::disk('public')->put($pdfPath, $pdfBytes);
        $offer->update(['pdf_path' => $pdfPath]);

        if ($sendNow) {
            $this->moveStageBySlug($application, 'offer_sent', $actorType, $actorId, 'Offer letter issued');
        }

        return $offer->fresh();
    }

    public function buildIcsContent(Interview $interview): string
    {
        $interview->loadMissing(['jobApplication.jobPosting', 'employee']);
        $start = $interview->scheduled_at->utc()->format('Ymd\THis\Z');
        $end = $interview->scheduled_at->copy()->addMinutes($interview->duration_minutes ?: 45)->utc()->format('Ymd\THis\Z');
        $stamp = now()->utc()->format('Ymd\THis\Z');
        $summary = 'Interview: ' . ($interview->jobApplication?->jobPosting?->title ?: 'Job Role');
        $location = $interview->meeting_url ?: $interview->location_address ?: 'Phone / Remote';

        return implode("\r\n", [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//JobPortalERP//InterviewScheduler//EN',
            'BEGIN:VEVENT',
            'UID:' . $interview->calendar_ics_uid,
            'DTSTAMP:' . $stamp,
            'DTSTART:' . $start,
            'DTEND:' . $end,
            'SUMMARY:' . $this->escapeIcsText($summary),
            'LOCATION:' . $this->escapeIcsText($location),
            'STATUS:CONFIRMED',
            'END:VEVENT',
            'END:VCALENDAR',
            '',
        ]);
    }

    private function escapeIcsText(string $text): string
    {
        return str_replace([',', ';', "\n", "\r"], ['\,', '\;', '\n', ''], $text);
    }
}

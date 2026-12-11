<?php

namespace App\Http\Controllers\Api\Employer;

use App\Exceptions\QuotaExceededException;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Employer;
use App\Models\JobEngagement;
use App\Models\JobPosting;
use App\Services\JobEngagementService;
use App\Support\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class JobEngagementController extends Controller
{
    public function __construct(
        private readonly TenantContext $tenantContext,
        private readonly JobEngagementService $engagementService,
    ) {
    }

    public function show(Request $request, int $jobId): JsonResponse
    {
        /** @var Employer $employer */
        $employer = $request->user();
        $companyId = $this->tenantContext->id() ?? $employer->company_id;

        $job = JobPosting::where('company_id', $companyId)
            ->where('employer_id', $employer->rootEmployerId())
            ->findOrFail($jobId);

        $engagement = JobEngagement::where('job_posting_id', $job->id)
            ->with(['interviewLimit', 'campaignBudget', 'serviceOrders', 'milestones', 'payments'])
            ->first();

        return response()->json([
            'success' => true,
            'data' => $engagement,
        ]);
    }

    public function pay(Request $request, int $jobId): JsonResponse
    {
        /** @var Employer $employer */
        $employer = $request->user();
        $companyId = $this->tenantContext->id() ?? $employer->company_id;

        $job = JobPosting::where('company_id', $companyId)
            ->where('employer_id', $employer->rootEmployerId())
            ->findOrFail($jobId);

        $engagement = JobEngagement::where('job_posting_id', $job->id)->firstOrFail();

        $validated = $request->validate([
            'amount' => 'required|numeric|min:0.01',
            'payment_type' => 'nullable|in:advance,interview_package,hiring_package,success_fee,campaign_advance',
            'gateway' => 'nullable|in:manual,stripe,razorpay',
            'gateway_txn_id' => 'nullable|string|max:140',
            'service_milestone_id' => 'nullable|integer',
        ]);

        $payment = $this->engagementService->recordPayment(
            $engagement,
            (float) $validated['amount'],
            $validated['payment_type'] ?? 'advance',
            $validated['gateway'] ?? 'manual',
            $validated['gateway_txn_id'] ?? null,
            $validated['service_milestone_id'] ?? null
        );

        ActivityLog::record('employer.engagement.paid', $employer, $payment, $companyId, ['job_id' => $job->id], $request);

        return response()->json([
            'success' => true,
            'message' => 'Engagement payment recorded.',
            'data' => [
                'payment' => $payment,
                'engagement' => $engagement->fresh(['interviewLimit', 'campaignBudget', 'milestones', 'payments']),
            ],
        ], 201);
    }

    public function cancel(Request $request, int $jobId): JsonResponse
    {
        /** @var Employer $employer */
        $employer = $request->user();
        $companyId = $this->tenantContext->id() ?? $employer->company_id;

        $job = JobPosting::where('company_id', $companyId)
            ->where('employer_id', $employer->rootEmployerId())
            ->findOrFail($jobId);

        $engagement = JobEngagement::where('job_posting_id', $job->id)->firstOrFail();

        $validated = $request->validate([
            'reason' => 'required|string|max:1000',
            'refund_amount' => 'nullable|numeric|min:0',
        ]);

        $updated = $this->engagementService->cancelEngagement(
            $engagement,
            $validated['reason'],
            (float) ($validated['refund_amount'] ?? 0),
            $employer
        );

        return response()->json([
            'success' => true,
            'message' => 'Recruitment engagement cancelled.',
            'data' => $updated,
        ]);
    }

    public function dispute(Request $request, int $jobId): JsonResponse
    {
        /** @var Employer $employer */
        $employer = $request->user();
        $companyId = $this->tenantContext->id() ?? $employer->company_id;

        $job = JobPosting::where('company_id', $companyId)
            ->where('employer_id', $employer->rootEmployerId())
            ->findOrFail($jobId);

        $engagement = JobEngagement::where('job_posting_id', $job->id)->firstOrFail();

        $validated = $request->validate([
            'notes' => 'required|string|max:2000',
            'request_replacement' => 'nullable|boolean',
        ]);

        $updated = $this->engagementService->openDispute(
            $engagement,
            $validated['notes'],
            (bool) ($validated['request_replacement'] ?? false),
            $employer
        );

        return response()->json([
            'success' => true,
            'message' => 'Dispute / replacement claim submitted.',
            'data' => $updated,
        ]);
    }
}

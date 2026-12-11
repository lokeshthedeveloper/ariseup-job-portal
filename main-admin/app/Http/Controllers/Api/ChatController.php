<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ChatConversation;
use App\Models\ChatMessage;
use App\Models\CompanyEmployee;
use App\Models\Employee;
use App\Models\Employer;
use App\Models\JobApplication;
use App\Services\FeatureAuthorizationService;
use App\Support\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ChatController extends Controller
{
    public function __construct(
        private readonly TenantContext $tenantContext,
        private readonly FeatureAuthorizationService $authService,
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        $company = $this->tenantContext->company();
        $actor = $request->user();

        if (!$this->authService->isFeatureEnabledForCompany($company->id, 'communications')) {
            return response()->json(['success' => false, 'message' => 'Chat is disabled on this portal.'], 403);
        }

        $query = ChatConversation::query()
            ->where('company_id', $company->id)
            ->with([
                'employer:id,fullname,company_name,logo',
                'employee:id,fullname,email',
                'jobPosting:id,title,slug',
            ])
            ->orderByDesc('last_message_at')
            ->orderByDesc('id');

        if ($actor instanceof Employer) {
            $query->where('employer_id', $actor->rootEmployerId());
        } else {
            /** @var Employee $actor */
            $query->where('employee_id', $actor->id);
        }

        return response()->json([
            'success' => true,
            'data' => $query->get(),
        ]);
    }

    public function open(Request $request): JsonResponse
    {
        $company = $this->tenantContext->company();
        $actor = $request->user();

        if (!$this->authService->actorCan($actor, 'communications.one_to_one_chat', $company->id)) {
            return response()->json(['success' => false, 'message' => '1-to-1 chat is not permitted for your account.'], 403);
        }

        $validated = $request->validate([
            'application_id' => 'nullable|integer|exists:job_applications,id',
            'employee_id' => 'nullable|integer|exists:employees,id',
            'employer_id' => 'nullable|integer|exists:employers,id',
            'job_posting_id' => 'nullable|integer|exists:job_postings,id',
            'subject' => 'nullable|string|max:255',
        ]);

        if (!empty($validated['application_id'])) {
            $app = JobApplication::where('company_id', $company->id)
                ->with('jobPosting:id,employer_id,title')
                ->findOrFail($validated['application_id']);

            if ($actor instanceof Employer && (int) $app->jobPosting?->employer_id !== $actor->rootEmployerId()) {
                return response()->json(['success' => false, 'message' => 'Unauthorized.'], 403);
            }
            if ($actor instanceof Employee && (int) $app->employee_id !== (int) $actor->id) {
                return response()->json(['success' => false, 'message' => 'Unauthorized.'], 403);
            }

            $employerId = $app->jobPosting?->employer_id;
            $employeeId = $app->employee_id;
            $profileId = $app->employee_profile_id;
            $jobId = $app->job_posting_id;
            $subject = $validated['subject'] ?? ('Regarding: ' . ($app->jobPosting?->title ?? 'Application'));
        } elseif ($actor instanceof Employer) {
            $employeeId = (int) ($validated['employee_id'] ?? 0);
            abort_if(!$employeeId, 422, 'Candidate ID or Application ID required.');
            CompanyEmployee::where('company_id', $company->id)
                ->where('employee_id', $employeeId)
                ->firstOrFail();
            $employerId = $actor->rootEmployerId();
            $profileId = null;
            $jobId = $validated['job_posting_id'] ?? null;
            $subject = $validated['subject'] ?? 'Recruitment Inquiry';
        } else {
            /** @var Employee $actor */
            $employerId = (int) ($validated['employer_id'] ?? 0);
            abort_if(!$employerId, 422, 'Employer ID or Application ID required.');
            Employer::where('company_id', $company->id)->findOrFail($employerId);
            $employeeId = $actor->id;
            $profileId = $actor->currentAccessToken()?->employee_profile_id;
            $jobId = $validated['job_posting_id'] ?? null;
            $subject = $validated['subject'] ?? 'Candidate Inquiry';
        }

        $conversation = ChatConversation::firstOrCreate(
            [
                'company_id' => $company->id,
                'employer_id' => $employerId,
                'employee_id' => $employeeId,
                'job_posting_id' => $jobId,
            ],
            [
                'employee_profile_id' => $profileId,
                'subject' => $subject,
                'last_message_at' => now(),
            ]
        );

        return response()->json([
            'success' => true,
            'data' => $conversation->load(['employer:id,fullname,company_name', 'employee:id,fullname,email', 'jobPosting:id,title']),
        ]);
    }

    public function messages(Request $request, int $conversationId): JsonResponse
    {
        $company = $this->tenantContext->company();
        $actor = $request->user();
        $conversation = $this->findAuthorizedConversation($company->id, $actor, $conversationId);

        $senderType = $actor instanceof Employer ? 'Employer' : 'Employee';
        $conversation->messages()
            ->where('sender_type', '!=', $senderType)
            ->where('is_read', false)
            ->update(['is_read' => true, 'read_at' => now()]);

        return response()->json([
            'success' => true,
            'data' => [
                'conversation' => $conversation->load(['employer:id,fullname,company_name', 'employee:id,fullname', 'jobPosting:id,title']),
                'messages' => $conversation->messages()->get(),
            ],
        ]);
    }

    public function sendMessage(Request $request, int $conversationId): JsonResponse
    {
        $company = $this->tenantContext->company();
        $actor = $request->user();

        if (!$this->authService->actorCan($actor, 'communications.one_to_one_chat', $company->id)) {
            return response()->json(['success' => false, 'message' => 'Permission denied.'], 403);
        }

        $conversation = $this->findAuthorizedConversation($company->id, $actor, $conversationId);
        $validated = $request->validate(['body' => 'required|string|max:4000']);

        $senderType = $actor instanceof Employer ? 'Employer' : 'Employee';
        $msg = ChatMessage::create([
            'chat_conversation_id' => $conversation->id,
            'sender_type' => $senderType,
            'sender_id' => $actor->id,
            'sender_name' => $actor instanceof Employer ? ($actor->company_name ?: $actor->fullname) : $actor->fullname,
            'body' => $validated['body'],
            'is_read' => false,
        ]);

        $conversation->update(['last_message_at' => now()]);

        return response()->json([
            'success' => true,
            'data' => $msg,
        ], 201);
    }

    private function findAuthorizedConversation(int $companyId, mixed $actor, int $conversationId): ChatConversation
    {
        $query = ChatConversation::where('company_id', $companyId);
        if ($actor instanceof Employer) {
            $query->where('employer_id', $actor->rootEmployerId());
        } else {
            $query->where('employee_id', $actor->id);
        }

        return $query->findOrFail($conversationId);
    }
}

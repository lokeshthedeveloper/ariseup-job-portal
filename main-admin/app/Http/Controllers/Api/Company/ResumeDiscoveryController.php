<?php

namespace App\Http\Controllers\Api\Company;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\Employer;
use App\Models\ResumeAccessRequest;
use App\Services\ResumeSharingService;
use App\Support\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ResumeDiscoveryController extends Controller
{
    public function __construct(
        private readonly TenantContext $tenantContext,
        private readonly ResumeSharingService $sharingService,
    ) {}

    public function discover(Request $request): JsonResponse
    {
        [$company, $actor] = $this->resolveTenantActor($request);

        $result = $this->sharingService->discoverCandidates(
            $company,
            $request->only(['q', 'keyword', 'skills', 'education', 'min_experience', 'max_experience', 'location', 'has_resume']),
            (int) $request->input('per_page', 15)
        );

        return response()->json([
            'success' => true,
            'discovery_enabled' => $result['discovery_enabled'],
            'reason' => $result['reason'] ?? null,
            'data' => $result['paginator'],
        ]);
    }

    public function requestAccess(Request $request, int $id): JsonResponse
    {
        [$company, $actor] = $this->resolveTenantActor($request);

        $validated = $request->validate([
            'resume_id' => 'nullable|integer|exists:resumes,id',
            'job_id' => 'nullable|integer|exists:job_postings,id',
            'request_reason' => 'nullable|string|max:255',
            'recruiter_message' => 'nullable|string|max:1500',
            'request_email' => 'sometimes|boolean',
            'request_mobile' => 'sometimes|boolean',
            'request_download' => 'sometimes|boolean',
            'requested_permissions' => 'nullable|array',
        ]);

        $result = $this->sharingService->requestAccess($company, $actor, $id, $validated, $request);

        return response()->json([
            'success' => (bool) ($result['success'] ?? false),
            'error_code' => $result['error_code'] ?? null,
            'message' => $result['message'] ?? null,
            'data' => $result['data'] ?? null,
        ], (int) ($result['status_code'] ?? 200));
    }

    public function accessRequests(Request $request): JsonResponse
    {
        [$company] = $this->resolveTenantActor($request);

        $requests = ResumeAccessRequest::query()
            ->with(['candidate:id,first_name,last_name,fullname', 'job:id,title', 'permission'])
            ->where('requesting_tenant_id', $company->id)
            ->when($request->filled('status'), fn ($q) => $q->where('status', strtoupper((string) $request->input('status'))))
            ->orderByDesc('id')
            ->paginate(20);

        $requests->getCollection()->transform(function (ResumeAccessRequest $req) {
            if ($req->permission) {
                $this->sharingService->syncExpiryIfNeeded($req->permission);
            }
            $req->refresh();
            $isActive = $req->permission && $req->permission->isCurrentlyActive();
            $canProfile = $isActive && (bool) $req->permission->access_profile;
            $cand = $req->candidate;

            return [
                'id' => $req->id,
                'candidate_id' => $req->candidate_id,
                'candidate_label' => $cand
                    ? ($canProfile ? $cand->fullname : ($cand->first_name ?: 'Candidate').' #'.$cand->id)
                    : 'Candidate',
                'status' => $req->status,
                'request_reason' => $req->request_reason,
                'job' => $req->job ? ['id' => $req->job->id, 'title' => $req->job->title] : null,
                'created_at' => $req->created_at?->toIso8601String(),
                'responded_at' => $req->responded_at?->toIso8601String(),
                'permission' => $req->permission ? [
                    'id' => $req->permission->id,
                    'status' => $req->permission->status,
                    'access_profile' => $canProfile,
                    'access_email' => $isActive && (bool) $req->permission->access_email,
                    'access_mobile' => $isActive && (bool) $req->permission->access_mobile,
                    'access_preview_permission' => $isActive && (bool) $req->permission->access_preview_permission,
                    'access_download_permission' => $isActive && (bool) $req->permission->access_download_permission,
                    'expires_at' => $req->permission->expires_at?->toIso8601String(),
                    'revoked_at' => $req->permission->revoked_at?->toIso8601String(),
                ] : null,
            ];
        });

        return response()->json([
            'success' => true,
            'data' => $requests,
        ]);
    }

    public function viewCandidateProfile(Request $request, int $id): JsonResponse
    {
        [$company, $actor] = $this->resolveTenantActor($request);

        $result = $this->sharingService->viewAuthorizedCandidateProfile($company, $actor, $id, $request);

        if (! $result['authorized']) {
            return response()->json([
                'success' => false,
                'error_code' => $result['error_code'] ?? 'ACCESS_DENIED',
                'message' => $result['message'] ?? 'You do not have permission to view this resume.',
            ], (int) ($result['status_code'] ?? 403));
        }

        return response()->json([
            'success' => true,
            'data' => $result['data'],
        ]);
    }

    public function previewResume(Request $request, int $id): BinaryFileResponse|JsonResponse
    {
        [$company, $actor] = $this->resolveTenantActor($request);

        $result = $this->sharingService->resolveAuthorizedResumeFile($company, $actor, $id, 'preview', $request);
        if (! $result['authorized']) {
            return response()->json([
                'success' => false,
                'error_code' => $result['error_code'] ?? 'ACCESS_DENIED',
                'message' => $result['message'] ?? 'You do not have permission to view this resume.',
            ], (int) ($result['status_code'] ?? 403));
        }

        return response()->file($result['path'], [
            'Content-Type' => $result['mime_type'],
            'Content-Disposition' => 'inline; filename="'.$result['filename'].'"',
            'Cache-Control' => 'private, no-store, max-age=0',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function downloadResume(Request $request, int $id): BinaryFileResponse|JsonResponse
    {
        [$company, $actor] = $this->resolveTenantActor($request);

        $result = $this->sharingService->resolveAuthorizedResumeFile($company, $actor, $id, 'download', $request);
        if (! $result['authorized']) {
            return response()->json([
                'success' => false,
                'error_code' => $result['error_code'] ?? 'ACCESS_DENIED',
                'message' => $result['message'] ?? 'Resume download is not permitted.',
            ], (int) ($result['status_code'] ?? 403));
        }

        return response()->download($result['path'], $result['filename'], [
            'Content-Type' => $result['mime_type'],
            'Cache-Control' => 'private, no-store, max-age=0',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function notifications(Request $request): JsonResponse
    {
        [$company, $actor] = $this->resolveTenantActor($request);
        $target = method_exists($actor, 'notifications') ? $actor : $company;

        return response()->json([
            'success' => true,
            'data' => [
                'unread_count' => $target->unreadNotifications()->count(),
                'items' => $target->notifications()->latest()->limit(30)->get(),
            ],
        ]);
    }

    public function markNotificationRead(Request $request, string $id): JsonResponse
    {
        [$company, $actor] = $this->resolveTenantActor($request);
        $target = method_exists($actor, 'notifications') ? $actor : $company;

        $notification = $target->notifications()->where('id', $id)->firstOrFail();
        $notification->markAsRead();

        return response()->json([
            'success' => true,
            'message' => 'Notification marked as read.',
        ]);
    }

    /**
     * @return array{0: Company, 1: Company|Employer}
     */
    private function resolveTenantActor(Request $request): array
    {
        $user = $request->user();
        $company = $this->tenantContext->company();
        if (! $company && $user instanceof Company) {
            $company = $user;
        }
        if (! $company && $user instanceof Employer) {
            $company = $user->company;
        }
        abort_if(! $company || ! $user, 403, 'Tenant company context required.');

        return [$company, $user];
    }
}

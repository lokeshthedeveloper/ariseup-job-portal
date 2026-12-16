<?php

namespace App\Http\Controllers\Api\Candidate;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\ResumeAccessLog;
use App\Models\ResumeAccessPermission;
use App\Models\ResumeAccessRequest;
use App\Services\ResumeSharingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ResumeSharingController extends Controller
{
    public function __construct(private readonly ResumeSharingService $sharingService) {}

    public function requests(Request $request): JsonResponse
    {
        /** @var Employee $candidate */
        $candidate = $request->user();

        $requests = ResumeAccessRequest::query()
            ->with([
                'requestingTenant:id,name,industry,city,country,logo,subdomain',
                'job:id,title,slug',
                'resume:id,original_filename,file_type',
                'permission',
            ])
            ->where('candidate_id', $candidate->id)
            ->when($request->filled('status'), fn ($q) => $q->where('status', strtoupper((string) $request->input('status'))))
            ->orderByDesc('id')
            ->paginate(20);

        $requests->getCollection()->transform(function (ResumeAccessRequest $req) {
            if ($req->permission) {
                $this->sharingService->syncExpiryIfNeeded($req->permission);
            }
            $req->refresh();

            $recentLogs = ResumeAccessLog::query()
                ->where('candidate_id', $req->candidate_id)
                ->where('permission_id', $req->permission?->id)
                ->orderByDesc('id')
                ->limit(10)
                ->get(['id', 'action', 'accessed_at']);

            return [
                'id' => $req->id,
                'status' => $req->status,
                'request_reason' => $req->request_reason,
                'recruiter_message' => $req->recruiter_message,
                'requested_permissions' => $req->requested_permissions,
                'created_at' => $req->created_at?->toIso8601String(),
                'responded_at' => $req->responded_at?->toIso8601String(),
                'requesting_company' => $req->requestingTenant ? [
                    'id' => $req->requestingTenant->id,
                    'name' => $req->requestingTenant->name,
                    'industry' => $req->requestingTenant->industry,
                    'city' => $req->requestingTenant->city,
                    'country' => $req->requestingTenant->country,
                    'logo_url' => $req->requestingTenant->logo_url,
                ] : null,
                'job' => $req->job ? [
                    'id' => $req->job->id,
                    'title' => $req->job->title,
                ] : null,
                'resume' => $req->resume ? [
                    'id' => $req->resume->id,
                    'original_filename' => $req->resume->original_filename,
                    'file_type' => $req->resume->file_type,
                ] : null,
                'permission' => $req->permission ? [
                    'id' => $req->permission->id,
                    'status' => $req->permission->status,
                    'access_profile' => (bool) $req->permission->access_profile,
                    'access_email' => (bool) $req->permission->access_email,
                    'access_mobile' => (bool) $req->permission->access_mobile,
                    'access_preview_permission' => (bool) $req->permission->access_preview_permission,
                    'access_download_permission' => (bool) $req->permission->access_download_permission,
                    'approved_at' => $req->permission->approved_at?->toIso8601String(),
                    'expires_at' => $req->permission->expires_at?->toIso8601String(),
                    'revoked_at' => $req->permission->revoked_at?->toIso8601String(),
                ] : null,
                'activity_logs' => $recentLogs,
            ];
        });

        return response()->json([
            'success' => true,
            'data' => $requests,
        ]);
    }

    public function permissions(Request $request): JsonResponse
    {
        /** @var Employee $candidate */
        $candidate = $request->user();

        $permissions = ResumeAccessPermission::query()
            ->with(['requestingTenant:id,name,industry,city,logo', 'resume:id,original_filename,file_type'])
            ->where('candidate_id', $candidate->id)
            ->orderByDesc('id')
            ->paginate(20);

        $permissions->getCollection()->each(function (ResumeAccessPermission $perm) {
            $this->sharingService->syncExpiryIfNeeded($perm);
        });

        return response()->json([
            'success' => true,
            'data' => $permissions,
        ]);
    }

    public function approve(Request $request, int $id): JsonResponse
    {
        /** @var Employee $candidate */
        $candidate = $request->user();

        $validated = $request->validate([
            'access_profile' => 'sometimes|boolean',
            'access_email' => 'sometimes|boolean',
            'access_mobile' => 'sometimes|boolean',
            'access_preview_permission' => 'sometimes|boolean',
            'access_download_permission' => 'sometimes|boolean',
            'expires_at' => 'nullable|date|after:now',
        ]);

        $result = $this->sharingService->approveRequest($candidate, $id, $validated, $request);

        return response()->json([
            'success' => (bool) ($result['success'] ?? false),
            'message' => $result['message'] ?? null,
            'data' => $result['data'] ?? null,
        ], (int) ($result['status_code'] ?? 200));
    }

    public function reject(Request $request, int $id): JsonResponse
    {
        /** @var Employee $candidate */
        $candidate = $request->user();

        $result = $this->sharingService->rejectRequest($candidate, $id, $request);

        return response()->json([
            'success' => (bool) ($result['success'] ?? false),
            'message' => $result['message'] ?? null,
            'data' => $result['data'] ?? null,
        ], (int) ($result['status_code'] ?? 200));
    }

    public function revoke(Request $request, int $id): JsonResponse
    {
        /** @var Employee $candidate */
        $candidate = $request->user();

        $result = $this->sharingService->revokePermission($candidate, $id, $request);

        return response()->json([
            'success' => (bool) ($result['success'] ?? false),
            'message' => $result['message'] ?? null,
            'data' => $result['data'] ?? null,
        ], (int) ($result['status_code'] ?? 200));
    }

    public function notifications(Request $request): JsonResponse
    {
        /** @var Employee $candidate */
        $candidate = $request->user();

        return response()->json([
            'success' => true,
            'data' => [
                'unread_count' => $candidate->unreadNotifications()->count(),
                'items' => $candidate->notifications()->latest()->limit(30)->get(),
            ],
        ]);
    }

    public function markNotificationRead(Request $request, string $id): JsonResponse
    {
        /** @var Employee $candidate */
        $candidate = $request->user();

        $notification = $candidate->notifications()->where('id', $id)->firstOrFail();
        $notification->markAsRead();

        return response()->json([
            'success' => true,
            'message' => 'Notification marked as read.',
        ]);
    }
}

<?php

namespace App\Services;

use App\Models\Company;
use App\Models\Employee;
use App\Models\EmployeeEducation;
use App\Models\EmployeeEmployment;
use App\Models\EmployeeProfile;
use App\Models\EmployeeSkill;
use App\Models\Employer;
use App\Models\PlatformSetting;
use App\Models\Resume;
use App\Models\ResumeAccessLog;
use App\Models\ResumeAccessPermission;
use App\Models\ResumeAccessRequest;
use App\Notifications\ResumeAccessNotification;
use App\Support\QueryHelper;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class ResumeSharingService
{
    public function __construct(
        private readonly ResumeDocumentService $documentService,
        private readonly CandidatePrivacyService $privacyService,
    ) {}

    /**
     * Discover eligible candidates across tenants using full-text search on parsed resume raw_text,
     * normalized skills, normalized education, and profile attributes with strict pre-approval masking.
     */
    public function discoverCandidates(Company $requestingCompany, array $filters = [], int $perPage = 15): array
    {
        $globallyEnabled = PlatformSetting::getBool('candidate_cross_tenant_discovery_enabled', true);
        $companyEnabled = $this->isCompanyDiscoveryEnabled($requestingCompany);

        if (! $globallyEnabled || ! $companyEnabled) {
            return [
                'discovery_enabled' => false,
                'reason' => ! $globallyEnabled
                    ? 'Cross-tenant candidate discovery is disabled globally by Super Admin.'
                    : 'Cross-tenant candidate discovery is disabled in company settings.',
                'paginator' => Employee::query()->whereRaw('1 = 0')->paginate($perPage),
            ];
        }

        $like = QueryHelper::likeOperator();
        $driver = DB::getDriverName();
        $companyId = (int) $requestingCompany->id;

        $query = Employee::query()
            ->where('employees.is_active', true)
            ->whereHas('profile', function ($pq) use ($companyId) {
                $pq->where('sharing_consent', true)
                    ->where(function ($modeQ) use ($companyId) {
                        $modeQ->whereIn('privacy_mode', [
                            CandidatePrivacyService::MODE_DISCOVERABLE,
                            'network_discoverable',
                            'network_allowed',
                        ])->orWhere(function ($selQ) use ($companyId) {
                            $selQ->where('privacy_mode', CandidatePrivacyService::MODE_SELECTED_COMPANIES)
                                ->whereJsonContains('selected_discovery_company_ids', $companyId);
                        });
                    });
            });

        $keyword = trim((string) ($filters['q'] ?? $filters['keyword'] ?? ''));
        if ($keyword !== '') {
            $term = "%{$keyword}%";
            $query->where(function ($sub) use ($keyword, $term, $like, $driver) {
                $sub->whereHas('resumes', function ($rq) use ($keyword, $term, $like, $driver) {
                    $rq->where(function ($inner) use ($keyword, $term, $like, $driver) {
                        if ($driver === 'pgsql') {
                            $inner->whereRaw("to_tsvector('english', coalesce(raw_text, '')) @@ plainto_tsquery('english', ?)", [$keyword])
                                ->orWhere('raw_text', $like, $term);
                        } else {
                            $inner->where('raw_text', $like, $term);
                        }
                    });
                })
                    ->orWhereHas('profile', function ($pq) use ($term, $like) {
                        $pq->where('headline', $like, $term)
                            ->orWhere('summary', $like, $term)
                            ->orWhere('search_skills', $like, $term);
                    });
            });
        }

        if (! empty($filters['skills'])) {
            $skillTokens = is_array($filters['skills'])
                ? $filters['skills']
                : array_filter(array_map('trim', explode(',', (string) $filters['skills'])));

            if (! empty($skillTokens)) {
                $query->where(function ($sub) use ($skillTokens, $like) {
                    foreach ($skillTokens as $token) {
                        $term = "%{$token}%";
                        $sub->where(function ($inner) use ($term, $like) {
                            $inner->whereExists(function ($sq) use ($term, $like) {
                                $sq->selectRaw('1')
                                    ->from('employee_skills')
                                    ->whereColumn('employee_skills.employee_id', 'employees.id')
                                    ->where(function ($nameQ) use ($term, $like) {
                                        $nameQ->where('employee_skills.skill_name', $like, $term)
                                            ->orWhere('employee_skills.original_skill_name', $like, $term);
                                    });
                            })->orWhereHas('resumes', fn ($rq) => $rq->where('raw_text', $like, $term));
                        });
                    }
                });
            }
        }

        if (! empty($filters['education'])) {
            $eduTerm = '%'.trim((string) $filters['education']).'%';
            $query->where(function ($sub) use ($eduTerm, $like) {
                $sub->whereExists(function ($eq) use ($eduTerm, $like) {
                    $eq->selectRaw('1')
                        ->from('employee_educations')
                        ->whereColumn('employee_educations.employee_id', 'employees.id')
                        ->where(function ($cQ) use ($eduTerm, $like) {
                            $cQ->where('employee_educations.course_name', $like, $eduTerm)
                                ->orWhere('employee_educations.original_course_name', $like, $eduTerm);
                        });
                })->orWhereHas('resumes', fn ($rq) => $rq->where('raw_text', $like, $eduTerm));
            });
        }

        if (isset($filters['min_experience']) && is_numeric($filters['min_experience'])) {
            $minExp = (int) $filters['min_experience'];
            $query->whereHas('profile', fn ($pq) => $pq->where('total_experience_years', '>=', $minExp));
        }

        if (isset($filters['max_experience']) && is_numeric($filters['max_experience'])) {
            $maxExp = (int) $filters['max_experience'];
            $query->whereHas('profile', fn ($pq) => $pq->where('total_experience_years', '<=', $maxExp));
        }

        if (! empty($filters['location'])) {
            $locTerm = '%'.trim((string) $filters['location']).'%';
            $query->whereHas('profile', function ($pq) use ($locTerm, $like) {
                $pq->whereHas('city', fn ($cq) => $cq->where('name', $like, $locTerm))
                    ->orWhereHas('state', fn ($sq) => $sq->where('name', $like, $locTerm));
            });
        }

        if (! empty($filters['has_resume'])) {
            $query->whereHas('resumes', fn ($rq) => $rq->where('is_uploaded_resume', true));
        }

        $paginator = $query->with([
            'profile' => fn ($p) => $p->with(['city:id,name', 'state:id,name', 'industry:id,name']),
            'resumes' => fn ($rq) => $rq->where('is_uploaded_resume', true)->orderByDesc('id'),
        ])->orderByDesc('id')->paginate(min(50, max(1, $perPage)));

        $candidateIds = $paginator->getCollection()->pluck('id')->all();
        $permissionsByCandidate = ResumeAccessPermission::query()
            ->where('requesting_tenant_id', $companyId)
            ->whereIn('candidate_id', $candidateIds ?: [0])
            ->orderByDesc('id')
            ->get()
            ->groupBy('candidate_id')
            ->map(fn ($items) => $items->first());

        $skillsByCandidate = EmployeeSkill::query()
            ->whereIn('employee_id', $candidateIds ?: [0])
            ->get()
            ->groupBy('employee_id');

        $educationsByCandidate = EmployeeEducation::query()
            ->whereIn('employee_id', $candidateIds ?: [0])
            ->get()
            ->groupBy('employee_id');

        $paginator->getCollection()->transform(function (Employee $candidate) use (
            $permissionsByCandidate,
            $skillsByCandidate,
            $educationsByCandidate
        ) {
            /** @var ResumeAccessPermission|null $permission */
            $permission = $permissionsByCandidate->get($candidate->id);
            $effectiveStatus = $this->syncExpiryIfNeeded($permission);
            $isActive = $permission && $permission->isCurrentlyActive();
            $latestResume = $candidate->resumes->first();

            $skills = ($skillsByCandidate->get($candidate->id) ?? collect())
                ->pluck('skill_name')
                ->filter()
                ->unique()
                ->values()
                ->all();

            if (empty($skills) && $latestResume && is_array($latestResume->parsed_skills)) {
                $skills = array_values(array_slice($latestResume->parsed_skills, 0, 12));
            }

            $educations = ($educationsByCandidate->get($candidate->id) ?? collect())
                ->pluck('course_name')
                ->filter()
                ->unique()
                ->values()
                ->all();

            $profile = $candidate->profile;
            $canProfile = $isActive && (bool) $permission->access_profile;
            $canEmail = $isActive && ((bool) $permission->access_email || (bool) $permission->access_contact_details);
            $canMobile = $isActive && ((bool) $permission->access_mobile || (bool) $permission->access_contact_details);
            $canPreview = $isActive && (bool) $permission->access_preview_permission && $latestResume !== null;
            $canDownload = $isActive && (bool) $permission->access_download_permission && $latestResume !== null;

            return [
                'candidate_id' => $candidate->id,
                'resume_id' => $latestResume?->id,
                'display_name' => $canProfile ? $candidate->fullname : $this->maskCandidateName($candidate),
                'headline' => $profile?->headline ?? 'Experienced Candidate',
                'total_experience_years' => $profile?->total_experience_years,
                'location' => implode(', ', array_filter([$profile?->city?->name, $profile?->state?->name])) ?: null,
                'industry' => $profile?->industry?->name,
                'skills' => $skills,
                'educations' => $educations,
                'has_resume' => $latestResume !== null,
                'resume_file_type' => $latestResume?->file_type,
                'permission_id' => $permission?->id,
                'access_request_id' => $permission?->access_request_id,
                'permission_status' => $effectiveStatus ?? 'NONE',
                'can_request_access' => $latestResume !== null && ! in_array($effectiveStatus, [
                    ResumeAccessPermission::STATUS_PENDING,
                    ResumeAccessPermission::STATUS_APPROVED,
                ], true),
                'permissions' => [
                    'access_profile' => $canProfile,
                    'access_email' => $canEmail,
                    'access_mobile' => $canMobile,
                    'access_preview_permission' => $canPreview,
                    'access_download_permission' => $canDownload,
                ],
                'email' => $canEmail ? $candidate->email : null,
                'mobile_number' => $canMobile ? $candidate->mobile_number : null,
                'expires_at' => $permission?->expires_at?->toIso8601String(),
                'preview_endpoint' => $canPreview && $permission ? "/api/company/resume-access-permissions/{$permission->id}/preview" : null,
                'download_endpoint' => $canDownload && $permission ? "/api/company/resume-access-permissions/{$permission->id}/download" : null,
            ];
        });

        return [
            'discovery_enabled' => true,
            'paginator' => $paginator,
        ];
    }

    /**
     * Request permission to access a discoverable candidate's resume without duplicate active/pending requests.
     */
    public function requestAccess(
        Company $requestingCompany,
        Model $actor,
        int $candidateId,
        array $input = [],
        ?Request $request = null
    ): array {
        if (! PlatformSetting::getBool('candidate_cross_tenant_discovery_enabled', true)
            || ! $this->isCompanyDiscoveryEnabled($requestingCompany)
            || ! (array_key_exists('allow_resume_access_requests', $requestingCompany->getAttributes())
                ? (bool) $requestingCompany->allow_resume_access_requests
                : true)
        ) {
            return [
                'success' => false,
                'status_code' => 403,
                'error_code' => 'RESUME_ACCESS_REQUESTS_DISABLED',
                'message' => 'Cross-tenant resume access requests are currently disabled.',
            ];
        }

        /** @var Employee|null $candidate */
        $candidate = Employee::query()->with('profile')->find($candidateId);
        if (! $candidate || ! $candidate->is_active || ! $candidate->profile) {
            return [
                'success' => false,
                'status_code' => 404,
                'error_code' => 'CANDIDATE_NOT_FOUND',
                'message' => 'Candidate not found.',
            ];
        }

        $profile = $candidate->profile;
        if (! $this->isDiscoverableByCompany($profile, $requestingCompany->id)) {
            return [
                'success' => false,
                'status_code' => 403,
                'error_code' => 'CANDIDATE_NOT_DISCOVERABLE',
                'message' => 'This candidate is private or has not allowed access requests from your company.',
            ];
        }

        $resume = null;
        if (! empty($input['resume_id'])) {
            $resume = Resume::query()->withoutGlobalScope('company_tenant')->where('employee_id', $candidate->id)->where('id', (int) $input['resume_id'])->first();
        } else {
            $resume = Resume::query()->withoutGlobalScope('company_tenant')->where('employee_id', $candidate->id)->where('is_uploaded_resume', true)->orderByDesc('id')->first();
        }

        if (! $resume) {
            return [
                'success' => false,
                'status_code' => 422,
                'error_code' => 'RESUME_NOT_AVAILABLE',
                'message' => 'This candidate does not have an uploaded resume available for request.',
            ];
        }

        $duplicate = ResumeAccessPermission::query()
            ->where('requesting_tenant_id', $requestingCompany->id)
            ->where('candidate_id', $candidate->id)
            ->where('resume_id', $resume->id)
            ->whereIn('status', [ResumeAccessPermission::STATUS_PENDING, ResumeAccessPermission::STATUS_APPROVED])
            ->whereNull('revoked_at')
            ->first();

        if ($duplicate) {
            $this->syncExpiryIfNeeded($duplicate);
            if ($duplicate->status === ResumeAccessPermission::STATUS_PENDING || $duplicate->isCurrentlyActive()) {
                return [
                    'success' => false,
                    'status_code' => 409,
                    'error_code' => 'DUPLICATE_ACCESS_REQUEST',
                    'message' => $duplicate->status === ResumeAccessPermission::STATUS_PENDING
                        ? 'A resume access request is already pending candidate response.'
                        : 'Your company already holds active access permission for this resume.',
                    'data' => ['permission_id' => $duplicate->id, 'status' => $duplicate->status],
                ];
            }
        }

        $requestedPermissions = array_merge([
            'access_profile' => true,
            'access_email' => (bool) ($input['request_email'] ?? false),
            'access_mobile' => (bool) ($input['request_mobile'] ?? false),
            'access_preview_permission' => true,
            'access_download_permission' => (bool) ($input['request_download'] ?? false),
        ], is_array($input['requested_permissions'] ?? null) ? $input['requested_permissions'] : []);

        $result = DB::transaction(function () use (
            $candidate,
            $resume,
            $profile,
            $requestingCompany,
            $actor,
            $input,
            $requestedPermissions,
            $request
        ) {
            $accessRequest = ResumeAccessRequest::query()->create([
                'candidate_id' => $candidate->id,
                'resume_id' => $resume->id,
                'employee_profile_id' => $profile->id,
                'requesting_tenant_id' => $requestingCompany->id,
                'source_tenant_id' => $candidate->company_id,
                'requested_by_user_id' => $actor->getKey(),
                'requested_by_type' => $actor->getMorphClass(),
                'job_id' => ! empty($input['job_id']) ? (int) $input['job_id'] : null,
                'request_reason' => $input['request_reason'] ?? 'Candidate talent discovery inquiry',
                'recruiter_message' => $input['recruiter_message'] ?? null,
                'requested_permissions' => $requestedPermissions,
                'status' => ResumeAccessRequest::STATUS_PENDING,
            ]);

            $permission = ResumeAccessPermission::query()->create([
                'access_request_id' => $accessRequest->id,
                'candidate_id' => $candidate->id,
                'resume_id' => $resume->id,
                'employee_profile_id' => $profile->id,
                'requesting_tenant_id' => $requestingCompany->id,
                'requested_by_user_id' => $actor->getKey(),
                'requested_by_type' => $actor->getMorphClass(),
                'status' => ResumeAccessPermission::STATUS_PENDING,
                'access_profile' => false,
                'access_contact_details' => false,
                'access_email' => false,
                'access_mobile' => false,
                'access_preview_permission' => false,
                'access_download_permission' => false,
                'requested_at' => now(),
            ]);

            ResumeAccessLog::query()->create([
                'candidate_id' => $candidate->id,
                'resume_id' => $resume->id,
                'tenant_id' => $requestingCompany->id,
                'user_id' => $actor->getKey(),
                'actor_type' => $actor->getMorphClass(),
                'permission_id' => $permission->id,
                'action' => 'access_requested',
                'accessed_at' => now(),
                'ip_address' => $request?->ip(),
                'user_agent' => $request?->userAgent(),
                'metadata' => ['job_id' => $accessRequest->job_id, 'requested_permissions' => $requestedPermissions],
            ]);

            return ['request' => $accessRequest, 'permission' => $permission];
        });

        if ($profile->notify_on_access_requests ?? true) {
            $candidate->notify(new ResumeAccessNotification(
                'resume_access_requested',
                'New Resume Access Request',
                "{$requestingCompany->name} requested access to view your resume.",
                [
                    'access_request_id' => $result['request']->id,
                    'permission_id' => $result['permission']->id,
                    'requesting_company' => $requestingCompany->name,
                ]
            ));
        }

        return [
            'success' => true,
            'status_code' => 201,
            'message' => 'Resume access request sent to candidate.',
            'data' => [
                'access_request' => $result['request'],
                'permission' => $result['permission'],
            ],
        ];
    }

    /**
     * Candidate approves an incoming request with explicit granular flags and optional expiry date.
     */
    public function approveRequest(
        Employee $candidate,
        int $requestId,
        array $input = [],
        ?Request $request = null
    ): array {
        /** @var ResumeAccessRequest|null $accessRequest */
        $accessRequest = ResumeAccessRequest::query()
            ->with(['permission', 'requestingTenant'])
            ->where('id', $requestId)
            ->where('candidate_id', $candidate->id)
            ->first();

        if (! $accessRequest || ! $accessRequest->permission) {
            return [
                'success' => false,
                'status_code' => 404,
                'message' => 'Resume access request not found.',
            ];
        }

        $permission = $accessRequest->permission;
        $requested = is_array($accessRequest->requested_permissions) ? $accessRequest->requested_permissions : [];

        $accessProfile = array_key_exists('access_profile', $input)
            ? (bool) $input['access_profile']
            : (bool) ($requested['access_profile'] ?? true);
        $accessEmail = array_key_exists('access_email', $input)
            ? (bool) $input['access_email']
            : (bool) ($requested['access_email'] ?? false);
        $accessMobile = array_key_exists('access_mobile', $input)
            ? (bool) $input['access_mobile']
            : (bool) ($requested['access_mobile'] ?? false);
        $accessPreview = array_key_exists('access_preview_permission', $input)
            ? (bool) $input['access_preview_permission']
            : (bool) ($requested['access_preview_permission'] ?? true);
        $accessDownload = array_key_exists('access_download_permission', $input)
            ? (bool) $input['access_download_permission']
            : false;

        $defaultDays = (int) ($accessRequest->requestingTenant?->resume_access_duration_days
            ?: PlatformSetting::getInt('default_resume_access_days', 30));
        $expiresAt = ! empty($input['expires_at'])
            ? Carbon::parse($input['expires_at'])
            : ($defaultDays > 0 ? now()->addDays($defaultDays) : null);

        DB::transaction(function () use (
            $accessRequest,
            $permission,
            $candidate,
            $accessProfile,
            $accessEmail,
            $accessMobile,
            $accessPreview,
            $accessDownload,
            $expiresAt,
            $request
        ) {
            $accessRequest->forceFill([
                'status' => ResumeAccessRequest::STATUS_APPROVED,
                'responded_at' => now(),
            ])->save();

            $permission->forceFill([
                'status' => ResumeAccessPermission::STATUS_APPROVED,
                'access_profile' => $accessProfile,
                'access_contact_details' => $accessEmail || $accessMobile,
                'access_email' => $accessEmail,
                'access_mobile' => $accessMobile,
                'access_preview_permission' => $accessPreview,
                'access_download_permission' => $accessDownload,
                'approved_at' => now(),
                'expires_at' => $expiresAt,
                'revoked_at' => null,
            ])->save();

            ResumeAccessLog::query()->create([
                'candidate_id' => $candidate->id,
                'resume_id' => $permission->resume_id,
                'tenant_id' => $permission->requesting_tenant_id,
                'user_id' => $candidate->id,
                'actor_type' => $candidate->getMorphClass(),
                'permission_id' => $permission->id,
                'action' => 'access_approved',
                'accessed_at' => now(),
                'ip_address' => $request?->ip(),
                'user_agent' => $request?->userAgent(),
                'metadata' => [
                    'access_profile' => $accessProfile,
                    'access_email' => $accessEmail,
                    'access_mobile' => $accessMobile,
                    'access_preview_permission' => $accessPreview,
                    'access_download_permission' => $accessDownload,
                    'expires_at' => $expiresAt?->toIso8601String(),
                ],
            ]);
        });

        $this->notifyRequester(
            $accessRequest,
            'resume_access_approved',
            'Resume Access Approved',
            "{$candidate->fullname} approved your resume access request."
        );

        return [
            'success' => true,
            'status_code' => 200,
            'message' => 'Resume access request approved.',
            'data' => [
                'access_request' => $accessRequest->fresh(),
                'permission' => $permission->fresh(),
            ],
        ];
    }

    /**
     * Candidate rejects an incoming request.
     */
    public function rejectRequest(Employee $candidate, int $requestId, ?Request $request = null): array
    {
        /** @var ResumeAccessRequest|null $accessRequest */
        $accessRequest = ResumeAccessRequest::query()
            ->with(['permission', 'requestingTenant'])
            ->where('id', $requestId)
            ->where('candidate_id', $candidate->id)
            ->first();

        if (! $accessRequest) {
            return ['success' => false, 'status_code' => 404, 'message' => 'Request not found.'];
        }

        DB::transaction(function () use ($accessRequest, $candidate, $request) {
            $accessRequest->forceFill([
                'status' => ResumeAccessRequest::STATUS_REJECTED,
                'responded_at' => now(),
            ])->save();

            if ($accessRequest->permission) {
                $accessRequest->permission->forceFill([
                    'status' => ResumeAccessPermission::STATUS_REJECTED,
                    'access_profile' => false,
                    'access_contact_details' => false,
                    'access_email' => false,
                    'access_mobile' => false,
                    'access_preview_permission' => false,
                    'access_download_permission' => false,
                ])->save();
            }

            ResumeAccessLog::query()->create([
                'candidate_id' => $candidate->id,
                'resume_id' => $accessRequest->resume_id,
                'tenant_id' => $accessRequest->requesting_tenant_id,
                'user_id' => $candidate->id,
                'actor_type' => $candidate->getMorphClass(),
                'permission_id' => $accessRequest->permission?->id,
                'action' => 'access_rejected',
                'accessed_at' => now(),
                'ip_address' => $request?->ip(),
                'user_agent' => $request?->userAgent(),
            ]);
        });

        $this->notifyRequester(
            $accessRequest,
            'resume_access_rejected',
            'Resume Access Declined',
            'Your resume access request was declined by the candidate.'
        );

        return [
            'success' => true,
            'status_code' => 200,
            'message' => 'Resume access request rejected.',
            'data' => $accessRequest->fresh(['permission']),
        ];
    }

    /**
     * Candidate immediately revokes an approved resume access permission.
     */
    public function revokePermission(Employee $candidate, int $permissionId, ?Request $request = null): array
    {
        /** @var ResumeAccessPermission|null $permission */
        $permission = ResumeAccessPermission::query()
            ->with(['accessRequest', 'requestingTenant'])
            ->where('id', $permissionId)
            ->where('candidate_id', $candidate->id)
            ->first();

        if (! $permission) {
            return ['success' => false, 'status_code' => 404, 'message' => 'Permission record not found.'];
        }

        $updated = $this->privacyService->revokePermissionInstance($permission, $candidate->id, 'access_revoked', $request);

        if ($permission->accessRequest) {
            $this->notifyRequester(
                $permission->accessRequest,
                'resume_access_revoked',
                'Resume Access Revoked',
                "{$candidate->fullname} revoked previously granted resume access."
            );
        }

        return [
            'success' => true,
            'status_code' => 200,
            'message' => 'Resume access permission revoked immediately.',
            'data' => $updated,
        ];
    }

    /**
     * Retrieve full candidate details authorized under an approved permission (zero raw_text leakage).
     */
    public function viewAuthorizedCandidateProfile(
        Company $requestingCompany,
        Model $actor,
        int $permissionId,
        ?Request $request = null
    ): array {
        $resolved = $this->resolveAuthorizedPermission($requestingCompany, $permissionId, 'access_profile', $actor, $request);
        if (! $resolved['authorized']) {
            return $resolved;
        }

        /** @var ResumeAccessPermission $permission */
        $permission = $resolved['permission'];
        /** @var Employee $candidate */
        $candidate = Employee::query()
            ->with(['profile' => fn ($q) => $q->with(['city:id,name', 'state:id,name', 'country:id,name', 'industry:id,name'])])
            ->findOrFail($permission->candidate_id);

        $profile = $candidate->profile;
        $skills = EmployeeSkill::query()->where('employee_id', $candidate->id)->get(['id', 'skill_name', 'original_skill_name', 'experience_years']);
        $educations = EmployeeEducation::query()->where('employee_id', $candidate->id)->get(['id', 'course_name', 'original_course_name', 'institute_name', 'completion_year']);
        $employments = EmployeeEmployment::query()->where('employee_id', $candidate->id)->orderByDesc('start_date')->get();

        ResumeAccessLog::query()->create([
            'candidate_id' => $candidate->id,
            'resume_id' => $permission->resume_id,
            'tenant_id' => $requestingCompany->id,
            'user_id' => $actor->getKey(),
            'actor_type' => $actor->getMorphClass(),
            'permission_id' => $permission->id,
            'action' => 'profile_viewed',
            'accessed_at' => now(),
            'ip_address' => $request?->ip(),
            'user_agent' => $request?->userAgent(),
        ]);

        $canEmail = (bool) $permission->access_email || (bool) $permission->access_contact_details;
        $canMobile = (bool) $permission->access_mobile || (bool) $permission->access_contact_details;

        return [
            'authorized' => true,
            'status_code' => 200,
            'data' => [
                'permission' => [
                    'id' => $permission->id,
                    'status' => $permission->status,
                    'expires_at' => $permission->expires_at?->toIso8601String(),
                    'access_profile' => (bool) $permission->access_profile,
                    'access_email' => $canEmail,
                    'access_mobile' => $canMobile,
                    'access_preview_permission' => (bool) $permission->access_preview_permission,
                    'access_download_permission' => (bool) $permission->access_download_permission,
                ],
                'candidate' => [
                    'id' => $candidate->id,
                    'fullname' => $candidate->fullname,
                    'first_name' => $candidate->first_name,
                    'last_name' => $candidate->last_name,
                    'email' => $canEmail ? $candidate->email : null,
                    'mobile_number' => $canMobile ? $candidate->mobile_number : null,
                    'headline' => $profile?->headline,
                    'summary' => $profile?->summary,
                    'total_experience_years' => $profile?->total_experience_years,
                    'location' => implode(', ', array_filter([$profile?->city?->name, $profile?->state?->name, $profile?->country?->name])),
                    'industry' => $profile?->industry?->name,
                    'skills' => $skills,
                    'educations' => $educations,
                    'employments' => $employments,
                ],
                'preview_endpoint' => $permission->access_preview_permission
                    ? "/api/company/resume-access-permissions/{$permission->id}/preview"
                    : null,
                'download_endpoint' => $permission->access_download_permission
                    ? "/api/company/resume-access-permissions/{$permission->id}/download"
                    : null,
            ],
        ];
    }

    /**
     * Authorize and resolve PDF path + filename for inline preview OR download.
     */
    public function resolveAuthorizedResumeFile(
        Company $requestingCompany,
        Model $actor,
        int $permissionId,
        string $mode = 'preview',
        ?Request $request = null
    ): array {
        $capability = $mode === 'download' ? 'access_download_permission' : 'access_preview_permission';
        $resolved = $this->resolveAuthorizedPermission($requestingCompany, $permissionId, $capability, $actor, $request);
        if (! $resolved['authorized']) {
            return $resolved;
        }

        /** @var ResumeAccessPermission $permission */
        $permission = $resolved['permission'];
        /** @var Resume|null $resume */
        $resume = $permission->resume_id
            ? Resume::query()->withoutGlobalScope('company_tenant')->find($permission->resume_id)
            : Resume::query()->withoutGlobalScope('company_tenant')->where('employee_id', $permission->candidate_id)->where('is_uploaded_resume', true)->orderByDesc('id')->first();

        if (! $resume) {
            return ['authorized' => false, 'status_code' => 404, 'error_code' => 'RESUME_NOT_FOUND', 'message' => 'Resume file not found.'];
        }

        if ($mode === 'preview') {
            $this->documentService->generateDerivatives($resume);
            $resume->refresh();
        }

        $absPath = $this->documentService->resolveAbsoluteFilePath($resume, $mode);
        if (! $absPath || ! is_file($absPath)) {
            return ['authorized' => false, 'status_code' => 404, 'error_code' => 'RESUME_FILE_MISSING', 'message' => 'Resume binary file unavailable.'];
        }

        ResumeAccessLog::query()->create([
            'candidate_id' => $permission->candidate_id,
            'resume_id' => $resume->id,
            'tenant_id' => $requestingCompany->id,
            'user_id' => $actor->getKey(),
            'actor_type' => $actor->getMorphClass(),
            'permission_id' => $permission->id,
            'action' => $mode === 'download' ? 'resume_downloaded' : 'resume_previewed',
            'accessed_at' => now(),
            'ip_address' => $request?->ip(),
            'user_agent' => $request?->userAgent(),
        ]);

        if ($mode === 'preview') {
            $resume->increment('views_count');
        } else {
            $resume->increment('downloads_count');
        }

        $candidate = $permission->candidate;
        if ($candidate && $candidate->profile && ($candidate->profile->notify_on_resume_access ?? true)) {
            $candidate->notify(new ResumeAccessNotification(
                $mode === 'download' ? 'resume_downloaded' : 'resume_viewed',
                $mode === 'download' ? 'Your Resume Was Downloaded' : 'Your Resume Was Previewed',
                "{$requestingCompany->name} ".($mode === 'download' ? 'downloaded' : 'viewed').' your resume.',
                [
                    'permission_id' => $permission->id,
                    'company_name' => $requestingCompany->name,
                    'action' => $mode,
                ]
            ));
        }

        $filename = $mode === 'preview'
            ? (pathinfo($resume->original_filename ?: 'resume.pdf', PATHINFO_FILENAME).'.pdf')
            : ($resume->original_filename ?: 'resume.'.$resume->file_type);

        return [
            'authorized' => true,
            'status_code' => 200,
            'path' => $absPath,
            'filename' => $filename,
            'mime_type' => $mode === 'preview' ? 'application/pdf' : $this->mimeTypeForExt((string) $resume->file_type),
        ];
    }

    /**
     * Evaluate strictly whether a tenant holds active approved access for a specific capability.
     */
    public function resolveAuthorizedPermission(
        Company $requestingCompany,
        int $permissionId,
        string $requiredFlag,
        ?Model $actor = null,
        ?Request $request = null
    ): array {
        /** @var ResumeAccessPermission|null $permission */
        $permission = ResumeAccessPermission::query()
            ->with(['candidate.profile'])
            ->where('id', $permissionId)
            ->where('requesting_tenant_id', $requestingCompany->id)
            ->first();

        if (! $permission) {
            return [
                'authorized' => false,
                'status_code' => 403,
                'error_code' => 'ACCESS_NOT_GRANTED',
                'message' => 'You do not have permission to view this resume.',
            ];
        }

        $currentStatus = $this->syncExpiryIfNeeded($permission);

        if ($currentStatus === ResumeAccessPermission::STATUS_REVOKED || $permission->revoked_at !== null) {
            $this->logDenied($permission, $requestingCompany->id, $actor, 'access_denied_revoked', $request);

            return [
                'authorized' => false,
                'status_code' => 403,
                'error_code' => 'ACCESS_REVOKED',
                'message' => 'Candidate has revoked resume access permission.',
            ];
        }

        if ($currentStatus === ResumeAccessPermission::STATUS_EXPIRED) {
            $this->logDenied($permission, $requestingCompany->id, $actor, 'access_denied_expired', $request);

            return [
                'authorized' => false,
                'status_code' => 403,
                'error_code' => 'ACCESS_EXPIRED',
                'message' => 'Resume access permission has expired.',
            ];
        }

        if ($currentStatus !== ResumeAccessPermission::STATUS_APPROVED) {
            $this->logDenied($permission, $requestingCompany->id, $actor, 'access_denied_not_approved', $request);

            return [
                'authorized' => false,
                'status_code' => 403,
                'error_code' => 'ACCESS_PENDING_OR_REJECTED',
                'message' => 'You do not have permission to view this resume.',
            ];
        }

        if (! $permission->{$requiredFlag}) {
            $this->logDenied($permission, $requestingCompany->id, $actor, 'access_denied_capability_'.$requiredFlag, $request);

            return [
                'authorized' => false,
                'status_code' => 403,
                'error_code' => 'CAPABILITY_NOT_GRANTED',
                'message' => "Candidate did not grant {$requiredFlag}.",
            ];
        }

        return [
            'authorized' => true,
            'permission' => $permission,
        ];
    }

    /**
     * Expire overdue approved permissions and emit non-duplicated expiry reminders.
     *
     * @return array{expired_count: int, expiring_notified_count: int}
     */
    public function processScheduledExpiry(): array
    {
        $expiredCount = 0;
        $expiringNotifiedCount = 0;

        $overdue = ResumeAccessPermission::query()
            ->with(['accessRequest', 'candidate', 'requestingTenant'])
            ->where('status', ResumeAccessPermission::STATUS_APPROVED)
            ->whereNull('revoked_at')
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', now())
            ->get();

        foreach ($overdue as $perm) {
            $perm->forceFill([
                'status' => ResumeAccessPermission::STATUS_EXPIRED,
                'expired_notified_at' => now(),
            ])->save();

            if ($perm->accessRequest) {
                $perm->accessRequest->forceFill(['status' => ResumeAccessRequest::STATUS_EXPIRED])->save();
            }

            ResumeAccessLog::query()->create([
                'candidate_id' => $perm->candidate_id,
                'resume_id' => $perm->resume_id,
                'tenant_id' => $perm->requesting_tenant_id,
                'permission_id' => $perm->id,
                'action' => 'access_expired',
                'accessed_at' => now(),
            ]);

            if ($perm->accessRequest) {
                $this->notifyRequester(
                    $perm->accessRequest,
                    'resume_access_expired',
                    'Resume Access Expired',
                    'Previously granted candidate resume access has expired.'
                );
            }
            if ($perm->candidate) {
                $perm->candidate->notify(new ResumeAccessNotification(
                    'resume_access_expired',
                    'Shared Resume Access Expired',
                    'Access granted to '.($perm->requestingTenant?->name ?? 'a company').' has expired.',
                    ['permission_id' => $perm->id]
                ));
            }
            $expiredCount++;
        }

        $expiringSoon = ResumeAccessPermission::query()
            ->with(['accessRequest', 'candidate', 'requestingTenant'])
            ->where('status', ResumeAccessPermission::STATUS_APPROVED)
            ->whereNull('revoked_at')
            ->whereNull('expiring_notified_at')
            ->whereNotNull('expires_at')
            ->where('expires_at', '>', now())
            ->where('expires_at', '<=', now()->addHours(24))
            ->get();

        foreach ($expiringSoon as $perm) {
            $perm->forceFill(['expiring_notified_at' => now()])->save();

            if ($perm->accessRequest) {
                $this->notifyRequester(
                    $perm->accessRequest,
                    'resume_access_expiring',
                    'Resume Access Expiring Soon',
                    'Approved candidate resume access expires within 24 hours.'
                );
            }
            if ($perm->candidate) {
                $perm->candidate->notify(new ResumeAccessNotification(
                    'resume_access_expiring',
                    'Shared Resume Access Expiring Soon',
                    'Resume access for '.($perm->requestingTenant?->name ?? 'a company').' expires within 24 hours.',
                    ['permission_id' => $perm->id]
                ));
            }
            $expiringNotifiedCount++;
        }

        return [
            'expired_count' => $expiredCount,
            'expiring_notified_count' => $expiringNotifiedCount,
        ];
    }

    public function syncExpiryIfNeeded(?ResumeAccessPermission $permission): ?string
    {
        if (! $permission) {
            return null;
        }

        if ($permission->status === ResumeAccessPermission::STATUS_APPROVED
            && $permission->revoked_at === null
            && $permission->expires_at !== null
            && $permission->expires_at->isPast()
        ) {
            $permission->forceFill(['status' => ResumeAccessPermission::STATUS_EXPIRED])->save();
            if ($permission->accessRequest) {
                $permission->accessRequest->forceFill(['status' => ResumeAccessRequest::STATUS_EXPIRED])->save();
            }

            return ResumeAccessPermission::STATUS_EXPIRED;
        }

        return $permission->status;
    }

    public function isDiscoverableByCompany(EmployeeProfile $profile, int $companyId): bool
    {
        if (! $profile->sharing_consent) {
            return false;
        }

        $mode = $profile->privacy_mode ?? CandidatePrivacyService::MODE_PRIVATE;

        if (in_array($mode, [
            CandidatePrivacyService::MODE_DISCOVERABLE,
            'network_discoverable',
            'network_allowed',
        ], true)) {
            return true;
        }

        if ($mode === CandidatePrivacyService::MODE_SELECTED_COMPANIES) {
            $ids = array_map('intval', is_array($profile->selected_discovery_company_ids) ? $profile->selected_discovery_company_ids : []);

            return in_array($companyId, $ids, true);
        }

        return false;
    }

    public function isCompanyDiscoveryEnabled(Company $company): bool
    {
        $attrs = $company->getAttributes();

        return array_key_exists('enable_candidate_discovery', $attrs)
            ? (bool) $company->enable_candidate_discovery
            : true;
    }

    private function maskCandidateName(Employee $candidate): string
    {
        $first = trim((string) ($candidate->first_name ?: explode(' ', (string) $candidate->fullname)[0] ?? 'Candidate'));
        $last = trim((string) ($candidate->last_name ?? ''));
        if ($last !== '') {
            return $first.' '.mb_strtoupper(mb_substr($last, 0, 1)).'.';
        }

        return mb_substr($first, 0, 1).'*** (#'.$candidate->id.')';
    }

    private function notifyRequester(ResumeAccessRequest $accessRequest, string $event, string $title, string $message): void
    {
        $payload = [
            'access_request_id' => $accessRequest->id,
            'candidate_id' => $accessRequest->candidate_id,
            'permission_id' => $accessRequest->permission?->id,
        ];

        $notification = new ResumeAccessNotification($event, $title, $message, $payload);

        if ($accessRequest->requested_by_type === Employer::class) {
            $employer = Employer::query()->find($accessRequest->requested_by_user_id);
            if ($employer) {
                $employer->notify($notification);
            }
        }

        if ($accessRequest->requestingTenant) {
            $accessRequest->requestingTenant->notify(new ResumeAccessNotification($event, $title, $message, $payload));
        }
    }

    private function logDenied(
        ResumeAccessPermission $permission,
        int $tenantId,
        ?Model $actor,
        string $action,
        ?Request $request
    ): void {
        ResumeAccessLog::query()->create([
            'candidate_id' => $permission->candidate_id,
            'resume_id' => $permission->resume_id,
            'tenant_id' => $tenantId,
            'user_id' => $actor?->getKey(),
            'actor_type' => $actor?->getMorphClass(),
            'permission_id' => $permission->id,
            'action' => $action,
            'accessed_at' => now(),
            'ip_address' => $request?->ip(),
            'user_agent' => $request?->userAgent(),
        ]);
    }

    private function mimeTypeForExt(string $ext): string
    {
        return match (strtolower($ext)) {
            'pdf' => 'application/pdf',
            'doc' => 'application/msword',
            'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            default => 'application/octet-stream',
        };
    }
}

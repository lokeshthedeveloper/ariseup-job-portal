<?php

namespace App\Http\Controllers\Api\Employee;

use App\Exceptions\QuotaExceededException;
use App\Exceptions\ResumeParserException;
use App\Http\Controllers\Controller;
use App\Jobs\ProcessResumeParsingJob;
use App\Models\ActivityLog;
use App\Models\Company;
use App\Models\CompanyEmployee;
use App\Models\Country;
use App\Models\Department;
use App\Models\Education;
use App\Models\Employee;
use App\Models\EmployeeEducation;
use App\Models\EmployeeEmployment;
use App\Models\EmployeeLanguage;
use App\Models\EmployeeLocationPreference;
use App\Models\EmployeeOnlineProfile;
use App\Models\EmployeeProfile;
use App\Models\EmployeeProject;
use App\Models\EmployeeSkill;
use App\Models\Industry;
use App\Models\JobRole;
use App\Models\Language;
use App\Models\NoticePeriod;
use App\Models\Resume;
use App\Models\ResumeAccessPermission;
use App\Models\Skill;
use App\Services\CandidateMembershipService;
use App\Services\CandidatePrivacyService;
use App\Services\ResumeDocumentService;
use App\Services\ResumeParserService;
use App\Support\TenantContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ProfileController extends Controller
{
    public function __construct(
        private readonly TenantContext $tenantContext,
        private readonly ResumeParserService $parserService,
        private readonly CandidateMembershipService $membershipService,
        private readonly ResumeDocumentService $resumeDocumentService,
        private readonly CandidatePrivacyService $privacyService,
    ) {}

    public function show(Request $request): JsonResponse
    {
        [$company, $employee, $profile, $membership] = $this->resolveContext($request);

        return response()->json([
            'success' => true,
            'data' => $this->buildProfileResponse($company, $employee, $profile, $membership, true),
        ]);
    }

    public function update(Request $request): JsonResponse
    {
        [$company, $employee, $profile, $membership] = $this->resolveContext($request);

        $validated = $request->validate([
            'first_name' => 'nullable|string|max:120',
            'last_name' => 'nullable|string|max:120',
            'fullname' => 'nullable|string|max:255',
            'mobile_number' => 'nullable|string|max:20',
            'headline' => 'nullable|string|max:255',
            'summary' => 'nullable|string|max:5000',
            'gender' => 'nullable|string|max:30',
            'date_of_birth' => 'nullable|date',
            'marital_status' => 'nullable|string|max:30',
            'address_line' => 'nullable|string|max:1000',
            'pincode' => 'nullable|string|max:20',
            'country_id' => 'nullable|exists:countries,id',
            'state_id' => 'nullable|exists:states,id',
            'district_id' => 'nullable|exists:districts,id',
            'city_id' => 'nullable|exists:cities,id',
            'total_experience_years' => 'nullable|integer|min:0|max:50',
            'total_experience_months' => 'nullable|integer|min:0|max:11',
            'current_ctc' => 'nullable|numeric|min:0',
            'expected_ctc' => 'nullable|numeric|min:0',
            'currency' => 'nullable|string|max:5',
            'notice_period_id' => 'nullable|exists:notice_periods,id',
            'industry_id' => 'nullable|exists:industries,id',
            'department_id' => 'nullable|exists:departments,id',
            'job_role_id' => 'nullable|exists:job_roles,id',
            'work_status' => 'nullable|string|max:60',
            'availability_status' => 'nullable|string|max:60',
            'public_slug' => [
                'nullable',
                'string',
                'max:100',
                'regex:/^[a-z0-9-]+$/',
                Rule::unique('company_employee', 'public_slug')
                    ->where(fn ($q) => $q->where('company_id', $company->id))
                    ->ignore($membership?->id),
            ],
            'is_public_profile' => 'boolean',
            'share_profile_consent' => 'boolean',
            'profile_visibility' => 'nullable|in:public,private',
            'public_layout' => 'nullable|in:classic,modern,minimal,creative',
            'public_privacy_settings' => 'nullable|array',
            'public_privacy_settings.show_email' => 'boolean',
            'public_privacy_settings.show_phone' => 'boolean',
            'public_privacy_settings.show_resume_download' => 'boolean',
            'public_privacy_settings.show_contact_form' => 'boolean',
        ]);

        if (! empty($validated['first_name']) || ! empty($validated['last_name']) || ! empty($validated['fullname'])) {
            $first = trim((string) ($validated['first_name'] ?? $employee->first_name));
            $last = trim((string) ($validated['last_name'] ?? $employee->last_name));
            $full = trim((string) ($validated['fullname'] ?? trim($first.' '.$last))) ?: $employee->fullname;
            $employee->update([
                'first_name' => $first ?: $employee->first_name,
                'last_name' => $last ?: $employee->last_name,
                'fullname' => $full,
                'mobile_number' => $validated['mobile_number'] ?? $employee->mobile_number,
            ]);
        }

        $profileUpdate = collect($validated)->except(['first_name', 'last_name', 'fullname', 'mobile_number', 'share_profile_consent'])->all();
        if (empty($profile->qr_code_token)) {
            $profileUpdate['qr_code_token'] = Str::random(32);
        }

        $profile->update($profileUpdate);
        $profile->profile_completion_score = $profile->calculateCompletionScore();
        $profile->save();

        if ($membership) {
            $membershipUpdate = [];
            if (array_key_exists('public_slug', $validated) && $validated['public_slug']) {
                $membershipUpdate['public_slug'] = $validated['public_slug'];
            }
            if (array_key_exists('profile_visibility', $validated) && $validated['profile_visibility']) {
                $membershipUpdate['profile_visibility'] = $validated['profile_visibility'];
            }
            if (array_key_exists('share_profile_consent', $validated)) {
                $membershipUpdate['share_profile_consent'] = (bool) $validated['share_profile_consent'];
            }
            if (! empty($membershipUpdate)) {
                $membership->update($membershipUpdate);
            }
        }

        return response()->json([
            'success' => true,
            'message' => 'Candidate profile updated successfully.',
            'data' => $this->buildProfileResponse($company, $employee->fresh(), $profile->fresh(), $membership?->fresh()),
        ]);
    }

    public function uploadResume(Request $request): JsonResponse
    {
        [$company, $employee, $profile, $membership] = $this->resolveContext($request);
        $maxKb = (int) config('services.resume_parser.max_file_size_kb', 5120);

        $request->validate([
            'resume' => "required|file|mimes:pdf,doc,docx,txt|max:{$maxKb}",
            'apply_parsed' => 'sometimes|boolean',
        ]);

        $file = $request->file('resume');
        $ext = strtolower((string) ($file->getClientOriginalExtension() ?: $file->extension()));

        try {
            $this->resumeDocumentService->validateUploadedFile($file, $ext === 'txt');
        } catch (ResumeParserException $e) {
            return response()->json([
                'success' => false,
                'error_code' => $e->errorCode,
                'message' => $e->getMessage(),
                'errors' => ['resume' => [$e->getMessage()]],
            ], 422);
        }

        if ($ext === 'txt') {
            $ingest = $this->resumeDocumentService->ingestUploadedResume(
                $file,
                $employee,
                $profile,
                $company->id,
                true,
                false,
                false
            );
            $resume = $ingest['resume'];
            $path = $resume->original_path;
            $rawText = (string) Storage::disk('local')->get($path);
            $parsed = $this->parserService->extractStructuredFields($rawText, $resume->original_filename ?: $file->getClientOriginalName());

            $skillsList = collect($parsed['skills'] ?? [])->pluck('skill_name')->implode(', ');
            $strengthScore = $this->computeResumeStrength($parsed);

            $resume->forceFill([
                'raw_text' => $rawText,
                'parsed_skills' => collect($parsed['skills'] ?? [])->pluck('skill_name')->values()->all(),
                'parsed_experience' => $parsed['employer_details'] ?? [],
                'parsing_status' => Resume::STATUS_COMPLETED,
                'last_parsed_at' => now(),
                'ats_score' => $strengthScore,
            ])->save();

            $profile->update([
                'parsed_resume_data' => $parsed,
                'resume_strength_score' => $strengthScore,
                'search_skills' => $skillsList ?: $profile->search_skills,
            ]);

            if ($request->boolean('apply_parsed')) {
                $this->syncParsedDataToProfile($employee, $profile, $parsed);
            }
        } else {
            $ingest = $this->resumeDocumentService->ingestUploadedResume(
                $file,
                $employee,
                $profile,
                $company->id,
                false,
                $request->boolean('apply_parsed', true),
                true
            );
            $resume = $ingest['resume']->fresh();
            $parsed = $profile->fresh()?->parsed_resume_data ?? [
                'name' => $resume->parsed_name,
                'email' => $resume->parsed_email,
                'phone' => $resume->parsed_phone,
                'skills' => $resume->parsed_skills ?? [],
                'experience' => $resume->parsed_experience ?? [],
                'education' => $resume->parsed_education ?? [],
            ];
            $strengthScore = (int) ($resume->ats_score ?: $this->computeResumeStrength([
                'email' => $resume->parsed_email,
                'mobile_number' => $resume->parsed_phone,
                'skills' => $resume->parsed_skills ?? [],
                'employer_details' => $resume->parsed_experience ?? [],
            ]));

            $profile->update([
                'parsed_resume_data' => $parsed,
                'resume_strength_score' => $strengthScore,
            ]);
        }

        $profile = $profile->fresh();
        $profile->profile_completion_score = $profile->calculateCompletionScore();
        $profile->save();

        ActivityLog::record('employee.resume.uploaded', $employee, $profile, $company->id, [
            'filename' => $resume->original_filename,
            'resume_id' => $resume->id,
            'parsing_status' => $resume->parsing_status,
        ], $request);

        return response()->json([
            'success' => true,
            'message' => match ($resume->parsing_status) {
                Resume::STATUS_COMPLETED => 'Resume uploaded and parsed successfully.',
                Resume::STATUS_FAILED, Resume::STATUS_RETRYING => 'Resume uploaded safely. Automated parsing is queued for retry.',
                default => 'Resume uploaded successfully. Parsing is running in the background.',
            },
            'data' => [
                'resume_id' => $resume->id,
                'deduplicated' => $ingest['deduplicated'],
                'resume_file_name' => $resume->original_filename,
                'resume_preview_endpoint' => "/api/candidate/resumes/{$resume->id}/preview",
                'parsing_status' => $resume->parsing_status,
                'parsing_attempts' => $resume->parsing_attempts,
                'parsing_error' => $resume->parsing_error,
                'next_retry_at' => $resume->next_retry_at?->toIso8601String(),
                'parsed_resume_data' => $parsed,
                'resume_strength_score' => $strengthScore,
                'profile_completion_score' => $profile->profile_completion_score,
                'resume' => $this->serializeResumeStatus($resume),
            ],
        ]);
    }

    public function parseStatus(Request $request, ?int $id = null): JsonResponse
    {
        [, $employee] = $this->resolveContext($request);

        $resume = $id
            ? Resume::query()->withoutGlobalScope('company_tenant')->where('employee_id', $employee->id)->where('id', $id)->first()
            : Resume::query()->withoutGlobalScope('company_tenant')->where('employee_id', $employee->id)->where('is_uploaded_resume', true)->orderByDesc('id')->first();

        if (! $resume) {
            return response()->json([
                'success' => true,
                'data' => [
                    'has_resume' => false,
                    'parsing_status' => null,
                ],
            ]);
        }

        return response()->json([
            'success' => true,
            'data' => array_merge(['has_resume' => true], $this->serializeResumeStatus($resume)),
        ]);
    }

    public function retryParse(Request $request, ?int $id = null): JsonResponse
    {
        [, $employee] = $this->resolveContext($request);

        $resume = $id
            ? Resume::query()->withoutGlobalScope('company_tenant')->where('employee_id', $employee->id)->where('id', $id)->firstOrFail()
            : Resume::query()->withoutGlobalScope('company_tenant')->where('employee_id', $employee->id)->where('is_uploaded_resume', true)->orderByDesc('id')->firstOrFail();

        $resume->forceFill([
            'parsing_status' => Resume::STATUS_PENDING,
            'parsing_error' => null,
            'next_retry_at' => null,
        ])->save();

        ProcessResumeParsingJob::dispatch($resume->id, true);

        return response()->json([
            'success' => true,
            'message' => 'Resume parsing job re-queued.',
            'data' => $this->serializeResumeStatus($resume->fresh()),
        ]);
    }

    public function previewOwnResume(Request $request, ?int $id = null): BinaryFileResponse|JsonResponse
    {
        [, $employee] = $this->resolveContext($request);

        $resume = $id
            ? Resume::query()->withoutGlobalScope('company_tenant')->where('employee_id', $employee->id)->where('id', $id)->firstOrFail()
            : Resume::query()->withoutGlobalScope('company_tenant')->where('employee_id', $employee->id)->where('is_uploaded_resume', true)->orderByDesc('id')->firstOrFail();

        $this->resumeDocumentService->generateDerivatives($resume);
        $path = $this->resumeDocumentService->resolveAbsoluteFilePath($resume->fresh(), 'preview');

        if (! $path || ! is_file($path)) {
            return response()->json(['success' => false, 'message' => 'Resume preview file not found.'], 404);
        }

        $safeName = pathinfo($resume->original_filename ?: 'resume.pdf', PATHINFO_FILENAME).'.pdf';

        return response()->file($path, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$safeName.'"',
            'Cache-Control' => 'private, no-store, max-age=0',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function applyParsedResume(Request $request): JsonResponse
    {
        [$company, $employee, $profile, $membership] = $this->resolveContext($request);

        $parsed = $profile->parsed_resume_data ?? [];
        if (empty($parsed)) {
            return response()->json(['success' => false, 'message' => 'No parsed resume data found. Upload a resume first.'], 422);
        }

        $this->syncParsedDataToProfile($employee, $profile, $parsed);
        $profile->profile_completion_score = $profile->calculateCompletionScore();
        $profile->save();

        return response()->json([
            'success' => true,
            'message' => 'Extracted resume details applied to your profile.',
            'data' => $this->buildProfileResponse($company, $employee->fresh(), $profile->fresh(), $membership),
        ]);
    }

    public function storeSectionItem(Request $request, string $section): JsonResponse
    {
        [$company, $employee, $profile] = $this->resolveContext($request);
        $meta = $this->sectionConfig($section);
        abort_if(! $meta, 404);

        $validated = $request->validate($meta['rules']);
        $payload = array_merge($validated, [
            'employee_id' => $employee->id,
            'employee_profile_id' => $profile->id,
        ]);

        if ($section === 'skills' && empty($payload['skill_name']) && ! empty($payload['skill_id'])) {
            $payload['skill_name'] = Skill::whereKey($payload['skill_id'])->value('name') ?: 'Skill';
        }
        if ($section === 'languages' && empty($payload['language_name']) && ! empty($payload['language_id'])) {
            $payload['language_name'] = Language::whereKey($payload['language_id'])->value('name') ?: 'Language';
        }

        /** @var Model $item */
        $item = $meta['model']::create($payload);
        $profile->profile_completion_score = $profile->calculateCompletionScore();
        $profile->save();

        return response()->json([
            'success' => true,
            'message' => ucfirst(str_replace('-', ' ', $section)).' entry added.',
            'data' => $item,
        ], 201);
    }

    public function destroySectionItem(Request $request, string $section, int $id): JsonResponse
    {
        [$company, $employee, $profile] = $this->resolveContext($request);
        $meta = $this->sectionConfig($section);
        abort_if(! $meta, 404);

        $item = $this->scopedSectionQuery($meta['model'], $employee->id, $profile->id)
            ->findOrFail($id);
        $item->delete();

        $profile->profile_completion_score = $profile->calculateCompletionScore();
        $profile->save();

        return response()->json([
            'success' => true,
            'message' => 'Entry removed.',
        ]);
    }

    public function privacySummary(Request $request): JsonResponse
    {
        [$company, $employee, $profile, $membership] = $this->resolveContext($request);

        $selectedIds = is_array($profile->selected_discovery_company_ids)
            ? array_values(array_filter(array_map('intval', $profile->selected_discovery_company_ids)))
            : [];

        $selectedCompanies = ! empty($selectedIds)
            ? Company::query()->whereIn('id', $selectedIds)->get(['id', 'name', 'subdomain'])
            : collect();

        $consents = $employee->privacyConsents()
            ->orderByDesc('id')
            ->limit(20)
            ->get([
                'id',
                'consent_type',
                'consent_value',
                'consent_version',
                'selected_company_ids',
                'granted_at',
                'withdrawn_at',
                'created_at',
            ]);

        return response()->json([
            'success' => true,
            'data' => [
                'privacy_mode' => $profile->privacy_mode ?? CandidatePrivacyService::MODE_PRIVATE,
                'sharing_consent' => (bool) $profile->sharing_consent,
                'selected_discovery_company_ids' => $selectedIds,
                'selected_companies' => $selectedCompanies,
                'allow_email_reveal' => (bool) $profile->allow_email_reveal,
                'allow_mobile_reveal' => (bool) $profile->allow_mobile_reveal,
                'allow_resume_download' => (bool) $profile->allow_resume_download,
                'allow_source_company_visibility' => (bool) $profile->allow_source_company_visibility,
                'notify_on_resume_access' => (bool) ($profile->notify_on_resume_access ?? true),
                'notify_on_access_requests' => (bool) ($profile->notify_on_access_requests ?? true),
                'company_allows_sharing_options' => $this->privacyService->companyAllowsSharingOptions($company),
                'consents' => $consents,
                'share_profile_consent' => (bool) ($membership?->share_profile_consent ?? false),
            ],
        ]);
    }

    public function updatePrivacy(Request $request): JsonResponse
    {
        [$company, $employee, $profile, $membership] = $this->resolveContext($request);

        $validated = $request->validate([
            'sharing_consent' => 'sometimes|boolean',
            'cross_company_sharing_consent' => 'sometimes|boolean',
            'privacy_mode' => 'required|in:private,discoverable,discoverable_with_permission,selected_companies,network_discoverable,contact_restricted,network_allowed',
            'selected_discovery_company_ids' => 'nullable|array',
            'selected_discovery_company_ids.*' => 'integer|exists:companies,id',
            'allow_email_reveal' => 'sometimes|boolean',
            'allow_mobile_reveal' => 'sometimes|boolean',
            'allow_resume_download' => 'sometimes|boolean',
            'allow_source_company_visibility' => 'sometimes|boolean',
            'notify_on_resume_access' => 'sometimes|boolean',
            'notify_on_access_requests' => 'sometimes|boolean',
            'revoke_existing_permissions' => 'sometimes|boolean',
        ]);

        $canonicalMode = $this->privacyService->normalizeMode(
            $validated['privacy_mode'],
            (bool) ($validated['sharing_consent'] ?? false)
        );

        if ($canonicalMode !== CandidatePrivacyService::MODE_PRIVATE && ! $this->privacyService->companyAllowsSharingOptions($company)) {
            return response()->json([
                'success' => false,
                'error_code' => 'COMPANY_PRIVACY_POLICY_LOCKED',
                'message' => 'This company enforces Private Only profiles. Cross-company privacy sharing options are currently disabled by company policy.',
            ], 403);
        }

        if ($validated['privacy_mode'] === 'selected_companies' && empty($validated['selected_discovery_company_ids'])) {
            return response()->json([
                'success' => false,
                'message' => 'Select at least one company when using Selected Companies privacy mode.',
                'errors' => ['selected_discovery_company_ids' => ['Please select at least one company.']],
            ], 422);
        }

        $updatedProfile = $this->privacyService->applyPrivacyPreferences(
            $employee,
            $profile,
            $membership,
            $company,
            $validated,
            $request
        );

        return response()->json([
            'success' => true,
            'message' => 'Candidate resume sharing and privacy preferences updated.',
            'data' => $this->buildProfileResponse($company, $employee, $updatedProfile, $membership?->fresh()),
        ]);
    }

    public function requestAccountDeletion(Request $request): JsonResponse
    {
        [$company, $employee, $profile, $membership] = $this->resolveContext($request);

        DB::transaction(function () use ($employee, $profile, $membership, $company, $request) {
            $this->privacyService->applyPrivacyPreferences(
                $employee,
                $profile,
                $membership,
                $company,
                [
                    'privacy_mode' => CandidatePrivacyService::MODE_PRIVATE,
                    'sharing_consent' => false,
                    'revoke_existing_permissions' => true,
                ],
                $request
            );

            $employee->tokens()->delete();
            $employee->forceFill(['is_active' => false])->save();

            ResumeAccessPermission::query()
                ->where('candidate_id', $employee->id)
                ->where('status', ResumeAccessPermission::STATUS_APPROVED)
                ->update([
                    'status' => ResumeAccessPermission::STATUS_REVOKED,
                    'revoked_at' => now(),
                ]);

            ActivityLog::record('candidate.account_deletion_requested', $employee, $profile, $company->id, [], $request);
        });

        return response()->json([
            'success' => true,
            'message' => 'Discovery has been disabled, all active resume sharing permissions were revoked, and your deletion request has been recorded.',
        ]);
    }

    public function createSecondaryProfile(Request $request): JsonResponse
    {
        [$company, $employee] = $this->resolveContext($request);

        if (! $company->allow_multiple_profiles_per_contact) {
            return response()->json([
                'success' => false,
                'message' => 'Multiple profiles per contact are not enabled on this portal.',
            ], 403);
        }

        $validated = $request->validate([
            'headline' => 'required|string|max:255',
            'summary' => 'nullable|string|max:2000',
        ]);

        try {
            [$profile, $membership] = DB::transaction(function () use ($company, $employee, $validated) {
                $slug = Str::slug($employee->fullname.'-'.Str::random(5));
                $profile = EmployeeProfile::create([
                    'employee_id' => $employee->id,
                    'account_employee_id' => $employee->id,
                    'company_id' => $company->id,
                    'headline' => $validated['headline'],
                    'summary' => $validated['summary'] ?? null,
                    'public_slug' => $slug,
                    'qr_code_token' => Str::random(32),
                    'is_active' => true,
                ]);

                $membership = $this->membershipService->createMembership($company, $employee, $profile);

                return [$profile, $membership];
            });
        } catch (QuotaExceededException $e) {
            return response()->json([
                'success' => false,
                'error_code' => $e->errorCode,
                'message' => $e->getMessage(),
            ], $e->statusCode);
        }

        return response()->json([
            'success' => true,
            'requires_approval' => $membership->isPending(),
            'approval_status' => $membership->approval_status,
            'message' => $membership->isPending()
                ? 'New candidate profile created and submitted for approval.'
                : 'New candidate profile created.',
            'data' => [
                'employee_profile_id' => $profile->id,
                'headline' => $profile->headline,
                'public_slug' => $membership->public_slug,
                'approval_status' => $membership->approval_status,
            ],
        ], 201);
    }

    private function resolveContext(Request $request): array
    {
        $company = $this->tenantContext->company();
        /** @var Employee $employee */
        $employee = $request->user();
        $token = $employee->currentAccessToken();

        $membership = CompanyEmployee::query()
            ->where('company_id', $company->id)
            ->where('employee_id', $employee->id)
            ->when($token?->employee_profile_id, fn ($q, $pid) => $q->where('employee_profile_id', $pid))
            ->where('status', CompanyEmployee::STATUS_ACTIVE)
            ->first();

        $profile = $membership?->employeeProfile ?? $employee->profile;
        if (! $profile) {
            $profile = EmployeeProfile::create([
                'employee_id' => $employee->id,
                'account_employee_id' => $employee->id,
                'company_id' => $company->id,
                'public_slug' => Str::slug($employee->fullname.'-'.Str::random(4)),
                'qr_code_token' => Str::random(32),
                'is_active' => true,
            ]);
            if ($membership) {
                $membership->update([
                    'employee_profile_id' => $profile->id,
                    'public_slug' => $profile->public_slug,
                ]);
            }
        }

        return [$company, $employee, $profile, $membership];
    }

    private function buildProfileResponse(
        Company $company,
        Employee $employee,
        EmployeeProfile $profile,
        ?CompanyEmployee $membership,
        bool $includeMeta = false
    ): array {
        $availableProfiles = CompanyEmployee::query()
            ->with('employeeProfile:id,headline,public_slug,profile_completion_score')
            ->where('company_id', $company->id)
            ->where('employee_id', $employee->id)
            ->where('status', CompanyEmployee::STATUS_ACTIVE)
            ->get()
            ->map(fn (CompanyEmployee $m) => [
                'employee_profile_id' => $m->employee_profile_id,
                'employee_code' => $m->employee_code,
                'headline' => $m->employeeProfile?->headline ?? 'Candidate Profile',
                'public_slug' => $m->public_slug ?? $m->employeeProfile?->public_slug,
            ]);

        $latestResume = $employee->resumes()
            ->where('is_uploaded_resume', true)
            ->orderByDesc('id')
            ->first();

        $profile->loadMissing([
            'city:id,name',
            'state:id,name',
            'country:id,name',
            'noticePeriod:id,name',
            'industry:id,name',
            'department:id,name',
        ]);

        $payload = [
            'needs_resume_onboarding' => ! $employee->hasUploadedResume(),
            'employee' => [
                'id' => $employee->id,
                'fullname' => $employee->fullname,
                'first_name' => $employee->first_name,
                'last_name' => $employee->last_name,
                'email' => $employee->email,
                'mobile_number' => $employee->mobile_number,
                'email_verified' => (bool) ($employee->email_verified_at || $profile->is_email_verified),
                'mobile_verified' => (bool) ($employee->phone_verified_at || $employee->mobile_verified_at || $profile->is_mobile_verified),
            ],
            'profile' => array_merge($profile->toArray(), [
                'city_name' => $profile->city?->name,
                'state_name' => $profile->state?->name,
                'country_name' => $profile->country?->name,
                'notice_period_name' => $profile->noticePeriod?->name,
                'industry_name' => $profile->industry?->name,
                'department_name' => $profile->department?->name,
                'resume_file_url' => $latestResume
                    ? "/api/candidate/resumes/{$latestResume->id}/preview"
                    : null,
                'public_slug' => $profile->public_slug ?? $membership?->public_slug,
                'share_profile_consent' => (bool) ($membership?->share_profile_consent ?? false),
            ]),
            'latest_resume' => $latestResume ? $this->serializeResumeStatus($latestResume) : null,
            'skills' => $this->scopedSectionQuery(EmployeeSkill::class, $employee->id, $profile->id)->get(),
            'educations' => $this->scopedSectionQuery(EmployeeEducation::class, $employee->id, $profile->id)->get(),
            'employments' => $this->scopedSectionQuery(EmployeeEmployment::class, $employee->id, $profile->id)->orderByDesc('start_date')->get(),
            'projects' => $this->scopedSectionQuery(EmployeeProject::class, $employee->id, $profile->id)->get(),
            'languages' => $this->scopedSectionQuery(EmployeeLanguage::class, $employee->id, $profile->id)->get(),
            'online_profiles' => $this->scopedSectionQuery(EmployeeOnlineProfile::class, $employee->id, $profile->id)->get(),
            'location_preferences' => $this->scopedSectionQuery(EmployeeLocationPreference::class, $employee->id, $profile->id)->get(),
            'available_profiles' => $availableProfiles,
            'allow_multiple_profiles' => (bool) $company->allow_multiple_profiles_per_contact,
        ];

        if ($includeMeta) {
            $payload['meta'] = [
                'industries' => Industry::where('status', 1)->orderBy('name')->get(['id', 'name']),
                'departments' => Department::where('status', 1)->orderBy('name')->get(['id', 'name']),
                'job_roles' => JobRole::where('status', 1)->orderBy('name')->get(['id', 'name']),
                'notice_periods' => NoticePeriod::where('status', 1)->orderBy('days')->get(['id', 'name', 'days']),
                'educations' => Education::where('status', 1)->orderBy('name')->get(['id', 'name']),
                'skills' => Skill::where('status', 1)->orderBy('name')->get(['id', 'name']),
                'languages' => Language::where('status', 1)->orderBy('name')->get(['id', 'name']),
                'countries' => Country::where('status', 1)->orderBy('name')->get(['id', 'name']),
            ];
        }

        return $payload;
    }

    private function scopedSectionQuery(string $modelClass, int $employeeId, int $profileId): Builder
    {
        return $modelClass::query()
            ->where('employee_id', $employeeId)
            ->where(function ($q) use ($profileId) {
                $q->where('employee_profile_id', $profileId)
                    ->orWhereNull('employee_profile_id');
            });
    }

    private function sectionConfig(string $section): ?array
    {
        return match ($section) {
            'skills' => [
                'model' => EmployeeSkill::class,
                'rules' => [
                    'skill_id' => 'nullable|exists:skills,id',
                    'skill_name' => 'required_without:skill_id|string|max:120',
                    'experience_years' => 'nullable|integer|min:0|max:40',
                    'experience_months' => 'nullable|integer|min:0|max:11',
                ],
            ],
            'educations' => [
                'model' => EmployeeEducation::class,
                'rules' => [
                    'education_id' => 'nullable|exists:educations,id',
                    'course_name' => 'required|string|max:180',
                    'specialization_name' => 'nullable|string|max:180',
                    'institute_name' => 'required|string|max:200',
                    'course_type' => 'nullable|in:Full Time,Part Time,Correspondence/Distance',
                    'start_year' => 'nullable|integer|min:1950|max:2035',
                    'completion_year' => 'nullable|integer|min:1950|max:2035',
                    'marks_percentage' => 'nullable|numeric|min:0|max:100',
                    'grade' => 'nullable|string|max:30',
                ],
            ],
            'employments' => [
                'model' => EmployeeEmployment::class,
                'rules' => [
                    'organization_name' => 'required|string|max:200',
                    'designation_name' => 'required|string|max:200',
                    'employment_type' => 'nullable|in:current,previous,other',
                    'start_date' => 'nullable|date',
                    'end_date' => 'nullable|date',
                    'experience_years' => 'nullable|integer|min:0|max:40',
                    'job_description' => 'nullable|string|max:3000',
                ],
            ],
            'projects' => [
                'model' => EmployeeProject::class,
                'rules' => [
                    'project_title' => 'required|string|max:200',
                    'client_name' => 'nullable|string|max:180',
                    'role' => 'nullable|string|max:120',
                    'technologies_used' => 'nullable|string|max:500',
                    'project_details' => 'nullable|string|max:3000',
                    'project_url' => 'nullable|url|max:255',
                ],
            ],
            'languages' => [
                'model' => EmployeeLanguage::class,
                'rules' => [
                    'language_id' => 'nullable|exists:languages,id',
                    'language_name' => 'required_without:language_id|string|max:100',
                    'proficiency' => 'nullable|string|max:50',
                    'can_read' => 'boolean',
                    'can_write' => 'boolean',
                    'can_speak' => 'boolean',
                ],
            ],
            'online-profiles' => [
                'model' => EmployeeOnlineProfile::class,
                'rules' => [
                    'platform' => 'required|string|max:80',
                    'url' => 'required|url|max:500',
                    'description' => 'nullable|string|max:300',
                ],
            ],
            'location-preferences' => [
                'model' => EmployeeLocationPreference::class,
                'rules' => [
                    'city_id' => 'nullable|exists:cities,id',
                    'city_name' => 'required|string|max:120',
                ],
            ],
            default => null,
        };
    }

    private function serializeResumeStatus(Resume $resume): array
    {
        return [
            'id' => $resume->id,
            'original_filename' => $resume->original_filename,
            'file_type' => $resume->file_type,
            'file_size' => $resume->file_size,
            'parsing_status' => $resume->parsing_status,
            'parsing_attempts' => $resume->parsing_attempts,
            'last_parsed_at' => $resume->last_parsed_at?->toIso8601String(),
            'parsing_error' => $resume->parsing_error,
            'next_retry_at' => $resume->next_retry_at?->toIso8601String(),
            'parsed_name' => $resume->parsed_name,
            'parsed_email' => $resume->parsed_email,
            'parsed_phone' => $resume->parsed_phone,
            'parsed_skills' => $resume->parsed_skills ?? [],
            'parsed_experience' => $resume->parsed_experience ?? [],
            'parsed_education' => $resume->parsed_education ?? [],
            'parsed_sections' => $resume->parsed_sections ?? [],
            'raw_text_preview' => $resume->raw_text ? mb_substr($resume->raw_text, 0, 1200) : null,
            'preview_endpoint' => "/api/candidate/resumes/{$resume->id}/preview",
        ];
    }

    private function syncParsedDataToProfile(Employee $employee, EmployeeProfile $profile, array $parsed): void
    {
        if ((empty($employee->first_name) || empty($employee->last_name)) && (! empty($parsed['first_name']) || ! empty($parsed['last_name']))) {
            $first = $employee->first_name ?: $parsed['first_name'];
            $last = $employee->last_name ?: $parsed['last_name'];
            $employee->update([
                'first_name' => $first,
                'last_name' => $last,
                'fullname' => $employee->fullname ?: trim($first.' '.$last),
            ]);
        }

        if (! empty($parsed['address']) && empty($profile->address_line)) {
            $profile->address_line = $parsed['address'];
        }
        if (isset($parsed['experience_years']) && $parsed['experience_years'] !== null) {
            $profile->total_experience_years = (int) $parsed['experience_years'];
        }
        $profile->save();

        foreach ($parsed['skills'] ?? [] as $skillData) {
            EmployeeSkill::firstOrCreate([
                'employee_id' => $employee->id,
                'employee_profile_id' => $profile->id,
                'skill_name' => $skillData['skill_name'],
            ], [
                'skill_id' => $skillData['skill_id'] ?? null,
            ]);
        }
    }

    private function computeResumeStrength(array $parsed): int
    {
        $score = 20;
        if (! empty($parsed['email'])) {
            $score += 15;
        }
        if (! empty($parsed['mobile_number'])) {
            $score += 15;
        }
        if (! empty($parsed['experience_years'])) {
            $score += 15;
        }
        if (count($parsed['skills'] ?? []) >= 3) {
            $score += 20;
        }
        if (! empty($parsed['employer_details'])) {
            $score += 15;
        }

        return min(100, $score);
    }
}

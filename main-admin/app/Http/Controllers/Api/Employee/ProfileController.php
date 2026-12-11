<?php

namespace App\Http\Controllers\Api\Employee;

use App\Exceptions\QuotaExceededException;
use App\Http\Controllers\Controller;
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
use App\Models\Skill;
use App\Services\CandidateMembershipService;
use App\Services\ResumeParserService;
use App\Support\TenantContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ProfileController extends Controller
{
    public function __construct(
        private readonly TenantContext $tenantContext,
        private readonly ResumeParserService $parserService,
        private readonly CandidateMembershipService $membershipService,
    ) {
    }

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

        if (!empty($validated['first_name']) || !empty($validated['last_name']) || !empty($validated['fullname'])) {
            $first = trim((string) ($validated['first_name'] ?? $employee->first_name));
            $last = trim((string) ($validated['last_name'] ?? $employee->last_name));
            $full = trim((string) ($validated['fullname'] ?? trim($first . ' ' . $last))) ?: $employee->fullname;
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
            if (!empty($membershipUpdate)) {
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

        $request->validate([
            'resume' => 'required|file|mimes:pdf,doc,docx,txt|max:5120',
            'apply_parsed' => 'sometimes|boolean',
        ]);

        if ($profile->resume_file_path) {
            Storage::disk('public')->delete($profile->resume_file_path);
        }

        $file = $request->file('resume');
        $path = $file->store('resumes/' . $company->id, 'public');
        $originalName = $file->getClientOriginalName();

        $parsed = $this->parserService->parseFromStorage($path, $originalName);

        $skillsList = collect($parsed['skills'] ?? [])->pluck('skill_name')->implode(', ');
        $strengthScore = $this->computeResumeStrength($parsed);

        $profile->update([
            'resume_file_path' => $path,
            'resume_file_name' => $originalName,
            'resume_file_format' => strtolower($file->getClientOriginalExtension()),
            'parsed_resume_data' => $parsed,
            'resume_strength_score' => $strengthScore,
            'search_skills' => $skillsList ?: $profile->search_skills,
        ]);

        if ($request->boolean('apply_parsed')) {
            $this->syncParsedDataToProfile($employee, $profile, $parsed);
        }

        $profile->profile_completion_score = $profile->calculateCompletionScore();
        $profile->save();

        ActivityLog::record('employee.resume.uploaded', $employee, $profile, $company->id, ['filename' => $originalName], $request);

        return response()->json([
            'success' => true,
            'message' => 'Resume uploaded and parsed successfully.',
            'data' => [
                'resume_file_name' => $originalName,
                'resume_file_url' => asset('storage/' . $path),
                'parsed_resume_data' => $parsed,
                'resume_strength_score' => $strengthScore,
                'profile_completion_score' => $profile->profile_completion_score,
            ],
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
        abort_if(!$meta, 404);

        $validated = $request->validate($meta['rules']);
        $payload = array_merge($validated, [
            'employee_id' => $employee->id,
            'employee_profile_id' => $profile->id,
        ]);

        if ($section === 'skills' && empty($payload['skill_name']) && !empty($payload['skill_id'])) {
            $payload['skill_name'] = Skill::whereKey($payload['skill_id'])->value('name') ?: 'Skill';
        }
        if ($section === 'languages' && empty($payload['language_name']) && !empty($payload['language_id'])) {
            $payload['language_name'] = Language::whereKey($payload['language_id'])->value('name') ?: 'Language';
        }

        /** @var \Illuminate\Database\Eloquent\Model $item */
        $item = $meta['model']::create($payload);
        $profile->profile_completion_score = $profile->calculateCompletionScore();
        $profile->save();

        return response()->json([
            'success' => true,
            'message' => ucfirst(str_replace('-', ' ', $section)) . ' entry added.',
            'data' => $item,
        ], 201);
    }

    public function destroySectionItem(Request $request, string $section, int $id): JsonResponse
    {
        [$company, $employee, $profile] = $this->resolveContext($request);
        $meta = $this->sectionConfig($section);
        abort_if(!$meta, 404);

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

    public function updatePrivacy(Request $request): JsonResponse
    {
        [$company, $employee, $profile, $membership] = $this->resolveContext($request);

        $validated = $request->validate([
            'sharing_consent' => 'required|boolean',
            'privacy_mode' => 'required|in:private,network_discoverable,contact_restricted,network_allowed',
            'allow_email_reveal' => 'sometimes|boolean',
            'allow_mobile_reveal' => 'sometimes|boolean',
            'allow_resume_download' => 'sometimes|boolean',
            'allow_source_company_visibility' => 'sometimes|boolean',
        ]);

        $profile->update([
            'sharing_consent' => (bool) $validated['sharing_consent'],
            'privacy_mode' => $validated['privacy_mode'],
            'allow_email_reveal' => $validated['allow_email_reveal'] ?? $profile->allow_email_reveal,
            'allow_mobile_reveal' => $validated['allow_mobile_reveal'] ?? $profile->allow_mobile_reveal,
            'allow_resume_download' => $validated['allow_resume_download'] ?? $profile->allow_resume_download,
            'allow_source_company_visibility' => $validated['allow_source_company_visibility'] ?? $profile->allow_source_company_visibility,
        ]);

        if ($membership) {
            $membership->update([
                'share_profile_consent' => (bool) $validated['sharing_consent']
                    && $validated['privacy_mode'] !== 'private',
            ]);
        }

        ActivityLog::record('employee.privacy.updated', $employee, $profile, $company->id, $validated, $request);

        return response()->json([
            'success' => true,
            'message' => 'Candidate resume sharing and privacy preferences updated.',
            'data' => $this->buildProfileResponse($company, $employee, $profile->fresh(), $membership?->fresh()),
        ]);
    }

    public function createSecondaryProfile(Request $request): JsonResponse
    {
        [$company, $employee] = $this->resolveContext($request);

        if (!$company->allow_multiple_profiles_per_contact) {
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
                $slug = Str::slug($employee->fullname . '-' . Str::random(5));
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
        if (!$profile) {
            $profile = EmployeeProfile::create([
                'employee_id' => $employee->id,
                'account_employee_id' => $employee->id,
                'company_id' => $company->id,
                'public_slug' => Str::slug($employee->fullname . '-' . Str::random(4)),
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

        $payload = [
            'employee' => [
                'id' => $employee->id,
                'fullname' => $employee->fullname,
                'first_name' => $employee->first_name,
                'last_name' => $employee->last_name,
                'email' => $employee->email,
                'mobile_number' => $employee->mobile_number,
            ],
            'profile' => array_merge($profile->toArray(), [
                'resume_file_url' => $profile->resume_file_path ? asset('storage/' . ltrim($profile->resume_file_path, '/')) : null,
                'public_slug' => $profile->public_slug ?? $membership?->public_slug,
                'share_profile_consent' => (bool) ($membership?->share_profile_consent ?? false),
            ]),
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

    private function syncParsedDataToProfile(Employee $employee, EmployeeProfile $profile, array $parsed): void
    {
        if (!empty($parsed['first_name']) || !empty($parsed['last_name'])) {
            $first = $parsed['first_name'] ?: $employee->first_name;
            $last = $parsed['last_name'] ?: $employee->last_name;
            $employee->update([
                'first_name' => $first,
                'last_name' => $last,
                'fullname' => trim($first . ' ' . $last) ?: $employee->fullname,
            ]);
        }

        if (!empty($parsed['address']) && empty($profile->address_line)) {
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
        if (!empty($parsed['email'])) $score += 15;
        if (!empty($parsed['mobile_number'])) $score += 15;
        if (!empty($parsed['experience_years'])) $score += 15;
        if (count($parsed['skills'] ?? []) >= 3) $score += 20;
        if (!empty($parsed['employer_details'])) $score += 15;

        return min(100, $score);
    }
}

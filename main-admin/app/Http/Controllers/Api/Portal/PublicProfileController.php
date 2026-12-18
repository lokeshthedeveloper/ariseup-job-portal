<?php

namespace App\Http\Controllers\Api\Portal;

use App\Http\Controllers\Controller;
use App\Models\CompanyEmployee;
use App\Models\EmployeeEducation;
use App\Models\EmployeeEmployment;
use App\Models\EmployeeLanguage;
use App\Models\EmployeeOnlineProfile;
use App\Models\EmployeeProject;
use App\Models\EmployeeSkill;
use App\Services\FeatureAuthorizationService;
use App\Support\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class PublicProfileController extends Controller
{
    public function __construct(
        private readonly TenantContext $tenantContext,
        private readonly FeatureAuthorizationService $authService,
    ) {}

    public function show(string $slug): JsonResponse
    {
        $company = $this->tenantContext->company();

        if (! $this->authService->isFeatureEnabledForCompany($company->id, 'public_profiles')) {
            return response()->json(['success' => false, 'message' => 'Public candidate profiles are not enabled on this portal.'], 403);
        }

        $cleanSlug = ltrim(trim($slug), '@');

        $membership = CompanyEmployee::query()
            ->with(['employee', 'employeeProfile.city:id,name', 'employeeProfile.state:id,name', 'employeeProfile.industry:id,name', 'employeeProfile.jobRole:id,name'])
            ->where('company_id', $company->id)
            ->where('status', CompanyEmployee::STATUS_ACTIVE)
            ->where(function ($q) use ($cleanSlug) {
                $q->where('public_slug', $cleanSlug)
                    ->orWhereHas('employeeProfile', fn ($p) => $p->where('public_slug', $cleanSlug));
            })
            ->first();

        if (! $membership || ! $membership->employee || ! $membership->employeeProfile) {
            return response()->json(['success' => false, 'message' => 'Candidate profile not found.'], 404);
        }

        $profile = $membership->employeeProfile;
        if (! $profile->is_public_profile) {
            return response()->json(['success' => false, 'message' => 'This candidate profile is currently not public.'], 404);
        }

        $employee = $membership->employee;
        $isPrivate = ($profile->profile_visibility ?: $membership->profile_visibility) === 'private';
        $privacy = $profile->public_privacy_settings ?? [];

        $showEmail = ! $isPrivate && (bool) ($privacy['show_email'] ?? false);
        $showPhone = ! $isPrivate && (bool) ($privacy['show_phone'] ?? false);
        $showResume = ! $isPrivate && (bool) ($privacy['show_resume_download'] ?? true) && ! empty($profile->resume_file_path);
        $effectiveSlug = (string) ($profile->public_slug ?: $membership->public_slug ?: $cleanSlug);

        $scopeFilter = fn ($q) => $q->where('employee_id', $employee->id)
            ->where(fn ($s) => $s->where('employee_profile_id', $profile->id)->orWhereNull('employee_profile_id'));

        return response()->json([
            'success' => true,
            'data' => [
                'employee_profile_id' => $profile->id,
                'public_slug' => $profile->public_slug ?: $membership->public_slug,
                'fullname' => $employee->fullname,
                'headline' => $profile->headline,
                'summary' => $profile->summary,
                'photo_url' => $profile->photo_url,
                'public_layout' => $profile->public_layout ?? 'classic',
                'profile_visibility' => $isPrivate ? 'private' : 'public',
                'is_contact_protected' => $isPrivate,
                'location' => trim(collect([$profile->city?->name, $profile->state?->name])->filter()->implode(', ')),
                'industry' => $profile->industry?->name,
                'job_role' => $profile->jobRole?->name,
                'total_experience_years' => $profile->total_experience_years,
                'total_experience_months' => $profile->total_experience_months,
                'availability_status' => $profile->availability_status,
                'email' => $showEmail ? $employee->email : null,
                'mobile_number' => $showPhone ? $employee->mobile_number : null,
                'resume_download_url' => $showResume ? '/api/portal/profiles/'.rawurlencode($effectiveSlug).'/resume' : null,
                'show_contact_form' => (bool) ($privacy['show_contact_form'] ?? true),
                'qr_code_token' => $profile->qr_code_token,
                'skills' => EmployeeSkill::query()->tap($scopeFilter)->get(['skill_name', 'experience_years']),
                'educations' => EmployeeEducation::query()->tap($scopeFilter)->get(['course_name', 'specialization_name', 'institute_name', 'completion_year']),
                'employments' => EmployeeEmployment::query()->tap($scopeFilter)->orderByDesc('start_date')->get(['organization_name', 'designation_name', 'start_date', 'end_date', 'job_description']),
                'projects' => EmployeeProject::query()->tap($scopeFilter)->get(['project_title', 'role', 'technologies_used', 'project_details', 'project_url']),
                'languages' => EmployeeLanguage::query()->tap($scopeFilter)->get(['language_name', 'proficiency']),
                'online_profiles' => EmployeeOnlineProfile::query()->tap($scopeFilter)->get(['platform', 'url']),
            ],
        ]);
    }

    public function downloadResume(string $slug): BinaryFileResponse|JsonResponse
    {
        $company = $this->tenantContext->company();

        if (! $this->authService->isFeatureEnabledForCompany($company->id, 'public_profiles')) {
            return response()->json(['success' => false, 'message' => 'Public candidate profiles are not enabled on this portal.'], 403);
        }

        $cleanSlug = ltrim(trim($slug), '@');

        $membership = CompanyEmployee::query()
            ->with(['employeeProfile'])
            ->where('company_id', $company->id)
            ->where('status', CompanyEmployee::STATUS_ACTIVE)
            ->where(function ($q) use ($cleanSlug) {
                $q->where('public_slug', $cleanSlug)
                    ->orWhereHas('employeeProfile', fn ($p) => $p->where('public_slug', $cleanSlug));
            })
            ->first();

        $profile = $membership?->employeeProfile;
        if (! $membership || ! $profile || ! $profile->is_public_profile) {
            return response()->json(['success' => false, 'message' => 'Candidate profile not found.'], 404);
        }

        $isPrivate = ($profile->profile_visibility ?: $membership->profile_visibility) === 'private';
        $privacy = $profile->public_privacy_settings ?? [];
        $allowDownload = ! $isPrivate && (bool) ($privacy['show_resume_download'] ?? true);

        if (! $allowDownload || empty($profile->resume_file_path)) {
            return response()->json(['success' => false, 'message' => 'Resume download is not permitted for this profile.'], 403);
        }

        $relativePath = ltrim((string) $profile->resume_file_path, '/');
        if (str_contains($relativePath, '..')) {
            return response()->json(['success' => false, 'message' => 'Invalid resume path.'], 404);
        }

        $absolutePath = null;
        foreach (['local', 'public'] as $diskName) {
            $disk = Storage::disk($diskName);
            if ($disk->exists($relativePath)) {
                $absolutePath = $disk->path($relativePath);
                break;
            }
        }

        if (! $absolutePath || ! is_file($absolutePath)) {
            return response()->json(['success' => false, 'message' => 'Resume file not found.'], 404);
        }

        $filename = basename($profile->resume_file_name ?: $relativePath);
        $safeFilename = preg_replace('/[^A-Za-z0-9._-]/', '_', $filename) ?: 'candidate-resume.pdf';

        return response()->download($absolutePath, $safeFilename, [
            'Cache-Control' => 'private, no-store, max-age=0',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}

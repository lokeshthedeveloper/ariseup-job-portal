<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\ProcessResumeParsingJob;
use App\Models\Admin;
use App\Models\Education;
use App\Models\MergeEducation;
use App\Models\MergeEducationHistory;
use App\Models\MergeSkill;
use App\Models\MergeSkillHistory;
use App\Models\PlatformSetting;
use App\Models\Resume;
use App\Models\Skill;
use App\Services\DataNormalizationService;
use App\Services\ResumeReaderMsClient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NormalizationAndPrivacyController extends Controller
{
    public function __construct(
        private readonly DataNormalizationService $normalizationService,
        private readonly ResumeReaderMsClient $parserClient,
    ) {}

    public function educations(Request $request): JsonResponse
    {
        $admin = $this->requireAdmin($request);

        return response()->json([
            'success' => true,
            'data' => [
                'mappings' => MergeEducation::query()->with('canonicalEducation:id,name')->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")->orderByDesc('candidate_count')->get(),
                'histories' => MergeEducationHistory::query()->orderByDesc('id')->limit(50)->get(),
                'master_educations' => Education::query()->active()->orderBy('name')->get(['id', 'name']),
                'admin_id' => $admin->id,
            ],
        ]);
    }

    public function previewEducationMerge(Request $request): JsonResponse
    {
        $this->requireAdmin($request);
        $validated = $request->validate([
            'source_value' => 'required|string|max:255',
        ]);

        return response()->json([
            'success' => true,
            'data' => $this->normalizationService->previewEducationMerge($validated['source_value']),
        ]);
    }

    public function mergeEducation(Request $request): JsonResponse
    {
        $admin = $this->requireAdmin($request);
        $validated = $request->validate([
            'source_value' => 'required|string|max:255',
            'canonical_value' => 'required|string|max:255',
            'canonical_education_id' => 'nullable|integer|exists:educations,id',
            'merge_reason' => 'nullable|string|max:1000',
            'is_auto_apply' => 'sometimes|boolean',
        ]);

        $result = $this->normalizationService->mergeEducation($validated, $admin->id);

        return response()->json([
            'success' => true,
            'message' => "Merged education rule and updated {$result['affected_count']} candidate records.",
            'data' => $result,
        ]);
    }

    public function undoEducationMerge(Request $request, int $id): JsonResponse
    {
        $admin = $this->requireAdmin($request);
        $result = $this->normalizationService->undoEducationMerge($id, $admin->id);

        return response()->json([
            'success' => true,
            'message' => "Restored {$result['restored_count']} candidate education records.",
            'data' => $result,
        ]);
    }

    public function rejectEducation(Request $request, int $id): JsonResponse
    {
        $admin = $this->requireAdmin($request);
        $row = MergeEducation::query()->findOrFail($id);
        $row->forceFill([
            'status' => MergeEducation::STATUS_REJECTED,
            'is_auto_apply' => false,
            'merged_by' => $admin->id,
        ])->save();

        return response()->json([
            'success' => true,
            'message' => 'Education merge suggestion dismissed.',
            'data' => $row->fresh(),
        ]);
    }

    public function skills(Request $request): JsonResponse
    {
        $this->requireAdmin($request);

        return response()->json([
            'success' => true,
            'data' => [
                'mappings' => MergeSkill::query()->with('canonicalSkill:id,name')->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")->orderByDesc('candidate_count')->get(),
                'histories' => MergeSkillHistory::query()->orderByDesc('id')->limit(50)->get(),
                'master_skills' => Skill::query()->active()->orderBy('name')->get(['id', 'name']),
            ],
        ]);
    }

    public function previewSkillMerge(Request $request): JsonResponse
    {
        $this->requireAdmin($request);
        $validated = $request->validate([
            'source_value' => 'required|string|max:255',
        ]);

        return response()->json([
            'success' => true,
            'data' => $this->normalizationService->previewSkillMerge($validated['source_value']),
        ]);
    }

    public function mergeSkill(Request $request): JsonResponse
    {
        $admin = $this->requireAdmin($request);
        $validated = $request->validate([
            'source_value' => 'required|string|max:255',
            'canonical_value' => 'required|string|max:255',
            'canonical_skill_id' => 'nullable|integer|exists:skills,id',
            'merge_reason' => 'nullable|string|max:1000',
            'is_auto_apply' => 'sometimes|boolean',
        ]);

        $result = $this->normalizationService->mergeSkill($validated, $admin->id);

        return response()->json([
            'success' => true,
            'message' => "Merged skill rule and updated {$result['affected_count']} candidate records.",
            'data' => $result,
        ]);
    }

    public function undoSkillMerge(Request $request, int $id): JsonResponse
    {
        $admin = $this->requireAdmin($request);
        $result = $this->normalizationService->undoSkillMerge($id, $admin->id);

        return response()->json([
            'success' => true,
            'message' => "Restored {$result['restored_count']} candidate skill records.",
            'data' => $result,
        ]);
    }

    public function rejectSkill(Request $request, int $id): JsonResponse
    {
        $admin = $this->requireAdmin($request);
        $row = MergeSkill::query()->findOrFail($id);
        $row->forceFill([
            'status' => MergeSkill::STATUS_REJECTED,
            'is_auto_apply' => false,
            'merged_by' => $admin->id,
        ])->save();

        return response()->json([
            'success' => true,
            'message' => 'Skill merge suggestion dismissed.',
            'data' => $row->fresh(),
        ]);
    }

    public function parserMonitoring(Request $request): JsonResponse
    {
        $this->requireAdmin($request);

        $counts = [
            'pending' => Resume::query()->where('is_uploaded_resume', true)->where('parsing_status', Resume::STATUS_PENDING)->count(),
            'processing' => Resume::query()->where('is_uploaded_resume', true)->where('parsing_status', Resume::STATUS_PROCESSING)->count(),
            'retrying' => Resume::query()->where('is_uploaded_resume', true)->where('parsing_status', Resume::STATUS_RETRYING)->count(),
            'failed' => Resume::query()->where('is_uploaded_resume', true)->where('parsing_status', Resume::STATUS_FAILED)->count(),
            'completed' => Resume::query()->where('is_uploaded_resume', true)->where('parsing_status', Resume::STATUS_COMPLETED)->count(),
        ];

        $recent = Resume::query()
            ->with(['employee:id,fullname,email', 'company:id,name'])
            ->where('is_uploaded_resume', true)
            ->when($request->filled('status'), fn ($q) => $q->where('parsing_status', strtoupper((string) $request->input('status'))))
            ->orderByDesc('id')
            ->paginate(20);

        return response()->json([
            'success' => true,
            'data' => [
                'health' => $this->parserClient->healthCheck(),
                'counts' => $counts,
                'resumes' => $recent,
            ],
        ]);
    }

    public function retryResumeParse(Request $request, int $id): JsonResponse
    {
        $this->requireAdmin($request);
        $resume = Resume::query()->findOrFail($id);
        $resume->forceFill([
            'parsing_status' => Resume::STATUS_PENDING,
            'parsing_error' => null,
            'next_retry_at' => null,
        ])->save();

        ProcessResumeParsingJob::dispatch($resume->id, true);

        return response()->json([
            'success' => true,
            'message' => 'Resume parsing job dispatched.',
            'data' => $resume->fresh(),
        ]);
    }

    public function retryAllFailed(Request $request): JsonResponse
    {
        $this->requireAdmin($request);
        $resumes = Resume::query()
            ->where('is_uploaded_resume', true)
            ->whereIn('parsing_status', [Resume::STATUS_FAILED, Resume::STATUS_RETRYING])
            ->get();

        foreach ($resumes as $resume) {
            $resume->forceFill([
                'parsing_status' => Resume::STATUS_PENDING,
                'parsing_error' => null,
                'next_retry_at' => null,
            ])->save();
            ProcessResumeParsingJob::dispatch($resume->id, true);
        }

        return response()->json([
            'success' => true,
            'message' => 'Re-queued '.$resumes->count().' failed/retrying resumes.',
            'count' => $resumes->count(),
        ]);
    }

    public function getPrivacyAndAuthSettings(Request $request): JsonResponse
    {
        $this->requireAdmin($request);

        return response()->json([
            'success' => true,
            'data' => [
                'social_google_enabled' => PlatformSetting::getBool('social_google_enabled', true),
                'social_linkedin_enabled' => PlatformSetting::getBool('social_linkedin_enabled', true),
                'auth_email_password_enabled' => PlatformSetting::getBool('auth_email_password_enabled', true),
                'candidate_cross_tenant_discovery_enabled' => PlatformSetting::getBool('candidate_cross_tenant_discovery_enabled', true),
                'default_resume_access_days' => PlatformSetting::getInt('default_resume_access_days', 30),
            ],
        ]);
    }

    public function updatePrivacyAndAuthSettings(Request $request): JsonResponse
    {
        $admin = $this->requireAdmin($request);
        $validated = $request->validate([
            'social_google_enabled' => 'sometimes|boolean',
            'social_linkedin_enabled' => 'sometimes|boolean',
            'auth_email_password_enabled' => 'sometimes|boolean',
            'candidate_cross_tenant_discovery_enabled' => 'sometimes|boolean',
            'default_resume_access_days' => 'sometimes|integer|min:1|max:365',
        ]);

        foreach (['social_google_enabled', 'social_linkedin_enabled', 'auth_email_password_enabled', 'candidate_cross_tenant_discovery_enabled'] as $boolKey) {
            if (array_key_exists($boolKey, $validated)) {
                PlatformSetting::setValue($boolKey, (bool) $validated[$boolKey], 'boolean', 'auth_privacy', $admin->id);
            }
        }

        if (array_key_exists('default_resume_access_days', $validated)) {
            PlatformSetting::setValue('default_resume_access_days', (int) $validated['default_resume_access_days'], 'integer', 'auth_privacy', $admin->id);
        }

        return $this->getPrivacyAndAuthSettings($request);
    }

    private function requireAdmin(Request $request): Admin
    {
        $user = $request->user('admin') ?: $request->user();
        abort_if(! ($user instanceof Admin) || ! $user->isActive(), 403, 'Administrator access required.');

        return $user;
    }
}

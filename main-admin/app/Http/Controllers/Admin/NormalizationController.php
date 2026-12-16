<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\ProcessResumeParsingJob;
use App\Models\ActivityLog;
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
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class NormalizationController extends Controller
{
    public function __construct(
        private readonly DataNormalizationService $normalizationService,
        private readonly ResumeReaderMsClient $parserClient,
    ) {}

    public function educations()
    {
        $mappings = MergeEducation::query()
            ->with('canonicalEducation:id,name')
            ->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")
            ->orderByDesc('candidate_count')
            ->orderByDesc('id')
            ->get();

        $histories = MergeEducationHistory::query()->orderByDesc('id')->limit(50)->get();
        $masterEducations = Education::query()->active()->orderBy('name')->get(['id', 'name']);

        return view('admin.normalization.educations', compact('mappings', 'histories', 'masterEducations'));
    }

    public function mergeEducation(Request $request)
    {
        $validated = $request->validate([
            'source_value' => 'required|string|max:255',
            'canonical_value' => 'required|string|max:255',
            'canonical_education_id' => 'nullable|integer|exists:educations,id',
            'merge_reason' => 'nullable|string|max:1000',
            'is_auto_apply' => 'sometimes|boolean',
        ]);

        $admin = Auth::guard('admin')->user();
        $result = $this->normalizationService->mergeEducation([
            ...$validated,
            'is_auto_apply' => $request->boolean('is_auto_apply', true),
        ], $admin?->id);

        ActivityLog::record('admin.normalization.education_merged', $admin, $result['merge'], null, [
            'source_value' => $validated['source_value'],
            'canonical_value' => $validated['canonical_value'],
            'affected_count' => $result['affected_count'],
        ], $request);

        return back()->with('success', "Merged \"{$validated['source_value']}\" → \"{$validated['canonical_value']}\" ({$result['affected_count']} candidate records updated).");
    }

    public function undoEducation(Request $request, int $historyId)
    {
        $admin = Auth::guard('admin')->user();
        $result = $this->normalizationService->undoEducationMerge($historyId, $admin?->id);

        return back()->with('success', "Undid education merge and restored {$result['restored_count']} candidate records.");
    }

    public function rejectEducation(int $mergeId)
    {
        $admin = Auth::guard('admin')->user();
        $row = MergeEducation::query()->findOrFail($mergeId);
        $row->forceFill([
            'status' => MergeEducation::STATUS_REJECTED,
            'is_auto_apply' => false,
            'merged_by' => $admin?->id,
        ])->save();

        return back()->with('success', "Dismissed pending suggestion \"{$row->source_value}\".");
    }

    public function skills()
    {
        $mappings = MergeSkill::query()
            ->with('canonicalSkill:id,name')
            ->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")
            ->orderByDesc('candidate_count')
            ->orderByDesc('id')
            ->get();

        $histories = MergeSkillHistory::query()->orderByDesc('id')->limit(50)->get();
        $masterSkills = Skill::query()->active()->orderBy('name')->get(['id', 'name']);

        return view('admin.normalization.skills', compact('mappings', 'histories', 'masterSkills'));
    }

    public function mergeSkill(Request $request)
    {
        $validated = $request->validate([
            'source_value' => 'required|string|max:255',
            'canonical_value' => 'required|string|max:255',
            'canonical_skill_id' => 'nullable|integer|exists:skills,id',
            'merge_reason' => 'nullable|string|max:1000',
            'is_auto_apply' => 'sometimes|boolean',
        ]);

        $admin = Auth::guard('admin')->user();
        $result = $this->normalizationService->mergeSkill([
            ...$validated,
            'is_auto_apply' => $request->boolean('is_auto_apply', true),
        ], $admin?->id);

        ActivityLog::record('admin.normalization.skill_merged', $admin, $result['merge'], null, [
            'source_value' => $validated['source_value'],
            'canonical_value' => $validated['canonical_value'],
            'affected_count' => $result['affected_count'],
        ], $request);

        return back()->with('success', "Merged skill \"{$validated['source_value']}\" → \"{$validated['canonical_value']}\" ({$result['affected_count']} candidate records updated).");
    }

    public function undoSkill(int $historyId)
    {
        $admin = Auth::guard('admin')->user();
        $result = $this->normalizationService->undoSkillMerge($historyId, $admin?->id);

        return back()->with('success', "Undid skill merge and restored {$result['restored_count']} candidate records.");
    }

    public function rejectSkill(int $mergeId)
    {
        $admin = Auth::guard('admin')->user();
        $row = MergeSkill::query()->findOrFail($mergeId);
        $row->forceFill([
            'status' => MergeSkill::STATUS_REJECTED,
            'is_auto_apply' => false,
            'merged_by' => $admin?->id,
        ])->save();

        return back()->with('success', "Dismissed pending skill suggestion \"{$row->source_value}\".");
    }

    public function parserMonitoring(Request $request)
    {
        $health = $this->parserClient->healthCheck();
        $counts = [
            'pending' => Resume::query()->where('is_uploaded_resume', true)->where('parsing_status', Resume::STATUS_PENDING)->count(),
            'processing' => Resume::query()->where('is_uploaded_resume', true)->where('parsing_status', Resume::STATUS_PROCESSING)->count(),
            'retrying' => Resume::query()->where('is_uploaded_resume', true)->where('parsing_status', Resume::STATUS_RETRYING)->count(),
            'failed' => Resume::query()->where('is_uploaded_resume', true)->where('parsing_status', Resume::STATUS_FAILED)->count(),
            'completed' => Resume::query()->where('is_uploaded_resume', true)->where('parsing_status', Resume::STATUS_COMPLETED)->count(),
        ];

        $statusFilter = $request->input('status');
        $resumes = Resume::query()
            ->with(['employee:id,fullname,email', 'company:id,name'])
            ->where('is_uploaded_resume', true)
            ->when($statusFilter, fn ($q) => $q->where('parsing_status', strtoupper((string) $statusFilter)))
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.normalization.parser-monitoring', compact('health', 'counts', 'resumes', 'statusFilter'));
    }

    public function retryResumeParse(Resume $resume)
    {
        $resume->forceFill([
            'parsing_status' => Resume::STATUS_PENDING,
            'parsing_error' => null,
            'next_retry_at' => null,
        ])->save();

        ProcessResumeParsingJob::dispatch($resume->id, true);

        return back()->with('success', "Re-queued parsing job for resume #{$resume->id} ({$resume->original_filename}).");
    }

    public function retryAllFailed()
    {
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

        return back()->with('success', "Re-queued {$resumes->count()} failed/retrying resumes for parsing.");
    }

    public function privacyAndAuth()
    {
        $settings = [
            'social_google_enabled' => PlatformSetting::getBool('social_google_enabled', true),
            'social_linkedin_enabled' => PlatformSetting::getBool('social_linkedin_enabled', true),
            'auth_email_password_enabled' => PlatformSetting::getBool('auth_email_password_enabled', true),
            'candidate_cross_tenant_discovery_enabled' => PlatformSetting::getBool('candidate_cross_tenant_discovery_enabled', true),
            'default_resume_access_days' => PlatformSetting::getInt('default_resume_access_days', 30),
        ];

        return view('admin.normalization.privacy-auth', compact('settings'));
    }

    public function updatePrivacyAndAuth(Request $request)
    {
        $validated = $request->validate([
            'default_resume_access_days' => 'required|integer|min:1|max:365',
        ]);

        $adminId = Auth::guard('admin')->id();
        PlatformSetting::setValue('social_google_enabled', $request->boolean('social_google_enabled'), 'boolean', 'auth_privacy', $adminId);
        PlatformSetting::setValue('social_linkedin_enabled', $request->boolean('social_linkedin_enabled'), 'boolean', 'auth_privacy', $adminId);
        PlatformSetting::setValue('auth_email_password_enabled', $request->boolean('auth_email_password_enabled'), 'boolean', 'auth_privacy', $adminId);
        PlatformSetting::setValue('candidate_cross_tenant_discovery_enabled', $request->boolean('candidate_cross_tenant_discovery_enabled'), 'boolean', 'auth_privacy', $adminId);
        PlatformSetting::setValue('default_resume_access_days', (int) $validated['default_resume_access_days'], 'integer', 'auth_privacy', $adminId);

        ActivityLog::record('admin.privacy_auth_settings.updated', Auth::guard('admin')->user(), null, null, $request->except('_token'), $request);

        return back()->with('success', 'Global social login and candidate privacy governance settings saved.');
    }
}

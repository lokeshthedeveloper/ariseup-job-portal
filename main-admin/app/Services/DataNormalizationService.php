<?php

namespace App\Services;

use App\Models\Course;
use App\Models\Education;
use App\Models\EmployeeEducation;
use App\Models\EmployeeProfile;
use App\Models\EmployeeSkill;
use App\Models\MergeEducation;
use App\Models\MergeEducationHistory;
use App\Models\MergeSkill;
use App\Models\MergeSkillHistory;
use App\Models\Resume;
use App\Models\Skill;
use Illuminate\Support\Facades\DB;

class DataNormalizationService
{
    /**
     * Produce a compact punctuation-insensitive comparison key preserving + and # (e.g. C++, C#, B.Tech -> btech).
     */
    public function compactKey(string $raw): string
    {
        $lower = mb_strtolower(trim($raw));
        $compact = preg_replace('/[^a-z0-9\+\#]/', '', $lower);

        return is_string($compact) ? $compact : '';
    }

    /**
     * Determine broad academic level to prevent false suggestions/merges (e.g. BCA vs MCA, B.Tech vs M.Tech).
     */
    public function degreeLevel(string $raw): ?string
    {
        $key = $this->compactKey($raw);
        if ($key === '') {
            return null;
        }

        if (preg_match('/^(phd|doctor|dphil)/', $key) || str_contains($key, 'doctorate')) {
            return 'doctorate';
        }
        if (preg_match('/^(pgdiploma|pgdca|diploma|polytechnic)/', $key)) {
            return 'diploma';
        }
        if (preg_match('/^(10th|12th|hsc|ssc|highschool|matric|intermediate)/', $key)) {
            return 'school';
        }
        if (preg_match('/^(mtech|mba|mca|msc|mcom|march|mpharma|med|llm|me$|ma$|master)/', $key)
            || str_contains($key, 'masterof')) {
            return 'master';
        }
        if (preg_match('/^(btech|bba|bca|bsc|bcom|barch|bpharma|bed|llb|be$|ba$|bachelor)/', $key)
            || str_contains($key, 'bachelorof')) {
            return 'bachelor';
        }

        return null;
    }

    public function areEducationTermsSafeToSuggest(string $source, string $target): bool
    {
        $sourceKey = $this->compactKey($source);
        $targetKey = $this->compactKey($target);

        if ($sourceKey === '' || $targetKey === '') {
            return false;
        }

        $levelA = $this->degreeLevel($source);
        $levelB = $this->degreeLevel($target);

        if ($levelA !== null && $levelB !== null && $levelA !== $levelB) {
            return false;
        }

        return true;
    }

    /**
     * Resolve a raw education qualification using approved normalization rules without fuzzy auto-merging.
     *
     * @return array{canonical: string, education_id: ?int, course_id: ?int, status: string}
     */
    public function resolveEducationValue(string $rawValue, bool $recordPending = true): array
    {
        $rawTrimmed = trim($rawValue);
        $key = $this->compactKey($rawTrimmed);

        if ($rawTrimmed === '' || $key === '') {
            return [
                'canonical' => $rawTrimmed,
                'education_id' => null,
                'course_id' => null,
                'status' => 'raw',
            ];
        }

        $approved = MergeEducation::query()
            ->where('normalized_source_value', $key)
            ->where('status', MergeEducation::STATUS_APPROVED)
            ->where('is_auto_apply', true)
            ->first();

        if ($approved && $approved->canonical_value) {
            $approved->increment('candidate_count');

            return [
                'canonical' => $approved->canonical_value,
                'education_id' => $approved->canonical_education_id,
                'course_id' => null,
                'status' => 'normalized',
            ];
        }

        $exactMaster = $this->findExactEducationOrCourseMatch($key);
        if ($exactMaster) {
            return [
                'canonical' => $exactMaster['canonical'],
                'education_id' => $exactMaster['education_id'],
                'course_id' => $exactMaster['course_id'],
                'status' => 'normalized',
            ];
        }

        if ($recordPending) {
            $suggestion = $this->suggestEducationCanonical($rawTrimmed);
            $row = MergeEducation::query()->firstOrNew(['normalized_source_value' => $key]);
            if (! $row->exists) {
                $row->source_value = mb_substr($rawTrimmed, 0, 255);
                $row->status = MergeEducation::STATUS_PENDING;
                $row->is_auto_apply = false;
                $row->candidate_count = 1;
                $row->suggested_canonical_value = $suggestion['canonical'] ?? null;
                $row->suggested_similarity = $suggestion['similarity'] ?? null;
                $row->save();
            } else {
                $row->increment('candidate_count');
            }
        }

        return [
            'canonical' => $rawTrimmed,
            'education_id' => null,
            'course_id' => null,
            'status' => 'raw',
        ];
    }

    /**
     * Resolve a raw skill label using approved merge_skills rules and master skills table.
     *
     * @return array{canonical: string, skill_id: ?int, status: string}
     */
    public function resolveSkillValue(string $rawValue, bool $recordPending = true): array
    {
        $rawTrimmed = trim($rawValue);
        $key = $this->compactKey($rawTrimmed);

        if ($rawTrimmed === '' || $key === '') {
            return [
                'canonical' => $rawTrimmed,
                'skill_id' => null,
                'status' => 'raw',
            ];
        }

        $approved = MergeSkill::query()
            ->where('normalized_source_value', $key)
            ->where('status', MergeSkill::STATUS_APPROVED)
            ->where('is_auto_apply', true)
            ->first();

        if ($approved && $approved->canonical_value) {
            $approved->increment('candidate_count');

            return [
                'canonical' => $approved->canonical_value,
                'skill_id' => $approved->canonical_skill_id,
                'status' => 'normalized',
            ];
        }

        $exactSkill = $this->findExactSkillMatch($key);
        if ($exactSkill) {
            return [
                'canonical' => $exactSkill->name,
                'skill_id' => $exactSkill->id,
                'status' => 'normalized',
            ];
        }

        if ($recordPending) {
            $suggestion = $this->suggestSkillCanonical($rawTrimmed);
            $row = MergeSkill::query()->firstOrNew(['normalized_source_value' => $key]);
            if (! $row->exists) {
                $row->source_value = mb_substr($rawTrimmed, 0, 255);
                $row->status = MergeSkill::STATUS_PENDING;
                $row->is_auto_apply = false;
                $row->candidate_count = 1;
                $row->suggested_canonical_value = $suggestion['canonical'] ?? null;
                $row->suggested_similarity = $suggestion['similarity'] ?? null;
                $row->save();
            } else {
                $row->increment('candidate_count');
            }
        }

        return [
            'canonical' => $rawTrimmed,
            'skill_id' => null,
            'status' => 'raw',
        ];
    }

    /**
     * Sync parsed skills & education onto the candidate's profile while preserving verified identity & original strings.
     */
    public function syncParsedResumeToCandidate(?Resume $resume): void
    {
        if (! $resume) {
            return;
        }

        $employee = $resume->employee;
        if (! $employee) {
            return;
        }

        $profile = $resume->employeeProfile ?: $employee->profile;

        $normalizedSkills = [];
        foreach (is_array($resume->parsed_skills) ? $resume->parsed_skills : [] as $rawSkill) {
            $skillLabel = is_string($rawSkill) ? trim($rawSkill) : '';
            if ($skillLabel === '') {
                continue;
            }

            $resolved = $this->resolveSkillValue($skillLabel);
            $normalizedSkills[] = $resolved['canonical'];

            $existingSkills = EmployeeSkill::query()
                ->where('employee_id', $employee->id)
                ->when($profile?->id, fn ($q, $pid) => $q->where('employee_profile_id', $pid))
                ->get();

            $targetKey = $this->compactKey($resolved['canonical']);
            $rawKey = $this->compactKey($skillLabel);

            $duplicate = $existingSkills->first(function (EmployeeSkill $s) use ($targetKey, $rawKey) {
                return $this->compactKey((string) $s->skill_name) === $targetKey
                    || $this->compactKey((string) ($s->original_skill_name ?? '')) === $rawKey;
            });

            if (! $duplicate) {
                EmployeeSkill::query()->create([
                    'employee_id' => $employee->id,
                    'employee_profile_id' => $profile?->id,
                    'skill_id' => $resolved['skill_id'],
                    'skill_name' => mb_substr($resolved['canonical'], 0, 255),
                    'original_skill_name' => mb_substr($skillLabel, 0, 255),
                    'normalization_status' => $resolved['status'],
                ]);
            }
        }

        $normalizedEducations = [];
        foreach (is_array($resume->parsed_education) ? $resume->parsed_education : [] as $entry) {
            $rawDegree = is_array($entry)
                ? trim((string) ($entry['degree'] ?? $entry['course'] ?? $entry['title'] ?? ''))
                : trim((string) $entry);
            $institution = is_array($entry)
                ? trim((string) ($entry['institution'] ?? $entry['university'] ?? ''))
                : null;
            $year = is_array($entry) && is_numeric($entry['year'] ?? null)
                ? (int) $entry['year']
                : null;

            if ($rawDegree === '') {
                continue;
            }

            $resolved = $this->resolveEducationValue($rawDegree);
            $normalizedEducations[] = $resolved['canonical'];

            $existingEdus = EmployeeEducation::query()
                ->where('employee_id', $employee->id)
                ->when($profile?->id, fn ($q, $pid) => $q->where('employee_profile_id', $pid))
                ->get();

            $targetKey = $this->compactKey($resolved['canonical']);
            $rawKey = $this->compactKey($rawDegree);

            $duplicate = $existingEdus->first(function (EmployeeEducation $e) use ($targetKey, $rawKey) {
                return $this->compactKey((string) $e->course_name) === $targetKey
                    || $this->compactKey((string) ($e->original_course_name ?? '')) === $rawKey;
            });

            if (! $duplicate) {
                EmployeeEducation::query()->create([
                    'employee_id' => $employee->id,
                    'employee_profile_id' => $profile?->id,
                    'education_id' => $resolved['education_id'],
                    'course_id' => $resolved['course_id'],
                    'course_name' => mb_substr($resolved['canonical'], 0, 255),
                    'original_course_name' => mb_substr($rawDegree, 0, 255),
                    'normalization_status' => $resolved['status'],
                    'institute_name' => $institution ?: null,
                    'completion_year' => ($year && $year >= 1950 && $year <= 2035) ? $year : null,
                ]);
            }
        }

        if ($profile) {
            $allProfileSkills = EmployeeSkill::query()
                ->where('employee_id', $employee->id)
                ->where(function ($q) use ($profile) {
                    $q->where('employee_profile_id', $profile->id)
                        ->orWhereNull('employee_profile_id');
                })
                ->pluck('skill_name')
                ->filter()
                ->unique()
                ->values()
                ->all();

            $updates = [
                'parsed_resume_data' => [
                    'name' => $resume->parsed_name,
                    'email' => $resume->parsed_email,
                    'phone' => $resume->parsed_phone,
                    'skills' => array_values(array_unique($normalizedSkills)),
                    'education' => array_values(array_unique($normalizedEducations)),
                    'experience' => $resume->parsed_experience ?? [],
                    'sections' => $resume->parsed_sections ?? [],
                    'parsed_at' => optional($resume->last_parsed_at)->toIso8601String(),
                ],
            ];

            if (! empty($allProfileSkills)) {
                $updates['search_skills'] = implode(', ', $allProfileSkills);
            }

            if (empty($profile->summary) && is_string($resume->parsed_sections['summary'] ?? null)) {
                $summaryText = trim($resume->parsed_sections['summary']);
                if ($summaryText !== '') {
                    $updates['summary'] = $summaryText;
                }
            }

            $profile->forceFill($updates)->save();
        }
    }

    /**
     * Preview affected records before confirming an education merge.
     */
    public function previewEducationMerge(string $sourceValue): array
    {
        $sourceKey = $this->compactKey($sourceValue);
        $records = $this->matchingEmployeeEducations($sourceKey);

        return [
            'source_value' => $sourceValue,
            'normalized_source_value' => $sourceKey,
            'affected_count' => $records->count(),
            'sample_records' => $records->take(10)->map(fn (EmployeeEducation $r) => [
                'id' => $r->id,
                'employee_id' => $r->employee_id,
                'course_name' => $r->course_name,
                'original_course_name' => $r->original_course_name,
            ])->values()->all(),
        ];
    }

    /**
     * Preview affected records before confirming a skill merge.
     */
    public function previewSkillMerge(string $sourceValue): array
    {
        $sourceKey = $this->compactKey($sourceValue);
        $records = $this->matchingEmployeeSkills($sourceKey);

        return [
            'source_value' => $sourceValue,
            'normalized_source_value' => $sourceKey,
            'affected_count' => $records->count(),
            'sample_records' => $records->take(10)->map(fn (EmployeeSkill $r) => [
                'id' => $r->id,
                'employee_id' => $r->employee_id,
                'skill_name' => $r->skill_name,
                'original_skill_name' => $r->original_skill_name,
            ])->values()->all(),
        ];
    }

    /**
     * Merge a raw education value into a canonical education label + record undo snapshot.
     */
    public function mergeEducation(array $data, ?int $adminId = null): array
    {
        $sourceValue = trim((string) ($data['source_value'] ?? ''));
        $canonicalValue = trim((string) ($data['canonical_value'] ?? ''));
        $sourceKey = $this->compactKey($sourceValue);

        return DB::transaction(function () use ($sourceValue, $canonicalValue, $sourceKey, $data, $adminId) {
            $canonicalEducation = null;
            if (! empty($data['canonical_education_id'])) {
                $canonicalEducation = Education::query()->find((int) $data['canonical_education_id']);
            }
            if (! $canonicalEducation && $canonicalValue !== '') {
                $canonicalEducation = Education::query()->whereRaw('LOWER(name) = ?', [mb_strtolower($canonicalValue)])->first();
            }

            $existing = MergeEducation::query()->where('normalized_source_value', $sourceKey)->first();
            $previousCanonical = $existing?->canonical_value;
            $previousStatus = $existing?->status;

            $matchingRecords = $this->matchingEmployeeEducations($sourceKey);
            $snapshots = [];

            foreach ($matchingRecords as $record) {
                $snapshots[] = [
                    'id' => $record->id,
                    'course_name' => $record->course_name,
                    'original_course_name' => $record->original_course_name,
                    'education_id' => $record->education_id,
                    'normalization_status' => $record->normalization_status,
                ];

                $record->forceFill([
                    'original_course_name' => $record->original_course_name ?: $record->course_name,
                    'course_name' => mb_substr($canonicalValue, 0, 255),
                    'education_id' => $canonicalEducation?->id ?? $record->education_id,
                    'normalization_status' => 'normalized',
                ])->save();
            }

            $mergeRow = MergeEducation::query()->updateOrCreate(
                ['normalized_source_value' => $sourceKey],
                [
                    'source_value' => mb_substr($sourceValue, 0, 255),
                    'canonical_value' => mb_substr($canonicalValue, 0, 255),
                    'canonical_education_id' => $canonicalEducation?->id,
                    'merged_by' => $adminId,
                    'merge_reason' => $data['merge_reason'] ?? null,
                    'status' => MergeEducation::STATUS_APPROVED,
                    'candidate_count' => max((int) ($existing?->candidate_count ?? 0), count($snapshots)),
                    'is_auto_apply' => (bool) ($data['is_auto_apply'] ?? true),
                ]
            );

            $history = MergeEducationHistory::query()->create([
                'merge_education_id' => $mergeRow->id,
                'original_value' => mb_substr($sourceValue, 0, 255),
                'canonical_value' => mb_substr($canonicalValue, 0, 255),
                'previous_canonical_value' => $previousCanonical,
                'previous_status' => $previousStatus,
                'admin_id' => $adminId,
                'reason' => $data['merge_reason'] ?? null,
                'affected_records_count' => count($snapshots),
                'affected_snapshots' => $snapshots,
                'is_undone' => false,
            ]);

            return [
                'merge' => $mergeRow->fresh(),
                'history' => $history,
                'affected_count' => count($snapshots),
            ];
        });
    }

    /**
     * Undo a previously executed education merge and restore candidate education rows to exact pre-merge state.
     */
    public function undoEducationMerge(int $historyId, ?int $adminId = null): array
    {
        return DB::transaction(function () use ($historyId, $adminId) {
            /** @var MergeEducationHistory $history */
            $history = MergeEducationHistory::query()->findOrFail($historyId);

            if ($history->is_undone) {
                return [
                    'history' => $history,
                    'restored_count' => 0,
                    'already_undone' => true,
                ];
            }

            $restored = 0;
            foreach ($history->affected_snapshots ?? [] as $snap) {
                $row = EmployeeEducation::query()->find((int) ($snap['id'] ?? 0));
                if (! $row) {
                    continue;
                }

                $row->forceFill([
                    'course_name' => $snap['course_name'] ?? $row->original_course_name ?? $row->course_name,
                    'original_course_name' => $snap['original_course_name'] ?? $row->original_course_name,
                    'education_id' => $snap['education_id'] ?? null,
                    'normalization_status' => $snap['normalization_status'] ?? 'raw',
                ])->save();
                $restored++;
            }

            if ($history->mergeEducation) {
                $history->mergeEducation->forceFill([
                    'status' => MergeEducation::STATUS_UNDONE,
                    'canonical_value' => $history->previous_canonical_value,
                    'is_auto_apply' => false,
                ])->save();
            }

            $history->forceFill([
                'is_undone' => true,
                'undone_at' => now(),
                'undone_by' => $adminId,
            ])->save();

            return [
                'history' => $history->fresh(),
                'restored_count' => $restored,
                'already_undone' => false,
            ];
        });
    }

    /**
     * Merge a raw skill value into a canonical skill + record undo snapshot.
     */
    public function mergeSkill(array $data, ?int $adminId = null): array
    {
        $sourceValue = trim((string) ($data['source_value'] ?? ''));
        $canonicalValue = trim((string) ($data['canonical_value'] ?? ''));
        $sourceKey = $this->compactKey($sourceValue);

        return DB::transaction(function () use ($sourceValue, $canonicalValue, $sourceKey, $data, $adminId) {
            $canonicalSkill = null;
            if (! empty($data['canonical_skill_id'])) {
                $canonicalSkill = Skill::query()->find((int) $data['canonical_skill_id']);
            }
            if (! $canonicalSkill && $canonicalValue !== '') {
                $canonicalSkill = Skill::query()->whereRaw('LOWER(name) = ?', [mb_strtolower($canonicalValue)])->first();
            }

            $existing = MergeSkill::query()->where('normalized_source_value', $sourceKey)->first();
            $previousCanonical = $existing?->canonical_value;
            $previousStatus = $existing?->status;

            $matchingRecords = $this->matchingEmployeeSkills($sourceKey);
            $snapshots = [];
            $affectedProfileIds = [];

            foreach ($matchingRecords as $record) {
                $snapshots[] = [
                    'id' => $record->id,
                    'skill_name' => $record->skill_name,
                    'original_skill_name' => $record->original_skill_name,
                    'skill_id' => $record->skill_id,
                    'normalization_status' => $record->normalization_status,
                ];

                $record->forceFill([
                    'original_skill_name' => $record->original_skill_name ?: $record->skill_name,
                    'skill_name' => mb_substr($canonicalValue, 0, 255),
                    'skill_id' => $canonicalSkill?->id ?? $record->skill_id,
                    'normalization_status' => 'normalized',
                ])->save();

                if ($record->employee_profile_id) {
                    $affectedProfileIds[$record->employee_profile_id] = true;
                }
            }

            $this->refreshProfileSearchSkills(array_keys($affectedProfileIds));

            $mergeRow = MergeSkill::query()->updateOrCreate(
                ['normalized_source_value' => $sourceKey],
                [
                    'source_value' => mb_substr($sourceValue, 0, 255),
                    'canonical_value' => mb_substr($canonicalValue, 0, 255),
                    'canonical_skill_id' => $canonicalSkill?->id,
                    'merged_by' => $adminId,
                    'merge_reason' => $data['merge_reason'] ?? null,
                    'status' => MergeSkill::STATUS_APPROVED,
                    'candidate_count' => max((int) ($existing?->candidate_count ?? 0), count($snapshots)),
                    'is_auto_apply' => (bool) ($data['is_auto_apply'] ?? true),
                ]
            );

            $history = MergeSkillHistory::query()->create([
                'merge_skill_id' => $mergeRow->id,
                'original_value' => mb_substr($sourceValue, 0, 255),
                'canonical_value' => mb_substr($canonicalValue, 0, 255),
                'previous_canonical_value' => $previousCanonical,
                'previous_status' => $previousStatus,
                'admin_id' => $adminId,
                'reason' => $data['merge_reason'] ?? null,
                'affected_records_count' => count($snapshots),
                'affected_snapshots' => $snapshots,
                'is_undone' => false,
            ]);

            return [
                'merge' => $mergeRow->fresh(),
                'history' => $history,
                'affected_count' => count($snapshots),
            ];
        });
    }

    /**
     * Undo a previously executed skill merge and restore candidate skill rows to exact pre-merge state.
     */
    public function undoSkillMerge(int $historyId, ?int $adminId = null): array
    {
        return DB::transaction(function () use ($historyId, $adminId) {
            /** @var MergeSkillHistory $history */
            $history = MergeSkillHistory::query()->findOrFail($historyId);

            if ($history->is_undone) {
                return [
                    'history' => $history,
                    'restored_count' => 0,
                    'already_undone' => true,
                ];
            }

            $restored = 0;
            $affectedProfileIds = [];
            foreach ($history->affected_snapshots ?? [] as $snap) {
                $row = EmployeeSkill::query()->find((int) ($snap['id'] ?? 0));
                if (! $row) {
                    continue;
                }

                $row->forceFill([
                    'skill_name' => $snap['skill_name'] ?? $row->original_skill_name ?? $row->skill_name,
                    'original_skill_name' => $snap['original_skill_name'] ?? $row->original_skill_name,
                    'skill_id' => $snap['skill_id'] ?? null,
                    'normalization_status' => $snap['normalization_status'] ?? 'raw',
                ])->save();

                if ($row->employee_profile_id) {
                    $affectedProfileIds[$row->employee_profile_id] = true;
                }
                $restored++;
            }

            $this->refreshProfileSearchSkills(array_keys($affectedProfileIds));

            if ($history->mergeSkill) {
                $history->mergeSkill->forceFill([
                    'status' => MergeSkill::STATUS_UNDONE,
                    'canonical_value' => $history->previous_canonical_value,
                    'is_auto_apply' => false,
                ])->save();
            }

            $history->forceFill([
                'is_undone' => true,
                'undone_at' => now(),
                'undone_by' => $adminId,
            ])->save();

            return [
                'history' => $history->fresh(),
                'restored_count' => $restored,
                'already_undone' => false,
            ];
        });
    }

    private function matchingEmployeeEducations(string $sourceKey)
    {
        return EmployeeEducation::query()->get()->filter(function (EmployeeEducation $row) use ($sourceKey) {
            return $this->compactKey((string) $row->course_name) === $sourceKey
                || $this->compactKey((string) ($row->original_course_name ?? '')) === $sourceKey;
        })->values();
    }

    private function matchingEmployeeSkills(string $sourceKey)
    {
        return EmployeeSkill::query()->get()->filter(function (EmployeeSkill $row) use ($sourceKey) {
            return $this->compactKey((string) $row->skill_name) === $sourceKey
                || $this->compactKey((string) ($row->original_skill_name ?? '')) === $sourceKey;
        })->values();
    }

    private function refreshProfileSearchSkills(array $profileIds): void
    {
        if (empty($profileIds)) {
            return;
        }

        foreach (EmployeeProfile::query()->whereIn('id', $profileIds)->get() as $profile) {
            $skills = EmployeeSkill::query()
                ->where('employee_profile_id', $profile->id)
                ->pluck('skill_name')
                ->filter()
                ->unique()
                ->values()
                ->all();
            $profile->forceFill(['search_skills' => implode(', ', $skills)])->save();
        }
    }

    private function findExactEducationOrCourseMatch(string $key): ?array
    {
        foreach (Education::query()->active()->get(['id', 'name']) as $edu) {
            if ($this->compactKey($edu->name) === $key) {
                return [
                    'canonical' => $edu->name,
                    'education_id' => $edu->id,
                    'course_id' => null,
                ];
            }
        }

        foreach (Course::query()->active()->get(['id', 'name', 'education_id']) as $course) {
            if ($this->compactKey($course->name) === $key) {
                return [
                    'canonical' => $course->name,
                    'education_id' => $course->education_id,
                    'course_id' => $course->id,
                ];
            }
        }

        return null;
    }

    private function findExactSkillMatch(string $key): ?Skill
    {
        foreach (Skill::query()->active()->get(['id', 'name']) as $skill) {
            if ($this->compactKey($skill->name) === $key) {
                return $skill;
            }
        }

        return null;
    }

    private function suggestEducationCanonical(string $raw): array
    {
        $candidates = Education::query()->active()->pluck('name')
            ->merge(Course::query()->active()->pluck('name'))
            ->merge(MergeEducation::query()->where('status', MergeEducation::STATUS_APPROVED)->pluck('canonical_value'))
            ->filter()
            ->unique()
            ->values();

        $bestName = null;
        $bestScore = 0.0;
        $sourceKey = $this->compactKey($raw);

        foreach ($candidates as $candidate) {
            if (! $this->areEducationTermsSafeToSuggest($raw, (string) $candidate)) {
                continue;
            }
            $pct = 0.0;
            similar_text($sourceKey, $this->compactKey((string) $candidate), $pct);
            if ($pct >= 84.0 && $pct > $bestScore) {
                $bestScore = $pct;
                $bestName = (string) $candidate;
            }
        }

        return $bestName ? ['canonical' => $bestName, 'similarity' => round($bestScore, 2)] : [];
    }

    private function suggestSkillCanonical(string $raw): array
    {
        $candidates = Skill::query()->active()->pluck('name')
            ->merge(MergeSkill::query()->where('status', MergeSkill::STATUS_APPROVED)->pluck('canonical_value'))
            ->filter()
            ->unique()
            ->values();

        $bestName = null;
        $bestScore = 0.0;
        $sourceKey = $this->compactKey($raw);

        foreach ($candidates as $candidate) {
            $pct = 0.0;
            similar_text($sourceKey, $this->compactKey((string) $candidate), $pct);
            if ($pct >= 85.0 && $pct > $bestScore) {
                $bestScore = $pct;
                $bestName = (string) $candidate;
            }
        }

        return $bestName ? ['canonical' => $bestName, 'similarity' => round($bestScore, 2)] : [];
    }
}

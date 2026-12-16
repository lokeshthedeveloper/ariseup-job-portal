<?php

namespace App\Services;

use App\Models\Company;
use App\Models\Employer;
use App\Models\JobEngagement;
use App\Models\JobPosting;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class JobPostingService
{
    public function validationRules(): array
    {
        return [
            'employer_id' => 'nullable|integer|exists:employers,id',
            'display_company_name' => 'nullable|string|max:255',
            'title' => 'required|string|max:255',
            'title_hi' => 'nullable|string|max:255',
            'job_title_id' => 'nullable|exists:job_titles,id',
            'posting_tier' => ['nullable', Rule::in(JobPosting::POSTING_TIERS)],
            'employment_type' => ['required', Rule::in(JobPosting::EMPLOYMENT_TYPES)],
            'work_mode' => ['required', Rule::in(JobPosting::WORK_MODES)],
            'visibility' => ['nullable', Rule::in(JobPosting::VISIBILITIES)],
            'engagement_model' => ['nullable', Rule::in(JobEngagement::MODELS)],
            'max_interviews' => 'nullable|integer|min:1|max:500',
            'agreed_fixed_amount' => 'nullable|numeric|min:0',
            'annual_ctc_basis' => 'nullable|numeric|min:0',
            'success_fee_fixed' => 'nullable|numeric|min:0',
            'success_fee_percentage' => 'nullable|numeric|min:0|max:100',
            'campaign_budget' => 'nullable|numeric|min:0',
            'reward_per_hire' => 'nullable|numeric|min:0',
            'replacement_guarantee_days' => 'nullable|integer|min:0|max:365',
            'is_featured' => 'boolean',
            'is_urgent' => 'boolean',
            'boost_until' => 'nullable|date',
            'country_id' => 'nullable|exists:countries,id',
            'state_id' => 'nullable|exists:states,id',
            'district_id' => 'nullable|exists:districts,id',
            'city_id' => 'nullable|exists:cities,id',
            'location_text' => 'nullable|string|max:255',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
            'exp_min_years' => 'nullable|integer|min:0|max:40',
            'exp_max_years' => 'nullable|integer|min:0|max:40|gte:exp_min_years',
            'salary_type' => ['nullable', Rule::in(JobPosting::SALARY_TYPES)],
            'salary_min' => 'nullable|numeric|min:0',
            'salary_max' => 'nullable|numeric|min:0|gte:salary_min',
            'currency' => 'nullable|string|size:3',
            'hide_salary' => 'boolean',
            'benefits' => 'nullable|array',
            'benefits.*' => 'string|max:80',
            'qualification_id' => 'nullable|exists:educations,id',
            'course_id' => 'nullable|exists:courses,id',
            'specialization_id' => 'nullable|exists:specializations,id',
            'gender_preference' => 'nullable|in:any,male,female,other',
            'job_role_id' => 'nullable|exists:job_roles,id',
            'department_id' => 'nullable|exists:departments,id',
            'department_role_id' => 'nullable|exists:department_roles,id',
            'industry_id' => 'nullable|exists:industries,id',
            'service_category_id' => 'nullable|integer',
            'description' => 'required|string|max:25000',
            'description_hi' => 'nullable|string|max:25000',
            'responsibilities' => 'nullable|string|max:20000',
            'eligibility' => 'nullable|string|max:10000',
            'tags' => 'nullable|array',
            'tags.*' => 'string|max:60',
            'tags_input' => 'nullable|string|max:500',
            'vacancies' => 'nullable|integer|min:1|max:5000',
            'allow_direct_call' => 'boolean',
            'recruiter_name' => 'required_if:allow_direct_call,true,1|nullable|string|max:120',
            'recruiter_phone' => 'required_if:allow_direct_call,true,1|nullable|string|max:20',
            'call_timing' => 'required_if:allow_direct_call,true,1|nullable|string|max:120',
            'status' => ['nullable', Rule::in(JobPosting::STATUSES)],
            'expires_at' => 'nullable|date',
            'skill_ids' => 'nullable|array',
            'skill_ids.*' => 'integer|exists:skills,id',
            'language_ids' => 'nullable|array',
            'language_ids.*' => 'integer|exists:languages,id',
            'screening_questions' => 'nullable|array',
            'screening_questions.*.question_key' => 'nullable|string|max:80',
            'screening_questions.*.question_text' => 'required_with:screening_questions|string|max:500',
            'screening_questions.*.answer_type' => 'nullable|in:text,number,select,boolean',
            'screening_questions.*.options' => 'nullable|array',
            'screening_questions.*.is_required' => 'boolean',
            'screening_questions.*.is_enabled' => 'boolean',
        ];
    }

    public function save(
        array $validated,
        Company $company,
        ?Employer $employer,
        string $actorType,
        int $actorId,
        ?JobPosting $existing = null
    ): JobPosting {
        return DB::transaction(function () use ($validated, $company, $employer, $actorType, $actorId, $existing) {
            $job = $existing ?? new JobPosting;

            $tier = $validated['posting_tier'] ?? ($existing?->posting_tier ?? 'free');
            $isFeatured = array_key_exists('is_featured', $validated)
                ? (bool) $validated['is_featured']
                : ($tier === 'advance' || $tier === 'e_hire' || $tier === 'urgent' || ($existing?->is_featured ?? false));
            $isUrgent = array_key_exists('is_urgent', $validated)
                ? (bool) $validated['is_urgent']
                : ($tier === 'urgent' || ($existing?->is_urgent ?? false));

            $tags = $validated['tags'] ?? null;
            if ($tags === null && isset($validated['tags_input'])) {
                $tags = array_values(array_filter(array_map('trim', explode(',', (string) $validated['tags_input']))));
            }

            $displayName = trim((string) ($validated['display_company_name'] ?? ''));
            if ($displayName === '') {
                $displayName = $employer?->company_name ?: $employer?->fullname ?: $company->name;
            }

            $status = $validated['status'] ?? ($existing?->status ?? 'active');

            if (! $existing) {
                $job->company_id = $company->id;
                $job->employer_id = $employer?->id;
                $job->created_by_type = $actorType;
                $job->created_by_id = $actorId;
                $job->slug = $this->generateUniqueSlug($company->id, $validated['title']);
                $job->published_at = $status === 'active' ? now() : null;
            } elseif ($employer !== null) {
                $job->employer_id = $employer->id;
            } elseif (array_key_exists('employer_id', $validated)) {
                $job->employer_id = $validated['employer_id'];
            }

            if ($status === 'active' && ! $job->published_at) {
                $job->published_at = now();
            }

            $allowDirectCall = (bool) ($validated['allow_direct_call'] ?? false);

            $job->fill([
                'display_company_name' => $displayName,
                'title' => $validated['title'],
                'title_hi' => $validated['title_hi'] ?? null,
                'job_title_id' => $validated['job_title_id'] ?? null,
                'posting_tier' => $tier,
                'employment_type' => $validated['employment_type'],
                'work_mode' => $validated['work_mode'],
                'visibility' => $validated['visibility'] ?? ($existing?->visibility ?? 'tenant_only'),
                'engagement_model' => $validated['engagement_model'] ?? ($existing?->engagement_model ?? 'self_managed'),
                'is_featured' => $isFeatured,
                'is_urgent' => $isUrgent,
                'boost_until' => $validated['boost_until'] ?? $existing?->boost_until,
                'country_id' => $validated['country_id'] ?? null,
                'state_id' => $validated['state_id'] ?? null,
                'district_id' => $validated['district_id'] ?? null,
                'city_id' => $validated['city_id'] ?? null,
                'location_text' => $validated['location_text'] ?? null,
                'latitude' => $validated['latitude'] ?? null,
                'longitude' => $validated['longitude'] ?? null,
                'exp_min_years' => (int) ($validated['exp_min_years'] ?? 0),
                'exp_max_years' => $validated['exp_max_years'] ?? null,
                'salary_type' => $validated['salary_type'] ?? 'annual',
                'salary_min' => $validated['salary_min'] ?? null,
                'salary_max' => $validated['salary_max'] ?? null,
                'currency' => strtoupper((string) ($validated['currency'] ?? 'INR')),
                'hide_salary' => (bool) ($validated['hide_salary'] ?? false),
                'benefits' => array_values($validated['benefits'] ?? []),
                'qualification_id' => $validated['qualification_id'] ?? null,
                'course_id' => $validated['course_id'] ?? null,
                'specialization_id' => $validated['specialization_id'] ?? null,
                'gender_preference' => $validated['gender_preference'] ?? 'any',
                'job_role_id' => $validated['job_role_id'] ?? null,
                'department_id' => $validated['department_id'] ?? null,
                'department_role_id' => $validated['department_role_id'] ?? null,
                'industry_id' => $validated['industry_id'] ?? null,
                'service_category_id' => $validated['service_category_id'] ?? null,
                'description' => $validated['description'],
                'description_hi' => $validated['description_hi'] ?? null,
                'responsibilities' => $validated['responsibilities'] ?? null,
                'eligibility' => $validated['eligibility'] ?? null,
                'tags' => $tags ?? [],
                'vacancies' => (int) ($validated['vacancies'] ?? 1),
                'allow_direct_call' => $allowDirectCall,
                'recruiter_name' => $allowDirectCall ? ($validated['recruiter_name'] ?? null) : null,
                'recruiter_phone' => $allowDirectCall ? ($validated['recruiter_phone'] ?? null) : null,
                'call_timing' => $allowDirectCall ? ($validated['call_timing'] ?? null) : null,
                'status' => $status,
                'expires_at' => $validated['expires_at'] ?? null,
            ]);

            $job->save();

            app(JobEngagementService::class)->syncForJob($job, $validated);

            if (array_key_exists('skill_ids', $validated)) {
                $skillSync = [];
                foreach (array_unique(array_filter($validated['skill_ids'] ?? [])) as $skillId) {
                    $skillSync[(int) $skillId] = ['is_mandatory' => true];
                }
                $job->skills()->sync($skillSync);
            }

            if (array_key_exists('language_ids', $validated)) {
                $langSync = [];
                foreach (array_unique(array_filter($validated['language_ids'] ?? [])) as $langId) {
                    $langSync[(int) $langId] = ['proficiency' => 'conversational'];
                }
                $job->languages()->sync($langSync);
            }

            if (array_key_exists('screening_questions', $validated)) {
                $job->screeningQuestions()->delete();
                foreach (array_values($validated['screening_questions'] ?? []) as $index => $q) {
                    $job->screeningQuestions()->create([
                        'question_key' => $q['question_key'] ?? ('custom_'.($index + 1)),
                        'question_text' => $q['question_text'],
                        'answer_type' => $q['answer_type'] ?? 'text',
                        'options' => $q['options'] ?? null,
                        'is_required' => (bool) ($q['is_required'] ?? false),
                        'is_enabled' => (bool) ($q['is_enabled'] ?? true),
                        'sort_order' => $index + 1,
                    ]);
                }
            }

            return $job->fresh([
                'employer:id,fullname,company_name,logo,is_verified',
                'industry:id,name',
                'department:id,name',
                'jobRole:id,name',
                'qualification:id,name',
                'country:id,name',
                'state:id,name',
                'city:id,name',
                'skills:id,name',
                'languages:id,name',
                'screeningQuestions',
                'engagement.interviewLimit',
                'engagement.campaignBudget',
            ]);
        });
    }

    private function generateUniqueSlug(int $companyId, string $title): string
    {
        $base = Str::slug($title) ?: 'job-opening';
        $slug = $base;
        $counter = 1;

        while (JobPosting::withTrashed()->where('company_id', $companyId)->where('slug', $slug)->exists()) {
            $counter++;
            $slug = $base.'-'.$counter;
        }

        return $slug;
    }
}

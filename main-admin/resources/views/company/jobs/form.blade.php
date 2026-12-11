@extends('company.layouts.app')

@section('title', ($job ? 'Edit Job' : 'Create Job') . ' - ' . config('app.name'))
@section('page-title', $job ? 'Edit Job Posting' : 'Post a New Job')

@section('content')
@php
    $selectedSkills = old('skill_ids', $job?->skills->pluck('id')->all() ?? []);
    $selectedLanguages = old('language_ids', $job?->languages->pluck('id')->all() ?? []);
    $selectedBenefits = old('benefits', $job?->benefits ?? []);
    $existingQuestions = $job && $job->screeningQuestions->count() > 0
        ? $job->screeningQuestions->map(fn($q) => $q->toArray())->all()
        : $standardQuestions;
@endphp
<div class="dashboard-widg-bar d-block">
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h4 class="mb-0">{{ $job ? 'Edit: ' . $job->title : 'Create Job Posting' }}</h4>
            <a href="{{ route('company.jobs.index') }}" class="btn btn-outline-secondary btn-sm">Back to Jobs</a>
        </div>
        <div class="card-body">
            @if ($errors->any())
                <div class="alert alert-danger">
                    <ul class="mb-0">
                        @foreach ($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form action="{{ $job ? route('company.jobs.update', $job) : route('company.jobs.store') }}" method="POST" class="row g-3">
                @csrf
                @if($job) @method('PUT') @endif

                <div class="col-12"><h5 class="border-bottom pb-2">1. Core Job Details</h5></div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Assign Employer (Optional)</label>
                    <select name="employer_id" class="form-select">
                        <option value="">-- Post as {{ $company->name }} --</option>
                        @foreach($employers as $emp)
                            <option value="{{ $emp->id }}" {{ (string) old('employer_id', $job?->employer_id) === (string) $emp->id ? 'selected' : '' }}>
                                {{ $emp->company_name ?: $emp->fullname }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Display Company Name *</label>
                    <input type="text" name="display_company_name" value="{{ old('display_company_name', $job?->display_company_name ?? $company->name) }}" required class="form-control">
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Standard Job Title (Master)</label>
                    <select name="job_title_id" class="form-select">
                        <option value="">-- Custom / Other --</option>
                        @foreach($jobTitles as $jt)
                            <option value="{{ $jt->id }}" {{ (string) old('job_title_id', $job?->job_title_id) === (string) $jt->id ? 'selected' : '' }}>{{ $jt->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-6">
                    <label class="form-label fw-semibold">Job Title *</label>
                    <input type="text" name="title" value="{{ old('title', $job?->title) }}" required class="form-control">
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-semibold">Vacancies *</label>
                    <input type="number" name="vacancies" min="1" value="{{ old('vacancies', $job?->vacancies ?? 1) }}" required class="form-control">
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-semibold">Posting Tier</label>
                    <select name="posting_tier" class="form-select">
                        @foreach(\App\Models\JobPosting::POSTING_TIERS as $tier)
                            <option value="{{ $tier }}" {{ old('posting_tier', $job?->posting_tier ?? 'free') === $tier ? 'selected' : '' }}>
                                {{ ucwords(str_replace('_', ' ', $tier)) }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-semibold">Status</label>
                    <select name="status" class="form-select">
                        @foreach(\App\Models\JobPosting::STATUSES as $st)
                            <option value="{{ $st }}" {{ old('status', $job?->status ?? 'active') === $st ? 'selected' : '' }}>{{ ucfirst($st) }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-4">
                    <label class="form-label fw-semibold">Employment Type *</label>
                    <select name="employment_type" required class="form-select">
                        @foreach(\App\Models\JobPosting::EMPLOYMENT_TYPES as $type)
                            <option value="{{ $type }}" {{ old('employment_type', $job?->employment_type ?? 'full_time') === $type ? 'selected' : '' }}>
                                {{ ucwords(str_replace('_', ' ', $type)) }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Work Mode *</label>
                    <select name="work_mode" required class="form-select">
                        @foreach(\App\Models\JobPosting::WORK_MODES as $mode)
                            <option value="{{ $mode }}" {{ old('work_mode', $job?->work_mode ?? 'office') === $mode ? 'selected' : '' }}>{{ ucfirst($mode) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Visibility</label>
                    <select name="visibility" class="form-select">
                        <option value="tenant_only" {{ old('visibility', $job?->visibility ?? 'tenant_only') === 'tenant_only' ? 'selected' : '' }}>This Portal Only</option>
                        <option value="shared_network" {{ old('visibility', $job?->visibility) === 'shared_network' ? 'selected' : '' }}>Shared Network (if enabled)</option>
                    </select>
                </div>

                <div class="col-12 mt-4"><h5 class="border-bottom pb-2">2. Location, Experience & Compensation</h5></div>
                <div class="col-md-3">
                    <label class="form-label fw-semibold">Country</label>
                    <select name="country_id" id="jobCountry" class="form-select">
                        <option value="">-- Select --</option>
                        @foreach($countries as $c)
                            <option value="{{ $c->id }}" {{ (string) old('country_id', $job?->country_id) === (string) $c->id ? 'selected' : '' }}>{{ $c->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-semibold">State ID (Optional)</label>
                    <input type="number" name="state_id" value="{{ old('state_id', $job?->state_id) }}" class="form-control">
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-semibold">City ID (Optional)</label>
                    <input type="number" name="city_id" value="{{ old('city_id', $job?->city_id) }}" class="form-control">
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-semibold">Location / Area Text</label>
                    <input type="text" name="location_text" value="{{ old('location_text', $job?->location_text) }}" placeholder="e.g. Bengaluru, Indiranagar" class="form-control">
                </div>

                <div class="col-md-2">
                    <label class="form-label fw-semibold">Min Exp (Yrs)</label>
                    <input type="number" name="exp_min_years" min="0" max="40" value="{{ old('exp_min_years', $job?->exp_min_years ?? 0) }}" class="form-control">
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-semibold">Max Exp (Yrs)</label>
                    <input type="number" name="exp_max_years" min="0" max="40" value="{{ old('exp_max_years', $job?->exp_max_years ?? 5) }}" class="form-control">
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-semibold">Salary Type</label>
                    <select name="salary_type" class="form-select">
                        @foreach(\App\Models\JobPosting::SALARY_TYPES as $st)
                            <option value="{{ $st }}" {{ old('salary_type', $job?->salary_type ?? 'annual') === $st ? 'selected' : '' }}>{{ ucfirst($st) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-semibold">Currency</label>
                    <input type="text" name="currency" maxlength="3" value="{{ old('currency', $job?->currency ?? 'INR') }}" class="form-control">
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-semibold">Min Salary</label>
                    <input type="number" step="0.01" name="salary_min" value="{{ old('salary_min', $job?->salary_min) }}" class="form-control">
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-semibold">Max Salary</label>
                    <input type="number" step="0.01" name="salary_max" value="{{ old('salary_max', $job?->salary_max) }}" class="form-control">
                </div>

                <div class="col-12 d-flex flex-wrap gap-3 align-items-center">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="hide_salary" value="1" id="hideSalary" {{ old('hide_salary', $job?->hide_salary) ? 'checked' : '' }}>
                        <label class="form-check-label" for="hideSalary">Hide Salary from Candidates</label>
                    </div>
                    <strong class="ms-3">Benefits:</strong>
                    @foreach($benefitOptions as $bKey => $bLabel)
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="benefits[]" value="{{ $bKey }}" id="ben_{{ $bKey }}" {{ in_array($bKey, $selectedBenefits, true) ? 'checked' : '' }}>
                            <label class="form-check-label" for="ben_{{ $bKey }}">{{ $bLabel }}</label>
                        </div>
                    @endforeach
                </div>

                <div class="col-12 mt-4"><h5 class="border-bottom pb-2">3. Role, Industry, Skills & Qualifications</h5></div>
                <div class="col-md-3">
                    <label class="form-label fw-semibold">Industry</label>
                    <select name="industry_id" class="form-select">
                        <option value="">-- Select --</option>
                        @foreach($industries as $ind)
                            <option value="{{ $ind->id }}" {{ (string) old('industry_id', $job?->industry_id) === (string) $ind->id ? 'selected' : '' }}>{{ $ind->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-semibold">Department</label>
                    <select name="department_id" class="form-select">
                        <option value="">-- Select --</option>
                        @foreach($departments as $dept)
                            <option value="{{ $dept->id }}" {{ (string) old('department_id', $job?->department_id) === (string) $dept->id ? 'selected' : '' }}>{{ $dept->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-semibold">Job Role</label>
                    <select name="job_role_id" class="form-select">
                        <option value="">-- Select --</option>
                        @foreach($jobRoles as $jr)
                            <option value="{{ $jr->id }}" {{ (string) old('job_role_id', $job?->job_role_id) === (string) $jr->id ? 'selected' : '' }}>{{ $jr->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-semibold">Minimum Qualification</label>
                    <select name="qualification_id" class="form-select">
                        <option value="">-- Any --</option>
                        @foreach($educations as $ed)
                            <option value="{{ $ed->id }}" {{ (string) old('qualification_id', $job?->qualification_id) === (string) $ed->id ? 'selected' : '' }}>{{ $ed->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-6">
                    <label class="form-label fw-semibold">Required Skills (Ctrl/Cmd select multiple)</label>
                    <select name="skill_ids[]" multiple size="4" class="form-select">
                        @foreach($skills as $skill)
                            <option value="{{ $skill->id }}" {{ in_array($skill->id, $selectedSkills) ? 'selected' : '' }}>{{ $skill->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Spoken Languages (Optional)</label>
                    <select name="language_ids[]" multiple size="4" class="form-select">
                        @foreach($languages as $lang)
                            <option value="{{ $lang->id }}" {{ in_array($lang->id, $selectedLanguages) ? 'selected' : '' }}>{{ $lang->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-12 mt-4"><h5 class="border-bottom pb-2">4. Description, Responsibilities & Direct Call</h5></div>
                <div class="col-12">
                    <label class="form-label fw-semibold">Job Description *</label>
                    <textarea name="description" rows="5" required class="form-control">{{ old('description', $job?->description) }}</textarea>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Key Responsibilities</label>
                    <textarea name="responsibilities" rows="4" class="form-control">{{ old('responsibilities', $job?->responsibilities) }}</textarea>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Eligibility Criteria & Tags</label>
                    <textarea name="eligibility" rows="2" class="form-control mb-2" placeholder="Candidate eligibility...">{{ old('eligibility', $job?->eligibility) }}</textarea>
                    <input type="text" name="tags_input" value="{{ old('tags_input', is_array($job?->tags) ? implode(', ', $job->tags) : '') }}" placeholder="Tags comma-separated (e.g. Urgent, Immediate Joiner)" class="form-control">
                </div>

                <div class="col-12 border rounded p-3 bg-light">
                    <div class="form-check mb-2">
                        <input class="form-check-input" type="checkbox" name="allow_direct_call" value="1" id="allowDirectCall" {{ old('allow_direct_call', $job?->allow_direct_call) ? 'checked' : '' }}>
                        <label class="form-check-label fw-semibold" for="allowDirectCall">Allow candidates to call recruiter directly</label>
                    </div>
                    <div class="row g-2">
                        <div class="col-md-4">
                            <input type="text" name="recruiter_name" value="{{ old('recruiter_name', $job?->recruiter_name) }}" placeholder="Recruiter Name" class="form-control form-control-sm">
                        </div>
                        <div class="col-md-4">
                            <input type="text" name="recruiter_phone" value="{{ old('recruiter_phone', $job?->recruiter_phone) }}" placeholder="Recruiter Phone" class="form-control form-control-sm">
                        </div>
                        <div class="col-md-4">
                            <input type="text" name="call_timing" value="{{ old('call_timing', $job?->call_timing) }}" placeholder="e.g. Mon-Sat 10 AM - 6 PM" class="form-control form-control-sm">
                        </div>
                    </div>
                </div>

                <div class="col-12 mt-4"><h5 class="border-bottom pb-2">5. Screening Questions</h5></div>
                @foreach($existingQuestions as $idx => $q)
                    <div class="col-12 border rounded p-2 d-flex flex-wrap align-items-center justify-content-between gap-2">
                        <input type="hidden" name="screening_questions[{{ $idx }}][question_key]" value="{{ $q['question_key'] ?? 'custom_' . $idx }}">
                        <input type="hidden" name="screening_questions[{{ $idx }}][answer_type]" value="{{ $q['answer_type'] ?? 'text' }}">
                        @if(!empty($q['options']))
                            @foreach($q['options'] as $opt)
                                <input type="hidden" name="screening_questions[{{ $idx }}][options][]" value="{{ $opt }}">
                            @endforeach
                        @endif
                        <div class="flex-grow-1">
                            <input type="text" name="screening_questions[{{ $idx }}][question_text]" value="{{ $q['question_text'] }}" class="form-control form-control-sm" required>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="screening_questions[{{ $idx }}][is_enabled]" value="1" id="sq_en_{{ $idx }}" {{ !empty($q['is_enabled']) ? 'checked' : '' }}>
                            <label class="form-check-label small" for="sq_en_{{ $idx }}">Enabled</label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="screening_questions[{{ $idx }}][is_required]" value="1" id="sq_req_{{ $idx }}" {{ !empty($q['is_required']) ? 'checked' : '' }}>
                            <label class="form-check-label small" for="sq_req_{{ $idx }}">Required</label>
                        </div>
                    </div>
                @endforeach

                <div class="col-12 pt-3">
                    <button type="submit" class="btn btn-primary px-4">
                        {{ $job ? 'Update Job Posting' : 'Publish Job Posting' }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

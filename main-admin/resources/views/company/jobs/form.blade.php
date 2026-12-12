@extends('company.layouts.app')

@section('title', ($job ? 'Edit Job' : 'Create Job') . ' - ' . config('app.name'))
@section('page-title', $job ? 'Edit Job Posting' : 'Post a New Job')
@section('page-subtitle', $job ? 'Update job requirements, location, compensation, and screening settings.' : 'Configure role requirements, engagement options, compensation, and screening questions.')

@section('breadcrumbs')
    <li class="cp-breadcrumb-sep" aria-hidden="true">/</li>
    <li><a href="{{ route('company.jobs.index') }}">Job Postings</a></li>
    <li class="cp-breadcrumb-sep" aria-hidden="true">/</li>
    <li class="text-dark fw-semibold" aria-current="page">{{ $job ? 'Edit Job' : 'Create Job' }}</li>
@endsection

@section('page-actions')
    <a href="{{ route('company.jobs.index') }}" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left"></i> Back to Jobs
    </a>
@endsection

@section('content')
@php
    $selectedSkills = collect(old('skill_ids', $job?->skills->pluck('id')->all() ?? []))->map(fn($id) => (int) $id)->all();
    $selectedLanguages = collect(old('language_ids', $job?->languages->pluck('id')->all() ?? []))->map(fn($id) => (int) $id)->all();
    $selectedBenefits = old('benefits', $job?->benefits ?? []);
    $existingQuestions = old('screening_questions')
        ?? ($job && $job->screeningQuestions->count() > 0
            ? $job->screeningQuestions->map(fn($q) => $q->toArray())->all()
            : $standardQuestions);
@endphp

<form action="{{ $job ? route('company.jobs.update', $job) : route('company.jobs.store') }}" method="POST">
    @csrf
    @if($job) @method('PUT') @endif

    <!-- 1. Core Job Details -->
    <div class="card mb-4">
        <div class="card-header">
            <h5 class="mb-0">1. Core Job Details</h5>
        </div>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label">Assign Employer (Optional)</label>
                    <select name="employer_id" class="form-select @error('employer_id') is-invalid @enderror">
                        <option value="">-- Post as {{ $company->name }} --</option>
                        @foreach($employers as $emp)
                            <option value="{{ $emp->id }}" {{ (string) old('employer_id', $job?->employer_id) === (string) $emp->id ? 'selected' : '' }}>
                                {{ $emp->company_name ?: $emp->fullname }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Display Company Name <span class="text-danger">*</span></label>
                    <input type="text" name="display_company_name" value="{{ old('display_company_name', $job?->display_company_name ?? $company->name) }}" required class="form-control @error('display_company_name') is-invalid @enderror">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Standard Job Title (Master)</label>
                    <select name="job_title_id" class="form-select">
                        <option value="">-- Custom / Other --</option>
                        @foreach($jobTitles as $jt)
                            <option value="{{ $jt->id }}" {{ (string) old('job_title_id', $job?->job_title_id) === (string) $jt->id ? 'selected' : '' }}>{{ $jt->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-6">
                    <label class="form-label">Job Title <span class="text-danger">*</span></label>
                    <input type="text" name="title" value="{{ old('title', $job?->title) }}" required placeholder="e.g. Senior Backend Engineer" class="form-control @error('title') is-invalid @enderror">
                </div>
                <div class="col-md-2">
                    <label class="form-label">Vacancies <span class="text-danger">*</span></label>
                    <input type="number" name="vacancies" min="1" value="{{ old('vacancies', $job?->vacancies ?? 1) }}" required class="form-control">
                </div>
                <div class="col-md-2">
                    <label class="form-label">Posting Tier</label>
                    <select name="posting_tier" class="form-select">
                        @foreach(\App\Models\JobPosting::POSTING_TIERS as $tier)
                            <option value="{{ $tier }}" {{ old('posting_tier', $job?->posting_tier ?? 'free') === $tier ? 'selected' : '' }}>
                                {{ ucwords(str_replace('_', ' ', $tier)) }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Status</label>
                    <select name="status" class="form-select">
                        @foreach(\App\Models\JobPosting::STATUSES as $st)
                            <option value="{{ $st }}" {{ old('status', $job?->status ?? 'active') === $st ? 'selected' : '' }}>{{ ucfirst($st) }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-4">
                    <label class="form-label">Employment Type <span class="text-danger">*</span></label>
                    <select name="employment_type" required class="form-select">
                        @foreach(\App\Models\JobPosting::EMPLOYMENT_TYPES as $type)
                            <option value="{{ $type }}" {{ old('employment_type', $job?->employment_type ?? 'full_time') === $type ? 'selected' : '' }}>
                                {{ ucwords(str_replace('_', ' ', $type)) }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Work Mode <span class="text-danger">*</span></label>
                    <select name="work_mode" required class="form-select">
                        @foreach(\App\Models\JobPosting::WORK_MODES as $mode)
                            <option value="{{ $mode }}" {{ old('work_mode', $job?->work_mode ?? 'office') === $mode ? 'selected' : '' }}>{{ ucfirst($mode) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Visibility</label>
                    <select name="visibility" class="form-select">
                        <option value="tenant_only" {{ old('visibility', $job?->visibility ?? 'tenant_only') === 'tenant_only' ? 'selected' : '' }}>This Portal Only</option>
                        <option value="shared_network" {{ old('visibility', $job?->visibility) === 'shared_network' ? 'selected' : '' }}>Shared Network (if enabled)</option>
                    </select>
                </div>
            </div>
        </div>
    </div>

    <!-- 2. Location, Experience & Compensation -->
    <div class="card mb-4">
        <div class="card-header">
            <h5 class="mb-0">2. Location, Experience &amp; Compensation</h5>
        </div>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-3">
                    <label class="form-label">Country</label>
                    <select name="country_id" id="jobCountry" class="form-select">
                        <option value="">-- Select Country --</option>
                        @foreach($countries as $c)
                            <option value="{{ $c->id }}" {{ (string) old('country_id', $job?->country_id) === (string) $c->id ? 'selected' : '' }}>{{ $c->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">State</label>
                    <select name="state_id" id="jobState" class="form-select">
                        <option value="">-- Select State --</option>
                        @foreach($states ?? [] as $st)
                            <option value="{{ $st->id }}" {{ (string) old('state_id', $job?->state_id) === (string) $st->id ? 'selected' : '' }}>{{ $st->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">District (Filter Helper)</label>
                    <select id="jobDistrict" class="form-select">
                        <option value="">-- Select District --</option>
                        @foreach($districts ?? [] as $dist)
                            <option value="{{ $dist->id }}" {{ (string) ($selectedDistrictId ?? '') === (string) $dist->id ? 'selected' : '' }}>{{ $dist->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">City</label>
                    <select name="city_id" id="jobCity" class="form-select">
                        <option value="">-- Select City --</option>
                        @foreach($cities ?? [] as $ct)
                            <option value="{{ $ct->id }}" {{ (string) old('city_id', $job?->city_id) === (string) $ct->id ? 'selected' : '' }}>{{ $ct->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-4">
                    <label class="form-label">Location / Area Display Text</label>
                    <input type="text" name="location_text" value="{{ old('location_text', $job?->location_text) }}" placeholder="e.g. Bengaluru, Indiranagar" class="form-control">
                </div>
                <div class="col-md-2">
                    <label class="form-label">Min Exp (Yrs)</label>
                    <input type="number" name="exp_min_years" min="0" max="40" value="{{ old('exp_min_years', $job?->exp_min_years ?? 0) }}" class="form-control">
                </div>
                <div class="col-md-2">
                    <label class="form-label">Max Exp (Yrs)</label>
                    <input type="number" name="exp_max_years" min="0" max="40" value="{{ old('exp_max_years', $job?->exp_max_years ?? 5) }}" class="form-control">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Salary Type</label>
                    <select name="salary_type" class="form-select">
                        @foreach(\App\Models\JobPosting::SALARY_TYPES as $st)
                            <option value="{{ $st }}" {{ old('salary_type', $job?->salary_type ?? 'annual') === $st ? 'selected' : '' }}>{{ ucfirst($st) }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-2">
                    <label class="form-label">Currency</label>
                    <input type="text" name="currency" maxlength="3" value="{{ old('currency', $job?->currency ?? 'INR') }}" class="form-control">
                </div>
                <div class="col-md-5">
                    <label class="form-label">Min Salary</label>
                    <input type="number" step="0.01" name="salary_min" value="{{ old('salary_min', $job?->salary_min) }}" class="form-control" placeholder="e.g. 600000">
                </div>
                <div class="col-md-5">
                    <label class="form-label">Max Salary</label>
                    <input type="number" step="0.01" name="salary_max" value="{{ old('salary_max', $job?->salary_max) }}" class="form-control" placeholder="e.g. 1200000">
                </div>

                <div class="col-12 pt-2">
                    <div class="p-3 rounded border bg-light-subtle d-flex flex-wrap gap-3 align-items-center">
                        <div class="form-check mb-0">
                            <input class="form-check-input" type="checkbox" name="hide_salary" value="1" id="hideSalary" {{ old('hide_salary', $job?->hide_salary) ? 'checked' : '' }}>
                            <label class="form-check-label fw-semibold" for="hideSalary">Hide Salary from Candidates</label>
                        </div>
                        <span class="text-muted">|</span>
                        <span class="fw-semibold small text-dark">Benefits:</span>
                        @foreach($benefitOptions as $bKey => $bLabel)
                            <div class="form-check mb-0">
                                <input class="form-check-input" type="checkbox" name="benefits[]" value="{{ $bKey }}" id="ben_{{ $bKey }}" {{ in_array($bKey, $selectedBenefits, true) ? 'checked' : '' }}>
                                <label class="form-check-label small" for="ben_{{ $bKey }}">{{ $bLabel }}</label>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- 3. Role, Industry, Skills & Qualifications -->
    <div class="card mb-4">
        <div class="card-header">
            <h5 class="mb-0">3. Role, Industry, Skills &amp; Qualifications</h5>
        </div>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-3">
                    <label class="form-label">Industry</label>
                    <select name="industry_id" class="form-select">
                        <option value="">-- Select --</option>
                        @foreach($industries as $ind)
                            <option value="{{ $ind->id }}" {{ (string) old('industry_id', $job?->industry_id) === (string) $ind->id ? 'selected' : '' }}>{{ $ind->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Department</label>
                    <select name="department_id" class="form-select">
                        <option value="">-- Select --</option>
                        @foreach($departments as $dept)
                            <option value="{{ $dept->id }}" {{ (string) old('department_id', $job?->department_id) === (string) $dept->id ? 'selected' : '' }}>{{ $dept->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Job Role</label>
                    <select name="job_role_id" class="form-select">
                        <option value="">-- Select --</option>
                        @foreach($jobRoles as $jr)
                            <option value="{{ $jr->id }}" {{ (string) old('job_role_id', $job?->job_role_id) === (string) $jr->id ? 'selected' : '' }}>{{ $jr->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Minimum Qualification</label>
                    <select name="qualification_id" class="form-select">
                        <option value="">-- Any --</option>
                        @foreach($educations as $ed)
                            <option value="{{ $ed->id }}" {{ (string) old('qualification_id', $job?->qualification_id) === (string) $ed->id ? 'selected' : '' }}>{{ $ed->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-6">
                    <label class="form-label">Required Skills <span class="text-muted fw-normal">(Hold Ctrl/Cmd to select multiple)</span></label>
                    <select name="skill_ids[]" multiple size="5" class="form-select">
                        @foreach($skills as $skill)
                            <option value="{{ $skill->id }}" {{ in_array((int) $skill->id, $selectedSkills, true) ? 'selected' : '' }}>{{ $skill->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Spoken Languages <span class="text-muted fw-normal">(Optional)</span></label>
                    <select name="language_ids[]" multiple size="5" class="form-select">
                        @foreach($languages as $lang)
                            <option value="{{ $lang->id }}" {{ in_array((int) $lang->id, $selectedLanguages, true) ? 'selected' : '' }}>{{ $lang->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>
    </div>

    <!-- 4. Description, Responsibilities & Direct Call -->
    <div class="card mb-4">
        <div class="card-header">
            <h5 class="mb-0">4. Description, Responsibilities &amp; Direct Call</h5>
        </div>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-12">
                    <label class="form-label">Job Description <span class="text-danger">*</span></label>
                    <textarea name="description" rows="5" required class="form-control @error('description') is-invalid @enderror" placeholder="Outline role summary, team context, and core expectations...">{{ old('description', $job?->description) }}</textarea>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Key Responsibilities</label>
                    <textarea name="responsibilities" rows="4" class="form-control" placeholder="List day-to-day responsibilities...">{{ old('responsibilities', $job?->responsibilities) }}</textarea>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Eligibility Criteria</label>
                    <textarea name="eligibility" rows="2" class="form-control mb-3" placeholder="Candidate eligibility...">{{ old('eligibility', $job?->eligibility) }}</textarea>
                    <label class="form-label">Tags (Comma-separated)</label>
                    <input type="text" name="tags_input" value="{{ old('tags_input', is_array($job?->tags) ? implode(', ', $job->tags) : '') }}" placeholder="e.g. Urgent, Immediate Joiner, Hybrid" class="form-control">
                </div>

                <div class="col-12">
                    <div class="border rounded p-3 bg-light-subtle">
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
                </div>
            </div>
        </div>
    </div>

    <!-- 5. Screening Questions -->
    <div class="card mb-4">
        <div class="card-header">
            <h5 class="mb-0">5. Screening Questions</h5>
        </div>
        <div class="card-body">
            <div class="d-flex flex-column gap-2">
                @foreach($existingQuestions as $idx => $q)
                    <div class="border rounded p-3 d-flex flex-wrap align-items-center justify-content-between gap-3 bg-white">
                        <input type="hidden" name="screening_questions[{{ $idx }}][question_key]" value="{{ $q['question_key'] ?? 'custom_' . $idx }}">
                        <input type="hidden" name="screening_questions[{{ $idx }}][answer_type]" value="{{ $q['answer_type'] ?? 'text' }}">
                        @if(!empty($q['options']))
                            @foreach($q['options'] as $opt)
                                <input type="hidden" name="screening_questions[{{ $idx }}][options][]" value="{{ $opt }}">
                            @endforeach
                        @endif
                        <div class="flex-grow-1" style="min-width: 240px;">
                            <input type="text" name="screening_questions[{{ $idx }}][question_text]" value="{{ $q['question_text'] ?? '' }}" class="form-control form-control-sm" required>
                        </div>
                        <div class="d-flex align-items-center gap-3">
                            <div class="form-check mb-0">
                                <input class="form-check-input" type="checkbox" name="screening_questions[{{ $idx }}][is_enabled]" value="1" id="sq_en_{{ $idx }}" {{ !empty($q['is_enabled']) ? 'checked' : '' }}>
                                <label class="form-check-label small" for="sq_en_{{ $idx }}">Enabled</label>
                            </div>
                            <div class="form-check mb-0">
                                <input class="form-check-input" type="checkbox" name="screening_questions[{{ $idx }}][is_required]" value="1" id="sq_req_{{ $idx }}" {{ !empty($q['is_required']) ? 'checked' : '' }}>
                                <label class="form-check-label small" for="sq_req_{{ $idx }}">Required</label>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
        <div class="card-footer d-flex justify-content-between align-items-center">
            <a href="{{ route('company.jobs.index') }}" class="btn btn-outline-secondary">Cancel</a>
            <button type="submit" class="btn btn-primary px-4">
                <i class="bi bi-check-lg"></i>
                {{ $job ? 'Update Job Posting' : 'Publish Job Posting' }}
            </button>
        </div>
    </div>
</form>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const countryEl = document.getElementById('jobCountry');
    const stateEl = document.getElementById('jobState');
    const districtEl = document.getElementById('jobDistrict');
    const cityEl = document.getElementById('jobCity');

    const resetSelect = (el, label) => {
        if (!el) return;
        el.innerHTML = `<option value="">-- ${label} --</option>`;
    };

    const populateSelect = async (url, targetEl, placeholder) => {
        resetSelect(targetEl, 'Loading...');
        try {
            const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
            const items = await res.json();
            resetSelect(targetEl, placeholder);
            if (Array.isArray(items)) {
                items.forEach((item) => {
                    const opt = document.createElement('option');
                    opt.value = item.id;
                    opt.textContent = item.name;
                    targetEl.appendChild(opt);
                });
            }
        } catch (err) {
            resetSelect(targetEl, placeholder);
        }
    };

    countryEl?.addEventListener('change', () => {
        resetSelect(districtEl, 'Select District');
        resetSelect(cityEl, 'Select City');
        if (!countryEl.value) {
            resetSelect(stateEl, 'Select State');
            return;
        }
        populateSelect(`{{ url('/company/get-states') }}/${countryEl.value}`, stateEl, 'Select State');
    });

    stateEl?.addEventListener('change', () => {
        resetSelect(cityEl, 'Select City');
        if (!stateEl.value) {
            resetSelect(districtEl, 'Select District');
            return;
        }
        populateSelect(`{{ url('/company/get-districts') }}/${stateEl.value}`, districtEl, 'Select District');
    });

    districtEl?.addEventListener('change', () => {
        if (!districtEl.value) {
            resetSelect(cityEl, 'Select City');
            return;
        }
        populateSelect(`{{ url('/company/get-cities') }}/${districtEl.value}`, cityEl, 'Select City');
    });
});
</script>
@endpush

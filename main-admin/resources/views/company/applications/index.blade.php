@extends('company.layouts.app')

@section('title', 'Applications ATS - ' . config('app.name'))
@section('page-title', 'ATS Hiring Pipeline')

@section('content')
<div class="dashboard-widg-bar d-block">
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div>
                <h4 class="mb-0">All Job Applications ({{ $company->name }})</h4>
                <small class="text-muted">View, filter, shortlist, schedule interviews, and send offer letters across all company jobs.</small>
            </div>
        </div>
        <div class="card-body">
            <form method="GET" action="{{ route('company.applications.index') }}" class="row g-2 mb-4">
                <div class="col-md-3">
                    <input type="text" name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="Search candidate name/email...">
                </div>
                <div class="col-md-3">
                    <select name="job_posting_id" class="form-select form-select-sm">
                        <option value="">All Jobs</option>
                        @foreach($jobs as $j)
                            <option value="{{ $j->id }}" {{ (string) request('job_posting_id') === (string) $j->id ? 'selected' : '' }}>{{ $j->title }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="employer_id" class="form-select form-select-sm">
                        <option value="">All Employers</option>
                        @foreach($employers as $e)
                            <option value="{{ $e->id }}" {{ (string) request('employer_id') === (string) $e->id ? 'selected' : '' }}>{{ $e->company_name ?: $e->fullname }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="stage_id" class="form-select form-select-sm">
                        <option value="">All Stages</option>
                        @foreach($pipeline->stages as $st)
                            <option value="{{ $st->id }}" {{ (string) request('stage_id') === (string) $st->id ? 'selected' : '' }}>{{ $st->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2 d-grid">
                    <button type="submit" class="btn btn-outline-secondary btn-sm">Filter</button>
                </div>
            </form>

            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th>Candidate</th>
                            <th>Job Role</th>
                            <th>Stage</th>
                            <th>Rating</th>
                            <th>Applied</th>
                            <th width="210">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($applications as $app)
                            <tr>
                                <td>
                                    <strong>{{ $app->employee?->fullname }}</strong>
                                    <div class="small text-muted">{{ $app->employee?->email }}</div>
                                </td>
                                <td>
                                    <strong>{{ $app->jobPosting?->title }}</strong>
                                    <div class="small text-muted">{{ $app->jobPosting?->display_company_name }}</div>
                                </td>
                                <td>
                                    <span class="badge text-white" style="background-color: {{ $app->currentStage?->color ?? '#4f46e5' }};">
                                        {{ $app->currentStage?->name ?? ucwords(str_replace('_', ' ', $app->status)) }}
                                    </span>
                                </td>
                                <td>{{ $app->rating ? $app->rating . '/5' : '—' }}</td>
                                <td class="small text-muted">{{ $app->applied_at?->format('d M Y') }}</td>
                                <td>
                                    <a href="{{ route('company.applications.show', $app) }}" class="btn btn-sm btn-primary">Review & Manage</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-muted py-4">No applications submitted yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mt-3">{{ $applications->links() }}</div>
        </div>
    </div>
</div>
@endsection

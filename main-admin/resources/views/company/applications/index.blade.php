@extends('company.layouts.app')

@section('title', 'Applications ATS - ' . config('app.name'))
@section('page-title', 'ATS Hiring Pipeline')
@section('page-subtitle', 'Track, filter, shortlist, schedule interviews, and issue offers across ' . $company->name . ' jobs.')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('company.dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item active" aria-current="page">ATS Applications</li>
@endsection

@section('content')
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
            <h5 class="mb-0">All Job Applications ({{ $company->name }})</h5>
            <small class="text-muted">Click any application to advance stages, log notes, or send interview invites.</small>
        </div>
    </div>

    <div class="card-body">
        <form method="GET" action="{{ route('company.applications.index') }}" class="row g-2 mb-4">
            <div class="col-md-3">
                <input type="text" name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="Search candidate name or email...">
            </div>
            <div class="col-md-3">
                <select name="job_posting_id" class="form-select form-select-sm">
                    <option value="">All Jobs</option>
                    @foreach($jobs as $j)
                        <option value="{{ $j->id }}" @selected((string) request('job_posting_id') === (string) $j->id)>{{ $j->title }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <select name="employer_id" class="form-select form-select-sm">
                    <option value="">All Employers</option>
                    @foreach($employers as $e)
                        <option value="{{ $e->id }}" @selected((string) request('employer_id') === (string) $e->id)>{{ $e->company_name ?: $e->fullname }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <select name="stage_id" class="form-select form-select-sm">
                    <option value="">All Stages</option>
                    @foreach($pipeline->stages as $st)
                        <option value="{{ $st->id }}" @selected((string) request('stage_id') === (string) $st->id)>{{ $st->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-primary btn-sm flex-grow-1">Filter</button>
                @if(request()->anyFilled(['q', 'job_posting_id', 'employer_id', 'stage_id']))
                    <a href="{{ route('company.applications.index') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
                @endif
            </div>
        </form>

        @if($applications->isEmpty())
            @include('company.components.empty-state', [
                'icon' => 'fa-layer-group',
                'title' => 'No applications matched',
                'description' => request()->anyFilled(['q', 'job_posting_id', 'employer_id', 'stage_id'])
                    ? 'No applications match your current filter selection.'
                    : 'No candidate applications have been submitted for this company yet.',
                'actionLabel' => request()->anyFilled(['q', 'job_posting_id', 'employer_id', 'stage_id']) ? 'Clear Filters' : null,
                'actionUrl' => request()->anyFilled(['q', 'job_posting_id', 'employer_id', 'stage_id']) ? route('company.applications.index') : null,
            ])
        @else
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Candidate</th>
                            <th>Job Role</th>
                            <th>Stage</th>
                            <th>Rating</th>
                            <th>Applied</th>
                            <th style="width: 190px;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($applications as $app)
                            <tr>
                                <td>
                                    <div class="fw-semibold">{{ $app->employee?->fullname ?? 'Candidate' }}</div>
                                    <div class="small text-muted">{{ $app->employee?->email ?? '—' }}</div>
                                </td>
                                <td>
                                    <div class="fw-semibold">{{ $app->jobPosting?->title ?? '—' }}</div>
                                    <div class="small text-muted">{{ $app->jobPosting?->display_company_name }}</div>
                                </td>
                                <td>
                                    <span class="badge text-white" style="background-color: {{ $app->currentStage?->color ?? '#4f46e5' }};">
                                        {{ $app->currentStage?->name ?? ucwords(str_replace('_', ' ', $app->status)) }}
                                    </span>
                                </td>
                                <td>{{ $app->rating ? $app->rating . '/5' : '—' }}</td>
                                <td class="small text-muted">{{ $app->applied_at?->format('d M Y') ?? '—' }}</td>
                                <td>
                                    <a href="{{ route('company.applications.show', $app) }}" class="btn btn-sm btn-primary">Review &amp; Manage</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
    @if($applications->hasPages())
        <div class="card-footer bg-white d-flex justify-content-end">
            {{ $applications->links() }}
        </div>
    @endif
</div>
@endsection

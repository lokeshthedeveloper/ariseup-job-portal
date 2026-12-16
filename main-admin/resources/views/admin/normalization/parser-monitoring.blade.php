@extends('layouts.admin')

@section('title', 'Resume Parser Monitoring')
@section('page-title', 'Resume Parser Monitoring')
@section('page-subtitle', 'Monitor ResumeReaderMs service availability, queued retries, and failed parse logs.')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item active" aria-current="page">Resume Parser Monitor</li>
@endsection

@section('content')
<div class="card shadow-sm mb-4">
    <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div>
            <h6 class="mb-1 fw-semibold">ResumeReaderMs Health Status</h6>
            <div class="small text-muted">Endpoint: <code>{{ $health['url'] }}</code></div>
        </div>
        <div class="d-flex align-items-center gap-3">
            @if($health['healthy'])
                <span class="badge bg-success px-3 py-2">HEALTHY</span>
            @else
                <span class="badge bg-danger px-3 py-2">UNAVAILABLE ({{ $health['error'] ?? 'HTTP ' . ($health['status_code'] ?? 'ERR') }})</span>
            @endif
            <form method="POST" action="{{ route('admin.parser-monitoring.retry-failed') }}">
                @csrf
                <button type="submit" class="btn btn-sm btn-primary">Retry All Failed / Retrying</button>
            </form>
        </div>
    </div>
</div>

<div class="row g-3 mb-4">
    @foreach([
        ['label' => 'Pending', 'key' => 'pending', 'color' => 'secondary'],
        ['label' => 'Processing', 'key' => 'processing', 'color' => 'info'],
        ['label' => 'Retrying', 'key' => 'retrying', 'color' => 'warning'],
        ['label' => 'Failed', 'key' => 'failed', 'color' => 'danger'],
        ['label' => 'Completed', 'key' => 'completed', 'color' => 'success'],
    ] as $stat)
        <div class="col-6 col-md">
            <div class="card shadow-sm h-100">
                <div class="card-body">
                    <div class="small text-muted">{{ $stat['label'] }}</div>
                    <div class="fs-4 fw-bold text-{{ $stat['color'] }}">{{ $counts[$stat['key']] ?? 0 }}</div>
                </div>
            </div>
        </div>
    @endforeach
</div>

<div class="card shadow-sm">
    <div class="card-header bg-white d-flex justify-content-between align-items-center flex-wrap gap-2">
        <h6 class="mb-0 fw-semibold">Uploaded Resumes Queue</h6>
        <form method="GET" class="d-flex gap-2">
            <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
                <option value="">All Statuses</option>
                @foreach(['PENDING', 'PROCESSING', 'RETRYING', 'FAILED', 'COMPLETED'] as $st)
                    <option value="{{ $st }}" @selected(strtoupper((string) $statusFilter) === $st)>{{ $st }}</option>
                @endforeach
            </select>
        </form>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Candidate</th>
                    <th>Company</th>
                    <th>Filename</th>
                    <th>Status</th>
                    <th>Attempts</th>
                    <th>Next Retry / Parsed</th>
                    <th>Error</th>
                    <th class="text-end">Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse($resumes as $r)
                    <tr>
                        <td>#{{ $r->id }}</td>
                        <td>{{ $r->employee?->fullname ?: 'Candidate #' . $r->employee_id }}</td>
                        <td class="small">{{ $r->company?->name ?: 'Global' }}</td>
                        <td class="small"><code>{{ $r->original_filename ?: $r->title }}</code></td>
                        <td>
                            <span class="badge bg-{{ $r->parsing_status === 'COMPLETED' ? 'success' : ($r->parsing_status === 'FAILED' ? 'danger' : ($r->parsing_status === 'RETRYING' ? 'warning text-dark' : 'secondary')) }}">
                                {{ $r->parsing_status ?? 'PENDING' }}
                            </span>
                        </td>
                        <td>{{ $r->parsing_attempts }}</td>
                        <td class="small text-muted">
                            @if($r->next_retry_at)
                                Retry: {{ $r->next_retry_at->diffForHumans() }}
                            @elseif($r->last_parsed_at)
                                Parsed: {{ $r->last_parsed_at->format('d M H:i') }}
                            @else
                                —
                            @endif
                        </td>
                        <td class="small text-danger" style="max-width: 240px;">{{ \Illuminate\Support\Str::limit((string) $r->parsing_error, 80) ?: '—' }}</td>
                        <td class="text-end">
                            <form method="POST" action="{{ route('admin.parser-monitoring.retry', $r) }}" class="d-inline">
                                @csrf
                                <button type="submit" class="btn btn-sm btn-outline-primary py-0 px-2">Retry Parse</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="text-center text-muted py-4">No uploaded resumes match filter criteria.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-footer bg-white">{{ $resumes->links() }}</div>
</div>
@endsection

@extends('company.layouts.app')

@section('title', 'Resume Search & Talent Network')
@section('page-title', 'Resume Search & Unlock Marketplace')

@section('content')
<div class="dashboard-content">
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show">{{ session('success') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show">{{ session('error') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    @endif

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div class="btn-group">
                <a href="{{ route('company.candidates.search', ['mode' => 'internal']) }}" class="btn btn-{{ $mode === 'internal' ? 'primary' : 'outline-primary' }}">Internal Search</a>
                <a href="{{ route('company.candidates.search', ['mode' => 'network']) }}" class="btn btn-{{ $mode === 'network' ? 'dark' : 'outline-dark' }}">
                    Talent Network Search
                    @if(!$canNetwork)<span class="badge bg-secondary ms-1">Locked</span>@endif
                </a>
            </div>
            <div class="small">
                <strong>Wallet:</strong>
                Unlock Credits: <span class="badge bg-primary">{{ number_format((float) $wallet->total_credits, 2) }}</span>
                Email: <span class="badge bg-info text-dark">{{ $wallet->email_credits }}</span>
                SMS: <span class="badge bg-secondary">{{ $wallet->sms_credits }}</span>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <form method="GET" action="{{ route('company.candidates.search') }}" class="row g-2 mb-3">
                <input type="hidden" name="mode" value="{{ $mode }}">
                <div class="col-md-6">
                    <input type="text" name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="Search skills, job headline, summary...">
                </div>
                <div class="col-md-3">
                    <input type="number" name="min_exp" value="{{ request('min_exp') }}" class="form-control form-control-sm" placeholder="Min Years Experience">
                </div>
                <div class="col-md-3">
                    <button type="submit" class="btn btn-sm btn-primary w-100">Search Resumes</button>
                </div>
            </form>

            @if($searchError)
                <div class="alert alert-warning mb-0">{{ $searchError }}</div>
            @elseif($candidates)
                <div class="row g-3">
                    @forelse($candidates as $cand)
                        <div class="col-md-6">
                            <div class="card h-100 border {{ $cand['is_cross_company'] ? 'border-info' : '' }}">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                        <div>
                                            <h6 class="mb-0">{{ $cand['display_name'] }}</h6>
                                            <small class="text-muted">{{ $cand['headline'] ?? 'Candidate Profile' }}</small>
                                        </div>
                                        <span class="badge bg-{{ $cand['is_cross_company'] ? 'info text-dark' : 'light text-dark border' }}">
                                            {{ $cand['badge_label'] }}
                                        </span>
                                    </div>
                                    <div class="small text-muted mb-2">
                                        Experience: {{ $cand['total_experience_years'] ?? 0 }} yrs ·
                                        Location: {{ collect([$cand['city'], $cand['state']])->filter()->implode(', ') ?: 'N/A' }}
                                        @if($cand['is_cross_company'])
                                            · Source: <strong>{{ $cand['source_company_name'] }}</strong>
                                        @endif
                                    </div>
                                    <div class="mb-2">
                                        @foreach(array_slice($cand['skills'] ?? [], 0, 5) as $skill)
                                            <span class="badge bg-light text-dark border me-1">{{ $skill }}</span>
                                        @endforeach
                                    </div>
                                    <div class="small mb-3">
                                        <div>Email: <code>{{ $cand['email'] ?? 'Restricted' }}</code></div>
                                        <div>Mobile: <code>{{ $cand['mobile_number'] ?? 'Restricted' }}</code></div>
                                    </div>

                                    @if(!$cand['unlocked'])
                                        <form action="{{ route('company.candidates.unlock', $cand['company_employee_id']) }}" method="POST">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-primary">Unlock Resume &amp; Contact</button>
                                        </form>
                                    @else
                                        <div class="d-flex flex-wrap gap-2 align-items-center">
                                            <span class="badge bg-success">Unlocked</span>
                                            @if($cand['resume_file_url'])
                                                <a href="{{ $cand['resume_file_url'] }}" target="_blank" class="btn btn-sm btn-outline-primary">Download Resume</a>
                                            @endif
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="col-12 text-center text-muted py-4">No matching candidates found for this search filter.</div>
                    @endforelse
                </div>
                <div class="mt-3">{{ $candidates->links() }}</div>
            @endif
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white"><h5 class="mb-0">Recent Resume Unlock History</h5></div>
        <div class="table-responsive">
            <table class="table table-sm mb-0">
                <thead><tr><th>Candidate</th><th>Type</th><th>Source Company</th><th>Credits Charged</th><th>Unlocked At</th></tr></thead>
                <tbody>
                    @forelse($recentUnlocks as $u)
                        <tr>
                            <td>{{ $u->employee?->fullname ?? 'Candidate #' . $u->employee_id }}</td>
                            <td><span class="badge bg-{{ $u->is_cross_company ? 'info text-dark' : 'secondary' }}">{{ $u->is_cross_company ? 'Talent Network' : 'Internal' }}</span></td>
                            <td>{{ $u->is_cross_company ? ($u->sourceCompany?->name ?? 'Partner') : $company->name }}</td>
                            <td>{{ $u->credits_charged }}</td>
                            <td>{{ $u->unlocked_at?->format('d M Y H:i') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted py-3">No resumes unlocked yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

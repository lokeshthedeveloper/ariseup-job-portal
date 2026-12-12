@extends('company.layouts.app')

@section('title', 'Resume Search & Talent Network')
@section('page-title', 'Resume Search & Unlock Marketplace')
@section('page-subtitle', 'Search internal company candidates or unlock verified cross-company talent profiles.')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('company.dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item"><a href="{{ route('company.employees.index') }}">Candidates</a></li>
    <li class="breadcrumb-item active" aria-current="page">Resume Search</li>
@endsection

@section('page-actions')
    <a href="{{ route('company.wallet.index') }}" class="btn btn-outline-primary btn-sm">
        <i class="fa-solid fa-wallet"></i> Credit Wallet
    </a>
@endsection

@section('content')
<div class="card mb-4">
    <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div class="btn-group">
            <a href="{{ route('company.candidates.search', ['mode' => 'internal']) }}" class="btn btn-sm btn-{{ $mode === 'internal' ? 'primary' : 'outline-primary' }}">
                Internal Search
            </a>
            <a href="{{ route('company.candidates.search', ['mode' => 'network']) }}" class="btn btn-sm btn-{{ $mode === 'network' ? 'dark' : 'outline-dark' }}">
                Talent Network Search
                @if(!$canNetwork)
                    <span class="badge bg-secondary ms-1">Locked</span>
                @endif
            </a>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2 small">
            <span class="fw-semibold text-muted">Wallet:</span>
            <span class="cp-badge-soft-primary">Unlock: {{ number_format((float) $wallet->total_credits, 2) }}</span>
            <span class="cp-badge-soft-info">Email: {{ $wallet->email_credits }}</span>
            <span class="cp-badge-soft-secondary">SMS: {{ $wallet->sms_credits }}</span>
        </div>
    </div>
</div>

<div class="card mb-4">
    <div class="card-body">
        <form method="GET" action="{{ route('company.candidates.search') }}" class="row g-2 mb-4">
            <input type="hidden" name="mode" value="{{ $mode }}">
            <div class="col-md-5">
                <input type="text" name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="Search skills, job headline, summary...">
            </div>
            <div class="col-md-3">
                <input type="number" name="min_exp" min="0" value="{{ request('min_exp') }}" class="form-control form-control-sm" placeholder="Min Years Experience">
            </div>
            <div class="col-md-4 d-flex gap-2">
                <button type="submit" class="btn btn-sm btn-primary flex-grow-1">Search Resumes</button>
                @if(request()->filled('q') || request()->filled('min_exp'))
                    <a href="{{ route('company.candidates.search', ['mode' => $mode]) }}" class="btn btn-sm btn-outline-secondary">Reset</a>
                @endif
            </div>
        </form>

        @if($searchError)
            <div class="alert alert-warning mb-0">{{ $searchError }}</div>
        @elseif($candidates)
            @if($candidates->isEmpty())
                @include('company.components.empty-state', [
                    'icon' => 'fa-magnifying-glass',
                    'title' => 'No matching candidates found',
                    'description' => 'Try broadening your keyword or lowering the minimum years of experience.',
                ])
            @else
                <div class="row g-3">
                    @foreach($candidates as $cand)
                        <div class="col-md-6">
                            <div class="card h-100 border {{ $cand['is_cross_company'] ? 'border-info' : '' }}">
                                <div class="card-body d-flex flex-column justify-content-between">
                                    <div>
                                        <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                            <div>
                                                <h6 class="mb-0 fw-semibold">{{ $cand['display_name'] }}</h6>
                                                <small class="text-muted">{{ $cand['headline'] ?? 'Candidate Profile' }}</small>
                                            </div>
                                            <span class="{{ $cand['is_cross_company'] ? 'cp-badge-soft-info' : 'cp-badge-soft-secondary' }}">
                                                {{ $cand['badge_label'] }}
                                            </span>
                                        </div>
                                        <div class="small text-muted mb-2">
                                            Experience: {{ $cand['total_experience_years'] ?? 0 }} yrs &middot;
                                            Location: {{ collect([$cand['city'], $cand['state']])->filter()->implode(', ') ?: 'N/A' }}
                                            @if($cand['is_cross_company'])
                                                &middot; Source: <strong>{{ $cand['source_company_name'] }}</strong>
                                            @endif
                                        </div>
                                        @if(!empty($cand['skills']))
                                            <div class="mb-2">
                                                @foreach(array_slice($cand['skills'], 0, 5) as $skill)
                                                    <span class="badge bg-light text-dark border me-1">{{ $skill }}</span>
                                                @endforeach
                                            </div>
                                        @endif
                                        <div class="small mb-3">
                                            <div>Email: <code>{{ $cand['email'] ?? 'Restricted' }}</code></div>
                                            <div>Mobile: <code>{{ $cand['mobile_number'] ?? 'Restricted' }}</code></div>
                                        </div>
                                    </div>

                                    @if(!$cand['unlocked'])
                                        <form action="{{ route('company.candidates.unlock', $cand['company_employee_id']) }}" method="POST">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-primary">
                                                <i class="fa-solid fa-unlock-keyhole me-1"></i> Unlock Resume &amp; Contact
                                            </button>
                                        </form>
                                    @else
                                        <div class="d-flex flex-wrap gap-2 align-items-center">
                                            <span class="cp-badge-soft-success">Unlocked</span>
                                            @if($cand['resume_file_url'])
                                                <a href="{{ $cand['resume_file_url'] }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-primary">Download Resume</a>
                                            @endif
                                            <button
                                                type="button"
                                                class="btn btn-sm btn-outline-dark js-communicate-trigger"
                                                data-bs-toggle="modal"
                                                data-bs-target="#candidateCommunicateModal"
                                                data-action="{{ route('company.candidates.communicate', $cand['company_employee_id']) }}"
                                                data-candidate="{{ $cand['display_name'] }}"
                                            >
                                                <i class="fa-regular fa-paper-plane me-1"></i> Message
                                            </button>
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
                @if($candidates->hasPages())
                    <div class="mt-3 d-flex justify-content-end">{{ $candidates->links() }}</div>
                @endif
            @endif
        @endif
    </div>
</div>

<div class="card">
    <div class="card-header"><h5 class="mb-0">Recent Resume Unlock History</h5></div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Candidate</th>
                        <th>Type</th>
                        <th>Source Company</th>
                        <th>Credits Charged</th>
                        <th>Unlocked At</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($recentUnlocks as $u)
                        <tr>
                            <td class="fw-medium">{{ $u->employee?->fullname ?? 'Candidate #' . $u->employee_id }}</td>
                            <td>
                                <span class="{{ $u->is_cross_company ? 'cp-badge-soft-info' : 'cp-badge-soft-secondary' }}">
                                    {{ $u->is_cross_company ? 'Talent Network' : 'Internal' }}
                                </span>
                            </td>
                            <td>{{ $u->is_cross_company ? ($u->sourceCompany?->name ?? 'Partner') : $company->name }}</td>
                            <td>{{ $u->credits_charged }}</td>
                            <td class="small text-muted">{{ $u->unlocked_at?->format('d M Y H:i') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted py-4">No resumes unlocked yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="modal fade" id="candidateCommunicateModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="" id="candidateCommunicateForm" class="modal-content">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title">Contact Candidate: <span id="commCandidateName"></span></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label for="commChannel" class="form-label">Channel</label>
                    <select name="channel" id="commChannel" class="form-select" required>
                        <option value="email">Email (1 email credit)</option>
                        <option value="sms">SMS (1 SMS credit)</option>
                    </select>
                </div>
                <div>
                    <label for="commMessage" class="form-label">Message <span class="text-danger">*</span></label>
                    <textarea name="message" id="commMessage" rows="4" maxlength="1500" required class="form-control" placeholder="Write a concise outreach message..."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary btn-sm">Send Message</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('candidateCommunicateForm');
    const nameEl = document.getElementById('commCandidateName');
    const msgEl = document.getElementById('commMessage');

    document.querySelectorAll('.js-communicate-trigger').forEach(function (btn) {
        btn.addEventListener('click', function () {
            form.setAttribute('action', btn.dataset.action || '');
            nameEl.textContent = btn.dataset.candidate || '';
            if (msgEl) msgEl.value = '';
        });
    });
});
</script>
@endpush

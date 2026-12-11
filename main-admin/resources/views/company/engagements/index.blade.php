@extends('company.layouts.app')

@section('title', 'Hiring Engagements - ' . config('app.name'))
@section('page-title', 'Recruitment Engagement Contracts')

@section('content')
<div class="dashboard-content">
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show">{{ session('success') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show">{{ session('error') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    @endif

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div>
                <h5 class="mb-0">Job Engagement Models</h5>
                <small class="text-muted">Manage service orders, interview package counters, success fees, campaign budgets, and attached candidates.</small>
            </div>
            <form method="GET" action="{{ route('company.engagements.index') }}" class="d-flex gap-2">
                <select name="model" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="">All Models</option>
                    @foreach(\App\Models\JobEngagement::MODELS as $m)
                        <option value="{{ $m }}" {{ request('model') === $m ? 'selected' : '' }}>{{ ucwords(str_replace('_', ' ', $m)) }}</option>
                    @endforeach
                </select>
            </form>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Job &amp; Employer</th>
                        <th>Model &amp; Ownership</th>
                        <th>Payment Status</th>
                        <th>Hiring Progress</th>
                        <th>Package Quota / Budget</th>
                        <th width="340">Operations</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($engagements as $eng)
                        <tr>
                            <td>
                                <strong>{{ $eng->jobPosting?->title ?? 'Deleted Job' }}</strong>
                                <div class="small text-muted">{{ $eng->employer?->fullname ?? $company->name }}</div>
                            </td>
                            <td>
                                <span class="badge bg-primary">{{ str_replace('_', ' ', ucfirst($eng->engagement_model)) }}</span>
                                <div class="small text-muted mt-1">{{ str_replace('_', ' ', $eng->ownership_mode) }}</div>
                            </td>
                            <td>
                                <span class="badge bg-{{ $eng->payment_status === 'paid' ? 'success' : ($eng->payment_status === 'refunded' ? 'warning text-dark' : 'secondary') }}">
                                    {{ str_replace('_', ' ', ucfirst($eng->payment_status)) }}
                                </span>
                            </td>
                            <td>
                                <span class="badge bg-light text-dark border">{{ str_replace('_', ' ', ucfirst($eng->hiring_status)) }}</span>
                                <div class="small text-muted">{{ $eng->milestones->where('status', 'achieved')->count() }} / {{ $eng->milestones->count() }} milestones</div>
                            </td>
                            <td class="small">
                                @if($eng->interviewLimit)
                                    Interviews: <strong>{{ $eng->interviewLimit->interviews_used }} / {{ $eng->interviewLimit->max_interviews }}</strong>
                                @elseif($eng->campaignBudget)
                                    Budget Remaining: <strong>{{ $eng->campaignBudget->currency }} {{ $eng->campaignBudget->remaining_balance }}</strong>
                                @elseif($eng->engagement_model === 'success_fee')
                                    {{ $eng->success_fee_fixed }} + {{ $eng->success_fee_percentage }}% CTC
                                @else
                                    Standard
                                @endif
                            </td>
                            <td>
                                @if($eng->engagement_model !== 'self_managed' && $eng->payment_status !== 'paid')
                                    <form action="{{ route('company.engagements.payment', $eng) }}" method="POST" class="d-flex gap-1 mb-1">
                                        @csrf
                                        <input type="number" step="0.01" min="1" name="amount" value="{{ $eng->success_fee_fixed > 0 ? $eng->success_fee_fixed : 5000 }}" class="form-control form-control-sm" style="width: 100px;">
                                        <input type="hidden" name="payment_type" value="advance">
                                        <button type="submit" class="btn btn-sm btn-success">Record Payment</button>
                                    </form>
                                @endif
                                @if($eng->engagement_model === 'company_assisted' && $candidates->isNotEmpty())
                                    <form action="{{ route('company.engagements.attach-candidate', $eng) }}" method="POST" class="d-flex gap-1 mb-1">
                                        @csrf
                                        <select name="company_employee_id" class="form-select form-select-sm">
                                            @foreach($candidates as $c)
                                                <option value="{{ $c->id }}">{{ $c->employee?->fullname }}</option>
                                            @endforeach
                                        </select>
                                        <button type="submit" class="btn btn-sm btn-outline-primary">Attach</button>
                                    </form>
                                @endif
                                @if($eng->dispute_status && $eng->dispute_status !== 'resolved')
                                    <form action="{{ route('company.engagements.resolve-dispute', $eng) }}" method="POST" class="d-flex gap-1">
                                        @csrf
                                        <input type="text" name="resolution_notes" class="form-control form-control-sm" placeholder="Resolution note" required>
                                        <button type="submit" class="btn btn-sm btn-warning">Resolve</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted py-4">No recruitment engagements found yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer bg-white">{{ $engagements->links() }}</div>
    </div>
</div>
@endsection

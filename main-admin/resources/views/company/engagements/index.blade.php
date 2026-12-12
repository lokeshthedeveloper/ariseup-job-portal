@extends('company.layouts.app')

@section('title', 'Hiring Engagements - ' . config('app.name'))
@section('page-title', 'Recruitment Engagement Contracts')
@section('page-subtitle', 'Track service orders, interview quotas, success fees, campaign budgets, and attached candidates.')

@section('page-actions')
    @canFeature('job_posting.view')
        <a href="{{ route('company.jobs.index') }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left"></i> Back to Jobs
        </a>
    @endcanFeature
@endsection

@section('content')
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div>
                <h5 class="mb-0">Job Engagement Models</h5>
                <small class="text-muted">{{ number_format($engagements->total()) }} contract(s)</small>
            </div>
            <form method="GET" action="{{ route('company.engagements.index') }}" class="d-flex gap-2 align-items-center">
                <select name="model" class="form-select form-select-sm" style="min-width: 210px;" onchange="this.form.submit()">
                    <option value="">All Engagement Models</option>
                    @foreach(\App\Models\JobEngagement::MODELS as $m)
                        <option value="{{ $m }}" {{ request('model') === $m ? 'selected' : '' }}>
                            {{ ucwords(str_replace('_', ' ', $m)) }}
                        </option>
                    @endforeach
                </select>
                @if(request('model'))
                    <a href="{{ route('company.engagements.index') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
                @endif
            </form>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                    <tr>
                        <th>Job &amp; Employer</th>
                        <th>Model &amp; Ownership</th>
                        <th>Payment Status</th>
                        <th>Hiring Progress</th>
                        <th>Quota / Fee / Budget</th>
                        <th class="text-end" style="min-width: 310px;">Operations</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($engagements as $eng)
                        <tr>
                            <td>
                                <div class="fw-semibold text-dark">{{ $eng->jobPosting?->title ?? 'Deleted Job' }}</div>
                                <div class="text-muted" style="font-size: 12px;">{{ $eng->employer?->fullname ?? $company->name }}</div>
                            </td>
                            <td>
                                <span class="badge cp-badge-soft-indigo">{{ ucwords(str_replace('_', ' ', $eng->engagement_model)) }}</span>
                                <div class="text-muted mt-1" style="font-size: 12px;">{{ ucwords(str_replace('_', ' ', $eng->ownership_mode)) }}</div>
                            </td>
                            <td>
                                <span class="badge {{ $eng->payment_status === 'paid' ? 'cp-badge-soft-success' : ($eng->payment_status === 'refunded' ? 'cp-badge-soft-warning' : 'cp-badge-soft-slate') }}">
                                    {{ ucwords(str_replace('_', ' ', $eng->payment_status)) }}
                                </span>
                            </td>
                            <td>
                                <span class="badge cp-badge-soft-slate">{{ ucwords(str_replace('_', ' ', $eng->hiring_status)) }}</span>
                                <div class="text-muted mt-1" style="font-size: 12px;">
                                    {{ $eng->milestones->where('status', 'achieved')->count() }} / {{ $eng->milestones->count() }} milestones
                                </div>
                            </td>
                            <td style="font-size: 13px;">
                                @if($eng->interviewLimit)
                                    Interviews: <strong>{{ $eng->interviewLimit->interviews_used }} / {{ $eng->interviewLimit->max_interviews }}</strong>
                                @elseif($eng->campaignBudget)
                                    Budget Remaining: <strong>{{ $eng->campaignBudget->currency }} {{ $eng->campaignBudget->remaining_balance }}</strong>
                                @elseif($eng->engagement_model === 'success_fee')
                                    {{ $eng->success_fee_fixed }} + {{ $eng->success_fee_percentage }}% CTC
                                @else
                                    <span class="text-muted">Standard</span>
                                @endif
                            </td>
                            <td class="text-end">
                                @canFeature('job_posting.edit')
                                    <div class="d-inline-flex flex-column align-items-end gap-1">
                                        @if($eng->engagement_model !== 'self_managed' && $eng->payment_status !== 'paid')
                                            <form action="{{ route('company.engagements.payment', $eng) }}" method="POST" class="d-flex gap-1">
                                                @csrf
                                                <input type="number" step="0.01" min="1" name="amount" value="{{ $eng->success_fee_fixed > 0 ? $eng->success_fee_fixed : 5000 }}" class="form-control form-control-sm" style="width: 100px;">
                                                <input type="hidden" name="payment_type" value="advance">
                                                <button type="submit" class="btn btn-sm btn-success">Record Payment</button>
                                            </form>
                                        @endif
                                        @if($eng->engagement_model === 'company_assisted' && $candidates->isNotEmpty())
                                            <form action="{{ route('company.engagements.attach-candidate', $eng) }}" method="POST" class="d-flex gap-1">
                                                @csrf
                                                <select name="company_employee_id" class="form-select form-select-sm" style="max-width: 180px;">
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
                                                <input type="text" name="resolution_notes" class="form-control form-control-sm" placeholder="Resolution note" required style="width: 160px;">
                                                <button type="submit" class="btn btn-sm btn-warning">Resolve</button>
                                            </form>
                                        @endif
                                    </div>
                                @else
                                    <span class="text-muted small">Read only</span>
                                @endcanFeature
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6">
                                @include('company.components.empty-state', [
                                    'icon' => 'bi bi-file-earmark-check',
                                    'title' => 'No recruitment engagements found',
                                    'description' => 'Engagements are created automatically when jobs use assisted, interview package, hiring package, success-fee, or referral campaign models.',
                                ])
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($engagements->hasPages())
            <div class="card-footer d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div class="text-muted small">Showing {{ $engagements->firstItem() }}–{{ $engagements->lastItem() }} of {{ $engagements->total() }}</div>
                {{ $engagements->links() }}
            </div>
        @endif
    </div>
@endsection

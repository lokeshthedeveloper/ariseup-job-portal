@extends('layouts.admin')

@section('title', 'Platform Referral Partners')

@section('content')
<h2 class="mb-4"><i class="bi bi-share"></i> Cross-Tenant Referral Partners</h2>
<form method="GET" class="card shadow-sm mb-3 card-body row g-2">
    <div class="col-md-4">
        <select name="company_id" class="form-select form-select-sm">
            <option value="">All Companies</option>
            @foreach($companies as $c)
                <option value="{{ $c->id }}" {{ (int) request('company_id') === (int) $c->id ? 'selected' : '' }}>{{ $c->name }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-2"><button type="submit" class="btn btn-sm btn-primary w-100">Filter</button></div>
</form>

<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th>Partner</th><th>Company Portal</th><th>Code</th><th>Referrals</th><th>Commissions</th><th>Status</th></tr></thead>
            <tbody>
                @forelse($partners as $p)
                    <tr>
                        <td><strong>{{ $p->fullname }}</strong><div class="small text-muted">{{ $p->email }}</div></td>
                        <td>{{ $p->company?->name ?: 'N/A' }}</td>
                        <td><code>{{ $p->referral_code }}</code></td>
                        <td>{{ $p->referrals_count }}</td>
                        <td>{{ $p->commissions_count }}</td>
                        <td><span class="badge bg-{{ $p->status === 'approved' ? 'success' : 'warning text-dark' }}">{{ ucfirst($p->status) }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-4">No referral partners found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-footer bg-white">{{ $partners->links() }}</div>
</div>
@endsection

@extends('company.layouts.app')

@section('title', 'Referral Partners - ' . config('app.name'))
@section('page-title', 'Referral Partner Network')

@section('content')
<div class="dashboard-widg-bar d-block">
    <div class="d-flex justify-content-end gap-2 mb-3">
        <a href="{{ route('company.referrals.packages') }}" class="btn btn-outline-primary btn-sm">Commission Packages & Assignments</a>
        <a href="{{ route('company.referrals.payouts') }}" class="btn btn-primary btn-sm">Commissions & Payouts</a>
    </div>

    <div class="card">
        <div class="card-header">
            <h4 class="mb-0">Registered Referral Partners ({{ $company->name }})</h4>
            <small class="text-muted">Approve partner accounts, verify KYC documents, and track referral volume.</small>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th>Partner & Code</th>
                            <th>Contact</th>
                            <th>Referrals</th>
                            <th>KYC Status</th>
                            <th>Approval</th>
                            <th width="250">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($partners as $p)
                            <tr>
                                <td>
                                    <strong>{{ $p->fullname }}</strong>
                                    <div class="small text-muted">Code: <code>{{ $p->referral_code }}</code></div>
                                </td>
                                <td>
                                    <div>{{ $p->email }}</div>
                                    <small class="text-muted">{{ $p->mobile_number }}</small>
                                </td>
                                <td><span class="badge bg-light text-dark border">{{ $p->referrals_count }}</span></td>
                                <td><span class="badge bg-{{ $p->kyc_status === 'verified' ? 'success' : ($p->kyc_status === 'rejected' ? 'danger' : 'warning text-dark') }}">{{ ucfirst($p->kyc_status) }}</span></td>
                                <td><span class="badge bg-{{ $p->approval_status === 'approved' ? 'success' : ($p->approval_status === 'blocked' ? 'danger' : 'secondary') }}">{{ ucfirst($p->approval_status) }}</span></td>
                                <td>
                                    <div class="d-flex gap-1 flex-wrap">
                                        @if($p->approval_status !== 'approved')
                                            <form action="{{ route('company.referrals.partners.status', $p) }}" method="POST">
                                                @csrf @method('PATCH')
                                                <input type="hidden" name="approval_status" value="approved">
                                                <button type="submit" class="btn btn-sm btn-success">Approve</button>
                                            </form>
                                        @endif
                                        @if($p->kyc_status !== 'verified')
                                            <form action="{{ route('company.referrals.partners.status', $p) }}" method="POST">
                                                @csrf @method('PATCH')
                                                <input type="hidden" name="kyc_status" value="verified">
                                                <button type="submit" class="btn btn-sm btn-outline-primary">Verify KYC</button>
                                            </form>
                                        @endif
                                        @if($p->approval_status !== 'blocked')
                                            <form action="{{ route('company.referrals.partners.status', $p) }}" method="POST">
                                                @csrf @method('PATCH')
                                                <input type="hidden" name="approval_status" value="blocked">
                                                <button type="submit" class="btn btn-sm btn-outline-danger">Block</button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-muted py-4">No referral partners registered yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mt-3">{{ $partners->links() }}</div>
        </div>
    </div>
</div>
@endsection

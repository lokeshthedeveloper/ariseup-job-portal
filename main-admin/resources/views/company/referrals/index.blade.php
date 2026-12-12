@extends('company.layouts.app')

@section('title', 'Referral Partners - ' . config('app.name'))
@section('page-title', 'Referral Partner Network')
@section('page-subtitle', 'Approve partner accounts, verify KYC documents, and track referral volume across ' . $company->name . '.')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('company.dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item active" aria-current="page">Referral Partners</li>
@endsection

@section('page-actions')
    <a href="{{ route('company.referrals.packages') }}" class="btn btn-outline-primary btn-sm">
        <i class="fa-solid fa-boxes-packing"></i> Packages &amp; Assignments
    </a>
    @canFeature('referral_payouts.view')
        <a href="{{ route('company.referrals.payouts') }}" class="btn btn-primary btn-sm">
            <i class="fa-solid fa-hand-holding-dollar"></i> Commissions &amp; Payouts
        </a>
    @endcanFeature
@endsection

@section('content')
<div class="card">
    <div class="card-header">
        <h5 class="mb-0">Registered Referral Partners ({{ $company->name }})</h5>
        <small class="text-muted">Manage onboarding status and KYC verification for your partner network.</small>
    </div>
    <div class="card-body p-0">
        @if($partners->isEmpty())
            @include('company.components.empty-state', [
                'icon' => 'fa-people-arrows',
                'title' => 'No referral partners registered yet',
                'description' => 'Partners who register on your referral portal will appear here for approval and KYC verification.',
            ])
        @else
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Partner &amp; Code</th>
                            <th>Contact</th>
                            <th>Referrals</th>
                            <th>KYC Status</th>
                            <th>Approval</th>
                            <th style="width: 260px;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($partners as $p)
                            <tr>
                                <td>
                                    <div class="fw-semibold">{{ $p->fullname }}</div>
                                    <div class="small text-muted">Code: <code>{{ $p->referral_code }}</code></div>
                                </td>
                                <td>
                                    <div>{{ $p->email }}</div>
                                    <small class="text-muted">{{ $p->mobile_number }}</small>
                                </td>
                                <td><span class="badge bg-light text-dark border">{{ $p->referrals_count }}</span></td>
                                <td>
                                    <span class="{{ $p->kyc_status === 'verified' ? 'cp-badge-soft-success' : ($p->kyc_status === 'rejected' ? 'cp-badge-soft-danger' : 'cp-badge-soft-warning') }}">
                                        {{ ucfirst($p->kyc_status) }}
                                    </span>
                                </td>
                                <td>
                                    <span class="{{ $p->approval_status === 'approved' ? 'cp-badge-soft-success' : ($p->approval_status === 'blocked' ? 'cp-badge-soft-danger' : 'cp-badge-soft-secondary') }}">
                                        {{ ucfirst($p->approval_status) }}
                                    </span>
                                </td>
                                <td>
                                    @canFeature('referral_system.approve_partners')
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
                                                <form action="{{ route('company.referrals.partners.status', $p) }}" method="POST" onsubmit="return confirm('Block this referral partner?')">
                                                    @csrf @method('PATCH')
                                                    <input type="hidden" name="approval_status" value="blocked">
                                                    <button type="submit" class="btn btn-sm btn-outline-danger">Block</button>
                                                </form>
                                            @endif
                                        </div>
                                    @else
                                        <span class="small text-muted">Read only</span>
                                    @endcanFeature
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
    @if($partners->hasPages())
        <div class="card-footer bg-white d-flex justify-content-end">{{ $partners->links() }}</div>
    @endif
</div>
@endsection

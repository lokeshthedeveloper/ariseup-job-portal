@extends('company.layouts.app')

@section('title', 'Domain Settings - ' . config('app.name'))
@section('page-title', 'Portal Domain Settings')

@section('content')
<div class="dashboard-widg-bar d-block">
    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger">{{ session('error') }}</div>
    @endif

    <div class="row g-4 mb-4">
        <div class="col-md-6">
            <div class="card h-100">
                <div class="card-header">
                    <h4 class="mb-0">Claim Platform Subdomain</h4>
                    <small class="text-muted">Reserve your white-label portal URL under <code>*.ariseup.in</code>.</small>
                </div>
                <div class="card-body">
                    <form action="{{ route('company.domains.store') }}" method="POST" class="row g-2">
                        @csrf
                        <input type="hidden" name="type" value="subdomain">
                        <div class="col-md-8">
                            <div class="input-group">
                                <input type="text" name="subdomain_label" class="form-control" placeholder="e.g. companya" required>
                                <span class="input-group-text">.ariseup.in</span>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <button type="submit" class="btn btn-dark w-100">Claim Subdomain</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card h-100">
                <div class="card-header">
                    <h4 class="mb-0">Add Custom Portal Domain</h4>
                    <small class="text-muted">Point a CNAME or TXT record, then click Verify DNS.</small>
                </div>
                <div class="card-body">
                    <form action="{{ route('company.domains.store') }}" method="POST" class="row g-2">
                        @csrf
                        <input type="hidden" name="type" value="custom_domain">
                        <div class="col-md-8">
                            <input type="text" name="domain" class="form-control" placeholder="e.g. careers.yourcompany.com" required>
                        </div>
                        <div class="col-md-4">
                            <button type="submit" class="btn btn-primary w-100">Add Custom Domain</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><h4 class="mb-0">Configured Domains</h4></div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th>Domain</th>
                            <th>Type</th>
                            <th>DNS Verification Record</th>
                            <th>Verified</th>
                            <th>SSL &amp; Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($domains as $domain)
                            <tr>
                                <td>
                                    <code>{{ $domain->domain }}</code>
                                    @if($domain->is_primary) <span class="badge bg-primary ms-1">Primary</span> @endif
                                </td>
                                <td>{{ ucfirst(str_replace('_', ' ', $domain->type)) }}</td>
                                <td>
                                    <small>{{ $domain->dns_record_type }} &rarr; {{ $domain->dns_target }}</small>
                                    @if($domain->dns_txt_record)
                                        <div class="small text-muted">TXT: <code>{{ $domain->dns_txt_record }}</code></div>
                                    @endif
                                </td>
                                <td>
                                    <span class="badge bg-{{ $domain->is_verified ? 'success' : 'warning text-dark' }}">
                                        {{ $domain->is_verified ? 'Verified' : 'Pending DNS' }}
                                    </span>
                                </td>
                                <td><span class="badge bg-{{ $domain->status === 'active' ? 'success' : 'secondary' }}">{{ ucfirst($domain->status) }}</span></td>
                                <td>
                                    <div class="d-flex gap-1">
                                        @if(!$domain->is_verified)
                                            <form action="{{ route('company.domains.verify', $domain) }}" method="POST" class="d-inline">
                                                @csrf
                                                <button type="submit" class="btn btn-sm btn-outline-success">Verify DNS</button>
                                            </form>
                                        @endif
                                        <form action="{{ route('company.domains.toggle-status', $domain) }}" method="POST" class="d-inline">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-outline-secondary">
                                                {{ $domain->status === 'active' ? 'Deactivate' : 'Activate' }}
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-muted py-4">No domains assigned yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

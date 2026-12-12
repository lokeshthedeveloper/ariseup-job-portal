@extends('company.layouts.app')

@section('title', 'Domain Settings - ' . config('app.name'))
@section('page-title', 'Portal Domain Settings')
@section('page-subtitle', 'Claim a platform subdomain or connect custom white-label domains with DNS verification.')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('company.dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item active" aria-current="page">Domain Settings</li>
@endsection

@section('content')
@canFeature('domain_settings.create')
<div class="row g-4 mb-4">
    <div class="col-md-6">
        <div class="card h-100">
            <div class="card-header">
                <h5 class="mb-0">Claim Platform Subdomain</h5>
                <small class="text-muted">Reserve your white-label portal URL under <code>*.ariseup.in</code>.</small>
            </div>
            <div class="card-body">
                <form action="{{ route('company.domains.store') }}" method="POST" class="row g-2">
                    @csrf
                    <input type="hidden" name="type" value="subdomain">
                    <div class="col-md-8">
                        <div class="input-group">
                            <input type="text" name="subdomain_label" value="{{ old('type') === 'subdomain' ? old('subdomain_label') : '' }}" class="form-control @error('subdomain_label') is-invalid @enderror" placeholder="e.g. companya" required>
                            <span class="input-group-text">.ariseup.in</span>
                        </div>
                        @error('subdomain_label')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-4 d-grid">
                        <button type="submit" class="btn btn-dark">Claim Subdomain</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card h-100">
            <div class="card-header">
                <h5 class="mb-0">Add Custom Portal Domain</h5>
                <small class="text-muted">Point a CNAME or TXT record, then click Verify DNS.</small>
            </div>
            <div class="card-body">
                <form action="{{ route('company.domains.store') }}" method="POST" class="row g-2">
                    @csrf
                    <input type="hidden" name="type" value="custom_domain">
                    <div class="col-md-8">
                        <input type="text" name="domain" value="{{ old('type') === 'custom_domain' ? old('domain') : '' }}" class="form-control @error('domain') is-invalid @enderror" placeholder="e.g. careers.yourcompany.com" required>
                        @error('domain')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-4 d-grid">
                        <button type="submit" class="btn btn-primary">Add Custom Domain</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endcanFeature

<div class="card">
    <div class="card-header"><h5 class="mb-0">Configured Domains</h5></div>
    <div class="card-body p-0">
        @if($domains->isEmpty())
            @include('company.components.empty-state', [
                'icon' => 'fa-globe',
                'title' => 'No domains assigned yet',
                'description' => 'Claim a platform subdomain or bind your own custom domain above.',
            ])
        @else
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Domain</th>
                            <th>Type</th>
                            <th>DNS Verification Record</th>
                            <th>Verified</th>
                            <th>SSL &amp; Status</th>
                            <th style="width: 210px;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($domains as $domain)
                            <tr>
                                <td>
                                    <code>{{ $domain->domain }}</code>
                                    @if($domain->is_primary)
                                        <span class="cp-badge-soft-primary ms-1">Primary</span>
                                    @endif
                                </td>
                                <td>{{ ucwords(str_replace('_', ' ', $domain->type)) }}</td>
                                <td>
                                    <small>{{ $domain->dns_record_type }} &rarr; {{ $domain->dns_target }}</small>
                                    @if($domain->dns_txt_record)
                                        <div class="small text-muted">TXT: <code>{{ $domain->dns_txt_record }}</code></div>
                                    @endif
                                </td>
                                <td>
                                    <span class="{{ $domain->is_verified ? 'cp-badge-soft-success' : 'cp-badge-soft-warning' }}">
                                        {{ $domain->is_verified ? 'Verified' : 'Pending DNS' }}
                                    </span>
                                </td>
                                <td>
                                    <span class="{{ $domain->status === 'active' ? 'cp-badge-soft-success' : 'cp-badge-soft-secondary' }}">
                                        {{ ucfirst($domain->status) }}
                                    </span>
                                </td>
                                <td>
                                    @canFeature('domain_settings.verify_dns')
                                        <div class="d-flex flex-wrap gap-1">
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
</div>
@endsection

@extends('layouts.admin')

@section('title', 'View Company')

@section('content')
<div class="row mb-4">
    <div class="col-md-6">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="{{ route('admin.companies.index') }}">Companies</a></li>
                <li class="breadcrumb-item active">{{ $company->name }}</li>
            </ol>
        </nav>
        <h2><i class="bi bi-building"></i> {{ $company->name }}</h2>
    </div>
    <div class="col-md-6 text-end">
        @if($company->approval_status !== 'approved')
            <form action="{{ route('admin.companies.approve', $company) }}" method="POST" class="d-inline">
                @csrf
                <button type="submit" class="btn btn-success">
                    <i class="bi bi-check-circle"></i> Approve
                </button>
            </form>
        @endif
        @if($company->is_active)
            <form action="{{ route('admin.companies.suspend', $company) }}" method="POST" class="d-inline">
                @csrf
                <button type="submit" class="btn btn-secondary">
                    <i class="bi bi-pause-circle"></i> Suspend
                </button>
            </form>
        @elseif($company->approval_status === 'suspended')
            <form action="{{ route('admin.companies.activate', $company) }}" method="POST" class="d-inline">
                @csrf
                <button type="submit" class="btn btn-success">
                    <i class="bi bi-play-circle"></i> Activate
                </button>
            </form>
        @endif
        <a href="{{ route('admin.companies.edit', $company) }}" class="btn btn-warning">
            <i class="bi bi-pencil"></i> Edit
        </a>
        <form action="{{ route('admin.companies.destroy', $company) }}" method="POST" class="d-inline"
              onsubmit="return confirm('Are you sure you want to delete this company?');">
            @csrf
            @method('DELETE')
            <button type="submit" class="btn btn-danger">
                <i class="bi bi-trash"></i> Delete
            </button>
        </form>
    </div>
</div>

<div class="row">
    <div class="col-md-3 mb-4">
        <div class="card shadow-sm">
            <div class="card-body text-center">
                @if($company->logo_url)
                    <img src="{{ $company->logo_url }}" alt="{{ $company->name }}"
                         class="img-fluid rounded mb-3" style="max-width: 200px;">
                @else
                    <div class="bg-secondary rounded d-flex align-items-center justify-content-center mb-3"
                         style="width: 200px; height: 200px; margin: 0 auto;">
                        <i class="bi bi-building text-white" style="font-size: 4rem;"></i>
                    </div>
                @endif
                <h4>{{ $company->name }}</h4>
                <p class="text-muted">{{ $company->industry ?? 'N/A' }}</p>
                <span class="badge bg-{{ $company->is_active ? 'success' : 'secondary' }} mb-2">
                    {{ $company->is_active ? 'Active' : 'Inactive' }}
                </span>
                @if($company->subscriptionPlan)
                    <div class="small text-primary fw-semibold">
                        Plan: {{ $company->subscriptionPlan->name }}
                    </div>
                @endif

                <form action="{{ route('admin.companies.assign-plan', $company) }}" method="POST" class="mt-3 text-start border-top pt-3">
                    @csrf
                    <label class="form-label small fw-bold">Subscription Plan</label>
                    <select name="plan_id" class="form-select form-select-sm mb-2">
                        @foreach($platformPlans as $plan)
                            <option value="{{ $plan->id }}" {{ (int) $company->subscription_plan_id === (int) $plan->id ? 'selected' : '' }}>
                                {{ $plan->name }} ({{ $plan->currency }} {{ number_format($plan->price_monthly, 0) }}/mo)
                            </option>
                        @endforeach
                    </select>
                    <select name="billing_cycle" class="form-select form-select-sm mb-2">
                        <option value="monthly">Monthly Cycle</option>
                        <option value="yearly">Yearly Cycle</option>
                    </select>
                    <button type="submit" class="btn btn-sm btn-primary w-100">Assign &amp; Generate Invoice</button>
                </form>
                @if($company->website)
                    <div class="mt-3">
                        <a href="{{ $company->website }}" target="_blank" class="btn btn-outline-primary btn-sm">
                            <i class="bi bi-link-45deg"></i> Visit Website
                        </a>
                    </div>
                @endif
            </div>
        </div>
    </div>

    <div class="col-md-9 mb-4">
        <div class="card shadow-sm">
            <div class="card-body">
                <h5 class="border-bottom pb-2 mb-3"><i class="bi bi-person-lock"></i> Account Credentials</h5>

                <div class="row mb-3">
                    <div class="col-md-4"><strong>Contact Person:</strong></div>
                    <div class="col-md-8">{{ $company->contact_name ?? 'N/A' }}</div>
                </div>

                <div class="row mb-3">
                    <div class="col-md-4"><strong>Login Email:</strong></div>
                    <div class="col-md-8">{{ $company->email ?? 'N/A' }}</div>
                </div>

                <div class="row mb-3">
                    <div class="col-md-4"><strong>Phone:</strong></div>
                    <div class="col-md-8">{{ $company->phone ?? 'N/A' }}</div>
                </div>

                <div class="row mb-3">
                    <div class="col-md-4"><strong>Email Verified:</strong></div>
                    <div class="col-md-8">
                        @if($company->email_verified_at)
                            <span class="badge bg-success">Verified</span>
                            <small class="text-muted ms-1">{{ $company->email_verified_at->format('M d, Y') }}</small>
                        @else
                            <span class="badge bg-warning text-dark">Not Verified</span>
                        @endif
                    </div>
                </div>

                <div class="row mb-3">
                    <div class="col-md-4"><strong>Phone Verified:</strong></div>
                    <div class="col-md-8">
                        @if($company->phone_verified_at)
                            <span class="badge bg-success">Verified</span>
                            <small class="text-muted ms-1">{{ $company->phone_verified_at->format('M d, Y') }}</small>
                        @else
                            <span class="badge bg-warning text-dark">Not Verified</span>
                        @endif
                    </div>
                </div>

                <h5 class="border-bottom pb-2 mb-3 mt-4"><i class="bi bi-info-circle"></i> Basic Information</h5>

                <div class="row mb-3">
                    <div class="col-md-4"><strong>Company Size:</strong></div>
                    <div class="col-md-8">{{ $company->company_size ?? 'N/A' }}</div>
                </div>

                <div class="row mb-3">
                    <div class="col-md-4"><strong>Location:</strong></div>
                    <div class="col-md-8">{{ $company->location ?? 'N/A' }}</div>
                </div>

                <div class="row mb-3">
                    <div class="col-md-4"><strong>Description:</strong></div>
                    <div class="col-md-8">{{ $company->description ?? 'N/A' }}</div>
                </div>

                @if($company->about_us)
                    <h5 class="border-bottom pb-2 mb-3 mt-4"><i class="bi bi-file-text"></i> About Us</h5>
                    <p>{{ $company->about_us }}</p>
                @endif

                @if($company->employee_benefits)
                    <h5 class="border-bottom pb-2 mb-3 mt-4"><i class="bi bi-gift"></i> Employee Benefits</h5>
                    <p>{{ $company->employee_benefits }}</p>
                @endif

                @if($company->work_culture)
                    <h5 class="border-bottom pb-2 mb-3 mt-4"><i class="bi bi-people"></i> Work Culture</h5>
                    <p>{{ $company->work_culture }}</p>
                @endif

                @if($company->application_process)
                    <h5 class="border-bottom pb-2 mb-3 mt-4"><i class="bi bi-clipboard-check"></i> Application Process</h5>
                    <p>{{ $company->application_process }}</p>
                @endif

                @if($company->company_video)
                    <h5 class="border-bottom pb-2 mb-3 mt-4"><i class="bi bi-camera-video"></i> Company Video</h5>
                    <a href="{{ $company->company_video }}" target="_blank" class="btn btn-outline-primary btn-sm">
                        <i class="bi bi-play-circle"></i> Watch Video
                    </a>
                @endif

                @if($company->notable_clients_projects)
                    <h5 class="border-bottom pb-2 mb-3 mt-4"><i class="bi bi-star"></i> Notable Clients/Projects</h5>
                    <p>{{ $company->notable_clients_projects }}</p>
                @endif

                @if($company->employee_reviews)
                    <h5 class="border-bottom pb-2 mb-3 mt-4"><i class="bi bi-chat-quote"></i> Employee Reviews</h5>
                    <p>{{ $company->employee_reviews }}</p>
                @endif

                @if($company->diversity_inclusion)
                    <h5 class="border-bottom pb-2 mb-3 mt-4"><i class="bi bi-heart"></i> Diversity & Inclusion</h5>
                    <p>{{ $company->diversity_inclusion }}</p>
                @endif

                @if($company->legal_information)
                    <h5 class="border-bottom pb-2 mb-3 mt-4"><i class="bi bi-file-earmark-text"></i> Legal Information</h5>
                    <p>{{ $company->legal_information }}</p>
                @endif

                <div class="mt-4 pt-3 border-top">
                    <small class="text-muted">
                        <strong>Portal Mode:</strong> {{ $company->portal_mode ?? 'corporate_erp' }} |
                        <strong>Identity Mode:</strong> {{ $company->identity_mode ?? 'network_profile' }} |
                        <strong>Approval Status:</strong> {{ ucfirst($company->approval_status ?? 'pending') }}<br>
                        <strong>Created:</strong> {{ $company->created_at->format('F d, Y h:i A') }}<br>
                        <strong>Last Updated:</strong> {{ $company->updated_at->format('F d, Y h:i A') }}
                    </small>
                </div>
            </div>
        </div>

        <div class="card shadow-sm mt-4">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <h5 class="mb-0"><i class="bi bi-globe2"></i> Multi-Tenant Domains &amp; DNS Verification</h5>
                <span class="badge bg-info text-dark">Primary Subdomain: {{ $company->subdomain ?? 'None' }}</span>
            </div>
            <div class="card-body">
                <form action="{{ route('admin.companies.domains.store', $company) }}" method="POST" class="row g-2 mb-4">
                    @csrf
                    <div class="col-md-5">
                        <input type="text" name="domain" class="form-control" placeholder="e.g. abc.local or jobs.company.com" required>
                    </div>
                    <div class="col-md-3">
                        <select name="type" class="form-select">
                            <option value="subdomain">Subdomain</option>
                            <option value="custom_domain">Custom Domain</option>
                        </select>
                    </div>
                    <div class="col-md-2 d-flex align-items-center">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="is_primary" value="1" id="is_primary_domain">
                            <label class="form-check-label small" for="is_primary_domain">Primary</label>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-primary w-100">Add Domain</button>
                    </div>
                </form>

                <div class="table-responsive">
                    <table class="table table-sm table-hover align-middle">
                        <thead>
                            <tr>
                                <th>Domain</th>
                                <th>Type</th>
                                <th>DNS Target</th>
                                <th>Verified</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($company->domains as $domain)
                                <tr>
                                    <td>
                                        <code>{{ $domain->domain }}</code>
                                        @if($domain->is_primary)
                                            <span class="badge bg-primary ms-1">Primary</span>
                                        @endif
                                    </td>
                                    <td>{{ ucfirst(str_replace('_', ' ', $domain->type)) }}</td>
                                    <td><small>{{ $domain->dns_record_type }} &rarr; {{ $domain->dns_target }}</small></td>
                                    <td>
                                        <span class="badge bg-{{ $domain->is_verified ? 'success' : 'warning text-dark' }}">
                                            {{ $domain->is_verified ? 'Verified' : 'Unverified' }}
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge bg-{{ $domain->status === 'active' ? 'success' : 'secondary' }}">
                                            {{ ucfirst($domain->status) }}
                                        </span>
                                    </td>
                                    <td>
                                        <div class="btn-group btn-group-sm">
                                            @if(!$domain->is_verified)
                                                <form action="{{ route('admin.companies.domains.verify', [$company, $domain]) }}" method="POST" class="d-inline">
                                                    @csrf
                                                    <button type="submit" class="btn btn-outline-success" title="Verify DNS">Verify DNS</button>
                                                </form>
                                            @endif
                                            <form action="{{ route('admin.companies.domains.destroy', [$company, $domain]) }}" method="POST" class="d-inline"
                                                  onsubmit="return confirm('Remove this domain?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-outline-danger"><i class="bi bi-trash"></i></button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="text-center text-muted py-3">No domains configured yet.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Subdomain, Portal & Sub-Admin Governance -->
        <div class="card shadow-sm mt-4">
            <div class="card-header bg-white"><h5 class="mb-0"><i class="bi bi-shield-lock"></i> Subdomain, Portal &amp; Sub-Admin Controls</h5></div>
            <div class="card-body">
                <form action="{{ route('admin.companies.governance', $company) }}" method="POST" class="row g-3 align-items-center">
                    @csrf
                    <div class="col-md-2">
                        <div class="form-check">
                            <input type="hidden" name="allow_company_subdomain" value="0">
                            <input class="form-check-input" type="checkbox" id="govSub" name="allow_company_subdomain" value="1" @checked($company->allow_company_subdomain && $company->allow_subdomain_access)>
                            <label class="form-check-label" for="govSub">Allow Subdomain</label>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="form-check">
                            <input type="hidden" name="allow_custom_domain" value="0">
                            <input class="form-check-input" type="checkbox" id="govCustom" name="allow_custom_domain" value="1" @checked($company->allow_custom_domain)>
                            <label class="form-check-label" for="govCustom">Allow Custom Domain</label>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="govPortal" name="allow_company_admin_portal" value="1" @checked($company->allow_company_admin_portal)>
                            <label class="form-check-label" for="govPortal">Allow Company Admin Portal</label>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="govSubAdmin" name="allow_sub_admin_management" value="1" @checked($company->allow_sub_admin_management)>
                            <label class="form-check-label" for="govSubAdmin">Allow Sub-Admins</label>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <input type="number" name="max_sub_admins" min="0" value="{{ $company->max_sub_admins }}" placeholder="Max sub-admins" class="form-control form-control-sm">
                    </div>
                    <div class="col-md-1 d-grid">
                        <button type="submit" class="btn btn-primary btn-sm">Save</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Feature Entitlements & Role Ceiling Override -->
        <div class="card shadow-sm mt-4">
            <div class="card-header bg-white d-flex justify-content-between align-items-center flex-wrap gap-2">
                <h5 class="mb-0"><i class="bi bi-sliders"></i> Feature Entitlements Override</h5>
                <form action="{{ route('admin.companies.sync-roles', $company) }}" method="POST" class="d-inline">
                    @csrf
                    <button type="submit" class="btn btn-sm btn-outline-primary">
                        <i class="bi bi-arrow-repeat"></i> Sync Default Roles
                    </button>
                </form>
            </div>
            <div class="card-body">
                <p class="small text-muted mb-3">
                    Disable any feature here to lock it inside this company's portal and Role Matrix regardless of plan defaults.
                </p>
                <form action="{{ route('admin.companies.features', $company) }}" method="POST">
                    @csrf
                    <div class="table-responsive">
                        <table class="table table-sm table-hover align-middle">
                            <thead>
                                <tr>
                                    <th>Module Group</th>
                                    <th>Feature</th>
                                    <th width="200">Access Override</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($companyFeatures as $feature)
                                    @php
                                        $overrideVal = array_key_exists($feature->id, $featureOverrides)
                                            ? ($featureOverrides[$feature->id] ? 'enabled' : 'disabled')
                                            : 'default';
                                    @endphp
                                    <tr>
                                        <td><span class="badge bg-light text-dark border">{{ $feature->module_group }}</span></td>
                                        <td>
                                            <strong>{{ $feature->name }}</strong>
                                            <div class="small text-muted">{{ $feature->description }}</div>
                                        </td>
                                        <td>
                                            <select name="overrides[{{ $feature->id }}]" class="form-select form-select-sm">
                                                <option value="default" {{ $overrideVal === 'default' ? 'selected' : '' }}>Plan Default (Allowed)</option>
                                                <option value="enabled" {{ $overrideVal === 'enabled' ? 'selected' : '' }}>Force Enabled</option>
                                                <option value="disabled" {{ $overrideVal === 'disabled' ? 'selected' : '' }}>Force Disabled (Lock)</option>
                                            </select>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="text-end mt-2">
                        <button type="submit" class="btn btn-primary btn-sm">
                            <i class="bi bi-save"></i> Save Feature Overrides
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@extends('layouts.admin')

@section('title', 'Companies Management')
@section('page-title', 'Companies Management')
@section('page-subtitle', 'Approve, suspend, manage domains, and configure feature overrides for tenant portals.')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item active" aria-current="page">Companies</li>
@endsection

@section('page-actions')
    @canFeature('company_management.create')
        <a href="{{ route('admin.companies.create') }}" class="btn btn-primary btn-sm">
            <i class="bi bi-plus-circle"></i> Add New Company
        </a>
    @endcanFeature
@endsection

@section('content')
<div class="card">
    <div class="card-body">
        <!-- Search, Filter, and Bulk Delete -->
        <div class="row mb-3">
            <div class="col-md-8">
                <form method="GET" action="{{ route('admin.companies.index') }}" class="d-flex gap-2">
                    <input type="text" name="search" class="form-control" placeholder="Search companies or subdomains..."
                           value="{{ request('search') }}">
                    <select name="approval_status" class="form-select" style="max-width: 180px;">
                        <option value="">All Approval States</option>
                        <option value="pending" {{ request('approval_status') === 'pending' ? 'selected' : '' }}>Pending</option>
                        <option value="approved" {{ request('approval_status') === 'approved' ? 'selected' : '' }}>Approved</option>
                        <option value="rejected" {{ request('approval_status') === 'rejected' ? 'selected' : '' }}>Rejected</option>
                        <option value="suspended" {{ request('approval_status') === 'suspended' ? 'selected' : '' }}>Suspended</option>
                    </select>
                    <button type="submit" class="btn btn-outline-primary">
                        <i class="bi bi-search"></i> Search
                    </button>
                    @if(request('search') || request('approval_status'))
                        <a href="{{ route('admin.companies.index') }}" class="btn btn-outline-secondary">
                            <i class="bi bi-x"></i> Clear
                        </a>
                    @endif
                </form>
            </div>
            <div class="col-md-4 text-end">
                <button type="button" class="btn btn-danger" id="bulkDeleteBtn" style="display: none;">
                    <i class="bi bi-trash"></i> Delete Selected
                </button>
            </div>
        </div>

        <!-- Companies Table -->
        <div class="table-responsive">
            <form id="bulkDeleteForm" method="POST" action="{{ route('admin.companies.bulk-delete') }}">
                @csrf
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th width="50">
                                <input type="checkbox" id="selectAll" class="form-check-input">
                            </th>
                            <th>Logo</th>
                            <th>Company Name</th>
                            <th>Domain / Subdomain</th>
                            <th>Industry</th>
                            <th>Approval / Status</th>
                            <th>Created</th>
                            <th width="250">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($companies as $company)
                            <tr>
                                <td>
                                    <input type="checkbox" name="ids[]" value="{{ $company->id }}"
                                           class="form-check-input company-checkbox">
                                </td>
                                <td>
                                    @if($company->logo_url)
                                        <img src="{{ $company->logo_url }}" alt="{{ $company->name }}"
                                             class="rounded" width="40" height="40" style="object-fit: cover;">
                                    @else
                                        <div class="bg-secondary rounded d-flex align-items-center justify-content-center"
                                             style="width: 40px; height: 40px;">
                                            <i class="bi bi-building text-white"></i>
                                        </div>
                                    @endif
                                </td>
                                <td>
                                    <strong>{{ $company->name }}</strong>
                                    <br><small class="text-muted">{{ ucfirst($company->company_type ?? 'company') }}</small>
                                </td>
                                <td>
                                    @if($company->subdomain)
                                        <code>{{ $company->subdomain }}</code>
                                    @else
                                        <span class="text-muted">Not assigned</span>
                                    @endif
                                    @if($company->domains->count() > 0)
                                        <br><small class="text-muted">{{ $company->domains->count() }} domain(s)</small>
                                    @endif
                                </td>
                                <td>{{ $company->industry ?? 'N/A' }}</td>
                                <td>
                                    @php
                                        $approvalBadge = match($company->approval_status) {
                                            'approved' => 'ap-badge-soft-success',
                                            'pending' => 'ap-badge-soft-warning',
                                            'rejected' => 'ap-badge-soft-danger',
                                            default => 'ap-badge-soft-secondary',
                                        };
                                    @endphp
                                    <span class="{{ $approvalBadge }} me-1">{{ ucfirst($company->approval_status ?? 'pending') }}</span>
                                    <span class="{{ $company->is_active ? 'ap-badge-soft-primary' : 'ap-badge-soft-secondary' }}">{{ $company->is_active ? 'Active' : 'Inactive' }}</span>
                                </td>
                                <td>{{ $company->created_at->format('M d, Y') }}</td>
                                <td>
                                    <div class="btn-group" role="group">
                                        @if($company->approval_status !== 'approved')
                                            <form action="{{ route('admin.companies.approve', $company) }}" method="POST" class="d-inline">
                                                @csrf
                                                <button type="submit" class="btn btn-sm btn-success" title="Approve">
                                                    <i class="bi bi-check-lg"></i>
                                                </button>
                                            </form>
                                        @elseif($company->is_active)
                                            <form action="{{ route('admin.companies.suspend', $company) }}" method="POST" class="d-inline">
                                                @csrf
                                                <button type="submit" class="btn btn-sm btn-outline-secondary" title="Suspend">
                                                    <i class="bi bi-pause-fill"></i>
                                                </button>
                                            </form>
                                        @endif
                                        <a href="{{ route('admin.companies.show', $company) }}"
                                           class="btn btn-sm btn-info" title="View &amp; Domains">
                                            <i class="bi bi-eye"></i>
                                        </a>
                                        <a href="{{ route('admin.companies.edit', $company) }}"
                                           class="btn btn-sm btn-warning" title="Edit">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                        <form action="{{ route('admin.companies.destroy', $company) }}"
                                              method="POST" class="d-inline"
                                              onsubmit="return confirm('Are you sure you want to delete this company?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-danger" title="Delete">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center text-muted py-4">
                                    <i class="bi bi-inbox fs-1 d-block mb-2"></i>
                                    No companies found
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </form>
        </div>

        <!-- Pagination -->
        <div class="d-flex justify-content-center">
            {{ $companies->links() }}
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    // Select All Checkbox
    document.getElementById('selectAll').addEventListener('change', function() {
        const checkboxes = document.querySelectorAll('.company-checkbox');
        checkboxes.forEach(checkbox => checkbox.checked = this.checked);
        toggleBulkDeleteButton();
    });

    // Individual Checkboxes
    document.querySelectorAll('.company-checkbox').forEach(checkbox => {
        checkbox.addEventListener('change', toggleBulkDeleteButton);
    });

    function toggleBulkDeleteButton() {
        const checkedBoxes = document.querySelectorAll('.company-checkbox:checked');
        const bulkDeleteBtn = document.getElementById('bulkDeleteBtn');

        if (checkedBoxes.length > 0) {
            bulkDeleteBtn.style.display = 'inline-block';
        } else {
            bulkDeleteBtn.style.display = 'none';
        }
    }

    // Bulk Delete Button
    document.getElementById('bulkDeleteBtn').addEventListener('click', function() {
        const checkedBoxes = document.querySelectorAll('.company-checkbox:checked');
        if (checkedBoxes.length > 0) {
            if (confirm(`Are you sure you want to delete ${checkedBoxes.length} companies?`)) {
                document.getElementById('bulkDeleteForm').submit();
            }
        }
    });
</script>
@endpush

@extends('company.layouts.app')

@section('title', 'Resume Imports & Exports - ' . config('app.name'))
@section('page-title', 'Gmail, CSV/Excel Resume Import & Export')
@section('page-subtitle', 'Preview spreadsheets or Gmail attachments before importing candidates, and manage compliant exports.')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('company.dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item"><a href="{{ route('company.employees.index') }}">Candidates</a></li>
    <li class="breadcrumb-item active" aria-current="page">Import &amp; Export</li>
@endsection

@section('content')
<div class="row g-4 mb-4">
    <div class="col-md-6">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                <h5 class="mb-0">CSV / Excel Resume Import</h5>
                <div class="btn-group btn-group-sm">
                    <a href="{{ route('company.imports.template', ['format' => 'csv']) }}" class="btn btn-outline-secondary">CSV Sample</a>
                    <a href="{{ route('company.imports.template', ['format' => 'xlsx']) }}" class="btn btn-outline-secondary">Excel (.xlsx) Sample</a>
                </div>
            </div>
            <div class="card-body">
                <p class="small text-muted">
                    Step 1: Upload CSV or .xlsx to preview rows and detect duplicates.
                    Plan status: <strong>{{ $plan && !$plan->allow_csv_import ? 'Disabled' : 'Enabled' }}</strong>.
                </p>
                @canFeature('employee_management.edit')
                    <form action="{{ route('company.imports.preview') }}" method="POST" enctype="multipart/form-data" class="row g-2">
                        @csrf
                        <div class="col-12">
                            <input type="file" name="file" accept=".csv,.xlsx,.txt" required class="form-control form-control-sm">
                        </div>
                        <div class="col-12">
                            <button type="submit" class="btn btn-primary btn-sm">Upload &amp; Preview Records</button>
                        </div>
                    </form>
                @else
                    <div class="alert alert-secondary py-2 small mb-0">Candidate edit permission is required to upload imports.</div>
                @endcanFeature
            </div>
        </div>
    </div>

    <div class="col-md-6">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                <h5 class="mb-0">Gmail Resume Import</h5>
                <span class="{{ $gmailConnection ? 'cp-badge-soft-success' : 'cp-badge-soft-secondary' }}">
                    {{ $gmailConnection ? 'Connected: ' . $gmailConnection->google_email : 'Not Connected' }}
                </span>
            </div>
            <div class="card-body">
                @canFeature('employee_management.edit')
                    @if(!$gmailConnection)
                        <p class="small text-muted">
                            Connect Gmail using minimal read-only permission (<code>gmail.readonly</code>). Attachments are previewed before any candidate record is created.
                        </p>
                        <a href="{{ route('company.imports.gmail.connect') }}" class="btn btn-outline-danger btn-sm">Connect Google Gmail</a>
                    @else
                        <form action="{{ route('company.imports.gmail.preview') }}" method="POST" class="row g-2 mb-3">
                            @csrf
                            <div class="col-md-4">
                                <input type="text" name="label" placeholder="Label (e.g. INBOX)" class="form-control form-control-sm">
                            </div>
                            <div class="col-md-4">
                                <input type="date" name="date_from" class="form-control form-control-sm">
                            </div>
                            <div class="col-md-4">
                                <input type="date" name="date_to" class="form-control form-control-sm">
                            </div>
                            <div class="col-12">
                                <button type="submit" class="btn btn-primary btn-sm">Scan &amp; Preview Resume Attachments</button>
                            </div>
                        </form>
                        <form action="{{ route('company.imports.gmail.disconnect', $gmailConnection) }}" method="POST" onsubmit="return confirm('Disconnect Gmail and revoke stored OAuth access token?')">
                            @csrf
                            <button type="submit" class="btn btn-outline-secondary btn-sm">Disconnect &amp; Revoke Token</button>
                        </form>
                    @endif
                @else
                    <div class="alert alert-secondary py-2 small mb-0">Candidate edit permission is required to manage Gmail imports.</div>
                @endcanFeature
            </div>
        </div>
    </div>
</div>

<div class="card mb-4">
    <div class="card-header"><h5 class="mb-0">Import Batches &amp; Row Preview</h5></div>
    <div class="card-body">
        @forelse($batches as $batch)
            <div class="border rounded p-3 mb-3">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                    <div>
                        <strong class="text-uppercase">{{ $batch->source }}</strong>
                        <span class="cp-badge-soft-info ms-1">{{ ucfirst($batch->status) }}</span>
                        <span class="small text-muted ms-2">{{ $batch->original_filename ?: 'Gmail Sync' }} &middot; Batch {{ $batch->batch_uuid }}</span>
                    </div>
                    <div class="small">
                        Checked: <strong>{{ $batch->total_checked }}</strong> |
                        Eligible: <strong class="text-primary">{{ $batch->eligible_count }}</strong> |
                        Imported: <strong class="text-success">{{ $batch->imported_count }}</strong> |
                        Duplicates: <strong class="text-warning">{{ $batch->duplicate_count }}</strong> |
                        Failed: <strong class="text-danger">{{ $batch->failed_count }}</strong>
                    </div>
                </div>

                @canFeature('employee_management.edit')
                    <div class="d-flex flex-wrap gap-2 mb-2">
                        @if($batch->status === 'previewed' && $batch->eligible_count > 0)
                            <form id="confirmBatchForm_{{ $batch->id }}" action="{{ route('company.imports.confirm', $batch) }}" method="POST">
                                @csrf
                                <button type="submit" class="btn btn-success btn-sm">
                                    Confirm &amp; Import {{ $batch->source === 'gmail' ? 'Selected' : $batch->eligible_count }} Eligible Resumes
                                </button>
                            </form>
                        @endif

                        @if($batch->failed_count > 0)
                            <form action="{{ route('company.imports.retry', $batch) }}" method="POST">
                                @csrf
                                <button type="submit" class="btn btn-outline-warning btn-sm">Retry Failed Rows</button>
                            </form>
                        @endif
                    </div>
                @endcanFeature

                @if($batch->items->count() > 0)
                    <div class="table-responsive mt-2">
                        <table class="table table-sm table-bordered mb-0 align-middle">
                            <thead>
                                <tr>
                                    @if($batch->source === 'gmail' && $batch->status === 'previewed')
                                        <th style="width: 36px;">Sel</th>
                                    @endif
                                    <th>Row</th>
                                    <th>Candidate</th>
                                    <th>Email / Phone</th>
                                    <th>Skills / File</th>
                                    <th>Status</th>
                                    <th>Details</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($batch->items->take(25) as $item)
                                    <tr>
                                        @if($batch->source === 'gmail' && $batch->status === 'previewed')
                                            <td class="text-center">
                                                @if($item->status === 'eligible')
                                                    <input
                                                        type="checkbox"
                                                        class="form-check-input"
                                                        name="selected_item_ids[]"
                                                        value="{{ $item->id }}"
                                                        form="confirmBatchForm_{{ $batch->id }}"
                                                        checked
                                                    >
                                                @endif
                                            </td>
                                        @endif
                                        <td>{{ $item->row_number }}</td>
                                        <td>{{ $item->candidate_name ?: '—' }}</td>
                                        <td class="small">{{ $item->candidate_email ?: '—' }} / {{ $item->candidate_phone ?: '—' }}</td>
                                        <td class="small">{{ $item->resume_filename ?: $item->skills_text ?: '—' }}</td>
                                        <td>
                                            <span class="{{ $item->status === 'imported' ? 'cp-badge-soft-success' : ($item->status === 'failed' ? 'cp-badge-soft-danger' : 'cp-badge-soft-secondary') }}">
                                                {{ $item->status }}
                                            </span>
                                        </td>
                                        <td class="small text-muted">
                                            {{ $item->error_message ?: 'OK' }}
                                            @canFeature('employee_management.edit')
                                                @if($item->status === 'failed')
                                                    <form action="{{ route('company.imports.items.retry', $item) }}" method="POST" class="d-flex gap-1 mt-1">
                                                        @csrf
                                                        <input type="text" name="candidate_name" value="{{ $item->candidate_name }}" required class="form-control form-control-sm" placeholder="Full Name">
                                                        <input type="email" name="candidate_email" value="{{ $item->candidate_email }}" class="form-control form-control-sm" placeholder="Valid Email">
                                                        <button type="submit" class="btn btn-sm btn-outline-primary text-nowrap">Fix &amp; Retry</button>
                                                    </form>
                                                @endif
                                            @endcanFeature
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        @empty
            @include('company.components.empty-state', [
                'icon' => 'fa-file-import',
                'title' => 'No import batches created yet',
                'description' => 'Upload a CSV/Excel spreadsheet or connect Gmail above to preview and import candidates.',
            ])
        @endforelse
    </div>
</div>

<div class="row g-4">
    <div class="col-md-7">
        <div class="card h-100">
            <div class="card-header"><h5 class="mb-0">Candidate Export (CSV / Excel) &amp; Audit History</h5></div>
            <div class="card-body">
                @canFeature('employee_management.export')
                    <form action="{{ route('company.exports.run') }}" method="POST" class="row g-2 mb-3">
                        @csrf
                        <div class="col-md-3">
                            <select name="format" class="form-select form-select-sm">
                                <option value="csv">CSV (.csv)</option>
                                <option value="xlsx">Excel (.xlsx)</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <select name="approval_status" class="form-select form-select-sm">
                                <option value="">All Memberships</option>
                                <option value="approved">Approved Only</option>
                                <option value="pending">Pending Only</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <input type="text" name="q" placeholder="Filter keyword" class="form-control form-control-sm">
                        </div>
                        <div class="col-md-2 d-grid">
                            <button type="submit" class="btn btn-dark btn-sm">Export</button>
                        </div>
                    </form>
                @else
                    <div class="alert alert-secondary py-2 small">Candidate export permission is disabled for your role.</div>
                @endcanFeature

                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Actor</th>
                                <th>Format</th>
                                <th>Records</th>
                                <th>Masked</th>
                                <th>Download</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($exports as $exp)
                                <tr>
                                    <td class="small">{{ $exp->created_at?->format('Y-m-d H:i') }}</td>
                                    <td class="small">{{ $exp->actor_name }}</td>
                                    <td><span class="badge bg-light text-dark border text-uppercase">{{ $exp->format }}</span></td>
                                    <td>{{ $exp->record_count }}</td>
                                    <td>{{ $exp->field_masked ? 'Masked' : 'Full' }}</td>
                                    <td>
                                        @if($exp->status === 'completed' && $exp->file_path)
                                            @canFeature('employee_management.export')
                                                <a href="{{ route('company.exports.download', $exp) }}" class="btn btn-outline-primary btn-sm">Download</a>
                                            @else
                                                <span class="small text-muted">Restricted</span>
                                            @endcanFeature
                                        @else
                                            <span class="small text-muted">{{ $exp->status }}</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="text-center text-muted py-3">No exports run yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-5">
        <div class="card h-100">
            <div class="card-header"><h5 class="mb-0">Company Export Governance</h5></div>
            <div class="card-body">
                @canFeature('employee_management.edit')
                    <form action="{{ route('company.exports.settings') }}" method="POST" class="row g-3">
                        @csrf
                        <div class="col-12">
                            <div class="form-check">
                                <input type="checkbox" class="form-check-input" id="allowExport" name="allow_candidate_export" value="1" @checked($company->allow_candidate_export)>
                                <label class="form-check-label" for="allowExport">Enable Candidate Exports for This Company</label>
                            </div>
                        </div>
                        <div class="col-12">
                            <div class="form-check">
                                <input type="checkbox" class="form-check-input" id="maskExport" name="mask_exported_contacts" value="1" @checked($company->mask_exported_contacts)>
                                <label class="form-check-label" for="maskExport">Mask Email/Phone on Recruiter &amp; Staff Exports</label>
                            </div>
                        </div>
                        <div class="col-12">
                            <label class="form-label small" for="maxMonthlyExports">Company Monthly Export Cap (records)</label>
                            <input type="number" id="maxMonthlyExports" name="max_monthly_exports" min="1" value="{{ $company->max_monthly_exports }}" placeholder="Use plan limit" class="form-control form-control-sm">
                        </div>
                        <div class="col-12">
                            <button type="submit" class="btn btn-primary btn-sm">Save Export Governance</button>
                        </div>
                    </form>
                @else
                    <div class="alert alert-secondary py-2 small mb-0">Candidate edit permission is required to modify export governance settings.</div>
                @endcanFeature
            </div>
        </div>
    </div>
</div>
@endsection

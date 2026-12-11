@extends('company.layouts.app')

@section('title', 'Resume Imports & Exports - ' . config('app.name'))
@section('page-title', 'Gmail, CSV/Excel Resume Import & Export')

@section('content')
<div class="dashboard-widg-bar d-block">
    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger">{{ session('error') }}</div>
    @endif

    <div class="row g-4 mb-4">
        <!-- CSV / Excel Two-Step Import -->
        <div class="col-md-6">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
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
                    <form action="{{ route('company.imports.preview') }}" method="POST" enctype="multipart/form-data" class="row g-2">
                        @csrf
                        <div class="col-12">
                            <input type="file" name="file" accept=".csv,.xlsx,.txt" required class="form-control form-control-sm">
                        </div>
                        <div class="col-12">
                            <button type="submit" class="btn btn-primary btn-sm">Upload & Preview Records</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Gmail OAuth Resume Import -->
        <div class="col-md-6">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">Gmail Resume Import</h5>
                    <span class="badge bg-{{ $gmailConnection ? 'success' : 'secondary' }}">
                        {{ $gmailConnection ? 'Connected: ' . $gmailConnection->google_email : 'Not Connected' }}
                    </span>
                </div>
                <div class="card-body">
                    @if(!$gmailConnection)
                        <p class="small text-muted">
                            Connect Gmail using minimal read-only permission (`gmail.readonly`). Attachments are previewed before any candidate record is created.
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
                            <div class="col-md-8">
                                <button type="submit" class="btn btn-primary btn-sm">Scan & Preview Resume Attachments</button>
                            </div>
                        </form>
                        <form action="{{ route('company.imports.gmail.disconnect', $gmailConnection) }}" method="POST">
                            @csrf
                            <button type="submit" class="btn btn-outline-secondary btn-sm">Disconnect & Revoke Token</button>
                        </form>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Preview & Recent Import Batches -->
    <div class="card mb-4">
        <div class="card-header"><h5 class="mb-0">Import Batches & Row Preview</h5></div>
        <div class="card-body">
            @forelse($batches as $batch)
                <div class="border rounded p-3 mb-3">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                        <div>
                            <strong class="text-uppercase">{{ $batch->source }}</strong>
                            <span class="badge bg-info text-dark ms-1">{{ ucfirst($batch->status) }}</span>
                            <span class="small text-muted ms-2">{{ $batch->original_filename ?: 'Gmail Sync' }} • Batch {{ $batch->batch_uuid }}</span>
                        </div>
                        <div class="small">
                            Checked: <strong>{{ $batch->total_checked }}</strong> |
                            Eligible: <strong class="text-primary">{{ $batch->eligible_count }}</strong> |
                            Imported: <strong class="text-success">{{ $batch->imported_count }}</strong> |
                            Duplicates: <strong class="text-warning">{{ $batch->duplicate_count }}</strong> |
                            Failed: <strong class="text-danger">{{ $batch->failed_count }}</strong>
                        </div>
                    </div>

                    @if($batch->status === 'previewed' && $batch->eligible_count > 0)
                        <form action="{{ route('company.imports.confirm', $batch) }}" method="POST" class="mb-2">
                            @csrf
                            <button type="submit" class="btn btn-success btn-sm">Confirm & Import {{ $batch->eligible_count }} Eligible Resumes</button>
                        </form>
                    @endif

                    @if($batch->failed_count > 0)
                        <form action="{{ route('company.imports.retry', $batch) }}" method="POST" class="mb-2 d-inline">
                            @csrf
                            <button type="submit" class="btn btn-outline-warning btn-sm">Retry Failed Rows</button>
                        </form>
                    @endif

                    @if($batch->items->count() > 0)
                        <div class="table-responsive mt-2">
                            <table class="table table-sm table-bordered mb-0">
                                <thead>
                                    <tr>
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
                                            <td>{{ $item->row_number }}</td>
                                            <td>{{ $item->candidate_name ?: '—' }}</td>
                                            <td class="small">{{ $item->candidate_email ?: '—' }} / {{ $item->candidate_phone ?: '—' }}</td>
                                            <td class="small">{{ $item->resume_filename ?: $item->skills_text ?: '—' }}</td>
                                            <td><span class="badge bg-{{ $item->status === 'imported' ? 'success' : ($item->status === 'failed' ? 'danger' : 'secondary') }}">{{ $item->status }}</span></td>
                                            <td class="small text-muted">
                                                {{ $item->error_message ?: 'OK' }}
                                                @if($item->status === 'failed')
                                                    <form action="{{ route('company.imports.items.retry', $item) }}" method="POST" class="d-flex gap-1 mt-1">
                                                        @csrf
                                                        <input type="text" name="candidate_name" value="{{ $item->candidate_name }}" required class="form-control form-control-sm" placeholder="Full Name">
                                                        <input type="email" name="candidate_email" value="{{ $item->candidate_email }}" class="form-control form-control-sm" placeholder="Valid Email">
                                                        <button type="submit" class="btn btn-xs btn-outline-primary">Fix & Retry</button>
                                                    </form>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            @empty
                <p class="text-muted mb-0">No import batches created yet.</p>
            @endforelse
        </div>
    </div>

    <!-- Resume / Candidate Export & Settings -->
    <div class="row g-4">
        <div class="col-md-7">
            <div class="card">
                <div class="card-header"><h5 class="mb-0">Candidate Export (CSV / Excel) & Audit History</h5></div>
                <div class="card-body">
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

                    <div class="table-responsive">
                        <table class="table table-sm align-middle">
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
                                                <a href="{{ route('company.exports.download', $exp) }}" class="btn btn-outline-primary btn-sm py-0 px-2">Download</a>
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
            <div class="card">
                <div class="card-header"><h5 class="mb-0">Company Export Governance</h5></div>
                <div class="card-body">
                    <form action="{{ route('company.exports.settings') }}" method="POST" class="row g-3">
                        @csrf
                        <div class="col-12 form-check ms-2">
                            <input type="checkbox" class="form-check-input" id="allowExport" name="allow_candidate_export" value="1" @checked($company->allow_candidate_export)>
                            <label class="form-check-label" for="allowExport">Enable Candidate Exports for This Company</label>
                        </div>
                        <div class="col-12 form-check ms-2">
                            <input type="checkbox" class="form-check-input" id="maskExport" name="mask_exported_contacts" value="1" @checked($company->mask_exported_contacts)>
                            <label class="form-check-label" for="maskExport">Mask Email/Phone on Recruiter &amp; Staff Exports</label>
                        </div>
                        <div class="col-12">
                            <label class="form-label small">Company Monthly Export Cap (records)</label>
                            <input type="number" name="max_monthly_exports" min="1" value="{{ $company->max_monthly_exports }}" placeholder="Use plan limit" class="form-control form-control-sm">
                        </div>
                        <div class="col-12">
                            <button type="submit" class="btn btn-primary btn-sm">Save Export Governance</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

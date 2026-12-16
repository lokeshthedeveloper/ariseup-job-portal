@extends('layouts.admin')

@section('title', 'Education Merge Management')
@section('page-title', 'Education Merge & Normalization')
@section('page-subtitle', 'Standardize parsed qualification variations into canonical degrees without altering candidate originals.')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item active" aria-current="page">Education Merge</li>
@endsection

@section('content')
<div class="alert alert-info small mb-4">
    <strong>Safe Normalization Policy:</strong> Similar-looking degree levels (such as <code>BCA</code> vs <code>MCA</code> or <code>B.Tech</code> vs <code>M.Tech</code>) are never auto-merged. Only admin-approved rules are applied, and every merge preserves <code>original_course_name</code> with full undo support.
</div>

<div class="card shadow-sm mb-4">
    <div class="card-header bg-white"><h6 class="mb-0 fw-semibold">Create or Apply Education Merge Rule</h6></div>
    <div class="card-body">
        <form method="POST" action="{{ route('admin.normalization.educations.merge') }}" class="row g-3 align-items-end">
            @csrf
            <div class="col-md-3">
                <label for="eduSourceValue" class="form-label small fw-semibold">Raw / Variant Education</label>
                <input type="text" name="source_value" id="eduSourceValue" class="form-control form-control-sm" required placeholder="e.g. B.Tech, BTech, B.E.">
            </div>
            <div class="col-md-3">
                <label for="eduCanonicalValue" class="form-label small fw-semibold">Canonical Value</label>
                <input type="text" name="canonical_value" id="eduCanonicalValue" class="form-control form-control-sm" required placeholder="e.g. Bachelor of Technology">
            </div>
            <div class="col-md-2">
                <label for="eduMasterId" class="form-label small fw-semibold">Master Education (Optional)</label>
                <select name="canonical_education_id" id="eduMasterId" class="form-select form-select-sm">
                    <option value="">-- Match By Name --</option>
                    @foreach($masterEducations as $me)
                        <option value="{{ $me->id }}">{{ $me->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label for="eduReason" class="form-label small fw-semibold">Reason</label>
                <input type="text" name="merge_reason" id="eduReason" class="form-control form-control-sm" placeholder="Admin standardization">
            </div>
            <div class="col-md-2 d-flex flex-column gap-1">
                <div class="form-check">
                    <input type="checkbox" class="form-check-input" id="eduAutoApply" name="is_auto_apply" value="1" checked>
                    <label class="form-check-label small" for="eduAutoApply">Auto-apply future</label>
                </div>
                <button type="submit" class="btn btn-sm btn-primary w-100">Merge Records</button>
            </div>
        </form>
    </div>
</div>

<div class="card shadow-sm mb-4">
    <div class="card-header bg-white"><h6 class="mb-0 fw-semibold">Education Normalization Queue &amp; Rules</h6></div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Raw Value</th>
                    <th>Canonical Value</th>
                    <th>Suggested Match</th>
                    <th>Candidates</th>
                    <th>Status</th>
                    <th>Auto-Apply</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($mappings as $m)
                    <tr>
                        <td><code>{{ $m->source_value }}</code></td>
                        <td><strong>{{ $m->canonical_value ?: '—' }}</strong></td>
                        <td class="small">
                            @if($m->suggested_canonical_value)
                                {{ $m->suggested_canonical_value }} <span class="badge bg-light text-dark">{{ $m->suggested_similarity }}%</span>
                            @else
                                <span class="text-muted">None</span>
                            @endif
                        </td>
                        <td>{{ $m->candidate_count }}</td>
                        <td><span class="badge bg-{{ $m->status === 'approved' ? 'success' : ($m->status === 'pending' ? 'warning text-dark' : 'secondary') }}">{{ strtoupper($m->status) }}</span></td>
                        <td>{{ $m->is_auto_apply ? 'Yes' : 'No' }}</td>
                        <td class="text-end">
                            @if($m->suggested_canonical_value && $m->status === 'pending')
                                <form method="POST" action="{{ route('admin.normalization.educations.merge') }}" class="d-inline">
                                    @csrf
                                    <input type="hidden" name="source_value" value="{{ $m->source_value }}">
                                    <input type="hidden" name="canonical_value" value="{{ $m->suggested_canonical_value }}">
                                    <input type="hidden" name="is_auto_apply" value="1">
                                    <button type="submit" class="btn btn-xs btn-outline-success btn-sm py-0 px-2">Approve Suggestion</button>
                                </form>
                            @endif
                            @if($m->status === 'pending')
                                <form method="POST" action="{{ route('admin.normalization.educations.reject', $m) }}" class="d-inline">
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-outline-secondary py-0 px-2">Dismiss</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-4">No education variations queued yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-header bg-white"><h6 class="mb-0 fw-semibold">Merge History &amp; Undo</h6></div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>When</th>
                    <th>Original</th>
                    <th>Canonical</th>
                    <th>Affected Records</th>
                    <th>Reason</th>
                    <th>State</th>
                    <th class="text-end">Undo</th>
                </tr>
            </thead>
            <tbody>
                @forelse($histories as $hist)
                    <tr>
                        <td class="small text-muted">{{ $hist->created_at?->format('d M Y H:i') }}</td>
                        <td><code>{{ $hist->original_value }}</code></td>
                        <td><strong>{{ $hist->canonical_value }}</strong></td>
                        <td>{{ $hist->affected_records_count }}</td>
                        <td class="small text-muted">{{ $hist->reason ?: '—' }}</td>
                        <td>
                            @if($hist->is_undone)
                                <span class="badge bg-secondary">Undone</span>
                            @else
                                <span class="badge bg-success">Active</span>
                            @endif
                        </td>
                        <td class="text-end">
                            @if(! $hist->is_undone)
                                <form method="POST" action="{{ route('admin.normalization.educations.undo', $hist) }}" class="d-inline">
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-outline-danger py-0 px-2">Undo Merge</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-4">No merge history entries yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

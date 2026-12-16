@extends('layouts.admin')

@section('title', 'Skills Merge Management')
@section('page-title', 'Skills Merge & Normalization')
@section('page-subtitle', 'Map parsed candidate skill variants into canonical taxonomy values with full undo safety.')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item active" aria-current="page">Skills Merge</li>
@endsection

@section('content')
<div class="card shadow-sm mb-4">
    <div class="card-header bg-white"><h6 class="mb-0 fw-semibold">Create or Apply Skill Merge Rule</h6></div>
    <div class="card-body">
        <form method="POST" action="{{ route('admin.normalization.skills.merge') }}" class="row g-3 align-items-end">
            @csrf
            <div class="col-md-3">
                <label for="skillSourceValue" class="form-label small fw-semibold">Raw / Variant Skill</label>
                <input type="text" name="source_value" id="skillSourceValue" class="form-control form-control-sm" required placeholder="e.g. ReactJS, React.js">
            </div>
            <div class="col-md-3">
                <label for="skillCanonicalValue" class="form-label small fw-semibold">Canonical Skill</label>
                <input type="text" name="canonical_value" id="skillCanonicalValue" class="form-control form-control-sm" required placeholder="e.g. React">
            </div>
            <div class="col-md-2">
                <label for="skillMasterId" class="form-label small fw-semibold">Master Skill (Optional)</label>
                <select name="canonical_skill_id" id="skillMasterId" class="form-select form-select-sm">
                    <option value="">-- Match By Name --</option>
                    @foreach($masterSkills as $ms)
                        <option value="{{ $ms->id }}">{{ $ms->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label for="skillReason" class="form-label small fw-semibold">Reason</label>
                <input type="text" name="merge_reason" id="skillReason" class="form-control form-control-sm" placeholder="Alias cleanup">
            </div>
            <div class="col-md-2 d-flex flex-column gap-1">
                <div class="form-check">
                    <input type="checkbox" class="form-check-input" id="skillAutoApply" name="is_auto_apply" value="1" checked>
                    <label class="form-check-label small" for="skillAutoApply">Auto-apply future</label>
                </div>
                <button type="submit" class="btn btn-sm btn-primary w-100">Merge Records</button>
            </div>
        </form>
    </div>
</div>

<div class="card shadow-sm mb-4">
    <div class="card-header bg-white"><h6 class="mb-0 fw-semibold">Skills Normalization Queue &amp; Rules</h6></div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Raw Skill</th>
                    <th>Canonical Skill</th>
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
                                <form method="POST" action="{{ route('admin.normalization.skills.merge') }}" class="d-inline">
                                    @csrf
                                    <input type="hidden" name="source_value" value="{{ $m->source_value }}">
                                    <input type="hidden" name="canonical_value" value="{{ $m->suggested_canonical_value }}">
                                    <input type="hidden" name="is_auto_apply" value="1">
                                    <button type="submit" class="btn btn-sm btn-outline-success py-0 px-2">Approve Suggestion</button>
                                </form>
                            @endif
                            @if($m->status === 'pending')
                                <form method="POST" action="{{ route('admin.normalization.skills.reject', $m) }}" class="d-inline">
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-outline-secondary py-0 px-2">Dismiss</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-4">No skill variations queued yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-header bg-white"><h6 class="mb-0 fw-semibold">Skill Merge History &amp; Undo</h6></div>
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
                                <form method="POST" action="{{ route('admin.normalization.skills.undo', $hist) }}" class="d-inline">
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-outline-danger py-0 px-2">Undo Merge</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-4">No skill merge history entries yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

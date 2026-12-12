@extends('layouts.admin')

@section('title', 'Database Backups')
@section('page-title', 'Database Backup Snapshots')
@section('page-subtitle', 'Create, download, and manage platform database snapshots.')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item active" aria-current="page">Database Backups</li>
@endsection

@section('page-actions')
    <form action="{{ route('admin.operations.backups.store') }}" method="POST" class="d-flex gap-2">
        @csrf
        <input type="text" name="notes" class="form-control form-control-sm" placeholder="Optional backup label" style="width: 220px;">
        <button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-plus-circle"></i> Create Backup Now</button>
    </form>
@endsection

@section('content')

<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr><th>Filename</th><th>Driver</th><th>Size</th><th>Created By</th><th>Notes</th><th>Created At</th><th>Actions</th></tr>
            </thead>
            <tbody>
                @forelse($backups as $backup)
                    <tr>
                        <td class="fw-semibold">{{ $backup->filename }}</td>
                        <td><span class="badge bg-light text-dark border">{{ $backup->driver }}</span></td>
                        <td>{{ number_format($backup->size_bytes) }} B</td>
                        <td>{{ $backup->createdByAdmin?->name ?: 'System' }}</td>
                        <td class="small text-muted">{{ $backup->notes }}</td>
                        <td class="small text-muted">{{ $backup->created_at?->format('d M Y H:i') }}</td>
                        <td class="d-flex gap-1">
                            <a href="{{ route('admin.operations.backups.download', $backup) }}" class="btn btn-sm btn-outline-primary">Download</a>
                            <form action="{{ route('admin.operations.backups.destroy', $backup) }}" method="POST" onsubmit="return confirm('Delete backup?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-4">No backups created yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-footer bg-white">{{ $backups->links() }}</div>
</div>
@endsection

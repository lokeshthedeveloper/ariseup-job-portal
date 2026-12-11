@extends('company.layouts.app')

@section('title', 'CMS Pages - ' . config('app.name'))
@section('page-title', 'CMS Pages')

@section('content')
<div class="dashboard-widg-bar d-block">
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div>
                <h4 class="mb-0">White-Label CMS Pages</h4>
                <small class="text-muted">Manage About, Privacy, Terms, and custom landing pages for {{ $company->name }}.</small>
            </div>
            <a href="{{ route('company.pages.create') }}" class="btn btn-primary btn-sm">
                <i class="fa-solid fa-plus me-1"></i> New Page
            </a>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th>Title</th>
                            <th>Slug</th>
                            <th>Menu Placement</th>
                            <th>Status</th>
                            <th width="160">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($pages as $page)
                            <tr>
                                <td><strong>{{ $page->title }}</strong></td>
                                <td><code>/pages/{{ $page->slug }}</code></td>
                                <td>
                                    @if($page->show_in_header) <span class="badge bg-primary">Header</span> @endif
                                    @if($page->show_in_footer) <span class="badge bg-info text-dark">Footer</span> @endif
                                    @if(!$page->show_in_header && !$page->show_in_footer) <span class="text-muted small">Hidden</span> @endif
                                </td>
                                <td>
                                    <span class="badge bg-{{ $page->is_published ? 'success' : 'secondary' }}">
                                        {{ $page->is_published ? 'Published' : 'Draft' }}
                                    </span>
                                </td>
                                <td>
                                    <a href="{{ route('company.pages.edit', $page) }}" class="btn btn-sm btn-warning">Edit</a>
                                    <form action="{{ route('company.pages.destroy', $page) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete this page?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-danger"><i class="fa-solid fa-trash"></i></button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-muted py-4">No CMS pages created yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mt-3">{{ $pages->links() }}</div>
        </div>
    </div>
</div>
@endsection

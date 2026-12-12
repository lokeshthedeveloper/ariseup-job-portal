@extends('company.layouts.app')

@section('title', 'CMS Pages - ' . config('app.name'))
@section('page-title', 'CMS Pages')
@section('page-subtitle', 'Manage custom About, Privacy, Terms, and informational pages for ' . $company->name . '.')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('company.dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item active" aria-current="page">CMS Pages</li>
@endsection

@section('page-actions')
    <a href="{{ route('company.pages.create') }}" class="btn btn-primary btn-sm">
        <i class="fa-solid fa-plus"></i> New Page
    </a>
@endsection

@section('content')
<div class="card">
    <div class="card-header">
        <h5 class="mb-0">White-Label CMS Pages</h5>
        <small class="text-muted">Control header and footer navigation placement per page.</small>
    </div>
    <div class="card-body p-0">
        @if($pages->isEmpty())
            @include('company.components.empty-state', [
                'icon' => 'fa-file-lines',
                'title' => 'No CMS pages created yet',
                'description' => 'Publish About Us, Privacy Policy, or landing pages tailored to your brand.',
                'actionLabel' => 'New Page',
                'actionUrl' => route('company.pages.create'),
            ])
        @else
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Title</th>
                            <th>Slug</th>
                            <th>Menu Placement</th>
                            <th>Status</th>
                            <th style="width: 170px;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($pages as $page)
                            <tr>
                                <td class="fw-semibold">{{ $page->title }}</td>
                                <td><code>/pages/{{ $page->slug }}</code></td>
                                <td>
                                    @if($page->show_in_header) <span class="cp-badge-soft-primary me-1">Header</span> @endif
                                    @if($page->show_in_footer) <span class="cp-badge-soft-info me-1">Footer</span> @endif
                                    @if(!$page->show_in_header && !$page->show_in_footer) <span class="text-muted small">Hidden</span> @endif
                                </td>
                                <td>
                                    <span class="{{ $page->is_published ? 'cp-badge-soft-success' : 'cp-badge-soft-secondary' }}">
                                        {{ $page->is_published ? 'Published' : 'Draft' }}
                                    </span>
                                </td>
                                <td>
                                    <div class="d-flex gap-1">
                                        <a href="{{ route('company.pages.edit', $page) }}" class="btn btn-sm btn-outline-primary">Edit</a>
                                        <form action="{{ route('company.pages.destroy', $page) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete this page?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete page">
                                                <i class="fa-solid fa-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
    @if($pages->hasPages())
        <div class="card-footer bg-white d-flex justify-content-end">{{ $pages->links() }}</div>
    @endif
</div>
@endsection

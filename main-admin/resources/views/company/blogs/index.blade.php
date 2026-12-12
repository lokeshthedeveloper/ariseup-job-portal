@extends('company.layouts.app')

@section('title', 'Tenant Blogs - ' . config('app.name'))
@section('page-title', 'Tenant Blogs')
@section('page-subtitle', 'Publish career advice, industry updates, and hiring announcements on ' . $company->name . '.')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('company.dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item active" aria-current="page">Blogs</li>
@endsection

@section('page-actions')
    <a href="{{ route('company.blogs.create') }}" class="btn btn-primary btn-sm">
        <i class="fa-solid fa-plus"></i> New Article
    </a>
@endsection

@section('content')
<div class="card">
    <div class="card-header">
        <h5 class="mb-0">Blog Articles</h5>
        <small class="text-muted">Manage published articles and drafts displayed under <code>/blog</code>.</small>
    </div>
    <div class="card-body p-0">
        @if($blogs->isEmpty())
            @include('company.components.empty-state', [
                'icon' => 'fa-newspaper',
                'title' => 'No blog articles created yet',
                'description' => 'Write your first career insights article to attract candidates to your portal.',
                'actionLabel' => 'New Article',
                'actionUrl' => route('company.blogs.create'),
            ])
        @else
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Title</th>
                            <th>Category</th>
                            <th>Status</th>
                            <th>Published</th>
                            <th style="width: 170px;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($blogs as $blog)
                            <tr>
                                <td>
                                    <div class="fw-semibold">{{ $blog->title }}</div>
                                    <div class="small text-muted"><code>/blog/{{ $blog->slug }}</code></div>
                                </td>
                                <td>{{ $blog->category ?? 'General' }}</td>
                                <td>
                                    <span class="{{ $blog->status === 'published' ? 'cp-badge-soft-success' : 'cp-badge-soft-secondary' }}">
                                        {{ ucfirst($blog->status) }}
                                    </span>
                                </td>
                                <td class="small text-muted">{{ $blog->published_at ? $blog->published_at->format('M d, Y') : '—' }}</td>
                                <td>
                                    <div class="d-flex gap-1">
                                        <a href="{{ route('company.blogs.edit', $blog) }}" class="btn btn-sm btn-outline-primary">Edit</a>
                                        <form action="{{ route('company.blogs.destroy', $blog) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete this blog post?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete post">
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
    @if($blogs->hasPages())
        <div class="card-footer bg-white d-flex justify-content-end">{{ $blogs->links() }}</div>
    @endif
</div>
@endsection

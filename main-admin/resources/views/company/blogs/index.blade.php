@extends('company.layouts.app')

@section('title', 'Tenant Blogs - ' . config('app.name'))
@section('page-title', 'Tenant Blogs')

@section('content')
<div class="dashboard-widg-bar d-block">
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div>
                <h4 class="mb-0">Blog Articles</h4>
                <small class="text-muted">Publish career advice and company news on your white-label portal.</small>
            </div>
            <a href="{{ route('company.blogs.create') }}" class="btn btn-primary btn-sm">
                <i class="fa-solid fa-plus me-1"></i> New Article
            </a>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th>Title</th>
                            <th>Category</th>
                            <th>Status</th>
                            <th>Published</th>
                            <th width="160">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($blogs as $blog)
                            <tr>
                                <td>
                                    <strong>{{ $blog->title }}</strong>
                                    <div class="small text-muted"><code>/blog/{{ $blog->slug }}</code></div>
                                </td>
                                <td>{{ $blog->category ?? 'General' }}</td>
                                <td>
                                    <span class="badge bg-{{ $blog->status === 'published' ? 'success' : 'secondary' }}">
                                        {{ ucfirst($blog->status) }}
                                    </span>
                                </td>
                                <td>{{ $blog->published_at ? $blog->published_at->format('M d, Y') : '—' }}</td>
                                <td>
                                    <a href="{{ route('company.blogs.edit', $blog) }}" class="btn btn-sm btn-warning">Edit</a>
                                    <form action="{{ route('company.blogs.destroy', $blog) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete this blog post?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-danger"><i class="fa-solid fa-trash"></i></button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-muted py-4">No blog articles created yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mt-3">{{ $blogs->links() }}</div>
        </div>
    </div>
</div>
@endsection

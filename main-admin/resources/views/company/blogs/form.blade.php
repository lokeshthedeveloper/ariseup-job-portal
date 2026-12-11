@extends('company.layouts.app')

@section('title', ($blog ? 'Edit Blog Post' : 'Create Blog Post') . ' - ' . config('app.name'))
@section('page-title', $blog ? 'Edit Blog Post' : 'Create Blog Post')

@section('content')
<div class="dashboard-widg-bar d-block">
    <div class="card">
        <div class="card-body">
            <form action="{{ $blog ? route('company.blogs.update', $blog) : route('company.blogs.store') }}" method="POST" enctype="multipart/form-data">
                @csrf
                @if($blog) @method('PUT') @endif

                <div class="row g-3">
                    <div class="col-md-8">
                        <label class="form-label">Title <span class="text-danger">*</span></label>
                        <input type="text" name="title" class="form-control" value="{{ old('title', $blog->title ?? '') }}" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Status</label>
                        <select name="status" class="form-select">
                            <option value="published" {{ old('status', $blog->status ?? 'published') === 'published' ? 'selected' : '' }}>Published</option>
                            <option value="draft" {{ old('status', $blog->status ?? '') === 'draft' ? 'selected' : '' }}>Draft</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Slug</label>
                        <input type="text" name="slug" class="form-control" value="{{ old('slug', $blog->slug ?? '') }}" placeholder="auto-generated">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Category</label>
                        <input type="text" name="category" class="form-control" value="{{ old('category', $blog->category ?? '') }}" placeholder="e.g. Career Advice">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Tags (comma separated)</label>
                        <input type="text" name="tags_input" class="form-control" value="{{ old('tags_input', is_array($blog?->tags) ? implode(', ', $blog->tags) : '') }}">
                    </div>
                    <div class="col-md-12">
                        <label class="form-label">Excerpt</label>
                        <textarea name="excerpt" rows="2" class="form-control">{{ old('excerpt', $blog->excerpt ?? '') }}</textarea>
                    </div>
                    <div class="col-md-12">
                        <label class="form-label">Content</label>
                        <textarea name="content" rows="8" class="form-control">{{ old('content', $blog->content ?? '') }}</textarea>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Featured Image</label>
                        <input type="file" name="featured_image" class="form-control" accept="image/*">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">SEO Meta Title</label>
                        <input type="text" name="meta_title" class="form-control" value="{{ old('meta_title', $blog->meta_title ?? '') }}">
                    </div>
                </div>

                <div class="mt-4 d-flex justify-content-between">
                    <a href="{{ route('company.blogs.index') }}" class="btn btn-secondary">Back</a>
                    <button type="submit" class="btn btn-primary">{{ $blog ? 'Save Article' : 'Publish Article' }}</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

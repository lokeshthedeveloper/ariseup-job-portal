@extends('company.layouts.app')

@section('title', ($blog ? 'Edit Blog Post' : 'Create Blog Post') . ' - ' . config('app.name'))
@section('page-title', $blog ? 'Edit Blog Post' : 'Create Blog Post')
@section('page-subtitle', 'Compose article body, tags, cover artwork, and SEO metadata.')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('company.dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item"><a href="{{ route('company.blogs.index') }}">Blogs</a></li>
    <li class="breadcrumb-item active" aria-current="page">{{ $blog ? 'Edit Post' : 'New Post' }}</li>
@endsection

@section('page-actions')
    <a href="{{ route('company.blogs.index') }}" class="btn btn-outline-secondary btn-sm">
        <i class="fa-solid fa-arrow-left"></i> Back to Blogs
    </a>
@endsection

@section('content')
<div class="card">
    <div class="card-body p-4">
        <form action="{{ $blog ? route('company.blogs.update', $blog) : route('company.blogs.store') }}" method="POST" enctype="multipart/form-data">
            @csrf
            @if($blog) @method('PUT') @endif

            <div class="row g-3">
                <div class="col-md-8">
                    <label for="blog_title" class="form-label">Title <span class="text-danger">*</span></label>
                    <input type="text" id="blog_title" name="title" class="form-control @error('title') is-invalid @enderror" value="{{ old('title', $blog->title ?? '') }}" required>
                    @error('title')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-4">
                    <label for="blog_status" class="form-label">Status</label>
                    <select id="blog_status" name="status" class="form-select">
                        <option value="published" @selected(old('status', $blog->status ?? 'published') === 'published')>Published</option>
                        <option value="draft" @selected(old('status', $blog->status ?? '') === 'draft')>Draft</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label for="blog_slug" class="form-label">Slug</label>
                    <input type="text" id="blog_slug" name="slug" class="form-control @error('slug') is-invalid @enderror" value="{{ old('slug', $blog->slug ?? '') }}" placeholder="auto-generated">
                    @error('slug')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-4">
                    <label for="blog_category" class="form-label">Category</label>
                    <input type="text" id="blog_category" name="category" class="form-control" value="{{ old('category', $blog->category ?? '') }}" placeholder="e.g. Career Advice">
                </div>
                <div class="col-md-4">
                    <label for="blog_tags_input" class="form-label">Tags (comma separated)</label>
                    <input type="text" id="blog_tags_input" name="tags_input" class="form-control" value="{{ old('tags_input', is_array($blog?->tags) ? implode(', ', $blog->tags) : '') }}">
                </div>
                <div class="col-md-12">
                    <label for="blog_excerpt" class="form-label">Excerpt</label>
                    <textarea id="blog_excerpt" name="excerpt" rows="2" class="form-control">{{ old('excerpt', $blog->excerpt ?? '') }}</textarea>
                </div>
                <div class="col-md-12">
                    <label for="blog_content" class="form-label">Content</label>
                    <textarea id="blog_content" name="content" rows="8" class="form-control">{{ old('content', $blog->content ?? '') }}</textarea>
                </div>
                <div class="col-md-6">
                    <label for="blog_featured_image" class="form-label">Featured Image</label>
                    @if($blog?->featured_image)
                        <div class="mb-2">
                            <img src="{{ asset('storage/' . ltrim($blog->featured_image, '/')) }}" alt="Current featured image" class="img-thumbnail" style="max-height: 76px;">
                        </div>
                    @endif
                    <input type="file" id="blog_featured_image" name="featured_image" class="form-control @error('featured_image') is-invalid @enderror" accept="image/*">
                    @error('featured_image')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-6">
                    <label for="blog_meta_title" class="form-label">SEO Meta Title</label>
                    <input type="text" id="blog_meta_title" name="meta_title" class="form-control" value="{{ old('meta_title', $blog->meta_title ?? '') }}">
                </div>
                <div class="col-md-12">
                    <label for="blog_meta_description" class="form-label">SEO Meta Description</label>
                    <textarea id="blog_meta_description" name="meta_description" rows="2" class="form-control @error('meta_description') is-invalid @enderror">{{ old('meta_description', $blog->meta_description ?? '') }}</textarea>
                    @error('meta_description')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
            </div>

            <div class="mt-4 d-flex justify-content-between border-top pt-3">
                <a href="{{ route('company.blogs.index') }}" class="btn btn-outline-secondary">Back</a>
                <button type="submit" class="btn btn-primary">{{ $blog ? 'Save Article' : 'Publish Article' }}</button>
            </div>
        </form>
    </div>
</div>
@endsection

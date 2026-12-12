@extends('company.layouts.app')

@section('title', ($page ? 'Edit CMS Page' : 'Create CMS Page') . ' - ' . config('app.name'))
@section('page-title', $page ? 'Edit CMS Page' : 'Create CMS Page')
@section('page-subtitle', 'Configure content, SEO metadata, and portal navigation visibility.')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('company.dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item"><a href="{{ route('company.pages.index') }}">CMS Pages</a></li>
    <li class="breadcrumb-item active" aria-current="page">{{ $page ? 'Edit Page' : 'New Page' }}</li>
@endsection

@section('page-actions')
    <a href="{{ route('company.pages.index') }}" class="btn btn-outline-secondary btn-sm">
        <i class="fa-solid fa-arrow-left"></i> Back to Pages
    </a>
@endsection

@section('content')
<div class="card">
    <div class="card-body p-4">
        <form action="{{ $page ? route('company.pages.update', $page) : route('company.pages.store') }}" method="POST" enctype="multipart/form-data">
            @csrf
            @if($page) @method('PUT') @endif

            <div class="row g-3">
                <div class="col-md-6">
                    <label for="page_title" class="form-label">Page Title <span class="text-danger">*</span></label>
                    <input type="text" id="page_title" name="title" class="form-control @error('title') is-invalid @enderror" value="{{ old('title', $page->title ?? '') }}" required>
                    @error('title')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-4">
                    <label for="page_slug" class="form-label">Slug (e.g. about, privacy, terms)</label>
                    <input type="text" id="page_slug" name="slug" class="form-control @error('slug') is-invalid @enderror" value="{{ old('slug', $page->slug ?? '') }}" placeholder="auto-from-title">
                    @error('slug')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-2">
                    <label for="page_sort_order" class="form-label">Sort Order</label>
                    <input type="number" id="page_sort_order" name="sort_order" class="form-control" value="{{ old('sort_order', $page->sort_order ?? 0) }}" min="0">
                </div>
                <div class="col-md-12">
                    <label for="page_content" class="form-label">Page Content</label>
                    <textarea id="page_content" name="content" rows="8" class="form-control">{{ old('content', $page->content ?? '') }}</textarea>
                </div>
                <div class="col-md-6">
                    <label for="page_meta_title" class="form-label">Meta Title</label>
                    <input type="text" id="page_meta_title" name="meta_title" class="form-control" value="{{ old('meta_title', $page->meta_title ?? '') }}">
                </div>
                <div class="col-md-6">
                    <label for="page_featured_image" class="form-label">Featured Image</label>
                    @if($page?->featured_image)
                        <div class="mb-2">
                            <img src="{{ asset('storage/' . ltrim($page->featured_image, '/')) }}" alt="Current featured image" class="img-thumbnail" style="max-height: 76px;">
                        </div>
                    @endif
                    <input type="file" id="page_featured_image" name="featured_image" class="form-control @error('featured_image') is-invalid @enderror" accept="image/*">
                    @error('featured_image')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-12">
                    <label for="page_meta_description" class="form-label">Meta Description</label>
                    <textarea id="page_meta_description" name="meta_description" rows="2" class="form-control">{{ old('meta_description', $page->meta_description ?? '') }}</textarea>
                </div>
                <div class="col-md-12 d-flex flex-wrap gap-4 pt-1">
                    <div class="form-check">
                        <input type="checkbox" name="is_published" value="1" class="form-check-input" id="is_published" @checked(old('is_published', $page->is_published ?? true))>
                        <label class="form-check-label" for="is_published">Published</label>
                    </div>
                    <div class="form-check">
                        <input type="checkbox" name="show_in_header" value="1" class="form-check-input" id="show_in_header" @checked(old('show_in_header', $page->show_in_header ?? false))>
                        <label class="form-check-label" for="show_in_header">Show Link in Header</label>
                    </div>
                    <div class="form-check">
                        <input type="checkbox" name="show_in_footer" value="1" class="form-check-input" id="show_in_footer" @checked(old('show_in_footer', $page->show_in_footer ?? true))>
                        <label class="form-check-label" for="show_in_footer">Show Link in Footer</label>
                    </div>
                </div>
            </div>

            <div class="mt-4 d-flex justify-content-between border-top pt-3">
                <a href="{{ route('company.pages.index') }}" class="btn btn-outline-secondary">Back</a>
                <button type="submit" class="btn btn-primary">{{ $page ? 'Save Page' : 'Create Page' }}</button>
            </div>
        </form>
    </div>
</div>
@endsection

@extends('company.layouts.app')

@section('title', ($page ? 'Edit CMS Page' : 'Create CMS Page') . ' - ' . config('app.name'))
@section('page-title', $page ? 'Edit CMS Page' : 'Create CMS Page')

@section('content')
<div class="dashboard-widg-bar d-block">
    <div class="card">
        <div class="card-body">
            <form action="{{ $page ? route('company.pages.update', $page) : route('company.pages.store') }}" method="POST" enctype="multipart/form-data">
                @csrf
                @if($page) @method('PUT') @endif

                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Page Title <span class="text-danger">*</span></label>
                        <input type="text" name="title" class="form-control" value="{{ old('title', $page->title ?? '') }}" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Slug (e.g. about, privacy, terms)</label>
                        <input type="text" name="slug" class="form-control" value="{{ old('slug', $page->slug ?? '') }}" placeholder="auto-from-title">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Sort Order</label>
                        <input type="number" name="sort_order" class="form-control" value="{{ old('sort_order', $page->sort_order ?? 0) }}" min="0">
                    </div>
                    <div class="col-md-12">
                        <label class="form-label">Page Content</label>
                        <textarea name="content" rows="8" class="form-control">{{ old('content', $page->content ?? '') }}</textarea>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Meta Title</label>
                        <input type="text" name="meta_title" class="form-control" value="{{ old('meta_title', $page->meta_title ?? '') }}">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Featured Image</label>
                        <input type="file" name="featured_image" class="form-control" accept="image/*">
                    </div>
                    <div class="col-md-12">
                        <label class="form-label">Meta Description</label>
                        <textarea name="meta_description" rows="2" class="form-control">{{ old('meta_description', $page->meta_description ?? '') }}</textarea>
                    </div>
                    <div class="col-md-12 d-flex flex-wrap gap-4">
                        <div class="form-check">
                            <input type="checkbox" name="is_published" value="1" class="form-check-input" id="is_published" {{ old('is_published', $page->is_published ?? true) ? 'checked' : '' }}>
                            <label class="form-check-label" for="is_published">Published</label>
                        </div>
                        <div class="form-check">
                            <input type="checkbox" name="show_in_header" value="1" class="form-check-input" id="show_in_header" {{ old('show_in_header', $page->show_in_header ?? false) ? 'checked' : '' }}>
                            <label class="form-check-label" for="show_in_header">Show Link in Header</label>
                        </div>
                        <div class="form-check">
                            <input type="checkbox" name="show_in_footer" value="1" class="form-check-input" id="show_in_footer" {{ old('show_in_footer', $page->show_in_footer ?? true) ? 'checked' : '' }}>
                            <label class="form-check-label" for="show_in_footer">Show Link in Footer</label>
                        </div>
                    </div>
                </div>

                <div class="mt-4 d-flex justify-content-between">
                    <a href="{{ route('company.pages.index') }}" class="btn btn-secondary">Back</a>
                    <button type="submit" class="btn btn-primary">{{ $page ? 'Save Page' : 'Create Page' }}</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

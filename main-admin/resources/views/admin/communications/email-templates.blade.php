@extends('layouts.admin')

@section('title', 'Email Templates')

@section('content')
<h2 class="mb-4"><i class="bi bi-envelope"></i> System Email Templates</h2>

<div class="card shadow-sm mb-4">
    <div class="card-header bg-white"><h5 class="mb-0">Add Platform Email Template</h5></div>
    <form action="{{ route('admin.communications.email-templates.store') }}" method="POST" class="card-body row g-3">
        @csrf
        <div class="col-md-3">
            <label class="form-label">Event Key *</label>
            <input type="text" name="event_key" class="form-control" placeholder="e.g. offer_issued" required>
        </div>
        <div class="col-md-3">
            <label class="form-label">Template Name *</label>
            <input type="text" name="name" class="form-control" required>
        </div>
        <div class="col-md-6">
            <label class="form-label">Subject *</label>
            <input type="text" name="subject" class="form-control" required>
        </div>
        <div class="col-12">
            <label class="form-label">HTML Body *</label>
            <textarea name="body_html" rows="3" class="form-control" required></textarea>
        </div>
        <div class="col-md-6">
            <label class="form-label">Variables (comma separated)</label>
            <input type="text" name="variables" class="form-control" placeholder="candidate_name, job_title">
        </div>
        <div class="col-md-6 d-flex align-items-end justify-content-end">
            <button type="submit" class="btn btn-primary">Save Template</button>
        </div>
    </form>
</div>

@foreach($templates as $tpl)
<div class="card shadow-sm mb-3">
    <form action="{{ route('admin.communications.email-templates.update', $tpl) }}" method="POST" class="card-body row g-3">
        @csrf
        @method('PUT')
        <div class="col-md-3">
            <label class="form-label small text-muted">Event Key</label>
            <input type="text" class="form-control form-control-sm" value="{{ $tpl->event_key }}" disabled>
        </div>
        <div class="col-md-4">
            <label class="form-label small">Name</label>
            <input type="text" name="name" class="form-control form-control-sm" value="{{ $tpl->name }}" required>
        </div>
        <div class="col-md-5">
            <label class="form-label small">Subject</label>
            <input type="text" name="subject" class="form-control form-control-sm" value="{{ $tpl->subject }}" required>
        </div>
        <div class="col-12">
            <textarea name="body_html" rows="2" class="form-control form-control-sm">{{ $tpl->body_html }}</textarea>
        </div>
        <div class="col-12 d-flex justify-content-between align-items-center">
            <div class="form-check">
                <input class="form-check-input" type="checkbox" name="is_active" value="1" {{ $tpl->is_active ? 'checked' : '' }}>
                <label class="form-check-label small">Active</label>
            </div>
            <button type="submit" class="btn btn-sm btn-outline-primary">Update</button>
        </div>
    </form>
</div>
@endforeach
@endsection

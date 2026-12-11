@extends('layouts.admin')

@section('title', 'SMS Templates')

@section('content')
<h2 class="mb-4"><i class="bi bi-chat-dots"></i> System SMS Templates</h2>

<div class="card shadow-sm mb-4">
    <div class="card-header bg-white"><h5 class="mb-0">Add SMS Template</h5></div>
    <form action="{{ route('admin.communications.sms-templates.store') }}" method="POST" class="card-body row g-3">
        @csrf
        <div class="col-md-3"><input type="text" name="event_key" class="form-control" placeholder="Event Key" required></div>
        <div class="col-md-3"><input type="text" name="name" class="form-control" placeholder="Name" required></div>
        <div class="col-md-3"><input type="text" name="dlt_template_id" class="form-control" placeholder="DLT Template ID"></div>
        <div class="col-md-3 text-end"><button type="submit" class="btn btn-primary w-100">Save SMS Template</button></div>
        <div class="col-12"><textarea name="body_text" rows="2" class="form-control" placeholder="SMS body with @{{otp_code}}" required></textarea></div>
    </form>
</div>

@foreach($templates as $tpl)
<div class="card shadow-sm mb-3">
    <form action="{{ route('admin.communications.sms-templates.update', $tpl) }}" method="POST" class="card-body row g-2">
        @csrf
        @method('PUT')
        <div class="col-md-3"><input type="text" class="form-control form-control-sm" value="{{ $tpl->event_key }}" disabled></div>
        <div class="col-md-4"><input type="text" name="name" class="form-control form-control-sm" value="{{ $tpl->name }}" required></div>
        <div class="col-md-3"><input type="text" name="dlt_template_id" class="form-control form-control-sm" value="{{ $tpl->dlt_template_id }}" placeholder="DLT ID"></div>
        <div class="col-md-2 text-end"><button type="submit" class="btn btn-sm btn-outline-primary w-100">Update</button></div>
        <div class="col-12"><textarea name="body_text" rows="2" class="form-control form-control-sm">{{ $tpl->body_text }}</textarea></div>
        <div class="col-12"><label class="small"><input type="checkbox" name="is_active" value="1" {{ $tpl->is_active ? 'checked' : '' }}> Active</label></div>
    </form>
</div>
@endforeach
@endsection

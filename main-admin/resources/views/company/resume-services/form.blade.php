@extends('company.layouts.app')

@section('title', ($service ? 'Edit Resume Service' : 'Create Resume Service') . ' - ' . config('app.name'))
@section('page-title', $service ? 'Edit Resume Service' : 'Create Resume Service')

@section('content')
<div class="dashboard-widg-bar d-block">
    <div class="card">
        <div class="card-body">
            <form action="{{ $service ? route('company.resume-services.update', $service) : route('company.resume-services.store') }}" method="POST">
                @csrf
                @if($service) @method('PUT') @endif

                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Service Title <span class="text-danger">*</span></label>
                        <input type="text" name="title" class="form-control" value="{{ old('title', $service->title ?? '') }}" required>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Price <span class="text-danger">*</span></label>
                        <input type="number" step="0.01" min="0" name="price" class="form-control" value="{{ old('price', $service->price ?? 0) }}" required>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Currency</label>
                        <input type="text" maxlength="3" name="currency" class="form-control" value="{{ old('currency', $service->currency ?? 'INR') }}" required>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Delivery Days</label>
                        <input type="number" min="1" max="90" name="delivery_days" class="form-control" value="{{ old('delivery_days', $service->delivery_days ?? 3) }}" required>
                    </div>
                    <div class="col-md-12">
                        <label class="form-label">Description</label>
                        <textarea name="description" rows="4" class="form-control">{{ old('description', $service->description ?? '') }}</textarea>
                    </div>
                    <div class="col-md-12">
                        <label class="form-label">Deliverables (one per line)</label>
                        <textarea name="deliverables_text" rows="4" class="form-control">{{ old('deliverables_text', is_array($service?->deliverables) ? implode("\n", $service->deliverables) : '') }}</textarea>
                    </div>
                    <div class="col-md-12">
                        <div class="form-check">
                            <input type="checkbox" name="is_active" value="1" class="form-check-input" id="is_active" {{ old('is_active', $service->is_active ?? true) ? 'checked' : '' }}>
                            <label class="form-check-label" for="is_active">Active</label>
                        </div>
                    </div>
                </div>

                <div class="mt-4 d-flex justify-content-between">
                    <a href="{{ route('company.resume-services.index') }}" class="btn btn-secondary">Back</a>
                    <button type="submit" class="btn btn-primary">{{ $service ? 'Save Service' : 'Create Service' }}</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

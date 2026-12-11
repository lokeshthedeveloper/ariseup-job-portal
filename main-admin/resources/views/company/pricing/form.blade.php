@extends('company.layouts.app')

@section('title', ($item ? 'Edit Pricing Plan' : 'Add Pricing Plan') . ' - ' . config('app.name'))
@section('page-title', $item ? 'Edit Pricing Plan' : 'Add Pricing Plan')

@section('content')
<div class="dashboard-widg-bar d-block">
    <div class="card">
        <div class="card-body">
            <form action="{{ $item ? route('company.pricing.update', $item) : route('company.pricing.store') }}" method="POST">
                @csrf
                @if($item) @method('PUT') @endif

                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label">Audience</label>
                        <select name="audience" class="form-select" required>
                            @foreach(['employer' => 'Employer / Recruiter', 'employee' => 'Candidate / Job Seeker', 'referral' => 'Referral Partner'] as $key => $label)
                                <option value="{{ $key }}" {{ old('audience', $item->audience ?? 'employer') === $key ? 'selected' : '' }}>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-5">
                        <label class="form-label">Plan Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control" value="{{ old('name', $item->name ?? '') }}" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Highlight Badge</label>
                        <input type="text" name="badge_text" class="form-control" value="{{ old('badge_text', $item->badge_text ?? '') }}" placeholder="e.g. Most Popular">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Price <span class="text-danger">*</span></label>
                        <input type="number" step="0.01" min="0" name="price" class="form-control" value="{{ old('price', $item->price ?? 0) }}" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Currency</label>
                        <input type="text" maxlength="3" name="currency" class="form-control" value="{{ old('currency', $item->currency ?? 'INR') }}" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Billing Cycle</label>
                        <select name="billing_cycle" class="form-select">
                            <option value="monthly" {{ old('billing_cycle', $item->billing_cycle ?? 'monthly') === 'monthly' ? 'selected' : '' }}>Monthly</option>
                            <option value="yearly" {{ old('billing_cycle', $item->billing_cycle ?? '') === 'yearly' ? 'selected' : '' }}>Yearly</option>
                            <option value="one_time" {{ old('billing_cycle', $item->billing_cycle ?? '') === 'one_time' ? 'selected' : '' }}>One-Time</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Sort Order</label>
                        <input type="number" min="0" name="sort_order" class="form-control" value="{{ old('sort_order', $item->sort_order ?? 0) }}">
                    </div>
                    <div class="col-md-12">
                        <label class="form-label">Included Features (one per line)</label>
                        <textarea name="features_text" rows="5" class="form-control">{{ old('features_text', is_array($item?->features) ? implode("\n", $item->features) : '') }}</textarea>
                    </div>
                    <div class="col-md-12 d-flex gap-4">
                        <div class="form-check">
                            <input type="checkbox" name="is_popular" value="1" class="form-check-input" id="is_popular" {{ old('is_popular', $item->is_popular ?? false) ? 'checked' : '' }}>
                            <label class="form-check-label" for="is_popular">Mark as Popular</label>
                        </div>
                        <div class="form-check">
                            <input type="checkbox" name="is_active" value="1" class="form-check-input" id="is_active" {{ old('is_active', $item->is_active ?? true) ? 'checked' : '' }}>
                            <label class="form-check-label" for="is_active">Active</label>
                        </div>
                    </div>
                </div>

                <div class="mt-4 d-flex justify-content-between">
                    <a href="{{ route('company.pricing.index') }}" class="btn btn-secondary">Back</a>
                    <button type="submit" class="btn btn-primary">{{ $item ? 'Update Plan' : 'Create Plan' }}</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

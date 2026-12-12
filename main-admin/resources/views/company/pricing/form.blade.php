@extends('company.layouts.app')

@section('title', ($item ? 'Edit Pricing Plan' : 'Add Pricing Plan') . ' - ' . config('app.name'))
@section('page-title', $item ? 'Edit Pricing Plan' : 'Add Pricing Plan')
@section('page-subtitle', 'Configure pricing card details shown on your white-label portal pricing page.')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('company.dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item"><a href="{{ route('company.pricing.index') }}">Pricing List</a></li>
    <li class="breadcrumb-item active" aria-current="page">{{ $item ? 'Edit Plan' : 'Add Plan' }}</li>
@endsection

@section('page-actions')
    <a href="{{ route('company.pricing.index') }}" class="btn btn-outline-secondary btn-sm">
        <i class="fa-solid fa-arrow-left"></i> Back to Pricing
    </a>
@endsection

@section('content')
<div class="card">
    <div class="card-body p-4">
        <form action="{{ $item ? route('company.pricing.update', $item) : route('company.pricing.store') }}" method="POST">
            @csrf
            @if($item) @method('PUT') @endif

            <div class="row g-3">
                <div class="col-md-4">
                    <label for="pricing_audience" class="form-label">Audience</label>
                    <select id="pricing_audience" name="audience" class="form-select" required>
                        @foreach(['employer' => 'Employer / Recruiter', 'employee' => 'Candidate / Job Seeker', 'referral' => 'Referral Partner'] as $key => $label)
                            <option value="{{ $key }}" @selected(old('audience', $item->audience ?? 'employer') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-5">
                    <label for="pricing_name" class="form-label">Plan Name <span class="text-danger">*</span></label>
                    <input type="text" id="pricing_name" name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $item->name ?? '') }}" required>
                    @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-3">
                    <label for="pricing_badge" class="form-label">Highlight Badge</label>
                    <input type="text" id="pricing_badge" name="badge_text" class="form-control" value="{{ old('badge_text', $item->badge_text ?? '') }}" placeholder="e.g. Most Popular">
                </div>
                <div class="col-md-4">
                    <label for="pricing_price" class="form-label">Price <span class="text-danger">*</span></label>
                    <input type="number" step="0.01" min="0" id="pricing_price" name="price" class="form-control @error('price') is-invalid @enderror" value="{{ old('price', $item->price ?? 0) }}" required>
                    @error('price')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-3">
                    <label for="pricing_currency" class="form-label">Currency</label>
                    <input type="text" maxlength="3" id="pricing_currency" name="currency" class="form-control" value="{{ old('currency', $item->currency ?? 'INR') }}" required>
                </div>
                <div class="col-md-3">
                    <label for="pricing_cycle" class="form-label">Billing Cycle</label>
                    <select id="pricing_cycle" name="billing_cycle" class="form-select">
                        <option value="monthly" @selected(old('billing_cycle', $item->billing_cycle ?? 'monthly') === 'monthly')>Monthly</option>
                        <option value="yearly" @selected(old('billing_cycle', $item->billing_cycle ?? '') === 'yearly')>Yearly</option>
                        <option value="one_time" @selected(old('billing_cycle', $item->billing_cycle ?? '') === 'one_time')>One-Time</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label for="pricing_sort" class="form-label">Sort Order</label>
                    <input type="number" min="0" id="pricing_sort" name="sort_order" class="form-control" value="{{ old('sort_order', $item->sort_order ?? 0) }}">
                </div>
                <div class="col-md-12">
                    <label for="pricing_features" class="form-label">Included Features (one per line)</label>
                    <textarea id="pricing_features" name="features_text" rows="5" class="form-control">{{ old('features_text', is_array($item?->features) ? implode("\n", $item->features) : '') }}</textarea>
                </div>
                <div class="col-md-12 d-flex gap-4 pt-1">
                    <div class="form-check">
                        <input type="checkbox" name="is_popular" value="1" class="form-check-input" id="is_popular" @checked(old('is_popular', $item->is_popular ?? false))>
                        <label class="form-check-label" for="is_popular">Mark as Popular</label>
                    </div>
                    <div class="form-check">
                        <input type="checkbox" name="is_active" value="1" class="form-check-input" id="is_active" @checked(old('is_active', $item->is_active ?? true))>
                        <label class="form-check-label" for="is_active">Active</label>
                    </div>
                </div>
            </div>

            <div class="mt-4 d-flex justify-content-between border-top pt-3">
                <a href="{{ route('company.pricing.index') }}" class="btn btn-outline-secondary">Back</a>
                <button type="submit" class="btn btn-primary">{{ $item ? 'Update Plan' : 'Create Plan' }}</button>
            </div>
        </form>
    </div>
</div>
@endsection

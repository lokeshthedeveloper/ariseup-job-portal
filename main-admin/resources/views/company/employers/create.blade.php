@extends('company.layouts.app')

@section('title', 'Add Employer - ' . config('app.name'))
@section('page-title', 'Add Employer Account')

@section('content')
<div class="dashboard-widg-bar d-block">
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h4 class="mb-0">Create Client Employer</h4>
            <a href="{{ route('company.employers.index') }}" class="btn btn-outline-secondary btn-sm">Back to Employers</a>
        </div>
        <div class="card-body">
            @if ($errors->any())
                <div class="alert alert-danger">
                    <ul class="mb-0">
                        @foreach ($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form action="{{ route('company.employers.store') }}" method="POST" class="row g-3">
                @csrf
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Contact Full Name *</label>
                    <input type="text" name="fullname" value="{{ old('fullname') }}" required class="form-control">
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Employer / Company Name *</label>
                    <input type="text" name="company_name" value="{{ old('company_name') }}" required class="form-control">
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Employer Type *</label>
                    <select name="company_type" class="form-select">
                        <option value="company" {{ old('company_type') === 'company' ? 'selected' : '' }}>Direct Company</option>
                        <option value="consultancy" {{ old('company_type') === 'consultancy' ? 'selected' : '' }}>Client Consultancy</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Work Email *</label>
                    <input type="email" name="email" value="{{ old('email') }}" required class="form-control">
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Mobile Number *</label>
                    <input type="text" name="mobile_number" value="{{ old('mobile_number') }}" required class="form-control">
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Temporary Password *</label>
                    <input type="password" name="password" required minlength="8" class="form-control">
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Industry</label>
                    <select name="industry_id" class="form-select">
                        <option value="">-- Select Industry --</option>
                        @foreach($industries as $ind)
                            <option value="{{ $ind->id }}" {{ (string) old('industry_id') === (string) $ind->id ? 'selected' : '' }}>{{ $ind->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Website URL</label>
                    <input type="url" name="website" value="{{ old('website') }}" placeholder="https://" class="form-control">
                </div>
                <div class="col-12">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="is_verified" value="1" id="isVerifiedCheck" checked>
                        <label class="form-check-label" for="isVerifiedCheck">Mark employer as verified immediately</label>
                    </div>
                </div>
                <div class="col-12 pt-2">
                    <button type="submit" class="btn btn-primary">Create Employer</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

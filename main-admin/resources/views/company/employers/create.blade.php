@extends('company.layouts.app')

@section('title', 'Add Employer - ' . config('app.name'))
@section('page-title', 'Add Employer Account')
@section('page-subtitle', 'Provision a verified client employer or partner account under ' . $company->name . '.')

@section('breadcrumbs')
    <li class="cp-breadcrumb-sep" aria-hidden="true">/</li>
    <li><a href="{{ route('company.employers.index') }}">Employers Directory</a></li>
    <li class="cp-breadcrumb-sep" aria-hidden="true">/</li>
    <li class="text-dark fw-semibold" aria-current="page">Add Employer</li>
@endsection

@section('page-actions')
    <a href="{{ route('company.employers.index') }}" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left"></i> Back to Employers
    </a>
@endsection

@section('content')
    <div class="card">
        <div class="card-header">
            <h5 class="mb-0">Employer Account Details</h5>
        </div>
        <form action="{{ route('company.employers.store') }}" method="POST">
            @csrf
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Contact Full Name <span class="text-danger">*</span></label>
                        <input type="text" name="fullname" value="{{ old('fullname') }}" required class="form-control @error('fullname') is-invalid @enderror">
                        @error('fullname')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Employer / Company Name <span class="text-danger">*</span></label>
                        <input type="text" name="company_name" value="{{ old('company_name') }}" required class="form-control @error('company_name') is-invalid @enderror">
                        @error('company_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Account Type <span class="text-danger">*</span></label>
                        <select name="company_type" class="form-select @error('company_type') is-invalid @enderror">
                            @foreach(\App\Models\Company::accountTypeMeta() as $typeKey => $typeMeta)
                                <option value="{{ $typeKey }}" {{ old('company_type', 'company') === $typeKey ? 'selected' : '' }}>{{ $typeMeta['label'] }}</option>
                            @endforeach
                        </select>
                        @error('company_type')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Work Email <span class="text-danger">*</span></label>
                        <input type="email" name="email" value="{{ old('email') }}" required class="form-control @error('email') is-invalid @enderror">
                        @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Mobile Number <span class="text-danger">*</span></label>
                        <input type="text" name="mobile_number" value="{{ old('mobile_number') }}" required class="form-control @error('mobile_number') is-invalid @enderror">
                        @error('mobile_number')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Temporary Password <span class="text-danger">*</span></label>
                        <input type="password" name="password" required minlength="8" class="form-control @error('password') is-invalid @enderror">
                        @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Industry</label>
                        <x-searchable-select
                            id="employer_industry_id"
                            name="industry_id"
                            :options="$industries"
                            :value="old('industry_id')"
                            empty-label="Select Industry"
                            placeholder="Search & select industry..."
                            :select-class="$errors->has('industry_id') ? 'is-invalid' : ''"
                        />
                        @error('industry_id')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Website URL</label>
                        <input type="url" name="website" value="{{ old('website') }}" placeholder="https://example.com" class="form-control @error('website') is-invalid @enderror">
                        @error('website')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="is_verified" value="1" id="isVerifiedCheck" {{ old('is_verified', '1') ? 'checked' : '' }}>
                            <label class="form-check-label" for="isVerifiedCheck">Mark employer as verified immediately</label>
                        </div>
                    </div>
                </div>
            </div>
            <div class="card-footer d-flex justify-content-between align-items-center">
                <a href="{{ route('company.employers.index') }}" class="btn btn-outline-secondary">Cancel</a>
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-check-lg"></i> Create Employer
                </button>
            </div>
        </form>
    </div>
@endsection

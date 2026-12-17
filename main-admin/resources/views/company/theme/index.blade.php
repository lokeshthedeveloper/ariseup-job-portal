@extends('company.layouts.app')

@section('title', 'Theme Selection - ' . config('app.name'))
@section('page-title', 'Theme & Component Selection')
@section('page-subtitle', 'Customize portal theme presets, typography, branding assets, and per-section layouts.')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('company.dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item active" aria-current="page">Theme &amp; Component Selection</li>
@endsection

@section('page-actions')
    <a href="{{ route('company.website-builder.index') }}" class="btn btn-primary btn-sm">
        <i class="fa-solid fa-wand-magic-sparkles"></i>
        <span>Open Website Builder</span>
    </a>
@endsection

@section('content')
    <div id="app">
        <theme-selection
            :themes="{{ Js::from($themes) }}"
            :components="{{ Js::from($components) }}"
            :selected-theme="{{ json_encode($selectedTheme) }}"
            :selected-components="{{ Js::from($selectedComponents) }}"
            :component-settings="{{ Js::from($componentSettings) }}"
            :tenant-setting="{{ Js::from($tenantSetting) }}"
            :can-edit="{{ ($canEdit ?? true) ? 'true' : 'false' }}"
            :can-manage-forms="{{ ($canManageForms ?? true) ? 'true' : 'false' }}"
            favicon-preview-url="{{ $faviconPreviewUrl ?? '' }}"
            favicon-upload-url="{{ route('company.theme.favicon') }}"
            favicon-delete-url="{{ route('company.theme.favicon.delete') }}"
            logo-preview-url="{{ $logoPreviewUrl ?? '' }}"
            logo-upload-url="{{ route('company.theme.logo') }}"
            logo-delete-url="{{ route('company.theme.logo.delete') }}"
            home-banner-preview-url="{{ $homeBannerPreviewUrl ?? '' }}"
            home-banner-upload-url="{{ route('company.theme.banner') }}"
            home-banner-delete-url="{{ route('company.theme.banner.delete') }}"
            section-image-upload-url="{{ route('company.theme.section-image') }}"
            section-image-delete-url="{{ route('company.theme.section-image.delete') }}"
            preview-base-url="{{ $previewBaseUrl ?? 'http://localhost' }}"
            preview-token-url="{{ route('company.theme.preview-token') }}"
            company-host="{{ $company->subdomain ?? 'localhost' }}"
            company-name="{{ $company->name ?? 'Company Portal' }}"
            primary-color="{{ $company->primary_color ?? '#2563eb' }}"
            secondary-color="{{ $company->secondary_color ?? '#4f46e5' }}"
            submit-url="{{ route('company.theme.update') }}">
        </theme-selection>
    </div>
@endsection

@push('styles')
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Merriweather:ital,wght@0,400;0,700;1,400&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Poppins:wght@400;500;600;700;800&family=Roboto:wght@400;500;700;900&display=swap" rel="stylesheet">
@endpush

<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>Website Builder - {{ $company->name ?? config('app.name') }}</title>
    <link rel="icon" type="image/x-icon" href="{{ asset('company-assets/img/favicon.png') }}">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Merriweather:ital,wght@0,400;0,700;1,400&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Poppins:wght@400;500;600;700;800&family=Roboto:wght@400;500;700;900&display=swap" rel="stylesheet">
    <link href="{{ asset('frontend-assets/vendor/fontawesome-free/css/all.min.css') }}" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="m-0 p-0 bg-slate-100 text-slate-900 antialiased overflow-hidden">
    <div id="website-builder-app" class="h-screen w-screen overflow-hidden">
        <website-builder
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
            submit-url="{{ route('company.theme.update') }}"
            exit-url="{{ route('company.theme.index') }}"
            dashboard-url="{{ route('company.dashboard') }}">
        </website-builder>
    </div>
</body>

</html>

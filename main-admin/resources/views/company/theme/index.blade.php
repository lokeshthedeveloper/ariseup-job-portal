@extends('company.layouts.app')

@section('title', 'Theme Selection')
@section('page-title', 'Theme & Component Selection')

@section('content')
    <div class="container-fluid">
        <!-- Vue App Mount Point -->
        <div id="app">
            <theme-selection 
                :themes="{{ Js::from($themes) }}"
                :components="{{ Js::from($components) }}"
                :selected-theme="{{ json_encode($selectedTheme) }}"
                :selected-components="{{ Js::from($selectedComponents) }}"
                :component-settings="{{ Js::from($componentSettings) }}"
                primary-color="{{ Auth::guard('company')->user()->primary_color ?? '#4f46e5' }}"
                secondary-color="{{ Auth::guard('company')->user()->secondary_color ?? '#1e293b' }}"
                submit-url="{{ route('company.theme.update') }}">
            </theme-selection>
        </div>
    </div>
@endsection

@push('styles')
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        /* Prevent Tailwind's .collapse utility from hiding the Bootstrap sidebar on desktop */
        @media (min-width: 992px) {
            #MobNav.collapse {
                visibility: visible !important;
                display: block !important;
            }
        }
    </style>
@endpush



<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'Company Dashboard - ' . config('app.name'))</title>
    <link rel="icon" type="image/x-icon" href="{{ asset('company-assets/img/favicon.png') }}">

    <!-- Fonts & Core UI Frameworks -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="{{ asset('frontend-assets/vendor/bootstrap/css/bootstrap.min.css') }}" rel="stylesheet">
    <link href="{{ asset('frontend-assets/vendor/bootstrap-icons/bootstrap-icons.css') }}" rel="stylesheet">
    <link href="{{ asset('frontend-assets/vendor/fontawesome-free/css/all.min.css') }}" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>

<body class="cp-portal-body">
    <div id="main-wrapper" class="cp-shell">
        <div id="cpSidebarBackdrop" class="cp-sidebar-backdrop" aria-hidden="true"></div>

        @include('company.partials.sidebar')

        <div class="cp-main">
            @include('company.partials.header')

            <main class="cp-container">
                <div class="cp-page-head">
                    <div class="cp-page-head-main">
                        <nav aria-label="breadcrumb">
                            <ol class="cp-breadcrumb">
                                <li><a href="{{ route('company.dashboard') }}">Company</a></li>
                                @hasSection('breadcrumbs')
                                    @yield('breadcrumbs')
                                @else
                                    <li class="cp-breadcrumb-sep" aria-hidden="true">/</li>
                                    <li class="text-dark fw-semibold" aria-current="page">@yield('page-title', 'Dashboard')</li>
                                @endif
                            </ol>
                        </nav>
                        <h1 class="cp-page-title">@yield('page-title', 'Dashboard')</h1>
                        @hasSection('page-subtitle')
                            <p class="cp-page-subtitle">@yield('page-subtitle')</p>
                        @endif
                    </div>
                    @hasSection('page-actions')
                        <div class="cp-page-actions">
                            @yield('page-actions')
                        </div>
                    @endif
                </div>

                @include('company.partials.alerts')

                @yield('content')
            </main>

            @include('company.partials.footer')
        </div>
    </div>

    <!-- Bootstrap 5 Bundle (Popper included, no jQuery / legacy plugins) -->
    <script src="{{ asset('frontend-assets/vendor/bootstrap/js/bootstrap.bundle.min.js') }}"></script>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const sidebar = document.getElementById('cpSidebar');
            const backdrop = document.getElementById('cpSidebarBackdrop');
            const toggleBtn = document.getElementById('cpSidebarToggle');
            const closeBtn = document.getElementById('cpSidebarClose');

            const setSidebarOpen = (open) => {
                if (!sidebar || !backdrop) return;
                sidebar.classList.toggle('is-open', open);
                backdrop.classList.toggle('is-open', open);
                if (toggleBtn) {
                    toggleBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
                }
            };

            toggleBtn?.addEventListener('click', () => {
                setSidebarOpen(!sidebar.classList.contains('is-open'));
            });
            closeBtn?.addEventListener('click', () => setSidebarOpen(false));
            backdrop?.addEventListener('click', () => setSidebarOpen(false));
            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape') setSidebarOpen(false);
            });
        });
    </script>

    @stack('scripts')
</body>

</html>

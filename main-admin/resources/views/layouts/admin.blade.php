@inject('adminNav', 'App\Services\AdminNavigationService')
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Admin Panel') - {{ config('app.name') }}</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

    @vite(['resources/css/app.css'])
    @stack('vue_assets')
    @stack('styles')
</head>

<body class="ap-body">
    @auth('admin')
        @php
            $currentAdmin = auth('admin')->user();
            $navTree = $adminNav->navigationFor($currentAdmin);
            $searchableLinks = $adminNav->searchableLinksFor($currentAdmin);
            $rawLayout = $currentAdmin->layout_preference ?? 'vertical';
            $initialLayout = in_array($rawLayout, ['vertical', 'horizontal'], true) ? $rawLayout : 'vertical';
            $initialCollapsed = (bool) ($currentAdmin->sidebar_collapsed ?? false);
            $pendingCompaniesCount = \App\Models\Company::where('approval_status', \App\Models\Company::APPROVAL_PENDING)->count();
            $canViewCompanies = $currentAdmin->isSuperAdmin() || app(\App\Services\FeatureAuthorizationService::class)->actorCan($currentAdmin, 'company_management.view');
        @endphp

        <div id="apShell"
             class="ap-shell"
             data-layout="{{ $initialLayout }}"
             data-collapsed="{{ $initialCollapsed ? 'true' : 'false' }}"
             data-preference-url="{{ route('admin.preferences.layout') }}">

            <div class="ap-drawer-backdrop" id="apDrawerBackdrop"></div>

            <!-- Vertical Sidebar (also serves as mobile drawer in both modes) -->
            <aside class="ap-sidebar" id="apSidebar" aria-label="Admin Navigation">
                <div class="ap-sidebar-header">
                    <a href="{{ route('admin.dashboard') }}" class="ap-sidebar-brand">
                        <span class="ap-brand-mark"><i class="bi bi-shield-check"></i></span>
                        <span class="ap-brand-text">Ariseup Admin</span>
                    </a>
                    <button type="button" class="btn btn-sm text-white-50 d-lg-none border-0 p-1" id="apDrawerCloseBtn" aria-label="Close navigation">
                        <i class="bi bi-x-lg"></i>
                    </button>
                </div>

                <nav class="ap-sidebar-nav">
                    @foreach($navTree as $item)
                        @if(!empty($item['route']))
                            <a href="{{ route($item['route']) }}"
                               class="ap-nav-link {{ $item['active'] ? 'active' : '' }}"
                               title="{{ $item['label'] }}">
                                <span class="ap-nav-link-inner">
                                    <i class="bi {{ $item['icon'] }} ap-nav-icon"></i>
                                    <span class="ap-nav-label">{{ $item['label'] }}</span>
                                </span>
                            </a>
                        @else
                            <div class="ap-nav-group">
                                <button type="button"
                                        class="ap-nav-link {{ $item['active'] ? 'parent-active' : '' }}"
                                        data-bs-toggle="collapse"
                                        data-bs-target="#apSub_{{ $item['id'] }}"
                                        aria-expanded="{{ $item['active'] ? 'true' : 'false' }}"
                                        title="{{ $item['label'] }}">
                                    <span class="ap-nav-link-inner">
                                        <i class="bi {{ $item['icon'] }} ap-nav-icon"></i>
                                        <span class="ap-nav-label">{{ $item['label'] }}</span>
                                    </span>
                                    <i class="bi bi-chevron-down ap-nav-chevron"></i>
                                </button>

                                <div class="collapse ap-submenu {{ $item['active'] ? 'show' : '' }}" id="apSub_{{ $item['id'] }}">
                                    @foreach($item['children'] ?? [] as $child)
                                        <a href="{{ route($child['route']) }}"
                                           class="ap-sub-link {{ $child['active'] ? 'active' : '' }}">
                                            <i class="bi {{ $child['icon'] }}"></i>
                                            <span>{{ $child['label'] }}</span>
                                        </a>
                                    @endforeach

                                    @foreach($item['sections'] ?? [] as $section)
                                        <div class="ap-submenu-heading">{{ $section['title'] }}</div>
                                        @foreach($section['items'] as $sub)
                                            <a href="{{ route($sub['route']) }}"
                                               class="ap-sub-link {{ $sub['active'] ? 'active' : '' }}">
                                                <i class="bi {{ $sub['icon'] }}"></i>
                                                <span>{{ $sub['label'] }}</span>
                                            </a>
                                        @endforeach
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    @endforeach
                </nav>

                <div class="ap-sidebar-footer">
                    <div class="d-flex align-items-center gap-2 text-white-50 small">
                        <span class="ap-brand-mark" style="width: 30px; height: 30px; font-size: 12px;">
                            {{ strtoupper(substr($currentAdmin->name ?? 'A', 0, 2)) }}
                        </span>
                        <div class="ap-nav-label text-truncate">
                            <div class="text-white fw-semibold text-truncate" style="font-size: 12.5px;">{{ $currentAdmin->name }}</div>
                            <div class="text-white-50" style="font-size: 11px;">{{ $currentAdmin->isSuperAdmin() ? 'Super Admin' : 'Admin Staff' }}</div>
                        </div>
                    </div>
                </div>
            </aside>

            <!-- Top Bar -->
            <header class="ap-topbar">
                <div class="ap-topbar-left">
                    <button type="button" class="ap-icon-btn ap-mobile-menu-btn" id="apMobileMenuBtn" aria-label="Open menu">
                        <i class="bi bi-list fs-5"></i>
                    </button>

                    <button type="button" class="ap-icon-btn ap-collapse-btn" id="apCollapseBtn" title="Collapse / Expand Sidebar" aria-label="Toggle sidebar width">
                        <i class="bi bi-layout-sidebar" id="apCollapseIcon"></i>
                    </button>

                    <a href="{{ route('admin.dashboard') }}" class="ap-topbar-brand">
                        <span class="ap-brand-mark"><i class="bi bi-shield-check"></i></span>
                        <span>Ariseup Admin</span>
                    </a>

                    <div class="ap-quick-search d-none d-md-block">
                        <i class="bi bi-search ap-quick-search-icon"></i>
                        <input type="search"
                               id="apQuickSearchInput"
                               class="ap-quick-search-input"
                               placeholder="Quick jump to section... (Ctrl+/)"
                               autocomplete="off"
                               aria-label="Quick search admin sections">
                        <div id="apQuickSearchResults" class="ap-quick-search-results"></div>
                    </div>
                </div>

                <div class="d-flex align-items-center gap-2">
                    <!-- Layout Mode Toggle (Vertical vs Horizontal) -->
                    <div class="ap-layout-switcher d-none d-lg-inline-flex" role="group" aria-label="Admin Layout Mode">
                        <button type="button"
                                class="ap-layout-btn {{ $initialLayout === 'vertical' ? 'active' : '' }}"
                                data-layout-choice="vertical"
                                title="Vertical Sidebar Layout">
                            <i class="bi bi-layout-sidebar"></i>
                            <span>Vertical</span>
                        </button>
                        <button type="button"
                                class="ap-layout-btn {{ $initialLayout === 'horizontal' ? 'active' : '' }}"
                                data-layout-choice="horizontal"
                                title="Horizontal Topbar Layout">
                            <i class="bi bi-layout-top-window"></i>
                            <span>Horizontal</span>
                        </button>
                    </div>

                    <!-- Notifications Dropdown -->
                    <div class="dropdown">
                        <button type="button"
                                class="ap-icon-btn"
                                data-bs-toggle="dropdown"
                                aria-expanded="false"
                                aria-label="Notifications">
                            <i class="bi bi-bell"></i>
                            @if($pendingCompaniesCount > 0)
                                <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" style="font-size: 10px;">
                                    {{ $pendingCompaniesCount > 99 ? '99+' : $pendingCompaniesCount }}
                                </span>
                            @endif
                        </button>
                        <div class="dropdown-menu dropdown-menu-end shadow-sm p-0" style="width: 300px;">
                            <div class="px-3 py-2 border-bottom d-flex justify-content-between align-items-center">
                                <span class="fw-semibold small">Platform Alerts</span>
                                @if($pendingCompaniesCount > 0)
                                    <span class="ap-badge-soft-warning">{{ $pendingCompaniesCount }} Pending</span>
                                @endif
                            </div>
                            <div class="p-2">
                                @if($pendingCompaniesCount > 0 && $canViewCompanies)
                                    <a href="{{ route('admin.companies.index', ['approval_status' => 'pending']) }}" class="dropdown-item rounded py-2 small">
                                        <div class="fw-semibold text-dark">{{ $pendingCompaniesCount }} company portal(s) awaiting approval</div>
                                        <div class="text-muted" style="font-size: 11.5px;">Review &amp; verify registration details</div>
                                    </a>
                                @else
                                    <div class="text-center text-muted small py-3">All caught up — no pending approvals.</div>
                                @endif
                            </div>
                        </div>
                    </div>

                    <!-- Profile Dropdown -->
                    <div class="dropdown">
                        <button type="button"
                                class="btn btn-sm btn-outline-secondary d-flex align-items-center gap-2 border"
                                style="border-color: var(--ap-border); background: var(--ap-surface); color: var(--ap-text);"
                                data-bs-toggle="dropdown"
                                aria-expanded="false">
                            <span class="ap-brand-mark" style="width: 24px; height: 24px; font-size: 11px;">
                                {{ strtoupper(substr($currentAdmin->name ?? 'A', 0, 2)) }}
                            </span>
                            <span class="d-none d-sm-inline fw-medium">{{ $currentAdmin->name }}</span>
                            <i class="bi bi-chevron-down small text-muted"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow-sm" style="min-width: 220px;">
                            <li class="px-3 py-2 border-bottom">
                                <div class="fw-semibold small text-dark">{{ $currentAdmin->name }}</div>
                                <div class="text-muted" style="font-size: 11.5px;">{{ $currentAdmin->email }}</div>
                            </li>
                            <li class="d-lg-block d-none">
                                <button type="button" class="dropdown-item small d-flex align-items-center justify-content-between" id="apDropdownLayoutToggle">
                                    <span><i class="bi bi-window-sidebar me-2"></i>Switch Layout Mode</span>
                                    <span class="badge bg-light text-dark border" id="apDropdownLayoutLabel">{{ ucfirst($initialLayout) }}</span>
                                </button>
                            </li>
                            <li><hr class="dropdown-divider my-1"></li>
                            <li>
                                <form action="{{ route('admin.logout') }}" method="POST">
                                    @csrf
                                    <button type="submit" class="dropdown-item small text-danger">
                                        <i class="bi bi-box-arrow-right me-2"></i> Logout
                                    </button>
                                </form>
                            </li>
                        </ul>
                    </div>
                </div>
            </header>

            <!-- Horizontal Sub-Navbar (rendered from same $navTree) -->
            <nav class="ap-hnav" aria-label="Horizontal Admin Navigation">
                <div class="ap-hnav-inner">
                    @foreach($navTree as $item)
                        @if(!empty($item['route']))
                            <div class="ap-hnav-item">
                                <a href="{{ route($item['route']) }}"
                                   class="ap-hnav-link {{ $item['active'] ? 'active' : '' }}">
                                    <i class="bi {{ $item['icon'] }}"></i>
                                    <span>{{ $item['label'] }}</span>
                                </a>
                            </div>
                        @elseif(!empty($item['sections']))
                            <div class="ap-hnav-item dropdown">
                                <a href="#"
                                   class="ap-hnav-link dropdown-toggle {{ $item['active'] ? 'active' : '' }}"
                                   data-bs-toggle="dropdown"
                                   aria-expanded="false">
                                    <i class="bi {{ $item['icon'] }}"></i>
                                    <span>{{ $item['label'] }}</span>
                                </a>
                                <div class="dropdown-menu ap-mega-menu">
                                    <div class="row g-3">
                                        @foreach($item['sections'] as $section)
                                            <div class="col-md-3 col-sm-6">
                                                <div class="px-2 pb-1 mb-1 border-bottom fw-bold text-uppercase text-muted" style="font-size: 11px; letter-spacing: .05em;">
                                                    {{ $section['title'] }}
                                                </div>
                                                @foreach($section['items'] as $sub)
                                                    <a href="{{ route($sub['route']) }}"
                                                       class="dropdown-item {{ $sub['active'] ? 'active' : '' }}">
                                                        <i class="bi {{ $sub['icon'] }}"></i>
                                                        <span>{{ $sub['label'] }}</span>
                                                    </a>
                                                @endforeach
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            </div>
                        @else
                            <div class="ap-hnav-item dropdown">
                                <a href="#"
                                   class="ap-hnav-link dropdown-toggle {{ $item['active'] ? 'active' : '' }}"
                                   data-bs-toggle="dropdown"
                                   aria-expanded="false">
                                    <i class="bi {{ $item['icon'] }}"></i>
                                    <span>{{ $item['label'] }}</span>
                                </a>
                                <ul class="dropdown-menu">
                                    @foreach($item['children'] ?? [] as $child)
                                        <li>
                                            <a href="{{ route($child['route']) }}"
                                               class="dropdown-item {{ $child['active'] ? 'active' : '' }}">
                                                <i class="bi {{ $child['icon'] }}"></i>
                                                <span>{{ $child['label'] }}</span>
                                            </a>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif
                    @endforeach
                </div>
            </nav>

            <!-- Main Content Area -->
            <main class="ap-main">
                <div class="ap-content">
                    @hasSection('page-title')
                        <div class="ap-page-head">
                            <div>
                                @hasSection('breadcrumbs')
                                    <nav aria-label="breadcrumb">
                                        <ol class="breadcrumb ap-breadcrumb">
                                            @yield('breadcrumbs')
                                        </ol>
                                    </nav>
                                @endif
                                <h1 class="ap-page-title">@yield('page-title')</h1>
                                @hasSection('page-subtitle')
                                    <p class="ap-page-subtitle">@yield('page-subtitle')</p>
                                @endif
                            </div>
                            @hasSection('page-actions')
                                <div class="d-flex flex-wrap align-items-center gap-2">
                                    @yield('page-actions')
                                </div>
                            @endif
                        </div>
                    @endif

                    @include('admin.partials.alerts')

                    @yield('content')
                </div>

                <footer class="ap-footer">
                    <span>&copy; {{ date('Y') }} {{ config('app.name') }} Platform Administration</span>
                    <span class="text-muted">Multi-Tenant SaaS Control Plane</span>
                </footer>
            </main>
        </div>

        <div class="toast-container position-fixed bottom-0 end-0 p-3" id="apToastContainer" style="z-index: 1090;"></div>

        <script>
            window.__apSearchLinks = @json($searchableLinks);
        </script>
    @else
        <main class="min-vh-100 d-flex align-items-center py-5" style="background: linear-gradient(135deg, #f8fafc 0%, #eef2ff 100%);">
            <div class="container">
                <div class="row justify-content-center">
                    <div class="col-12">
                        @include('admin.partials.alerts')
                    </div>
                </div>
                @yield('content')
            </div>
        </main>
    @endauth

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    @auth('admin')
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const shell = document.getElementById('apShell');
                if (!shell) return;

                const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                const prefUrl = shell.dataset.preferenceUrl || '';
                const layoutBtns = document.querySelectorAll('[data-layout-choice]');
                const collapseBtn = document.getElementById('apCollapseBtn');
                const collapseIcon = document.getElementById('apCollapseIcon');
                const mobileBtn = document.getElementById('apMobileMenuBtn');
                const drawerCloseBtn = document.getElementById('apDrawerCloseBtn');
                const drawerBackdrop = document.getElementById('apDrawerBackdrop');
                const dropdownLayoutToggle = document.getElementById('apDropdownLayoutToggle');
                const dropdownLayoutLabel = document.getElementById('apDropdownLayoutLabel');

                function showToast(message) {
                    const container = document.getElementById('apToastContainer');
                    if (!container || !window.bootstrap) return;
                    const el = document.createElement('div');
                    el.className = 'toast align-items-center text-bg-dark border-0';
                    el.setAttribute('role', 'status');
                    el.innerHTML = '<div class="d-flex"><div class="toast-body small">' + message + '</div><button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button></div>';
                    container.appendChild(el);
                    const t = new bootstrap.Toast(el, { delay: 2200 });
                    el.addEventListener('hidden.bs.toast', () => el.remove());
                    t.show();
                }

                function syncPreference(payload) {
                    if (!prefUrl) return;
                    fetch(prefUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken
                        },
                        body: JSON.stringify(payload)
                    }).catch(() => {});
                }

                function applyLayout(layout, persist) {
                    const normalized = layout === 'horizontal' ? 'horizontal' : 'vertical';
                    shell.dataset.layout = normalized;
                    layoutBtns.forEach((btn) => {
                        btn.classList.toggle('active', btn.dataset.layoutChoice === normalized);
                    });
                    if (dropdownLayoutLabel) {
                        dropdownLayoutLabel.textContent = normalized === 'horizontal' ? 'Horizontal' : 'Vertical';
                    }
                    try {
                        localStorage.setItem('ap_layout_preference', normalized);
                    } catch (_) {}
                    if (persist) {
                        syncPreference({ layout_preference: normalized });
                        showToast('Switched to ' + normalized + ' layout');
                    }
                }

                function applyCollapsed(collapsed, persist) {
                    const flag = Boolean(collapsed);
                    shell.dataset.collapsed = flag ? 'true' : 'false';
                    if (collapseIcon) {
                        collapseIcon.className = flag ? 'bi bi-layout-sidebar-inset' : 'bi bi-layout-sidebar';
                    }
                    try {
                        localStorage.setItem('ap_sidebar_collapsed', flag ? '1' : '0');
                    } catch (_) {}
                    if (persist) {
                        syncPreference({ sidebar_collapsed: flag });
                    }
                }

                // Restore local preference if set in localStorage (instant sync without reload)
                try {
                    const savedLayout = localStorage.getItem('ap_layout_preference');
                    if (savedLayout === 'vertical' || savedLayout === 'horizontal') {
                        applyLayout(savedLayout, false);
                    }
                    const savedCollapsed = localStorage.getItem('ap_sidebar_collapsed');
                    if (savedCollapsed === '1' || savedCollapsed === '0') {
                        applyCollapsed(savedCollapsed === '1', false);
                    }
                } catch (_) {}

                layoutBtns.forEach((btn) => {
                    btn.addEventListener('click', function () {
                        const target = btn.dataset.layoutChoice;
                        if (target !== shell.dataset.layout) {
                            applyLayout(target, true);
                        }
                    });
                });

                if (dropdownLayoutToggle) {
                    dropdownLayoutToggle.addEventListener('click', function () {
                        const next = shell.dataset.layout === 'horizontal' ? 'vertical' : 'horizontal';
                        applyLayout(next, true);
                    });
                }

                if (collapseBtn) {
                    collapseBtn.addEventListener('click', function () {
                        const nextCollapsed = shell.dataset.collapsed !== 'true';
                        applyCollapsed(nextCollapsed, true);
                    });
                }

                function closeDrawer() {
                    shell.classList.remove('ap-drawer-open');
                }

                if (mobileBtn) {
                    mobileBtn.addEventListener('click', function () {
                        shell.classList.toggle('ap-drawer-open');
                    });
                }
                if (drawerCloseBtn) drawerCloseBtn.addEventListener('click', closeDrawer);
                if (drawerBackdrop) drawerBackdrop.addEventListener('click', closeDrawer);

                // Quick Jump Search
                const searchInput = document.getElementById('apQuickSearchInput');
                const searchResults = document.getElementById('apQuickSearchResults');
                const links = Array.isArray(window.__apSearchLinks) ? window.__apSearchLinks : [];

                function renderSearch(query) {
                    if (!searchResults) return;
                    const q = query.trim().toLowerCase();
                    if (!q) {
                        searchResults.classList.remove('show');
                        searchResults.innerHTML = '';
                        return;
                    }
                    const matches = links.filter((item) =>
                        item.label.toLowerCase().includes(q) || item.group.toLowerCase().includes(q)
                    ).slice(0, 10);

                    if (matches.length === 0) {
                        searchResults.innerHTML = '<div class="px-3 py-2 small text-muted">No matching sections found.</div>';
                    } else {
                        searchResults.innerHTML = matches.map((m) =>
                            '<a href="' + m.url + '" class="ap-search-result-item">' +
                            '<span class="d-flex align-items-center gap-2"><i class="bi ' + m.icon + ' text-primary"></i><span>' + m.label + '</span></span>' +
                            '<span class="badge bg-light text-muted border" style="font-size:10.5px;">' + m.group + '</span>' +
                            '</a>'
                        ).join('');
                    }
                    searchResults.classList.add('show');
                }

                if (searchInput) {
                    searchInput.addEventListener('input', function () {
                        renderSearch(searchInput.value);
                    });
                    searchInput.addEventListener('focus', function () {
                        if (searchInput.value.trim()) renderSearch(searchInput.value);
                    });
                    document.addEventListener('click', function (e) {
                        if (!searchInput.contains(e.target) && searchResults && !searchResults.contains(e.target)) {
                            searchResults.classList.remove('show');
                        }
                    });
                    document.addEventListener('keydown', function (e) {
                        if ((e.ctrlKey || e.metaKey) && e.key === '/') {
                            e.preventDefault();
                            searchInput.focus();
                        }
                    });
                }
            });
        </script>
    @endauth

    @stack('scripts')
</body>

</html>

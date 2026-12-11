<div class="header header-light dark-text">
    <div class="container">
        <nav id="navigation" class="navigation navigation-landscape">
            <div class="nav-header">
                <a class="nav-brand" href="{{ route('home') }}">
                    <!-- Using text logo to match frontend -->
                    <h1 class="sitename" style="font-size: 24px; font-weight: 700; color: #333; margin: 0;">
                        {{ config('app.name', 'JobPortal') }}</h1>
                </a>
                <div class="nav-toggle"></div>
                <div class="mobile_nav">
                    <ul>
                        <li>
                            <a href="{{ route('company.logout') }}"
                                onclick="event.preventDefault(); document.getElementById('logout-form-mobile').submit();"
                                class="theme-cl fs-lg">
                                <i class="fa-solid fa-arrow-right-to-bracket"></i>
                            </a>
                            <form id="logout-form-mobile" action="{{ route('company.logout') }}" method="POST"
                                class="d-none">
                                @csrf
                            </form>
                        </li>
                    </ul>
                </div>
            </div>
            <div class="nav-menus-wrapper" style="transition-property: none;">
                <ul class="nav-menu">
                    <li><a href="{{ route('company.dashboard') }}">Dashboard</a></li>
                    @canFeature('theme_branding.view')
                    <li><a href="{{ route('company.theme.index') }}">Theme &amp; Layout</a></li>
                    @endcanFeature
                    @canFeature('cms_pages.view')
                    <li><a href="{{ route('company.pages.index') }}">CMS Pages</a></li>
                    @endcanFeature
                    @canFeature('blogs.view')
                    <li><a href="{{ route('company.blogs.index') }}">Blogs</a></li>
                    @endcanFeature
                </ul>

                <ul class="nav-menu nav-menu-social align-to-right dhsbrd">
                    @php
                        $headerCompany = \App\Services\CompanyPortalContext::company();
                        $headerActor = \App\Services\CompanyPortalContext::user();
                    @endphp
                    <li>
                        <div class="btn-group account-drop">
                            <button type="button" class="btn btn-order-by-filt" data-bs-toggle="dropdown"
                                aria-haspopup="true" aria-expanded="false">
                                <img src="{{ $headerCompany && $headerCompany->logo_url ? $headerCompany->logo_url : asset('company-assets/img/user-1.png') }}"
                                    class="img-fluid circle" alt="{{ $headerCompany->name ?? 'Company' }}">
                            </button>
                            <div class="dropdown-menu pull-right animated flipInX">
                                <div class="drp_menu_headr bg-main">
                                    <h4>Hi, {{ $headerActor->name ?? $headerActor->contact_name ?? $headerCompany->name ?? 'User' }}</h4>
                                    <div class="drp_menu_headr-right">
                                        <form action="{{ route('company.logout') }}" method="POST">
                                            @csrf
                                            <button type="submit" class="btn btn-whites">Logout</button>
                                        </form>
                                    </div>
                                </div>
                                <ul>
                                    <li><a href="{{ route('company.dashboard') }}" class="sub-menu-item"><i
                                                class="fa fa-tachometer-alt"></i>Dashboard</a></li>
                                    <li><a href="{{ route('company.profile') }}" class="sub-menu-item"><i
                                                class="fa fa-user-tie"></i>My Profile</a></li>
                                    @canFeature('domain_settings.view')
                                    <li><a href="{{ route('company.domains.index') }}" class="sub-menu-item"><i
                                                class="fa-solid fa-globe"></i>Domains</a></li>
                                    @endcanFeature
                                    <li><a href="{{ route('company.logout') }}"
                                            onclick="event.preventDefault(); document.getElementById('logout-form-header').submit();"
                                            class="sub-menu-item"><i class="fa-solid fa-power-off"></i>Log Out</a></li>
                                    <form id="logout-form-header" action="{{ route('company.logout') }}" method="POST"
                                        class="d-none">
                                        @csrf
                                    </form>
                                </ul>
                            </div>
                        </div>
                    </li>
                    @if($headerCompany && $headerCompany->subdomain)
                    <li class="list-buttons ms-2">
                        @php
                            $portalUrl = str_starts_with($headerCompany->subdomain, 'http')
                                ? $headerCompany->subdomain
                                : request()->getScheme() . '://' . $headerCompany->subdomain;
                        @endphp
                        <a href="{{ $portalUrl }}" target="_blank" rel="noopener">
                            <i class="bi bi-box-arrow-up-right me-2"></i>View Portal
                        </a>
                    </li>
                    @endif
                </ul>
            </div>
        </nav>
    </div>
</div>
